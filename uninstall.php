<?php
/**
 * Uninstall: remove settings. The consent log table is kept unless FRCM_DELETE_LOG_ON_UNINSTALL is true
 * (consent records may be needed as proof).
 *
 * @package SF_Consent
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'frcm_settings' );
delete_option( 'frcm_db_version' );
if ( defined( 'FRCM_DELETE_LOG_ON_UNINSTALL' ) && FRCM_DELETE_LOG_ON_UNINSTALL ) {
	global $wpdb;
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'frcm_consent_log' ); // phpcs:ignore
}
