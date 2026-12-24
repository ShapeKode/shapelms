<?php
/**
 * Front end: templates, assets, access control.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Content\Curriculum;
use ShapeLMS\Content\PostTypes;
use ShapeLMS\Content\Taxonomies;
use ShapeLMS\Core\Pages;
use ShapeLMS\Services\EnrollmentService;
use ShapeLMS\Services\ProgressService;

/**
 * Routes LMS requests to plugin templates and guards lesson access.
 */
class Frontend {

	/**
	 * Values the course archive filters accept from the URL; anything else is ignored.
	 * Keep in step with the options in templates/parts/filters.php.
	 */
	const ARCHIVE_FILTERS = array(
		'level'   => array( 'beginner', 'intermediate', 'advanced' ),
		'price'   => array( 'free', 'paid' ),
		'orderby' => array( 'title', 'price', 'popular' ),
	);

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
	 * @param EnrollmentService $enrollment Enrollment.
	 * @param ProgressService   $progress   Progress.
	 */
	public function __construct( EnrollmentService $enrollment, ProgressService $progress ) {
		$this->enrollment = $enrollment;
		$this->progress   = $progress;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'template_include', array( $this, 'template_include' ), 20 );
		add_action( 'template_redirect', array( $this, 'deny_item_listings' ), 0 );
		add_action( 'template_redirect', array( $this, 'guard_items' ) );
		add_action( 'template_redirect', array( $this, 'record_item_start' ) );
		add_action( 'template_redirect', array( $this, 'remember_checkout' ) );
		add_action( 'template_redirect', array( $this, 'continue_after_login' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_head', array( OpenGraph::class, 'print_tags' ), 5 );
		add_action( 'pre_get_posts', array( $this, 'archive_query' ) );
		add_filter( 'archive_template_hierarchy', array( $this, 'archive_hierarchy' ) );
		add_action( 'pre_get_posts', array( $this, 'block_item_listings' ) );
		add_action( 'loop_start', array( $this, 'prime_course_cards' ) );
		// Themes such as Astra reset posts_per_page on every archive here, after pre_get_posts.
		add_action( 'parse_tax_query', array( $this, 'archive_per_page' ), PHP_INT_MAX );
		add_filter( 'shapelms_save_settings', array( ThemeCss::class, 'regenerate' ), 20 );
	}

	/**
	 * Loads the data of every course card in a course loop at once (the course archive and
	 * category pages, also with a theme's own archive template).
	 *
	 * @param \WP_Query $query Query whose loop starts.
	 * @return void
	 */
	public function prime_course_cards( $query ) {
		if ( ! $query instanceof \WP_Query || empty( $query->posts ) ) {
			return;
		}

		$ids = array();
		foreach ( $query->posts as $post ) {
			if ( $post instanceof \WP_Post && PostTypes::COURSE === $post->post_type ) {
				$ids[] = (int) $post->ID;
			}
		}

		if ( count( $ids ) > 1 ) {
			shapelms()->get( \ShapeLMS\Services\CourseService::class )->prime_cards( $ids );
		}
	}

	/**
	 * Whether the request is an author archive shown as a ShapeLMS instructor profile.
	 *
	 * @return bool
	 */
	public static function is_instructor_profile() {
		if ( ! is_author() || is_feed() ) {
			return false;
		}

		$author = get_queried_object();

		return $author instanceof \WP_User && \ShapeLMS\Services\InstructorService::has_public_profile( $author->ID );
	}

	/**
	 * Whether this is an LMS page.
	 *
	 * @return bool
	 */
	public static function is_lms_page() {
		if ( is_singular( array_merge( array( PostTypes::COURSE ), Curriculum::item_post_types() ) ) ) {
			return true;
		}

		if ( is_post_type_archive( PostTypes::COURSE ) || is_tax( array( Taxonomies::CATEGORY, Taxonomies::TAG ) ) ) {
			return true;
		}

		if ( self::is_instructor_profile() ) {
			return true;
		}

		foreach ( array( 'dashboard', 'checkout', 'cart', 'instructor_register', 'login', 'register' ) as $key ) {
			if ( Pages::is_page( $key ) ) {
				return true;
			}
		}

		if ( is_singular() ) {
			foreach ( array( 'shapelms/course-grid', 'shapelms/dashboard', 'shapelms/checkout', 'shapelms/cart', 'shapelms/instructor-registration', 'shapelms/enroll-button', 'shapelms/login', 'shapelms/register' ) as $block ) {
				if ( has_block( $block ) ) {
					return true;
				}
			}
		}

		/**
		 * Filters whether the current request is an LMS page (loads assets).
		 *
		 * @param bool $is Whether it is an LMS page.
		 */
		return (bool) apply_filters( 'shapelms_is_lms_page', false );
	}

	/**
	 * Picks plugin templates for LMS views.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	public function template_include( $template ) {
		$file     = '';
		$specific = array();

		if ( is_singular( PostTypes::COURSE ) ) {
			if ( post_password_required( get_queried_object_id() ) ) {
				$file = 'single-course-password.php';
			} else {
				$file     = 'single-course.php';
				$specific = self::slug_templates( 'single-course', get_queried_object() );
			}
		} elseif ( is_singular( Curriculum::item_post_types() ) ) {
			$file = 'learn.php';
		} elseif ( is_post_type_archive( PostTypes::COURSE ) || is_tax( array( Taxonomies::CATEGORY, Taxonomies::TAG ) ) ) {
			$file = 'archive-course.php';

			if ( is_tax( Taxonomies::CATEGORY ) ) {
				$specific = array_merge( self::slug_templates( 'taxonomy-course-category', get_queried_object() ), array( 'taxonomy-course-category.php' ) );
			} elseif ( is_tax( Taxonomies::TAG ) ) {
				$specific = array_merge( self::slug_templates( 'taxonomy-course-tag', get_queried_object() ), array( 'taxonomy-course-tag.php' ) );
			}
		} elseif ( self::is_instructor_profile() ) {
			$file     = 'instructor-profile.php';
			$specific = array( 'instructor-profile-' . get_queried_object()->user_nicename . '.php' );
		} elseif ( ( Pages::is_page( 'login' ) || Pages::is_page( 'register' ) ) && 'theme' !== shapelms_get_setting( 'general', 'auth_layout', 'standalone' ) ) {
			$file = 'auth-page.php';
		}

		if ( ! $file ) {
			return $template;
		}

		/**
		 * Filters the template names tried for an LMS page, most specific first. The last one
		 * is the plugin's own template; the theme can override any of them in its shapelms/
		 * folder or in its root.
		 *
		 * @param string[] $templates Template names, e.g. single-course-{slug}.php, single-course.php.
		 * @param string   $file      The plugin template used when the theme has none.
		 */
		$templates = (array) apply_filters( 'shapelms_page_templates', array_merge( $specific, array( $file ) ), $file );
		$theme     = shapelms_locate_theme_template( $templates, true );

		if ( $theme ) {
			return $theme;
		}

		// Block themes: the registered block templates (BlockTemplates) render course pages.
		if ( in_array( $file, array( 'single-course.php', 'single-course-password.php', 'archive-course.php', 'instructor-profile.php' ), true ) && BlockTemplates::active() ) {
			return $template;
		}

		return SHAPELMS_DIR . 'templates/' . $file;
	}

