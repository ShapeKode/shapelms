<?php
/**
 * Learn page: lesson or quiz title.
 *
 * Override: theme/shapelms/learn/title.php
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
<h1 class="shapelms-learn__title"><?php the_title(); ?></h1>
