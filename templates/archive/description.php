<?php
/**
 * Course archive: term description, or the catalogue intro.
 *
 * Override: theme/shapelms/archive/description.php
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
<?php if ( is_tax() && term_description() ) : ?>
	<div class="shapelms-archive__description"><?php echo wp_kses_post( term_description() ); ?></div>
<?php else : ?>
	<p class="shapelms-archive__description shapelms-muted"><?php esc_html_e( 'Browse the catalogue, pick a course and start learning today.', 'shapelms' ); ?></p>
<?php endif; ?>
