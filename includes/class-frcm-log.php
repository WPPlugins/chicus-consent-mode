<?php
/**
 * Consent log (proof of consent) stored in a custom table.
 *
 * @package SF_Consent
 */

defined( 'ABSPATH' ) || exit;

class FRCM_Log {

	const DB_VERSION = 1;

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'frcm_consent_log';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			consent_id varchar(40) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			action varchar(20) NOT NULL DEFAULT '',
			preferences tinyint(1) NOT NULL DEFAULT 0,
			statistics tinyint(1) NOT NULL DEFAULT 0,
			marketing tinyint(1) NOT NULL DEFAULT 0,
			revision int(11) NOT NULL DEFAULT 0,
			lang varchar(8) NOT NULL DEFAULT '',
			ip_anon varchar(45) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			page_url varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY consent_id (consent_id),
			KEY created_at (created_at)
		) {$charset};";
		dbDelta( $sql );
		update_option( 'frcm_db_version', self::DB_VERSION, false );
	}

	public static function maybe_upgrade() {
		if ( (int) get_option( 'frcm_db_version', 0 ) < self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Anonymise an IP address (IPv4: last octet, IPv6: last 80 bits).
	 */
	public static function anon_ip( $ip ) {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return preg_replace( '/\.\d+$/', '.0', $ip );
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$packed = inet_pton( $ip );
			$packed = substr( $packed, 0, 6 ) . str_repeat( "\0", 10 );
			return inet_ntop( $packed );
		}
		return '';
	}

	/**
	 * Connection address only. Forwarded headers can be set by the client, so they are not read;
	 * sites behind a trusted proxy can supply the real address with the frcm_client_ip filter.
	 */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip = (string) apply_filters( 'frcm_client_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	public static function is_bot( $ua ) {
		return (bool) preg_match( '/bot|crawl|spider|slurp|lighthouse|headless|preview|facebookexternalhit|pingdom|monitor/i', (string) $ua );
	}

	public static function insert( $data ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'consent_id'  => substr( preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) $data['consent_id'] ), 0, 40 ),
				'created_at'  => current_time( 'mysql', true ),
				'action'      => substr( sanitize_key( $data['action'] ), 0, 20 ),
				'preferences' => empty( $data['preferences'] ) ? 0 : 1,
				'statistics'  => empty( $data['statistics'] ) ? 0 : 1,
				'marketing'   => empty( $data['marketing'] ) ? 0 : 1,
				'revision'    => (int) $data['revision'],
				'lang'        => substr( sanitize_key( $data['lang'] ), 0, 8 ),
				'ip_anon'     => self::anon_ip( self::client_ip() ),
				'user_agent'  => substr( sanitize_text_field( (string) $data['user_agent'] ), 0, 255 ),
				'page_url'    => substr( esc_url_raw( (string) $data['page_url'] ), 0, 255 ),
			),
			array( '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
		);
	}

	public static function cleanup() {
		global $wpdb;
		$s    = frcm_settings();
		$days = max( 30, (int) $s['log_retention_days'] );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}

	public static function stats( $days = 30 ) {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		return $wpdb->get_row( // phpcs:ignore
			$wpdb->prepare(
				'SELECT COUNT(*) AS total,
					SUM(action = %s) AS accept_all,
					SUM(action = %s) AS reject_all,
					SUM(action = %s) AS custom,
					SUM(action = %s) AS implied,
					SUM(statistics) AS statistics,
					SUM(marketing) AS marketing
				FROM ' . self::table() . ' WHERE created_at >= %s', // phpcs:ignore
				'accept_all',
				'reject_all',
				'custom',
				'implied',
				$since
			),
			ARRAY_A
		);
	}

	public static function latest( $limit = 100, $consent_id = '' ) {
		global $wpdb;
		if ( $consent_id ) {
			return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE consent_id = %s ORDER BY id DESC LIMIT %d', $consent_id, $limit ), ARRAY_A ); // phpcs:ignore
		}
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC LIMIT %d', $limit ), ARRAY_A ); // phpcs:ignore
	}
}
