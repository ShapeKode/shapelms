<?php
/**
 * Account endpoints for the signed-in user.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Services\ProfileService;
use WP_REST_Request;
use WP_REST_Server;

/**
 * Password change from the dashboard.
 */
class AccountController extends RestController {

	/**
	 * Base.
	 *
	 * @var string
	 */
	protected $rest_base = 'account';

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		// Passwords are read as typed: sanitizing would change them.
		$password = array(
			'type'     => 'string',
			'required' => true,
		);

		$this->route(
			'/password',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'change_password' ),
				'permission_callback' => array( $this, 'allow_logged_in' ),
				'args'                => array(
					'current_password' => $password,
					'new_password'     => $password,
					'confirm_password' => $password,
				),
			)
		);
	}

	/**
	 * Changes the current user's password.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function change_password( WP_REST_Request $request ) {
		$result = ProfileService::change_password(
			get_current_user_id(),
			(string) $request->get_param( 'current_password' ),
			(string) $request->get_param( 'new_password' ),
			(string) $request->get_param( 'confirm_password' )
		);

		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}

		return array( 'changed' => true );
	}
}
