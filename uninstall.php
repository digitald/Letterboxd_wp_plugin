<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Letterboxd_RSS_Widget
 * @since   1.0.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'letterboxd_default_username' );
delete_option( 'letterboxd_default_count' );

global $wpdb;

if ( ! isset( $wpdb ) ) {
	return;
}

$transient_like = $wpdb->esc_like( '_transient_letterboxd_feed_v2_' ) . '%';
$timeout_like   = $wpdb->esc_like( '_transient_timeout_letterboxd_feed_v2_' ) . '%';

$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$transient_like
	)
);
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$timeout_like
	)
);
