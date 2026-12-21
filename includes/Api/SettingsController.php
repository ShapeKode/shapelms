<?php
/**
 * Settings endpoints.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Core\Settings;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET/POST /settings.
 */
class SettingsController extends RestController {

	/**
	 * Base.
	 *
	 * @var string
	 */
	protected $rest_base = 'settings';

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$this->route(
			'',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'allow_manager' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => array( $this, 'allow_manager' ),
					'args'                => array(
						'settings' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);

		$this->route(
			'/pages',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_pages' ),
				'permission_callback' => array( $this, 'allow_manager' ),
			)
		);
	}

	/**
	 * Returns schema + values.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings() {
		$schema = \ShapeLMS\Content\SlugConflicts::annotate_schema( Settings::schema() );

		// Full webhook URLs for the Payments tab (the schema only holds the route, it is built before rewrites exist).
		if ( ! empty( $schema['commerce']['gateways'] ) && is_array( $schema['commerce']['gateways'] ) ) {
			foreach ( $schema['commerce']['gateways'] as $id => $gateway ) {
				if ( ! empty( $gateway['webhook'] ) ) {
					$schema['commerce']['gateways'][ $id ]['webhook_url'] = rest_url( $gateway['webhook'] );
				}
			}
		}

		return array(
			'schema' => $schema,
			'values' => Settings::for_client(),
		);
	}

	/**
	 * Saves settings.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>
	 */
	public function save_settings( WP_REST_Request $request ) {
		$input  = $request->get_param( 'settings' );
		$before = \ShapeLMS\Content\SlugConflicts::bases();
		$saved  = Settings::save( is_array( $input ) ? $input : array() );

		// Old course, category and tag URLs keep working through a 301.
		\ShapeLMS\Content\SlugRedirects::remember( $before );

		// Flush on the next request, once every post type has registered with the new slugs.
		// Flushing here would keep stale rules: Pro items (live lessons, assignments) registered
		// their URLs under the old course slug on this request's init.
		delete_option( 'shapelms_rewrite_version' );

		return array(
			'values' => Settings::for_client(),
			'saved'  => (bool) $saved,
			// Fresh conflict warnings for the slug fields.
			'schema' => $this->get_settings()['schema'],
		);
	}

	/**
	 * Page list for page selectors.
	 *
	 * @return array<int, array{id: int, title: string}>
	 */
	public function get_pages() {
		$pages = get_pages( array( 'post_status' => 'publish' ) );
		$list  = array();

		foreach ( (array) $pages as $page ) {
			$list[] = array(
				'id'    => (int) $page->ID,
				'title' => $page->post_title,
			);
		}

		return $list;
	}
}
