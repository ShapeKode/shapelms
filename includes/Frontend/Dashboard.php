<?php
/**
 * Student / instructor dashboard.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Core\Capabilities;
use ShapeLMS\Frontend\Auth;

/**
 * Collects dashboard tabs from modules and renders the dashboard shell.
 */
class Dashboard {

	/**
	 * Returns the tabs the current user can see, grouped by section and sorted.
	 *
	 * @return array<string, array<string, array<string, mixed>>> section => id => tab.
	 */
	public static function tabs() {
		$tabs = array(
			'overview' => array(
				'label'    => __( 'Overview', 'shapelms' ),
				'template' => 'dashboard/overview.php',
				'section'  => 'student',
				'order'    => 0,
			),
			'courses'  => array(
				'label'    => __( 'My learning', 'shapelms' ),
				'template' => 'dashboard/courses.php',
				'section'  => 'student',
				'order'    => 10,
			),
			'quizzes'  => array(
				'label'    => __( 'Quiz attempts', 'shapelms' ),
				'template' => 'dashboard/quizzes.php',
				'section'  => 'student',
				'order'    => 20,
			),
			'profile'  => array(
				'label'    => __( 'Profile', 'shapelms' ),
				'template' => 'dashboard/profile.php',
				'section'  => 'account',
				'order'    => 10,
			),
			'settings' => array(
				'label'    => __( 'Settings', 'shapelms' ),
				'template' => 'dashboard/settings.php',
				'section'  => 'account',
				'order'    => 20,
			),
		);

		/**
		 * Filters the dashboard tabs. Each tab: label, template, section (student|instructor|account), order.
		 *
		 * @param array $tabs Tabs.
		 */
		$tabs = apply_filters( 'shapelms_dashboard_tabs', $tabs );

		$is_instructor = current_user_can( Capabilities::EDIT_COURSES );
		$grouped       = array(
			'student'    => array(),
			'instructor' => array(),
			'account'    => array(),
		);

		foreach ( $tabs as $id => $tab ) {
			$section = isset( $tab['section'] ) ? $tab['section'] : 'student';
			if ( 'instructor' === $section && ! $is_instructor ) {
				continue;
			}
			$grouped[ $section ][ $id ] = $tab;
		}

		foreach ( $grouped as &$group ) {
			uasort(
				$group,
				static function ( $a, $b ) {
					return ( $a['order'] ?? 50 ) <=> ( $b['order'] ?? 50 );
				}
			);
		}

		return array_filter( $grouped );
	}

	/**
	 * Current tab id.
	 *
	 * @return string
	 */
	public static function current() {
		$tab = shapelms_query_key( 'tab' );

		foreach ( self::tabs() as $group ) {
			if ( isset( $group[ $tab ] ) ) {
				return $tab;
			}
		}

		return 'overview';
	}

	/**
	 * Renders the dashboard.
	 *
	 * @return string
	 */
	public static function render() {
		if ( ! is_user_logged_in() ) {
			return Auth::render( 'login' );
		}

		return shapelms_get_template(
			'dashboard.php',
			array(
				'tabs'    => self::tabs(),
				'current' => self::current(),
				'user'    => wp_get_current_user(),
			),
			false
		);
	}

