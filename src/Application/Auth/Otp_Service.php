<?php
/**
 * OTP challenge workflow.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Infrastructure\Repositories\Challenge_Repository;
use LoginPlus\MobileAuth\Security\Authentication_Policy;
use LoginPlus\MobileAuth\Security\Otp_Quota;
use LoginPlus\MobileAuth\Support\Mobile_Normalizer;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Otp_Service {
	public function create( string $mobile, string $redirect_to, bool $recovery = false ): array|WP_Error {
		$policy = new Authentication_Policy();
		$purpose = $recovery ? 'recovery' : 'login';
		$allowed = $recovery ? $policy->require_recovery() : $policy->require_otp();
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$sender        = new Otp_Sender();
		$configuration = $sender->configuration();
		if ( is_wp_error( $configuration ) ) {
			return $configuration;
		}
		$quota = new Otp_Quota( $mobile, $configuration['settings'] );
		$limited = $quota->reserve();
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}
		$settings = $configuration['settings'];
		$length   = max( 4, min( 6, absint( $settings['otp_length'] ) ) );
		$ttl      = max( 60, min( 600, absint( $settings['otp_expiry'] ?? 60 ) ) );
		$code     = (string) random_int( 10 ** ( $length - 1 ), ( 10 ** $length ) - 1 );
		$challenge = bin2hex( random_bytes( 24 ) );
		$user = $recovery ? Recovery_Service::account( $mobile ) : ( new Identity_Service() )->find( $mobile );
		if ( $recovery && ! $user ) {
			return array( 'challenge' => $challenge, 'length' => $length, 'expires_in' => $ttl, 'resend_after' => $quota->remaining() );
		}
		$binding = $recovery ? Recovery_Service::binding( $user ) : '';
		$repository = new Challenge_Repository();
		$expires = time() + $ttl;
		$stored    = $repository->create(
			$challenge,
			array(
				'code_hash' => hash_hmac( 'sha256', $challenge . '|' . $code . $binding, wp_salt( 'auth' ) ), 'purpose' => $purpose,
				'target' => $mobile, 'user_id' => $user?->ID ?? 0,
				'redirect_to' => ( new Redirect_Service() )->internal( $redirect_to ), 'code_length' => $length,
				'max_attempts' => max( 1, min( 10, absint( Settings::get( 'security' )['otp_attempts'] ?? 5 ) ) ), 'expires' => $expires,
			)
		);
		if ( ! $stored ) {
			$refund = $quota->refund();
			return is_wp_error( $refund ) ? $refund : Otp_Quota::unavailable();
		}
		$sent = $sender->send( $configuration, $mobile, $code );
		if ( is_wp_error( $sent ) && ! empty( $sent->get_error_data()['definitive'] ) ) {
			$repository->cancel( $challenge );
			$refund = $quota->refund();
			$sent->add_data( array( 'status' => 502, 'retry_after' => min( 15, $quota->remaining() ) ) );
			return is_wp_error( $refund ) ? $refund : $sent;
		}
		if ( ! $repository->activate( $challenge, $mobile, $purpose ) ) {
			return Otp_Quota::unavailable();
		}
		return array( 'delivery_unknown' => is_wp_error( $sent ), 'resend_after' => $quota->remaining(), 'challenge' => $challenge, 'length' => $length, 'expires_in' => max( 0, $expires - time() ) );
	}

	public function verify( string $challenge, string $code, bool $recovery = false ): array|WP_Error {
		$code       = preg_replace( '/\D+/', '', Mobile_Normalizer::digits( $code ) );
		$repository = new Challenge_Repository();
		if ( $recovery ) {
			$allowed = ( new Authentication_Policy() )->require_recovery();
			if ( is_wp_error( $allowed ) ) {
				return $allowed;
			}
		}
		$record = $repository->get( $challenge, $recovery ? 'recovery' : 'login' );
		if ( ! $record || time() >= strtotime( (string) $record['expires_at'] . ' UTC' ) || ! preg_match( '/^\d{' . absint( $record['code_length'] ) . '}$/', $code ) ) {
			return new WP_Error( 'loginplus_invalid_otp', __( 'کد تأیید صحیح یا معتبر نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		$binding = '';
		if ( $recovery ) {
			$user = Recovery_Service::account( $record['target'] );
			if ( ! $user || $user->ID !== (int) $record['user_id'] ) {
				return Recovery_Service::invalid();
			}
			$binding = Recovery_Service::binding( $user );
		}
		$expected = hash_hmac( 'sha256', $challenge . '|' . $code . $binding, wp_salt( 'auth' ) );
		if ( ! hash_equals( (string) $record['code_hash'], $expected ) ) {
			$attempts = $repository->fail_attempt( absint( $record['id'] ), absint( $record['max_attempts'] ) );
			if ( is_wp_error( $attempts ) ) {
				return $attempts;
			}
			return $attempts >= absint( $record['max_attempts'] )
				? new WP_Error( 'loginplus_otp_locked', __( 'تعداد تلاش‌ها بیش از حد مجاز است.', 'loginplus-mobile-auth' ), array( 'status' => 429 ) )
				: new WP_Error( 'loginplus_invalid_otp', __( 'کد تأیید صحیح یا معتبر نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		if ( $recovery ) {
			$token = bin2hex( random_bytes( 32 ) );
			return $repository->authorize_reset( (int) $record['id'], $token, $binding )
				? array( 'reset_token' => $token ) : Recovery_Service::invalid();
		}
		if ( ! $repository->consume( absint( $record['id'] ) ) ) {
			return new WP_Error( 'loginplus_invalid_otp', __( 'این کد تأیید قبلاً استفاده شده است.', 'loginplus-mobile-auth' ), array( 'status' => 409 ) );
		}

		$identity = new Identity_Service();
		if ( ! empty( $record['user_id'] ) ) {
			$user = $identity->find( (string) $record['target'] );
			if ( $user && $user->ID === absint( $record['user_id'] ) ) {
				if ( ! $identity->promote_after_otp( $user, (string) $record['target'] ) ) {
					return new WP_Error( 'loginplus_identity_conflict', __( 'این شماره موبایل به حساب دیگری متصل است.', 'loginplus-mobile-auth' ), array( 'status' => 409 ) );
				}
				return array( 'user' => $user, 'redirect_to' => (string) $record['redirect_to'] );
			}
		}
		$token = bin2hex( random_bytes( 24 ) );
		if ( ! $repository->create_registration( $token, (string) $record['target'], (string) $record['redirect_to'], MINUTE_IN_SECONDS * 10 ) ) {
			return new WP_Error( 'loginplus_registration_failed', __( 'درخواست ثبت‌نام ساخته نشد.', 'loginplus-mobile-auth' ), array( 'status' => 500 ) );
		}
		return array( 'registration_token' => $token );
	}

}
