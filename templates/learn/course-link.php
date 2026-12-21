<?php
/**
 * Learn page: link back to the course page.
 *
 * Override: theme/shapelms/learn/course-link.php
 *
 * @var array $args { context: see shapelms_learn_context() }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context = isset( $args['context'] ) ? (array) $args['context'] : shapelms_learn_context();
?>
<a class="shapelms-learn__course" href="<?php echo esc_url( (string) get_permalink( $shapelms_context['course_id'] ) ); ?>">
	<span class="shapelms-learn__back" aria-hidden="true">&larr;</span>
	<?php echo esc_html( get_the_title( $shapelms_context['course_id'] ) ); ?>
</a>
