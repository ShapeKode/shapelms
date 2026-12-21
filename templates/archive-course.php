<?php
/**
 * Course archive template (classic themes), also used for course category and tag pages.
 *
 * The page body is content-archive-course.php, built from hooked sections: to change one
 * section, override its file in theme/shapelms/archive/ or use the hooks listed there.
 *
 * Override: theme/shapelms/archive-course.php, theme/shapelms/taxonomy-course-category-{slug}.php,
 * theme/shapelms/taxonomy-course-category.php, theme/shapelms/taxonomy-course-tag-{slug}.php,
 * theme/shapelms/taxonomy-course-tag.php
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

shapelms_get_template( 'content-archive-course.php' );

get_footer();
