<?php
/**
 * Instructor profile body, without the theme header and footer. Classic themes load it from
 * instructor-profile.php; block themes from the Course Page Content block.
 *
 * Every section is hooked, so most changes need no copy of this file:
 * - shapelms_instructor_profile_header:  cover, photo, name and links 10
 * - shapelms_instructor_profile_content: stats 10, about 20, courses 30
 *
 * Override: theme/shapelms/content-instructor-profile.php
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context = shapelms_instructor_profile_context();

if ( ! $shapelms_context['user'] ) {
	return;
}
?>
<div class="shapelms-wrap shapelms-iprofile">
	<?php
	/**
	 * Top of the instructor profile: cover, photo, name, headline and links.
	 *
	 * @param array $context Profile context: user, profile, stats, courses, paged, member_since.
	 */
	do_action( 'shapelms_instructor_profile_header', $shapelms_context );
	?>
	<div class="shapelms-iprofile__body">
		<?php
		/**
		 * Instructor profile sections: stats, about and courses.
		 *
		 * @param array $context Profile context.
		 */
		do_action( 'shapelms_instructor_profile_content', $shapelms_context );
		?>
	</div>
</div>
