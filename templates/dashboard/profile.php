<?php
/**
 * Dashboard: profile.
 *
 * @var array $args { user }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_user    = $args['user'];
$shapelms_profile = \ShapeLMS\Services\InstructorService::public_profile( $shapelms_user->ID );
$shapelms_account = \ShapeLMS\Services\ProfileService::account( $shapelms_user->ID );
$shapelms_social  = $shapelms_profile ? $shapelms_profile['social'] : array();
$shapelms_avatar  = get_avatar_url( $shapelms_user->ID, array( 'size' => 240 ) );
$shapelms_max     = size_format( \ShapeLMS\Services\ProfileService::max_photo_size() );
?>
<div class="shapelms-dashboard__head">
	<h2><?php esc_html_e( 'Profile', 'shapelms' ); ?></h2>
	<?php if ( \ShapeLMS\Services\InstructorService::has_public_profile( $shapelms_user->ID ) ) : ?>
		<a class="shapelms-btn shapelms-btn--secondary shapelms-btn--sm" href="<?php echo esc_url( get_author_posts_url( $shapelms_user->ID ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View public profile', 'shapelms' ); ?></a>
	<?php endif; ?>
</div>

<div class="shapelms-profile-photos" data-shapelms-profile-photos>
	<div class="shapelms-profile-photos__cover<?php echo $shapelms_account['cover'] ? ' has-photo' : ''; ?>" data-photo-preview="cover"<?php echo $shapelms_account['cover'] ? ' style="background-image:url(' . esc_url( $shapelms_account['cover'] ) . ')"' : ''; ?>>
		<div class="shapelms-profile-photos__actions">
			<label class="shapelms-btn shapelms-btn--secondary shapelms-btn--sm">
				<?php esc_html_e( 'Upload cover photo', 'shapelms' ); ?>
				<input type="file" accept="image/jpeg,image/png,image/gif,image/webp" data-photo-upload="cover" hidden>
			</label>
			<button type="button" class="shapelms-btn shapelms-btn--secondary shapelms-btn--sm" data-photo-remove="cover"<?php echo $shapelms_account['cover_id'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'shapelms' ); ?></button>
		</div>
	</div>
	<div class="shapelms-profile-photos__avatar">
		<img src="<?php echo esc_url( $shapelms_avatar ); ?>" alt="" width="120" height="120" data-photo-preview="avatar">
		<div class="shapelms-profile-photos__avatar-actions">
			<label class="shapelms-btn shapelms-btn--secondary shapelms-btn--sm">
				<?php esc_html_e( 'Change photo', 'shapelms' ); ?>
				<input type="file" accept="image/jpeg,image/png,image/gif,image/webp" data-photo-upload="avatar" hidden>
			</label>
			<button type="button" class="shapelms-btn shapelms-btn--secondary shapelms-btn--sm" data-photo-remove="avatar"<?php echo $shapelms_account['avatar_id'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'shapelms' ); ?></button>
		</div>
	</div>
	<p class="shapelms-muted shapelms-profile-photos__hint">
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: largest file size, such as 2 MB */
				__( 'Profile photo: 400×400 px. Cover photo: 1200×450 px. JPG, PNG, GIF or WebP, up to %s.', 'shapelms' ),
				$shapelms_max
			)
		);
		?>
	</p>
	<p data-photo-message aria-live="polite"></p>
</div>

