<?php
/**
 * Plugin Name:       Craiul: evenimente
 * Plugin URI:        https://craiul.ro/ro/widget
 * Description:       Evenimentele din Craiova de pe craiul.ro: săptămâna în oraș sau evenimentele unui local, cu link spre fiecare. Shortcode [craiul_evenimente] sau widget.
 * Version:           1.1.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Craiul
 * Author URI:        https://craiul.ro
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       craiul-evenimente
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

define('CRAIUL_EVENIMENTE_VERSION', '1.1.1');
define('CRAIUL_EVENIMENTE_FILE', __FILE__);

/*
 * Adresa serviciului. Se poate muta din wp-config.php (de exemplu pe un mediu
 * de test) cu `define('CRAIUL_EVENIMENTE_API_URL', 'https://…/embed/v1/events');`.
 */
if (!defined('CRAIUL_EVENIMENTE_API_URL')) {
    define('CRAIUL_EVENIMENTE_API_URL', 'https://api.craiul.ro/embed/v1/events');
}

require_once __DIR__ . '/includes/class-event-card.php';
require_once __DIR__ . '/includes/class-snapshot.php';
require_once __DIR__ . '/includes/class-local.php';
require_once __DIR__ . '/includes/class-feed.php';
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-renderer.php';
require_once __DIR__ . '/includes/class-widget.php';
require_once __DIR__ . '/includes/class-plugin.php';

\Craiul\Evenimente\Plugin::boot();
