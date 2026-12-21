<?php
/**
 * Learn page: link to the student dashboard.
 *
 * Override: theme/shapelms/learn/exit-link.php
 *
 * @var array $args { context: see shapelms_learn_context() }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<a class="shapelms-learn__exit" href="<?php echo esc_url( \ShapeLMS\Core\Pages::get_url( 'dashboard' ) ); ?>"><?php esc_html_e( 'Dashboard', 'shapelms' ); ?></a>
