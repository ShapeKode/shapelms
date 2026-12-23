<?php
/**
 * Course endpoints.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Content\Curriculum;
use ShapeLMS\Content\Meta;
use ShapeLMS\Content\PostTypes;
use ShapeLMS\Content\Taxonomies;
use ShapeLMS\Core\Capabilities;
use ShapeLMS\Services\CourseService;
use ShapeLMS\Services\EnrollmentService;
use ShapeLMS\Services\InstructorService;
use ShapeLMS\Services\ProgressService;
use WP_REST_Request;
use WP_REST_Server;

/**
 * Public course listing, builder save, and the admin course list.
 */
class CoursesController extends RestController {

	/**
	 * Base.
	 *
	 * @var string
	 */
	protected $rest_base = 'courses';

	/**
	 * Courses.
	 *
	 * @var CourseService
	 */
	private $courses;

	/**
	 * Enrollment.
	 *
	 * @var EnrollmentService
	 */
	private $enrollment;

	/**
	 * Progress.
	 *
	 * @var ProgressService
	 */
	private $progress;

	/**
	 * Constructor.
	 *
	 * @param CourseService     $courses    Courses.
	 * @param EnrollmentService $enrollment Enrollment.
	 * @param ProgressService   $progress   Progress.
	 */
	public function __construct( CourseService $courses, EnrollmentService $enrollment, ProgressService $progress ) {
		$this->courses    = $courses;
		$this->enrollment = $enrollment;
		$this->progress   = $progress;
	}

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$this->route(
			'',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_courses' ),
					'permission_callback' => array( $this, 'allow_public' ),
					'args'                => array_merge(
						$this->pagination_args(),
						array(
							'category'  => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
							'tag'       => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
							'level'     => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_key',
							),
							'price'     => array(
								'type'    => 'string',
								'default' => '',
								'enum'    => array( '', 'free', 'paid' ),
							),
							'orderby'   => array(
								'type'    => 'string',
								'default' => 'date',
								'enum'    => array( 'date', 'title', 'price', 'popular' ),
							),
							'order'     => array(
								'type'    => 'string',
								'default' => 'DESC',
								'enum'    => array( 'ASC', 'DESC' ),
							),
							'status'    => array(
								'type'              => 'string',
								'default'           => 'publish',
								'sanitize_callback' => 'sanitize_key',
							),
							'mine'      => array(
								'type'    => 'boolean',
								'default' => false,
							),
							// Inclusive publish-date range, Y-m-d in site time.
							'date_from' => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => array( __CLASS__, 'sanitize_day' ),
							),
							'date_to'   => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => array( __CLASS__, 'sanitize_day' ),
							),
						)
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_course' ),
					'permission_callback' => array( $this, 'allow_instructor' ),
					'args'                => array(
						'title' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
			)
		);

		$this->route(
			'/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_course' ),
					'permission_callback' => array( $this, 'allow_public' ),
					'args'                => array( 'id' => $this->id_arg() ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_course' ),
					'permission_callback' => array( $this, 'allow_course_editor' ),
					'args'                => array( 'id' => $this->id_arg() ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_course' ),
					'permission_callback' => array( $this, 'allow_course_editor' ),
					'args'                => array( 'id' => $this->id_arg() ),
				),
			)
		);

		$this->route(
			'/(?P<id>\d+)/builder',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'builder_data' ),
				'permission_callback' => array( $this, 'allow_course_editor' ),
				'args'                => array( 'id' => $this->id_arg() ),
			)
		);

		$this->route(
			'/(?P<id>\d+)/video-thumbnail',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import_video_thumbnail' ),
				'permission_callback' => array( $this, 'allow_course_editor' ),
				'args'                => array(
					'id'  => $this->id_arg(),
					'url' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'esc_url_raw',
					),
				),
			)
		);

		$this->route(
			'/(?P<id>\d+)/progress',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'course_progress' ),
				'permission_callback' => array( $this, 'allow_logged_in' ),
				'args'                => array( 'id' => $this->id_arg() ),
			)
		);

		$this->route(
			'/filters',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'filter_options' ),
				'permission_callback' => array( $this, 'allow_instructor' ),
			)
		);

		$this->route(
			'/taxonomies',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'taxonomies' ),
				'permission_callback' => array( $this, 'allow_public' ),
			)
		);
	}

	/**
	 * Lists courses.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function list_courses( WP_REST_Request $request ) {
		$args = array(
			'search'    => $request->get_param( 'search' ),
			'category'  => $request->get_param( 'category' ),
			'tag'       => $request->get_param( 'tag' ),
			'level'     => $request->get_param( 'level' ),
			'price'     => $request->get_param( 'price' ),
			'orderby'   => $request->get_param( 'orderby' ),
			'order'     => $request->get_param( 'order' ),
			'per_page'  => $request->get_param( 'per_page' ),
			'page'      => $request->get_param( 'page' ),
			'status'    => 'publish',
			'date_from' => $request->get_param( 'date_from' ),
			'date_to'   => $request->get_param( 'date_to' ),
		);

		$can_edit = current_user_can( Capabilities::EDIT_COURSES );
		$own_ids  = static function () use ( $request ) {
			return 'trash' === $request->get_param( 'status' )
				? InstructorService::course_ids( get_current_user_id(), array( 'trash' ) )
				: InstructorService::course_ids( get_current_user_id() );
		};

		if ( $can_edit && 'publish' !== $request->get_param( 'status' ) ) {
			$args['status'] = in_array( $request->get_param( 'status' ), array( 'any', 'draft', 'pending', 'private', 'future', 'publish', 'trash' ), true ) ? $request->get_param( 'status' ) : 'publish';
			if ( 'any' === $args['status'] ) {
				$args['status'] = array( 'publish', 'future', 'draft', 'pending', 'private' );
			}
		}

		if ( $request->get_param( 'mine' ) && $can_edit ) {
			$args['ids'] = $own_ids();
			if ( empty( $args['ids'] ) ) {
				return $this->paginated( array(), 0, (int) $args['per_page'] );
			}
		} elseif ( $can_edit && ! current_user_can( Capabilities::MANAGE ) && 'publish' !== $args['status'] ) {
			$args['ids'] = $own_ids();
			if ( empty( $args['ids'] ) ) {
				return $this->paginated( array(), 0, (int) $args['per_page'] );
			}
		}

		$result = $this->courses->query( $args );

		if ( $can_edit ) {
			foreach ( $result['items'] as &$item ) {
				$item['edit_url']   = get_edit_post_link( $item['id'], 'raw' );
				$item['can_delete'] = current_user_can( 'delete_post', $item['id'] );
			}
		}

		return $this->paginated( $result['items'], $result['total'], (int) $args['per_page'] );
	}

	/**
	 * Single course.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_course( WP_REST_Request $request ) {
		$id   = (int) $request->get_param( 'id' );
		$post = get_post( $id );

		if ( ! $post || PostTypes::COURSE !== $post->post_type ) {
			return $this->not_found();
		}

		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $id ) ) {
			return $this->not_found();
		}

		$data = $this->courses->to_array( $id, true );

		if ( is_user_logged_in() ) {
			$user_id          = get_current_user_id();
			$data['enrolled'] = $this->enrollment->is_enrolled( $user_id, $id );
			$data['can_edit'] = current_user_can( 'shapelms_edit_course', $id );
			if ( $data['enrolled'] ) {
				$data['progress']    = $this->progress->summary( $user_id, $id );
				$data['resume_item'] = $this->progress->resume_item( $user_id, $id );
			}
		}

		return $data;
	}

	/**
	 * Creates a draft course.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function create_course( WP_REST_Request $request ) {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => PostTypes::COURSE,
					'post_title'  => $request->get_param( 'title' ),
					'post_status' => 'draft',
					'post_author' => get_current_user_id(),
				)
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return $this->error( $id );
		}

		$data             = $this->courses->to_array( (int) $id, true );
		$data['edit_url'] = get_edit_post_link( (int) $id, 'raw' );

		return $data;
	}

	/**
	 * Updates course fields, meta and terms from the builder.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function update_course( WP_REST_Request $request ) {
		$id   = (int) $request->get_param( 'id' );
		$post = get_post( $id );

		if ( ! $post || PostTypes::COURSE !== $post->post_type ) {
			return $this->not_found();
		}

		// Only the course's author or a manager decides who else teaches it.
		$meta = $request->get_param( 'meta' );
		if ( is_array( $meta ) && ! $this->can_manage_instructors( $post ) ) {
			foreach ( $meta as $key => $value ) {
				// Same key normalisation as the save loop below, so no spelling slips past.
				if ( '_shapelms_instructors' !== '_shapelms_' . sanitize_key( str_replace( '_shapelms_', '', (string) $key ) ) ) {
					continue;
				}
				$current = array_map( 'intval', (array) get_post_meta( $id, '_shapelms_instructors', true ) );
				$wanted  = Meta::sanitize_int_list( $value );
				sort( $current );
				sort( $wanted );
				if ( $current !== $wanted ) {
					return new \WP_Error( 'shapelms_forbidden', __( 'Only the course author can change its instructors.', 'shapelms' ), array( 'status' => 403 ) );
				}
			}
		}

		if ( is_array( $meta ) ) {
			$product_error = $this->check_product_link( $id, $meta );
			if ( is_wp_error( $product_error ) ) {
				return $product_error;
			}
		}

		$update = array( 'ID' => $id );

		if ( null !== $request->get_param( 'title' ) ) {
			$update['post_title'] = sanitize_text_field( (string) $request->get_param( 'title' ) );
		}
		if ( null !== $request->get_param( 'content' ) ) {
			$update['post_content'] = wp_kses_post( (string) $request->get_param( 'content' ) );
		}
		if ( null !== $request->get_param( 'excerpt' ) ) {
			$update['post_excerpt'] = sanitize_textarea_field( (string) $request->get_param( 'excerpt' ) );
		}
		if ( null !== $request->get_param( 'slug' ) ) {
			$update['post_name'] = sanitize_title( (string) $request->get_param( 'slug' ) );
		}
		if ( null !== $request->get_param( 'status' ) ) {
			$status  = sanitize_key( (string) $request->get_param( 'status' ) );
			$allowed = array( 'draft', 'pending', 'publish', 'private' );
			if ( in_array( $status, $allowed, true ) ) {
				$can_publish = current_user_can( Capabilities::MANAGE ) || shapelms_get_setting( 'instructor', 'can_publish', false );
				if ( in_array( $status, array( 'publish', 'private' ), true ) && ! $can_publish ) {
					$status = 'pending';
				}
				// Core's restore also brings back the slug it changed when trashing.
				if ( 'trash' === $post->post_status ) {
					if ( ! current_user_can( 'delete_post', $id ) ) {
						return $this->forbidden();
					}
					wp_untrash_post( $id );
				}
				$update['post_status'] = $status;
			}
		}
		if ( null !== $request->get_param( 'visibility' ) ) {
			$update = $this->apply_visibility( $request, $post, $update );
			if ( is_wp_error( $update ) ) {
				return $update;
			}
		}

		/**
		 * Filters the post fields a course update saves, before they are written.
		 *
		 * Return a WP_Error to refuse the whole update; an earlier callback may already have.
		 *
		 * @param array<string, mixed>|\WP_Error $update  Fields for wp_update_post().
		 * @param WP_REST_Request                 $request Request.
		 * @param \WP_Post                        $post    Course as it is now.
		 */
		$update = apply_filters( 'shapelms_course_update_fields', $update, $request, $post );
		if ( is_wp_error( $update ) ) {
			return $update;
		}
		$update = (array) $update;

		// Core turns "publish" with a future date back into a schedule: publishing now means now.
		if ( 'publish' === ( $update['post_status'] ?? '' ) && strtotime( $post->post_date_gmt ) > time() ) {
			$update['post_date']     = current_time( 'mysql' );
			$update['post_date_gmt'] = current_time( 'mysql', true );
			$update['edit_date']     = true;
		}
		if ( null !== $request->get_param( 'image_id' ) ) {
			$image_id = absint( $request->get_param( 'image_id' ) );
			if ( $image_id ) {
				set_post_thumbnail( $id, $image_id );
			} else {
				delete_post_thumbnail( $id );
			}
		}

		if ( count( $update ) > 1 ) {
			$result = wp_update_post( wp_slash( $update ), true );
			if ( is_wp_error( $result ) ) {
				return $this->error( $result );
			}
		}

		if ( is_array( $meta ) ) {
			$definitions = Meta::definitions();
			foreach ( $meta as $key => $value ) {
				$key = '_shapelms_' . sanitize_key( str_replace( '_shapelms_', '', (string) $key ) );
				if ( ! isset( $definitions[ PostTypes::COURSE ][ $key ] ) ) {
					continue;
				}
				$value = Meta::sanitize_value( $key, $value, PostTypes::COURSE );
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}

		$categories = $request->get_param( 'categories' );
		if ( is_array( $categories ) ) {
			wp_set_object_terms( $id, array_map( 'intval', $categories ), Taxonomies::CATEGORY );
		}
		$tags = $request->get_param( 'tags' );
		if ( is_array( $tags ) ) {
			$names = array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', $tags ) ), static fn( $name ) => '' !== $name ) );
			$tax   = get_taxonomy( Taxonomies::TAG );

			// wp_set_object_terms() creates any tag that does not exist yet. Only users who may edit
			// tags (managers) can create them; instructors can only pick existing ones, as in core's edit_post().
			if ( ! $tax || ! current_user_can( $tax->cap->edit_terms ) ) {
				$names = array_values(
					array_filter(
						$names,
						static function ( $name ) {
							return (bool) term_exists( $name, Taxonomies::TAG );
						}
					)
				);
			}

			wp_set_object_terms( $id, $names, Taxonomies::TAG );
		}

		Curriculum::flush( $id );
		clean_post_cache( $id );

		// Going paid or hidden turns public off, so going back later cannot reopen the lessons by surprise.
		if ( ! \ShapeLMS\Services\CourseService::pricing( $id )['is_free'] || 'public' !== \ShapeLMS\Services\CourseService::visibility( $id ) ) {
			delete_post_meta( $id, '_shapelms_public' );
		}

		/**
		 * Fires after a course was saved with its meta and terms (the selling modules hook here).
		 *
		 * @param int $id Course id.
		 */
		do_action( 'shapelms_course_saved', $id );

		return $this->builder_data( $request );
	}

	/**
	 * Adds the post fields a visibility change needs.
	 *
	 * @param WP_REST_Request      $request Request.
	 * @param \WP_Post             $post    Course.
	 * @param array<string, mixed> $update  Post fields so far.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function apply_visibility( WP_REST_Request $request, $post, array $update ) {
		$visibility = (string) $request->get_param( 'visibility' );

		if ( 'private' === $visibility ) {
			if ( ! current_user_can( Capabilities::MANAGE ) && ! shapelms_get_setting( 'instructor', 'can_publish', false ) ) {
				return new \WP_Error( 'shapelms_forbidden', __( 'You cannot publish courses, so you cannot make this one private.', 'shapelms' ), array( 'status' => 403 ) );
			}
			$update['post_status']   = 'private';
			$update['post_password'] = '';
			return $update;
		}

		if ( 'public' === $visibility ) {
			$update['post_password'] = '';
		} elseif ( 'password' === $visibility ) {
			$password = trim( sanitize_text_field( (string) $request->get_param( 'password' ) ) );
			if ( '' === $password || mb_strlen( $password ) > 255 ) {
				return new \WP_Error( 'shapelms_invalid_password', __( 'Enter a password of up to 255 characters.', 'shapelms' ), array( 'status' => 400 ) );
			}
			$update['post_password'] = $password;
		} else {
			return new \WP_Error( 'shapelms_invalid_visibility', __( 'Unknown visibility.', 'shapelms' ), array( 'status' => 400 ) );
		}

		// Leaving private must not put the course live by itself: it waits as a draft until published.
		if ( 'private' === ( $update['post_status'] ?? $post->post_status ) ) {
			$update['post_status'] = 'draft';
		}

		return $update;
	}

	/**
	 * Trashes a course.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{deleted: bool}|\WP_Error
	 */
	public function delete_course( WP_REST_Request $request ) {
		$id = (int) $request->get_param( 'id' );

		if ( PostTypes::COURSE !== get_post_type( $id ) ) {
			return $this->not_found();
		}

		if ( ! current_user_can( 'delete_post', $id ) ) {
			return $this->forbidden();
		}

		return array( 'deleted' => (bool) wp_trash_post( $id ) );
	}

	/**
	 * What the media cards show about an image: URL, size and file name.
	 *
	 * @param int $attachment_id Attachment id.
	 * @return array<string, mixed>|null Null when it is not an image.
	 */
	private static function media_item( $attachment_id ) {
		if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
			return null;
		}

		$meta = wp_get_attachment_metadata( $attachment_id );

		return array(
			'id'       => $attachment_id,
			'url'      => (string) wp_get_attachment_image_url( $attachment_id, 'large' ),
			'width'    => (int) ( $meta['width'] ?? 0 ),
			'height'   => (int) ( $meta['height'] ?? 0 ),
			'filename' => wp_basename( (string) get_attached_file( $attachment_id ) ),
		);
	}

	/**
	 * Saves the thumbnail a video host publishes for the URL to the media library.
	 * The builder then offers it as the course image or the video cover.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function import_video_thumbnail( WP_REST_Request $request ) {
		$id   = (int) $request->get_param( 'id' );
		$post = get_post( $id );

		if ( ! $post || PostTypes::COURSE !== $post->post_type ) {
			return $this->not_found();
		}
		if ( ! current_user_can( 'upload_files' ) ) {
			return $this->forbidden();
		}

		$thumbnail = \ShapeLMS\Frontend\VideoEmbed::thumbnail_url( (string) $request->get_param( 'url' ) );
		if ( ! $thumbnail ) {
			return new \WP_Error( 'shapelms_no_thumbnail', __( 'This video has no thumbnail to import.', 'shapelms' ), array( 'status' => 422 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $thumbnail, 20 );
		if ( is_wp_error( $tmp ) ) {
			return new \WP_Error( 'shapelms_no_thumbnail', __( 'The video host did not send the thumbnail. Try again later.', 'shapelms' ), array( 'status' => 502 ) );
		}

		// Some hosts serve thumbnails without a file extension, so name the file from its real type.
		$types = array(
			'image/jpeg' => 'jpg',
			'image/png'  => 'png',
			'image/webp' => 'webp',
			'image/gif'  => 'gif',
		);
		$mime  = (string) wp_get_image_mime( $tmp );
		if ( ! isset( $types[ $mime ] ) ) {
			wp_delete_file( $tmp );
			return new \WP_Error( 'shapelms_no_thumbnail', __( 'The video thumbnail is not an image.', 'shapelms' ), array( 'status' => 422 ) );
		}

		// Drafts have no slug yet, so fall back to the title.
		$base = $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
		$file = array(
			'name'     => sanitize_file_name( ( $base ? $base : 'course-' . $id ) . '-video.' . $types[ $mime ] ),
			'tmp_name' => $tmp,
		);

		/* translators: %s: course title */
		$attachment_id = media_handle_sideload( $file, $id, sprintf( __( '%s video thumbnail', 'shapelms' ), get_the_title( $post ) ) );
		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $tmp );
			return $this->error( $attachment_id );
		}

		return (array) self::media_item( (int) $attachment_id );
	}

	/**
	 * Everything the builder needs for one course.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function builder_data( WP_REST_Request $request ) {
		$id   = (int) $request->get_param( 'id' );
		$post = get_post( $id );

		if ( ! $post || PostTypes::COURSE !== $post->post_type ) {
			return $this->not_found();
		}

		$data = $this->courses->to_array( $id, false );
		$meta = array();
		foreach ( Meta::definitions()[ PostTypes::COURSE ] as $key => $field ) {
			$meta[ str_replace( '_shapelms_', '', $key ) ] = get_post_meta( $id, $key, true );
		}

		$data['meta']         = $meta;
		$data['image_meta']   = self::media_item( (int) get_post_thumbnail_id( $post ) );
		$data['poster_meta']  = self::media_item( absint( $meta['intro_poster'] ?? 0 ) );
		$data['category_ids'] = wp_get_object_terms( $id, Taxonomies::CATEGORY, array( 'fields' => 'ids' ) );
		$data['tag_names']    = wp_get_object_terms( $id, Taxonomies::TAG, array( 'fields' => 'names' ) );
		$data['curriculum']   = Curriculum::tree( $id, true );
		$data['can_publish']  = current_user_can( Capabilities::MANAGE ) || (bool) shapelms_get_setting( 'instructor', 'can_publish', false );
		$data['preview_url']  = get_preview_post_link( $post );
		$data['password']     = $post->post_password;

		$data['can_manage_instructors'] = $this->can_manage_instructors( $post );
		$data['can_change_status']      = true;

		/**
		 * Filters the data the course builder loads for one course.
		 *
		 * @param array<string, mixed> $data      Builder data.
		 * @param int                  $course_id Course id.
		 */
		return (array) apply_filters( 'shapelms_course_builder_data', $data, $id );
	}

	/**
	 * Whether the current user may change a course's co-instructors.
	 *
	 * @param \WP_Post $post Course.
	 * @return bool
	 */
	private function can_manage_instructors( $post ) {
		return current_user_can( Capabilities::MANAGE ) || get_current_user_id() === (int) $post->post_author;
	}

	/**
	 * Checks a change to the course's WooCommerce product. Saving copies the course's name, image
	 * and price onto that product, so the user must be able to edit it, and a product sells one
	 * course only.
	 *
	 * @param int                  $id   Course id.
	 * @param array<string, mixed> $meta Meta from the request.
	 * @return true|\WP_Error
	 */
	private function check_product_link( $id, array $meta ) {
		foreach ( $meta as $key => $value ) {
			if ( '_shapelms_woo_product_id' !== '_shapelms_' . sanitize_key( str_replace( '_shapelms_', '', (string) $key ) ) ) {
				continue;
			}

			$wanted  = absint( $value );
			$current = (int) get_post_meta( $id, '_shapelms_woo_product_id', true );

			if ( $wanted === $current ) {
				continue;
			}

			// Removing the link is judged on the product it leaves.
			$product = $wanted ? $wanted : $current;

			if ( 'product' !== get_post_type( $product ) ) {
				if ( $wanted ) {
					return new \WP_Error( 'shapelms_invalid_product', __( 'Invalid product.', 'shapelms' ), array( 'status' => 400 ) );
				}
				continue;
			}

			if ( ! current_user_can( 'edit_post', $product ) ) {
				return new \WP_Error( 'shapelms_forbidden', __( 'You are not allowed to use this product.', 'shapelms' ), array( 'status' => 403 ) );
			}

			$owner = $wanted ? (int) get_post_meta( $wanted, '_shapelms_course_id', true ) : 0;

			if ( $owner && $owner !== $id ) {
				return new \WP_Error( 'shapelms_product_linked', __( 'This product is already linked to another course.', 'shapelms' ), array( 'status' => 409 ) );
			}
		}

		return true;
	}

	/**
	 * Progress summary for the current user.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function course_progress( WP_REST_Request $request ) {
		$id      = (int) $request->get_param( 'id' );
		$user_id = get_current_user_id();

		if ( ! $this->enrollment->can_access( $user_id, $id ) ) {
			return $this->forbidden();
		}

		$summary                = $this->progress->summary( $user_id, $id );
		$summary['resume_item'] = $this->progress->resume_item( $user_id, $id );

		return $summary;
	}

	/**
	 * Category and month choices for the admin course filters.
	 *
	 * @return array{categories: array<int, array{id: int, name: string, parent: int, count: int}>, months: array<int, array{value: string, label: string}>}
	 */
	public function filter_options() {
		global $wpdb;

		$categories = array();
		$terms      = get_terms(
			array(
				'taxonomy'   => Taxonomies::CATEGORY,
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[] = array(
					'id'     => (int) $term->term_id,
					'name'   => $term->name,
					'parent' => (int) $term->parent,
					'count'  => (int) $term->count,
				);
			}
		}

		// Months that have courses, like the "All dates" menu on core list tables.
		// Managers see every course; instructors only their own ( restrict = 0 turns the id filter off ).
		$restrict = 0;
		$ids      = array( 0 );
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			$restrict = 1;
			$ids      = array_values( array_map( 'intval', InstructorService::course_ids( get_current_user_id(), array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ) ) ) );
			if ( ! $ids ) {
				return array(
					'categories' => $categories,
					'months'     => array(),
				);
			}
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no core API lists post months for a post type and id set.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT YEAR( post_date ) AS y, MONTH( post_date ) AS m FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft', 'inherit') AND ( %d = 0 OR ID IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') ) ORDER BY post_date DESC',
				array_merge( array( PostTypes::COURSE, $restrict ), $ids )
			)
		);

		$months = array();
		foreach ( (array) $rows as $row ) {
			$value = sprintf( '%04d-%02d', (int) $row->y, (int) $row->m );
			if ( ! isset( $months[ $value ] ) ) {
				$months[ $value ] = array(
					'value' => $value,
					'label' => date_i18n( 'F Y', (int) mktime( 0, 0, 0, (int) $row->m, 1, (int) $row->y ) ),
				);
			}
		}

		return array(
			'categories' => $categories,
			'months'     => array_values( $months ),
		);
	}

	/**
	 * Keeps a Y-m-d date, anything else becomes empty.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_day( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) && checkdate( (int) substr( $value, 5, 2 ), (int) substr( $value, 8, 2 ), (int) substr( $value, 0, 4 ) ) ? $value : '';
	}

	/**
	 * Categories and tags for filters and the builder.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public function taxonomies() {
		$map = array(
			'categories' => Taxonomies::CATEGORY,
			'tags'       => Taxonomies::TAG,
		);
		$out = array();

		foreach ( $map as $key => $taxonomy ) {
			$terms       = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
			$out[ $key ] = array();
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				$out[ $key ][] = array(
					'id'     => (int) $term->term_id,
					'name'   => $term->name,
					'slug'   => $term->slug,
					'parent' => (int) $term->parent,
					'count'  => (int) $term->count,
				);
			}
		}

		return $out;
	}
}
