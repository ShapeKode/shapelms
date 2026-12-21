<?php
/**
 * Single course template (classic themes).
 *
 * The page body is content-single-course.php, built from hooked sections: to change one
 * section, override its file in theme/shapelms/single-course/ or use the hooks listed there.
 *
 * Override: theme/shapelms/single-course.php, theme/shapelms/single-course-{slug}.php
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

shapelms_get_template( 'content-single-course.php' );

get_footer();
