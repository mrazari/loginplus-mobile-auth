<?php
/**
 * Atomic OTP challenge persistence.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Infrastructure\Repositories;

use LoginPlus\MobileAuth\Security\Otp_Quota;

defined( 'ABSPATH' ) || exit;

final class Challenge_Repository {
	private function table(): string {
		global $wpdb;
		return esc_sql( $wpdb->prefix . 'loginplus_challenges' );
	}

	public function create( string $token, array $data ): bool {
		global $wpdb;
		return false !== $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic custom-table persistence has no WordPress API equivalent.
			$this->table(),
			array(
				'token_hash' => hash( 'sha256', $token ), 'status' => 'staged', 'code_hash' => $data['code_hash'], 'purpose' => $data['purpose'],
				'target' => $data['target'], 'user_id' => absint( $data['user_id'] ), 'redirect_to' => $data['redirect_to'],
				'code_length' => absint( $data['code_length'] ), 'max_attempts' => absint( $data['max_attempts'] ),
				'expires_at' => gmdate( 'Y-m-d H:i:s', absint( $data['expires'] ) ), 'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s' )
		);
	}

	public function get( string $token, string $purpose = 'login' ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE token_hash = %s AND purpose = %s AND status = %s LIMIT 1', hash( 'sha256', $token ), $purpose, 'pending' ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared query against a plugin-owned table; live challenge state must not be cached.
		return is_array( $row ) ? $row : null;
	}

	public function create_registration( string $token, string $mobile, string $redirect_to, int $ttl ): bool {
		global $wpdb;
		$this->invalidate_target( $mobile, 'register' );
		$now = current_time( 'mysql', true );
		return false !== $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic custom-table persistence has no WordPress API equivalent.
			$this->table(),
			array(
				'token_hash' => hash( 'sha256', $token ), 'active_key' => hash( 'sha256', 'register|' . $mobile ), 'code_hash' => '', 'purpose' => 'register', 'target' => $mobile,
				'user_id' => 0, 'redirect_to' => $redirect_to, 'code_length' => 0, 'max_attempts' => 1,
				'expires_at' => gmdate( 'Y-m-d H:i:s', time() + $ttl ), 'created_at' => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s' )
		);
	}

	public function get_registration( string $token ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE token_hash = %s AND purpose = %s AND status = %s AND expires_at > %s LIMIT 1', hash( 'sha256', $token ), 'register', 'pending', current_time( 'mysql', true ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared query against a plugin-owned table; live token state must not be cached.
		return is_array( $row ) ? $row : null;
	}

	public function fail_attempt( int $id, int $max_attempts ): int|\WP_Error {
		global $wpdb;
		$updated = $wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET active_key = IF(attempts + 1 >= %d, NULL, active_key), status = IF(attempts + 1 >= %d, 'locked', status), attempts = attempts + 1 WHERE id = %d AND status = 'pending'", $max_attempts, $max_attempts, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Atomic update against a plugin-owned table.
		if ( false === $updated ) {
			return Otp_Quota::unavailable();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the current failed-attempt count after the atomic increment.
		$count = $wpdb->get_var( $wpdb->prepare( 'SELECT attempts FROM %i WHERE id = %d', $this->table(), $id ) );
		return null === $count ? Otp_Quota::unavailable() : absint( $count );
	}

	public function reserve_registration( array $record ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reserve the live registration token exactly once.
		return 1 === $wpdb->query( $wpdb->prepare(
			"UPDATE %i SET status = 'reserved' WHERE id = %d AND purpose = 'register' AND status = 'pending' AND active_key = %s AND expires_at > UTC_TIMESTAMP()",
			$this->table(), $record['id'], hash( 'sha256', 'register|' . $record['target'] )
		) );
	}

	public function finish_registration( array $record ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Consume only the currently reserved registration token.
		return 1 === $wpdb->query( $wpdb->prepare(
			"UPDATE %i SET status = 'consumed', active_key = NULL, consumed_at = UTC_TIMESTAMP() WHERE id = %d AND purpose = 'register' AND status = 'reserved' AND active_key = %s",
			$this->table(), $record['id'], hash( 'sha256', 'register|' . $record['target'] )
		) );
	}

	public function release_registration( array $record, int $created_id = 0 ): void {
		global $wpdb;
		// Keep the reservation if cleanup is incomplete, ownership changed, or the database cannot confirm absence.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Release only after checking live user and identity ownership atomically.
		$wpdb->query( $wpdb->prepare(
			"UPDATE %i SET status = 'pending' WHERE id = %d AND purpose = 'register' AND status = 'reserved' AND active_key = %s AND expires_at > UTC_TIMESTAMP()
			AND NOT EXISTS (SELECT 1 FROM %i WHERE ID = %d)
			AND NOT EXISTS (SELECT 1 FROM %i WHERE user_id = %d OR (meta_key = 'loginplus_mobile' AND meta_value = %s))
			AND NOT EXISTS (SELECT 1 FROM %i WHERE user_id = %d OR (identity_type = 'mobile' AND identity_value = %s))",
			$this->table(), $record['id'], hash( 'sha256', 'register|' . $record['target'] ),
			$wpdb->users, $created_id, $wpdb->usermeta, $created_id, $record['target'],
			$wpdb->prefix . 'loginplus_identities', $created_id, $record['target']
		) );
	}

	public function consume( int $id ): bool {
		global $wpdb;
		return 1 === $wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET active_key = NULL, status = 'consumed', consumed_at = %s WHERE id = %d AND status = 'pending' AND expires_at > %s", current_time( 'mysql', true ), $id, current_time( 'mysql', true ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Conditional update guarantees one-time consumption.
	}

	public function cancel( string $token ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET active_key = NULL, status = 'cancelled' WHERE token_hash = %s AND status = 'staged'", hash( 'sha256', $token ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared state update against a plugin-owned table.
	}

	private function invalidate_target( string $target, string $purpose ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET active_key = NULL, status = 'replaced' WHERE target = %s AND purpose = %s AND status = 'pending'", $target, $purpose ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared state update against a plugin-owned table.
	}

	public function authorize_reset( int $id, string $token, string $binding ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Exchange a pending code for one reset grant atomically.
		return 1 === $wpdb->query( $wpdb->prepare(
			"UPDATE %i SET status='authorized', token_hash=%s, code_hash=%s, expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 MINUTE)
			WHERE id=%d AND purpose='recovery' AND status='pending' AND attempts<max_attempts AND expires_at>UTC_TIMESTAMP()",
			$this->table(), hash( 'sha256', $token ), $binding, $id
		) );
	}

	public function reset_grant( string $token ): ?array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reset grants can expire or be consumed by another request.
		return $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM %i WHERE purpose='recovery' AND status='authorized' AND token_hash=%s AND expires_at>UTC_TIMESTAMP()",
			$this->table(), hash( 'sha256', $token )
		), ARRAY_A );
	}

	public function consume_reset( string $token ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Consume the unexpired reset grant exactly once.
		return 1 === $wpdb->query( $wpdb->prepare(
			"UPDATE %i SET status='consumed', active_key=NULL, consumed_at=UTC_TIMESTAMP()
			WHERE purpose='recovery' AND status='authorized' AND token_hash=%s AND expires_at>UTC_TIMESTAMP()",
			$this->table(), hash( 'sha256', $token )
		) );
	}

	public function activate( string $token, string $mobile, string $purpose = 'login' ): bool {
		global $wpdb;
		$table = $this->table();
		$result = Otp_Quota::transaction( function () use ( $wpdb, $table, $token, $mobile, $purpose ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Lock the staged challenge for transactional activation.
			$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE token_hash=%s AND status='staged' AND expires_at>UTC_TIMESTAMP() FOR UPDATE", $table, hash( 'sha256', $token ) ) );
			if ( ! $id ) {
				return false;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Invalidate older challenges in the activation transaction.
			$replaced = $wpdb->query( $wpdb->prepare( "UPDATE %i SET active_key=NULL, status='replaced' WHERE target=%s AND purpose=%s AND id < %d AND status IN ('pending','staged','authorized')", $table, $mobile, $purpose, $id ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Activate only the locked challenge in the same transaction.
			return false !== $replaced && 1 === $wpdb->query( $wpdb->prepare( "UPDATE %i SET active_key=%s, status='pending' WHERE id=%d AND status='staged'", $table, hash( 'sha256', $purpose . '|' . $mobile ), $id ) );
		} );
		return true === $result;
	}
}
