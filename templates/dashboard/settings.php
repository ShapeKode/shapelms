<?php
/**
 * Dashboard: account settings.
 *
 * @var array $args { user }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_user   = $args['user'];
$shapelms_status = \ShapeLMS\Services\InstructorService::status( (int) $shapelms_user->ID );
?>
<h2><?php esc_html_e( 'Settings', 'shapelms' ); ?></h2>

<div class="shapelms-box shapelms-password" id="password">
	<h3><?php esc_html_e( 'Change password', 'shapelms' ); ?></h3>
	<p class="shapelms-muted"><?php esc_html_e( 'You stay signed in on this device. Every other device is signed out, and we email you that the password changed.', 'shapelms' ); ?></p>

	<form class="shapelms-password__form" data-shapelms-form="account/password" data-reset="1" data-success="<?php esc_attr_e( 'Your password was changed.', 'shapelms' ); ?>">
		<?php // Lets password managers file the new password under the right account; it has no name, so it is not sent. ?>
		<input type="text" class="shapelms-password__username" value="<?php echo esc_attr( $shapelms_user->user_login ); ?>" autocomplete="username" readonly hidden>

		<div class="shapelms-field">
			<label for="shapelms-current-password"><?php esc_html_e( 'Current password', 'shapelms' ); ?></label>
			<input id="shapelms-current-password" class="shapelms-input" type="password" name="current_password" required autocomplete="current-password">
		</div>
		<div class="shapelms-profile-form__grid">
			<div class="shapelms-field">
				<label for="shapelms-new-password"><?php esc_html_e( 'New password', 'shapelms' ); ?></label>
				<input id="shapelms-new-password" class="shapelms-input" type="password" name="new_password" required minlength="8" pattern="<?php echo esc_attr( \ShapeLMS\Frontend\Auth::PASSWORD_PATTERN ); ?>" title="<?php echo esc_attr( \ShapeLMS\Frontend\Auth::password_hint() ); ?>" aria-describedby="shapelms-new-password-hint" autocomplete="new-password">
			</div>
			<div class="shapelms-field">
				<label for="shapelms-confirm-password"><?php esc_html_e( 'Confirm new password', 'shapelms' ); ?></label>
				<input id="shapelms-confirm-password" class="shapelms-input" type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
			</div>
		</div>
		<p id="shapelms-new-password-hint" class="shapelms-muted shapelms-password__hint"><?php echo esc_html( \ShapeLMS\Frontend\Auth::password_hint() ); ?></p>

		<label class="shapelms-password__show">
			<input type="checkbox" data-shapelms-show-passwords>
			<?php esc_html_e( 'Show passwords', 'shapelms' ); ?>
		</label>

		<div class="shapelms-password__actions">
			<button type="submit" class="shapelms-btn shapelms-btn--primary"><?php esc_html_e( 'Change password', 'shapelms' ); ?></button>
			<a href="<?php echo esc_url( wp_logout_url( shapelms_lostpassword_url() ) ); ?>"><?php esc_html_e( 'Forgot your current password?', 'shapelms' ); ?></a>
		</div>
		<p data-shapelms-form-message aria-live="polite"></p>
	</form>
</div>

<div class="shapelms-box">
	<h3><?php esc_html_e( 'Account', 'shapelms' ); ?></h3>
	<p><?php esc_html_e( 'Change your email address in your WordPress profile.', 'shapelms' ); ?></p>
	<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>"><?php esc_html_e( 'Edit account', 'shapelms' ); ?></a>
</div>

<?php if ( shapelms_get_setting( 'instructor', 'allow_registration', true ) && ! current_user_can( \ShapeLMS\Core\Capabilities::EDIT_COURSES ) ) : ?>
	<div class="shapelms-box">
		<h3><?php esc_html_e( 'Become an instructor', 'shapelms' ); ?></h3>
		<?php if ( 'pending' === $shapelms_status ) : ?>
			<p class="shapelms-notice"><?php esc_html_e( 'Your application is waiting for approval.', 'shapelms' ); ?></p>
		<?php elseif ( 'blocked' === $shapelms_status ) : ?>
			<p class="shapelms-notice"><?php esc_html_e( 'Instructor access is not available for this account.', 'shapelms' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Share your knowledge by creating courses on this site.', 'shapelms' ); ?></p>
			<a class="shapelms-btn shapelms-btn--primary" href="<?php echo esc_url( \ShapeLMS\Core\Pages::get_url( 'instructor_register' ) ); ?>"><?php esc_html_e( 'Apply now', 'shapelms' ); ?></a>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="shapelms-box">
	<h3><?php esc_html_e( 'Your data', 'shapelms' ); ?></h3>
	<p><?php esc_html_e( 'You can request an export or deletion of your personal data from the site administrator.', 'shapelms' ); ?></p>
	<?php if ( get_option( 'wp_page_for_privacy_policy' ) ) : ?>
		<a href="<?php echo esc_url( (string) get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Privacy policy', 'shapelms' ); ?></a>
	<?php endif; ?>
</div>
