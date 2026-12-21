<?php
/**
 * Single course: "Who this course is for" box.
 *
 * Override: theme/shapelms/single-course/audience.php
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

if ( empty( $shapelms_course['audience'] ) ) {
	return;
}
?>
<section class="shapelms-box">
	<h2 class="shapelms-box__title"><?php esc_html_e( 'Who this course is for', 'shapelms' ); ?></h2>
	<ul class="shapelms-list">
		<?php foreach ( $shapelms_course['audience'] as $shapelms_item ) : ?>
			<li><?php echo esc_html( $shapelms_item ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>
