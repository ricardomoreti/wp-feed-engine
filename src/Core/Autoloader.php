<?php

declare(strict_types=1);

namespace RMSoftware\FeedEngine\Core;

defined('ABSPATH') || exit;

/**
 * Custom PSR-4 Autoloader for the Feed Engine plugin.
 * 
 * Eliminates the need for Composer in the core plugin while maintaining
 * a standard and performant autoloading mechanism.
 */
class Autoloader
{
    /**
     * @var string The project's root namespace.
     */
    private string $prefix = 'RMSoftware\\FeedEngine\\';

    /**
     * @var string The base directory for the namespace prefix.
     */
    private string $baseDir;

    /**
     * Constructor.
     *
     * @param string $baseDir The base directory for the namespace.
     */
    public function __construct(string $baseDir)
    {
        $this->baseDir = rtrim($baseDir, '/') . '/';
    }

    /**
     * Register the autoloader with the SPL autoloader stack.
     *
     * @return void
     */
    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    /**
     * Loads the class file for a given class name.
     *
     * @param string $class The fully-qualified class name.
     * @return void
     */
    public function loadClass(string $class): void
    {
        // Does the class use the namespace prefix?
        $len = strlen($this->prefix);
        if (strncmp($this->prefix, $class, $len) !== 0) {
            // No, move to the next registered autoloader
            return;
        }

        // Get the relative class name
        $relativeClass = substr($class, $len);

        // Replace the namespace prefix with the base directory, replace namespace
        // separators with directory separators in the relative class name, append
        // with .php
        $file = $this->baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        // If the file exists, require it
        if (file_exists($file)) {
            require $file;
        }
    }
}
