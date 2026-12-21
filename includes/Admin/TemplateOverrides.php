<?php
/**
 * Outdated theme template notice.
 *
 * Every ShapeLMS template carries an "@version" line in its header. When a theme overrides a
 * template and its copy has an older version (or none), the theme may miss markup or fixes the
 * plugin's template has since received: this class lists those copies in an admin notice.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Admin;

use ShapeLMS\Core\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds outdated template overrides and shows them to managers.
 */
class TemplateOverrides {

	/**
	 * User meta key holding the hash of the list the user dismissed.
	 */
	const DISMISSED_META = 'shapelms_dismissed_outdated_templates';

	/**
	 * Page templates, which themes may also keep in their root folder.
	 *
	 * @var string[]
	 */
	const PAGE_TEMPLATES = array(
		'single-course.php',
		'single-course-password.php',
		'archive-course.php',
		'learn.php',
		'auth-page.php',
	);

	/**
	 * Hooks the notice and its dismiss link.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'admin_init', array( $this, 'maybe_dismiss' ) );
	}

	/**
	 * Template folders to compare against, keyed by the prefix their templates are requested
	 * with ("" for ShapeLMS, "pro/" for ShapeLMS Pro).
	 *
	 * @return array<string, string>
	 */
	public static function directories() {
		/**
		 * Filters the template folders checked for outdated theme copies.
		 *
		 * @param array<string, string> $dirs Request prefix => absolute folder path.
		 */
		$dirs = apply_filters( 'shapelms_template_directories', array( '' => SHAPELMS_DIR . 'templates/' ) );

		return is_array( $dirs ) ? $dirs : array();
	}

	/**
	 * Theme copies of ShapeLMS templates.
	 *
	 * @return array<int, array{template: string, file: string, theme_version: string, core_version: string, outdated: bool}>
	 */
	public static function overrides() {
		$found = array();

		foreach ( self::directories() as $prefix => $dir ) {
			$dir = trailingslashit( $dir );

			foreach ( self::files( $dir ) as $relative ) {
				$template = $prefix . $relative;
				$file     = shapelms_find_theme_template( $template, in_array( $template, self::PAGE_TEMPLATES, true ) );

				if ( ! $file ) {
					continue;
				}

				$core_version  = self::file_version( $dir . $relative );
				$theme_version = self::file_version( $file );

				$found[] = array(
					'template'      => $template,
					'file'          => $file,
					'theme_version' => $theme_version,
					'core_version'  => $core_version,
					'outdated'      => '' !== $core_version && ( '' === $theme_version || version_compare( $theme_version, $core_version, '<' ) ),
				);
			}
		}

		return $found;
	}

	/**
	 * Theme copies older than the plugin's template.
	 *
	 * @return array<int, array{template: string, file: string, theme_version: string, core_version: string, outdated: bool}>
	 */
	public static function outdated() {
		return array_values(
			array_filter(
				self::overrides(),
				static function ( $item ) {
					return $item['outdated'];
				}
			)
		);
	}

	/**
	 * Reads the "@version" line from a template header.
	 *
	 * @param string $file Absolute file path.
	 * @return string Version, or "" when the file has none.
	 */
	public static function file_version( $file ) {
		$filesystem = shapelms_filesystem();

		if ( ! $filesystem || ! is_readable( $file ) ) {
			return '';
		}

		// Headers sit at the top: 8 KB is plenty, as in get_file_data().
		$head = substr( (string) $filesystem->get_contents( $file ), 0, 8192 );

		if ( preg_match( '/^[ \t\/*#@]*@version\s+([0-9A-Za-z.\-]+)/mi', $head, $match ) ) {
			return $match[1];
		}

		return '';
	}

	/**
	 * Admin notice for managers while the theme has outdated copies.
	 *
	 * @return void
	 */
	public function notice() {
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			return;
		}

		$outdated = self::outdated();

		if ( ! $outdated ) {
			return;
		}

		$hash = self::hash( $outdated );

		if ( get_user_meta( get_current_user_id(), self::DISMISSED_META, true ) === $hash ) {
			return;
		}

		$theme_root = wp_normalize_path( get_theme_root() ) . '/';
		$items      = array();

		foreach ( $outdated as $item ) {
			$items[] = sprintf(
				/* translators: 1: theme file path, 2: theme copy version, 3: plugin template version. */
				__( '%1$s — version %2$s, the plugin’s template is %3$s', 'shapelms' ),
				str_replace( $theme_root, '', wp_normalize_path( $item['file'] ) ),
				'' === $item['theme_version'] ? __( 'unknown', 'shapelms' ) : $item['theme_version'],
				$item['core_version']
			);
		}

		$dismiss = wp_nonce_url( add_query_arg( 'shapelms-dismiss-templates', $hash ), 'shapelms_dismiss_templates' );

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p><ul class="ul-disc"><li>%3$s</li></ul><p>%4$s</p><p><a href="%5$s">%6$s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %s: theme name. */
					__( 'ShapeLMS: your theme (%s) has outdated copies of some ShapeLMS template files.', 'shapelms' ),
					wp_get_theme()->get( 'Name' )
				)
			),
			esc_html__( 'These copies may miss markup or fixes from the plugin’s current templates. Compare each file with the one in the plugin’s templates folder, copy over the changes, then set its @version line to the new version.', 'shapelms' ),
			implode( '</li><li>', array_map( 'esc_html', $items ) ),
			shapelms_template_debug_mode()
				? esc_html__( 'SHAPELMS_TEMPLATE_DEBUG_MODE is on, so these copies are not loaded right now.', 'shapelms' )
				: '',
			esc_url( $dismiss ),
			esc_html__( 'Dismiss until the list changes', 'shapelms' )
		);
	}

	/**
	 * Saves the dismissal for the current list.
	 *
	 * @return void
	 */
	public function maybe_dismiss() {
		$hash = filter_input( INPUT_GET, 'shapelms-dismiss-templates', FILTER_SANITIZE_SPECIAL_CHARS );

		if ( ! is_string( $hash ) || '' === $hash || ! current_user_can( Capabilities::MANAGE ) ) {
			return;
		}

		check_admin_referer( 'shapelms_dismiss_templates' );

		update_user_meta( get_current_user_id(), self::DISMISSED_META, sanitize_key( $hash ) );

		wp_safe_redirect( remove_query_arg( array( 'shapelms-dismiss-templates', '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Identifies a list, so a new outdated file brings the notice back.
	 *
	 * @param array<int, array<string, mixed>> $outdated Outdated copies.
	 * @return string
	 */
	private static function hash( array $outdated ) {
		$parts = array( get_stylesheet() );

		foreach ( $outdated as $item ) {
			$parts[] = $item['template'] . '@' . $item['theme_version'] . '>' . $item['core_version'];
		}

		return md5( implode( '|', $parts ) );
	}

	/**
	 * PHP files in a template folder, relative to it.
	 *
	 * @param string $dir Folder, with a trailing slash.
	 * @return string[]
	 */
	private static function files( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return array();
		}

		$files    = array();
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );

		foreach ( $iterator as $file ) {
			if ( $file->isFile() && 'php' === strtolower( $file->getExtension() ) ) {
				$files[] = ltrim( str_replace( wp_normalize_path( $dir ), '', wp_normalize_path( $file->getPathname() ) ), '/' );
			}
		}

		sort( $files );

		return $files;
	}
}
