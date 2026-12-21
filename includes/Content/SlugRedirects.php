<?php
/**
 * 301 redirects from the URL bases ShapeLMS used before a slug change.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When the course, category or tag slug changes in Settings → General, the old base is kept
 * here. A request under an old base that WordPress answers with a 404 is sent, with a 301,
 * to the same path under the current base: /courses/html/lessons/intro/ → /learn/html/lessons/intro/.
 * Only 404s are redirected, so a base another plugin now owns keeps working for that plugin.
 */
class SlugRedirects {

	/**
	 * Option holding the old bases: setting key => list of slugs.
	 */
	const OPTION = 'shapelms_old_slugs';

	/**
	 * Old bases kept per setting.
	 */
	const LIMIT = 10;

	/**
	 * Hooks the redirect. Before redirect_canonical (10), which would otherwise guess a target.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'template_redirect', array( $this, 'redirect' ), 9 );
	}

	/**
	 * Records the bases that a settings save replaced.
	 *
	 * @param array<string, string> $before Bases before the save, from SlugConflicts::bases().
	 * @return void
	 */
	public static function remember( array $before ) {
		$after = SlugConflicts::bases();
		$old   = self::old();

		foreach ( $after as $key => $slug ) {
			$list = isset( $old[ $key ] ) ? $old[ $key ] : array();

			if ( isset( $before[ $key ] ) && $before[ $key ] !== $slug ) {
				array_unshift( $list, $before[ $key ] );
			}

			// A base in use again, by this or another ShapeLMS setting, is no longer old.
			$list = array_values( array_diff( array_unique( $list ), array_values( $after ) ) );

			$old[ $key ] = array_slice( $list, 0, self::LIMIT );
		}

		$old = array_filter( $old );

		if ( $old ) {
			update_option( self::OPTION, $old, false );
		} else {
			delete_option( self::OPTION );
		}
	}

	/**
	 * Old bases per setting.
	 *
	 * @return array<string, string[]>
	 */
	public static function old() {
		$old = get_option( self::OPTION, array() );

		return is_array( $old ) ? $old : array();
	}

	/**
	 * Sends a 404 under an old base to the current one.
	 *
	 * @return void
	 */
	public function redirect() {
		if ( ! is_404() ) {
			return;
		}

		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$target = self::target( self::relative_path( (string) wp_parse_url( $uri, PHP_URL_PATH ) ) );

		if ( null === $target ) {
			return;
		}

		$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );

		wp_safe_redirect( $target . ( '' !== $query ? '?' . $query : '' ), 301, 'ShapeLMS' );
		exit;
	}

	/**
	 * The URL a path under an old base moves to, or null when the path is not under one.
	 *
	 * @param string $path Request path relative to the home URL, without slashes at the ends.
	 * @return string|null
	 */
	public static function target( $path ) {
		if ( '' === $path ) {
			return null;
		}

		$parts = explode( '/', $path );
		// Slugs are stored percent-encoded in lower case; browsers may send upper-case escapes.
		$first = strtolower( (string) array_shift( $parts ) );
		$bases = SlugConflicts::bases();

		foreach ( self::old() as $key => $slugs ) {
			if ( ! isset( $bases[ $key ] ) || ! in_array( $first, (array) $slugs, true ) ) {
				continue;
			}

			$rest = $parts ? implode( '/', $parts ) . '/' : '';

			return user_trailingslashit( home_url( '/' . $bases[ $key ] . '/' . $rest ) );
		}

		return null;
	}

	/**
	 * Path relative to the home URL, so a site in a subfolder works too.
	 *
	 * @param string $path Request path.
	 * @return string
	 */
	private static function relative_path( $path ) {
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		if ( '' !== $home && '/' !== $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}

		return trim( $path, '/' );
	}
}
