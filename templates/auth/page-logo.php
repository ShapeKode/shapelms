<?php
/**
 * Sign in / Sign up page: site logo (or the site name) linking to the home page.
 *
 * Override: theme/shapelms/auth/page-logo.php
 *
 * @var array $args { view: login|register }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_logo_id = (int) get_theme_mod( 'custom_logo' );
?>
<a class="shapelms-auth-page__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
	<?php if ( $shapelms_logo_id ) : ?>
		<?php echo wp_kses_post( wp_get_attachment_image( $shapelms_logo_id, 'medium', false, array( 'alt' => get_bloginfo( 'name' ) ) ) ); ?>
	<?php else : ?>
		<?php bloginfo( 'name' ); ?>
	<?php endif; ?>
</a>
