<?php
/**
 * Admin: settings page (General, Texts, Scripts & exemptions, Cookies & scanner, Consent log).
 *
 * @package SF_Consent
 */

defined( 'ABSPATH' ) || exit;

class FRCM_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_frcm_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_frcm_export', array( __CLASS__, 'export' ) );
		add_action( 'wp_ajax_frcm_save_scan', array( __CLASS__, 'save_scan' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
	}

	/**
	 * Credit line in the admin footer of the plugin page.
	 */
	public static function footer_text( $text ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'settings_page_chicus-consent-mode' === $screen->id ) {
			return 'Chicus Consent Mode is made by <a href="https://chicus.ro" target="_blank" rel="noopener">chicus.ro</a> &ndash; free and open source (GPL). Useful? <a href="' . esc_url( FRCM_DONATE ) . '" target="_blank" rel="noopener">Buy me a coffee</a>.';
		}
		return $text;
	}

	public static function row_meta( $links, $file ) {
		if ( plugin_basename( FRCM_FILE ) === $file ) {
			$links[] = '<a href="https://chicus.ro" target="_blank" rel="noopener">Made by chicus.ro</a>';
			$links[] = '<a href="' . esc_url( FRCM_DONATE ) . '" target="_blank" rel="noopener">Buy me a coffee</a>';
		}
		return $links;
	}

	public static function menu() {
		add_options_page( 'Chicus Consent Mode', 'Chicus Consent Mode', 'manage_options', 'chicus-consent-mode', array( __CLASS__, 'page' ) );
	}

	private static function get() {
		$saved = get_option( 'frcm_settings', array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), frcm_defaults() );
	}

	public static function notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'settings_page_chicus-consent-mode' ), true ) ) {
			return;
		}
		$s = self::get();
		if ( 'live' === $s['mode'] && ( defined( 'COOKIEBOT_PLUGIN_VERSION' ) || class_exists( 'cybot\cookiebot\lib\Cookiebot_WP' ) || frcm_is_plugin_active( 'cookiebot/cookiebot.php' ) ) ) {
			echo '<div class="notice notice-warning"><p><strong>Chicus Consent Mode:</strong> Cookiebot is still active. Its scripts are removed from the page, but please deactivate the Cookiebot plugin to avoid conflicts.</p></div>';
		}
		if ( 'test' === $s['mode'] && 'settings_page_chicus-consent-mode' === $screen->id ) {
			echo '<div class="notice notice-info"><p><strong>Chicus Consent Mode is in TEST mode.</strong> Visitors see nothing. Open any page with <code>?frcm_test=1</code> to test the banner.</p></div>';
		}
	}

	/* ------------------------------------------------------------------ */

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'frcm_save' );
		$s   = self::get();
		$in  = wp_unslash( $_POST ); // phpcs:ignore
		$tab = isset( $in['tab'] ) ? sanitize_key( $in['tab'] ) : 'general';

		if ( 'general' === $tab ) {
			$s['mode']               = in_array( $in['mode'], array( 'off', 'test', 'live' ), true ) ? $in['mode'] : 'test';
			$s['policy_url']         = esc_url_raw( $in['policy_url'] );
			$s['lifetime_days']      = max( 1, min( 395, (int) $in['lifetime_days'] ) );
			$s['position']           = in_array( $in['position'], array( 'bar', 'box-left', 'box-right', 'modal' ), true ) ? $in['position'] : 'bar';
			$s['color_primary']      = sanitize_hex_color( $in['color_primary'] ) ? $in['color_primary'] : '#1a56db';
			$s['color_text']         = sanitize_hex_color( $in['color_text'] ) ? $in['color_text'] : '#1f2937';
			$s['color_bg']           = sanitize_hex_color( $in['color_bg'] ) ? $in['color_bg'] : '#ffffff';
			$s['show_reopen']        = empty( $in['show_reopen'] ) ? 0 : 1;
			$s['credit']             = empty( $in['credit'] ) ? 0 : 1;
			$s['implied']            = empty( $in['implied'] ) ? 0 : 1;
			$s['reopen_position']    = 'right' === $in['reopen_position'] ? 'right' : 'left';
			$s['gcm_wait']           = max( 0, min( 2000, (int) $in['gcm_wait'] ) );
			$s['url_passthrough']    = empty( $in['url_passthrough'] ) ? 0 : 1;
			$s['ads_data_redaction'] = empty( $in['ads_data_redaction'] ) ? 0 : 1;
			$s['compat_events']      = empty( $in['compat_events'] ) ? 0 : 1;
			$s['remove_cookiebot']   = empty( $in['remove_cookiebot'] ) ? 0 : 1;
			$s['log_enabled']        = empty( $in['log_enabled'] ) ? 0 : 1;
			$s['log_retention_days'] = max( 30, (int) $in['log_retention_days'] );
			$s['force_lang']         = in_array( $in['force_lang'], array( '', 'en', 'ro', 'de', 'uk' ), true ) ? $in['force_lang'] : '';
			if ( ! empty( $in['bump_revision'] ) ) {
				$s['revision'] = (int) $s['revision'] + 1;
			}
		} elseif ( 'texts' === $tab ) {
			$lang = in_array( $in['lang'], array( 'en', 'ro', 'de', 'uk' ), true ) ? $in['lang'] : 'en';
			$def  = frcm_default_texts();
			$vals = array();
			foreach ( array_keys( $def['en'] ) as $k ) {
				$v = isset( $in['t'][ $k ] ) ? sanitize_textarea_field( $in['t'][ $k ] ) : '';
				if ( '' !== $v && ( ! isset( $def[ $lang ][ $k ] ) || $v !== $def[ $lang ][ $k ] ) ) {
					$vals[ $k ] = $v;
				}
			}
			$s['texts'][ $lang ] = $vals;
		} elseif ( 'scripts' === $tab ) {
			$ov = array();
			foreach ( frcm_vendors() as $k => $v ) {
				$val = isset( $in['vendor'][ $k ] ) ? sanitize_key( $in['vendor'][ $k ] ) : '';
				if ( in_array( $val, array( 'off', 'necessary', 'preferences', 'statistics', 'marketing' ), true ) ) {
					$ov[ $k ] = $val;
				}
			}
			$s['vendor_overrides'] = $ov;
			$s['custom_rules']     = sanitize_textarea_field( $in['custom_rules'] );
			$s['exemptions']       = sanitize_textarea_field( $in['exemptions'] );
			$s['exempt_handles']   = sanitize_text_field( $in['exempt_handles'] );
		} elseif ( 'cookies' === $tab ) {
			$s['cookies_manual'] = sanitize_textarea_field( $in['cookies_manual'] );
		}
		update_option( 'frcm_settings', $s, false );
		wp_safe_redirect( admin_url( 'options-general.php?page=chicus-consent-mode&tab=' . $tab . '&saved=1' ) );
		exit;
	}

	/* ------------------------------------------------------------------ */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = self::get();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general'; // phpcs:ignore
		$tabs = array(
			'general' => 'General',
			'texts'   => 'Banner texts',
			'scripts' => 'Scripts & exemptions',
			'cookies' => 'Cookies & scanner',
			'log'     => 'Consent log',
			'help'    => 'Setup & Google',
		);
		echo '<div class="wrap"><h1>Chicus Consent Mode <span style="font-size:13px;color:#646970">v' . esc_html( FRCM_VERSION ) . '</span></h1>';
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore
			echo '<div class="notice notice-success is-dismissible"><p>Saved. If you use a page cache (LiteSpeed, WP Rocket, Cloudflare), purge it.</p></div>';
		}
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $k => $label ) {
			echo '<a class="nav-tab' . ( $k === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'options-general.php?page=chicus-consent-mode&tab=' . $k ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		$m = 'tab_' . $tab;
		if ( method_exists( __CLASS__, $m ) ) {
			self::$m( $s );
		}
		echo '</div>';
	}

	private static function form_open( $tab ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'frcm_save' );
		echo '<input type="hidden" name="action" value="frcm_save"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
	}

	private static function row( $label, $html, $help = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $html . ( $help ? '<p class="description">' . wp_kses_post( $help ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore
	}

	private static function check( $name, $val ) {
		return '<label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $val ), true, false ) . '> Enabled</label>';
	}

	private static function select( $name, $opts, $val ) {
		$h = '<select name="' . esc_attr( $name ) . '">';
		foreach ( $opts as $k => $l ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $val, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $h . '</select>';
	}

	private static function tab_general( $s ) {
		self::form_open( 'general' );
		echo '<table class="form-table">';
		self::row( 'Mode', self::select( 'mode', array( 'off' => 'Off', 'test' => 'Test (only with ?frcm_test=1)', 'live' => 'Live (all visitors)' ), $s['mode'] ), 'Use <strong>Test</strong> while another consent tool is still active: append <code>?frcm_test=1</code> to any URL. In test requests the old Cookiebot code is removed and this banner is shown.' );
		self::row( 'Cookie policy URL', '<input type="url" class="regular-text" name="policy_url" value="' . esc_attr( $s['policy_url'] ) . '">', 'Put <code>[frcm_cookie_table]</code> and <code>[frcm_settings_link]</code> on that page.' );
		self::row( 'Consent lifetime (days)', '<input type="number" name="lifetime_days" min="1" max="395" value="' . esc_attr( $s['lifetime_days'] ) . '">', 'Max. 13 months recommended.' );
		self::row( 'Consent revision', '<strong>' . (int) $s['revision'] . '</strong> &nbsp; <label><input type="checkbox" name="bump_revision" value="1"> Increase on save (everyone is asked again)</label>' );
		self::row( 'Banner position', self::select( 'position', array( 'bar' => 'Bottom bar', 'box-left' => 'Box bottom left', 'box-right' => 'Box bottom right', 'modal' => 'Centered modal' ), $s['position'] ) );
		self::row( 'Colors', '<input type="text" name="color_primary" value="' . esc_attr( $s['color_primary'] ) . '" size="8"> buttons &nbsp; <input type="text" name="color_text" value="' . esc_attr( $s['color_text'] ) . '" size="8"> text &nbsp; <input type="text" name="color_bg" value="' . esc_attr( $s['color_bg'] ) . '" size="8"> background' );
		self::row( 'Floating "cookie settings" button', self::check( 'show_reopen', $s['show_reopen'] ) . ' &nbsp; ' . self::select( 'reopen_position', array( 'left' => 'Left', 'right' => 'Right' ), $s['reopen_position'] ), 'Users must be able to change their choice. If disabled, add <code>[frcm_settings_link]</code> in the footer.' );
		self::row( 'Implied consent on interaction', self::check( 'implied', $s['implied'] ), 'Off by default. When on, the first click outside the banner or a scroll counts as "accept all" (logged as "implied"). Implied consent is not valid consent under the GDPR in the EU – use it only where you have assessed it is allowed.' );
		self::row( 'Show "made by chicus.ro" in the banner', self::check( 'credit', $s['credit'] ), 'Optional, off by default. A small credit link under the banner text.' );
		self::row( 'Language', self::select( 'force_lang', array( '' => 'Automatic (site language)', 'en' => 'English', 'ro' => 'Română', 'de' => 'Deutsch', 'uk' => 'Українська' ), $s['force_lang'] ) );
		echo '</table><h2>Google Consent Mode v2</h2><table class="form-table">';
		self::row( 'wait_for_update (ms)', '<input type="number" name="gcm_wait" min="0" max="2000" value="' . esc_attr( $s['gcm_wait'] ) . '">' );
		self::row( 'URL passthrough', self::check( 'url_passthrough', $s['url_passthrough'] ), 'Keeps gclid/wbraid in URLs when cookies are refused (better Google Ads measurement).' );
		self::row( 'Ads data redaction', self::check( 'ads_data_redaction', $s['ads_data_redaction'] ), 'Redacts ad click IDs when marketing is refused.' );
		self::row( 'Cookiebot-compatible dataLayer events', self::check( 'compat_events', $s['compat_events'] ), 'Also pushes <code>cookie_consent_marketing</code>, <code>cookie_consent_statistics</code>, <code>cookie_consent_preferences</code>, <code>cookie_consent_update</code> so existing GTM triggers keep working. Always pushes <code>frcm_consent_update</code>.' );
		self::row( 'Remove Cookiebot / old consent defaults', self::check( 'remove_cookiebot', $s['remove_cookiebot'] ) );
		echo '</table><h2>Consent log</h2><table class="form-table">';
		self::row( 'Store consent records', self::check( 'log_enabled', $s['log_enabled'] ), 'Proof of consent: random consent ID, date, choices, banner revision, anonymised IP, page.' );
		self::row( 'Keep records (days)', '<input type="number" name="log_retention_days" min="30" value="' . esc_attr( $s['log_retention_days'] ) . '">' );
		echo '</table>';
		submit_button();
		echo '</form>';
	}

	private static function tab_texts( $s ) {
		$lang  = isset( $_GET['lang'] ) && in_array( $_GET['lang'], array( 'en', 'ro', 'de', 'uk' ), true ) ? $_GET['lang'] : frcm_lang(); // phpcs:ignore
		$texts = frcm_texts( $lang );
		echo '<p>';
		foreach ( array( 'en' => 'English', 'ro' => 'Română', 'de' => 'Deutsch', 'uk' => 'Українська' ) as $k => $l ) {
			echo $k === $lang ? '<strong>' . esc_html( $l ) . '</strong> | ' : '<a href="' . esc_url( admin_url( 'options-general.php?page=chicus-consent-mode&tab=texts&lang=' . $k ) ) . '">' . esc_html( $l ) . '</a> | ';
		}
		echo '</p>';
		self::form_open( 'texts' );
		echo '<input type="hidden" name="lang" value="' . esc_attr( $lang ) . '"><table class="form-table">';
		foreach ( $texts as $k => $v ) {
			$field = strlen( $v ) > 80
				? '<textarea name="t[' . esc_attr( $k ) . ']" rows="4" class="large-text">' . esc_textarea( $v ) . '</textarea>'
				: '<input type="text" class="regular-text" name="t[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '">';
			self::row( $k, $field );
		}
		echo '</table><p class="description">The first layer must mention ad personalisation (required by Google for EEA traffic). Empty a field to restore the default.</p>';
		submit_button();
		echo '</form>';
	}

	private static function exemption_warnings( $s ) {
		$warn    = array();
		$vendors = frcm_vendors();
		foreach ( frcm_parse_lines( $s['exemptions'], 1 ) as $p ) {
			foreach ( $vendors as $v ) {
				if ( 'block' !== $v['mode'] || ! in_array( $v['category'], array( 'marketing', 'statistics' ), true ) ) {
					continue;
				}
				foreach ( array_merge( $v['src'], $v['inline'] ) as $needle ) {
					if ( '' !== $needle && ( false !== stripos( $needle, $p[0] ) || false !== stripos( $p[0], $needle ) ) ) {
						$warn[ $p[0] ] = $v['name'] . ' (' . $v['category'] . ')';
					}
				}
			}
			if ( empty( $p[1] ) ) {
				$warn[ $p[0] . ' ' ] = 'no reason given';
			}
		}
		return $warn;
	}

	private static function tab_scripts( $s ) {
		self::form_open( 'scripts' );
		echo '<h2>Known services</h2><p>How each service is handled. <em>Consent Mode</em> = always loads, respects Google Consent Mode. <em>Consent API</em> = always loads, receives the vendor consent signal. <em>Blocked</em> = not loaded until the category is accepted.</p>';
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Service</th><th>Default</th><th>Override</th></tr></thead><tbody>';
		$labels = array( 'consent_mode' => 'Consent Mode', 'api' => 'Consent API', 'block' => 'Blocked', 'remove' => 'Removed' );
		$ov     = is_array( $s['vendor_overrides'] ) ? $s['vendor_overrides'] : array();
		foreach ( frcm_vendors() as $k => $v ) {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- self::select() escapes its output.
			echo '<tr><td>' . esc_html( $v['name'] ) . '</td><td>' . esc_html( $v['category'] . ' / ' . $labels[ $v['mode'] ] ) . '</td><td>'
				. self::select( 'vendor[' . $k . ']', array( '' => 'Default', 'necessary' => 'Necessary (never block)', 'preferences' => 'Preferences', 'statistics' => 'Statistics', 'marketing' => 'Marketing', 'off' => 'Ignore (not handled)' ), isset( $ov[ $k ] ) ? $ov[ $k ] : '' )
				. '</td></tr>';
			// phpcs:enable
		}
		echo '</tbody></table>';
		echo '<h2>Custom rules</h2><p>One per line: <code>text to match | category</code>. Matches script URL, inline script code or iframe URL. Categories: preferences, statistics, marketing, necessary.</p>';
		echo '<textarea name="custom_rules" rows="5" class="large-text code" placeholder="widget.example.com | preferences">' . esc_textarea( $s['custom_rules'] ) . '</textarea>';

		echo '<h2>Exemptions (always loaded, regardless of consent)</h2>';
		echo '<p>One per line: <code>text to match | reason</code>. A reason is required for your records. Use only for strictly necessary code or cases you have assessed. You can also mark any script tag with <code>data-frcm="exempt"</code>.</p>';
		$warn = self::exemption_warnings( $s );
		if ( $warn ) {
			echo '<div class="notice notice-warning inline"><p><strong>Check these exemptions:</strong></p><ul style="list-style:disc;margin-left:20px">';
			foreach ( $warn as $p => $why ) {
				echo '<li><code>' . esc_html( trim( $p ) ) . '</code> – ' . esc_html( $why ) . ( 'no reason given' === $why ? '' : '. Loading it without consent may break GDPR/ePrivacy rules.' ) . '</li>';
			}
			echo '</ul></div>';
		}
		echo '<textarea name="exemptions" rows="6" class="large-text code" placeholder="zcga.js | CRM lead attribution (GCLID) – decided by site owner">' . esc_textarea( $s['exemptions'] ) . '</textarea>';
		echo '<p><label>Exempt WordPress script handles (comma separated): <input type="text" class="regular-text" name="exempt_handles" value="' . esc_attr( $s['exempt_handles'] ) . '"></label></p>';
		echo '<h2>Google Tag Manager</h2><p>Tags fired inside GTM are not blocked by the page filter. In GTM set <em>Consent settings → Require additional consent</em>: Meta/TikTok/LinkedIn tags → <code>ad_storage</code>; Hotjar → <code>analytics_storage</code>. Google tags (GA4, Ads) need no change.</p>';
		submit_button();
		echo '</form>';
	}

	private static function tab_cookies( $s ) {
		if ( empty( $s['scan_token'] ) ) {
			$s['scan_token'] = wp_generate_password( 24, false );
			update_option( 'frcm_settings', $s, false );
		}
		$scan  = is_array( $s['scan'] ) ? $s['scan'] : array();
		$pages = array( home_url( '/' ) );
		foreach ( get_pages( array( 'number' => 12, 'sort_column' => 'menu_order' ) ) as $p ) {
			$pages[] = get_permalink( $p );
		}
		if ( function_exists( 'wc_get_products' ) ) {
			foreach ( wc_get_products( array( 'limit' => 2, 'status' => 'publish' ) ) as $prod ) {
				$pages[] = get_permalink( $prod->get_id() );
			}
		}
		$domains = array();
		foreach ( frcm_vendors() as $k => $v ) {
			$domains[ $k ] = array_merge( isset( $v['domains'] ) ? $v['domains'] : array(), $v['src'] );
		}
		echo '<h2>Cookie scanner</h2><p>Loads up to ' . count( $pages ) . ' pages of this site in hidden frames with all categories accepted, then records first-party cookies, local storage keys and third-party services. Takes about 10 seconds per page.</p>';
		echo '<p><button type="button" class="button button-primary" id="frcm-scan">Scan now</button> <span id="frcm-scan-status"></span></p>';
		if ( ! empty( $scan['date'] ) ) {
			echo '<p>Last scan: <strong>' . esc_html( $scan['date'] ) . '</strong>, ' . (int) $scan['pages'] . ' pages.</p>';
			if ( ! empty( $scan['unknown_hosts'] ) ) {
				echo '<div class="notice notice-warning inline"><p><strong>Unclassified third-party services</strong> (add a custom rule or exemption): <code>' . esc_html( implode( '</code>, <code>', $scan['unknown_hosts'] ) ) . '</code></p></div>';
			}
			if ( ! empty( $scan['unknown_cookies'] ) ) {
				echo '<div class="notice notice-warning inline"><p><strong>Unclassified cookies</strong> (describe them below): <code>' . esc_html( implode( '</code>, <code>', $scan['unknown_cookies'] ) ) . '</code></p></div>';
			}
		}
		echo '<h2>Cookie list</h2><p>Shown on your cookie policy page with <code>[frcm_cookie_table]</code>.</p>';
		echo '<table class="widefat striped" style="max-width:1000px"><thead><tr><th>Cookie</th><th>Provider</th><th>Category</th><th>Purpose</th></tr></thead><tbody>';
		foreach ( FRCM_Front::cookie_list() as $c ) {
			echo '<tr><td><code>' . esc_html( $c['name'] ) . '</code></td><td>' . esc_html( $c['provider'] ) . '</td><td>' . esc_html( $c['category'] ) . '</td><td>' . esc_html( $c['purpose'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
		self::form_open( 'cookies' );
		echo '<h2>Add / override cookies</h2><p>One per line: <code>name | provider | category | purpose</code></p><textarea name="cookies_manual" rows="6" class="large-text code" placeholder="handl_url | This website | marketing | Stores the landing page and UTM parameters for lead attribution.">' . esc_textarea( $s['cookies_manual'] ) . '</textarea>';
		submit_button();
		echo '</form>';
		$js_cfg = array(
			'pages'   => array_values( array_unique( $pages ) ),
			'token'   => $s['scan_token'],
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'frcm_scan' ),
			'domains' => $domains,
			'host'    => wp_parse_url( home_url(), PHP_URL_HOST ),
		);
		wp_enqueue_script( 'frcm-admin-scan', FRCM_URL . 'assets/admin-scan.js', array(), FRCM_VERSION, true );
		wp_add_inline_script( 'frcm-admin-scan', 'window.FRCM_SCAN=' . wp_json_encode( $js_cfg ) . ';', 'before' );
	}

	public static function save_scan() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		check_ajax_referer( 'frcm_scan', 'nonce' );
		$data    = json_decode( wp_unslash( isset( $_POST['data'] ) ? $_POST['data'] : '{}' ), true ); // phpcs:ignore
		$data    = is_array( $data ) ? $data : array();
		$vendors = frcm_vendors();
		$found   = array();
		$unknown = array();
		foreach ( (array) ( isset( $data['cookies'] ) ? $data['cookies'] : array() ) as $name ) {
			$name = substr( sanitize_text_field( $name ), 0, 120 );
			if ( '' === $name || FRCM_COOKIE === $name ) {
				continue;
			}
			$hit = null;
			foreach ( $vendors as $vk => $v ) {
				foreach ( (array) $v['cookies'] as $pattern => $purpose ) {
					$ok = '*' === substr( $pattern, -1 ) ? 0 === strpos( $name, substr( $pattern, 0, -1 ) ) : $name === $pattern;
					if ( $ok ) {
						$hit = array( 'provider' => $v['name'], 'category' => $v['category'], 'purpose' => $purpose );
						break 2;
					}
				}
			}
			if ( $hit ) {
				$found[ $name ] = $hit;
			} else {
				$unknown[] = $name;
			}
		}
		$vk_list = array();
		foreach ( (array) ( isset( $data['vendors'] ) ? $data['vendors'] : array() ) as $vk ) {
			if ( isset( $vendors[ $vk ] ) ) {
				$vk_list[] = $vk;
			}
		}
		$s         = self::get();
		$s['scan'] = array(
			'date'            => current_time( 'mysql' ),
			'pages'           => isset( $data['pages'] ) ? (int) $data['pages'] : 0,
			'cookies'         => $found,
			'vendors'         => array_values( array_unique( $vk_list ) ),
			'unknown_cookies' => array_values( array_unique( $unknown ) ),
			'unknown_hosts'   => array_values( array_unique( array_map( 'sanitize_text_field', (array) ( isset( $data['hosts'] ) ? $data['hosts'] : array() ) ) ) ),
			'storage'         => array_values( array_unique( array_map( 'sanitize_text_field', (array) ( isset( $data['storage'] ) ? $data['storage'] : array() ) ) ) ),
		);
		update_option( 'frcm_settings', $s, false );
		wp_send_json_success( array( 'found' => count( $found ), 'unknown' => count( $unknown ) ) );
	}

	private static function tab_log( $s ) {
		$st = FRCM_Log::stats( 30 );
		$q  = isset( $_GET['cid'] ) ? preg_replace( '/[^a-zA-Z0-9\-]/', '', wp_unslash( $_GET['cid'] ) ) : ''; // phpcs:ignore
		echo '<h2>Last 30 days</h2>';
		$tot = max( 1, (int) $st['total'] );
		echo '<table class="widefat" style="max-width:700px"><tbody>'
			. '<tr><td>Consent records</td><td><strong>' . (int) $st['total'] . '</strong></td></tr>'
			. '<tr><td>Accept all</td><td>' . (int) $st['accept_all'] . ' (' . (int) round( 100 * $st['accept_all'] / $tot ) . '%)</td></tr>'
			. '<tr><td>Refuse all</td><td>' . (int) $st['reject_all'] . ' (' . (int) round( 100 * $st['reject_all'] / $tot ) . '%)</td></tr>'
			. '<tr><td>Custom choice</td><td>' . (int) $st['custom'] . ' (' . (int) round( 100 * $st['custom'] / $tot ) . '%)</td></tr>'
			. '<tr><td>Implied (interaction)</td><td>' . (int) $st['implied'] . ' (' . (int) round( 100 * $st['implied'] / $tot ) . '%)</td></tr>'
			. '<tr><td>Statistics granted</td><td>' . (int) round( 100 * $st['statistics'] / $tot ) . '%</td></tr>'
			. '<tr><td>Marketing granted</td><td>' . (int) round( 100 * $st['marketing'] / $tot ) . '%</td></tr>'
			. '</tbody></table>';
		echo '<form method="get" style="margin:16px 0"><input type="hidden" name="page" value="chicus-consent-mode"><input type="hidden" name="tab" value="log"><input type="text" name="cid" placeholder="Consent ID" value="' . esc_attr( $q ) . '"> <button class="button">Find</button> &nbsp; <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=frcm_export' ), 'frcm_export' ) ) . '">Export CSV</a></form>';
		echo '<p class="description">Visitors can find their consent ID with <code>ChicusConsentMode.get().id</code> or in the <code>frcm_consent</code> cookie.</p>';
		$rows = FRCM_Log::latest( 100, $q );
		echo '<table class="widefat striped"><thead><tr><th>Date (UTC)</th><th>Consent ID</th><th>Action</th><th>Pref.</th><th>Stat.</th><th>Mkt.</th><th>Rev.</th><th>Lang</th><th>IP (anon.)</th><th>Page</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><td>' . esc_html( $r['created_at'] ) . '</td><td><code>' . esc_html( $r['consent_id'] ) . '</code></td><td>' . esc_html( $r['action'] ) . '</td><td>' . (int) $r['preferences'] . '</td><td>' . (int) $r['statistics'] . '</td><td>' . (int) $r['marketing'] . '</td><td>' . (int) $r['revision'] . '</td><td>' . esc_html( $r['lang'] ) . '</td><td>' . esc_html( $r['ip_anon'] ) . '</td><td>' . esc_html( wp_parse_url( $r['page_url'], PHP_URL_PATH ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'frcm_export' );
		global $wpdb;
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=chicus-consent-mode-log-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'id', 'consent_id', 'created_at_utc', 'action', 'preferences', 'statistics', 'marketing', 'revision', 'lang', 'ip_anon', 'user_agent', 'page_url' ) );
		$last = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FRCM_Log::table() . ' WHERE id > %d ORDER BY id ASC LIMIT 2000', $last ), ARRAY_A ); // phpcs:ignore
			foreach ( $rows as $r ) {
				fputcsv( $out, $r );
				$last = (int) $r['id'];
			}
		} while ( count( $rows ) === 2000 );
		fclose( $out ); // phpcs:ignore
		exit;
	}

	private static function tab_help( $s ) {
		?>
		<h2>How it works</h2>
		<ol>
			<li>Right after <code>&lt;head&gt;</code> the plugin sets Google Consent Mode v2 defaults to <em>denied</em> (ad_storage, ad_user_data, ad_personalization, analytics_storage) and restores a stored choice before any tag runs. Google tags always load (advanced mode) and send cookieless pings until consent.</li>
			<li>Scripts of non-Google vendors (Meta, TikTok, Hotjar, LinkedIn, Bing, Zoho, YouTube…) are rewritten to <code>type="text/plain"</code> and executed only after their category is accepted. Microsoft Clarity loads and receives <code>clarity('consentv2', …)</code>.</li>
			<li>Enhanced conversions need <code>ad_user_data = granted</code>: this happens when the visitor accepts Marketing.</li>
			<li>Every choice is stored in the <code>frcm_consent</code> cookie and logged (anonymised) in the Consent log.</li>
		</ol>
		<h2>Migration from Cookiebot</h2>
		<ol>
			<li>Keep Mode = Test. Open pages with <code>?frcm_test=1</code>, check the banner, refuse / accept, and check Google Tag Assistant (consent states) and the pixels.</li>
			<li>In GTM, add <em>Additional consent checks</em> to non-Google tags (see Scripts tab). Existing triggers on <code>cookie_consent_*</code> events keep working.</li>
			<li>Switch Mode to Live, deactivate Cookiebot, purge all caches.</li>
			<li>Watch conversions in Google Ads for 3–5 days.</li>
		</ol>
		<h2>Developer API</h2>
		<p><code>ChicusConsentMode.open()</code>, <code>ChicusConsentMode.get()</code>, <code>ChicusConsentMode.has('marketing')</code>, <code>ChicusConsentMode.onChange(fn)</code>, event <code>window 'frcm:consent'</code>, dataLayer events <code>frcm_consent_ready</code> / <code>frcm_consent_update</code>. PHP filters: <code>frcm_vendors</code>, <code>frcm_active_for_request</code>.</p>
		<p>Note: Google requires a Google-certified CMP only for publishers showing Google ads (AdSense / Ad Manager / AdMob). This plugin is for advertisers and measurement.</p>
		<?php
	}
}

/**
 * is_plugin_active without loading plugin.php on the front end.
 */
function frcm_is_plugin_active( $plugin ) {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return is_plugin_active( $plugin );
}