	/**
	 * Slug-specific template names for a post or term, like core's single-{slug}.php:
	 * the decoded slug first, then the encoded one when the two differ.
	 *
	 * @param string                 $prefix File name prefix, e.g. "single-course".
	 * @param \WP_Post|\WP_Term|null $object Queried object.
	 * @return string[]
	 */
	private static function slug_templates( $prefix, $object ) {
		if ( $object instanceof \WP_Post ) {
			$slug = $object->post_name;
		} elseif ( $object instanceof \WP_Term ) {
			$slug = $object->slug;
		} else {
			return array();
		}

		if ( '' === $slug ) {
			return array();
		}

		$names   = array();
		$decoded = urldecode( $slug );

		if ( $decoded !== $slug ) {
			$names[] = $prefix . '-' . $decoded . '.php';
		}

		$names[] = $prefix . '-' . $slug . '.php';

		return $names;
	}

	/**
	 * Active archive filters from the query string (sanitized, empty values dropped).
	 *
	 * @return array<string, string> Keys: s, level, price, orderby, category.
	 */
	public static function active_filters() {
		$filters = array(
			's'       => shapelms_query_arg( 's' ),
			'level'   => self::archive_filter( 'level' ),
			'price'   => self::archive_filter( 'price' ),
			'orderby' => self::archive_filter( 'orderby' ),
		);

		$taxonomy = get_taxonomy( Taxonomies::CATEGORY );
		if ( $taxonomy && $taxonomy->query_var ) {
			$filters['category'] = sanitize_title( (string) get_query_var( (string) $taxonomy->query_var ) );
		}

		return array_filter(
			$filters,
			static function ( $value ) {
				return '' !== $value;
			}
		);
	}

