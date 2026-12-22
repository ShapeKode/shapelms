<?php
/**
 * Instructor profile: cover photo, profile photo, name, headline and social links.
 *
 * Override: theme/shapelms/instructor-profile/hero.php
 *
 * @var array $args { context: user, profile, stats, courses, paged, member_since }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context  = (array) $args['context'];
$shapelms_profile  = (array) $shapelms_context['profile'];
$shapelms_user     = $shapelms_context['user'];
$shapelms_networks = \ShapeLMS\Services\InstructorService::social_networks();
?>
<header class="shapelms-iprofile__hero">
	<div class="shapelms-iprofile__cover<?php echo ! empty( $shapelms_profile['cover'] ) ? ' has-photo' : ''; ?>"<?php echo ! empty( $shapelms_profile['cover'] ) ? ' style="background-image:url(' . esc_url( $shapelms_profile['cover'] ) . ')"' : ''; ?>></div>
	<div class="shapelms-iprofile__identity">
		<img class="shapelms-iprofile__avatar" src="<?php echo esc_url( get_avatar_url( $shapelms_user->ID, array( 'size' => 320 ) ) ); ?>" alt="<?php echo esc_attr( $shapelms_profile['name'] ); ?>" width="148" height="148">
		<div class="shapelms-iprofile__who">
			<h1 class="shapelms-iprofile__name"><?php echo esc_html( $shapelms_profile['name'] ); ?></h1>
			<?php if ( ! empty( $shapelms_profile['headline'] ) ) : ?>
				<p class="shapelms-iprofile__headline"><?php echo esc_html( $shapelms_profile['headline'] ); ?></p>
			<?php endif; ?>
			<p class="shapelms-iprofile__since">
				<?php
				/* translators: %s: date the user joined */
				echo esc_html( sprintf( __( 'Teaching here since %s', 'shapelms' ), $shapelms_context['member_since'] ) );
				?>
			</p>
		</div>
		<?php if ( ! empty( $shapelms_profile['social'] ) ) : ?>
			<ul class="shapelms-iprofile__links" aria-label="<?php esc_attr_e( 'Links', 'shapelms' ); ?>">
				<?php foreach ( $shapelms_profile['social'] as $shapelms_network => $shapelms_link ) : ?>
					<li>
						<a class="shapelms-iprofile__link shapelms-iprofile__link--<?php echo esc_attr( $shapelms_network ); ?>" href="<?php echo esc_url( $shapelms_link ); ?>" target="_blank" rel="noopener nofollow me"><?php echo esc_html( isset( $shapelms_networks[ $shapelms_network ] ) ? $shapelms_networks[ $shapelms_network ] : $shapelms_network ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</header>