	/**
	 * Menu icon shapes: inner SVG markup on a 24x24 stroke grid, keyed by icon name.
	 *
	 * @return array<string,string>
	 */
	public static function icons() {
		$icons = array(
			'grid'        => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
			'book'        => '<path d="M12 6.5C10.5 5 8 4.5 4 4.5v14c4 0 6.5.5 8 2 1.5-1.5 4-2 8-2v-14c-4 0-6.5.5-8 2z"/><path d="M12 6.5v14"/>',
			'video'       => '<rect x="3" y="6.5" width="12.5" height="11" rx="2"/><path d="M15.5 10.5 21 7.5v9l-5.5-3"/>',
			'quiz'        => '<rect x="5" y="4.5" width="14" height="16.5" rx="2"/><path d="M9 3h6v3H9z"/><path d="m9 13 2 2 4-4.5"/>',
			'award'       => '<circle cx="12" cy="9" r="5.5"/><path d="M8.5 13.5 7 21l5-2.5 5 2.5-1.5-7.5"/>',
			'chart'       => '<path d="M4 20h16"/><path d="M7 16.5v-5"/><path d="M12 16.5V7"/><path d="M17 16.5v-8"/>',
			'heart'       => '<path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.2a4.3 4.3 0 0 1 7.5 2.6C19.5 15.4 12 20 12 20z"/>',
			'crown'       => '<path d="m4 8 4.5 4L12 5.5l3.5 6.5L20 8l-1.8 10.5H5.8z"/>',
			'receipt'     => '<path d="M6 3.5h12V21l-3-2-3 2-3-2-3 2z"/><path d="M9.5 8.5h5"/><path d="M9.5 12.5h5"/>',
			'board'       => '<path d="M3 4.5h18"/><path d="M5 4.5v10.5h14V4.5"/><path d="M12 15v5"/><path d="M8.5 20.5h7"/>',
			'edit'        => '<path d="M4 20h4.5L19 9.5 14.5 5 4 15.5z"/><path d="m12.5 7 4.5 4.5"/>',
			'users'       => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M15.5 4.8a3.5 3.5 0 0 1 0 6.4"/><path d="M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
			'file'        => '<path d="M6 3h8l4.5 4.5V21H6z"/><path d="M14 3v4.5h4.5"/><path d="M9 12.5h6"/><path d="M9 16.5h6"/>',
			'check'       => '<circle cx="12" cy="12" r="8.5"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
			'table'       => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 10h16"/><path d="M10 10v10"/>',
			'calendar'    => '<rect x="4" y="5.5" width="16" height="15" rx="2"/><path d="M4 10.5h16"/><path d="M8.5 3v4.5"/><path d="M15.5 3v4.5"/>',
			'chat'        => '<path d="M4.5 5h15a1 1 0 0 1 1 1v9.5a1 1 0 0 1-1 1H10L5 20v-3.5h-.5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/><path d="M8.5 9.5h7"/><path d="M8.5 12.5h4.5"/>',
			'megaphone'   => '<path d="M4 9.5v5h3l7.5 4.5v-14L7 9.5z"/><path d="M18 9a4 4 0 0 1 0 6"/>',
			'wallet'      => '<rect x="3.5" y="7" width="17" height="13" rx="2"/><path d="M6 7l9.5-3.5L17 7"/><path d="M16 13.5h1.5"/>',
			'banknote'    => '<rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 10v4"/><path d="M17.5 10v4"/>',
			'user'        => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
			'sliders'     => '<path d="M4 6.5h9"/><path d="M17 6.5h3"/><circle cx="15" cy="6.5" r="2"/><path d="M4 12h3"/><path d="M11 12h9"/><circle cx="9" cy="12" r="2"/><path d="M4 17.5h11"/><path d="M19 17.5h1"/><circle cx="17" cy="17.5" r="2"/>',
			'logout'      => '<path d="M9.5 4H5.5v16h4"/><path d="m14.5 8 4 4-4 4"/><path d="M18.5 12H9.5"/>',
			'dot'         => '<circle cx="12" cy="12" r="3"/>',
		);

		/**
		 * Filters the dashboard menu icon shapes (inner SVG markup on a 24x24 stroke grid).
		 *
		 * @param array<string,string> $icons Icon name => SVG markup.
		 */
		return (array) apply_filters( 'shapelms_dashboard_icons', $icons );
	}

