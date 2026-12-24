<?php
/**
 * Template sections for the single course, course archive, learning and sign in / sign up pages.
 *
 * Each section is a template part hooked to an action, so a theme or plugin can move,
 * remove or add one without copying the whole page template:
 *
 *     remove_action( 'shapelms_single_course_content', 'shapelms_single_course_audience', 50 );
 *     add_action( 'shapelms_single_course_content', 'my_course_banner', 15 );
 *
 * @package ShapeLMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Single course: above the hero.
 */
add_action( 'shapelms_before_single_course', 'shapelms_single_course_breadcrumbs', 10, 2 );

/*
 * Single course: hero (inside the page header).
 */
add_action( 'shapelms_single_course_hero', 'shapelms_single_course_categories', 5, 2 );
add_action( 'shapelms_single_course_hero', 'shapelms_single_course_title', 10, 2 );
add_action( 'shapelms_single_course_hero', 'shapelms_single_course_excerpt', 15, 2 );
add_action( 'shapelms_single_course_hero', 'shapelms_single_course_facts', 20, 2 );
add_action( 'shapelms_single_course_hero', 'shapelms_single_course_instructor_chips', 25, 2 );

/*
 * Single course: main column. Announcements and reviews follow on shapelms_single_course_after.
 */
add_action( 'shapelms_single_course_content', 'shapelms_single_course_outcomes', 10, 2 );
add_action( 'shapelms_single_course_content', 'shapelms_single_course_curriculum', 20, 2 );
add_action( 'shapelms_single_course_content', 'shapelms_single_course_requirements', 30, 2 );
add_action( 'shapelms_single_course_content', 'shapelms_single_course_description', 40, 2 );
add_action( 'shapelms_single_course_content', 'shapelms_single_course_tags', 45, 2 );
add_action( 'shapelms_single_course_content', 'shapelms_single_course_audience', 50, 2 );
add_action( 'shapelms_single_course_content', 'shapelms_single_course_instructors', 60, 2 );

/*
 * Single course: sidebar.
 */
add_action( 'shapelms_single_course_sidebar', 'shapelms_single_course_enroll_box', 10, 2 );
add_action( 'shapelms_single_course_sidebar', 'shapelms_single_course_share', 20, 2 );

/*
 * Single course: after the main column. The modules hook these only while they are on:
 * shapelms_single_course_announcements 10 (Announcements module) and
 * shapelms_single_course_reviews 20 (reviews setting), so remove or move them the same way:
 *
 *     remove_action( 'shapelms_single_course_after', 'shapelms_single_course_reviews', 20 );
 */

/*
 * Course archive (also course category and tag pages).
 */
add_action( 'shapelms_archive_header', 'shapelms_archive_title', 10 );
add_action( 'shapelms_archive_header', 'shapelms_archive_description', 20 );
add_action( 'shapelms_archive_before_layout', 'shapelms_archive_top_filters', 10 );
add_action( 'shapelms_archive_sidebar', 'shapelms_archive_sidebar_filters', 10 );
add_action( 'shapelms_archive_content', 'shapelms_archive_toolbar', 10 );
add_action( 'shapelms_archive_content', 'shapelms_archive_courses', 20 );
add_action( 'shapelms_archive_content', 'shapelms_archive_pagination', 30 );

/*
 * Learn page (lesson, quiz or add-on item). Hooks get the context from shapelms_learn_context().
 */
add_action( 'shapelms_learn_bar', 'shapelms_learn_sidebar_toggle', 10 );
add_action( 'shapelms_learn_bar', 'shapelms_learn_course_link', 20 );
add_action( 'shapelms_learn_bar', 'shapelms_learn_progress', 30 );
add_action( 'shapelms_learn_bar', 'shapelms_learn_exit_link', 40 );
add_action( 'shapelms_learn_sidebar', 'shapelms_learn_curriculum', 10 );
add_action( 'shapelms_learn_content', 'shapelms_learn_locked_notice', 5 );
add_action( 'shapelms_learn_content', 'shapelms_learn_title', 10 );
add_action( 'shapelms_learn_content', 'shapelms_learn_item', 20 );
add_action( 'shapelms_learn_footer', 'shapelms_learn_previous', 10 );
add_action( 'shapelms_learn_footer', 'shapelms_learn_complete', 20 );
add_action( 'shapelms_learn_footer', 'shapelms_learn_next', 30 );

