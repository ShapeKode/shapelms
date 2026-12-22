<?php
/**
 * Instructor profile: courses, students and rating totals.
 *
 * Override: theme/shapelms/instructor-profile/stats.php
 *
 * @var array $args { context: user, profile, stats, courses, paged, member_since }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_stats = (array) $args['context']['stats'];
$shapelms_tiles = array(
	array(
		'value' => number_format_i18n( (int) $shapelms_stats['courses'] ),
		'label' => _n( 'Course', 'Courses', (int) $shapelms_stats['courses'], 'shapelms' ),
	),
	array(
		'value' => number_format_i18n( (int) $shapelms_stats['students'] ),
		'label' => _n( 'Student', 'Students', (int) $shapelms_stats['students'], 'shapelms' ),
	),
);

if ( (int) $shapelms_stats['reviews'] > 0 ) {
	$shapelms_tiles[] = array(
		'value' => number_format_i18n( (float) $shapelms_stats['rating'], 1 ),
		'label' => __( 'Average rating', 'shapelms' ),
		'star'  => true,
	);
	$shapelms_tiles[] = array(
		'value' => number_format_i18n( (int) $shapelms_stats['reviews'] ),
		'label' => _n( 'Review', 'Reviews', (int) $shapelms_stats['reviews'], 'shapelms' ),
	);
}
?>
<ul class="shapelms-iprofile__stats">
	<?php foreach ( $shapelms_tiles as $shapelms_tile ) : ?>
		<li class="shapelms-iprofile__stat">
			<strong>
				<?php if ( ! empty( $shapelms_tile['star'] ) ) : ?>
					<span class="shapelms-iprofile__star" aria-hidden="true">★</span>
				<?php endif; ?>
				<?php echo esc_html( $shapelms_tile['value'] ); ?>
			</strong>
			<span><?php echo esc_html( $shapelms_tile['label'] ); ?></span>
		</li>
	<?php endforeach; ?>
</ul>
