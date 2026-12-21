<?php
/**
 * Single course: rating, students, lessons, duration, level and last update.
 *
 * Override: theme/shapelms/single-course/facts.php
 *
 * @var array $args { course_id, course }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_course    = isset( $args['course'] ) ? (array) $args['course'] : array();
$shapelms_level_map = array(
	'all'          => __( 'All levels', 'shapelms' ),
	'beginner'     => __( 'Beginner', 'shapelms' ),
	'intermediate' => __( 'Intermediate', 'shapelms' ),
	'advanced'     => __( 'Advanced', 'shapelms' ),
);
?>
<ul class="shapelms-course__facts">
	<?php if ( $shapelms_course['rating']['count'] > 0 ) : ?>
		<li class="shapelms-rating">
			<span class="shapelms-rating__star">★</span>
			<strong><?php echo esc_html( number_format_i18n( $shapelms_course['rating']['average'], 1 ) ); ?></strong>
			<small>(<?php echo esc_html( sprintf( /* translators: %d: reviews */ _n( '%d review', '%d reviews', $shapelms_course['rating']['count'], 'shapelms' ), $shapelms_course['rating']['count'] ) ); ?>)</small>
		</li>
	<?php endif; ?>
	<li class="shapelms-course__fact--students"><?php echo esc_html( sprintf( /* translators: %d: students */ _n( '%d student', '%d students', $shapelms_course['students'], 'shapelms' ), $shapelms_course['students'] ) ); ?></li>
	<li class="shapelms-course__fact--lessons"><?php echo esc_html( sprintf( /* translators: %d: lessons */ _n( '%d lesson', '%d lessons', $shapelms_course['lessons'], 'shapelms' ), $shapelms_course['lessons'] ) ); ?></li>
	<?php if ( $shapelms_course['duration'] ) : ?>
		<li class="shapelms-course__fact--duration"><?php echo esc_html( shapelms_format_duration( $shapelms_course['duration'] ) ); ?></li>
	<?php endif; ?>
	<li class="shapelms-course__fact--level"><?php echo esc_html( isset( $shapelms_level_map[ $shapelms_course['level'] ] ) ? $shapelms_level_map[ $shapelms_course['level'] ] : $shapelms_level_map['all'] ); ?></li>
	<li class="shapelms-course__fact--updated"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Updated %s', 'shapelms' ), get_the_modified_date() ) ); ?></li>
</ul>