	/**
	 * One archive filter from the query string, or '' when its value is not an allowed option.
	 *
	 * @param string $name Filter name: a key of self::ARCHIVE_FILTERS.
	 * @return string
	 */
	public static function archive_filter( $name ) {
		$value = shapelms_query_key( $name );

		return isset( self::ARCHIVE_FILTERS[ $name ] ) && in_array( $value, self::ARCHIVE_FILTERS[ $name ], true ) ? $value : '';
	}

	/**
	 * Redirects users who cannot access a lesson or quiz.
	 *
	 * @return void
	 */
	public function guard_items() {
		if ( ! is_singular( Curriculum::item_post_types() ) ) {
			return;
		}

		$item_id   = get_queried_object_id();
		$course_id = Curriculum::course_id_for( $item_id );
		$user_id   = get_current_user_id();
		$access    = $this->item_access( $user_id, $item_id );

		if ( 'open' === $access ) {
			return;
		}

		if ( 'missing' === $access ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}

		if ( 'locked' === $access ) {
			$resume = $this->progress->resume_item( $user_id, $course_id );
			if ( ! $resume || $resume === $item_id || $this->progress->is_locked( $user_id, $course_id, $resume ) ) {
				$resume = $course_id;
			}
			wp_safe_redirect( add_query_arg( 'shapelms_locked', '1', (string) get_permalink( $resume ) ) );
			exit;
		}

		if ( 'login' === $access ) {
			wp_safe_redirect( shapelms_login_url( (string) get_permalink( $item_id ) ) );
			exit;
		}

		wp_safe_redirect( (string) get_permalink( $course_id ) );
		exit;
	}

	/**
	 * Whether a user may open a lesson, quiz or other curriculum item. The same rule guards the
	 * item page and the files attached to it (see ProtectedFiles).
	 *
	 * Does not check the item's own post status: WordPress does that for the item page, and
	 * ProtectedFiles checks it before serving a file.
	 *
	 * @param int $user_id User id (0 for a visitor).
	 * @param int $item_id Item post id.
	 * @return string open | locked (enrolled, not unlocked yet) | login | denied | missing (no course).
	 */
	public function item_access( $user_id, $item_id ) {
		$user_id   = (int) $user_id;
		$item_id   = (int) $item_id;
		$course_id = Curriculum::course_id_for( $item_id );

		if ( ! $course_id ) {
			return 'missing';
		}

		if ( $user_id && $this->enrollment->can_access( $user_id, $course_id ) ) {
			return $this->progress->is_locked( $user_id, $course_id, $item_id ) ? 'locked' : 'open';
		}

		$is_preview = PostTypes::LESSON === get_post_type( $item_id ) && get_post_meta( $item_id, '_shapelms_preview', true );

		if ( $is_preview && 'publish' === get_post_status( $course_id ) && ! post_password_required( $course_id ) ) {
			return 'open';
		}

		if ( \ShapeLMS\Services\CourseService::is_public_item( $course_id, Curriculum::type_of( (string) get_post_type( $item_id ) ) ) ) {
			return 'open';
		}

		return $user_id ? 'denied' : 'login';
	}

	/**
	 * A logged-out visitor on the checkout page: remember it, so signing in from anywhere
	 * (even a theme menu link) brings them straight back to buy the course.
	 *
	 * @return void
	 */
	public function remember_checkout() {
		$course = shapelms_query_arg( 'course' );

		if ( is_user_logged_in() || ! Pages::is_page( 'checkout' ) || '' === $course ) {
			return;
		}

		Auth::remember_return( add_query_arg( 'course', rawurlencode( $course ), Pages::get_url( 'checkout' ) ) );
	}