/*
 * Sign in / Sign up page (auth-page.php). Hooks get the view: login|register.
 */
add_action( 'shapelms_auth_page_header', 'shapelms_auth_page_logo', 10 );
add_action( 'shapelms_auth_page_content', 'shapelms_auth_page_form', 10 );
add_action( 'shapelms_auth_page_footer', 'shapelms_auth_page_back_link', 10 );

/**
 * Loads one single course section.
 *
 * @param string $section   File name under templates/single-course/, without ".php".
 * @param int    $course_id Course id.
 * @param array  $course    Course data from CourseService::to_array().
 * @return void
 */
function shapelms_single_course_section( $section, $course_id, $course ) {
	shapelms_get_template(
		'single-course/' . $section . '.php',
		array(
			'course_id' => (int) $course_id,
			'course'    => (array) $course,
		)
	);
}

/**
 * Category links above the title.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_categories( $course_id, $course ) {
	shapelms_single_course_section( 'categories', $course_id, $course );
}

/**
 * Course title.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_title( $course_id, $course ) {
	shapelms_single_course_section( 'title', $course_id, $course );
}

/**
 * Short description under the title.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_excerpt( $course_id, $course ) {
	shapelms_single_course_section( 'excerpt', $course_id, $course );
}

/**
 * Rating, students, lessons, duration, level and last update.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_facts( $course_id, $course ) {
	shapelms_single_course_section( 'facts', $course_id, $course );
}

/**
 * Instructor avatars in the hero.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_instructor_chips( $course_id, $course ) {
	shapelms_single_course_section( 'instructor-chips', $course_id, $course );
}

/**
 * "What you'll learn" box.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_outcomes( $course_id, $course ) {
	shapelms_single_course_section( 'outcomes', $course_id, $course );
}

/**
 * Course content (curriculum) box.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_curriculum( $course_id, $course ) {
	shapelms_single_course_section( 'curriculum', $course_id, $course );
}

/**
 * Requirements and prerequisite courses.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_requirements( $course_id, $course ) {
	shapelms_single_course_section( 'requirements', $course_id, $course );
}

/**
 * Course description (post content).
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_description( $course_id, $course ) {
	shapelms_single_course_section( 'description', $course_id, $course );
}

/**
 * "Who this course is for" box.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_audience( $course_id, $course ) {
	shapelms_single_course_section( 'audience', $course_id, $course );
}

/**
 * Instructor bios.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_instructors( $course_id, $course ) {
	shapelms_single_course_section( 'instructors', $course_id, $course );
}

/**
 * Enroll / buy box in the sidebar.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_enroll_box( $course_id, $course ) {
	shapelms_get_template( 'parts/enroll-box.php', array( 'course' => (array) $course ) );
}

/**
 * Breadcrumbs above the course hero: Home, Courses, the first category and the course.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_breadcrumbs( $course_id, $course ) {
	if ( ! shapelms_get_setting( 'course', 'course_breadcrumbs', true ) ) {
		return;
	}

	shapelms_single_course_section( 'breadcrumbs', $course_id, $course );
}

/**
 * Course tags below the description.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_tags( $course_id, $course ) {
	if ( ! shapelms_get_setting( 'course', 'course_tags', true ) ) {
		return;
	}

	shapelms_single_course_section( 'tags', $course_id, $course );
}

/**
 * Share buttons below the enroll box.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_share( $course_id, $course ) {
	if ( ! shapelms_get_setting( 'course', 'course_share', true ) || post_password_required( (int) $course_id ) ) {
		return;
	}

	shapelms_single_course_section( 'share', $course_id, $course );
}

/**
 * Course announcements for the signed-in student, below the main sections.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_announcements( $course_id, $course ) {
	if ( ! is_user_logged_in() ) {
		return;
	}

	$items = \ShapeLMS\Modules\Announcements\Module::for_user( (int) $course_id, get_current_user_id() );

	if ( ! $items ) {
		return;
	}

	shapelms_get_template(
		'parts/announcements.php',
		array(
			'items'     => $items,
			'course_id' => (int) $course_id,
			'course'    => (array) $course,
		)
	);
}

/**
 * Reviews section below the main sections.
 *
 * @param int   $course_id Course id.
 * @param array $course    Course data.
 * @return void
 */
