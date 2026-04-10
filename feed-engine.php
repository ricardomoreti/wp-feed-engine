<?php
/**
 * Plugin Name:       Feed Engine
 * Plugin URI:        https://github.com/ricardomoreti/wp-feed-engine
 * Description:       Ingestão automatizada de feeds RSS com filtragem inteligente por palavras-chave.
 * Version:           0.1.0-alpha
 * Requires at least: 6.4
 * Requires PHP:      8.4
 * Author:            Ricardo Moreti
 * Author URI:        https://rmsoftware.com.br
 * License:           GPL v2 or later
 * Text Domain:       feed-engine
 * Domain Path:       /languages
 * Namespace:         RMSoftware\FeedEngine
 */

declare(strict_types=1);

namespace RMSoftware\FeedEngine;

defined('ABSPATH') || exit;

/**
 * Main Plugin Class
 * Follows Singleton Pattern for reliability and clean access.
 */
final class FeedEngine {
    
    private static ?FeedEngine $instance = null;

    /**
     * Get instance of the class.
     */
    public static function getInstance(): FeedEngine {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor is private to prevent multiple instances.
     */
    private function __construct() {
        // Initialization logic will go here
        add_action('plugins_loaded', [$this, 'init']);
    }

    public function init(): void {
        // Entry point for hooks and functionality
    }
}

// Kickstart the engine
FeedEngine::getInstance();