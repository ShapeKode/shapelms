<?php
/**
 * Single course page body, without the theme header and footer. Classic themes load it
 * from single-course.php; block themes from the Course Page Content block.
 *
 * Every section is hooked, so most changes need no copy of this file:
 * - shapelms_before_single_course:  breadcrumbs 10
 * - shapelms_single_course_hero:    categories 5, title 10, excerpt 15, facts 20, instructor chips 25
 * - shapelms_single_course_content: outcomes 10, curriculum 20, requirements 30, description 40,
 *                                   tags 45, audience 50, instructors 60
 * - shapelms_single_course_after:   announcements 10, reviews 20
 * - shapelms_single_course_sidebar: enroll box 10, share 20
 *
 * Override: theme/shapelms/content-single-course.php
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! in_the_loop() && have_posts() ) {
	the_post();
}

$shapelms_course_id = get_the_ID();
$shapelms_course    = shapelms()->get( \ShapeLMS\Services\CourseService::class )->to_array( $shapelms_course_id, true );
?>
<div class="shapelms-wrap shapelms-course" data-course-id="<?php echo esc_attr( (string) $shapelms_course_id ); ?>">
	<?php
	/**
	 * Fires before the course page body.
	 *
	 * @param int   $course_id Course id.
	 * @param array $course    Course data.
	 */
	do_action( 'shapelms_before_single_course', $shapelms_course_id, $shapelms_course );
	?>

	<header class="shapelms-course__hero">
		<div class="shapelms-course__hero-inner">
			<?php
			/**
			 * Course hero: categories, title, excerpt, facts and instructors.
			 *
			 * @param int   $course_id Course id.
			 * @param array $course    Course data.
			 */
			do_action( 'shapelms_single_course_hero', $shapelms_course_id, $shapelms_course );
			?>
		</div>
	</header>

	<div class="shapelms-course__layout">
		<main class="shapelms-course__main">
			<?php
			/**
			 * Main course sections.
			 *
			 * @param int   $course_id Course id.
			 * @param array $course    Course data.
			 */
			do_action( 'shapelms_single_course_content', $shapelms_course_id, $shapelms_course );

			/**
			 * Fires after the main course sections (announcements and reviews hook here).
			 *
			 * @param int   $course_id Course id.
			 * @param array $course    Course data.
			 */
			do_action( 'shapelms_single_course_after', $shapelms_course_id, $shapelms_course );
			?>
		</main>

		<aside class="shapelms-course__sidebar">
			<?php
			/**
			 * Course sidebar: the enroll box.
			 *
			 * @param int   $course_id Course id.
			 * @param array $course    Course data.
			 */
			do_action( 'shapelms_single_course_sidebar', $shapelms_course_id, $shapelms_course );
			?>
		</aside>
	</div>

	<?php
	/**
	 * Fires after the course page body.
	 *
	 * @param int   $course_id Course id.
	 * @param array $course    Course data.
	 */
	do_action( 'shapelms_after_single_course', $shapelms_course_id, $shapelms_course );
	?>
</div>
