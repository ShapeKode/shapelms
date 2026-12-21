<?php
/**
 * Course archive: shown when no course matches.
 *
 * Override: theme/shapelms/archive/no-courses.php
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
?>
<div class="shapelms-empty">
	<span class="shapelms-empty__icon" aria-hidden="true"></span>
	<h2><?php esc_html_e( 'No courses found', 'shapelms' ); ?></h2>
	<p class="shapelms-muted"><?php esc_html_e( 'Try a different search or remove some filters.', 'shapelms' ); ?></p>
	<?php if ( ! empty( $shapelms_context['active'] ) ) : ?>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( (string) get_post_type_archive_link( \ShapeLMS\Content\PostTypes::COURSE ) ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	<?php endif; ?>
</div>
