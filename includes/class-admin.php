<?php
/**
 * Settings > Analytics admin page.
 */

defined( 'ABSPATH' ) || exit;

final class Baltoro20_GTag_Admin {

	const PAGE = 'baltoro20-gtag';

	/** @var string Hook suffix of the settings page. */
	private static $hook = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'missing_id_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BALTORO20_GTAG_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		self::$hook = add_options_page(
			__( 'Analytics & Ad Tracking', 'baltoro20-gtag' ),
			__( 'Analytics', 'baltoro20-gtag' ),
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

		add_settings_section( 'tags', __( 'Tracking IDs', 'baltoro20-gtag' ), array( __CLASS__, 'tags_intro' ), self::PAGE );
		add_settings_section( 'consent', __( 'Cookie consent', 'baltoro20-gtag' ), array( __CLASS__, 'consent_intro' ), self::PAGE );
		add_settings_section( 'advanced', __( 'More options', 'baltoro20-gtag' ), '__return_false', self::PAGE );

		$fields = array(
			array( 'tag_ids', __( 'Your IDs', 'baltoro20-gtag' ), 'tags' ),
			array( 'exclude_roles', __( 'Don’t count visits from', 'baltoro20-gtag' ), 'tags' ),
			array( 'consent_mode', __( 'When to start tracking', 'baltoro20-gtag' ), 'consent' ),
			array( 'consent_extras', __( 'Before a visitor accepts', 'baltoro20-gtag' ), 'consent' ),
			array( 'linker_domains', __( 'Your other websites', 'baltoro20-gtag' ), 'advanced' ),
			array( 'event_tracking', __( 'Button & form tracking', 'baltoro20-gtag' ), 'advanced' ),
			array( 'debug_mode', __( 'Test mode', 'baltoro20-gtag' ), 'advanced' ),
		);

