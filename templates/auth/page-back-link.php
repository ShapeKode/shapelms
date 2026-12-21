<?php
/**
 * Sign in / Sign up page: "Back to {site}" link under the form.
 *
 * Override: theme/shapelms/auth/page-back-link.php
 *
 * @var array $args { view: login|register }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="shapelms-auth-page__back"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">&larr; <?php echo esc_html( sprintf( /* translators: %s: site name */ __( 'Back to %s', 'shapelms' ), get_bloginfo( 'name' ) ) ); ?></a></p>
