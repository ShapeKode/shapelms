<?php
/**
 * Course archive: page title (the term name on category and tag pages).
 *
 * Override: theme/shapelms/archive/title.php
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
$shapelms_title   = is_tax() ? single_term_title( '', false ) : post_type_archive_title( '', false );
?>
<h1 class="shapelms-archive__title"><?php echo esc_html( $shapelms_title ? $shapelms_title : __( 'Courses', 'shapelms' ) ); ?></h1>
