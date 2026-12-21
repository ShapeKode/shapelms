<?php
/**
 * Learn page: link to the previous item.
 *
 * Override: theme/shapelms/learn/previous.php
 *
 * @var array $args { context: see shapelms_learn_context() }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context = isset( $args['context'] ) ? (array) $args['context'] : shapelms_learn_context();
$shapelms_prev    = $shapelms_context['neighbors']['prev'];
?>
<?php if ( $shapelms_prev ) : ?>
	<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( (string) get_permalink( $shapelms_prev ) ); ?>">&larr; <?php esc_html_e( 'Previous', 'shapelms' ); ?></a>
<?php else : ?>
	<span></span>
<?php endif; ?>
