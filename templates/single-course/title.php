<?php
/**
 * Single course: title.
 *
 * Override: theme/shapelms/single-course/title.php
 *
 * @var array $args { course_id, course }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_course = isset( $args['course'] ) ? (array) $args['course'] : array();
?>
<h1 class="shapelms-course__title"><?php the_title(); ?></h1>
