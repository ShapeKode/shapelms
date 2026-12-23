<?php
/**
 * Coupon endpoints (admin).
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Content\PostTypes;
use ShapeLMS\Content\Taxonomies;
use ShapeLMS\Database\CouponRepository;
use ShapeLMS\Database\OrderRepository;
use ShapeLMS\Services\CouponService;
use WP_REST_Request;
use WP_REST_Server;

/**
 * List, create, edit and delete native checkout coupons.
 */
class CouponsController extends RestController {

	/**
	 * Base.
	 *
	 * @var string
	 */
	protected $rest_base = 'coupons';

	/**
	 * Coupons.
	 *
	 * @var CouponRepository
	 */
	private $coupons;

	/**
	 * Orders.
	 *
	 * @var OrderRepository
	 */
	private $orders;

	/**
	 * Service.
	 *
	 * @var CouponService
	 */
	private $service;

	/**
	 * Constructor.
	 *
	 * @param CouponRepository $coupons Coupons.
	 * @param OrderRepository  $orders  Orders.
	 * @param CouponService    $service Service.
	 */
	public function __construct( CouponRepository $coupons, OrderRepository $orders, CouponService $service ) {
		$this->coupons = $coupons;
		$this->orders  = $orders;
		$this->service = $service;
	}

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$fields = array(
			'type'              => 'object',
			'required'          => true,
			'validate_callback' => 'rest_validate_request_arg',
		);