function shapelms_single_course_reviews( $course_id, $course ) {
	shapelms_get_template(
		'parts/reviews.php',
		array(
			'course_id' => (int) $course_id,
			'course'    => (array) $course,
		)
	);
}

/**
 * Data the archive sections share: layout, columns, result counts and active filters.
 *
 * @return array{layout: string, columns: int, found: int, from: int, to: int, active: array<string, string>}
 */
function shapelms_archive_context() {
	global $wp_query;

	$layout  = 'top' === shapelms_get_setting( 'general', 'archive_layout', 'sidebar' ) ? 'top' : 'sidebar';
	$columns = (int) shapelms_get_setting( 'general', 'archive_columns', 3 );
	$found   = (int) $wp_query->found_posts;
	$per     = max( 1, (int) $wp_query->get( 'posts_per_page' ) );
	$paged   = max( 1, (int) $wp_query->get( 'paged' ) );

	$context = array(
		'layout'  => $layout,
		'columns' => in_array( $columns, array( 2, 3, 4 ), true ) ? $columns : 3,
		'found'   => $found,
		'from'    => $found ? ( $paged - 1 ) * $per + 1 : 0,
		'to'      => min( $found, $paged * $per ),
		'active'  => \ShapeLMS\Frontend\Frontend::active_filters(),
	);

	/**
	 * Filters the data passed to every course archive section.
	 *
	 * @param array $context Archive context.
	 */
	return (array) apply_filters( 'shapelms_archive_context', $context );
}

/**
 * Loads one archive section.
 *
 * @param string $section File name under templates/archive/, without ".php".
 * @param array  $context Archive context.
 * @return void
 */
function shapelms_archive_section( $section, $context ) {
	shapelms_get_template( 'archive/' . $section . '.php', array( 'context' => (array) $context ) );
}

/**
 * Archive or term title.
 *
 * @param array $context Archive context.
 * @return void
 */
function shapelms_archive_title( $context ) {
	shapelms_archive_section( 'title', $context );
}

/**
 * Term description, or the catalogue intro.
 *
 * @param array $context Archive context.
 * @return void
 */
function shapelms_archive_description( $context ) {
	shapelms_archive_section( 'description', $context );
}

/**
 * Filter bar above the results (layout "top").
 *
 * @param array $context Archive context.
 * @return void
 */
function shapelms_archive_top_filters( $context ) {
	if ( isset( $context['layout'] ) && 'top' === $context['layout'] ) {
		shapelms_get_template( 'parts/filters.php', array( 'layout' => 'top' ) );
	}
}

/**
 * Filter sidebar (layout "sidebar").
 *
 * @param array $context Archive context.
 * @return void
 */
function shapelms_archive_sidebar_filters( $context ) {
	if ( isset( $context['layout'] ) && 'sidebar' === $context['layout'] ) {
		shapelms_get_template( 'parts/filters.php', array( 'layout' => 'sidebar' ) );
	}
}

/**
 * Result count, clear link, filter toggle and sort.
 *
 * @param array $context Archive context.
 * @return void
 */
function shapelms_archive_toolbar( $context ) {
	shapelms_archive_section( 'toolbar', $context );
}

/**
 * Course grid, or the empty state when nothing matches.
 *
 * @param array $context Archive context.
 * @return void
 */
function shapelms_archive_courses( $context ) {
	global $wp_query;

	shapelms_archive_section( ! empty( $wp_query->posts ) ? 'courses' : 'no-courses', $context );
}

/**
 * Page links under the grid.
 *
 * @param array $context Archive context.
 * @return void
 */
function shapelms_archive_pagination( $context ) {
	global $wp_query;

	if ( ! empty( $wp_query->posts ) ) {
		shapelms_archive_section( 'pagination', $context );
	}
}

/**
 * Data for the learning page sections: the current item, its course and the viewer's progress.
 *
 * Call it inside the loop (learn.php calls the_post() first).
 *
 * @return array{
 *     item_id: int, item_type: string, is_quiz: bool, is_lesson: bool, course_id: int,
 *     tree: array, neighbors: array, user_id: int, enrolled: bool, reader: bool,
 *     summary: array|null, statuses: array, done: bool, locked: int[], lock_messages: array,
 *     next_locked: bool, autoplay: bool, was_locked: bool
 * }
 */
