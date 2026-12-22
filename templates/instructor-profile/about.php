<?php
/**
 * Instructor profile: the bio.
 *
 * Override: theme/shapelms/instructor-profile/about.php
 *
 * @var array $args { context: user, profile, stats, courses, paged, member_since }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_profile = (array) $args['context']['profile'];

if ( empty( $shapelms_profile['bio'] ) ) {
	return;
}
?>
<section class="shapelms-iprofile__section shapelms-iprofile__about">
	<h2 class="shapelms-iprofile__title"><?php esc_html_e( 'About', 'shapelms' ); ?></h2>
	<div class="shapelms-prose"><?php echo wp_kses_post( wpautop( $shapelms_profile['bio'] ) ); ?></div>
</section>
