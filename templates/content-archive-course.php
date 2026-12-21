<?php
/**
 * Course archive body (also course category and tag pages), without the theme header and
 * footer. Classic themes load it from archive-course.php; block themes from the Course Page
 * Content block.
 *
 * Every section is hooked, so most changes need no copy of this file:
 * - shapelms_archive_header:        title 10, description 20
 * - shapelms_archive_before_layout: filter bar 10 (layout "top")
 * - shapelms_archive_sidebar:       filters 10 (layout "sidebar")
 * - shapelms_archive_content:       toolbar 10, courses or empty state 20, pagination 30
 *
 * Override: theme/shapelms/content-archive-course.php
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context = shapelms_archive_context();
?>
<div class="shapelms-wrap shapelms-archive shapelms-archive--<?php echo esc_attr( $shapelms_context['layout'] ); ?> shapelms-archive--cols-<?php echo esc_attr( (string) $shapelms_context['columns'] ); ?>">
	<header class="shapelms-archive__header">
		<?php
		/**
		 * Archive header: title and description.
		 *
		 * @param array $context Archive context: layout, columns, found, from, to, active.
		 */
		do_action( 'shapelms_archive_header', $shapelms_context );
		?>
	</header>

	<?php
	/**
	 * Fires between the header and the results (the "top" filter bar hooks here).
	 *
	 * @param array $context Archive context.
	 */
	do_action( 'shapelms_archive_before_layout', $shapelms_context );
	?>

	<div class="shapelms-archive__layout">
		<?php if ( 'sidebar' === $shapelms_context['layout'] ) : ?>
			<aside class="shapelms-archive__filters" id="shapelms-archive-filters" aria-label="<?php esc_attr_e( 'Filter courses', 'shapelms' ); ?>">
				<?php
				/**
				 * Archive sidebar: the filters.
				 *
				 * @param array $context Archive context.
				 */
				do_action( 'shapelms_archive_sidebar', $shapelms_context );
				?>
			</aside>
		<?php endif; ?>

		<main class="shapelms-archive__main">
			<?php
			/**
			 * Archive results: toolbar, course grid (or empty state) and pagination.
			 *
			 * @param array $context Archive context.
			 */
			do_action( 'shapelms_archive_content', $shapelms_context );
			?>
		</main>
	</div>
</div>
