<?php
/**
 * Plugin REST routes that proxy GudForm from PHP.
 *
 * @package GudForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers /gudform/v1/forms and /gudform/v1/connection.
 */
class GudForm_Rest {

	const NAMESPACE = 'gudform/v1';

	/**
	 * Hooks rest_api_init.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/forms',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_forms' ),
				'permission_callback' => array( $this, 'can_edit_posts' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/connection',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'test_connection' ),
				'permission_callback' => array( $this, 'can_manage_options' ),
			)
		);
	}

	/**
	 * Gutenberg form picker: editors can list forms, never the API key.
	 *
	 * @return bool
	 */
	public function can_edit_posts() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Test connection is limited to administrators.
	 *
	 * @return bool
	 */
	public function can_manage_options() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET /gudform/v1/forms
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_forms() {
		$result = GudForm_API::list_forms();
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * POST /gudform/v1/connection
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function test_connection() {
		$result = GudForm_API::test_connection();
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$count = isset( $result['forms'] ) && is_array( $result['forms'] ) ? count( $result['forms'] ) : 0;

		return rest_ensure_response(
			array(
				'ok'         => true,
				'configured' => true,
				'count'      => $count,
				'message'    => sprintf(
					/* translators: %d: number of forms */
					_n(
						'Connected. %d form is available.',
						'Connected. %d forms are available.',
						$count,
						'gudform'
					),
					$count
				),
			)
		);
	}
}
