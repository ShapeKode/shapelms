<?php
/**
 * Checkout page (rendered by the shapelms/checkout block).
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Modules\Checkout\Module as Checkout;

$shapelms_registry = shapelms()->get( \ShapeLMS\Core\Modules\ModuleRegistry::class );

if ( ! $shapelms_registry->is_active( 'checkout' ) || ! Checkout::is_active_engine() ) {
	echo '<p class="shapelms-notice">' . esc_html__( 'Checkout is not available.', 'shapelms' ) . '</p>';
	return;
}

$shapelms_checkout = $shapelms_registry->get( 'checkout' );

if ( shapelms_has_query_arg( 'order' ) ) {
	$shapelms_viewed = Checkout::viewed_order();

	if ( ! $shapelms_viewed ) {
		echo '<p class="shapelms-notice">' . esc_html__( 'Order not found. Please log in with the account that placed it.', 'shapelms' ) . '</p>';
		return;
	}

	shapelms_get_template(
		'checkout-receipt.php',
		array(
			'order'   => $shapelms_viewed,
			'gateway' => $shapelms_checkout->gateway( (string) $shapelms_viewed->gateway ),
		)
	);
	return;
}

$shapelms_courses  = Checkout::requested_courses();
$shapelms_gateways = $shapelms_checkout->enabled_gateways();
$shapelms_total    = 0.0;
$shapelms_ids      = array();

foreach ( $shapelms_courses as $shapelms_course ) {
	if ( ! $shapelms_course['already_enrolled'] && ! $shapelms_course['pricing']['is_free'] ) {
		$shapelms_total += $shapelms_course['pricing']['current'];
		$shapelms_ids[]  = $shapelms_course['id'];
	}
}

// Tax for the saved billing country, so the first total shown is the one to pay.
$shapelms_saved = is_user_logged_in() ? Checkout::billing_defaults( get_current_user_id() ) : array();
$shapelms_lines = array();

if ( $shapelms_ids && is_user_logged_in() ) {
	$shapelms_quote = shapelms()->get( \ShapeLMS\Services\OrderService::class )->quote(
		get_current_user_id(),
		$shapelms_ids,
		array(
			'country' => $shapelms_saved['country'] ?? '',
			'state'   => $shapelms_saved['state'] ?? '',
		)
	);

	if ( ! is_wp_error( $shapelms_quote ) ) {
		$shapelms_total = (float) $shapelms_quote['total'];
		$shapelms_lines = \ShapeLMS\Services\OrderService::summary_lines( (object) $shapelms_quote );
	}
}

$shapelms_data_values = \ShapeLMS\Frontend\Frontend::data_values(
	array_merge(
		$shapelms_checkout->client_data(),
		array(
			'course-ids'   => implode( ',', $shapelms_ids ),
			'total'        => number_format( $shapelms_total, 2, '.', '' ),
			'currency'     => \ShapeLMS\Services\CurrencyService::code(),
			'amount-minor' => isset( $shapelms_gateways['stripe'] ) ? (string) $shapelms_gateways['stripe']->minor( $shapelms_total, \ShapeLMS\Services\CurrencyService::code() ) : '',
		)
	)
);
?>
<div class="shapelms-checkout" id="shapelms-checkout" <?php \ShapeLMS\Frontend\Frontend::print_data_attributes( $shapelms_data_values ); ?>>
	<div class="shapelms-checkout__main">
		<h1><?php esc_html_e( 'Checkout', 'shapelms' ); ?></h1>

		<?php if ( ! $shapelms_courses ) : ?>
			<p class="shapelms-notice"><?php esc_html_e( 'No course selected.', 'shapelms' ); ?> <a href="<?php echo esc_url( get_post_type_archive_link( \ShapeLMS\Content\PostTypes::COURSE ) ); ?>"><?php esc_html_e( 'Browse courses', 'shapelms' ); ?></a></p>
		<?php elseif ( ! is_user_logged_in() ) : ?>
			<p class="shapelms-notice"><?php esc_html_e( 'Please log in or create an account to continue.', 'shapelms' ); ?></p>
			<div class="shapelms-checkout__auth">
				<a class="shapelms-btn shapelms-btn--primary" href="<?php echo esc_url( shapelms_login_url( (string) get_permalink() . '?course=' . implode( ',', wp_list_pluck( $shapelms_courses, 'id' ) ) ) ); ?>"><?php esc_html_e( 'Log in', 'shapelms' ); ?></a>
				<?php if ( \ShapeLMS\Frontend\Auth::is_open() ) : ?>
					<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( shapelms_register_url( (string) get_permalink() . '?course=' . implode( ',', wp_list_pluck( $shapelms_courses, 'id' ) ) ) ); ?>"><?php esc_html_e( 'Create account', 'shapelms' ); ?></a>
				<?php endif; ?>
			</div>
		<?php elseif ( ! $shapelms_ids ) : ?>
			<p class="shapelms-notice shapelms-notice--success"><?php esc_html_e( 'You already have access to these courses.', 'shapelms' ); ?></p>
			<a class="shapelms-btn shapelms-btn--primary" href="<?php echo esc_url( $shapelms_courses[0]['url'] ); ?>"><?php esc_html_e( 'Go to course', 'shapelms' ); ?></a>
		<?php elseif ( ! $shapelms_gateways ) : ?>
			<p class="shapelms-notice"><?php esc_html_e( 'No payment method is configured yet. Please contact the site owner.', 'shapelms' ); ?></p>
		<?php else : ?>
			<form class="shapelms-billing" data-shapelms-billing>
				<h2><?php esc_html_e( 'Billing details', 'shapelms' ); ?></h2>
				<div class="shapelms-billing__fields">
					<?php foreach ( Checkout::billing_fields() as $shapelms_key => $shapelms_label ) : ?>
						<div class="shapelms-field">
							<label for="<?php echo esc_attr( 'shapelms-billing-' . $shapelms_key ); ?>"><?php echo esc_html( $shapelms_label ); ?></label>
							<?php if ( 'country' === $shapelms_key ) : ?>
								<select class="shapelms-input" required id="shapelms-billing-country" name="country">
									<option value=""><?php esc_html_e( 'Choose a country', 'shapelms' ); ?></option>
									<?php foreach ( \ShapeLMS\Services\Countries::all() as $shapelms_code => $shapelms_country ) : ?>
										<option value="<?php echo esc_attr( $shapelms_code ); ?>" <?php selected( $shapelms_saved['country'] ?? '', $shapelms_code ); ?>><?php echo esc_html( $shapelms_country ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<input class="shapelms-input" required id="<?php echo esc_attr( 'shapelms-billing-' . $shapelms_key ); ?>" name="<?php echo esc_attr( $shapelms_key ); ?>" type="<?php echo 'email' === $shapelms_key ? 'email' : 'text'; ?>" value="<?php echo esc_attr( (string) ( $shapelms_saved[ $shapelms_key ] ?? '' ) ); ?>">
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
				<?php if ( Checkout::terms_page() ) : ?>
					<label class="shapelms-billing__terms">
						<input type="checkbox" name="terms" required>
						<span>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: link to the terms page */
									esc_html__( 'I have read and accept the %s.', 'shapelms' ),
									'<a href="' . esc_url( (string) get_permalink( Checkout::terms_page() ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( Checkout::terms_page() ) ) . '</a>'
								),
								array(
									'a' => array(
										'href'   => true,
										'target' => true,
										'rel'    => true,
									),
								)
							);
							?>
						</span>
					</label>
				<?php endif; ?>
			</form>

			<h2><?php esc_html_e( 'Payment method', 'shapelms' ); ?></h2>
			<div class="shapelms-gateways" role="radiogroup">
				<?php $shapelms_first = true; ?>
				<?php foreach ( $shapelms_gateways as $shapelms_gateway ) : ?>
					<label class="shapelms-gateway">
						<input type="radio" name="shapelms_gateway" value="<?php echo esc_attr( $shapelms_gateway->id() ); ?>" <?php checked( $shapelms_first ); ?>>
						<span><?php echo esc_html( $shapelms_gateway->label() ); ?></span>
					</label>
					<?php $shapelms_first = false; ?>
				<?php endforeach; ?>
			</div>

			<?php foreach ( $shapelms_gateways as $shapelms_gateway ) : ?>
				<?php if ( $shapelms_gateway instanceof \ShapeLMS\Modules\Checkout\OfflineGateway ) : ?>
					<div class="shapelms-gateway__panel" data-gateway-panel="<?php echo esc_attr( $shapelms_gateway->id() ); ?>" data-gateway-offline hidden>
						<p class="shapelms-muted"><?php echo esc_html( $shapelms_gateway->description() ); ?></p>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>

			<div class="shapelms-gateway__panel" data-gateway-panel="stripe" hidden>
				<div id="shapelms-stripe-element"></div>
			</div>
			<div class="shapelms-gateway__panel" data-gateway-panel="paypal" hidden>
				<div id="shapelms-paypal-buttons"></div>
			</div>

			<button type="button" class="shapelms-btn shapelms-btn--primary shapelms-btn--block" data-shapelms-pay data-offline-label="<?php esc_attr_e( 'Place order', 'shapelms' ); ?>">
				<?php echo esc_html( sprintf( /* translators: %s: total */ __( 'Pay %s', 'shapelms' ), shapelms_format_price( $shapelms_total ) ) ); ?>
			</button>
			<p class="shapelms-checkout__message" data-shapelms-checkout-message aria-live="polite"></p>
			<p class="shapelms-muted"><?php esc_html_e( 'Payments are processed securely by the selected provider. Your card details never touch this site.', 'shapelms' ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( $shapelms_courses ) : ?>
		<aside class="shapelms-checkout__summary">
			<h2><?php esc_html_e( 'Order summary', 'shapelms' ); ?></h2>
			<?php foreach ( $shapelms_courses as $shapelms_course ) : ?>
				<div class="shapelms-checkout__item">
					<span><?php echo esc_html( $shapelms_course['title'] ); ?></span>
					<strong>
						<?php if ( $shapelms_course['already_enrolled'] ) : ?>
							<?php esc_html_e( 'Enrolled', 'shapelms' ); ?>
						<?php else : ?>
							<?php echo esc_html( $shapelms_course['price_html'] ); ?>
						<?php endif; ?>
					</strong>
				</div>
			<?php endforeach; ?>
			<?php if ( $shapelms_ids && is_user_logged_in() && $shapelms_gateways ) : ?>
				<form class="shapelms-coupon" data-shapelms-coupon>
					<label class="screen-reader-text" for="shapelms-coupon-code"><?php esc_html_e( 'Coupon code', 'shapelms' ); ?></label>
					<input class="shapelms-input" id="shapelms-coupon-code" name="coupon" type="text" autocomplete="off" placeholder="<?php esc_attr_e( 'Coupon code', 'shapelms' ); ?>">
					<button type="submit" class="shapelms-btn shapelms-btn--secondary"><?php esc_html_e( 'Apply', 'shapelms' ); ?></button>
				</form>
				<p class="shapelms-coupon__applied" data-shapelms-coupon-applied hidden>
					<span data-shapelms-coupon-label></span>
					<button type="button" class="shapelms-link-button" data-shapelms-coupon-remove><?php esc_html_e( 'Remove', 'shapelms' ); ?></button>
				</p>
				<p class="shapelms-coupon__message" data-shapelms-coupon-message aria-live="polite"></p>
			<?php endif; ?>
			<div class="shapelms-checkout__lines" data-shapelms-lines>
				<?php foreach ( $shapelms_lines as $shapelms_line ) : ?>
					<div class="shapelms-checkout__item"><span><?php echo esc_html( $shapelms_line['label'] ); ?></span><span><?php echo esc_html( $shapelms_line['amount'] ); ?></span></div>
				<?php endforeach; ?>
			</div>
			<div class="shapelms-checkout__total">
				<span><?php esc_html_e( 'Total', 'shapelms' ); ?></span>
				<span data-shapelms-total><?php echo esc_html( shapelms_format_price( $shapelms_total ) ); ?></span>
			</div>
		</aside>
	<?php endif; ?>
</div>
