<?php
/**
 * Sends OTP through the selected provider.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Providers\Bale_Provider;
use LoginPlus\MobileAuth\Providers\Farazsms_Provider;
use LoginPlus\MobileAuth\Providers\Ippanel_Provider;
use LoginPlus\MobileAuth\Providers\Melipayamak_Provider;
use LoginPlus\MobileAuth\Providers\Smsir_Provider;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Otp_Sender {
	public function configuration(): array|WP_Error {
		$providers = Settings::get( 'provider' );
		$active = $providers['active_provider'];
		$routes = array( $active );
		if ( ! empty( $providers['backup_enabled'] ) && $providers['backup_provider'] !== $active ) {
			$routes[] = $providers['backup_provider'];
		}
		$sms = array();
		foreach ( $routes as $name ) {
			if ( in_array( $name, array( 'melipayamak', 'farazsms', 'ippanel', 'smsir' ), true ) && $this->configured( $name, $providers[ $name ] ) ) {
				$sms[] = array( 'active' => $name, 'settings' => $providers[ $name ] );
			}
		}
		$bale = Settings::get( 'bale' );
		$bale_ready = ! empty( $bale['enabled'] ) && ( 'v2' === ( $bale['api_version'] ?? '' )
			? ! empty( $bale['client_id'] ) && ! empty( $bale['client_secret'] )
			: ! empty( $bale['api_key'] ) && ! empty( $bale['bot_id'] ) );
		if ( $sms || $bale_ready ) {
			return array( 'sms' => $sms, 'settings' => $providers[ $active ] ?? array(), 'bale' => $bale_ready ? $bale : null );
		}
		return new WP_Error( 'loginplus_provider_unavailable', __( 'سرویس ارسال کد در دسترس نیست.', 'loginplus-mobile-auth' ), array( 'status' => 503 ) );
	}

	private function configured( string $active, array $settings ): bool {
		if ( 'farazsms' === $active ) {
			$configured = ! empty( $settings['api_key'] ) && ! empty( $settings['pattern_code'] ) && ! empty( $settings['variable_name'] );
		} elseif ( 'ippanel' === $active ) {
			$auth       = 'credentials' === ( $settings['auth_method'] ?? '' ) ? ! empty( $settings['username'] ) && ! empty( $settings['password'] ) : ! empty( $settings['api_key'] );
			$configured = $auth && ! empty( $settings['pattern_code'] ) && ! empty( $settings['variable_name'] ) && ! empty( $settings['from_number'] );
		} elseif ( 'smsir' === $active ) {
			$configured = ! empty( $settings['api_key'] ) && ! empty( $settings['template_id'] ) && ! empty( $settings['parameter_name'] );
		} else {
			$configured = ! empty( $settings['username'] ) && ! empty( $settings['password'] ) && ! empty( $settings['body_id'] );
		}
		return $configured;
	}

	public function send( array $configuration, string $mobile, string $code ): bool|WP_Error {
		$sms = null;
		$bale = null;
		// The two SMS requests share one budget. Bale is an independent delivery channel.
		$deadline = microtime( true ) + 25;
		foreach ( $configuration['sms'] as $route ) {
			$remaining = (int) floor( $deadline - microtime( true ) );
			if ( $remaining < 1 ) {
				break;
			}
			try {
				$sms = $this->send_sms( $route, $mobile, $code, min( 15, $remaining ) );
			} catch ( \Throwable $exception ) {
				$sms = new WP_Error( 'loginplus_sms_unknown' );
			}
			if ( ! is_wp_error( $sms ) || 400 !== ( $sms->get_error_data()['status'] ?? 0 ) ) {
				break;
			}
		}
		if ( ! empty( $configuration['bale'] ) ) {
			try {
				$bale = ( new Bale_Provider() )->send( $configuration['bale'], $mobile, $code );
			} catch ( \Throwable $exception ) {
				$bale = new WP_Error( 'loginplus_bale_unknown' );
			}
		}
		if ( is_array( $sms ) || true === $bale ) {
			return true;
		}

		// Keep the code usable if either transport may have delivered it.
		$definitive = true;
		foreach ( array( $sms, $bale ) as $result ) {
			if ( is_wp_error( $result ) && 400 !== ( $result->get_error_data()['status'] ?? 0 ) ) {
				$definitive = false;
			}
		}
		return new WP_Error( 'loginplus_send_failed', __( 'ارسال کد تأیید انجام نشد. کمی بعد دوباره تلاش کنید.', 'loginplus-mobile-auth' ), array( 'status' => 502, 'definitive' => $definitive ) );
	}

	private function send_sms( array $configuration, string $mobile, string $code, int $timeout ): array|WP_Error {
		$active   = $configuration['active'];
		$settings = $configuration['settings'];
		if ( 'farazsms' === $active ) {
			$result = ( new Farazsms_Provider( $timeout ) )->send_pattern( (string) $settings['api_key'], (string) $settings['pattern_code'], $mobile, (string) $settings['variable_name'], $code, (string) ( $settings['line_number'] ?? '90008361' ) );
		} elseif ( 'ippanel' === $active ) {
			$result = ( new Ippanel_Provider( $timeout ) )->send_pattern_with_credentials( $settings, $mobile, $code );
		} elseif ( 'smsir' === $active ) {
			$result = ( new Smsir_Provider( $timeout ) )->send_verify( (string) $settings['api_key'], absint( $settings['template_id'] ), $mobile, (string) $settings['parameter_name'], $code );
		} else {
			$result = ( new Melipayamak_Provider( $timeout ) )->send_pattern( (string) $settings['username'], (string) $settings['password'], $mobile, absint( $settings['body_id'] ), array( $code ) );
		}
		return $result;
	}
}
