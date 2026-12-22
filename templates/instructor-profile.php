<?php
/**
 * Instructor profile page (classic themes). Replaces the theme's author archive for
 * instructors when "Public instructor profiles" is on.
 *
 * The page body is content-instructor-profile.php, built from hooked sections: to change one
 * section, override its file in theme/shapelms/instructor-profile/ or use the hooks listed there.
 *
 * Override: theme/shapelms/instructor-profile.php
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

shapelms_get_template( 'content-instructor-profile.php' );

get_footer();