function shapelms_learn_context() {
	$item_id   = (int) get_the_ID();
	$item_type = \ShapeLMS\Content\Curriculum::type_of( (string) get_post_type() );
	$item_type = $item_type ? $item_type : 'lesson';
	$course_id = \ShapeLMS\Content\Curriculum::course_id_for( $item_id );
	$neighbors = \ShapeLMS\Content\Curriculum::neighbors( $course_id, $item_id );
	$user_id   = get_current_user_id();
	$enrolment = shapelms()->get( \ShapeLMS\Services\EnrollmentService::class );
	$enrolled  = $user_id && $enrolment->is_enrolled( $user_id, $course_id );
	$reader    = \ShapeLMS\Services\CourseService::is_public( $course_id ) && ! ( $user_id && $enrolment->can_access( $user_id, $course_id ) );
	$summary   = $user_id && ! $reader ? shapelms()->get( \ShapeLMS\Services\ProgressService::class )->summary( $user_id, $course_id ) : null;
	$statuses  = $summary ? $summary['statuses'] : array();
	$locked    = $summary ? $summary['locked'] : array();

	$context = array(
		'item_id'       => $item_id,
		'item_type'     => $item_type,
		'is_quiz'       => 'quiz' === $item_type,
		'is_lesson'     => 'lesson' === $item_type,
		'course_id'     => $course_id,
		'tree'          => \ShapeLMS\Content\Curriculum::tree( $course_id ),
		'neighbors'     => $neighbors,
		'user_id'       => $user_id,
		'enrolled'      => (bool) $enrolled,
		'reader'        => $reader,
		'summary'       => $summary,
		'statuses'      => $statuses,
		'done'          => isset( $statuses[ $item_id ] ) && 'completed' === $statuses[ $item_id ],
		'locked'        => $locked,
		'lock_messages' => $summary ? $summary['lock_messages'] : array(),
		'next_locked'   => $neighbors['next'] && in_array( (int) $neighbors['next'], $locked, true ),
		'autoplay'      => (bool) shapelms_get_setting( 'course', 'autoplay_next', true ),
		'was_locked'    => shapelms_has_query_arg( 'shapelms_locked' ),
	);

	/**
	 * Filters the learning page context passed to every section.
	 *
	 * @param array $context Context.
	 */
	return (array) apply_filters( 'shapelms_learn_context', $context );
}

/**
 * Loads one learning page section.
 *
 * @param string $section File name under templates/learn/, without ".php".
 * @param array  $context Learn page context.
 * @return void
 */
function shapelms_learn_section( $section, $context ) {
	shapelms_get_template( 'learn/' . $section . '.php', array( 'context' => $context ) );
}

/**
 * Button that shows and hides the sidebar.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_sidebar_toggle( $context ) {
	shapelms_learn_section( 'sidebar-toggle', $context );
}

/**
 * Link back to the course.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_course_link( $context ) {
	shapelms_learn_section( 'course-link', $context );
}

/**
 * Progress bar, for signed-in learners.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_progress( $context ) {
	if ( ! empty( $context['summary'] ) ) {
		shapelms_learn_section( 'progress', $context );
	}
}

/**
 * Link to the dashboard.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_exit_link( $context ) {
	shapelms_learn_section( 'exit-link', $context );
}

/**
 * Course content list.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_curriculum( $context ) {
	shapelms_learn_section( 'curriculum', $context );
}

/**
 * Notice after a locked item sent the learner back.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_locked_notice( $context ) {
	if ( ! empty( $context['was_locked'] ) ) {
		shapelms_learn_section( 'locked-notice', $context );
	}
}

/**
 * Item title.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_title( $context ) {
	shapelms_learn_section( 'title', $context );
}

/**
 * Item body: the quiz player, the lesson, or what an add-on prints for its own item type.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_item( $context ) {
	if ( $context['is_quiz'] ) {
		shapelms_learn_section( 'quiz', $context );
		return;
	}

	if ( $context['is_lesson'] ) {
		shapelms_learn_section( 'lesson', $context );
		return;
	}

	/**
	 * Renders the content of an add-on item type (for example an assignment).
	 *
	 * @param int    $item_id   Item id.
	 * @param string $type      Item type.
	 * @param int    $course_id Course id.
	 * @param bool   $enrolled  Whether the viewer is enrolled.
	 */
	do_action( 'shapelms_learn_item_content', $context['item_id'], $context['item_type'], $context['course_id'], $context['enrolled'] );
}

