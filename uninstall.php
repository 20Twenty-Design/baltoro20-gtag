<?php
/**
 * Removes plugin data when the plugin is deleted from wp-admin.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'baltoro20_gtag_settings' );
delete_site_option( 'baltoro20_gtag_settings' );

// Update checker cache.
delete_site_option( 'external_updates-baltoro20-gtag' );
