<?php
/**
 * Plugin Name: Resort 360 View
 * Description: Manage resort 360-degree panorama scenes and embed them on WordPress pages with a shortcode.
 * Version: 1.0.0
 * Author: Resort 360 View
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: resort-360-view
 *
 * @package Resort360View
 */

if (!defined('ABSPATH')) {
    exit;
}

define('R360_VERSION', '1.0.0');
define('R360_PLUGIN_FILE', __FILE__);
define('R360_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('R360_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once R360_PLUGIN_DIR . 'includes/class-r360-plugin.php';
require_once R360_PLUGIN_DIR . 'includes/class-r360-storage.php';
require_once R360_PLUGIN_DIR . 'includes/class-r360-admin.php';
require_once R360_PLUGIN_DIR . 'includes/class-r360-frontend.php';

register_activation_hook(__FILE__, array('R360_Plugin', 'activate'));
register_deactivation_hook(__FILE__, array('R360_Plugin', 'deactivate'));

add_action('plugins_loaded', array('R360_Plugin', 'init'));
