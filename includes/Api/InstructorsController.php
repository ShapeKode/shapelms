<?php
/**
 * Instructor endpoints.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Services\InstructorService;
use ShapeLMS\Services\ProfileService;
use WP_REST_Request;
use WP_REST_Server;

/**
 * Apply, approve, reject, list, profile.
 */
class InstructorsController extends RestController {

	/**
	 * Base.
	 *
	 * @var string
	 */
	protected $rest_base = 'instructors';

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$this->route(
			'',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_instructors' ),
				'permission_callback' => array( $this, 'allow_manager' ),
				'args'                => array_merge(
					$this->pagination_args(),
					array(
						'status' => array(
							'type'    => 'string',
							'default' => 'all',
							'enum'    => array( 'all', 'pending', 'approved', 'rejected', 'blocked' ),
						),
					)
				),
			)
		);

		$this->route(
			'/apply',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'apply' ),
				'permission_callback' => array( $this, 'allow_logged_in' ),
				'args'                => array(
					'headline' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'bio'      => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'wp_kses_post',
					),
				),
			)
		);

		$this->route(
			'/bulk',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'bulk' ),
				'permission_callback' => array( $this, 'allow_manager' ),
				'args'                => array(
					'action' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'approved', 'rejected', 'blocked', 'delete' ),
					),
					// User ids.
					'ids'    => array(
						'type'     => 'array',
						'required' => true,
						'items'    => array( 'type' => 'integer' ),
						'minItems' => 1,
						'maxItems' => 100,
					),
				),
			)
		);

		$this->route(
			'/(?P<id>\d+)/status',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'set_status' ),
				'permission_callback' => array( $this, 'allow_manager' ),
				'args'                => array(
					'id'     => $this->id_arg(),
					'status' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'approved', 'rejected', 'blocked' ),
					),
				),
			)
		);

		$this->route(
			'/me',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'me' ),
					'permission_callback' => array( $this, 'allow_logged_in' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_profile' ),
					'permission_callback' => array( $this, 'allow_logged_in' ),
					'args'                => array(
						'headline' => array(
							'type'              => 'string',
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'bio'      => array(
							'type'              => 'string',
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => 'wp_kses_post',
						),
						'social'       => array(
							'type'              => 'object',
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => 'shapelms_rest_sanitize_url_map',
						),
						'first_name'   => array(
							'type'              => 'string',
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'last_name'    => array(
							'type'              => 'string',
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'display_name' => array(
							'type'              => 'string',
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'phone'        => array(
							'type'              => 'string',
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => array( ProfileService::class, 'sanitize_phone' ),
						),
					),
				),
			)
		);

		$this->route(
			'/me/photo',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'upload_photo' ),
					'permission_callback' => array( $this, 'allow_logged_in' ),
					'args'                => $this->photo_args(),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_photo' ),
					'permission_callback' => array( $this, 'allow_logged_in' ),
					'args'                => $this->photo_args(),
				),
			)
		);
	}

	/**
	 * Args shared by the photo routes.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function photo_args() {
		return array(
			'type' => array(
				'type'     => 'string',
				'required' => true,
				'enum'     => array_keys( ProfileService::photo_types() ),
			),
		);
	}

	/**
	 * Lists instructors by status.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function list_instructors( WP_REST_Request $request ) {
		$result = InstructorService::list( $request->get_param( 'status' ), $request->get_param( 'page' ), $request->get_param( 'per_page' ), $request->get_param( 'search' ) );

		return $this->paginated( $result['items'], $result['total'], (int) $request->get_param( 'per_page' ) );
	}

	/**
	 * Current user applies.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function apply( WP_REST_Request $request ) {
		$result = InstructorService::apply(
			get_current_user_id(),
			array(
				'headline' => $request->get_param( 'headline' ),
				'bio'      => $request->get_param( 'bio' ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}

		return array( 'status' => InstructorService::status( get_current_user_id() ) );
	}

	/**
	 * Approves/rejects/blocks.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{status: string}
	 */
	public function set_status( WP_REST_Request $request ) {
		$user_id = (int) $request->get_param( 'id' );
		$status  = $request->get_param( 'status' );

		if ( 'approved' === $status ) {
			InstructorService::approve( $user_id );
		} else {
			InstructorService::reject( $user_id, $status );
		}

		return array( 'status' => InstructorService::status( $user_id ) );
	}

	/**
	 * Bulk approve, reject, block or remove. Site managers are skipped: they always teach,
	 * and changing their own access from here could lock them out.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{done: int, skipped: int}
	 */
	public function bulk( WP_REST_Request $request ) {
		$action = (string) $request->get_param( 'action' );
		$ids    = array_values( array_unique( array_filter( array_map( 'absint', (array) $request->get_param( 'ids' ) ) ) ) );
		$done   = 0;

		foreach ( $ids as $user_id ) {
			if ( ! get_userdata( $user_id ) || user_can( $user_id, \ShapeLMS\Core\Capabilities::MANAGE ) ) {
				continue;
			}

			if ( 'delete' === $action ) {
				$done += InstructorService::remove( $user_id ) ? 1 : 0;
				continue;
			}

			if ( 'approved' === $action ) {
				InstructorService::approve( $user_id );
			} else {
				InstructorService::reject( $user_id, $action );
			}
			++$done;
		}

		return array(
			'done'    => $done,
			'skipped' => count( $ids ) - $done,
		);
	}

	/**
	 * Current user's instructor data.
	 *
	 * @return array<string, mixed>
	 */
	public function me() {
		$user_id = get_current_user_id();

		return array_merge(
			(array) InstructorService::public_profile( $user_id ),
			ProfileService::account( $user_id ),
			array(
				'status'  => InstructorService::status( $user_id ),
				'courses' => InstructorService::course_ids( $user_id ),
			)
		);
	}

	/**
	 * Uploads the current user's profile or cover photo (multipart field "file").
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function upload_photo( WP_REST_Request $request ) {
		$files = $request->get_file_params();

		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) ) {
			return new \WP_Error( 'shapelms_photo_missing', __( 'Choose an image to upload.', 'shapelms' ), array( 'status' => 400 ) );
		}

		$result = ProfileService::save_photo( get_current_user_id(), (string) $request->get_param( 'type' ), $files['file'] );

		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}

		return $this->me();
	}

	/**
	 * Removes the current user's profile or cover photo.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>
	 */
	public function delete_photo( WP_REST_Request $request ) {
		ProfileService::delete_photo( get_current_user_id(), (string) $request->get_param( 'type' ) );

		return $this->me();
	}

	/**
	 * Saves the current user's profile and account fields.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function save_profile( WP_REST_Request $request ) {
		$account = array();

		foreach ( array( 'first_name', 'last_name', 'display_name', 'phone' ) as $key ) {
			if ( null !== $request->get_param( $key ) ) {
				$account[ $key ] = $request->get_param( $key );
			}
		}

		$result = ProfileService::save_account( get_current_user_id(), $account );

		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}

		InstructorService::save_profile(
			get_current_user_id(),
			array(
				'headline' => $request->get_param( 'headline' ),
				'bio'      => $request->get_param( 'bio' ),
				'social'   => $request->get_param( 'social' ),
			)
		);

		return $this->me();
	}
}
