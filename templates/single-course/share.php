<?php
/**
 * Single course: share buttons below the enroll box (copy link and social networks).
 *
 * Override: theme/shapelms/single-course/share.php
 *
 * @var array $args { course_id, course }
 *
 * @package ShapeLMS
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_course_id = isset( $args['course_id'] ) ? (int) $args['course_id'] : get_the_ID();
$shapelms_url       = (string) get_permalink( $shapelms_course_id );
$shapelms_title     = wp_strip_all_tags( get_the_title( $shapelms_course_id ) );
$shapelms_networks  = array(
	'facebook' => array(
		'label' => __( 'Facebook', 'shapelms' ),
		'url'   => add_query_arg( 'u', rawurlencode( $shapelms_url ), 'https://www.facebook.com/sharer/sharer.php' ),
	),
	'x'        => array(
		'label' => __( 'X', 'shapelms' ),
		'url'   => add_query_arg(
			array(
				'url'  => rawurlencode( $shapelms_url ),
				'text' => rawurlencode( $shapelms_title ),
			),
			'https://x.com/intent/post'
		),
	),
	'linkedin' => array(
		'label' => __( 'LinkedIn', 'shapelms' ),
		'url'   => add_query_arg( 'url', rawurlencode( $shapelms_url ), 'https://www.linkedin.com/sharing/share-offsite/' ),
	),
	'whatsapp' => array(
		'label' => __( 'WhatsApp', 'shapelms' ),
		'url'   => add_query_arg( 'text', rawurlencode( $shapelms_title . ' ' . $shapelms_url ), 'https://wa.me/' ),
	),
	'email'    => array(
		'label' => __( 'Email', 'shapelms' ),
		'url'   => 'mailto:?subject=' . rawurlencode( $shapelms_title ) . '&body=' . rawurlencode( $shapelms_url ),
	),
);

/**
 * Filters the share links on the course page.
 *
 * @param array<string, array{label: string, url: string}> $networks  Network key => label and share URL.
 * @param int                                               $course_id Course id.
 * @param string                                            $url       Course URL.
 */
$shapelms_networks = (array) apply_filters( 'shapelms_course_share_links', $shapelms_networks, $shapelms_course_id, $shapelms_url );
?>
<div class="shapelms-share">
	<p class="shapelms-share__title"><?php esc_html_e( 'Share this course', 'shapelms' ); ?></p>
	<div class="shapelms-share__links">
		<button type="button" class="shapelms-share__link shapelms-share__link--copy" data-shapelms-copy="<?php echo esc_url( $shapelms_url ); ?>" data-copied-text="<?php esc_attr_e( 'Link copied', 'shapelms' ); ?>">
			<span class="shapelms-share__label"><?php esc_html_e( 'Copy link', 'shapelms' ); ?></span>
		</button>
		<?php foreach ( $shapelms_networks as $shapelms_key => $shapelms_network ) : ?>
			<a class="shapelms-share__link shapelms-share__link--<?php echo esc_attr( sanitize_html_class( (string) $shapelms_key ) ); ?>" href="<?php echo esc_url( $shapelms_network['url'], array( 'http', 'https', 'mailto' ) ); ?>" target="_blank" rel="noopener noreferrer nofollow">
				<span class="shapelms-share__label"><?php echo esc_html( $shapelms_network['label'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</div>
