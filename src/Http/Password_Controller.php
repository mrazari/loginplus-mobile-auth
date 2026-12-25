<?php
/**
 * Password authentication REST endpoint.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Http;

use LoginPlus\MobileAuth\Application\Auth\Password_Service;
use LoginPlus\MobileAuth\Application\Auth\Redirect_Service;
use LoginPlus\MobileAuth\Application\Auth\Session_Service;
use LoginPlus\MobileAuth\Application\Auth\Otp_Service;
use LoginPlus\MobileAuth\Application\Auth\Recovery_Service;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Password_Controller {
	public function register(): void { add_action( 'rest_api_init', array( $this, 'routes' ) ); }
	public function routes(): void {
		$string = array( 'type' => 'string', 'required' => true, 'minLength' => 1, 'maxLength' => 4096 );
		$routes = array(
			'send' => array( 'mobile' => Auth_Request::mobile_arg(), 'redirect_to' => array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw' ) ),
			'verify' => array( 'challenge' => $string, 'code' => $string ),
			'reset' => array( 'token' => $string, 'password' => $string, 'repeat' => $string ),
		);
		foreach ( $routes as $action => $args ) {
			register_rest_route( 'loginplus/v1', '/recovery/' . $action, array(
				'methods' => WP_REST_Server::CREATABLE,
				'permission_callback' => static fn( $request ) => $request->is_json_content_type() && ! is_user_logged_in(),
				'args' => $args,
				'callback' => function ( WP_REST_Request $request ) use ( $action ) {
					nocache_headers();
					// Never accept recovery credentials from a query string.
					$body = $request->get_json_params();
					$required = match ( $action ) {
						'send' => array( 'mobile' ),
						'verify' => array( 'challenge', 'code' ),
						'reset' => array( 'token', 'password', 'repeat' ),
					};
					foreach ( $required as $field ) {
						if ( ! isset( $body[ $field ] ) || ! is_string( $body[ $field ] ) ) {
							return Recovery_Service::invalid();
						}
					}
					$result = match ( $action ) {
						'send' => ( new Otp_Service() )->create( $request['mobile'], (string) $request['redirect_to'], true ),
						'verify' => ( new Otp_Service() )->verify( $request['challenge'], $request['code'], true ),
						'reset' => ( new Recovery_Service() )->reset( $request['token'], $request['password'], $request['repeat'] ),
					};
					if ( is_wp_error( $result ) ) {
						return $result;
					}
					unset( $result['delivery_unknown'] );
					return new WP_REST_Response( $result, 200, array( 'Cache-Control' => 'private, no-store' ) );
				},
			) );
		}
		register_rest_route(
			'loginplus/v1', '/password-login',
			array(
				'methods' => WP_REST_Server::CREATABLE, 'callback' => array( $this, 'login' ), 'permission_callback' => '__return_true',
				'args' => array(
					'mobile' => Auth_Request::mobile_arg(),
					'password' => array( 'required' => true, 'type' => 'string', 'validate_callback' => static fn( $value ): bool => '' !== (string) $value && strlen( (string) $value ) <= 4096 ),
					'redirect_to' => array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw' ),
				),
			)
		);
	}
	public function login( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		nocache_headers();
		$user = ( new Password_Service() )->authenticate( (string) $request->get_param( 'mobile' ), (string) $request->get_param( 'password' ) );
		if ( is_wp_error( $user ) ) { return $user; }
		$session = ( new Session_Service() )->login( $user );
		if ( is_wp_error( $session ) ) { return $session; }
		$redirect = ( new Redirect_Service() )->resolve( (string) $request->get_param( 'redirect_to' ) );
		return new WP_REST_Response( array( 'success' => true, 'redirect' => $redirect ), 200, array( 'Cache-Control' => 'no-store' ) );
	}
}
