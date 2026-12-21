<?php
/**
 * Single course: description (the course content).
 *
 * Override: theme/shapelms/single-course/description.php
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

if ( ! get_the_content() ) {
	return;
}
?>
<section class="shapelms-box shapelms-course__description">
	<h2 class="shapelms-box__title"><?php esc_html_e( 'Description', 'shapelms' ); ?></h2>
	<div class="shapelms-prose"><?php the_content(); ?></div>
</section>