		$this->route(
			'',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_coupons' ),
					'permission_callback' => array( $this, 'allow_manager' ),
					'args'                => array_merge(
						$this->pagination_args(),
						array(
							'search'  => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
							'status'  => array(
								'type'    => 'string',
								'default' => '',
								'enum'    => array( '', 'active', 'inactive' ),
							),
							'orderby' => array(
								'type'    => 'string',
								'default' => 'id',
								'enum'    => CouponRepository::SORTABLE,
							),
							'order'   => array(
								'type'    => 'string',
								'default' => 'DESC',
								'enum'    => array( 'ASC', 'DESC', 'asc', 'desc' ),
							),
						)
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_coupon' ),
					'permission_callback' => array( $this, 'allow_manager' ),
					'args'                => array( 'coupon' => $fields ),
				),
			)
		);

		$this->route(
			'/options',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'options' ),
				'permission_callback' => array( $this, 'allow_manager' ),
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
						'enum'     => array( 'activate', 'deactivate', 'duplicate', 'delete' ),
					),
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
			'/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_coupon' ),
					'permission_callback' => array( $this, 'allow_manager' ),
					'args'                => array( 'coupon' => $fields ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_coupon' ),
					'permission_callback' => array( $this, 'allow_manager' ),
				),
			)
		);
	}

	/**
	 * Coupon list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function list_coupons( WP_REST_Request $request ) {
		$page = $this->coupons->paginate(
			array(
				'search'   => $request->get_param( 'search' ),
				'status'   => $request->get_param( 'status' ),
				'orderby'  => $request->get_param( 'orderby' ),
				'order'    => $request->get_param( 'order' ),
				'page'     => $request->get_param( 'page' ),
				'per_page' => $request->get_param( 'per_page' ),
			)
		);
		$uses = $this->orders->coupon_use_counts( wp_list_pluck( $page['items'], 'code' ) );

		return $this->paginated(
			array_map( fn( $coupon ) => $this->service->to_array( $coupon, $uses[ $coupon->code ] ?? 0 ), $page['items'] ),
			$page['total'],
			(int) $request->get_param( 'per_page' )
		);
	}

	/**
	 * Courses and categories for the coupon form.
	 *
	 * @return array<string, array<int, array{id: int, title: string}>>
	 */
	public function options() {
		$courses = get_posts(
			array(
				'post_type'      => PostTypes::COURSE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$terms   = get_terms(
			array(
				'taxonomy'   => Taxonomies::CATEGORY,
				'hide_empty' => false,
			)
		);

		return array(
			'courses'    => array_map(
				static fn( $post ) => array(
					'id'    => (int) $post->ID,
					'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				),
				$courses
			),
			'categories' => is_array( $terms ) ? array_map(
				static fn( $term ) => array(
					'id'    => (int) $term->term_id,
					'title' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				),
				$terms
			) : array(),
		);
	}

	/**
	 * Creates a coupon.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function create_coupon( WP_REST_Request $request ) {
		$data = $this->service->sanitize( (array) $request->get_param( 'coupon' ) );

		if ( is_wp_error( $data ) ) {
			return $this->error( $data );
		}

		$id = $this->coupons->insert( array_merge( $data, array( 'created_at' => shapelms_now() ) ) );

		if ( ! $id ) {
			return new \WP_Error( 'shapelms_coupon_failed', __( 'Could not save the coupon.', 'shapelms' ), array( 'status' => 500 ) );
		}

		return $this->service->to_array( $this->coupons->find( (int) $id ) );
	}

	/**
	 * Updates a coupon. Orders that used it keep their discount.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function update_coupon( WP_REST_Request $request ) {
		$id = (int) $request->get_param( 'id' );

		if ( ! $this->coupons->find( $id ) ) {
			return $this->not_found( __( 'Coupon not found.', 'shapelms' ) );
		}

		$data = $this->service->sanitize( (array) $request->get_param( 'coupon' ), $id );

		if ( is_wp_error( $data ) ) {
			return $this->error( $data );
		}

		$this->coupons->update( $id, $data );

		return $this->service->to_array( $this->coupons->find( $id ) );
	}

	/**
	 * Deletes a coupon. Orders keep the code they were placed with.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, bool>|\WP_Error
	 */
	public function delete_coupon( WP_REST_Request $request ) {
		$id = (int) $request->get_param( 'id' );

		if ( ! $this->coupons->find( $id ) ) {
			return $this->not_found( __( 'Coupon not found.', 'shapelms' ) );
		}

		$this->coupons->delete( $id );

		return array( 'deleted' => true );
	}

	/**
	 * Bulk activate, deactivate, duplicate or delete. Ids that no longer exist are skipped,
	 * and orders keep the code and discount they were placed with.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{done: int, skipped: int}
	 */
	public function bulk( WP_REST_Request $request ) {
		$ids    = array_values( array_unique( array_filter( array_map( 'absint', (array) $request->get_param( 'ids' ) ) ) ) );
		$action = (string) $request->get_param( 'action' );
		$done   = 0;

		foreach ( $ids as $id ) {
			$coupon = $this->coupons->find( $id );

			if ( ! $coupon ) {
				continue;
			}

			switch ( $action ) {
				case 'activate':
				case 'deactivate':
					if ( $this->coupons->update( $id, array( 'status' => 'activate' === $action ? 'active' : 'inactive' ) ) ) {
						++$done;
					}
					break;

				case 'duplicate':
					if ( $this->duplicate( $coupon ) ) {
						++$done;
					}
					break;

				case 'delete':
					if ( $this->coupons->delete( $id ) ) {
						++$done;
					}
					break;
			}
		}

		return array(
			'done'    => $done,
			'skipped' => count( $ids ) - $done,
		);
	}

	/**
	 * Copies a coupon under a free "-COPY" code. The copy starts inactive so it never goes
	 * live by accident, and its usage starts at zero because uses are counted per code.
	 *
	 * @param object $coupon Coupon row.
	 * @return int New coupon id, 0 on failure.
	 */
	private function duplicate( $coupon ) {
		$code = $this->free_copy_code( (string) $coupon->code );

		if ( '' === $code ) {
			return 0;
		}

		$data = (array) $coupon;
		unset( $data['id'] );

		return $this->coupons->insert(
			array_merge(
				$data,
				array(
					'code'       => $code,
					'status'     => 'inactive',
					'created_at' => shapelms_now(),
				)
			)
		);
	}

	/**
	 * First unused code of the form CODE-COPY, CODE-COPY2, CODE-COPY3… within 50 characters.
	 *
	 * @param string $code Original code.
	 * @return string Empty when no free code was found.
	 */
	private function free_copy_code( $code ) {
		for ( $n = 1; $n <= 100; $n++ ) {
			$suffix    = '-COPY' . ( $n > 1 ? $n : '' );
			$candidate = CouponService::normalize_code( substr( $code, 0, 50 - strlen( $suffix ) ) . $suffix );

			if ( ! $this->coupons->find_by_code( $candidate ) ) {
				return $candidate;
			}
		}

		return '';
	}
}
