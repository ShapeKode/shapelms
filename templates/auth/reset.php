<?php
/**
 * Reset password form (from the email link).
 *
 * @var array $args { attempt, valid }
 *
 * Hooks (each gets $args): shapelms_before_reset_password_form, shapelms_reset_password_form_start (first in the
 * form), shapelms_reset_password_form (after the fields, for extra fields or a captcha),
 * shapelms_reset_password_form_end (after the button) and shapelms_after_reset_password_form.
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_attempt = $args['attempt'];
?>
<div class="shapelms-auth">
	<h1 class="shapelms-auth__title"><?php esc_html_e( 'Set a new password', 'shapelms' ); ?></h1>

	<div class="shapelms-auth__card">
		<?php if ( ! $args['valid'] ) : ?>
			<p class="shapelms-notice shapelms-notice--error"><?php esc_html_e( 'This reset link is invalid or has expired.', 'shapelms' ); ?></p>
			<a class="shapelms-btn shapelms-btn--auth shapelms-btn--block" href="<?php echo esc_url( shapelms_lostpassword_url() ); ?>"><?php esc_html_e( 'Request a new link', 'shapelms' ); ?></a>
		<?php else : ?>
			<?php if ( ! empty( $shapelms_attempt['errors'] ) ) : ?>
				<div class="shapelms-notice shapelms-notice--error" role="alert">
					<?php foreach ( $shapelms_attempt['errors'] as $shapelms_error ) : ?>
						<p><?php echo esc_html( $shapelms_error ); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php do_action( 'shapelms_before_reset_password_form', $args ); ?>

			<form method="post" action="<?php echo esc_url( \ShapeLMS\Frontend\Auth::reset_step_url() ); ?>" class="shapelms-auth__form">
				<?php wp_nonce_field( 'shapelms_resetpass', 'shapelms_nonce' ); ?>
				<input type="hidden" name="shapelms_resetpass" value="1">

				<?php do_action( 'shapelms_reset_password_form_start', $args ); ?>

				<div class="shapelms-field">
					<label for="shapelms-reset-pass1"><?php esc_html_e( 'New password', 'shapelms' ); ?></label>
					<input id="shapelms-reset-pass1" class="shapelms-input" type="password" name="pass1" required minlength="8" pattern="<?php echo esc_attr( \ShapeLMS\Frontend\Auth::PASSWORD_PATTERN ); ?>" title="<?php echo esc_attr( \ShapeLMS\Frontend\Auth::password_hint() ); ?>" aria-describedby="shapelms-reset-pass1-hint" autocomplete="new-password" autofocus>
					<small id="shapelms-reset-pass1-hint" class="shapelms-muted"><?php echo esc_html( \ShapeLMS\Frontend\Auth::password_hint() ); ?></small>
				</div>
				<div class="shapelms-field">
					<label for="shapelms-reset-pass2"><?php esc_html_e( 'Confirm new password', 'shapelms' ); ?></label>
					<input id="shapelms-reset-pass2" class="shapelms-input" type="password" name="pass2" required minlength="8" autocomplete="new-password">
				</div>

				<?php do_action( 'shapelms_reset_password_form', $args ); ?>

				<button type="submit" class="shapelms-btn shapelms-btn--auth shapelms-btn--block"><?php esc_html_e( 'Save password', 'shapelms' ); ?></button>

				<?php do_action( 'shapelms_reset_password_form_end', $args ); ?>
			</form>

			<?php do_action( 'shapelms_after_reset_password_form', $args ); ?>
		<?php endif; ?>
	</div>

	<p class="shapelms-auth__switch"><a href="<?php echo esc_url( shapelms_login_url() ); ?>"><?php esc_html_e( 'Back to sign in', 'shapelms' ); ?></a></p>
</div>
