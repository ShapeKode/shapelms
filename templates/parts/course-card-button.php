<?php
/**
 * Course card button: continue, enroll, add to cart or buy, like the enroll box.
 *
 * @var array $args { course }
 *
 * @package ShapeLMS
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_course  = $args['course'];
$shapelms_id      = (int) $shapelms_course['id'];
$shapelms_user_id = get_current_user_id();
$shapelms_enroll  = shapelms()->get( \ShapeLMS\Services\EnrollmentService::class );
$shapelms_url     = (string) $shapelms_course['url'];
$shapelms_cart    = 0;

if ( $shapelms_user_id && $shapelms_enroll->can_access( $shapelms_user_id, $shapelms_id ) ) {
	$shapelms_label = __( 'Continue learning', 'shapelms' );
} elseif ( post_password_required( $shapelms_id )
	|| shapelms()->get( \ShapeLMS\Services\CourseService::class )->is_full( $shapelms_id, false )
	|| ( $shapelms_user_id && $shapelms_enroll->missing_prerequisites( $shapelms_user_id, $shapelms_id ) ) ) {
	// The course page explains why it cannot be joined right now.
	$shapelms_label = __( 'View course', 'shapelms' );
} elseif ( $shapelms_course['pricing']['is_free'] ) {
	$shapelms_label = __( 'Enroll now', 'shapelms' );
} else {
	/** This filter is documented in templates/parts/enroll-box.php */
	$shapelms_buy_url = (string) apply_filters( 'shapelms_course_buy_url', add_query_arg( 'course', $shapelms_id, \ShapeLMS\Core\Pages::get_url( 'checkout' ) ), $shapelms_id );

	if ( $shapelms_buy_url ) {
		$shapelms_url = $shapelms_buy_url;
		/** This filter is documented in templates/parts/enroll-box.php */
		$shapelms_label = (string) apply_filters( 'shapelms_course_buy_label', __( 'Buy now', 'shapelms' ), $shapelms_id );

		if ( \ShapeLMS\Modules\Checkout\Module::adds_to_cart( $shapelms_id ) ) {
			$shapelms_cart = $shapelms_id;
		}
	} else {
		$shapelms_label = __( 'View course', 'shapelms' );
	}
}
?>
<div class="shapelms-card__action">
	<a class="shapelms-btn shapelms-btn--secondary shapelms-btn--block" rel="nofollow" href="<?php echo esc_url( $shapelms_url ); ?>"<?php if ( $shapelms_cart ) : ?> data-shapelms-add-to-cart="<?php echo esc_attr( (string) $shapelms_cart ); ?>"<?php endif; ?>><?php echo esc_html( $shapelms_label ); ?></a>
	<p class="shapelms-card__message" aria-live="polite"></p>
</div>
