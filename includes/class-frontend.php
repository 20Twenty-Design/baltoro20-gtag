<?php
/**
 * Prints the Google tag in <head>.
 */

defined( 'ABSPATH' ) || exit;

final class Baltoro20_GTag_Frontend {

	public static function init() {
		// Priority 1: consent defaults and the tag should load as early as possible.
		add_action( 'wp_head', array( __CLASS__, 'print_tag' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_events' ) );
	}

	/**
	 * Whether the tag should be printed for the current request.
	 */
	public static function should_output( array $settings ) {
		$output = ! empty( $settings['tag_ids'] );

		if ( $output && is_user_logged_in() && $settings['exclude_roles'] ) {
			$user = wp_get_current_user();
			if ( array_intersect( (array) $user->roles, $settings['exclude_roles'] ) ) {
				$output = false;
			}
		}

		if ( $output && ( is_customize_preview() || is_feed() || is_robots() || is_trackback() ) ) {
			$output = false;
		}

		/**
		 * Filter whether the Google tag is printed on this request.
		 *
		 * @param bool  $output
		 * @param array $settings
		 */
		return (bool) apply_filters( 'baltoro20_gtag_should_output', $output, $settings );
	}

	public static function print_tag() {
		$settings = Baltoro20_GTag_Settings::get();

		if ( ! self::should_output( $settings ) ) {
			return;
		}

		$ids     = $settings['tag_ids'];
		$lines   = array();
		$lines[] = 'window.dataLayer = window.dataLayer || [];';
		$lines[] = 'function gtag(){dataLayer.push(arguments);}';

		// Consent defaults must be set before the `config` calls.
		$lines = array_merge( $lines, self::consent_lines( $settings ) );

		$lines[] = "gtag('js', new Date());";

		if ( $settings['linker_domains'] ) {
			$lines[] = "gtag('set', 'linker', " . wp_json_encode( array( 'domains' => $settings['linker_domains'] ) ) . ');';
		}

		foreach ( $ids as $id ) {
			$config = array();

			if ( $settings['debug_mode'] && 0 === strpos( $id, 'G-' ) ) {
				$config['debug_mode'] = true;
			}

			/**
			 * Filter the config object passed to gtag('config', $id, ...).
			 *
			 * @param array  $config
			 * @param string $id       Tag ID, e.g. G-XXXX or AW-123.
			 * @param array  $settings
			 */
			$config = (array) apply_filters( 'baltoro20_gtag_config', $config, $id, $settings );

			$lines[] = $config
				? sprintf( "gtag('config', %s, %s);", wp_json_encode( $id ), wp_json_encode( $config ) )
				: sprintf( "gtag('config', %s);", wp_json_encode( $id ) );
		}

		/**
		 * Filter the inline gtag lines, e.g. to add `gtag('set', ...)` calls.
		 *
		 * @param string[] $lines
		 * @param array    $settings
		 */
		$lines = (array) apply_filters( 'baltoro20_gtag_inline_lines', $lines, $settings );

		echo "\n<!-- Baltoro20 GTag -->\n";
		wp_print_script_tag(
			array(
				'async' => true,
				'src'   => 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $ids[0] ),
			)
		);
		wp_print_inline_script_tag( implode( "\n", $lines ) );
		echo "<!-- /Baltoro20 GTag -->\n";
	}

	/**
	 * @return string[]
	 */
	private static function consent_lines( array $settings ) {
		$lines = array();
		$mode  = $settings['consent_mode'];

		if ( 'off' === $mode ) {
			return $lines;
		}

		$keys    = array( 'ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage' );
		$granted = array_fill_keys( $keys, 'granted' );
		$denied  = array_fill_keys( $keys, 'denied' );

		// Give a consent banner (CMP) time to send its `consent update`.
		$denied['wait_for_update'] = 500;

		switch ( $mode ) {
			case 'granted':
				$lines[] = "gtag('consent', 'default', " . wp_json_encode( $granted ) . ');';
				break;

			case 'denied_eea':
				// The more specific `region` default wins for visitors in those countries.
				$lines[] = "gtag('consent', 'default', " . wp_json_encode( $granted ) . ');';
				$lines[] = "gtag('consent', 'default', " . wp_json_encode( array_merge( $denied, array( 'region' => Baltoro20_GTag_Settings::EEA_REGIONS ) ) ) . ');';
				break;

			case 'denied':
			default:
				$lines[] = "gtag('consent', 'default', " . wp_json_encode( $denied ) . ');';
				break;
		}

		if ( $settings['ads_data_redaction'] ) {
			$lines[] = "gtag('set', 'ads_data_redaction', true);";
		}
		if ( $settings['url_passthrough'] ) {
			$lines[] = "gtag('set', 'url_passthrough', true);";
		}

		return $lines;
	}

	public static function enqueue_events() {
		$settings = Baltoro20_GTag_Settings::get();

		if ( ! $settings['event_tracking'] || ! self::should_output( $settings ) ) {
			return;
		}

		$args = version_compare( get_bloginfo( 'version' ), '6.3', '>=' )
			? array( 'strategy' => 'defer', 'in_footer' => true )
			: true;

		wp_enqueue_script(
			'baltoro20-gtag-events',
			BALTORO20_GTAG_URL . 'assets/js/events.js',
			array(),
			BALTORO20_GTAG_VERSION,
			$args
		);
	}
}
