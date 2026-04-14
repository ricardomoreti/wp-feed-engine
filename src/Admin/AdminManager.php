<?php

declare(strict_types=1);

namespace RMSoftware\FeedEngine\Admin;

defined('ABSPATH') || exit;

/**
 * Class AdminManager
 * 
 * Responsável por gerenciar a interface administrativa do plugin (Nativa PHP).
 */
final class AdminManager
{
    /**
     * @var string Caminho absoluto do plugin.
     */
    private readonly string $pluginPath;

    /**
     * @var string URL base do plugin.
     */
    private readonly string $pluginUrl;

    /**
     * Retorna o caminho absoluto do plugin.
     *
     * @return string
     */
    public function getPluginPath(): string
    {
        return $this->pluginPath;
    }

    /**
     * Retorna a URL base do plugin.
     *
     * @return string
     */
    public function getPluginUrl(): string
    {
        return $this->pluginUrl;
    }

    /**
     * Construtor do AdminManager.
     *
     * @param string $pluginPath O caminho absoluto do plugin.
     * @param string $pluginUrl A URL base do plugin.
     */
    public function __construct(string $pluginPath, string $pluginUrl)
    {
        $this->pluginPath = rtrim($pluginPath, '/\\') . '/';
        $this->pluginUrl = rtrim($pluginUrl, '/') . '/';
    }

    /**
     * Inicializa os hooks do painel administrativo.
     *
     * @return void
     */
    public function init(): void
    {
        add_action('admin_menu', [$this, 'registerAdminMenu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);
        add_action('admin_init', [$this, 'checkCronFailsafe']);
    }

    /**
     * Failsafe: Garante que o cron job esteja agendado.
     *
     * @return void
     */
    public function checkCronFailsafe(): void
    {
        // Removido o agendamento automático forçado para respeitar a chave liga/desliga
    }

    /**
     * Registra o menu principal do plugin.
     *
     * @return void
     */
    public function registerAdminMenu(): void
    {
        add_menu_page(
            'Feed Engine Settings',
            'Feed Engine',
            'manage_options',
            'feed-engine',
            [$this, 'renderAdminPage'],
            'dashicons-rss', // Ícone personalizado
            30
        );
    }

    /**
     * Carrega os scripts necessários para a interface administrativa.
     *
     * @param string $hook O hook da página atual no admin.
     * @return void
     */
    public function enqueueScripts(string $hook): void
    {
        if ($hook !== 'toplevel_page_feed-engine') {
            return;
        }

        $scriptUrl = $this->pluginUrl . 'assets/js/admin.js';

        wp_enqueue_script(
            'feed-engine-admin-js',
            $scriptUrl,
            [],
            '0.4.0-alpha',
            true
        );

        wp_localize_script('feed-engine-admin-js', 'feedEngineSettings', [
            'restUrl'  => esc_url_raw(rest_url('feed-engine/v1/settings')),
            'syncUrl'  => esc_url_raw(rest_url('feed-engine/v1/sync')),
            'cleanUrl' => esc_url_raw(rest_url('feed-engine/v1/clean')),
            'nonce'    => wp_create_nonce('wp_rest'),
        ]);
    }

    /**
     * Renderiza o template PHP da página administrativa.
     *
     * @return void
     */
    public function renderAdminPage(): void
    {
        // Recupera as configurações atuais para preencher os campos
        $settings = get_option('feed_engine_settings', [
            'feeds_urls'         => [],
            'filter_keywords'    => [],
            'max_items_per_feed' => 10,
            'target_category'    => 0,
            'last_sync'          => 0,
            'cron_enabled'       => 'off',
            'cron_interval'      => 'hourly',
        ]);

        $feedsUrls = is_array($settings['feeds_urls'] ?? null) ? implode("\n", $settings['feeds_urls']) : '';
        $filterKeywords = is_array($settings['filter_keywords'] ?? null) ? implode("\n", $settings['filter_keywords']) : '';
        $maxItemsPerFeed = is_numeric($settings['max_items_per_feed'] ?? null) ? (int) $settings['max_items_per_feed'] : 10;
        $targetCategory = is_numeric($settings['target_category'] ?? null) ? (int) $settings['target_category'] : 0;
        $lastSync = !empty($settings['last_sync']) ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $settings['last_sync']) : 'Nunca';
        $cronEnabled = $settings['cron_enabled'] ?? 'off';
        $cronInterval = $settings['cron_interval'] ?? 'hourly';

        // Recupera todas as categorias para o select
        $categories = get_categories(['hide_empty' => false]);

        // Recupera os logs
        $logs = \RMSoftware\FeedEngine\Core\Logger::getLogs();

        // Dashboard Stats
        global $wpdb;
        $totalImported = (int) $wpdb->get_var("SELECT COUNT(post_id) FROM {$wpdb->postmeta} WHERE meta_key = '_original_feed_url'");
        
        $activeFeedsCount = is_array($settings['feeds_urls'] ?? null) ? count($settings['feeds_urls']) : 0;
        
        $nextSyncTimestamp = wp_next_scheduled('fe_scheduled_sync');
        
        if ($cronEnabled === 'off') {
            $nextSync = '<span style="color: #d63638;">' . __('Monitoramento Pausado', 'feed-engine') . '</span>';
        } else {
            $nextSync = $nextSyncTimestamp ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $nextSyncTimestamp) : __('Não agendado', 'feed-engine');
        }

        // Inclui o template
        include $this->pluginPath . 'templates/admin-settings.php';
    }
}
