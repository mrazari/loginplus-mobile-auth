<?php
/**
 * Transactional reservations for SMS verification requests.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Security;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Otp_Quota {
	private string $table;
	private array $subjects;
	private string $mobile;
	private int $started;
	private string $hour;
	private int $limit;
	private bool $refundable = false;

	public function __construct( string $mobile, array $settings ) {
		global $wpdb;
		$this->table = $wpdb->prefix . 'loginplus_rate_limits';
		$this->limit = max( 1, min( 20, absint( $settings['hourly_limit'] ?? 5 ) ) );
		$mode = $settings['limit_by'] ?? 'both';
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$this->mobile = hash_hmac( 'sha256', 'mobile|' . $mobile, wp_salt( 'nonce' ) );
		$this->subjects = array();
		if ( 'ip' !== $mode || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$this->subjects[] = $this->mobile;
		}
		if ( 'mobile' !== $mode && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			array_unshift( $this->subjects, hash_hmac( 'sha256', 'ip|' . inet_ntop( inet_pton( $ip ) ), wp_salt( 'nonce' ) ) );
		}
		$this->started = time();
		$this->hour = gmdate( 'Y-m-d H:i:s', $this->started - $this->started % HOUR_IN_SECONDS );
	}

	public static function unavailable(): WP_Error {
		return new WP_Error( 'loginplus_quota_unavailable', __( 'اعتبارسنجی موقتاً در دسترس نیست.', 'loginplus-mobile-auth' ), array( 'status' => 503 ) );
	}

	private function limited( int $until ): WP_Error {
		return new WP_Error( 'loginplus_rate_limited', __( 'تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.', 'loginplus-mobile-auth' ), array( 'status' => 429, 'retry_after' => max( 1, $until - time() ) ) );
	}

	public static function transaction( callable $work ): bool|WP_Error {
		global $wpdb;
		for ( $attempt = 0; $attempt < 3; ++$attempt ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reserve all quota subjects in one transaction.
			if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
				return self::unavailable();
			}
			$committed = false;
			try {
				$result = $work();
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Commit all quota changes together.
				$committed = true === $result && false !== $wpdb->query( 'COMMIT' );
				if ( $committed ) {
					return true;
				}
				// Retry only a deadlock, for which InnoDB rolled back the entire transaction.
				if ( false === stripos( $wpdb->last_error, 'Deadlock found' ) ) {
					return is_wp_error( $result ) ? $result : self::unavailable();
				}
			} finally {
				if ( ! $committed ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Roll back partial quota reservations.
					$wpdb->query( 'ROLLBACK' );
				}
			}
		}
		return self::unavailable();
	}

	private function increment( string $action, int $maximum ): bool|WP_Error {
		global $wpdb;
		$end = strtotime( $this->hour . ' UTC' ) + HOUR_IN_SECONDS;
		foreach ( $this->subjects as $hash ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Initialize a unique hourly counter under transaction lock.
			$insert = $wpdb->query( $wpdb->prepare(
				'INSERT INTO %i (action_name, subject_hash, window_started_at, window_ends_at, request_count, updated_at) VALUES (%s,%s,%s,%s,0,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id',
				$this->table, $action, $hash, $this->hour, gmdate( 'Y-m-d H:i:s', $end )
			) );
			if ( false === $insert ) {
				return self::unavailable();
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Check and increment the live quota atomically.
			$count = $wpdb->query( $wpdb->prepare(
				'UPDATE %i SET request_count=request_count+1, updated_at=UTC_TIMESTAMP() WHERE action_name=%s AND subject_hash=%s AND window_started_at=%s AND request_count < %d',
				$this->table, $action, $hash, $this->hour, $maximum
			) );
			if ( 1 !== $count ) {
				return false === $count ? self::unavailable() : $this->limited( $end );
			}
		}
		return true;
	}

	public function reserve(): bool|WP_Error {
		global $wpdb;
		if ( (int) get_option( 'loginplus_schema_version' ) < 6 ) {
			return self::unavailable();
		}
		$attempt = self::transaction( fn() => $this->increment( 'otp_attempt', 3 * $this->limit ) );
		if ( is_wp_error( $attempt ) ) {
			return $attempt;
		}
		$result = self::transaction( function () use ( $wpdb ) {
			$quota = $this->increment( 'otp_send', $this->limit );
			if ( is_wp_error( $quota ) ) {
				return $quota;
			}
			// A stable unique key serializes successive reservations across minute boundaries.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Create or lock the unique cooldown record.
			$insert = $wpdb->query( $wpdb->prepare(
				"INSERT INTO %i (action_name, subject_hash, window_started_at, window_ends_at, request_count, updated_at) VALUES ('otp_wait',%s,'1970-01-01','1970-01-01',0,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id",
				$this->table, $this->mobile
			) );
			if ( false === $insert ) {
				return self::unavailable();
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the locked deadline before allowing another send.
			$end = $wpdb->get_var( $wpdb->prepare( "SELECT window_ends_at FROM %i WHERE action_name='otp_wait' AND subject_hash=%s FOR UPDATE", $this->table, $this->mobile ) );
			if ( null === $end ) {
				return self::unavailable();
			}
			$this->started = time();
			$until = strtotime( $end . ' UTC' );
			if ( $until > $this->started ) {
				return $this->limited( $until );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Set the deadline within the reservation transaction.
			return 1 === $wpdb->query( $wpdb->prepare(
				"UPDATE %i SET window_ends_at=%s, updated_at=%s WHERE action_name='otp_wait' AND subject_hash=%s",
				$this->table, gmdate( 'Y-m-d H:i:s', $this->started + 60 ), gmdate( 'Y-m-d H:i:s', $this->started ), $this->mobile
			) );
		} );
		$this->refundable = true === $result;
		return $result;
	}

	public function remaining(): int {
		return max( 0, $this->started + 60 - time() );
	}

	public function refund(): bool|WP_Error {
		global $wpdb;
		if ( ! $this->refundable ) {
			return true;
		}
		$result = self::transaction( function () use ( $wpdb ) {
			foreach ( $this->subjects as $hash ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Refund one unit from the original locked window.
				if ( false === $wpdb->query( $wpdb->prepare(
					"UPDATE %i SET request_count=request_count-1 WHERE action_name='otp_send' AND subject_hash=%s AND window_started_at=%s AND request_count>0",
					$this->table, $hash, $this->hour
				) ) ) {
					return false;
				}
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Shorten only the original request cooldown atomically.
			return false !== $wpdb->query( $wpdb->prepare(
				"UPDATE %i SET window_ends_at=LEAST(window_ends_at,%s) WHERE action_name='otp_wait' AND subject_hash=%s AND updated_at=%s",
				$this->table, gmdate( 'Y-m-d H:i:s', time() + 15 ), $this->mobile, gmdate( 'Y-m-d H:i:s', $this->started )
			) );
		} );
		$this->refundable = false;
		return $result;
	}
}
