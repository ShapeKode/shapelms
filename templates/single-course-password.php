<?php
/**
 * Password form of a protected course (classic themes). The form itself is
 * content-single-course-password.php.
 *
 * Override: theme/shapelms/single-course-password.php
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

shapelms_get_template( 'content-single-course-password.php' );

get_footer();