		foreach ( $fields as $field ) {
			add_settings_field(
				$field[0],
				$field[1],
				array( __CLASS__, 'field_' . $field[0] ),
				self::PAGE,
				$field[2],
				array( 'class' => 'b20gt-row-' . $field[0] )
			);
		}
	}

	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_style( 'baltoro20-gtag-admin', BALTORO20_GTAG_URL . 'assets/admin/admin.css', array(), BALTORO20_GTAG_VERSION );
		wp_enqueue_script( 'baltoro20-gtag-admin', BALTORO20_GTAG_URL . 'assets/admin/admin.js', array(), BALTORO20_GTAG_VERSION, true );
		wp_localize_script(
			'baltoro20-gtag-admin',
			'baltoro20Gtag',
			array(
				'types' => array(
					'G'  => __( 'Google Analytics', 'baltoro20-gtag' ),
					'AW' => __( 'Google Ads', 'baltoro20-gtag' ),
					'DC' => __( 'Floodlight', 'baltoro20-gtag' ),
					'GT' => __( 'Google tag', 'baltoro20-gtag' ),
				),
				'gtm'     => __( 'Tag Manager IDs aren’t supported', 'baltoro20-gtag' ),
				'unknown' => __( 'Doesn’t look like a valid ID', 'baltoro20-gtag' ),
			)
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap b20gt">
			<header class="b20gt-header">
				<img src="<?php echo esc_url( BALTORO20_GTAG_URL . 'assets/img/logo-mark.svg' ); ?>" alt="Baltoro20" width="74" height="32">
				<div>
					<h1><?php esc_html_e( 'Analytics & Ad Tracking', 'baltoro20-gtag' ); ?></h1>
					<p><?php esc_html_e( 'Connect this site to Google Analytics and Google Ads.', 'baltoro20-gtag' ); ?></p>
				</div>
			</header>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::PAGE );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<p class="b20gt-version">
				<?php
				printf(
					/* translators: %s: plugin version */
					esc_html__( 'Baltoro20 Analytics v%s', 'baltoro20-gtag' ),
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

	/**
	 * List of text inputs with "add" and "remove" buttons.
	 *
	 * @param string   $key         Option key.
	 * @param string[] $values      Saved values.
	 * @param string   $placeholder Input placeholder.
	 * @param string   $add_label   Add button text.
	 * @param bool     $detect      Show a badge naming the detected ID type.
	 */
	private static function repeater( $key, array $values, $placeholder, $add_label, $detect = false ) {
		if ( ! $values ) {
			$values = array( '' );
		}

		$row = static function ( $value ) use ( $key, $placeholder, $detect ) {
			ob_start();
			?>
			<div class="b20gt-item">
				<input type="text" class="regular-text code" name="<?php echo self::name( $key ); ?>[]" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" aria-label="<?php echo esc_attr( $placeholder ); ?>" spellcheck="false" autocomplete="off">
				<?php if ( $detect ) : ?>
					<span class="b20gt-badge" aria-live="polite"></span>
				<?php endif; ?>
				<button type="button" class="button-link b20gt-remove" aria-label="<?php esc_attr_e( 'Remove', 'baltoro20-gtag' ); ?>">
					<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
				</button>
			</div>
			<?php
			return ob_get_clean();
		};

		printf( '<div class="b20gt-repeater"%s>', $detect ? ' data-detect="1"' : '' );
		echo '<div class="b20gt-items">';
		foreach ( $values as $value ) {
			echo $row( $value ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}
		echo '</div>';
		echo '<template>' . $row( '' ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput
		printf(
			'<button type="button" class="button b20gt-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> %s</button>',
			esc_html( $add_label )
		);
		echo '</div>';
	}

	public static function tags_intro() {
		echo '<p>' . esc_html__( 'Add the ID from each Google service you want this site to report to.', 'baltoro20-gtag' ) . '</p>';
	}

	public static function field_tag_ids() {
		$s = Baltoro20_GTag_Settings::get();
		self::repeater( 'tag_ids', $s['tag_ids'], 'G-XXXXXXXXXX', __( 'Add another ID', 'baltoro20-gtag' ), true );
		?>
		<details class="b20gt-help">
			<summary><?php esc_html_e( 'Where do I find my ID?', 'baltoro20-gtag' ); ?></summary>
			<ul>
				<li><?php echo wp_kses( __( '<strong>Google Analytics</strong>: Admin → Data streams → your website. Copy the <em>Measurement ID</em> (starts with <code>G-</code>).', 'baltoro20-gtag' ), self::allowed_html() ); ?></li>
				<li><?php echo wp_kses( __( '<strong>Google Ads</strong>: Tools → Data manager → Google tag. Copy the tag ID (starts with <code>AW-</code>).', 'baltoro20-gtag' ), self::allowed_html() ); ?></li>
				<li><?php echo wp_kses( __( '<strong>Floodlight</strong> (Campaign Manager): IDs start with <code>DC-</code>.', 'baltoro20-gtag' ), self::allowed_html() ); ?></li>
			</ul>
		</details>
		<?php
	}

	public static function field_exclude_roles() {
		$s = Baltoro20_GTag_Settings::get();
		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Don’t count visits from', 'baltoro20-gtag' ) . '</legend><div class="b20gt-roles">';
		foreach ( wp_roles()->get_names() as $role => $label ) {
			printf(
				'<label><input type="checkbox" name="%s[]" value="%s" %s> %s</label>',
				self::name( 'exclude_roles' ),
				esc_attr( $role ),
				checked( in_array( $role, $s['exclude_roles'], true ), true, false ),
				esc_html( translate_user_role( $label ) )
			);
		}
		echo '</div><p class="description">' . esc_html__( 'Logged-in people with these roles won’t show up in your reports, so your own team’s visits don’t skew the numbers.', 'baltoro20-gtag' ) . '</p></fieldset>';
	}

	public static function consent_intro() {
		echo '<p>' . esc_html__( 'If your site shows a cookie banner, choose whether tracking waits for the visitor to accept. Most banners (Complianz, CookieYes, Cookiebot and similar) tell Google automatically when a visitor accepts.', 'baltoro20-gtag' ) . '</p>';
	}

	public static function field_consent_mode() {
		$s       = Baltoro20_GTag_Settings::get();
		$options = array(
			'off'        => array(
				__( 'Always track', 'baltoro20-gtag' ),
				__( 'No cookie banner on this site.', 'baltoro20-gtag' ),
			),
			'denied_eea' => array(
				__( 'Ask visitors in Europe first', 'baltoro20-gtag' ),
				__( 'Visitors in the EU, UK and Switzerland must accept first. Everyone else is tracked right away.', 'baltoro20-gtag' ),
			),
			'denied'     => array(
				__( 'Ask every visitor first', 'baltoro20-gtag' ),
				__( 'Nobody is fully tracked until they accept cookies.', 'baltoro20-gtag' ),
			),
			'granted'    => array(
				__( 'Track by default, let visitors opt out', 'baltoro20-gtag' ),
				__( 'Tracking starts right away; your banner can turn it off.', 'baltoro20-gtag' ),
			),
		);
		echo '<fieldset class="b20gt-choices"><legend class="screen-reader-text">' . esc_html__( 'When to start tracking', 'baltoro20-gtag' ) . '</legend>';
		foreach ( $options as $value => $text ) {
			printf(
				'<label class="b20gt-choice"><input type="radio" name="%s" value="%s" %s><span><strong>%s</strong><small>%s</small></span></label>',
				self::name( 'consent_mode' ),
				esc_attr( $value ),
				checked( $s['consent_mode'], $value, false ),
				esc_html( $text[0] ),
				esc_html( $text[1] )
			);
		}
		echo '</fieldset>';
	}

	public static function field_consent_extras() {
		$s = Baltoro20_GTag_Settings::get();
		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Before a visitor accepts', 'baltoro20-gtag' ) . '</legend>';
		self::checkbox( 'ads_data_redaction', $s, __( 'Don’t store ad click details', 'baltoro20-gtag' ), __( 'Stricter privacy. Some ad conversions may not be counted.', 'baltoro20-gtag' ) );
		self::checkbox( 'url_passthrough', $s, __( 'Keep ad click details in page links', 'baltoro20-gtag' ), __( 'Helps Google Ads count conversions without cookies.', 'baltoro20-gtag' ) );
		echo '</fieldset>';
	}

	public static function field_linker_domains() {
		$s = Baltoro20_GTag_Settings::get();
		self::repeater( 'linker_domains', $s['linker_domains'], 'shop.example.com', __( 'Add another website', 'baltoro20-gtag' ) );
		echo '<p class="description">' . esc_html__( 'If visitors move between this site and another site you own (for example a separate shop or booking site), add it here so the trip counts as one visit. Leave empty if you don’t need this.', 'baltoro20-gtag' ) . '</p>';
	}

	public static function field_event_tracking() {
		$s = Baltoro20_GTag_Settings::get();
		self::checkbox( 'event_tracking', $s, __( 'Let marked buttons and forms report to Google', 'baltoro20-gtag' ) );
		?>
		<details class="b20gt-help">
			<summary><?php esc_html_e( 'How to mark a button or form (for developers)', 'baltoro20-gtag' ); ?></summary>
			<p><?php echo wp_kses( __( 'Add <code>data-gtag-event</code> with an event name. Any other <code>data-gtag-…</code> attribute is sent along with it.', 'baltoro20-gtag' ), self::allowed_html() ); ?></p>
			<pre><code>&lt;a href="/contact" data-gtag-event="generate_lead"&gt;Contact us&lt;/a&gt;

&lt;form data-gtag-event="conversion" data-gtag-send-to="AW-123456789/AbCdEf"&gt;</code></pre>
		</details>
		<?php
	}

	public static function field_debug_mode() {
		$s = Baltoro20_GTag_Settings::get();
		self::checkbox( 'debug_mode', $s, __( 'Show visits live in Google Analytics DebugView', 'baltoro20-gtag' ), __( 'Use this while checking your setup, then turn it off.', 'baltoro20-gtag' ) );
	}

	private static function checkbox( $key, array $s, $label, $hint = '' ) {
		printf(
			'<label class="b20gt-check"><input type="checkbox" name="%s" value="1" %s> <span>%s%s</span></label>',
			self::name( $key ),
			checked( ! empty( $s[ $key ] ), true, false ),
			esc_html( $label ),
			$hint ? '<small>' . esc_html( $hint ) . '</small>' : ''
		);
	}

	private static function allowed_html() {
		return array(
			'code'   => array(),
			'strong' => array(),
			'em'     => array(),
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
			esc_html__( 'Analytics isn’t tracking anything yet because no Google ID has been added.', 'baltoro20-gtag' ),
			esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ),
			esc_html__( 'Add your ID', 'baltoro20-gtag' )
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
