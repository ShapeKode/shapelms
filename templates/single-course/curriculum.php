<?php
/**
 * Single course: course content (curriculum) box.
 *
 * Override: theme/shapelms/single-course/curriculum.php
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
<section class="shapelms-box" id="curriculum">
	<h2 class="shapelms-box__title"><?php esc_html_e( 'Course content', 'shapelms' ); ?></h2>
	<p class="shapelms-muted">
		<?php
		echo esc_html(
			implode(
				' • ',
				array(
					/* translators: %d: sections */
					sprintf( _n( '%d section', '%d sections', $shapelms_course['topics'], 'shapelms' ), $shapelms_course['topics'] ),
					/* translators: %d: lessons */
					sprintf( _n( '%d lesson', '%d lessons', $shapelms_course['lessons'], 'shapelms' ), $shapelms_course['lessons'] ),
					/* translators: %d: quizzes */
					sprintf( _n( '%d quiz', '%d quizzes', $shapelms_course['quizzes'], 'shapelms' ), $shapelms_course['quizzes'] ),
				)
			)
		);
		?>
	</p>
	<?php shapelms_get_template( 'parts/curriculum.php', array( 'course' => $shapelms_course ) ); ?>
</section>