<form data-shapelms-form="instructors/me" data-success="<?php esc_attr_e( 'Profile saved.', 'shapelms' ); ?>">
	<h3 class="shapelms-profile-form__title"><?php esc_html_e( 'Personal details', 'shapelms' ); ?></h3>
	<div class="shapelms-profile-form__grid">
		<div class="shapelms-field">
			<label for="shapelms-first-name"><?php esc_html_e( 'First name', 'shapelms' ); ?></label>
			<input id="shapelms-first-name" class="shapelms-input" type="text" name="first_name" maxlength="60" autocomplete="given-name" value="<?php echo esc_attr( $shapelms_account['first_name'] ); ?>">
		</div>
		<div class="shapelms-field">
			<label for="shapelms-last-name"><?php esc_html_e( 'Last name', 'shapelms' ); ?></label>
			<input id="shapelms-last-name" class="shapelms-input" type="text" name="last_name" maxlength="60" autocomplete="family-name" value="<?php echo esc_attr( $shapelms_account['last_name'] ); ?>">
		</div>
		<div class="shapelms-field">
			<label for="shapelms-display-name"><?php esc_html_e( 'Display name publicly as', 'shapelms' ); ?></label>
			<select id="shapelms-display-name" class="shapelms-select" name="display_name" data-display-name="<?php echo esc_attr( (string) wp_json_encode( array_values( array_unique( array_filter( array( $shapelms_user->display_name, $shapelms_user->nickname, $shapelms_user->user_login ), 'strlen' ) ) ) ) ); ?>">
				<?php foreach ( $shapelms_account['display_name_options'] as $shapelms_option ) : ?>
					<option value="<?php echo esc_attr( $shapelms_option ); ?>" <?php selected( $shapelms_option, $shapelms_account['display_name'] ); ?>><?php echo esc_html( $shapelms_option ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="shapelms-field">
			<label for="shapelms-phone"><?php esc_html_e( 'Phone number', 'shapelms' ); ?></label>
			<input id="shapelms-phone" class="shapelms-input" type="tel" name="phone" maxlength="30" autocomplete="tel" value="<?php echo esc_attr( $shapelms_account['phone'] ); ?>">
			<p class="shapelms-muted"><?php esc_html_e( 'Only you and site managers can see it.', 'shapelms' ); ?></p>
		</div>
		<div class="shapelms-field">
			<label for="shapelms-username"><?php esc_html_e( 'Username', 'shapelms' ); ?></label>
			<input id="shapelms-username" class="shapelms-input" type="text" value="<?php echo esc_attr( $shapelms_user->user_login ); ?>" disabled>
		</div>
		<div class="shapelms-field">
			<label for="shapelms-email"><?php esc_html_e( 'Email', 'shapelms' ); ?></label>
			<input id="shapelms-email" class="shapelms-input" type="email" value="<?php echo esc_attr( $shapelms_user->user_email ); ?>" disabled>
		</div>
	</div>
	<p class="shapelms-muted"><?php echo wp_kses_post( sprintf( /* translators: 1: WordPress profile link, 2: dashboard settings link */ __( 'Change your email in your <a href="%1$s">WordPress profile</a> and your password in <a href="%2$s">Settings</a>.', 'shapelms' ), esc_url( admin_url( 'profile.php' ) ), esc_url( \ShapeLMS\Frontend\Dashboard::url( 'settings' ) . '#password' ) ) ); ?></p>

	<h3 class="shapelms-profile-form__title"><?php esc_html_e( 'Public profile', 'shapelms' ); ?></h3>
	<div class="shapelms-field">
		<label for="shapelms-headline"><?php esc_html_e( 'Headline', 'shapelms' ); ?></label>
		<input id="shapelms-headline" class="shapelms-input" type="text" name="headline" maxlength="120" value="<?php echo esc_attr( $shapelms_profile ? $shapelms_profile['headline'] : '' ); ?>" placeholder="<?php esc_attr_e( 'e.g. Front-end developer & teacher', 'shapelms' ); ?>">
	</div>
	<div class="shapelms-field">
		<label for="shapelms-bio"><?php esc_html_e( 'Bio', 'shapelms' ); ?></label>
		<textarea id="shapelms-bio" class="shapelms-textarea" name="bio" maxlength="3000" rows="6"><?php echo esc_textarea( $shapelms_profile ? $shapelms_profile['bio'] : '' ); ?></textarea>
		<p class="shapelms-muted"><?php esc_html_e( 'Shown with your name on the courses you teach.', 'shapelms' ); ?></p>
	</div>

	<h3 class="shapelms-profile-form__title"><?php esc_html_e( 'Social links', 'shapelms' ); ?></h3>
	<div class="shapelms-profile-form__grid">
		<?php foreach ( \ShapeLMS\Services\InstructorService::social_networks() as $shapelms_key => $shapelms_label ) : ?>
			<div class="shapelms-field">
				<label for="shapelms-social-<?php echo esc_attr( $shapelms_key ); ?>"><?php echo esc_html( $shapelms_label ); ?></label>
				<input id="shapelms-social-<?php echo esc_attr( $shapelms_key ); ?>" class="shapelms-input" type="url" name="social[<?php echo esc_attr( $shapelms_key ); ?>]" value="<?php echo esc_attr( isset( $shapelms_social[ $shapelms_key ] ) ? $shapelms_social[ $shapelms_key ] : '' ); ?>" placeholder="https://">
			</div>
		<?php endforeach; ?>
	</div>

	<button type="submit" class="shapelms-btn shapelms-btn--primary"><?php esc_html_e( 'Save profile', 'shapelms' ); ?></button>
	<p data-shapelms-form-message aria-live="polite"></p>
</form>