/**
 * Previous link (or an empty spacer).
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_previous( $context ) {
	shapelms_learn_section( 'previous', $context );
}

/**
 * Mark as complete button.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_complete( $context ) {
	if ( $context['is_lesson'] && $context['enrolled'] ) {
		shapelms_learn_section( 'complete', $context );
	}
}

/**
 * Next link, or Back to course after the last item.
 *
 * @param array $context Learn page context.
 * @return void
 */
function shapelms_learn_next( $context ) {
	shapelms_learn_section( 'next', $context );
}

/**
 * Sign in / Sign up page: site logo.
 *
 * @param string $view login|register.
 * @return void
 */
function shapelms_auth_page_logo( $view ) {
	shapelms_get_template( 'auth/page-logo.php', array( 'view' => $view ) );
}

/**
 * Sign in / Sign up page: the form for the current step (sign in, sign up, lost or reset
 * password, or the signed-in card).
 *
 * @param string $view login|register.
 * @return void
 */
function shapelms_auth_page_form( $view ) {
	\ShapeLMS\Frontend\Auth::output( $view );
}

/**
 * Sign in / Sign up page: "Back to {site}" link.
 *
 * @param string $view login|register.
 * @return void
 */
function shapelms_auth_page_back_link( $view ) {
	shapelms_get_template( 'auth/page-back-link.php', array( 'view' => $view ) );
}

/*
 * Instructor profile page (instructor-profile.php / content-instructor-profile.php).
 * Hooks get the profile context from shapelms_instructor_profile_context().
 */
add_action( 'shapelms_instructor_profile_header', 'shapelms_instructor_profile_hero', 10 );
add_action( 'shapelms_instructor_profile_content', 'shapelms_instructor_profile_stats', 10 );
add_action( 'shapelms_instructor_profile_content', 'shapelms_instructor_profile_about', 20 );
add_action( 'shapelms_instructor_profile_content', 'shapelms_instructor_profile_courses', 30 );

/**
 * Everything the instructor profile page shows, built once per request.
 *
 * @param int $user_id User id; the queried author by default.
 * @return array{user: \WP_User|null, profile: array, stats: array, courses: \WP_Query|null, paged: int, member_since: string}
 */
function shapelms_instructor_profile_context( $user_id = 0 ) {
	static $cache = array();

	if ( ! $user_id ) {
		$author  = get_queried_object();
		$user_id = $author instanceof \WP_User ? (int) $author->ID : 0;
	}

	$user_id = (int) $user_id;

	if ( isset( $cache[ $user_id ] ) ) {
		return $cache[ $user_id ];
	}

	$user = $user_id ? get_userdata( $user_id ) : false;

	if ( ! $user ) {
		return array(
			'user'         => null,
			'profile'      => array(),
			'stats'        => array(),
			'courses'      => null,
			'paged'        => 1,
			'member_since' => '',
		);
	}

	$course_ids = \ShapeLMS\Services\InstructorService::public_course_ids( $user_id );
	$paged      = max( 1, shapelms_query_int( 'courses_page' ) );

	/**
	 * Filters how many courses one page of an instructor profile lists.
	 *
	 * @param int $per_page Courses per page.
	 * @param int $user_id  Instructor id.
	 */
	$per_page = max( 1, (int) apply_filters( 'shapelms_instructor_profile_per_page', 9, $user_id ) );

	$courses = new \WP_Query(
		array(
			'post_type'           => \ShapeLMS\Content\PostTypes::COURSE,
			'post_status'         => 'publish',
			'post__in'            => $course_ids ? $course_ids : array( 0 ),
			'orderby'             => 'date',
			'order'               => 'DESC',
			'posts_per_page'      => $per_page,
			'paged'               => $paged,
			'ignore_sticky_posts' => true,
		)
	);

	if ( $courses->posts ) {
		shapelms()->get( \ShapeLMS\Services\CourseService::class )->prime_cards( wp_list_pluck( $courses->posts, 'ID' ) );
	}

	$cache[ $user_id ] = array(
		'user'         => $user,
		'profile'      => (array) \ShapeLMS\Services\InstructorService::public_profile( $user_id ),
		'stats'        => \ShapeLMS\Services\InstructorService::profile_stats( $user_id ),
		'courses'      => $courses,
		'paged'        => $paged,
		'member_since' => mysql2date( get_option( 'date_format' ), $user->user_registered ),
	);

	return $cache[ $user_id ];
}