	/**
	 * Tidies the course page opened after "Log in to enroll". The enrollment itself happened on the
	 * sign in form (Auth::finish_enroll()); a link must not enroll anyone, so a visitor who was
	 * already signed in gets the course page and its enroll button. Paid courses go to checkout.
	 *
	 * @return void
	 */
	public function continue_after_login() {
		// Read-only: this only redirects.
		if ( ! is_singular( PostTypes::COURSE ) || ! is_user_logged_in() || ! shapelms_query_int( 'shapelms_enroll' ) ) {
			return;
		}

		$course_id = get_queried_object_id();

		if ( post_password_required( $course_id ) ) {
			return;
		}

		if ( ! $this->enrollment->can_access( get_current_user_id(), $course_id ) && ! \ShapeLMS\Services\CourseService::pricing( $course_id )['is_free'] ) {
			wp_safe_redirect( add_query_arg( 'course', $course_id, Pages::get_url( 'checkout' ) ) );
			exit;
		}

		wp_safe_redirect( (string) get_permalink( $course_id ) );
		exit;
	}
	/**
	 * Records that the enrolled student opened the item.
	 *
	 * @return void
	 */
	public function record_item_start() {
		if ( is_singular( Curriculum::item_post_types() ) && is_user_logged_in() ) {
			$this->progress->start( get_current_user_id(), get_queried_object_id() );
		}
	}

