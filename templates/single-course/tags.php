<?php
/**
 * Single course: tag links below the description.
 *
 * Override: theme/shapelms/single-course/tags.php
 *
 * @var array $args { course_id, course }
 *
 * @package ShapeLMS
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_course = isset( $args['course'] ) ? (array) $args['course'] : array();

if ( empty( $shapelms_course['tags'] ) ) {
	return;
}
?>
<section class="shapelms-box shapelms-course__tags">
	<h2 class="shapelms-box__title"><?php esc_html_e( 'Tags', 'shapelms' ); ?></h2>
	<ul class="shapelms-course__tag-list">
		<?php foreach ( $shapelms_course['tags'] as $shapelms_tag ) : ?>
			<li><a href="<?php echo esc_url( $shapelms_tag['url'] ); ?>" rel="tag"><?php echo esc_html( $shapelms_tag['name'] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</section>
