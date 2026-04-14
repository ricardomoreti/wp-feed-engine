<?php

declare(strict_types=1);

namespace RMSoftware\FeedEngine\Core;

defined('ABSPATH') || exit;

/**
 * Orchestrator class for the Feed Engine plugin.
 * 
 * Acts as the central brain, initializing and bootstrapping
 * all sub-modules (Admin, API, Fetcher, etc.).
 */
final class Plugin
{
    /**
     * @var string The plugin version.
     */
    private readonly string $version;

    /**
     * @var string The absolute path to the plugin directory.
     */
    private readonly string $pluginPath;

    /**
     * @var string The URL to the plugin directory.
     */
    private readonly string $pluginUrl;

    /**
     * @var array<string, mixed> The plugin settings.
     */
    private array $settings;

    /**
     * Get the plugin version.
     *
     * @return string
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * Get the absolute path to the plugin directory.
     *
     * @return string
     */
    public function getPluginPath(): string
    {
        return $this->pluginPath;
    }

    /**
     * Get the URL to the plugin directory.
     *
     * @return string
     */
    public function getPluginUrl(): string
    {
        return $this->pluginUrl;
    }

    /**
     * Get the plugin settings.
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        return $this->settings;
    }

    /**
     * Constructor.
     *
     * @param string $version    The version of the plugin.
     * @param string $pluginPath The absolute path to the plugin root.
     * @param string $pluginUrl  The URL to the plugin root.
     */
    public function __construct(string $version, string $pluginPath, string $pluginUrl)
    {
        $this->version = $version;
        $this->pluginPath = rtrim($pluginPath, '/\\') . '/';
        $this->pluginUrl = rtrim($pluginUrl, '/') . '/';
    }

    /**
     * Bootstraps the plugin by initializing all necessary sub-systems.
     *
     * @return void
     */
    public function init(): void
    {
        $this->loadSettings();
        $this->initAdmin();
        $this->initRestApi();
        $this->initFetcher();
        
        // Setup activation and deactivation hooks
        $this->setupHooks();
    }

    /**
     * Loads the plugin settings from the database.
     *
     * @return void
     */
    private function loadSettings(): void
    {
        $defaultSettings = [
            'feeds_urls'      => [],
            'filter_keywords' => [],
            'last_sync'       => 0,
        ];

        $settings = get_option('feed_engine_settings', $defaultSettings);
        $this->settings = is_array($settings) ? array_merge($defaultSettings, $settings) : $defaultSettings;
    }

    /**
     * Initializes the Admin dashboard and settings.
     *
     * @return void
     */
    private function initAdmin(): void
    {
        if (is_admin()) {
            $adminManager = new \RMSoftware\FeedEngine\Admin\AdminManager($this->pluginPath, $this->pluginUrl);
            $adminManager->init();
        }
    }

    /**
     * Initializes the REST API endpoints.
     *
     * @return void
     */
    private function initRestApi(): void
    {
        add_action('rest_api_init', function (): void {
            $settingsController = new \RMSoftware\FeedEngine\API\SettingsController();
            $settingsController->register_routes();
        });
    }

    /**
     * Initializes the Feed Fetcher engine.
     *
     * @return void
     */
    private function initFetcher(): void
    {
        // Instantiate Fetcher engine
        // The actual processing will be triggered via cron jobs or API endpoints later.
        $feedProcessor = new \RMSoftware\FeedEngine\Fetcher\FeedProcessor();
    }

    /**
     * Sets up plugin activation and deactivation hooks.
     *
     * @return void
     */
    private function setupHooks(): void
    {
        add_filter('cron_schedules', [$this, 'registerCustomCronIntervals']);
        add_action('fe_scheduled_sync', [$this, 'handleCronSync']);
        add_action('wp_enqueue_scripts', [$this, 'enqueueFrontendScripts']);
    }

    /**
     * Registers custom cron intervals.
     *
     * @param array<string, array<string, string|int>> $schedules
     * @return array<string, array<string, string|int>>
     */
    public function registerCustomCronIntervals(array $schedules): array
    {
        $schedules['15min'] = [
            'interval' => 900,
            'display'  => __('A cada 15 minutos', 'feed-engine'),
        ];
        $schedules['30min'] = [
            'interval' => 1800,
            'display'  => __('A cada 30 minutos', 'feed-engine'),
        ];
        $schedules['12hours'] = [
            'interval' => 43200,
            'display'  => __('A cada 12 horas', 'feed-engine'),
        ];
        return $schedules;
    }

    /**
     * Handles the scheduled cron synchronization.
     *
     * @return void
     */
    public function handleCronSync(): void
    {
        $processor = new \RMSoftware\FeedEngine\Fetcher\FeedProcessor();
        $processor->processAllFeeds();
    }

    /**
     * Enqueues frontend styles for imported posts to improve readability.
     *
     * @return void
     */
    public function enqueueFrontendScripts(): void
    {
        if (is_single()) {
            $originalUrl = get_post_meta(get_the_ID(), '_original_feed_url', true);
            
            if (!empty($originalUrl)) {
                wp_enqueue_style(
                    'feed-engine-content-css',
                    $this->pluginUrl . 'assets/css/content.css',
                    [],
                    $this->version
                );
            }
        }
    }
}
