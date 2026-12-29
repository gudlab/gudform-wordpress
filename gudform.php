<?php
/**
 * Plugin Name:       GudForm
 * Plugin URI:        https://github.com/gudlab/gudform-wordpress
 * Description:       Embed hosted GudForm forms with a Gutenberg block or the [gudform] shortcode.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            GudLab
 * Author URI:        https://www.gudform.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gudform
 * Domain Path:       /languages
 *
 * Dual-licensed MIT and GPL-2.0-or-later. MIT is GPL-compatible; the plugin
 * header uses GPL-2.0-or-later so WordPress.org can distribute it.
 *
 * @package GudForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GUDFORM_VERSION', '1.0.0' );
define( 'GUDFORM_PLUGIN_FILE', __FILE__ );
define( 'GUDFORM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GUDFORM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GUDFORM_API_BASE', 'https://gudform.com/api/v1' );
define( 'GUDFORM_EMBED_BASE', 'https://www.gudform.com' );

require_once GUDFORM_PLUGIN_DIR . 'includes/class-gudform-api.php';
require_once GUDFORM_PLUGIN_DIR . 'includes/class-gudform-settings.php';
require_once GUDFORM_PLUGIN_DIR . 'includes/class-gudform-rest.php';
require_once GUDFORM_PLUGIN_DIR . 'includes/class-gudform-embed.php';
require_once GUDFORM_PLUGIN_DIR . 'includes/class-gudform-plugin.php';

GudForm_Plugin::instance()->init();
