<?php
/**
 * Plugin Name:       Chicus Consent Mode
 * Description:       Lightweight cookie consent banner and script blocker. Google Consent Mode v2 (advanced), Meta Pixel, TikTok, Microsoft Clarity, Hotjar and more. Consent log, cookie scanner, cookie table, exemptions. No external service. Made by chicus.ro.
 * Version:           1.0.5
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            chicus.ro
 * Author URI:        https://chicus.ro
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * License:           GPL-2.0-or-later
 * Text Domain:       chicus-consent-mode
 *
 * @package Chicus_Consent_Mode
 */

defined( 'ABSPATH' ) || exit;

define( 'FRCM_VERSION', '1.0.5' );
define( 'FRCM_DONATE', 'https://buymeacoffee.com/chicusgames' );
define( 'FRCM_FILE', __FILE__ );
define( 'FRCM_DIR', plugin_dir_path( __FILE__ ) );
define( 'FRCM_URL', plugin_dir_url( __FILE__ ) );
define( 'FRCM_COOKIE', 'frcm_consent' );

require_once FRCM_DIR . 'includes/vendors.php';
require_once FRCM_DIR . 'includes/texts.php';
require_once FRCM_DIR . 'includes/class-frcm-filter.php';
require_once FRCM_DIR . 'includes/class-frcm-log.php';
require_once FRCM_DIR . 'includes/class-frcm-front.php';
if ( is_admin() ) {
	require_once FRCM_DIR . 'includes/class-frcm-admin.php';
}

/**
 * Default settings.
 */
function frcm_defaults() {
	return array(
		'mode'                => 'test',  // off | test | live.
		'revision'            => 1,
		'lifetime_days'       => 365,
		'policy_url'          => '',
		'position'            => 'bar',   // bar | box-left | box-right | modal.
		'color_primary'       => '#1a56db',
		'color_text'          => '#1f2937',
		'color_bg'            => '#ffffff',
		'show_reopen'         => 1,
		'credit'              => 0,
		'implied'             => 0,
		'reopen_position'     => 'left',
		'gcm_wait'            => 500,
		'url_passthrough'     => 1,
		'ads_data_redaction'  => 1,
		'compat_events'       => 1,
		'remove_cookiebot'    => 1,
		'log_enabled'         => 1,
		'log_retention_days'  => 1095,
		'force_lang'          => '',
		'texts'               => array(),
		'vendor_overrides'    => array(), // vendor_key => category | 'off'.
		'custom_rules'        => '',      // pattern | category, one per line.
		'exemptions'          => '',      // pattern | reason, one per line.
		'exempt_handles'      => '',      // comma separated WP script handles.
		'cookies_manual'      => '',      // name | provider | category | purpose.
		'scan'                => array(),
		'scan_token'          => '',
	);
}

/**
 * Settings merged with defaults.
 */
function frcm_settings() {
	static $s = null;
	if ( null === $s ) {
		$saved = get_option( 'frcm_settings', array() );
		$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), frcm_defaults() );
	}
	return $s;
}

function frcm_flush_settings_cache() {
	// Used after saving in admin within the same request.
	$GLOBALS['frcm_settings_flush'] = true;
}

/**
 * Categories.
 */
function frcm_categories() {
	return array( 'necessary', 'preferences', 'statistics', 'marketing' );
}

/**
 * Language code used for banner texts.
 */
function frcm_lang() {
	$s = frcm_settings();
	if ( ! empty( $s['force_lang'] ) ) {
		return $s['force_lang'];
	}
	$loc  = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	$code = strtolower( substr( $loc, 0, 2 ) );
	return in_array( $code, array( 'en', 'ro', 'de', 'uk' ), true ) ? $code : 'en';
}

/**
 * Texts for the current language (saved overrides + defaults).
 */
function frcm_texts( $lang = null ) {
	$lang     = $lang ? $lang : frcm_lang();
	$defaults = frcm_default_texts();
	$base     = isset( $defaults[ $lang ] ) ? $defaults[ $lang ] : $defaults['en'];
	$s        = frcm_settings();
	$saved    = isset( $s['texts'][ $lang ] ) && is_array( $s['texts'][ $lang ] ) ? array_filter( $s['texts'][ $lang ], 'strlen' ) : array();
	return array_merge( $base, $saved );
}

/**
 * Parse "a | b" lines.
 */
function frcm_parse_lines( $text, $min_parts = 2 ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || 0 === strpos( $line, '#' ) ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) < $min_parts || '' === $parts[0] ) {
			continue;
		}
		$out[] = $parts;
	}
	return $out;
}

/**
 * Should the plugin act on this request (front end)?
 */
function frcm_active_for_request() {
	static $active = null;
	if ( null !== $active ) {
		return $active;
	}
	$active = false;
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() || is_robots() ) {
		return $active;
	}
	if ( defined( 'XMLRPC_REQUEST' ) || ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) ) {
		return $active;
	}
	// Page builders / previews.
	foreach ( array( 'elementor-preview', 'fb-edit', 'builder', 'et_fb', 'ct_builder', 'vc_editable', 'customize_changeset_uuid' ) as $q ) {
		if ( isset( $_GET[ $q ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return $active;
		}
	}
	$s = frcm_settings();
	if ( 'live' === $s['mode'] ) {
		$active = true;
	} elseif ( 'test' === $s['mode'] ) {
		$active = frcm_is_test_request();
	}
	if ( frcm_is_scan_request() ) {
		$active = true;
	}
	return apply_filters( 'frcm_active_for_request', $active );
}

function frcm_is_test_request() {
	return isset( $_GET['frcm_test'] ) && '1' === $_GET['frcm_test']; // phpcs:ignore WordPress.Security.NonceVerification
}

function frcm_is_scan_request() {
	if ( empty( $_GET['frcm_scan'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	$s = frcm_settings();
	return ! empty( $s['scan_token'] ) && hash_equals( (string) $s['scan_token'], (string) $_GET['frcm_scan'] ); // phpcs:ignore
}

/**
 * Activation: DB table + defaults.
 */
register_activation_hook(
	__FILE__,
	function () {
		FRCM_Log::install();
		if ( false === get_option( 'frcm_settings', false ) ) {
			$old = get_option( 'sfc_settings', false ); // Settings from the pre-release name "SF Consent".
			if ( is_array( $old ) ) {
				if ( is_plugin_active( 'sf-consent/sf-consent.php' ) ) {
					$old['mode'] = 'test'; // Never run two banners at once.
				}
				add_option( 'frcm_settings', $old, '', false );
			} else {
				add_option( 'frcm_settings', frcm_defaults(), '', false );
			}
		}
		if ( ! wp_next_scheduled( 'frcm_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'frcm_daily' );
		}
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'frcm_daily' );
	}
);

add_action( 'frcm_daily', array( 'FRCM_Log', 'cleanup' ) );

add_action(
	'plugins_loaded',
	function () {
		FRCM_Log::maybe_upgrade();
		FRCM_Front::init();
		if ( is_admin() ) {
			FRCM_Admin::init();
		}
	}
);

/**
 * Settings link on the plugins screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=chicus-consent-mode' ) ) . '">' . esc_html__( 'Settings', 'chicus-consent-mode' ) . '</a>' );
		return $links;
	}
);
