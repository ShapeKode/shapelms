<?php
/**
 * Coupons for native checkout.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Content\Taxonomies;
use ShapeLMS\Database\CouponRepository;
use ShapeLMS\Database\OrderRepository;

/**
 * Checks coupon codes and works out their discount, following Tutor LMS's coupon rules
 * (percentage or fixed amount, which courses, minimum purchase, total and per-student limits,
 * start and end dates).
 */
class CouponService {

	/**
	 * Discount types => label.
	 */
	const TYPES = array( 'percent', 'fixed' );

	/**
	 * What a coupon can apply to.
	 */
	const APPLIES_TO = array( 'all', 'courses', 'categories' );

	/**
	 * Coupons.
	 *
	 * @var CouponRepository
	 */
	private $coupons;

	/**
	 * Orders.
	 *
	 * @var OrderRepository
	 */
	private $orders;

	/**
	 * Constructor.
	 *
	 * @param CouponRepository $coupons Coupons.
	 * @param OrderRepository  $orders  Orders.
	 */
	public function __construct( CouponRepository $coupons, OrderRepository $orders ) {
		$this->coupons = $coupons;
		$this->orders  = $orders;
	}

	/**
	 * A code as it is stored: no spaces, upper case.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public static function normalize_code( $code ) {
		return strtoupper( substr( (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $code ), 0, 50 ) );
	}

	/**
	 * Checks a code for a buyer and the lines of an order.
	 *
	 * @param string            $code             Code as typed.
	 * @param int               $user_id          Buyer.
	 * @param array<int, array> $items            Lines { course_id, price }.
	 * @param int               $exclude_order_id Order being paid, not counted as a use.
	 * @return object|\WP_Error Coupon row.
	 */
	public function validate( $code, $user_id, array $items, $exclude_order_id = 0 ) {
		$code   = self::normalize_code( $code );
		$coupon = '' !== $code ? $this->coupons->find_by_code( $code ) : null;
		$now    = shapelms_now();

		if ( ! $coupon || 'active' !== $coupon->status ) {
			$error = new \WP_Error( 'shapelms_coupon_invalid', __( 'This coupon code is not valid.', 'shapelms' ) );
		} elseif ( ! empty( $coupon->starts_at ) && $coupon->starts_at > $now ) {
			$error = new \WP_Error( 'shapelms_coupon_not_started', __( 'This coupon is not active yet.', 'shapelms' ) );
		} elseif ( ! empty( $coupon->expires_at ) && $coupon->expires_at < $now ) {
			$error = new \WP_Error( 'shapelms_coupon_expired', __( 'This coupon has expired.', 'shapelms' ) );
		} elseif ( (int) $coupon->usage_limit > 0 && $this->orders->coupon_uses( $coupon->code, 0, $exclude_order_id, (int) $user_id ) >= (int) $coupon->usage_limit ) {
			$error = new \WP_Error( 'shapelms_coupon_limit', __( 'This coupon has reached its usage limit.', 'shapelms' ) );
		} elseif ( (int) $coupon->usage_limit_per_user > 0 && $this->orders->coupon_uses( $coupon->code, (int) $user_id, $exclude_order_id, (int) $user_id ) >= (int) $coupon->usage_limit_per_user ) {
			$error = new \WP_Error( 'shapelms_coupon_user_limit', __( 'You have already used this coupon.', 'shapelms' ) );
		} elseif ( (float) $coupon->min_purchase > 0 && array_sum( wp_list_pluck( $items, 'price' ) ) + 0.001 < (float) $coupon->min_purchase ) {
			$error = new \WP_Error(
				'shapelms_coupon_minimum',
				/* translators: %s: minimum order amount */
				sprintf( __( 'This coupon needs an order of at least %s.', 'shapelms' ), shapelms_format_price( (float) $coupon->min_purchase ) )
			);
		} elseif ( ! array_filter( $items, fn( $item ) => $this->applies_to( $coupon, (int) $item['course_id'] ) ) ) {
			$error = new \WP_Error( 'shapelms_coupon_not_applicable', __( 'This coupon does not apply to the courses in your order.', 'shapelms' ) );
		} else {
			$error = null;
		}

		/**
		 * Filters whether a coupon may be used.
		 *
		 * @param object|\WP_Error  $result  Coupon row, or why it cannot be used.
		 * @param object|null       $coupon  Coupon row, null when the code is unknown.
		 * @param int               $user_id Buyer.
		 * @param array<int, array> $items   Order lines.
		 */
		return apply_filters( 'shapelms_coupon_valid', $error ? $error : $coupon, $coupon, (int) $user_id, $items );
	}

