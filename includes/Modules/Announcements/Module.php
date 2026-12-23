<?php
/**
 * Announcements module.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Modules\Announcements;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Content\PostTypes;
use ShapeLMS\Core\Modules\AbstractModule;
use ShapeLMS\Services\EnrollmentService;
use WP_REST_Request;
use WP_REST_Server;

/**
 * Instructors post announcements to a course; enrolled students see them and get an email.
 */
class Module extends AbstractModule {

	const POST_TYPE = 'shapelms_announce';

	/**
	 * Announcements per page in the learning page panel.
	 */
	const LEARN_PER_PAGE = 5;

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'announcements';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function name() {
		return __( 'Announcements', 'shapelms' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Instructors post course announcements that enrolled students see and receive by email.', 'shapelms' );
	}

	/**
	 * Boot.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'init', array( $this, 'post_type' ) );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_action( 'shapelms_single_course_after', 'shapelms_single_course_announcements', 10, 2 );
		add_action( 'shapelms_learn_bar', array( $this, 'render_learn' ), 35 );
		add_filter( 'shapelms_dashboard_tabs', array( $this, 'tab' ) );
		( new Admin() )->register();
	}

	/**
	 * Registers the private post type.
	 *
	 * @return void
	 */
	public function post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Announcements', 'shapelms' ),
					'singular_name' => __( 'Announcement', 'shapelms' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'supports'        => array( 'title', 'editor', 'author' ),
				'capability_type' => array( 'shapelms_course', 'shapelms_courses' ),
				'map_meta_cap'    => false,
			)
		);
	}

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function routes() {
		register_rest_route(
			'shapelms/v1',
			'/announcements',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list' ),
					'permission_callback' => 'is_user_logged_in',
					'args'                => array(
						'course_id' => array(
							'type'              => 'integer',
							'default'           => 0,
							'sanitize_callback' => 'absint',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create' ),
					'permission_callback' => array( $this, 'can_edit' ),
					'args'                => array(
						'course_id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'title'     => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
						'content'   => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'wp_kses_post',
						),
						'notify'    => array(
							'type'    => 'boolean',
							'default' => true,
						),
					),
				),
			)
		);

		$course_arg = array(
			'course_id' => array(
				'type'              => 'integer',
				'required'          => true,
				'sanitize_callback' => 'absint',
			),
		);

		register_rest_route(
			'shapelms/v1',
			'/announcements/feed',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'feed' ),
				'permission_callback' => array( $this, 'can_read' ),
				'args'                => array_merge(
					$course_arg,
					array(
						'page' => array(
							'type'    => 'integer',
							'default' => 1,
							'minimum' => 1,
						),
					)
				),
			)
		);

		register_rest_route(
			'shapelms/v1',
			'/announcements/seen',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'mark_seen' ),
				'permission_callback' => array( $this, 'can_read' ),
				'args'                => $course_arg,
			)
		);

		register_rest_route(
			'shapelms/v1',
			'/announcements/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete' ),
				'permission_callback' => array( $this, 'can_edit_existing' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Permission: course editor.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function can_edit( WP_REST_Request $request ) {
		return current_user_can( 'shapelms_edit_course', (int) $request->get_param( 'course_id' ) );
	}

	/**
	 * Permission: someone who can open the course.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function can_read( WP_REST_Request $request ) {
		return shapelms()->get( EnrollmentService::class )->can_access( get_current_user_id(), (int) $request->get_param( 'course_id' ) );
	}

	/**
	 * Permission: editor of the announcement's course.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function can_edit_existing( WP_REST_Request $request ) {
		$post = get_post( (int) $request->get_param( 'id' ) );

		return $post && self::POST_TYPE === $post->post_type && current_user_can( 'shapelms_edit_course', (int) $post->post_parent );
	}

	/**
	 * Announcements for a course (or all the user's enrolled courses).
	 *
	 * @param int $course_id Course id (0 = all enrolled).
	 * @param int $user_id   User id.
	 * @return array<int, array<string, mixed>>
	 */
	public static function for_user( $course_id, $user_id ) {
		$result = self::query(
			$user_id,
			array(
				'course_id' => (int) $course_id,
				'per_page'  => 50,
			)
		);

		return $result['items'];
	}

	/**
	 * Courses whose announcements a user may read: courses they can open through an enrollment
	 * (same rules as the course page, so expired or ended access is left out) and courses they teach.
	 *
	 * @param int $user_id User id.
	 * @return int[]
	 */
	public static function course_ids( $user_id ) {
		$user_id = (int) $user_id;

		if ( ! $user_id ) {
			return array();
		}

		$enrollment = shapelms()->get( EnrollmentService::class );
		$enrolled   = shapelms()->get( \ShapeLMS\Database\EnrollmentRepository::class )->course_ids_for_user( $user_id );
		$enrolled   = array_filter(
			$enrolled,
			static function ( $id ) use ( $enrollment, $user_id ) {
				return $enrollment->can_access( $user_id, (int) $id );
			}
		);
		$ids        = array_merge( $enrolled, \ShapeLMS\Services\InstructorService::course_ids( $user_id ) );

		/**
		 * Filters the courses whose announcements a user sees on the dashboard. Add-ons that open
		 * courses without an enrollment row can add them here.
		 *
		 * @param int[] $ids     Course ids.
		 * @param int   $user_id User id.
		 */
		$ids = (array) apply_filters( 'shapelms_announcement_course_ids', $ids, $user_id );

		return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	}

	/**
	 * Announcements a user may read, newest first, paged in the query.
	 *
	 * @param int                  $user_id User id.
	 * @param array<string, mixed> $args {
	 *     Optional.
	 *
	 *     @type int    $course_id  One course (0 = every course the user may read).
	 *     @type int[]  $course_ids Limit to these courses (still checked against access).
	 *     @type string $search     Search term.
	 *     @type int    $page       Page, from 1.
	 *     @type int    $per_page   Items per page.
	 * }
	 * @return array{items: array<int, array<string, mixed>>, total: int, page: int}
	 */
	public static function query( $user_id, array $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'course_id'  => 0,
				'course_ids' => null,
				'search'     => '',
				'page'       => 1,
				'per_page'   => 10,
			)
		);
		$none = array(
			'items' => array(),
			'total' => 0,
			'page'  => 1,
		);

		if ( $args['course_id'] ) {
			if ( ! shapelms()->get( EnrollmentService::class )->can_access( (int) $user_id, (int) $args['course_id'] ) ) {
				return $none;
			}
			$ids = array( (int) $args['course_id'] );
		} else {
			$ids = self::course_ids( $user_id );
		}

		if ( null !== $args['course_ids'] ) {
			$ids = array_values( array_intersect( $ids, array_map( 'intval', (array) $args['course_ids'] ) ) );
		}

		if ( empty( $ids ) ) {
			return $none;
		}

		$per   = max( 1, (int) $args['per_page'] );
		$query = array(
			'post_type'           => self::POST_TYPE,
			'post_parent__in'     => $ids,
			'post_status'         => 'publish',
			'posts_per_page'      => $per,
			'paged'               => max( 1, (int) $args['page'] ),
			// Id breaks ties so pages never repeat or skip an item posted in the same second.
			'orderby'             => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'ignore_sticky_posts' => true,
		);

		if ( '' !== (string) $args['search'] ) {
			$query['s'] = (string) $args['search'];
		}

		$found = new \WP_Query( $query );
		$total = (int) $found->found_posts;

		// Past the last page (an old link after deletes): WP_Query counts nothing for an empty
		// page, so count separately and show the last page instead of nothing.
		if ( ! $found->posts && $query['paged'] > 1 ) {
			$count = new \WP_Query(
				array_merge(
					$query,
					array(
						'paged'          => 1,
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				)
			);
			$total = (int) $count->found_posts;

			if ( $total ) {
				$query['paged'] = (int) ceil( $total / $per );
				$found          = new \WP_Query( $query );
			}
		}

		return array(
			'items' => array_map( array( __CLASS__, 'to_array' ), $found->posts ),
			'total' => $total,
			'page'  => (int) $query['paged'],
		);
	}

	/**
	 * Post to array.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	public static function to_array( $post ) {
		$posted   = (int) strtotime( $post->post_date_gmt . ' UTC' );
		$modified = (int) strtotime( $post->post_modified_gmt . ' UTC' );

		return array(
			'id'           => (int) $post->ID,
			'course_id'    => (int) $post->post_parent,
			'course_title' => get_the_title( (int) $post->post_parent ),
			'title'        => $post->post_title,
			'content'      => wpautop( wp_kses_post( $post->post_content ) ),
			'author'       => get_the_author_meta( 'display_name', (int) $post->post_author ),
			'author_id'    => (int) $post->post_author,
			'date'         => get_the_date( '', $post ),
			'time'         => $posted,
			// A later save counts as an edit; a minute's grace covers the save right after posting.
			'edited'       => $modified > $posted + MINUTE_IN_SECONDS,
			'can_delete'   => current_user_can( 'shapelms_edit_course', (int) $post->post_parent ),
		);
	}

	/**
	 * When the user last opened a course's announcements (0 = never).
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return int Unix time.
	 */
	public static function seen_at( $user_id, $course_id ) {
		$seen = get_user_meta( (int) $user_id, 'shapelms_announcements_seen', true );

		return is_array( $seen ) && isset( $seen[ (int) $course_id ] ) ? (int) $seen[ (int) $course_id ] : 0;
	}

	/**
	 * How many of a course's announcements were posted after the user last opened them.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return int
	 */
	public static function unread( $user_id, $course_id ) {
		$query = new \WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_parent'    => (int) $course_id,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				// What the user posted is never new to them.
				'author__not_in' => array( (int) $user_id ),
				'date_query'     => array(
					array(
						'column' => 'post_date_gmt',
						'after'  => gmdate( 'Y-m-d H:i:s', self::seen_at( $user_id, $course_id ) ),
					),
				),
			)
		);

		return (int) $query->found_posts;
	}

	/**
	 * REST: one page of a course's announcements for the learning page.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>
	 */
	public function feed( WP_REST_Request $request ) {
		$result = self::query(
			get_current_user_id(),
			array(
				'course_id' => (int) $request->get_param( 'course_id' ),
				'page'      => (int) $request->get_param( 'page' ),
				'per_page'  => self::LEARN_PER_PAGE,
			)
		);

		$result['pages'] = (int) ceil( $result['total'] / self::LEARN_PER_PAGE );

		return $result;
	}

	/**
	 * REST: the user opened a course's announcements, so none of them are new any more.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{unread: int}
	 */
	public function mark_seen( WP_REST_Request $request ) {
		$user_id = get_current_user_id();
		$seen    = get_user_meta( $user_id, 'shapelms_announcements_seen', true );
		$seen    = is_array( $seen ) ? $seen : array();

		$seen[ (int) $request->get_param( 'course_id' ) ] = time();
		update_user_meta( $user_id, 'shapelms_announcements_seen', $seen );

		return array( 'unread' => 0 );
	}

	/**
	 * Announcements button and panel in the learning page's top bar.
	 *
	 * @param array $context Learn page context.
	 * @return void
	 */
	public function render_learn( $context ) {
		$course_id = isset( $context['course_id'] ) ? (int) $context['course_id'] : 0;
		$user_id   = get_current_user_id();

		if ( ! $course_id || ! $user_id ) {
			return;
		}

		$result = self::query(
			$user_id,
			array(
				'course_id' => $course_id,
				'per_page'  => self::LEARN_PER_PAGE,
			)
		);

		if ( ! $result['total'] ) {
			return;
		}

		shapelms_get_template(
			'learn/announcements.php',
			array(
				'course_id' => $course_id,
				'items'     => $result['items'],
				'total'     => $result['total'],
				'pages'     => (int) ceil( $result['total'] / self::LEARN_PER_PAGE ),
				'unread'    => self::unread( $user_id, $course_id ),
				'seen_at'   => self::seen_at( $user_id, $course_id ),
			)
		);
	}

	/**
	 * REST list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<int, array<string, mixed>>
	 */
	public function list( WP_REST_Request $request ) {
		return self::for_user( (int) $request->get_param( 'course_id' ), get_current_user_id() );
	}

	/**
	 * Creates an announcement.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$course_id = (int) $request->get_param( 'course_id' );

		if ( PostTypes::COURSE !== get_post_type( $course_id ) ) {
			return new \WP_Error( 'shapelms_not_found', __( 'Course not found.', 'shapelms' ), array( 'status' => 404 ) );
		}

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => self::POST_TYPE,
					'post_title'   => $request->get_param( 'title' ),
					'post_content' => $request->get_param( 'content' ),
					'post_status'  => 'publish',
					'post_parent'  => $course_id,
					'post_author'  => get_current_user_id(),
				)
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		/**
		 * Fires when an announcement is published.
		 *
		 * @param int  $id        Announcement id.
		 * @param int  $course_id Course id.
		 * @param bool $notify    Whether to email students.
		 */
		do_action( 'shapelms_announcement_published', (int) $id, $course_id, (bool) $request->get_param( 'notify' ) );

		return self::to_array( get_post( (int) $id ) );
	}

	/**
	 * Deletes an announcement.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{deleted: bool}
	 */
	public function delete( WP_REST_Request $request ) {
		return array( 'deleted' => (bool) wp_delete_post( (int) $request->get_param( 'id' ), true ) );
	}

	/**
	 * Dashboard tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function tab( $tabs ) {
		$tabs['announcements'] = array(
			'label'    => __( 'Announcements', 'shapelms' ),
			'template' => 'dashboard/announcements.php',
			'section'  => 'instructor',
			'order'    => 40,
		);

		return $tabs;
	}
}