/**
 * Loads one instructor profile section.
 *
 * @param string $section File name under templates/instructor-profile/, without ".php".
 * @param array  $context Profile context.
 * @return void
 */
function shapelms_instructor_profile_section( $section, $context ) {
	shapelms_get_template( 'instructor-profile/' . $section . '.php', array( 'context' => (array) $context ) );
}

/**
 * Instructor profile: cover, photo, name, headline and links.
 *
 * @param array $context Profile context.
 * @return void
 */
function shapelms_instructor_profile_hero( $context ) {
	shapelms_instructor_profile_section( 'hero', $context );
}

/**
 * Instructor profile: courses, students and rating totals.
 *
 * @param array $context Profile context.
 * @return void
 */
function shapelms_instructor_profile_stats( $context ) {
	shapelms_instructor_profile_section( 'stats', $context );
}

/**
 * Instructor profile: the bio.
 *
 * @param array $context Profile context.
 * @return void
 */
function shapelms_instructor_profile_about( $context ) {
	shapelms_instructor_profile_section( 'about', $context );
}

/**
 * Instructor profile: course grid and pagination.
 *
 * @param array $context Profile context.
 * @return void
 */
function shapelms_instructor_profile_courses( $context ) {
	shapelms_instructor_profile_section( 'courses', $context );
}

/*
 * Quiz player: questions, result and attempt history are server-rendered templates under
 * templates/quiz/, so a theme can override them like any other template. The player script
 * only adds behaviour; it finds each part by its data-shapelms-* attribute.
 */

/**
 * Template that prints one question type's answer controls: quiz/questions/{type}.php, with
 * the type id's underscores as hyphens (single_choice → single-choice.php).
 *
 * @param string $type Question type id.
 * @return string Full path, or '' when the type has no template (its JS renderer draws it).
 */
function shapelms_quiz_question_template( $type ) {
	$type     = sanitize_key( (string) $type );
	$name     = 'quiz/questions/' . str_replace( '_', '-', $type ) . '.php';
	$located  = shapelms_locate_theme_template( $name );
	$fallback = SHAPELMS_DIR . 'templates/' . $name;

	if ( ! $located && file_exists( $fallback ) ) {
		$located = $fallback;
	}

	/**
	 * Filters the template that prints a question type's answer controls. An add-on can give its
	 * own type a template here; return '' to let the type's renderer in
	 * window.shapelmsQuestionTypes draw the controls instead.
	 *
	 * @param string $located Full path, or ''.
	 * @param string $type    Question type id.
	 * @param string $name    Template name, e.g. "quiz/questions/single-choice.php".
	 */
	return (string) apply_filters( 'shapelms_quiz_question_template', $located, $type, $name );
}

/**
 * Prints a question's answer controls from its type template, or an empty mount the type's
 * JS renderer fills in.
 *
 * @param array $question Player data from QuizService::question_payload().
 * @return void
 */
function shapelms_quiz_question_answer( array $question ) {
	$template = shapelms_quiz_question_template( isset( $question['type'] ) ? $question['type'] : '' );

	if ( '' === $template || ! file_exists( $template ) ) {
		echo '<div class="shapelms-question__answer" data-shapelms-answer="js"></div>';
		return;
	}

	$args = array(
		'question' => $question,
		'answer'   => isset( $question['answer'] ) ? $question['answer'] : null,
		'name'     => 'q_' . ( isset( $question['id'] ) ? (int) $question['id'] : 0 ),
	);

	/** This action is documented in includes/functions.php */
	do_action( 'shapelms_before_template_part', 'quiz/questions/' . basename( $template ), $template, $args );

	load_template( $template, false, $args );

	/** This action is documented in includes/functions.php */
	do_action( 'shapelms_after_template_part', 'quiz/questions/' . basename( $template ), $template, $args );
}

/**
 * HTML of one question card (quiz/question.php), as the quiz player shows it.
 *
 * @param array $question Player data from QuizService::question_payload().
 * @return string
 */
function shapelms_quiz_question_html( array $question ) {
	return shapelms_get_template( 'quiz/question.php', array( 'question' => $question ), false );
}

/**
 * HTML of an attempt result with its answer review (quiz/result.php).
 *
 * @param array $result Result data from QuizService::result().
 * @return string
 */
