<?php
/**
 * Course archive: result count, clear link, filter toggle and sort.
 *
 * Override: theme/shapelms/archive/toolbar.php
 *
 * @var array $args { context: layout, columns, found, from, to, active }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context = isset( $args['context'] ) ? (array) $args['context'] : shapelms_archive_context();
$shapelms_found   = (int) $shapelms_context['found'];
$shapelms_active  = (array) $shapelms_context['active'];
?>
<div class="shapelms-archive__toolbar">
	<p class="shapelms-archive__count">
		<?php
		if ( $shapelms_found ) {
			echo esc_html(
				sprintf(
					/* translators: 1: first item, 2: last item, 3: total */
					_n( 'Showing %1$d–%2$d of %3$d course', 'Showing %1$d–%2$d of %3$d courses', $shapelms_found, 'shapelms' ),
					$shapelms_context['from'],
					$shapelms_context['to'],
					$shapelms_found
				)
			);
		} else {
			esc_html_e( 'No courses match your filters', 'shapelms' );
		}
		?>
	</p>

	<div class="shapelms-archive__tools">
		<?php if ( $shapelms_active ) : ?>
			<a class="shapelms-archive__clear" href="<?php echo esc_url( (string) get_post_type_archive_link( \ShapeLMS\Content\PostTypes::COURSE ) ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
		<?php endif; ?>

		<?php if ( 'sidebar' === $shapelms_context['layout'] ) : ?>
			<button type="button" class="shapelms-btn shapelms-btn--secondary shapelms-archive__toggle" data-shapelms-filters-toggle aria-controls="shapelms-archive-filters" aria-expanded="false">
				<?php esc_html_e( 'Filters', 'shapelms' ); ?>
				<?php if ( $shapelms_active ) : ?>
					<span class="shapelms-archive__toggle-count"><?php echo esc_html( (string) count( $shapelms_active ) ); ?></span>
				<?php endif; ?>
			</button>
			<?php shapelms_get_template( 'parts/filters.php', array( 'layout' => 'sort' ) ); ?>
		<?php endif; ?>
	</div>
</div>
