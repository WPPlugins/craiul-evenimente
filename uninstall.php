<?php
/**
 * La ștergerea pluginului: setările, instanțele widgetului, cache-ul
 * (transientele `craiul_evenimente_*`) și reîmprospătările programate.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

wp_unschedule_hook('craiul_evenimente_refresh');
delete_option('craiul_evenimente_settings');
delete_option('widget_craiul_evenimente');

// Transientele nu au un API care să le șteargă după prefix, deci o cerere
// directă, o singură dată, la ștergerea pluginului.
global $wpdb;
if ($wpdb instanceof wpdb) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- curățenia la dezinstalare; nimic de pus în cache.
    $wpdb->query(
        (string) $wpdb->prepare(
            'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
            $wpdb->options,
            $wpdb->esc_like('_transient_craiul_evenimente_') . '%',
            $wpdb->esc_like('_transient_timeout_craiul_evenimente_') . '%'
        )
    );
}
