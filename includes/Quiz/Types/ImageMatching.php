<?php
/**
 * Image matching question: match each picture to the right label.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Quiz\Types;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Quiz\Question;
use ShapeLMS\Quiz\QuestionTypeInterface;

/**
 * Options hold the pictures (text = alt text); correct[i] is the label for options[i];
 * settings.distractors adds wrong labels to choose from. Each right pair earns its share of the
 * points.
 */
class ImageMatching implements QuestionTypeInterface {

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'image_matching';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Image matching', 'shapelms' );
	}

	/**
	 * Picture id => its correct label.
	 *
	 * @param Question $question Question.
	 * @return array<string, string>
	 */
	protected function pairs( Question $question ) {
		$pairs = array();

		foreach ( array_values( $question->options ) as $i => $option ) {
			$id    = isset( $option['id'] ) ? (string) $option['id'] : '';
			$match = isset( $question->correct[ $i ] ) ? trim( (string) $question->correct[ $i ] ) : '';
			if ( '' !== $id && '' !== $match ) {
				$pairs[ $id ] = $match;
			}
		}

		return $pairs;
	}

	/**
	 * Every label students can pick from.
	 *
	 * @param Question $question Question.
	 * @return string[]
	 */
	protected function choices( Question $question ) {
		$extra = isset( $question->settings['distractors'] ) ? (array) $question->settings['distractors'] : array();
		$all   = array_merge( array_values( $this->pairs( $question ) ), array_map( 'strval', $extra ) );

		return array_values(
			array_unique(
				array_filter(
					array_map( 'trim', $all ),
					static function ( $choice ) {
						return '' !== $choice;
					}
				)
			)
		);
	}

	/**
	 * Pictures plus the labels in a shuffled order.
	 *
	 * @param Question $question Question.
	 * @return array<string, mixed>
	 */
	public function public_data( Question $question ) {
		$pairs   = $this->pairs( $question );
		$prompts = array();

		foreach ( $question->public_options() as $option ) {
			if ( isset( $pairs[ $option['id'] ] ) ) {
				$prompts[] = array(
					'id'    => $option['id'],
					'text'  => $option['text'],
					'image' => $option['image'],
				);
			}
		}

		return array(
			'prompts' => $prompts,
			// Plain strings: the quiz player inserts them with textContent, never as HTML.
			'choices' => self::shuffle( $this->choices( $question ), $question->id() ),
		);
	}

	/**
	 * Picture id => chosen label (only known pictures and known labels).
	 *
	 * @param mixed    $raw      Raw.
	 * @param Question $question Question.
	 * @return array<string, string>|null
	 */
	public function sanitize_answer( $raw, Question $question ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}

		$pairs   = $this->pairs( $question );
		$choices = array_map( 'shapelms_sanitize_plain_text', $this->choices( $question ) );
		$clean   = array();

		foreach ( $raw as $prompt => $choice ) {
			$prompt = sanitize_key( (string) $prompt );
			$choice = trim( shapelms_sanitize_plain_text( (string) $choice ) );
			if ( isset( $pairs[ $prompt ] ) && in_array( $choice, $choices, true ) ) {
				$clean[ $prompt ] = $choice;
			}
		}

		return $clean ? $clean : null;
	}

	/**
	 * A share of the points for each right pair.
	 *
	 * @param mixed    $answer   Answer.
	 * @param Question $question Question.
	 * @return array{is_correct: bool, points: float, max_points: float}
	 */
	public function grade( $answer, Question $question ) {
		$pairs  = $this->pairs( $question );
		$answer = is_array( $answer ) ? $answer : array();
		$hits   = 0;

		foreach ( $pairs as $prompt => $match ) {
			if ( isset( $answer[ $prompt ] ) && shapelms_sanitize_plain_text( $match ) === (string) $answer[ $prompt ] ) {
				++$hits;
			}
		}

		return array(
			'is_correct' => $pairs && count( $pairs ) === $hits,
			'points'     => $pairs ? (float) round( $question->points * ( $hits / count( $pairs ) ), 2 ) : 0.0,
			'max_points' => $question->points,
		);
	}

	/**
	 * Right pairs.
	 *
	 * @param Question $question Question.
	 * @return array<string, string>
	 */
	public function correct_answer( Question $question ) {
		return array_map( 'shapelms_sanitize_plain_text', $this->pairs( $question ) );
	}

	/**
	 * Seeded shuffle: the same question always shows the same order (a reload doesn't reshuffle),
	 * different from the stored order when it can be, without touching PHP's global random state.
	 *
	 * @param string[] $items Items.
	 * @param int      $seed  Seed (the question id).
	 * @return string[]
	 */
	public static function shuffle( array $items, $seed ) {
		$items = array_values( $items );

		if ( count( $items ) < 2 ) {
			return $items;
		}

		$out = $items;
		// Keyed with the site salt, so a student who knows the question id can't replay the shuffle.
		$state = (int) hexdec( substr( wp_hash( 'shapelms_shuffle|' . (int) $seed ), 0, 7 ) );

		for ( $i = count( $out ) - 1; $i > 0; $i-- ) {
			$state = ( $state * 1664525 + 1013904223 ) % 4294967296;
			$j     = $state % ( $i + 1 );
			$tmp   = $out[ $i ];

			$out[ $i ] = $out[ $j ];
			$out[ $j ] = $tmp;
		}

		if ( $out === $items ) {
			$out = array_merge( array_slice( $items, 1 ), array( $items[0] ) );
		}

		return $out;
	}
}
