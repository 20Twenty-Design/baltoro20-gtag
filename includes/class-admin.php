<?php
/**
 * Settings > GTag admin page.
 */

defined( 'ABSPATH' ) || exit;

final class Baltoro20_GTag_Admin {

	const PAGE = 'baltoro20-gtag';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_notices', array( __CLASS__, 'missing_id_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BALTORO20_GTAG_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		add_options_page(
			__( 'Google Tag', 'baltoro20-gtag' ),
			__( 'GTag', 'baltoro20-gtag' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register() {
		register_setting(
			self::PAGE,
			BALTORO20_GTAG_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Baltoro20_GTag_Settings', 'sanitize' ),
				'default'           => Baltoro20_GTag_Settings::defaults(),
			)
		);

		add_settings_section( 'tags', __( 'Tags', 'baltoro20-gtag' ), '__return_false', self::PAGE );
		add_settings_section( 'consent', __( 'Consent Mode v2', 'baltoro20-gtag' ), array( __CLASS__, 'consent_intro' ), self::PAGE );
		add_settings_section( 'advanced', __( 'Advanced', 'baltoro20-gtag' ), '__return_false', self::PAGE );

		$fields = array(
			array( 'tag_ids', __( 'Tag IDs', 'baltoro20-gtag' ), 'tags' ),
			array( 'exclude_roles', __( 'Do not track', 'baltoro20-gtag' ), 'tags' ),
			array( 'consent_mode', __( 'Default consent', 'baltoro20-gtag' ), 'consent' ),
			array( 'consent_extras', __( 'When consent is denied', 'baltoro20-gtag' ), 'consent' ),
			array( 'linker_domains', __( 'Cross-domain linking', 'baltoro20-gtag' ), 'advanced' ),
			array( 'event_tracking', __( 'Click/form events', 'baltoro20-gtag' ), 'advanced' ),
			array( 'debug_mode', __( 'GA4 DebugView', 'baltoro20-gtag' ), 'advanced' ),
		);

		foreach ( $fields as $field ) {
			add_settings_field(
				$field[0],
				$field[1],
				array( __CLASS__, 'field_' . $field[0] ),
				self::PAGE,
				$field[2],
				array( 'label_for' => 'b20gt-' . $field[0] )
			);
		}
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Google Tag (gtag.js)', 'baltoro20-gtag' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::PAGE );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<p class="description">
				<?php
				printf(
					/* translators: %s: plugin version */
					esc_html__( 'Baltoro20 GTag v%s', 'baltoro20-gtag' ),
					esc_html( BALTORO20_GTAG_VERSION )
				);
				?>
			</p>
		</div>
		<?php
	}

	private static function name( $key ) {
		return esc_attr( BALTORO20_GTAG_OPTION . '[' . $key . ']' );
	}

	public static function field_tag_ids() {
		$s = Baltoro20_GTag_Settings::get();
		printf(
			'<textarea id="b20gt-tag_ids" name="%s" rows="4" cols="40" class="code" placeholder="G-XXXXXXXXXX&#10;AW-123456789">%s</textarea>',
			self::name( 'tag_ids' ),
			esc_textarea( implode( "\n", $s['tag_ids'] ) )
		);
		echo '<p class="description">' . esc_html__( 'One per line. GA4 (G-), Google Ads (AW-), Floodlight (DC-) or Google tag (GT-). The first ID loads gtag.js; every ID gets its own config call.', 'baltoro20-gtag' ) . '</p>';
	}

	public static function field_exclude_roles() {
		$s = Baltoro20_GTag_Settings::get();
		echo '<fieldset id="b20gt-exclude_roles">';
		foreach ( wp_roles()->get_names() as $role => $label ) {
			printf(
				'<label><input type="checkbox" name="%s[]" value="%s" %s> %s</label><br>',
				self::name( 'exclude_roles' ),
				esc_attr( $role ),
				checked( in_array( $role, $s['exclude_roles'], true ), true, false ),
				esc_html( translate_user_role( $label ) )
			);
		}
		echo '<p class="description">' . esc_html__( 'Logged-in users with these roles are not tracked.', 'baltoro20-gtag' ) . '</p></fieldset>';
	}

	public static function consent_intro() {
		echo '<p>' . esc_html__( 'Sets consent defaults before any tag fires. Your cookie banner (CMP) must send gtag(\'consent\', \'update\', ...) when the visitor accepts.', 'baltoro20-gtag' ) . '</p>';
	}

	public static function field_consent_mode() {
		$s       = Baltoro20_GTag_Settings::get();
		$options = array(
			'off'        => __( 'Off: do not set consent defaults', 'baltoro20-gtag' ),
			'denied_eea' => __( 'Denied in EEA, UK and Switzerland; granted elsewhere', 'baltoro20-gtag' ),
			'denied'     => __( 'Denied everywhere until the visitor accepts', 'baltoro20-gtag' ),
			'granted'    => __( 'Granted everywhere', 'baltoro20-gtag' ),
		);
		printf( '<select id="b20gt-consent_mode" name="%s">', self::name( 'consent_mode' ) );
		foreach ( $options as $value => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $s['consent_mode'], $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	public static function field_consent_extras() {
		$s = Baltoro20_GTag_Settings::get();
		echo '<fieldset id="b20gt-consent_extras">';
		self::checkbox( 'ads_data_redaction', $s, __( 'Redact ad click identifiers (ads_data_redaction)', 'baltoro20-gtag' ) );
		echo '<br>';
		self::checkbox( 'url_passthrough', $s, __( 'Pass ad click info through URLs (url_passthrough)', 'baltoro20-gtag' ) );
		echo '<p class="description">' . esc_html__( 'Only used when Consent Mode is on.', 'baltoro20-gtag' ) . '</p></fieldset>';
	}

	public static function field_linker_domains() {
		$s = Baltoro20_GTag_Settings::get();
		printf(
			'<textarea id="b20gt-linker_domains" name="%s" rows="3" cols="40" class="code" placeholder="shop.example.com">%s</textarea>',
			self::name( 'linker_domains' ),
			esc_textarea( implode( "\n", $s['linker_domains'] ) )
		);
		echo '<p class="description">' . esc_html__( 'Other domains that share the same session (one per line). Leave empty if not needed.', 'baltoro20-gtag' ) . '</p>';
	}

	public static function field_event_tracking() {
		$s = Baltoro20_GTag_Settings::get();
		self::checkbox( 'event_tracking', $s, __( 'Enable data-attribute events', 'baltoro20-gtag' ), 'b20gt-event_tracking' );
		echo '<p class="description">' . wp_kses(
			__( 'Add <code>data-gtag-event="generate_lead"</code> to any link, button or form. Extra <code>data-gtag-*</code> attributes become event parameters, e.g. <code>data-gtag-send-to="AW-123/AbC"</code> for an Ads conversion.', 'baltoro20-gtag' ),
			array( 'code' => array() )
		) . '</p>';
	}

	public static function field_debug_mode() {
		$s = Baltoro20_GTag_Settings::get();
		self::checkbox( 'debug_mode', $s, __( 'Send GA4 hits to DebugView (turn off when done)', 'baltoro20-gtag' ), 'b20gt-debug_mode' );
	}

	private static function checkbox( $key, array $s, $label, $id = '' ) {
		printf(
			'<label><input type="checkbox" %s name="%s" value="1" %s> %s</label>',
			$id ? 'id="' . esc_attr( $id ) . '"' : '',
			self::name( $key ),
			checked( ! empty( $s[ $key ] ), true, false ),
			esc_html( $label )
		);
	}

	public static function missing_id_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'dashboard' ), true ) ) {
			return;
		}
		if ( Baltoro20_GTag_Settings::get()['tag_ids'] ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Baltoro20 GTag is active but has no tag ID, so nothing is tracked.', 'baltoro20-gtag' ),
			esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ),
			esc_html__( 'Add one', 'baltoro20-gtag' )
		);
	}

	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ),
				esc_html__( 'Settings', 'baltoro20-gtag' )
			)
		);
		return $links;
	}
}
