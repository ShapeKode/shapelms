<?php
/**
 * Learn page: notice shown after a locked lesson sent the learner back here.
 *
 * Override: theme/shapelms/learn/locked-notice.php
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
<p class="shapelms-notice"><?php esc_html_e( 'That lesson is not available yet.', 'shapelms' ); ?></p>
