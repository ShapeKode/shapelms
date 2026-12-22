<?php
/**
 * Gutenberg blocks.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Content\Curriculum;
use ShapeLMS\Content\PostTypes;
use ShapeLMS\Frontend\Dashboard;
use ShapeLMS\Services\CourseService;

/**
 * Registers dynamic blocks rendered by PHP templates.
 */
class Blocks {

	/**
	 * Blocks and their render callbacks.
	 *
	 * @return array<string, callable>
	 */
	private function definitions() {
		return array(
			'course-grid'             => array( __CLASS__, 'render_course_grid' ),
			'enroll-button'           => array( __CLASS__, 'render_enroll_button' ),
			'curriculum'              => array( __CLASS__, 'render_curriculum' ),
			'dashboard'               => array( __CLASS__, 'render_dashboard' ),
			'checkout'                => array( __CLASS__, 'render_checkout' ),
			'cart'                    => array( __CLASS__, 'render_cart' ),
			'instructor-registration' => array( __CLASS__, 'render_instructor_registration' ),
			'login'                   => array( __CLASS__, 'render_login' ),
			'register'                => array( __CLASS__, 'render_register' ),
			'course-page'             => array( __CLASS__, 'render_course_page' ),
		);
	}

	/**
	 * Registers blocks from block.json files and legacy shortcodes.
	 *
	 * @return void
	 */
	public function register() {
		foreach ( $this->definitions() as $name => $callback ) {
			$dir = SHAPELMS_DIR . 'blocks/' . $name;

			if ( file_exists( $dir . '/block.json' ) ) {
				register_block_type( $dir, array( 'render_callback' => $callback ) );
			}
		}

		add_filter( 'block_categories_all', array( $this, 'category' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_assets' ) );

		add_shortcode( 'shapelms_courses', array( __CLASS__, 'shortcode_courses' ) );
		add_shortcode( 'shapelms_dashboard', array( __CLASS__, 'render_dashboard' ) );
		add_shortcode( 'shapelms_checkout', array( __CLASS__, 'render_checkout' ) );
		add_shortcode( 'shapelms_cart', array( __CLASS__, 'render_cart' ) );
		add_shortcode( 'shapelms_instructor_registration', array( __CLASS__, 'render_instructor_registration' ) );
		add_shortcode( 'shapelms_login', array( __CLASS__, 'render_login' ) );
		add_shortcode( 'shapelms_register', array( __CLASS__, 'render_register' ) );
	}

	/**
	 * Block category.
	 *
	 * @param array $categories Categories.
	 * @return array
	 */
	public function category( $categories ) {
		array_unshift(
			$categories,
			array(
				'slug'  => 'shapelms',
				'title' => __( 'ShapeLMS', 'shapelms' ),
			)
		);

		return $categories;
	}

	/**
	 * Editor script for block controls.
	 *
	 * @return void
	 */
	public function editor_assets() {
		$asset = SHAPELMS_DIR . 'assets/build/blocks.asset.php';
		$deps  = array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-server-side-render' );
		$ver   = SHAPELMS_VERSION;

		if ( file_exists( $asset ) ) {
			$data = include $asset;
			$deps = isset( $data['dependencies'] ) ? $data['dependencies'] : $deps;
			$ver  = isset( $data['version'] ) ? $data['version'] : $ver;
		}

		if ( file_exists( SHAPELMS_DIR . 'assets/build/blocks.js' ) ) {
			wp_enqueue_script( 'shapelms-blocks', SHAPELMS_URL . 'assets/build/blocks.js', $deps, $ver, true );
			wp_set_script_translations( 'shapelms-blocks', 'shapelms', SHAPELMS_DIR . 'languages' );
		}

		wp_enqueue_style( 'shapelms-frontend', SHAPELMS_URL . 'assets/css/frontend.css', array(), SHAPELMS_VERSION );
	}

	/**
	 * Resolves the course id from attributes or the current post.
	 *
	 * @param array $attributes Attributes.
	 * @return int
	 */
	private static function course_id( array $attributes ) {
		$id = isset( $attributes['courseId'] ) ? (int) $attributes['courseId'] : 0;

		if ( ! $id ) {
			$id = Curriculum::course_id_for( get_the_ID() );
		}

		return PostTypes::COURSE === get_post_type( $id ) ? $id : 0;
	}

	/**
	 * Course grid.
	 *
	 * @param array $attributes { perPage, columns, category, tag, orderBy, featured, level, price }.
	 * @return string
	 */
	public static function render_course_grid( $attributes = array() ) {
		ob_start();
		self::output_course_grid( $attributes );
		return (string) ob_get_clean();
	}

	/**
	 * Prints the course grid. Every value is escaped where it is printed; cards come from templates.
	 *
	 * @param array $attributes See render_course_grid().
	 * @return void
	 */
	public static function output_course_grid( $attributes = array() ) {
		$attributes = wp_parse_args(
			(array) $attributes,
			array(
				'perPage'  => 6,
				'columns'  => 3,
				'category' => '',
				'tag'      => '',
				'orderBy'  => 'date',
				'featured' => false,
				'level'    => '',
				'price'    => '',
			)
		);

		$args = array(
			'per_page' => (int) $attributes['perPage'],
			'category' => (string) $attributes['category'],
			'tag'      => (string) $attributes['tag'],
			'orderby'  => (string) $attributes['orderBy'],
			'level'    => (string) $attributes['level'],
			'price'    => (string) $attributes['price'],
		);

		if ( ! empty( $attributes['featured'] ) ) {
			$featured = get_posts(
				array(
					'post_type'     => PostTypes::COURSE,
					'post_status'   => 'publish',
					'numberposts'   => (int) $attributes['perPage'],
					'fields'        => 'ids',
					'no_found_rows' => true,
					'meta_key'      => '_shapelms_featured', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'    => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			if ( ! $featured ) {
				return;
			}
			$args['ids'] = $featured;
		}

		$result = shapelms()->get( CourseService::class )->query( $args );

		if ( ! $result['items'] ) {
			echo '<div class="shapelms shapelms-empty">' . esc_html__( 'No courses found.', 'shapelms' ) . '</div>';
			return;
		}

		$columns = max( 1, min( 4, (int) $attributes['columns'] ) );

		echo '<div class="shapelms shapelms-grid shapelms-grid--' . esc_attr( (string) $columns ) . '"';
		\ShapeLMS\Frontend\Frontend::print_data_attributes();
		echo '>';

		foreach ( $result['items'] as $course ) {
			shapelms_get_template( 'parts/course-card.php', array( 'course_id' => $course['id'] ) );
		}

		echo '</div>';
	}

	/**
	 * Courses shortcode: [shapelms_courses per_page="6" columns="3" category="" orderby="date" featured="0"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_courses( $atts ) {
		$atts = shortcode_atts(
			array(
				'per_page' => 6,
				'columns'  => 3,
				'category' => '',
				'tag'      => '',
				'orderby'  => 'date',
				'featured' => '0',
				'level'    => '',
				'price'    => '',
			),
			$atts,
			'shapelms_courses'
		);

		return self::render_course_grid(
			array(
				'perPage'  => (int) $atts['per_page'],
				'columns'  => (int) $atts['columns'],
				'category' => $atts['category'],
				'tag'      => $atts['tag'],
				'orderBy'  => $atts['orderby'],
				'featured' => '1' === (string) $atts['featured'],
				'level'    => $atts['level'],
				'price'    => $atts['price'],
			)
		);
	}

	/**
	 * Enroll box.
	 *
	 * @param array $attributes { courseId }.
	 * @return string
	 */
	public static function render_enroll_button( $attributes = array() ) {
		ob_start();
		self::output_enroll_button( $attributes );
		return (string) ob_get_clean();
	}

	/**
	 * Prints the same markup as render_enroll_button(); the template escapes everything it prints.
	 *
	 * @param array $attributes { courseId }.
	 * @return void
	 */
	public static function output_enroll_button( $attributes = array() ) {
		$course_id = self::course_id( (array) $attributes );

		if ( ! $course_id ) {
			return;
		}

		$course = shapelms()->get( CourseService::class )->to_array( $course_id, false );

		echo '<div class="shapelms">';
		shapelms_get_template( 'parts/enroll-box.php', array( 'course' => $course ) );
		echo '</div>';
	}

	/**
	 * Curriculum accordion.
	 *
	 * @param array $attributes { courseId }.
	 * @return string
	 */
	public static function render_curriculum( $attributes = array() ) {
		ob_start();
		self::output_curriculum( $attributes );
		return (string) ob_get_clean();
	}

	/**
	 * Prints the same markup as render_curriculum(); the template escapes everything it prints.
	 *
	 * @param array $attributes { courseId }.
	 * @return void
	 */
	public static function output_curriculum( $attributes = array() ) {
		$course_id = self::course_id( (array) $attributes );

		if ( ! $course_id ) {
			return;
		}

		$course = shapelms()->get( CourseService::class )->to_array( $course_id, true );

		echo '<div class="shapelms">';
		shapelms_get_template( 'parts/curriculum.php', array( 'course' => $course ) );
		echo '</div>';
	}

	/**
	 * Dashboard.
	 *
	 * @return string
	 */
	public static function render_dashboard() {
		return '<div class="shapelms shapelms-wrap shapelms-wrap--dashboard"' . \ShapeLMS\Frontend\Frontend::data_attributes() . '>' . Dashboard::render() . '</div>';
	}

	/**
	 * Checkout.
	 *
	 * @return string
	 */
	public static function render_checkout() {
		return '<div class="shapelms shapelms-wrap">' . shapelms_get_template( 'checkout.php', array(), false ) . '</div>';
	}

	/**
	 * Cart.
	 *
	 * @return string
	 */
	public static function render_cart() {
		return '<div class="shapelms shapelms-wrap">' . shapelms_get_template( 'cart.php', array(), false ) . '</div>';
	}

	/**
	 * Instructor registration.
	 *
	 * @return string
	 */
	public static function render_instructor_registration() {
		return '<div class="shapelms shapelms-wrap">' . shapelms_get_template( 'instructor-register.php', array(), false ) . '</div>';
	}

	/**
	 * Sign in page (also hosts the lost-password and reset-password steps).
	 *
	 * @return string
	 */
	public static function render_login() {
		return '<div class="shapelms shapelms-wrap">' . \ShapeLMS\Frontend\Auth::render( 'login' ) . '</div>';
	}

	/**
	 * Sign up page.
	 *
	 * @return string
	 */
	public static function render_register() {
		return '<div class="shapelms shapelms-wrap">' . \ShapeLMS\Frontend\Auth::render( 'register' ) . '</div>';
	}

	/**
	 * Course page body for block theme templates: the single course (or its password form)
	 * or the course archive, built from the same hooked sections as the classic templates.
	 *
	 * @param array $attributes Attributes: template ("single-course" or "archive-course").
	 * @return string
	 */
	public static function render_course_page( $attributes ) {
		$template = isset( $attributes['template'] ) ? (string) $attributes['template'] : 'single-course';

		if ( 'archive-course' === $template ) {
			if ( ! is_post_type_archive( PostTypes::COURSE ) && ! is_tax( array( \ShapeLMS\Content\Taxonomies::CATEGORY, \ShapeLMS\Content\Taxonomies::TAG ) ) ) {
				return '';
			}

			$file = 'content-archive-course.php';
		} elseif ( 'instructor-profile' === $template ) {
			if ( ! \ShapeLMS\Frontend\Frontend::is_instructor_profile() ) {
				return '';
			}

			$file = 'content-instructor-profile.php';
		} else {
			if ( ! is_singular( PostTypes::COURSE ) ) {
				return '';
			}

			$file = post_password_required( get_queried_object_id() ) ? 'content-single-course-password.php' : 'content-single-course.php';
		}

		return '<div ' . get_block_wrapper_attributes() . '>' . shapelms_get_template( $file, array(), false ) . '</div>';
	}
}
