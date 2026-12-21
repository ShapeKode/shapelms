<?php
/**
 * Files attached to lessons and other curriculum items: kept out of reach of direct links.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Frontend\Frontend;

/**
 * A file added to a lesson's attachments (`_shapelms_attachments`) is moved out of the public
 * uploads path into wp-content/uploads/shapelms-protected-{random}/{attachment id}/, which an
 * .htaccess file closes on Apache (on other servers the folder name cannot be guessed, and the
 * admin is warned until the server blocks it). Every URL WordPress builds for the file, in
 * templates, the media library and the REST API, points to ?shapelms_file={id}, which streams
 * the file only to users who may open one of the items it is attached to, using the same rule
 * as the item page (Frontend::item_access()).
 *
 * The attachment keeps the ids of the items that use it in `_shapelms_protected`; the file stays
 * protected after it is removed from an item (then only editors can download it).
 */
class ProtectedFiles {

	/**
	 * Attachment meta: ids of the items the file is attached to. Present means protected.
	 */
	const META_KEY = '_shapelms_protected';

	/**
	 * Item meta listing the attachment ids.
	 */
	const ITEM_META = '_shapelms_attachments';

	/**
	 * Query arg of the download endpoint.
	 */
	const QUERY_ARG = 'shapelms_file';

	/**
	 * Query arg naming an image sub-size file of the attachment.
	 */
	const VARIANT_ARG = 'shapelms_variant';

	/**
	 * Option: folder name inside uploads.
	 */
	const DIR_OPTION = 'shapelms_protected_dir';

	/**
	 * Option: set once the files attached before this feature existed have been moved.
	 */
	const BACKFILL_OPTION = 'shapelms_protected_backfilled';

	/**
	 * Files moved per admin request while backfilling.
	 */
	const BACKFILL_BATCH = 20;

	/**
	 * Front end, for the item access rule.
	 *
	 * @var Frontend
	 */
	private $frontend;

	/**
	 * Folders of attachments being deleted in this request.
	 *
	 * @var string[]
	 */
	private $deleted_dirs = array();

	/**
	 * Constructor.
	 *
	 * @param Frontend $frontend Front end.
	 */
	public function __construct( Frontend $frontend ) {
		$this->frontend = $frontend;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'added_post_meta', array( $this, 'on_item_meta' ), 10, 4 );
		add_action( 'updated_post_meta', array( $this, 'on_item_meta' ), 10, 4 );
		add_filter( 'wp_get_attachment_url', array( $this, 'filter_url' ), 99, 2 );
		add_filter( 'image_downsize', array( $this, 'downsize' ), 10, 3 );
		add_filter( 'wp_calculate_image_srcset', array( $this, 'srcset' ), 10, 5 );
		add_filter( 'rest_prepare_attachment', array( $this, 'rest_attachment' ), 10, 2 );
		add_action( 'wp_loaded', array( $this, 'serve' ) );
		add_action( 'delete_attachment', array( $this, 'on_delete' ) );

