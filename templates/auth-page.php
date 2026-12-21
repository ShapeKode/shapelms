<?php
/**
 * Standalone Sign in / Sign up page (no theme header or footer).
 *
 * The page is built from hooked sections (see includes/template-functions.php):
 *
 *     shapelms_auth_page_header   logo 10
 *     shapelms_auth_page_content  sign in / sign up form 10
 *     shapelms_auth_page_footer   "Back to {site}" link 10
 *
 * The forms themselves are auth/login.php, register.php, lost-password.php and reset.php, each
 * with shapelms_before_{form}_form, shapelms_{form}_form_start, shapelms_{form}_form,
 * shapelms_{form}_form_end and shapelms_after_{form}_form hooks.
 *
 * Override: theme/shapelms/auth-page.php
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Core\Pages;

the_post();

$shapelms_view = Pages::is_page( 'register' ) ? 'register' : 'login';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'shapelms-auth-body' ); ?>>
<?php wp_body_open(); ?>
<div class="shapelms shapelms-auth-page__wrap" <?php \ShapeLMS\Frontend\Frontend::print_data_attributes(); ?>>
	<?php
	/**
	 * Top of the Sign in / Sign up page (logo).
	 *
	 * @param string $view login|register.
	 */
	do_action( 'shapelms_auth_page_header', $shapelms_view );

	/**
	 * Main area of the Sign in / Sign up page (the form).
	 *
	 * @param string $view login|register.
	 */
	do_action( 'shapelms_auth_page_content', $shapelms_view );

	/**
	 * Bottom of the Sign in / Sign up page ("Back to" link).
	 *
	 * @param string $view login|register.
	 */
	do_action( 'shapelms_auth_page_footer', $shapelms_view );
	?>
</div>
<?php wp_footer(); ?>
</body>
</html>