	/**
	 * Enqueues front-end assets on LMS pages only.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! self::is_lms_page() ) {
			return;
		}

		wp_enqueue_style( 'shapelms-frontend', SHAPELMS_URL . 'assets/css/frontend.css', array(), SHAPELMS_VERSION );
		wp_style_add_data( 'shapelms-frontend', 'rtl', 'replace' );

		$custom = ThemeCss::url();
		if ( $custom ) {
			wp_enqueue_style( 'shapelms-theme', $custom, array( 'shapelms-frontend' ), ThemeCss::version() );
		}

		wp_enqueue_script(
			'shapelms-frontend',
			SHAPELMS_URL . 'assets/js/frontend.js',
			array( 'wp-i18n' ),
			SHAPELMS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_set_script_translations( 'shapelms-frontend', 'shapelms', SHAPELMS_DIR . 'languages' );

		/**
		 * Fires after front-end assets are enqueued on an LMS page.
		 */
		do_action( 'shapelms_enqueue_frontend' );
	}

	/**
	 * Raw (unescaped) data values for a front-end JS root, without the data- prefix.
	 *
	 * @param array<string, string> $extra Extra values.
	 * @return array<string, string>
	 */
	public static function data_values( array $extra = array() ) {
		return array_merge(
			array(
				'rest-url'   => esc_url_raw( rest_url( 'shapelms/v1/' ) ),
				'rest-nonce' => wp_create_nonce( 'wp_rest' ),
				'login-url'  => shapelms_login_url( (string) get_permalink() ),
				'logged-in'  => is_user_logged_in() ? '1' : '0',
			),
			$extra
		);
	}

	/**
	 * Prints the data attributes for a front-end JS root, escaping each one as it is printed.
	 * Replaces wp_localize_script.
	 *
	 * @param array<string, string> $extra Extra attributes (without the data- prefix).
	 * @return void
	 */
	public static function print_data_attributes( array $extra = array() ) {
		foreach ( self::data_values( $extra ) as $key => $value ) {
			echo ' data-' . esc_attr( $key ) . '="' . esc_attr( (string) $value ) . '"';
		}
	}

	/**
	 * Data attributes as an escaped string, for HTML that is returned (block render callbacks), never echoed.
	 *
	 * @param array<string, string> $extra Extra attributes (without the data- prefix).
	 * @return string
	 */
	public static function data_attributes( array $extra = array() ) {
		$out = '';
		foreach ( self::data_values( $extra ) as $key => $value ) {
			$out .= sprintf( ' data-%s="%s"', esc_attr( $key ), esc_attr( (string) $value ) );
		}

		return $out;
	}

	/**
	 * Body classes.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		if ( self::is_lms_page() ) {
			$classes[] = 'shapelms';
		}
		if ( is_singular( Curriculum::item_post_types() ) ) {
			$classes[] = 'shapelms-learn';
		}
		if ( self::is_instructor_profile() ) {
			$classes[] = 'shapelms-instructor-profile';
		}
		if ( Pages::is_page( 'login' ) || Pages::is_page( 'register' ) ) {
			$classes[] = 'shapelms-auth-page';
		}

		return $classes;
	}

	/**
	 * Lessons, quizzes, topics and questions are only ever viewed one at a time through the guarded
	 * single view: archives, feeds and ?post_type= listings would leak paid content.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	public function block_item_listings( $query ) {
		if ( is_admin() || ! $query->is_main_query() || $query->is_singular() ) {
			return;
		}

		$types = array_filter( (array) $query->get( 'post_type' ) );

		if ( array_intersect( $types, array_merge( array( PostTypes::TOPIC, PostTypes::QUESTION ), Curriculum::item_post_types() ) ) ) {
			$query->set( 'post__in', array( 0 ) );
			$query->set_404();
		}
	}

	/**
	 * Sends a real 404 for lesson/quiz/topic/question listings and feeds (core would answer 200 with no posts).
	 *
	 * @return void
	 */
	public function deny_item_listings() {
		if ( is_admin() || is_singular() ) {
			return;
		}

		$types = array_filter( (array) get_query_var( 'post_type' ) );

		if ( ! array_intersect( $types, array_merge( array( PostTypes::TOPIC, PostTypes::QUESTION ), Curriculum::item_post_types() ) ) ) {
			return;
		}

		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();

		$template = get_404_template();
		if ( $template ) {
			include $template;
		}
		exit;
	}

	/**
	 * Whether a query is the front-end main query of the course archive or a course category/tag page.
	 *
	 * @param \WP_Query $query Query.
	 * @return bool
	 */
	private function is_course_archive( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return false;
		}

		return $query->is_post_type_archive( PostTypes::COURSE ) || $query->is_tax( array( Taxonomies::CATEGORY, Taxonomies::TAG ) );
	}

	/**
	 * Applies Settings > General > Courses per page to the course archive.
	 *
	 * Runs on pre_get_posts and again last on parse_tax_query, because some themes
	 * (Astra, for one) overwrite posts_per_page on all archives after pre_get_posts.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	public function archive_per_page( $query ) {
		if ( ! $this->is_course_archive( $query ) ) {
			return;
		}

		$query->set( 'posts_per_page', max( 1, (int) shapelms_get_setting( 'general', 'courses_per_page', 12 ) ) );
	}

	/**
	 * Keeps the course archive template when add-ons list more post types on the archive:
	 * core only adds archive-{post_type} to the hierarchy for a single post type.
	 *
	 * @param string[] $templates Template hierarchy for an archive.
	 * @return string[]
	 */
	public function archive_hierarchy( $templates ) {
		$template = 'archive-' . PostTypes::COURSE . '.php';

		if ( ! is_post_type_archive( PostTypes::COURSE ) || in_array( $template, (array) $templates, true ) ) {
			return $templates;
		}

		return array_merge( array( $template ), (array) $templates );
	}

	/**
	 * Filters and ordering on the course archive.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	public function archive_query( $query ) {
		if ( ! $this->is_course_archive( $query ) ) {
			return;
		}

		$this->archive_per_page( $query );

		if ( $query->is_post_type_archive( PostTypes::COURSE ) ) {
			/**
			 * Filters the post types listed on the course archive, so add-ons can show their own
			 * items (course bundles, for one) between the courses. The course post type always stays first.
			 *
			 * @param string[]  $post_types Post types.
			 * @param \WP_Query $query      Archive query.
			 */
			$types = (array) apply_filters( 'shapelms_course_archive_post_types', array( PostTypes::COURSE ), $query );
			$types = array_values( array_unique( array_merge( array( PostTypes::COURSE ), array_filter( array_map( 'sanitize_key', $types ) ) ) ) );

			if ( count( $types ) > 1 ) {
				$query->set( 'post_type', $types );
			}
		}

		$orderby = self::archive_filter( 'orderby' );
		$level   = self::archive_filter( 'level' );
		$price   = self::archive_filter( 'price' );

		if ( 'title' === $orderby ) {
			$query->set( 'orderby', 'title' );
			$query->set( 'order', 'ASC' );
		} elseif ( 'price' === $orderby ) {
			$query->set( 'meta_key', '_shapelms_price' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$query->set( 'orderby', 'meta_value_num' );
			$query->set( 'order', 'ASC' );
		} elseif ( 'popular' === $orderby ) {
			$query->set( 'orderby', 'comment_count' );
			$query->set( 'order', 'DESC' );
		}

		$meta = array();

		if ( '' !== $level ) {
			$meta[] = array(
				'key'   => '_shapelms_level',
				'value' => $level,
			);
		}
		if ( 'free' === $price ) {
			$meta[] = array(
				'relation' => 'OR',
				array(
					'key'     => '_shapelms_price_type',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_shapelms_price_type',
					'value' => 'free',
				),
			);
		} elseif ( 'paid' === $price ) {
			$meta[] = array(
				'key'   => '_shapelms_price_type',
				'value' => 'paid',
			);
		}
		if ( $meta ) {
			$query->set( 'meta_query', $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
	}
}