		if ( is_admin() ) {
			add_action( 'admin_init', array( $this, 'backfill' ) );
		}
	}

	/**
	 * Protects the files when an item's attachment list is saved (builder, REST, import, code).
	 *
	 * @param int    $meta_id    Meta id.
	 * @param int    $object_id  Post id.
	 * @param string $meta_key   Meta key.
	 * @param mixed  $meta_value Value.
	 * @return void
	 */
	public function on_item_meta( $meta_id, $object_id, $meta_key, $meta_value ) {
		if ( self::ITEM_META !== $meta_key || ! is_array( $meta_value ) ) {
			return;
		}

		if ( ! in_array( get_post_type( (int) $object_id ), Curriculum::item_post_types(), true ) ) {
			return;
		}

		foreach ( array_map( 'absint', $meta_value ) as $attachment_id ) {
			if ( $attachment_id ) {
				self::protect( $attachment_id, (int) $object_id );
			}
		}
	}

	/**
	 * Marks an attachment as used by an item and moves its files into the protected folder.
	 *
	 * @param int $attachment_id Attachment id.
	 * @param int $item_id       Item id.
	 * @return bool Whether the files are in the protected folder.
	 */
	public static function protect( $attachment_id, $item_id ) {
		$attachment_id = (int) $attachment_id;

		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return false;
		}

		$items = self::items( $attachment_id );
		if ( ! in_array( (int) $item_id, $items, true ) ) {
			$items[] = (int) $item_id;
			update_post_meta( $attachment_id, self::META_KEY, $items );
		}

		return self::is_moved( $attachment_id ) || self::move( $attachment_id );
	}

	/**
	 * Whether an attachment is protected (its URLs point to the download endpoint).
	 *
	 * @param int $attachment_id Attachment id.
	 * @return bool
	 */
	public static function is_protected( $attachment_id ) {
		return (bool) get_post_meta( (int) $attachment_id, self::META_KEY, true );
	}

	/**
	 * Ids of the items an attachment was added to.
	 *
	 * @param int $attachment_id Attachment id.
	 * @return int[]
	 */
	public static function items( $attachment_id ) {
		$items = get_post_meta( (int) $attachment_id, self::META_KEY, true );

		return is_array( $items ) ? array_values( array_filter( array_map( 'absint', $items ) ) ) : array();
	}

	/**
	 * Download URL of a protected attachment.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $variant       Image sub-size file name, '' for the file itself.
	 * @return string
	 */
	public static function url( $attachment_id, $variant = '' ) {
		$args = array( self::QUERY_ARG => (int) $attachment_id );

		if ( '' !== $variant ) {
			$args[ self::VARIANT_ARG ] = rawurlencode( $variant );
		}

		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * Absolute path of the protected folder, '' when uploads are unavailable.
	 *
	 * @param bool $create Create and close the folder when missing.
	 * @return string
	 */
	public static function base( $create = false ) {
		$uploads = wp_upload_dir( null, false );

		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return '';
		}

		$name = (string) get_option( self::DIR_OPTION, '' );

		if ( ! preg_match( '/^shapelms-protected-[a-z0-9]{16}$/', $name ) ) {
			if ( ! $create ) {
				return '';
			}
			$name = 'shapelms-protected-' . strtolower( wp_generate_password( 16, false ) );
			update_option( self::DIR_OPTION, $name, false );
		}

		$base = wp_normalize_path( trailingslashit( (string) $uploads['basedir'] ) . $name );

		if ( $create ) {
			if ( ! is_dir( $base ) ) {
				wp_mkdir_p( $base );
			}
			self::close_folder( $base, true );
		}

		return $base;
	}

	/**
	 * Whether the attachment's file is inside the protected folder.
	 *
	 * @param int $attachment_id Attachment id.
	 * @return bool
	 */
	public static function is_moved( $attachment_id ) {
		$base = self::base();
		$file = get_attached_file( (int) $attachment_id, true );

		return $base && $file && 0 === strpos( wp_normalize_path( $file ), trailingslashit( $base ) );
	}

	/**
	 * Moves the file, its image sub-sizes and the original image into {base}/{attachment id}/.
	 *
	 * @param int $attachment_id Attachment id.
	 * @return bool
	 */
	private static function move( $attachment_id ) {
		$filesystem = shapelms_filesystem();
		$old        = get_attached_file( $attachment_id, true );
		$base       = self::base( true );

		if ( ! $filesystem || ! $old || ! $base || ! file_exists( $old ) ) {
			return false;
		}

		$dir = $base . '/' . $attachment_id;
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		self::close_folder( $dir, false );

		$old_dir = dirname( $old );
		$main    = wp_basename( $old );

		if ( ! $filesystem->move( $old, $dir . '/' . $main, true ) ) {
			return false;
		}

		$meta = wp_get_attachment_metadata( $attachment_id );

		foreach ( self::variants( $meta ) as $name ) {
			if ( $name !== $main && file_exists( $old_dir . '/' . $name ) ) {
				$filesystem->move( $old_dir . '/' . $name, $dir . '/' . $name, true );
			}
		}

		// Stored relative to uploads, as WordPress does: an absolute path built here would not match
		// the uploads base on Windows (mixed slashes) and get_attached_file() would prefix it twice.
		$relative = wp_basename( $base ) . '/' . $attachment_id . '/' . $main;
		update_attached_file( $attachment_id, $relative );

		if ( is_array( $meta ) && ! empty( $meta['file'] ) ) {
			$meta['file'] = $relative;
			wp_update_attachment_metadata( $attachment_id, $meta );
		}

		return true;
	}

	/**
	 * File names of an attachment's image sub-sizes and original image.
	 *
	 * @param mixed $meta Attachment metadata.
	 * @return string[]
	 */
	private static function variants( $meta ) {
		$names = array();

		if ( ! is_array( $meta ) ) {
			return $names;
		}

		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $size ) {
				if ( is_array( $size ) && ! empty( $size['file'] ) ) {
					$names[] = wp_basename( (string) $size['file'] );
				}
			}
		}

		if ( ! empty( $meta['original_image'] ) ) {
			$names[] = wp_basename( (string) $meta['original_image'] );
		}

		return array_values( array_unique( $names ) );
	}

	/**
	 * Writes the files that close a folder: index.php everywhere, .htaccess at the base.
	 *
	 * @param string $dir      Folder.
	 * @param bool   $htaccess Also write .htaccess.
	 * @return void
	 */
	private static function close_folder( $dir, $htaccess ) {
		$filesystem = shapelms_filesystem();

		if ( ! $filesystem || ! is_dir( $dir ) ) {
			return;
		}

		if ( ! file_exists( $dir . '/index.php' ) ) {
			$filesystem->put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n", FS_CHMOD_FILE );
		}

		if ( $htaccess && ! file_exists( $dir . '/.htaccess' ) ) {
			$filesystem->put_contents(
				$dir . '/.htaccess',
				"# ShapeLMS: lesson files, served only through a permission check.\nOptions -Indexes\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n",
				FS_CHMOD_FILE
			);
		}
	}

	/**
	 * Removes the empty {base}/{attachment id}/ folder once WordPress has deleted the files, which
	 * happens after this action in wp_delete_attachment().
	 *
	 * @param int $attachment_id Attachment id.
	 * @return void
	 */
	public function on_delete( $attachment_id ) {
		if ( ! self::is_moved( (int) $attachment_id ) ) {
			return;
		}

		$dir = dirname( wp_normalize_path( (string) get_attached_file( (int) $attachment_id, true ) ) );

		if ( wp_basename( $dir ) === (string) (int) $attachment_id ) {
			if ( ! $this->deleted_dirs ) {
				add_action( 'shutdown', array( $this, 'remove_deleted_dirs' ) );
			}
			$this->deleted_dirs[] = $dir;
		}
	}

	/**
	 * Removes the folders noted by on_delete() when nothing but index.php is left in them.
	 *
	 * @return void
	 */
	public function remove_deleted_dirs() {
		$filesystem = shapelms_filesystem();

		foreach ( $filesystem ? $this->deleted_dirs : array() as $dir ) {
			$left = $filesystem->dirlist( $dir );

			if ( is_array( $left ) && array( 'index.php' ) === array_keys( $left ) ) {
				$filesystem->delete( $dir, true );
			}
		}
	}

	/**
	 * Points the URL of a protected attachment to the download endpoint.
	 *
	 * @param string $url           URL.
	 * @param int    $attachment_id Attachment id.
	 * @return string
	 */
	public function filter_url( $url, $attachment_id ) {
		return self::is_protected( (int) $attachment_id ) ? self::url( (int) $attachment_id ) : $url;
	}

	/**
	 * Image sizes of a protected image go through the endpoint too (media library thumbnails).
	 *
	 * @param array<int, mixed>|false $downsize      Short-circuit value.
	 * @param int                     $attachment_id Attachment id.
	 * @param string|int[]            $size          Size.
	 * @return array<int, mixed>|false
	 */
	public function downsize( $downsize, $attachment_id, $size ) {
		if ( false !== $downsize || ! self::is_protected( (int) $attachment_id ) || ! wp_attachment_is_image( (int) $attachment_id ) ) {
			return $downsize;
		}

		$meta         = wp_get_attachment_metadata( (int) $attachment_id );
		$intermediate = 'full' !== $size ? image_get_intermediate_size( (int) $attachment_id, $size ) : false;

		if ( $intermediate && ! empty( $intermediate['file'] ) ) {
			return array( self::url( (int) $attachment_id, wp_basename( (string) $intermediate['file'] ) ), (int) $intermediate['width'], (int) $intermediate['height'], true );
		}

		return array(
			self::url( (int) $attachment_id ),
			is_array( $meta ) ? (int) $meta['width'] : 0,
			is_array( $meta ) ? (int) $meta['height'] : 0,
			false,
		);
	}

	/**
	 * No srcset for protected images: its URLs would be built from the file path.
	 *
	 * @param array<int, mixed>|false $sources       Sources.
	 * @param int[]                   $size_array    Size.
	 * @param string                  $image_src     Src.
	 * @param array<string, mixed>    $image_meta    Meta.
	 * @param int                     $attachment_id Attachment id.
	 * @return array<int, mixed>|false
	 */
	public function srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id ) {
		return self::is_protected( (int) $attachment_id ) ? false : $sources;
	}

	/**
	 * The REST API keeps the file path of a protected attachment from users who cannot edit it.
	 *
	 * @param \WP_REST_Response $response Response.
	 * @param \WP_Post          $post     Attachment.
	 * @return \WP_REST_Response
	 */
	public function rest_attachment( $response, $post ) {
		if ( ! $response instanceof \WP_REST_Response || ! self::is_protected( (int) $post->ID ) || current_user_can( 'edit_post', (int) $post->ID ) ) {
			return $response;
		}

		$data = $response->get_data();

		if ( isset( $data['media_details'] ) && is_array( $data['media_details'] ) ) {
			unset( $data['media_details']['file'], $data['media_details']['original_image'] );
		}
		if ( isset( $data['guid'] ) ) {
			$data['guid'] = array( 'rendered' => self::url( (int) $post->ID ) );
		}

		$response->set_data( $data );

		return $response;
	}

	/**
	 * Download endpoint: ?shapelms_file={attachment id}[&shapelms_variant={sub-size file}].
	 * A read-only GET: the user's own login decides access, so there is no nonce.
	 *
	 * @return void
	 */
	public function serve() {
		$attachment_id = shapelms_query_int( self::QUERY_ARG );

		if ( ! $attachment_id || is_admin() || wp_doing_ajax() ) {
			return;
		}

		if ( 'attachment' !== get_post_type( $attachment_id ) || ! self::is_protected( $attachment_id ) ) {
			self::fail( 404 );
		}

		$access = $this->access( get_current_user_id(), $attachment_id );

		if ( 'login' === $access ) {
			nocache_headers();
			wp_safe_redirect( shapelms_login_url( self::url( $attachment_id ) ) );
			exit;
		}

		if ( 'open' !== $access ) {
			self::fail( 403 );
		}

		self::stream( $attachment_id, sanitize_file_name( shapelms_query_arg( self::VARIANT_ARG ) ) );
	}

	/**
	 * Whether a user may download a protected attachment.
	 *
	 * Editors of the file or of an item that lists it always may. Anyone else needs one published
	 * item that still lists the file and that they may open.
	 *
	 * @param int $user_id       User id.
	 * @param int $attachment_id Attachment id.
	 * @return string open | login | denied
	 */
	public function access( $user_id, $attachment_id ) {
		if ( $user_id && user_can( $user_id, 'edit_post', $attachment_id ) ) {
			return 'open';
		}

		$login = false;

		foreach ( self::items( $attachment_id ) as $item_id ) {
			$listed = get_post_meta( $item_id, self::ITEM_META, true );

			if ( ! is_array( $listed ) || ! in_array( $attachment_id, array_map( 'absint', $listed ), true ) ) {
				continue;
			}

			if ( $user_id && user_can( $user_id, 'edit_post', $item_id ) ) {
				return 'open';
			}

			if ( 'publish' !== get_post_status( $item_id ) ) {
				continue;
			}

			$result = $this->frontend->item_access( $user_id, $item_id );

			if ( 'open' === $result ) {
				return 'open';
			}
			if ( 'login' === $result ) {
				$login = true;
			}
		}

		return $login ? 'login' : 'denied';
	}

	/**
	 * Sends the file and ends the request.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $variant       Image sub-size file name, '' for the file itself.
	 * @return void
	 */
	private static function stream( $attachment_id, $variant ) {
		$path = get_attached_file( $attachment_id );

		if ( $path && '' !== $variant ) {
			if ( ! in_array( $variant, self::variants( wp_get_attachment_metadata( $attachment_id ) ), true ) ) {
				self::fail( 404 );
			}
			$path = dirname( $path ) . '/' . $variant;
		}

		if ( ! $path || ! is_file( $path ) || ! is_readable( $path ) ) {
			self::fail( 404 );
		}

		$type = wp_check_filetype( $path );
		$mime = $type['type'] ? (string) $type['type'] : 'application/octet-stream';
		$name = str_replace( array( '"', "\r", "\n" ), '', wp_basename( $path ) );
		// Only raster images open in the browser; anything else (SVG, HTML, PDF, ...) downloads.
		$inline = in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif' ), true );

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Length: ' . (string) filesize( $path ) );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, nofollow' );

		$file = new \SplFileObject( $path, 'rb' );
		$file->fpassthru();
		exit;
	}

	/**
	 * Ends the request with an error page.
	 *
	 * @param int $status HTTP status.
	 * @return void
	 */
	private static function fail( $status ) {
		nocache_headers();
		wp_die(
			esc_html( 404 === $status ? __( 'This file does not exist.', 'shapelms' ) : __( 'You do not have access to this file.', 'shapelms' ) ),
			esc_html( 404 === $status ? __( 'File not found', 'shapelms' ) : __( 'Access denied', 'shapelms' ) ),
			array(
				'response'  => (int) $status,
				'back_link' => true,
			)
		);
	}

	/**
	 * Moves the files that were attached before this protection existed, a batch per admin request.
	 *
	 * @return void
	 */
	public function backfill() {
		if ( get_option( self::BACKFILL_OPTION ) || ! current_user_can( 'edit_posts' ) || wp_doing_ajax() ) {
			return;
		}

		$item_ids = get_posts(
			array(
				'post_type'     => Curriculum::item_post_types(),
				'post_status'   => 'any',
				'meta_key'      => self::ITEM_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time backfill.
				'numberposts'   => -1,
				'fields'        => 'ids',
				'no_found_rows' => true,
			)
		);

		$budget = self::BACKFILL_BATCH;

		foreach ( $item_ids as $item_id ) {
			$listed = get_post_meta( (int) $item_id, self::ITEM_META, true );

			foreach ( is_array( $listed ) ? array_map( 'absint', $listed ) : array() as $attachment_id ) {
				if ( ! $attachment_id || ( self::is_moved( $attachment_id ) && in_array( (int) $item_id, self::items( $attachment_id ), true ) ) ) {
					continue;
				}

				$was_moved = self::is_moved( $attachment_id );

				if ( self::protect( $attachment_id, (int) $item_id ) && ! $was_moved ) {
					--$budget;
				}

				if ( $budget <= 0 ) {
					return;
				}
			}
		}

		update_option( self::BACKFILL_OPTION, 1, false );
	}
}
