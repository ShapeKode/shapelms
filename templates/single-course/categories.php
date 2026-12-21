<?php
/**
 * Single course: category links above the title.
 *
 * Override: theme/shapelms/single-course/categories.php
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

if ( empty( $shapelms_course['categories'] ) ) {
	return;
}
?>
<div class="shapelms-course__cats">
	<?php foreach ( $shapelms_course['categories'] as $shapelms_cat ) : ?>
		<a href="<?php echo esc_url( $shapelms_cat['url'] ); ?>"><?php echo esc_html( $shapelms_cat['name'] ); ?></a>
	<?php endforeach; ?>
</div>
