<?php
/**
 * Short-lived caches for expensive read queries.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Caches results in transients (the persistent object cache when the site has one).
 *
 * Every group has a generation number; bumping it makes every key of the group miss at once,
 * so writers do not need to know which keys exist. Old entries simply expire.
 *
 * remember() only stores a result when computing it was slow, so small sites always see live
 * numbers and only large sites (where the queries take time) read cached ones.
 */
class Cache {

	/**
	 * Prefix of the option that holds a group's generation (one option per group, so two
	 * requests bumping different groups never overwrite each other).
	 */
	const OPTION = 'shapelms_cache_gen_';

	/**
	 * Generations read in this request.
	 *
	 * @var array<string, int>
	 */
	private static $generations = array();

	/**
	 * Returns a cached value or computes, stores and returns it.
	 *
	 * @param string   $group    Group (bumped by writers).
	 * @param mixed    $key      Anything serializable that identifies the value inside the group.
	 * @param int      $ttl      Seconds to keep it.
	 * @param callable $callback Computes the value.
	 * @param int      $min_ms   Only store when computing took at least this long (0 = always store).
	 * @return mixed
	 */
	public static function remember( $group, $key, $ttl, callable $callback, $min_ms = 100 ) {
		/**
		 * Filters how long a cached ShapeLMS result is kept. 0 turns caching off for the group.
		 *
		 * @param int    $ttl   Seconds.
		 * @param string $group Group.
		 */
		$ttl  = (int) apply_filters( 'shapelms_cache_ttl', (int) $ttl, (string) $group );
		$name = self::name( $group, $key );

		if ( $ttl > 0 ) {
			$cached = get_transient( $name );
			if ( is_array( $cached ) && array_key_exists( 'value', $cached ) ) {
				return $cached['value'];
			}
		}

		$start = microtime( true );
		$value = call_user_func( $callback );

		/**
		 * Filters the minimum computing time (ms) before a result is cached.
		 *
		 * @param int    $min_ms Milliseconds.
		 * @param string $group  Group.
		 */
		$min_ms = (int) apply_filters( 'shapelms_cache_min_ms', (int) $min_ms, (string) $group );

		if ( $ttl > 0 && ( microtime( true ) - $start ) * 1000 >= $min_ms ) {
			set_transient( $name, array( 'value' => $value ), $ttl );
		}

		return $value;
	}

	/**
	 * Makes every cached value of a group stale.
	 *
	 * @param string $group Group.
	 * @return void
	 */
	public static function bump( $group ) {
		// A fresh unique number, not +1: two requests bumping at once must not end on the same value.
		$generation                  = (int) ( microtime( true ) * 1000 ) * 1000 + wp_rand( 0, 999 );
		self::$generations[ $group ] = $generation;

		update_option( self::OPTION . sanitize_key( (string) $group ), $generation, true );
	}

	/**
	 * Transient name for a key.
	 *
	 * @param string $group Group.
	 * @param mixed  $key   Key.
	 * @return string
	 */
	private static function name( $group, $key ) {
		$generation = self::generation( $group );

		return 'shapelms_c_' . sanitize_key( (string) $group ) . '_' . $generation . '_' . md5( (string) wp_json_encode( $key ) );
	}

	/**
	 * Generation of a group.
	 *
	 * @param string $group Group.
	 * @return int
	 */
	private static function generation( $group ) {
		if ( ! isset( self::$generations[ $group ] ) ) {
			self::$generations[ $group ] = (int) get_option( self::OPTION . sanitize_key( (string) $group ), 0 );
		}

		return self::$generations[ $group ];
	}

	/**
	 * Forgets the generations read in this request (tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$generations = array();
	}
}
