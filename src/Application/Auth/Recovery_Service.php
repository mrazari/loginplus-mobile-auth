<?php
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Infrastructure\Repositories\Challenge_Repository;
use LoginPlus\MobileAuth\Infrastructure\Repositories\Identity_Repository;
use LoginPlus\MobileAuth\Security\Authentication_Policy;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Recovery_Service {
	public static function account( string $mobile ): ?WP_User {
		$identities = new Identity_Repository();
		$user = $identities->find_verified_mobile( $mobile ) ?? $identities->find_legacy_mobile( $mobile );
		if ( ! $user || ! is_user_member_of_blog( $user->ID ) || true !== wp_is_password_reset_allowed_for_user( $user ) ) {
			return null;
		}
		return $user;
	}

	public static function binding( WP_User $user ): string {
		return hash_hmac( 'sha256', $user->ID . '|' . $user->user_pass, wp_salt( 'auth' ) );
	}

	public static function invalid(): WP_Error {
		return new WP_Error( 'loginplus_reset_invalid', __( 'درخواست بازیابی معتبر نیست. دوباره کد بگیرید.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
	}

	public function reset( string $token, string $password, string $repeat ): array|WP_Error {
		$allowed = ( new Authentication_Policy() )->require_recovery();
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		if ( $password !== $repeat || trim( $password ) !== $password || strlen( $password ) > 4096 || ! preg_match( '/^[^\x00\r\n]{8,}$/uD', $password ) ) {
			return new WP_Error( 'loginplus_reset_password', __( 'هر دو رمز باید یکسان و حداقل ۸ کاراکتر باشند و ابتدا یا انتهای آن‌ها فاصله نباشد.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		$repository = new Challenge_Repository();
		$grant = $repository->reset_grant( $token );
		$user = $grant ? self::account( $grant['target'] ) : null;
		if ( ! $user || $user->ID !== (int) $grant['user_id'] || ! hash_equals( $grant['code_hash'], self::binding( $user ) ) ) {
			return self::invalid();
		}
		$errors = new WP_Error();
		do_action( 'validate_password_reset', $errors, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core password reset validation hook.
		if ( $errors->has_errors() ) {
			return new WP_Error( 'loginplus_reset_policy', __( 'رمز جدید با شرایط امنیتی سایت سازگار نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		if ( headers_sent() ) {
			return new WP_Error( 'loginplus_reset_headers', __( 'امکان ورود در این لحظه وجود ندارد.', 'loginplus-mobile-auth' ), array( 'status' => 503 ) );
		}
		if ( ! $repository->consume_reset( $token ) ) {
			return self::invalid();
		}
		reset_password( $user, $password );
		$current = get_userdata( $user->ID );
		if ( ! $current || ! wp_check_password( $password, $current->user_pass, $current->ID ) || hash_equals( $grant['code_hash'], self::binding( $current ) ) ) {
			return new WP_Error( 'loginplus_reset_failed', __( 'ذخیره رمز تأیید نشد. دوباره درخواست بازیابی بدهید.', 'loginplus-mobile-auth' ), array( 'status' => 503 ) );
		}
		\WP_Session_Tokens::get_instance( $current->ID )->destroy_all();
		$session = ( new Session_Service() )->login( $current, true );
		if ( is_wp_error( $session ) ) {
			return new WP_Error( 'loginplus_reset_login', __( 'رمز تغییر کرد. برای ورود دوباره اقدام کنید.', 'loginplus-mobile-auth' ), array( 'status' => 403 ) );
		}
		return array( 'redirect' => ( new Redirect_Service() )->resolve( $grant['redirect_to'] ) );
	}
}
