<?php
/**
 * Front end: output buffer, head bootstrap, banner, REST log endpoint, shortcodes.
 *
 * @package SF_Consent
 */

defined( 'ABSPATH' ) || exit;

class FRCM_Front {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'start' ), 100000 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'own_tag' ), 10, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'exempt_handles' ), 10, 2 );
		add_shortcode( 'frcm_cookie_table', array( __CLASS__, 'shortcode_table' ) );
		add_shortcode( 'frcm_settings_link', array( __CLASS__, 'shortcode_link' ) );
	}

	public static function start() {
		if ( ! frcm_active_for_request() ) {
			return;
		}
		if ( frcm_is_test_request() || frcm_is_scan_request() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- standard WordPress caching constant.
			}
			do_action( 'litespeed_control_set_nocache', 'chicus-consent-mode test/scan' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache hook.
			if ( ! headers_sent() ) {
				header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
			}
		}
		// Core template enhancement output buffer (WordPress 6.9+): WordPress opens and closes the buffer.
		add_filter( 'wp_template_enhancement_output_buffer', array( __CLASS__, 'process' ) );
	}

	/**
	 * Banner stylesheet and script, enqueued the standard way.
	 */
	public static function enqueue() {
		if ( ! frcm_active_for_request() ) {
			return;
		}
		$s = frcm_settings();
		wp_enqueue_style( 'frcm', FRCM_URL . 'assets/frcm.css', array(), FRCM_VERSION );
		wp_add_inline_style( 'frcm', self::css_vars( $s ) );
		wp_enqueue_script( 'frcm', FRCM_URL . 'assets/frcm.js', array(), FRCM_VERSION, true );
	}

	/**
	 * Keep caching/optimisation plugins and the consent filter away from the plugin's own script.
	 */
	public static function own_tag( $tag, $handle ) {
		if ( 'frcm' !== $handle || false !== strpos( $tag, 'data-frcm-own=' ) ) {
			return $tag;
		}
		return str_replace( '<script ', '<script data-frcm-own="1" data-no-optimize="1" data-no-defer="1" data-cfasync="false" data-pagespeed-no-defer ', $tag );
	}

	/**
	 * Output buffer callback.
	 */
	public static function process( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<html' ) || false === stripos( $html, '</head>' ) ) {
			return $html;
		}
		$filter = new FRCM_Filter();
		$out    = $filter->filter( $html );
		if ( ! is_string( $out ) ) {
			return $html;
		}

		$head = self::head_block();
		if ( ! preg_match( '#<head\b[^>]*>#i', $out, $hm, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$at  = $hm[0][1] + strlen( $hm[0][0] );
		$new = substr( $out, 0, $at ) . "\n" . $head . substr( $out, $at );
		$foot = self::footer_block( $filter );
		$pos  = strripos( $new, '</body>' );
		if ( false !== $pos ) {
			$new = substr( $new, 0, $pos ) . $foot . substr( $new, $pos );
		} else {
			$new .= $foot;
		}
		return $new;
	}

	/**
	 * Config shared with the front-end script.
	 */
	public static function config() {
		$s       = frcm_settings();
		$cookies = array();
		$ov      = is_array( $s['vendor_overrides'] ) ? $s['vendor_overrides'] : array();
		$free    = array(); // Vendors the site owner set to necessary / ignored.
		foreach ( frcm_vendors() as $k => $v ) {
			$cat = ( isset( $ov[ $k ] ) && '' !== $ov[ $k ] ) ? $ov[ $k ] : $v['category'];
			if ( 'necessary' === $cat || 'off' === $cat ) {
				$free[] = $k;
				continue;
			}
			if ( ! empty( $v['cookies'] ) ) {
				foreach ( array_keys( $v['cookies'] ) as $c ) {
					$cookies[ $cat ][] = $c;
				}
			}
		}
		return array(
			'rev'      => (int) $s['revision'],
			'life'     => max( 1, (int) $s['lifetime_days'] ),
			'cookie'   => FRCM_COOKIE,
			'wait'     => max( 0, (int) $s['gcm_wait'] ),
			'pt'       => (int) ! empty( $s['url_passthrough'] ),
			'redact'   => (int) ! empty( $s['ads_data_redaction'] ),
			'compat'   => (int) ! empty( $s['compat_events'] ),
			'log'      => (int) ! empty( $s['log_enabled'] ),
			'rest'     => esc_url_raw( rest_url( 'frcm/v1/consent' ) ),
			'policy'   => esc_url_raw( $s['policy_url'] ),
			'pos'      => $s['position'],
			'reopen'   => (int) ! empty( $s['show_reopen'] ),
			'credit'   => (int) ! empty( $s['credit'] ),
			'implied'  => (int) ! empty( $s['implied'] ),
			'reopenPos'=> 'right' === $s['reopen_position'] ? 'right' : 'left',
			'lang'     => frcm_lang(),
			't'        => frcm_texts(),
			// Texts for every bundled language: the script picks the one matching <html lang>,
			// so pages translated by a proxy (e.g. GTranslate /de/, /it/) get the right banner.
			'tAll'     => array(
				'en' => frcm_texts( 'en' ),
				'ro' => frcm_texts( 'ro' ),
				'de' => frcm_texts( 'de' ),
			),
			'del'      => $cookies,
			'free'     => $free,
			'scan'     => (int) frcm_is_scan_request(),
			'test'     => (int) frcm_is_test_request(),
		);
	}

	/**
	 * Inline bootstrap printed right after <head>: Consent Mode default + restore stored choice.
	 * Must run before any tag.
	 */
	public static function head_block() {
		$cfg = wp_json_encode( self::config() );
		$js  = '(function(w,d){var C=w.FRCM_CFG='
			. $cfg
			. ';w.dataLayer=w.dataLayer||[];if(typeof w.gtag!==\'function\'){w.gtag=function(){w.dataLayer.push(arguments);};}
'
			. 'var D={ad_storage:\'denied\',ad_user_data:\'denied\',ad_personalization:\'denied\',analytics_storage:\'denied\',functionality_storage:\'granted\',personalization_storage:\'denied\',security_storage:\'granted\'};if(C.wait){D.wait_for_update=C.wait;}
'
			. 'gtag(\'consent\',\'default\',D);if(C.pt){gtag(\'set\',\'url_passthrough\',true);}if(C.redact){gtag(\'set\',\'ads_data_redaction\',true);}
'
			. 'w.clarity=w.clarity||function(){(w.clarity.q=w.clarity.q||[]).push(arguments);};
'
			. 'var ub=(C.free||[]).indexOf(\'bing\')<0;if(ub){w.uetq=w.uetq||[];w.uetq.push(\'consent\',\'default\',{ad_storage:\'denied\'});}
'
			. 'function rd(){var m=d.cookie.match(new RegExp(\'(?:^|; )\'+C.cookie+\'=([^;]*)\'));if(!m)return null;try{var o=JSON.parse(decodeURIComponent(m[1]));return o&&o.r===C.rev&&o.c?o:null;}catch(e){return null;}}
'
			. 'w.FRCM_MAP=function(c){return{ad_storage:c.m?\'granted\':\'denied\',ad_user_data:c.m?\'granted\':\'denied\',ad_personalization:c.m?\'granted\':\'denied\',analytics_storage:c.s?\'granted\':\'denied\',personalization_storage:c.p?\'granted\':\'denied\',functionality_storage:\'granted\',security_storage:\'granted\'};};
'
			. 'var o=C.scan?{c:{p:1,s:1,m:1},scan:1}:rd();w.FRCM_STATE=o;
'
			. 'if(o){gtag(\'consent\',\'update\',w.FRCM_MAP(o.c));if(C.redact&&o.c.m){gtag(\'set\',\'ads_data_redaction\',false);}if(ub){w.uetq.push(\'consent\',\'update\',{ad_storage:o.c.m?\'granted\':\'denied\'});}w.clarity(\'consentv2\',{ad_Storage:o.c.m?\'granted\':\'denied\',analytics_Storage:o.c.s?\'granted\':\'denied\'});}
'
			. 'else{w.clarity(\'consentv2\',{ad_Storage:\'denied\',analytics_Storage:\'denied\'});}
'
			. '})(window,document);
';
		// Printed with wp_get_inline_script_tag() right after <head>: Google Consent Mode requires the
		// consent default to run before any tag, including tags a theme hard-codes above wp_head().
		return wp_get_inline_script_tag( $js, self::own_attrs() );
	}

	/**
	 * Attributes that keep caching/optimisation plugins away from the plugin's own scripts.
	 */
	private static function own_attrs() {
		return array(
			'data-frcm-own'            => '1',
			'data-no-optimize'        => '1',
			'data-no-defer'           => '1',
			'data-cfasync'            => 'false',
			'data-pagespeed-no-defer' => true,
		);
	}

	public static function footer_block( $filter ) {
		$html = '';
		if ( current_user_can( 'manage_options' ) || frcm_is_test_request() ) {
			$html .= '<!-- chicus-consent-mode: blocked=' . esc_html( implode( ',', array_unique( $filter->stats['blocked'] ) ) )
				. ' api=' . esc_html( implode( ',', array_unique( $filter->stats['api'] ) ) )
				. ' exempt=' . count( $filter->stats['exempt'] )
				. ' removed=' . esc_html( implode( ',', array_unique( $filter->stats['removed'] ) ) ) . ' -->' . "\n";
		}
		return $html;
	}

	public static function css_vars( $s ) {
		$p  = sanitize_hex_color( $s['color_primary'] ) ? $s['color_primary'] : '#1a56db';
		$t  = sanitize_hex_color( $s['color_text'] ) ? $s['color_text'] : '#1f2937';
		$bg = sanitize_hex_color( $s['color_bg'] ) ? $s['color_bg'] : '#ffffff';
		return '#frcm-root{--frcm-p:' . $p . ';--frcm-t:' . $t . ';--frcm-bg:' . $bg . '}';
	}

	/**
	 * Mark configured WP script handles as exempt.
	 */
	public static function exempt_handles( $tag, $handle ) {
		$s = frcm_settings();
		if ( empty( $s['exempt_handles'] ) ) {
			return $tag;
		}
		$handles = array_filter( array_map( 'trim', explode( ',', $s['exempt_handles'] ) ) );
		if ( in_array( $handle, $handles, true ) && false === strpos( $tag, 'data-frcm=' ) ) {
			$tag = str_replace( '<script ', '<script data-frcm="exempt" ', $tag );
		}
		return $tag;
	}

	/**
	 * REST: store a consent record.
	 */
	public static function rest() {
		register_rest_route(
			'frcm/v1',
			'/consent',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_consent' ),
			)
		);
	}

	public static function rest_consent( WP_REST_Request $req ) {
		$s = frcm_settings();
		if ( empty( $s['log_enabled'] ) ) {
			return new WP_REST_Response( array( 'ok' => true, 'logged' => false ), 200 );
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore
		if ( FRCM_Log::is_bot( $ua ) ) {
			return new WP_REST_Response( array( 'ok' => true, 'logged' => false ), 200 );
		}
		// Fixed-window rate limits (10-minute windows). The window number is part of the key, so the
		// counter resets exactly at the end of each window and requests never extend its lifetime.
		// Keyed only on values the client cannot choose: the connection address (not forwarded
		// headers or the user agent), plus a generous site-wide ceiling against floods.
		$window = (int) floor( time() / ( 10 * MINUTE_IN_SECONDS ) );
		$ttl    = ( $window + 1 ) * 10 * MINUTE_IN_SECONDS - time() + 60;
		$remote = FRCM_Log::client_ip();
		$remote = '' !== $remote ? FRCM_Log::anon_ip( $remote ) : 'none';
		$limits = array(
			'frcm_rl_' . $window . '_' . md5( $remote ) => (int) apply_filters( 'frcm_rate_limit_per_ip', 120 ),
			'frcm_rl_' . $window . '_all'              => (int) apply_filters( 'frcm_rate_limit_site', 10000 ),
		);
		$counts = array();
		foreach ( $limits as $key => $max ) {
			$counts[ $key ] = (int) get_transient( $key );
			if ( $max > 0 && $counts[ $key ] >= $max ) {
				return new WP_REST_Response( array( 'ok' => false ), 429 );
			}
		}
		foreach ( $limits as $key => $max ) {
			set_transient( $key, $counts[ $key ] + 1, $ttl );
		}

		$p      = $req->get_json_params();
		$p      = is_array( $p ) ? $p : array();
		$c      = isset( $p['c'] ) && is_array( $p['c'] ) ? $p['c'] : array();
		$action = isset( $p['a'] ) ? (string) $p['a'] : '';
		if ( ! in_array( $action, array( 'accept_all', 'reject_all', 'custom', 'embed', 'implied' ), true ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}
		$id = isset( $p['id'] ) ? (string) $p['id'] : '';
		if ( ! preg_match( '/^[a-zA-Z0-9\-]{8,40}$/', $id ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}
		FRCM_Log::insert(
			array(
				'consent_id'  => $id,
				'action'      => $action,
				'preferences' => ! empty( $c['p'] ),
				'statistics'  => ! empty( $c['s'] ),
				'marketing'   => ! empty( $c['m'] ),
				'revision'    => isset( $p['r'] ) ? (int) $p['r'] : 0,
				'lang'        => isset( $p['l'] ) ? (string) $p['l'] : '',
				'user_agent'  => $ua,
				'page_url'    => isset( $p['u'] ) ? (string) $p['u'] : '',
			)
		);
		return new WP_REST_Response( array( 'ok' => true, 'logged' => true ), 200 );
	}

	/**
	 * All known cookies (scan + manual + vendor defaults for detected vendors).
	 */
	public static function cookie_list() {
		$s       = frcm_settings();
		$vendors = frcm_vendors();
		$list    = array();
		$scan    = is_array( $s['scan'] ) ? $s['scan'] : array();
		if ( ! empty( $scan['cookies'] ) && is_array( $scan['cookies'] ) ) {
			foreach ( $scan['cookies'] as $name => $c ) {
				$list[ $name ] = array(
					'name'     => $name,
					'provider' => isset( $c['provider'] ) ? $c['provider'] : '',
					'category' => isset( $c['category'] ) ? $c['category'] : 'necessary',
					'purpose'  => isset( $c['purpose'] ) ? $c['purpose'] : '',
				);
			}
		}
		if ( ! empty( $scan['vendors'] ) && is_array( $scan['vendors'] ) ) {
			foreach ( $scan['vendors'] as $vk ) {
				if ( empty( $vendors[ $vk ]['cookies'] ) ) {
					continue;
				}
				foreach ( $vendors[ $vk ]['cookies'] as $name => $purpose ) {
					if ( ! isset( $list[ $name ] ) ) {
						$list[ $name ] = array(
							'name'     => $name,
							'provider' => $vendors[ $vk ]['name'],
							'category' => $vendors[ $vk ]['category'],
							'purpose'  => $purpose,
						);
					}
				}
			}
		}
		foreach ( frcm_parse_lines( $s['cookies_manual'], 2 ) as $p ) {
			$list[ $p[0] ] = array(
				'name'     => $p[0],
				'provider' => isset( $p[1] ) ? $p[1] : '',
				'category' => isset( $p[2] ) && in_array( strtolower( $p[2] ), frcm_categories(), true ) ? strtolower( $p[2] ) : 'necessary',
				'purpose'  => isset( $p[3] ) ? $p[3] : '',
			);
		}
		$list[ FRCM_COOKIE ] = array(
			'name'     => FRCM_COOKIE,
			'provider' => wp_parse_url( home_url(), PHP_URL_HOST ),
			'category' => 'necessary',
			'purpose'  => 'Stores your cookie choices.',
		);
		return $list;
	}

	public static function shortcode_table() {
		$t     = frcm_texts();
		$list  = self::cookie_list();
		$out   = '<div class="frcm-cookie-table">';
		foreach ( frcm_categories() as $cat ) {
			$rows = array_filter(
				$list,
				function ( $c ) use ( $cat ) {
					return $c['category'] === $cat;
				}
			);
			if ( ! $rows ) {
				continue;
			}
			$out .= '<h3>' . esc_html( $t[ $cat ] ) . '</h3><p>' . esc_html( $t[ $cat . '_d' ] ) . '</p>';
			$out .= '<table><thead><tr><th>' . esc_html( $t['table_name'] ) . '</th><th>' . esc_html( $t['table_vendor'] ) . '</th><th>' . esc_html( $t['table_purpose'] ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				$out .= '<tr><td><code>' . esc_html( $r['name'] ) . '</code></td><td>' . esc_html( $r['provider'] ) . '</td><td>' . esc_html( $r['purpose'] ) . '</td></tr>';
			}
			$out .= '</tbody></table>';
		}
		return $out . '</div>';
	}

	public static function shortcode_link( $atts ) {
		$t    = frcm_texts();
		$atts = shortcode_atts( array( 'text' => $t['reopen'] ), $atts );
		return '<a href="#frcm-settings" class="frcm-open">' . esc_html( $atts['text'] ) . '</a>';
	}
}
