<?php
/**
 * Single course: short description under the title.
 *
 * Override: theme/shapelms/single-course/excerpt.php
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

if ( empty( $shapelms_course['excerpt'] ) ) {
	return;
}
?>
<p class="shapelms-course__excerpt"><?php echo esc_html( $shapelms_course['excerpt'] ); ?></p>