	/**
	 * Whether a coupon covers an order line.
	 *
	 * @param object $coupon    Coupon row.
	 * @param int    $course_id The line's course (or other sold post).
	 * @return bool
	 */
	public function applies_to( $coupon, $course_id ) {
		switch ( $coupon->applies_to ) {
			case 'courses':
				return in_array( (int) $course_id, self::ids( $coupon->course_ids ), true );
			case 'categories':
				$ids = self::ids( $coupon->category_ids );
				return $ids && has_term( $ids, Taxonomies::CATEGORY, (int) $course_id );
			default:
				return true;
		}
	}

	/**
	 * Each line's share of the discount. A percentage comes off every covered line; a fixed
	 * amount comes off the order once, spread over the covered lines by their prices.
	 *
	 * @param object            $coupon Coupon row.
	 * @param array<int, array> $items  Lines { course_id, price }.
	 * @return float[] Discount per line, same keys as $items.
	 */
	public function line_discounts( $coupon, array $items ) {
		$discounts = array_fill_keys( array_keys( $items ), 0.0 );
		$covered   = array();

		foreach ( $items as $key => $item ) {
			if ( (float) $item['price'] > 0 && $this->applies_to( $coupon, (int) $item['course_id'] ) ) {
				$covered[ $key ] = (float) $item['price'];
			}
		}

		if ( ! $covered ) {
			return $discounts;
		}

		if ( 'fixed' === $coupon->discount_type ) {
			$base   = array_sum( $covered );
			$amount = min( $base, max( 0.0, (float) $coupon->amount ) );
			$left   = $amount;
			$last   = array_key_last( $covered );

			foreach ( $covered as $key => $price ) {
				// The last line takes what rounding left over, so the shares add up to the amount.
				$share             = $key === $last ? round( $left, 2 ) : round( $amount * $price / $base, 2 );
				$discounts[ $key ] = min( $price, $share );
				$left             -= $discounts[ $key ];
			}
		} else {
			$percent = min( 100.0, max( 0.0, (float) $coupon->amount ) );

			foreach ( $covered as $key => $price ) {
				$discounts[ $key ] = min( $price, round( $price * $percent / 100, 2 ) );
			}
		}

		return $discounts;
	}

	/**
	 * Cleans coupon fields from the admin form.
	 *
	 * @param array<string, mixed> $input Input.
	 * @param int                  $id    Coupon being edited, 0 for a new one.
	 * @return array<string, mixed>|\WP_Error Row data.
	 */
	public function sanitize( array $input, $id = 0 ) {
		$code = self::normalize_code( (string) ( $input['code'] ?? '' ) );

		if ( '' === $code ) {
			return new \WP_Error( 'shapelms_coupon_code', __( 'Enter a coupon code. Use letters, numbers, dashes and underscores.', 'shapelms' ), array( 'status' => 400 ) );
		}

		$existing = $this->coupons->find_by_code( $code );
		if ( $existing && (int) $existing->id !== (int) $id ) {
			return new \WP_Error( 'shapelms_coupon_exists', __( 'Another coupon already uses this code.', 'shapelms' ), array( 'status' => 400 ) );
		}

		$type   = in_array( $input['discount_type'] ?? '', self::TYPES, true ) ? (string) $input['discount_type'] : 'percent';
		$amount = is_numeric( $input['amount'] ?? null ) ? round( max( 0.0, (float) $input['amount'] ), 2 ) : 0.0;

		if ( $amount <= 0 || ( 'percent' === $type && $amount > 100 ) ) {
			return new \WP_Error( 'shapelms_coupon_amount', 'percent' === $type ? __( 'Enter a percentage between 0 and 100.', 'shapelms' ) : __( 'Enter a discount amount above 0.', 'shapelms' ), array( 'status' => 400 ) );
		}

		$applies    = in_array( $input['applies_to'] ?? '', self::APPLIES_TO, true ) ? (string) $input['applies_to'] : 'all';
		$courses    = array_values( array_filter( self::ids( $input['course_ids'] ?? array() ), array( CourseService::class, 'is_course' ) ) );
		$categories = array_values( array_filter( self::ids( $input['category_ids'] ?? array() ), static fn( $term_id ) => (bool) term_exists( $term_id, Taxonomies::CATEGORY ) ) );

		if ( 'courses' === $applies && ! $courses ) {
			return new \WP_Error( 'shapelms_coupon_courses', __( 'Choose at least one course.', 'shapelms' ), array( 'status' => 400 ) );
		}
		if ( 'categories' === $applies && ! $categories ) {
			return new \WP_Error( 'shapelms_coupon_categories', __( 'Choose at least one category.', 'shapelms' ), array( 'status' => 400 ) );
		}

		$starts  = self::gmt_date( $input['starts_at'] ?? '', false );
		$expires = self::gmt_date( $input['expires_at'] ?? '', true );

		if ( $starts && $expires && $expires <= $starts ) {
			return new \WP_Error( 'shapelms_coupon_dates', __( 'The end date must be after the start date.', 'shapelms' ), array( 'status' => 400 ) );
		}

		return array(
			'code'                 => $code,
			'description'          => sanitize_text_field( (string) ( $input['description'] ?? '' ) ),
			'status'               => 'inactive' === ( $input['status'] ?? '' ) ? 'inactive' : 'active',
			'discount_type'        => $type,
			'amount'               => $amount,
			'applies_to'           => $applies,
			'course_ids'           => 'courses' === $applies ? (string) wp_json_encode( $courses ) : null,
			'category_ids'         => 'categories' === $applies ? (string) wp_json_encode( $categories ) : null,
			'min_purchase'         => is_numeric( $input['min_purchase'] ?? null ) ? round( max( 0.0, (float) $input['min_purchase'] ), 2 ) : 0.0,
			'usage_limit'          => absint( $input['usage_limit'] ?? 0 ),
			'usage_limit_per_user' => absint( $input['usage_limit_per_user'] ?? 0 ),
			'starts_at'            => $starts,
			'expires_at'           => $expires,
		);
	}

