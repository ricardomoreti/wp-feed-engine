<?php
/**
 * Plugin Name:       Feed Engine
 * Plugin URI:        https://github.com/ricardomoreti/wp-feed-engine
 * Description:       Ingestão automatizada de feeds RSS com filtragem inteligente por palavras-chave.
 * Version:           0.1.0-alpha
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            Ricardo Moreti
 * Author URI:        https://rmsoftware.com.br
 * License:           GPL v2 or later
 * Text Domain:       feed-engine
 * Domain Path:       /languages
 * Namespace:         RMSoftware\FeedEngine
 */

declare(strict_types=1);

namespace RMSoftware\FeedEngine;

use RMSoftware\FeedEngine\Core\Autoloader;
use RMSoftware\FeedEngine\Core\Plugin;

defined('ABSPATH') || exit;

/**
 * Main Plugin Class
 * Follows Singleton Pattern for reliability and clean access.
 */
final class FeedEngine
{
    /**
     * @var string Plugin version.
     */
    public const VERSION = 'v1.0.0';

    /**
     * @var self|null The single instance of the class.
     */
    private static ?self $instance = null;

    /**
     * @var Plugin The orchestrator instance.
     */
    private Plugin $plugin;

    /**
     * Get the orchestrator instance.
     *
     * @return Plugin
     */
    public function getPlugin(): Plugin
    {
        return $this->plugin;
    }

    /**
     * Get instance of the class.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor is private to prevent multiple instances.
     */
    private function __construct()
    {
        $this->setupAutoloader();
        $this->initPlugin();
        $this->registerHooks();
    }

    /**
     * Sets up the custom PSR-4 autoloader.
     *
     * @return void
     */
    private function setupAutoloader(): void
    {
        require_once __DIR__ . '/src/Core/Autoloader.php';
        
        $autoloader = new Autoloader(__DIR__ . '/src');
        $autoloader->register();
    }

    /**
     * Initializes the core orchestrator.
     *
     * @return void
     */
    private function initPlugin(): void
    {
        $this->plugin = new Plugin(
            self::VERSION,
            __DIR__,
            plugin_dir_url(__FILE__)
        );

        add_action('plugins_loaded', [$this->plugin, 'init']);
    }

    /**
     * Registers activation and deactivation hooks.
     *
     * @return void
     */
    private function registerHooks(): void
    {
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
    }

    /**
     * Plugin activation routine.
     *
     * @return void
     */
    public function activate(): void
    {
        if (!wp_next_scheduled('fe_scheduled_sync')) {
            wp_schedule_event(time(), 'hourly', 'fe_scheduled_sync');
        }
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation routine.
     *
     * @return void
     */
    public function deactivate(): void
    {
        $timestamp = wp_next_scheduled('fe_scheduled_sync');
        if ($timestamp !== false) {
            wp_unschedule_event($timestamp, 'fe_scheduled_sync');
        }
        flush_rewrite_rules();
    }
}

// Kickstart the engine
FeedEngine::getInstance();