	/**
	 * Icon name for a dashboard tab. A tab may name its own icon with an `icon` key.
	 *
	 * @param string $id  Tab id.
	 * @param array  $tab Tab definition.
	 * @return string
	 */
	public static function tab_icon( $id, $tab = array() ) {
		$defaults = array(
			'overview'                 => 'grid',
			'courses'                  => 'book',
			'live'                     => 'video',
			'quizzes'                  => 'quiz',
			'certificates'             => 'award',
			'grades'                   => 'chart',
			'wishlist'                 => 'heart',
			'membership'               => 'crown',
			'orders'                   => 'receipt',
			'instructor-courses'       => 'board',
			'course-builder'           => 'edit',
			'instructor-students'      => 'users',
			'instructor-quiz-attempts' => 'quiz',
			'assignments'              => 'file',
			'quiz-reviews'             => 'check',
			'instructor-gradebook'     => 'table',
			'live-sessions'            => 'calendar',
			'qa'                       => 'chat',
			'announcements'            => 'megaphone',
			'instructor-earnings'      => 'wallet',
			'instructor-payouts'       => 'banknote',
			'profile'                  => 'user',
			'settings'                 => 'sliders',
			'logout'                   => 'logout',
		);

		$icon = ! empty( $tab['icon'] ) ? (string) $tab['icon'] : ( isset( $defaults[ $id ] ) ? $defaults[ $id ] : 'dot' );

		/**
		 * Filters the icon name of a dashboard tab.
		 *
		 * @param string $icon Icon name from shapelms_dashboard_icons.
		 * @param string $id   Tab id.
		 * @param array  $tab  Tab definition.
		 */
		return (string) apply_filters( 'shapelms_dashboard_tab_icon', $icon, $id, $tab );
	}

	/**
	 * Inline SVG for a menu icon. Unknown names fall back to a dot.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	public static function icon_svg( $name ) {
		$icons = self::icons();
		$shape = isset( $icons[ $name ] ) ? $icons[ $name ] : $icons['dot'];

		return '<svg class="shapelms-dashboard__icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $shape . '</svg>';
	}

	/**
	 * Allowed markup for icon_svg(), for wp_kses().
	 *
	 * @return array
	 */
	public static function icon_kses() {
		$shape = array(
			'd'      => true,
			'x'      => true,
			'y'      => true,
			'cx'     => true,
			'cy'     => true,
			'r'      => true,
			'rx'     => true,
			'width'  => true,
			'height' => true,
		);

		return array(
			'svg'    => array(
				'class'           => true,
				'viewbox'         => true,
				'width'           => true,
				'height'          => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
				'focusable'       => true,
			),
			'path'   => $shape,
			'rect'   => $shape,
			'circle' => $shape,
		);
	}

	/**
	 * Section labels.
	 *
	 * @param string $section Section id.
	 * @return string
	 */
	public static function section_label( $section ) {
		$labels = array(
			'student'    => __( 'Learning', 'shapelms' ),
			'instructor' => __( 'Teaching', 'shapelms' ),
			'account'    => __( 'Account', 'shapelms' ),
		);

		return isset( $labels[ $section ] ) ? $labels[ $section ] : ucfirst( $section );
	}

	/**
	 * Quiz attempt list filters from the URL (read-only), cleaned for AttemptRepository::dashboard_list().
	 *
	 * @param int[] $quizzes Quiz ids the list can offer; a quiz outside them is dropped (it belongs
	 *                       to another course than the chosen one, so it could only match nothing).
	 * @return array{result: string, course_id: int, quiz_id: int, q: string, from: string, to: string, sort: string, page: int}
	 */
	public static function attempt_filters( array $quizzes = array() ) {
		$result = shapelms_query_key( 'result' );
		$sort   = shapelms_query_key( 'sort' );
		$quiz   = shapelms_query_int( 'quiz_id' );
		$from   = self::query_date( 'from' );
		$to     = self::query_date( 'to' );

		if ( '' !== $from && '' !== $to && $from > $to ) {
			list( $from, $to ) = array( $to, $from );
		}

		return array(
			'result'    => in_array( $result, \ShapeLMS\Database\AttemptRepository::RESULTS, true ) ? $result : '',
			'course_id' => shapelms_query_int( 'course_id' ),
			'quiz_id'   => $quiz && in_array( $quiz, $quizzes, true ) ? $quiz : 0,
			'q'         => mb_substr( shapelms_query_arg( 'q' ), 0, 100 ),
			'from'      => $from,
			'to'        => $to,
			'sort'      => in_array( $sort, \ShapeLMS\Database\AttemptRepository::SORTS, true ) ? $sort : 'newest',
			'page'      => max( 1, shapelms_query_int( 'paged' ) ),
		);
	}

