<?php
/**
 * Database-backed fixed-window rate limiter.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Security;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Rate_Limiter {
	public function check( string $action, string $subject, int $limit, int $window_seconds ): bool|WP_Error {
		$count = $this->count( $action, $subject, $window_seconds );
		if ( is_wp_error( $count ) ) {
			return $count;
		}
		if ( $count >= $limit ) {
			$now   = time();
			$start = $now - ( $now % $window_seconds );
			return new WP_Error( 'loginplus_rate_limited', __( 'Too many requests. Please try again later.', 'loginplus-mobile-auth' ), array( 'status' => 429, 'retry_after' => max( 1, ( $start + $window_seconds ) - $now ) ) );
		}
		return true;
	}

	public function hit( string $action, string $subject, int $limit, int $window_seconds ): bool|WP_Error {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'loginplus_rate_limits' );
		$now = time();
		$start = $now - ( $now % $window_seconds );
		$start_sql = gmdate( 'Y-m-d H:i:s', $start );
		$end_sql = gmdate( 'Y-m-d H:i:s', $start + $window_seconds );
		$hash = hash_hmac( 'sha256', $subject, wp_salt( 'nonce' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Initialize a unique live counter without overwriting concurrent hits.
		$created = $wpdb->query( $wpdb->prepare(
			'INSERT INTO %i (action_name, subject_hash, window_started_at, window_ends_at, request_count, updated_at) VALUES (%s,%s,%s,%s,0,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id',
			$table, $action, $hash, $start_sql, $end_sql
		) );
		if ( false === $created ) {
			return Otp_Quota::unavailable();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Enforce the ceiling in the same write as the increment.
		$incremented = $wpdb->query( $wpdb->prepare(
			'UPDATE %i SET request_count=request_count+1, updated_at=UTC_TIMESTAMP() WHERE action_name=%s AND subject_hash=%s AND window_started_at=%s AND request_count < %d',
			$table, $action, $hash, $start_sql, $limit
		) );
		if ( false === $incremented ) {
			return Otp_Quota::unavailable();
		}
		if ( 0 === $incremented ) {
			return new WP_Error( 'loginplus_rate_limited', __( 'Too many requests. Please try again later.', 'loginplus-mobile-auth' ), array( 'status' => 429, 'retry_after' => max( 1, ( $start + $window_seconds ) - $now ) ) );
		}
		return true;
	}

	public function clear( string $action, string $subject ): void {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'loginplus_rate_limits' );
		$hash  = hash_hmac( 'sha256', $subject, wp_salt( 'nonce' ) );
		$wpdb->delete( $table, array( 'action_name' => $action, 'subject_hash' => $hash ), array( '%s', '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Clears plugin-owned security counters.
	}

	private function count( string $action, string $subject, int $window_seconds ): int|WP_Error {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'loginplus_rate_limits' );
		$now   = time();
		$start = gmdate( 'Y-m-d H:i:s', $now - ( $now % $window_seconds ) );
		$hash  = hash_hmac( 'sha256', $subject, wp_salt( 'nonce' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Authentication decisions require the current counter across all workers.
		$count = $wpdb->get_var( $wpdb->prepare( 'SELECT request_count FROM %i WHERE action_name = %s AND subject_hash = %s AND window_started_at = %s', $table, $action, $hash, $start ) );
		return $wpdb->last_error ? Otp_Quota::unavailable() : absint( $count );
	}
}
