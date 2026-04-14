<?php

declare(strict_types=1);

namespace RMSoftware\FeedEngine\Fetcher;

defined('ABSPATH') || exit;

/**
 * Feed Processor
 * 
 * Consumes RSS feeds, filters by keywords, and inserts matching items as draft posts.
 */
class FeedProcessor
{
    /**
     * Processes all configured RSS feed URLs and filters by keywords.
     *
     * @return int The total number of posts successfully inserted across all feeds.
     */
    public function processAllFeeds(): int
    {
        $settings = get_option('feed_engine_settings', []);
        
        /** @var array<string> $feedsUrls */
        $feedsUrls = is_array($settings) && isset($settings['feeds_urls']) && is_array($settings['feeds_urls']) 
            ? $settings['feeds_urls'] 
            : [];
            
        /** @var array<string> $keywords */
        $keywords = is_array($settings) && isset($settings['filter_keywords']) && is_array($settings['filter_keywords']) 
            ? $settings['filter_keywords'] 
            : [];

        $maxItemsPerFeed = is_array($settings) && isset($settings['max_items_per_feed']) && is_numeric($settings['max_items_per_feed'])
            ? (int) $settings['max_items_per_feed']
            : 10;

        if (empty($feedsUrls)) {
            \RMSoftware\FeedEngine\Core\Logger::addLog('Sincronização cancelada: Nenhum feed configurado.', 'error');
            return 0;
        }

        $totalInserted = 0;
        $errors = 0;

        foreach ($feedsUrls as $feedUrl) {
            $inserted = $this->processSingleFeed($feedUrl, $keywords, $maxItemsPerFeed);
            if ($inserted === -1) {
                $errors++;
            } else {
                $totalInserted += $inserted;
            }
        }

        // Atualiza o last_sync após a execução
        if (is_array($settings)) {
            $settings['last_sync'] = time();
            update_option('feed_engine_settings', $settings);
        }

        if ($errors > 0 && $totalInserted === 0) {
            \RMSoftware\FeedEngine\Core\Logger::addLog("Sincronização concluída com erros. Nenhum post importado.", 'error');
        } else {
            \RMSoftware\FeedEngine\Core\Logger::addLog("Sincronização concluída. {$totalInserted} posts importados.", 'success');
        }

        return $totalInserted;
    }

