<?php
/**
 * Single course: requirements and prerequisite courses.
 *
 * Override: theme/shapelms/single-course/requirements.php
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

if ( empty( $shapelms_course['requirements'] ) && empty( $shapelms_course['prerequisites'] ) ) {
	return;
}
?>
<section class="shapelms-box">
	<h2 class="shapelms-box__title"><?php esc_html_e( 'Requirements', 'shapelms' ); ?></h2>
	<ul class="shapelms-list">
		<?php foreach ( (array) $shapelms_course['prerequisites'] as $shapelms_pre ) : ?>
			<li class="shapelms-course__prerequisite">
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: %s: linked course title */
						__( 'Complete the course %s first', 'shapelms' ),
						'<a href="' . esc_url( $shapelms_pre['url'] ) . '">' . esc_html( $shapelms_pre['title'] ) . '</a>'
					)
				);
				?>
			</li>
		<?php endforeach; ?>
		<?php foreach ( (array) $shapelms_course['requirements'] as $shapelms_item ) : ?>
			<li><?php echo esc_html( $shapelms_item ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>
