<?php
/**
 * Plugin Name:       Baltoro20 GTag
 * Plugin URI:        https://github.com/20Twenty-Design/baltoro20-gtag
 * Description:       Google tag (gtag.js) for GA4, Google Ads, Floodlight and Google tag IDs, with Consent Mode v2 and auto-updates from GitHub.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            20Twenty Design
 * Author URI:        https://20twentydesign.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       baltoro20-gtag
 */

defined( 'ABSPATH' ) || exit;

define( 'BALTORO20_GTAG_VERSION', '1.0.0' );
define( 'BALTORO20_GTAG_FILE', __FILE__ );
define( 'BALTORO20_GTAG_DIR', plugin_dir_path( __FILE__ ) );
define( 'BALTORO20_GTAG_URL', plugin_dir_url( __FILE__ ) );
define( 'BALTORO20_GTAG_OPTION', 'baltoro20_gtag_settings' );

require_once BALTORO20_GTAG_DIR . 'includes/class-settings.php';
require_once BALTORO20_GTAG_DIR . 'includes/class-frontend.php';
require_once BALTORO20_GTAG_DIR . 'includes/class-admin.php';
require_once BALTORO20_GTAG_DIR . 'includes/class-updater.php';

Baltoro20_GTag_Updater::init();

add_action(
	'plugins_loaded',
	static function () {
		if ( is_admin() ) {
			Baltoro20_GTag_Admin::init();
		} else {
			Baltoro20_GTag_Frontend::init();
		}
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		add_option( BALTORO20_GTAG_OPTION, Baltoro20_GTag_Settings::defaults() );
	}
);
