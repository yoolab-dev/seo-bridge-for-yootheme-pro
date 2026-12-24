<?php

declare(strict_types=1);

namespace SeoBridge\WordPress;

/**
 * The plugin folder was "seo-bridge-for-yootheme-pro" up to 0.5.0. WordPress identifies a plugin by its
 * folder, so a site that installs this version may have both copies active. The plugin stores nothing
 * of its own (elements live in YOOtheme's layouts), so there is no data to move: this copy only waits.
 */
final class OlderCopy
{
    public const PLUGIN = 'seo-bridge-for-yootheme-pro/seo-bridge-for-yootheme-pro.php';

    /** Whether the older copy is active on this site or network-wide, and still on disk. */
    public static function active(): bool
    {
        $network = is_multisite() ? get_site_option('active_sitewide_plugins', []) : [];

        return self::listed(get_option('active_plugins', []), $network) && is_file(WP_PLUGIN_DIR . '/' . self::PLUGIN);
    }

    /**
     * @param mixed $site    list of plugin files
     * @param mixed $network plugin file => activation time
     */
    public static function listed(mixed $site, mixed $network): bool
    {
        return (is_array($site) && in_array(self::PLUGIN, $site, true)) || (is_array($network) && isset($network[self::PLUGIN]));
    }

    public static function notice(): void
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        printf(
            '<div class="notice notice-warning"><p>%s</p></div>',
            esc_html__('Yoolab SEO Bridge for YOOtheme Pro is waiting: the older copy, “SEO Bridge for YOOtheme Pro”, is still active. Deactivate and delete the older copy. Your SEO and Schema elements are kept.', 'yoolab-seo-bridge-for-yootheme-pro'),
        );
    }
}