	/**
	 * API shape. Dates are in site time, as the admin form shows them.
	 *
	 * @param object   $coupon Coupon row.
	 * @param int|null $uses   Paid orders that used it.
	 * @return array<string, mixed>
	 */
	public function to_array( $coupon, $uses = null ) {
		$now = shapelms_now();

		if ( 'active' !== $coupon->status ) {
			$state = 'inactive';
		} elseif ( ! empty( $coupon->expires_at ) && $coupon->expires_at < $now ) {
			$state = 'expired';
		} elseif ( ! empty( $coupon->starts_at ) && $coupon->starts_at > $now ) {
			$state = 'scheduled';
		} else {
			$state = 'active';
		}

		return array(
			'id'                   => (int) $coupon->id,
			'code'                 => $coupon->code,
			'description'          => $coupon->description,
			'status'               => $coupon->status,
			'state'                => $state,
			'discount_type'        => $coupon->discount_type,
			'amount'               => (float) $coupon->amount,
			'amount_html'          => 'fixed' === $coupon->discount_type ? shapelms_format_price( (float) $coupon->amount ) : rtrim( rtrim( number_format( (float) $coupon->amount, 2, '.', '' ), '0' ), '.' ) . '%',
			'applies_to'           => $coupon->applies_to,
			'course_ids'           => self::ids( $coupon->course_ids ),
			'category_ids'         => self::ids( $coupon->category_ids ),
			'min_purchase'         => (float) $coupon->min_purchase,
			'usage_limit'          => (int) $coupon->usage_limit,
			'usage_limit_per_user' => (int) $coupon->usage_limit_per_user,
			'uses'                 => null === $uses ? $this->orders->coupon_use_counts( array( $coupon->code ) )[ $coupon->code ] ?? 0 : (int) $uses,
			'starts_at'            => ! empty( $coupon->starts_at ) ? get_date_from_gmt( $coupon->starts_at, 'Y-m-d\TH:i' ) : '',
			'expires_at'           => ! empty( $coupon->expires_at ) ? get_date_from_gmt( $coupon->expires_at, 'Y-m-d\TH:i' ) : '',
			'created_at'           => $coupon->created_at,
		);
	}

	/**
	 * Ids from a JSON list or an array.
	 *
	 * @param mixed $value Value.
	 * @return int[]
	 */
	private static function ids( $value ) {
		if ( is_string( $value ) ) {
			$value = json_decode( $value, true );
		}

		return is_array( $value ) ? array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) ) : array();
	}

	/**
	 * A site-time date from the form, in UTC. A date without a time starts the day, or ends it
	 * for an end date.
	 *
	 * @param mixed $value   Value ("2026-12-31" or "2026-12-31T18:00").
	 * @param bool  $is_end  Whether it is an end date.
	 * @return string|null
	 */
	private static function gmt_date( $value, $is_end ) {
		$value = trim( str_replace( 'T', ' ', sanitize_text_field( (string) $value ) ) );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $value ) ) {
			return null;
		}

		if ( 10 === strlen( $value ) ) {
			$value .= $is_end ? ' 23:59:59' : ' 00:00:00';
		}

		return get_gmt_from_date( $value );
	}
}
