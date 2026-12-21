<?php
/**
 * Course archive: page links.
 *
 * Override: theme/shapelms/archive/pagination.php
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
<nav class="shapelms-pagination">
	<?php
	the_posts_pagination(
		array(
			'prev_text' => '&larr; ' . esc_html__( 'Previous', 'shapelms' ),
			'next_text' => esc_html__( 'Next', 'shapelms' ) . ' &rarr;',
		)
	);
	?>
</nav>
