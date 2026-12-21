<?php
/**
 * Image choice question: pick the right picture(s).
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
 * Options carry an image (and an optional caption). settings.multiple allows several answers.
 * Answer handling and grading reuse the single and multiple choice types.
 */
class ImageChoice implements QuestionTypeInterface {

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'image_choice';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Image choice', 'shapelms' );
	}

	/**
	 * The type this question behaves like.
	 *
	 * @param Question $question Question.
	 * @return QuestionTypeInterface
	 */
	private function base( Question $question ) {
		return empty( $question->settings['multiple'] ) ? new SingleChoice() : new MultipleChoice();
	}

	/**
	 * Images with captions.
	 *
	 * @param Question $question Question.
	 * @return array<string, mixed>
	 */
	public function public_data( Question $question ) {
		return array(
			'options'  => $question->public_options(),
			'multiple' => ! empty( $question->settings['multiple'] ),
		);
	}

	/**
	 * Sanitize like single / multiple choice.
	 *
	 * @param mixed    $raw      Raw.
	 * @param Question $question Question.
	 * @return mixed
	 */
	public function sanitize_answer( $raw, Question $question ) {
		return $this->base( $question )->sanitize_answer( $raw, $question );
	}

	/**
	 * Grade like single / multiple choice.
	 *
	 * @param mixed    $answer   Answer.
	 * @param Question $question Question.
	 * @return array{is_correct: bool|null, points: float, max_points: float}
	 */
	public function grade( $answer, Question $question ) {
		return $this->base( $question )->grade( $answer, $question );
	}

	/**
	 * Correct option ids.
	 *
	 * @param Question $question Question.
	 * @return mixed
	 */
	public function correct_answer( Question $question ) {
		return $this->base( $question )->correct_answer( $question );
	}
}
