<?php
/**
 * Single course: "What you'll learn" box.
 *
 * Override: theme/shapelms/single-course/outcomes.php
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

if ( empty( $shapelms_course['outcomes'] ) ) {
	return;
}
?>
<section class="shapelms-box">
	<h2 class="shapelms-box__title"><?php esc_html_e( "What you'll learn", 'shapelms' ); ?></h2>
	<ul class="shapelms-checklist">
		<?php foreach ( $shapelms_course['outcomes'] as $shapelms_item ) : ?>
			<li><?php echo esc_html( $shapelms_item ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>
