<?php
/**
 * Single course: description (the course content).
 *
 * Override: theme/shapelms/single-course/description.php
 *
 * @var array $args { course_id, course }
 *
 * @package ShapeLMS
 * @version 1.0.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_course = isset( $args['course'] ) ? (array) $args['course'] : array();

if ( ! get_the_content() ) {
	return;
}

// A long description folds behind a Show more button (frontend.js measures it).
$shapelms_fold = (bool) shapelms_get_setting( 'course', 'description_show_more', true );
?>
<section class="shapelms-box shapelms-course__description">
	<h2 class="shapelms-box__title"><?php esc_html_e( 'Description', 'shapelms' ); ?></h2>
	<?php if ( $shapelms_fold ) : ?>
		<div class="shapelms-show-more" data-shapelms-show-more>
			<div class="shapelms-prose shapelms-show-more__body" id="shapelms-course-description" data-shapelms-show-more-body><?php the_content(); ?></div>
			<button type="button" class="shapelms-show-more__toggle" aria-controls="shapelms-course-description" aria-expanded="false" data-show-less-text="<?php esc_attr_e( 'Show less', 'shapelms' ); ?>" hidden><?php esc_html_e( 'Show more', 'shapelms' ); ?></button>
		</div>
	<?php else : ?>
		<div class="shapelms-prose"><?php the_content(); ?></div>
	<?php endif; ?>
</section>
