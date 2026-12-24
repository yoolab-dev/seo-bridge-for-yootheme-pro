<?php

/**
 * Plugin Name:       Yoolab SEO Bridge for YOOtheme Pro
 * Description:       Feeds your SEO plugin with values from YOOtheme Pro layouts and dynamic templates, and adds typed structured data (Event, Product, Local business, Video).
 * Version:           0.6.0
 * Author:            Lucas C.S.
 * Author URI:        https://github.com/lucascouts
 * Requires at least: 6.4
 * Requires PHP:      8.3
 * License:           MIT
 * License URI:       https://opensource.org/license/mit
 * Text Domain:       yoolab-seo-bridge-for-yootheme-pro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

spl_autoload_register(static function (string $class): void {
    $map = ['SeoBridge\\Core\\' => __DIR__ . '/core/src/', 'SeoBridge\\WordPress\\' => __DIR__ . '/src/'];

    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

// Up to 0.5.0 the plugin lived in another folder: WordPress sees that copy as a second plugin, and
// both together would print every tag twice. This one waits until the older copy is deactivated.
if (SeoBridge\WordPress\OlderCopy::active()) {
    add_action('admin_notices', [SeoBridge\WordPress\OlderCopy::class, 'notice']);

    return;
}

SeoBridge\WordPress\Plugin::boot(__DIR__);
