<?php

declare(strict_types=1);

namespace RMSoftware\FeedEngine\API;

use WP_REST_Controller;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

defined('ABSPATH') || exit;

/**
 * Class SettingsController
 * 
 * Gerencia os endpoints REST para as configurações do Feed Engine.
 */
final class SettingsController extends WP_REST_Controller
{
    /**
     * @var string O namespace da API REST.
     */
    protected $namespace = 'feed-engine/v1';

    /**
     * @var string A rota base para as configurações.
     */
    protected $rest_base = 'settings';

    /**
     * Registra as rotas da API REST.
     *
     * @return void
     */
    public function register_routes(): void
    {
        register_rest_route($this->namespace, '/' . $this->rest_base, [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'getSettings'],
                'permission_callback' => [$this, 'checkPermissions'],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'saveSettings'],
                'permission_callback' => [$this, 'checkPermissions'],
                'args'                => $this->getEndpointArgs(),
            ],
        ]);

        register_rest_route($this->namespace, '/sync', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'triggerSync'],
                'permission_callback' => [$this, 'checkPermissions'],
            ],
        ]);

        register_rest_route($this->namespace, '/clean', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'cleanDrafts'],
                'permission_callback' => [$this, 'checkPermissions'],
            ],
        ]);
    }

    /**
     * Remove todos os rascunhos importados pelo plugin.
     *
     * @param WP_REST_Request $request A requisição REST.
     * @return WP_REST_Response A resposta contendo o resultado da limpeza.
     */
    public function cleanDrafts(WP_REST_Request $request): WP_REST_Response
    {
        $posts = get_posts([
            'post_type'      => 'post',
            'post_status'    => 'any',
            'meta_key'       => '_original_feed_url',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ]);

        $deletedCount = 0;
        foreach ($posts as $postId) {
            if (wp_delete_post($postId, true)) {
                $deletedCount++;
            }
        }

        \RMSoftware\FeedEngine\Core\Logger::addLog("Limpeza em massa: {$deletedCount} rascunhos removidos.", 'success');

        return rest_ensure_response([
            'message'       => sprintf(__('%d rascunhos removidos com sucesso.', 'feed-engine'), $deletedCount),
            'deleted_count' => $deletedCount,
        ]);
    }

    /**
     * Dispara a sincronização manual dos feeds.
     *
     * @param WP_REST_Request $request A requisição REST.
     * @return WP_REST_Response A resposta contendo o resultado da sincronização.
     */
    public function triggerSync(WP_REST_Request $request): WP_REST_Response
    {
        $processor = new \RMSoftware\FeedEngine\Fetcher\FeedProcessor();
        $insertedCount = $processor->processAllFeeds();

        return rest_ensure_response([
            'message'        => __('Sincronização concluída com sucesso.', 'feed-engine'),
            'inserted_count' => $insertedCount,
        ]);
    }

    /**
     * Verifica as permissões para acessar os endpoints.
     *
     * @return bool|WP_Error Retorna true se o usuário tiver permissão, caso contrário WP_Error.
     */
    public function checkPermissions(): bool|WP_Error
    {
        if (!current_user_can('manage_options')) {
            return new WP_Error(
                'rest_forbidden',
                __('Você não tem permissão para gerenciar as configurações.', 'feed-engine'),
                ['status' => rest_authorization_required_code()]
            );
        }

        return true;
    }

    /**
     * Recupera as configurações salvas.
     *
     * @param WP_REST_Request $request A requisição REST.
     * @return WP_REST_Response A resposta contendo as configurações.
     */
    public function getSettings(WP_REST_Request $request): WP_REST_Response
    {
        $settings = get_option('feed_engine_settings', [
            'feeds_urls'         => [],
            'filter_keywords'    => [],
            'max_items_per_feed' => 10,
            'target_category'    => 0,
            'last_sync'          => 0,
            'cron_enabled'       => 'off',
            'cron_interval'      => 'hourly',
        ]);

        return rest_ensure_response([
            'feeds_urls'         => is_array($settings['feeds_urls'] ?? null) ? $settings['feeds_urls'] : [],
            'filter_keywords'    => is_array($settings['filter_keywords'] ?? null) ? $settings['filter_keywords'] : [],
            'max_items_per_feed' => is_numeric($settings['max_items_per_feed'] ?? null) ? (int) $settings['max_items_per_feed'] : 10,
            'target_category'    => is_numeric($settings['target_category'] ?? null) ? (int) $settings['target_category'] : 0,
            'last_sync'          => is_numeric($settings['last_sync'] ?? null) ? (int) $settings['last_sync'] : 0,
            'cron_enabled'       => $settings['cron_enabled'] ?? 'off',
            'cron_interval'      => $settings['cron_interval'] ?? 'hourly',
        ]);
    }

    /**
     * Salva as configurações enviadas.
     *
     * @param WP_REST_Request $request A requisição REST.
     * @return WP_REST_Response A resposta de sucesso ou erro.
     */
    public function saveSettings(WP_REST_Request $request): WP_REST_Response
    {
        $feedsUrls = $request->get_param('feeds_urls');
        $filterKeywords = $request->get_param('filter_keywords');
        $maxItemsPerFeed = (int) $request->get_param('max_items_per_feed');
        $targetCategory = (int) $request->get_param('target_category');
        $cronEnabled = $request->get_param('cron_enabled') === 'on' ? 'on' : 'off';
        $cronInterval = sanitize_text_field($request->get_param('cron_interval') ?: 'hourly');

        // Sanitização e Deduplicação de URLs
        $sanitizedUrls = [];
        if (is_array($feedsUrls)) {
            foreach ($feedsUrls as $url) {
                $cleanUrl = esc_url_raw(rtrim(strtolower(trim((string) $url)), '/'));
                if (!empty($cleanUrl)) {
                    $sanitizedUrls[] = $cleanUrl;
                }
            }
        }
        $sanitizedUrls = array_values(array_unique($sanitizedUrls));

        // Sanitização e Deduplicação de Keywords
        $sanitizedKeywords = [];
        if (is_array($filterKeywords)) {
            foreach ($filterKeywords as $keyword) {
                $cleanKeyword = sanitize_text_field((string) $keyword);
                // Remove caracteres especiais que podem quebrar regex/buscas (mantém letras, números, espaços e hifens)
                $cleanKeyword = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', $cleanKeyword);
                $cleanKeyword = trim($cleanKeyword ?? '');
                if (!empty($cleanKeyword)) {
                    $sanitizedKeywords[] = $cleanKeyword;
                }
            }
        }
        $sanitizedKeywords = array_values(array_unique($sanitizedKeywords));

        $maxItemsPerFeed = max(1, $maxItemsPerFeed); // Garante no mínimo 1

        $currentSettings = get_option('feed_engine_settings', []);
        $lastSync = is_array($currentSettings) && isset($currentSettings['last_sync']) ? $currentSettings['last_sync'] : 0;

        $newSettings = [
            'feeds_urls'         => $sanitizedUrls,
            'filter_keywords'    => $sanitizedKeywords,
            'max_items_per_feed' => $maxItemsPerFeed,
            'target_category'    => $targetCategory,
            'last_sync'          => $lastSync,
            'cron_enabled'       => $cronEnabled,
            'cron_interval'      => $cronInterval,
        ];

        update_option('feed_engine_settings', $newSettings);

        // Lógica de Agendamento
        if ($cronEnabled === 'off') {
            wp_clear_scheduled_hook('fe_scheduled_sync');
        } else {
            $nextScheduled = wp_next_scheduled('fe_scheduled_sync');
            $currentSchedule = wp_get_schedule('fe_scheduled_sync');

            if (!$nextScheduled || $currentSchedule !== $cronInterval) {
                wp_clear_scheduled_hook('fe_scheduled_sync');
                wp_schedule_event(time(), $cronInterval, 'fe_scheduled_sync');
            }
        }

        return rest_ensure_response($newSettings);
    }

    /**
     * Retorna os argumentos esperados para o endpoint POST.
     *
     * @return array<string, mixed>
     */
    private function getEndpointArgs(): array
    {
        return [
            'feeds_urls' => [
                'type'        => 'array',
                'description' => 'Lista de URLs dos feeds.',
                'items'       => [
                    'type'   => 'string',
                    'format' => 'uri',
                ],
                'required'    => true,
            ],
            'filter_keywords' => [
                'type'        => 'array',
                'description' => 'Lista de termos de filtro.',
                'items'       => [
                    'type' => 'string',
                ],
                'required'    => true,
            ],
        ];
    }
}
