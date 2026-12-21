<?php
/**
 * Learn page: button that shows and hides the course content sidebar.
 *
 * Override: theme/shapelms/learn/sidebar-toggle.php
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
<button type="button" class="shapelms-learn__toggle" aria-expanded="true" aria-controls="shapelms-learn-sidebar" data-shapelms-toggle-sidebar>
	<span class="screen-reader-text"><?php esc_html_e( 'Toggle course content', 'shapelms' ); ?></span>
	<span class="shapelms-learn__toggle-icon" aria-hidden="true"></span>
</button>
