<?php
/**
 * Tax for native checkout.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tax rates by billing country and state, following Tutor LMS: one rate per country, or per
 * state where it differs, with prices either including or excluding tax.
 */
class TaxService {

	/**
	 * Most rates kept.
	 */
	const MAX_RATES = 500;

	/**
	 * Whether tax is charged: switched on and at least one rate set.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return (bool) shapelms_get_setting( 'tax', 'enabled', false ) && (bool) self::rates();
	}

	/**
	 * Whether course prices already include tax.
	 *
	 * @return bool
	 */
	public static function inclusive() {
		return (bool) shapelms_get_setting( 'tax', 'prices_include_tax', false );
	}

	/**
	 * Saved rates.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function rates() {
		$rates = shapelms_get_setting( 'tax', 'rates', array() );

		return is_array( $rates ) ? $rates : array();
	}

	/**
	 * The rate for a billing address, in percent. A state rate beats the country's rate, which
	 * beats a rate for all countries; no match means no tax.
	 *
	 * @param string $country Country code.
	 * @param string $state   State as the buyer typed it.
	 * @return float
	 */
	public static function rate_for( $country, $state = '' ) {
		if ( ! self::enabled() ) {
			return 0.0;
		}

		$country = Countries::code( (string) $country );
		$state   = self::state_key( $state );
		$best    = null;
		$score   = -1;

		foreach ( self::rates() as $rate ) {
			$rate_country = (string) ( $rate['country'] ?? '' );
			$rate_state   = self::state_key( (string) ( $rate['state'] ?? '' ) );

			if ( '' !== $rate_country && $rate_country !== $country ) {
				continue;
			}
			if ( '' !== $rate_state && $rate_state !== $state ) {
				continue;
			}

			$this_score = ( '' !== $rate_country ? 2 : 0 ) + ( '' !== $rate_state ? 1 : 0 );

			if ( $this_score > $score ) {
				$best  = $rate;
				$score = $this_score;
			}
		}

		/**
		 * Filters the tax rate (percent) for a billing address.
		 *
		 * @param float  $rate    Rate.
		 * @param string $country Country code.
		 * @param string $state   State.
		 */
		return max( 0.0, (float) apply_filters( 'shapelms_tax_rate', $best ? (float) $best['rate'] : 0.0, $country, (string) $state ) );
	}

	/**
	 * Tax in an amount: added on top when prices exclude tax, the part of it when they include it.
	 *
	 * @param float $amount Amount after discounts.
	 * @param float $rate   Rate in percent.
	 * @return float
	 */
	public static function tax_on( $amount, $rate ) {
		$amount = max( 0.0, (float) $amount );
		$rate   = max( 0.0, (float) $rate ) / 100;

		if ( $rate <= 0 || $amount <= 0 ) {
			return 0.0;
		}

		$tax = self::inclusive() ? $amount * $rate / ( 1 + $rate ) : $amount * $rate;

		return round( $tax, 2 );
	}

	/**
	 * Cleans the rates from the settings screen.
	 *
	 * @param mixed $value Raw rows.
	 * @return array<int, array{country: string, state: string, rate: float}>
	 */
	public static function sanitize_rates( $value ) {
		$clean = array();
		$seen  = array();

		foreach ( is_array( $value ) ? array_slice( $value, 0, self::MAX_RATES ) : array() as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['rate'] ) || ! is_numeric( $row['rate'] ) ) {
				continue;
			}

			$country = '' === trim( (string) ( $row['country'] ?? '' ) ) ? '' : Countries::code( (string) $row['country'] );
			$state   = sanitize_text_field( (string) ( $row['state'] ?? '' ) );
			$key     = $country . '|' . self::state_key( $state );

			// An unknown country or a second row for the same place is dropped.
			if ( ( '' !== trim( (string) ( $row['country'] ?? '' ) ) && '' === $country ) || isset( $seen[ $key ] ) ) {
				continue;
			}

			$seen[ $key ] = true;
			$clean[]      = array(
				'country' => $country,
				'state'   => $state,
				'rate'    => round( min( 100.0, max( 0.0, (float) $row['rate'] ) ), 4 ),
			);
		}

		return $clean;
	}

	/**
	 * A state for comparing: case, spaces and dots ignored, so "N.Y." matches "ny".
	 *
	 * @param string $state State.
	 * @return string
	 */
	private static function state_key( $state ) {
		return strtolower( (string) preg_replace( '/[\s.]+/', '', (string) $state ) );
	}
}
