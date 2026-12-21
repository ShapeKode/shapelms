<?php
/**
 * Single course: instructor avatars in the hero.
 *
 * Override: theme/shapelms/single-course/instructor-chips.php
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

if ( empty( $shapelms_course['instructors'] ) ) {
	return;
}
?>
<div class="shapelms-course__instructors">
	<?php foreach ( $shapelms_course['instructors'] as $shapelms_instructor ) : ?>
		<?php
		if ( ! $shapelms_instructor ) {
			continue;
		}
		?>
		<a class="shapelms-avatar-chip" href="<?php echo esc_url( $shapelms_instructor['url'] ); ?>">
			<img src="<?php echo esc_url( $shapelms_instructor['avatar'] ); ?>" alt="" width="32" height="32">
			<span><?php echo esc_html( $shapelms_instructor['name'] ); ?></span>
		</a>
	<?php endforeach; ?>
</div>
