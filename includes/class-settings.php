<?php
/**
 * Settings storage, defaults and sanitizing.
 */

defined( 'ABSPATH' ) || exit;

final class Baltoro20_GTag_Settings {

	/**
	 * Accepted gtag.js destination prefixes.
	 * G- = GA4, AW- = Google Ads, DC- = Floodlight (Campaign Manager), GT- = Google tag.
	 */
	const TAG_ID_PATTERN = '/^(G|AW|DC|GT)-[A-Z0-9-]{4,}$/';

	/** EEA + UK + Switzerland, ISO 3166-1 alpha-2. */
	const EEA_REGIONS = array(
		'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE',
		'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
		'IS', 'LI', 'NO', 'GB', 'CH',
	);

	const CONSENT_MODES = array( 'off', 'denied', 'denied_eea', 'granted' );

	public static function defaults() {
		return array(
			'tag_ids'            => array(),
			'consent_mode'       => 'off',
			'url_passthrough'    => false,
			'ads_data_redaction' => false,
			'linker_domains'     => array(),
			'exclude_roles'      => array( 'administrator' ),
			'debug_mode'         => false,
			'event_tracking'     => true,
		);
	}

	public static function get() {
		$saved = get_option( BALTORO20_GTAG_OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Settings API sanitize callback.
	 *
	 * @param mixed $input Raw POSTed values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		// Tag IDs: one per line or comma separated.
		$invalid = array();
		$ids     = array();
		foreach ( self::split_list( $input['tag_ids'] ?? '' ) as $id ) {
			$id = strtoupper( $id );
			if ( preg_match( self::TAG_ID_PATTERN, $id ) ) {
				$ids[] = $id;
			} else {
				$invalid[] = $id;
			}
		}
		$out['tag_ids'] = array_values( array_unique( $ids ) );

		if ( $invalid ) {
			add_settings_error(
				BALTORO20_GTAG_OPTION,
				'invalid_tag_ids',
				sprintf(
					/* translators: %s: list of rejected IDs */
					__( 'These IDs weren’t saved because they don’t look right: %s. IDs start with G- (Google Analytics), AW- (Google Ads), DC- (Floodlight) or GT- (Google tag). Tag Manager (GTM-) IDs aren’t supported.', 'baltoro20-gtag' ),
					esc_html( implode( ', ', $invalid ) )
				)
			);
		}

		$mode                = sanitize_key( $input['consent_mode'] ?? 'off' );
		$out['consent_mode'] = in_array( $mode, self::CONSENT_MODES, true ) ? $mode : 'off';

		foreach ( array( 'url_passthrough', 'ads_data_redaction', 'debug_mode', 'event_tracking' ) as $flag ) {
			$out[ $flag ] = ! empty( $input[ $flag ] );
		}

		$domains = array();
		foreach ( self::split_list( $input['linker_domains'] ?? '' ) as $domain ) {
			$host = wp_parse_url( ( false === strpos( $domain, '//' ) ? 'https://' : '' ) . $domain, PHP_URL_HOST );
			if ( $host ) {
				$domains[] = strtolower( $host );
			}
		}
		$out['linker_domains'] = array_values( array_unique( $domains ) );

		$valid_roles          = array_keys( wp_roles()->get_names() );
		$roles                = array_map( 'sanitize_key', (array) ( $input['exclude_roles'] ?? array() ) );
		$out['exclude_roles'] = array_values( array_intersect( $roles, $valid_roles ) );

		return $out;
	}

	/**
	 * @param string|array $value Newline/comma separated string or array.
	 * @return string[]
	 */
	private static function split_list( $value ) {
		if ( is_array( $value ) ) {
			$value = implode( "\n", $value );
		}
		$parts = preg_split( '/[\s,]+/', (string) $value );
		return array_values( array_filter( array_map( 'sanitize_text_field', $parts ) ) );
	}
}