	/**
	 * A Y-m-d date from the URL, or '' when it is missing or not a real date.
	 *
	 * @param string $key Query arg name.
	 * @return string
	 */
	private static function query_date( $key ) {
		$value = shapelms_query_arg( $key );

		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return '';
		}

		return $value;
	}

	/**
	 * How long an attempt took, such as "12 min" (empty when unknown).
	 *
	 * @param object $attempt Attempt row.
	 * @return string
	 */
	public static function attempt_duration( $attempt ) {
		if ( empty( $attempt->started_at ) || empty( $attempt->finished_at ) ) {
			return '';
		}

		$seconds = strtotime( $attempt->finished_at ) - strtotime( $attempt->started_at );

		if ( $seconds <= 0 ) {
			return '';
		}

		if ( $seconds < MINUTE_IN_SECONDS ) {
			/* translators: %d: seconds */
			return sprintf( _n( '%d sec', '%d sec', $seconds, 'shapelms' ), $seconds );
		}

		return human_time_diff( 0, $seconds );
	}

	/**
	 * Pagination links of a dashboard list that keep its filters.
	 *
	 * @param string               $tab     Tab id.
	 * @param array<string, mixed> $filters Filters from attempt_filters().
	 * @param int                  $total   Total rows.
	 * @param int                  $per     Rows per page.
	 * @return string HTML (escape with wp_kses_post).
	 */
	public static function attempt_pagination( $tab, array $filters, $total, $per ) {
		$pages = (int) ceil( $total / max( 1, $per ) );

		if ( $pages < 2 ) {
			return '';
		}

		$keep = array_filter(
			array(
				'result'    => $filters['result'],
				'course_id' => $filters['course_id'] ? (string) $filters['course_id'] : '',
				'quiz_id'   => $filters['quiz_id'] ? (string) $filters['quiz_id'] : '',
				'q'         => $filters['q'],
				'from'      => $filters['from'],
				'to'        => $filters['to'],
				'sort'      => 'newest' !== $filters['sort'] ? $filters['sort'] : '',
			),
			static function ( $value ) {
				return '' !== (string) $value;
			}
		);

		return '<nav class="shapelms-pagination" aria-label="' . esc_attr__( 'Pages', 'shapelms' ) . '">' . paginate_links(
			array(
				'base'      => add_query_arg( array_merge( array_map( 'rawurlencode', $keep ), array( 'paged' => '%#%' ) ), self::url( $tab ) ),
				'format'    => '',
				'current'   => min( $filters['page'], $pages ),
				'total'     => $pages,
				'prev_text' => __( '&larr; Previous', 'shapelms' ),
				'next_text' => __( 'Next &rarr;', 'shapelms' ),
			)
		) . '</nav>';
	}

	/**
	 * Reads a dashboard list's filters from the URL (read-only), each cleaned by its rule.
	 *
	 * Rules: 'int', 'text', 'date' (Y-m-d) or an array of allowed keys (the first one is the default).
	 * A 'from' date after a 'to' date is swapped. 'paged' is always read.
	 *
	 * @param array<string, string|string[]> $rules Param name => rule.
	 * @return array<string, mixed> Param name => value, plus 'paged'.
	 */
	public static function list_filters( array $rules ) {
		$out = array();

		foreach ( $rules as $key => $rule ) {
			if ( is_array( $rule ) ) {
				$value       = shapelms_query_key( $key );
				$out[ $key ] = in_array( $value, $rule, true ) ? $value : (string) reset( $rule );
			} elseif ( 'int' === $rule ) {
				$out[ $key ] = shapelms_query_int( $key );
			} elseif ( 'date' === $rule ) {
				$out[ $key ] = self::query_date( $key );
			} else {
				$out[ $key ] = mb_substr( shapelms_query_arg( $key ), 0, 100 );
			}
		}

		if ( ! empty( $out['from'] ) && ! empty( $out['to'] ) && $out['from'] > $out['to'] ) {
			list( $out['from'], $out['to'] ) = array( $out['to'], $out['from'] );
		}

		$out['paged'] = max( 1, shapelms_query_int( 'paged' ) );

		return $out;
	}

	/**
	 * The filters worth keeping in a link: empty values and defaults are left out, so URLs stay short.
	 *
	 * @param array<string, mixed>  $values   Values from list_filters().
	 * @param array<string, string> $defaults Param name => default value that is left out.
	 * @return array<string, string>
	 */
	public static function list_keep( array $values, array $defaults = array() ) {
		$keep = array();

		foreach ( $values as $key => $value ) {
			$value = (string) $value;
			if ( 'paged' === $key || '' === $value || '0' === $value || ( isset( $defaults[ $key ] ) && $defaults[ $key ] === $value ) ) {
				continue;
			}
			$keep[ $key ] = $value;
		}

		return $keep;
	}

	/**
	 * Pagination links of a dashboard list that keep its filters.
	 *
	 * @param string                $base  List URL.
	 * @param array<string, string> $keep  Filters to keep, from list_keep().
	 * @param int                   $total Total rows.
	 * @param int                   $per   Rows per page.
	 * @param int                   $page  Current page.
	 * @return string HTML (escape with wp_kses_post).
	 */
	public static function list_pagination( $base, array $keep, $total, $per, $page ) {
		$pages = (int) ceil( $total / max( 1, $per ) );

		if ( $pages < 2 ) {
			return '';
		}

		return '<nav class="shapelms-pagination" aria-label="' . esc_attr__( 'Pages', 'shapelms' ) . '">' . paginate_links(
			array(
				'base'      => add_query_arg( array_merge( array_map( 'rawurlencode', $keep ), array( 'paged' => '%#%' ) ), $base ),
				'format'    => '',
				'current'   => min( max( 1, $page ), $pages ),
				'total'     => $pages,
				'prev_text' => __( '&larr; Previous', 'shapelms' ),
				'next_text' => __( 'Next &rarr;', 'shapelms' ),
			)
		) . '</nav>';
	}

	/**
	 * One page of an in-memory list, with the page clamped to the last one.
	 *
	 * @param array<int, mixed> $items Items.
	 * @param int               $page  Requested page (changed to the page shown).
	 * @param int               $per   Items per page.
	 * @return array<int, mixed>
	 */
	public static function list_page( array $items, &$page, $per ) {
		$pages = max( 1, (int) ceil( count( $items ) / max( 1, $per ) ) );
		$page  = min( max( 1, (int) $page ), $pages );

		return array_slice( array_values( $items ), ( $page - 1 ) * $per, $per );
	}

	/**
	 * Whether a text matches a search term (case-insensitive, empty term matches all).
	 *
	 * @param string $term     Search term.
	 * @param string ...$texts Texts to search in.
	 * @return bool
	 */
	public static function matches( $term, ...$texts ) {
		if ( '' === $term ) {
			return true;
		}

		foreach ( $texts as $text ) {
			if ( false !== mb_stripos( wp_strip_all_tags( (string) $text ), $term ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a MySQL / Y-m-d date lies in a from–to range (either end may be empty).
	 *
	 * @param string $date Date (UTC 'Y-m-d H:i:s' or 'Y-m-d').
	 * @param string $from Y-m-d or ''.
	 * @param string $to   Y-m-d or ''.
	 * @return bool
	 */
	public static function in_range( $date, $from, $to ) {
		if ( '' === $from && '' === $to ) {
			return true;
		}

		$day = $date ? (string) wp_date( 'Y-m-d', (int) strtotime( $date . ' UTC' ) ) : '';

		return '' !== $day && ( '' === $from || $day >= $from ) && ( '' === $to || $day <= $to );
	}

	/**
	 * URL for a tab.
	 *
	 * @param string $tab Tab id.
	 * @return string
	 */
	public static function url( $tab ) {
		return add_query_arg( 'tab', $tab, \ShapeLMS\Core\Pages::get_url( 'dashboard' ) );
	}
}