function shapelms_quiz_result_html( array $result ) {
	return shapelms_get_template( 'quiz/result.php', array( 'result' => $result ), false );
}

/**
 * HTML of the previous attempts table (quiz/history.php).
 *
 * @param array $rows Finished attempts from QuizService::overview(), newest first.
 * @return string
 */
function shapelms_quiz_history_html( array $rows ) {
	return shapelms_get_template( 'quiz/history.php', array( 'rows' => $rows ), false );
}

/**
 * Number shown for points and scores: 2 stays "2", 1.5 stays "1.5".
 *
 * @param float|int|string $value Number.
 * @return string
 */
function shapelms_quiz_number( $value ) {
	return (string) ( 0 + (float) $value );
}

/**
 * Plain text of an answer for the review, from the question's public data. Returns '' for a
 * type it does not know, so the template can let that type's JS formatter write it.
 *
 * @param array $question Review data of one question (type, data).
 * @param mixed $value    Answer (the student's or the correct one).
 * @return string Plain text: escape it on output.
 */
function shapelms_quiz_answer_text( array $question, $value ) {
	if ( null === $value || '' === $value || array() === $value ) {
		return __( '(no answer)', 'shapelms' );
	}

	$type  = isset( $question['type'] ) ? (string) $question['type'] : '';
	$data  = isset( $question['data'] ) ? (array) $question['data'] : array();
	$text  = '';
	$known = array( 'single_choice', 'multiple_choice', 'true_false', 'short_answer', 'fill_blank', 'image_choice', 'image_matching' );

	if ( in_array( $type, $known, true ) ) {
		$names = array();
		$items = array_merge( isset( $data['options'] ) ? (array) $data['options'] : array(), isset( $data['prompts'] ) ? (array) $data['prompts'] : array() );

		foreach ( array_values( $items ) as $i => $item ) {
			if ( ! isset( $item['id'] ) ) {
				continue;
			}
			$label = isset( $item['text'] ) ? (string) $item['text'] : '';
			if ( '' === $label && in_array( $type, array( 'image_choice', 'image_matching' ), true ) ) {
				/* translators: %d: image number */
				$label = sprintf( __( 'Image %d', 'shapelms' ), $i + 1 );
			}
			$names[ (string) $item['id'] ] = $label;
		}

		if ( is_array( $value ) && ! wp_is_numeric_array( $value ) ) {
			$pairs = array();
			foreach ( $value as $key => $choice ) {
				$pairs[] = ( isset( $names[ (string) $key ] ) ? $names[ (string) $key ] : (string) $key ) . ' → ' . ( is_scalar( $choice ) ? (string) $choice : '' );
			}
			$text = implode( '; ', $pairs );
		} else {
			$list = array();
			foreach ( (array) $value as $item ) {
				$item   = is_scalar( $item ) ? (string) $item : '';
				$list[] = isset( $names[ $item ] ) ? $names[ $item ] : $item;
			}
			$text = implode( ', ', $list );
		}
	}

	/**
	 * Filters the plain text of an answer in the review. Add-on question types write their own
	 * here; '' lets the type's format() in window.shapelmsQuestionTypes write it in the browser.
	 *
	 * @param string $text     Plain text, or '' for an unknown type.
	 * @param mixed  $value    Answer.
	 * @param array  $question Review data of the question.
	 */
	return (string) apply_filters( 'shapelms_quiz_answer_text', $text, $value, $question );
}

/**
 * Prints an answer for the review: its text, or a placeholder the type's JS formatter fills.
 *
 * @param array $question Review data of one question.
 * @param mixed $value    Answer.
 * @return void
 */
function shapelms_quiz_answer( array $question, $value ) {
	$text = shapelms_quiz_answer_text( $question, $value );

	if ( '' !== $text ) {
		echo esc_html( $text );
		return;
	}

	$about = array(
		'id'   => isset( $question['id'] ) ? (int) $question['id'] : 0,
		'type' => isset( $question['type'] ) ? (string) $question['type'] : '',
		'data' => isset( $question['data'] ) ? $question['data'] : array(),
	);

	printf(
		'<span data-shapelms-answer-format data-question="%1$s" data-value="%2$s">%3$s</span>',
		esc_attr( (string) wp_json_encode( $about ) ),
		esc_attr( (string) wp_json_encode( $value ) ),
		esc_html( is_scalar( $value ) ? (string) $value : '' )
	);
}
