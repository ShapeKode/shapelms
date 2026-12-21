<?php
/**
 * Learn page: quiz player.
 *
 * Override: theme/shapelms/learn/quiz.php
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

shapelms_get_template(
	'parts/quiz-player.php',
	array(
		'quiz_id'  => $shapelms_context['item_id'],
		'enrolled' => $shapelms_context['enrolled'],
	)
);