    /**
     * Processes a single RSS feed URL and filters by keywords.
     *
     * @param string $feedUrl  The URL of the RSS feed.
     * @param array<string> $keywords An array of keywords to filter by.
     * @param int $maxItemsPerFeed Maximum number of items to process from this feed.
     * @return int The number of posts successfully inserted, or -1 on error.
     */
    private function processSingleFeed(string $feedUrl, array $keywords, int $maxItemsPerFeed): int
    {
        // Ensure fetch_feed is available (e.g., in CLI or Cron context)
        if (!function_exists('fetch_feed')) {
            require_once ABSPATH . WPINC . '/feed.php';
        }

        $rss = fetch_feed($feedUrl);

        if (is_wp_error($rss)) {
            \RMSoftware\FeedEngine\Core\Logger::addLog("Erro ao processar o feed: {$feedUrl}. Detalhe: " . $rss->get_error_message(), 'error');
            return -1;
        }

        $maxItems = $rss->get_item_quantity(0);
        $rssItems = $rss->get_items(0, $maxItems);
        $insertedCount = 0;

        // Recupera a categoria de destino das configurações
        $settings = get_option('feed_engine_settings', []);
        $targetCategory = is_array($settings) && isset($settings['target_category']) ? (int) $settings['target_category'] : 0;
        $postCategory = $targetCategory > 0 ? [$targetCategory] : [];

        foreach ($rssItems as $item) {
            if ($insertedCount >= $maxItemsPerFeed) {
                break; // Stop processing if we reached the limit for this feed
            }

            $title = $item->get_title() ?? '';
            $content = $item->get_content() ?? '';
            $link = $item->get_permalink() ?? '';
            $guid = $item->get_id() ?? $link;
            
            // Tenta obter o nome do site original
            $feedTitle = $rss->get_title() ?? parse_url($link, PHP_URL_HOST) ?? 'Fonte Original';

            if ($this->matchesKeywords($title, $content, $keywords)) {
                if (!$this->postExists($guid, $link)) {
                    
                    // Extrai a URL da imagem antes de inserir o post
                    $imageUrl = '';
                    if ($enclosure = $item->get_enclosure()) {
                        $imageUrl = $enclosure->get_link() ?? '';
                    }

                    if (empty($imageUrl)) {
                        if (preg_match('/<img[^>]+src=[\'"]([^\'"]+)[\'"][^>]*>/i', $content, $matches)) {
                            $imageUrl = $matches[1];
                        }
                    }

                    // Deduplicação: Remove a primeira imagem do conteúdo se ela for a mesma que será usada como destacada
                    if (!empty($imageUrl)) {
                        $escapedUrl = preg_quote($imageUrl, '/');
                        // Substitui apenas a primeira ocorrência (limit: 1)
                        $content = preg_replace('/<img[^>]+src=[\'"]' . $escapedUrl . '[\'"][^>]*>/i', '', $content, 1) ?? $content;
                    }

                    // Verifica o tamanho do conteúdo final (sem tags HTML) para evitar rascunhos vazios
                    $plainContent = wp_strip_all_tags($content);
                    if (mb_strlen($plainContent) < 50) {
                        \RMSoftware\FeedEngine\Core\Logger::addLog("Post ignorado por falta de conteúdo: {$title} ({$link})", 'error');
                        continue;
                    }

                    // Envolve o conteúdo limpo na div de legibilidade
                    $wrappedContent = '<div class="fe-content-wrapper">' . $content . '</div>';
                    
                    // Adiciona a atribuição de fonte no final do conteúdo
                    $sourceAttribution = sprintf(
                        "<p><em>Fonte: <a href='%s' target='_blank' rel='nofollow'>%s</a></em></p>",
                        esc_url($link),
                        esc_html($feedTitle)
                    );
                    $contentWithSource = $wrappedContent . "\n\n" . $sourceAttribution;

                    $postId = wp_insert_post([
                        'post_title'    => wp_strip_all_tags($title),
                        'post_content'  => $contentWithSource,
                        'post_status'   => 'draft',
                        'post_type'     => 'post',
                        'post_category' => $postCategory,
                        'meta_input'    => [
                            '_original_feed_url' => $link,
                            '_feed_item_guid'    => $guid,
                        ],
                    ]);

                    if (!is_wp_error($postId) && $postId > 0) {
                        $insertedCount++;

                        if (!empty($imageUrl)) {
                            $this->setFeaturedImage((int) $postId, $imageUrl, wp_strip_all_tags($title));
                            // Pequeno delay para evitar Rate Limit ao baixar múltiplas imagens
                            usleep(500000); // 500ms (0.5 segundos)
                        }
                    }
                }
            }
        }

        return $insertedCount;
    }

    /**
     * Checks if any of the keywords exist in the title or content.
     *
     * @param string $title    The feed item title.
     * @param string $content  The feed item content.
     * @param array<string> $keywords The keywords to search for.
     * @return bool True if a match is found, false otherwise.
     */
    private function matchesKeywords(string $title, string $content, array $keywords): bool
    {
        if (empty($keywords)) {
            return true; // If no keywords provided, assume match all
        }

        $searchString = $title . ' ' . wp_strip_all_tags($content);

        foreach ($keywords as $keyword) {
            if (stripos($searchString, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if a post already exists based on GUID or Original URL.
     *
     * @param string $guid The feed item GUID.
     * @param string $link The feed item original URL.
     * @return bool True if the post exists, false otherwise.
     */
    private function postExists(string $guid, string $link): bool
    {
        global $wpdb;

        // Using raw SQL for performance at scale
        $sql = $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} 
             WHERE (meta_key = '_feed_item_guid' AND meta_value = %s) 
                OR (meta_key = '_original_feed_url' AND meta_value = %s) 
             LIMIT 1",
            $guid,
            $link
        );

        $exists = $wpdb->get_var($sql);

        return $exists !== null;
    }

    /**
     * Downloads an image from a URL and sets it as the featured image for a post.
     *
     * @param int $postId The ID of the post.
     * @param string $imageUrl The URL of the image to download.
     * @param string $postTitle The title of the post (used for the image title).
     * @return void
     */
    private function setFeaturedImage(int $postId, string $imageUrl, string $postTitle): void
    {
        $imageUrl = esc_url_raw($imageUrl);
        if (empty($imageUrl)) {
            return;
        }

        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Tenta fazer o sideload da imagem e retorna o ID do anexo
        $imageId = media_sideload_image($imageUrl, $postId, $postTitle, 'id');

        if (!is_wp_error($imageId)) {
            set_post_thumbnail($postId, $imageId);
        }
    }
}
