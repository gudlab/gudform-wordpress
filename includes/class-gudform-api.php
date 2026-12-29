<?php
/**
 * GudForm REST API client (server-side only).
 *
 * @package GudForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calls https://gudform.com/api/v1 from PHP. The hosted API has no CORS, so
 * the browser must never hold or send the API key.
 */
class GudForm_API {

	const FORMS_TRANSIENT = 'gudform_forms';
	const FORMS_TTL       = 120;

	/**
	 * Option name for the stored API key.
	 *
	 * @var string
	 */
	const OPTION_API_KEY = 'gudform_api_key';

	/**
	 * Returns the stored API key, or an empty string.
	 *
	 * @return string
	 */
	public static function get_api_key() {
		$key = get_option( self::OPTION_API_KEY, '' );
		return is_string( $key ) ? $key : '';
	}

	/**
	 * Whether a key is stored.
	 *
	 * @return bool
	 */
	public static function has_api_key() {
		return '' !== self::get_api_key();
	}

	/**
	 * Masks a key for admin display. Never prints the full secret.
	 *
	 * @param string $key Raw API key.
	 * @return string
	 */
	public static function mask_api_key( $key ) {
		if ( ! is_string( $key ) || strlen( $key ) < 8 ) {
			return '';
		}

		return 'ff_••••••••' . substr( $key, -4 );
	}

	/**
	 * Lists forms for the stored key.
	 *
	 * Successful lists are cached in a transient to stay under GudForm rate
	 * limits (Free: 30 requests per key per minute).
	 *
	 * @param bool $force_refresh Skip the cache.
	 * @return array|WP_Error {
	 *     @type array $forms      List of form objects (id, title, slug, status).
	 *     @type bool  $configured Whether an API key is stored.
	 * }
	 */
	public static function list_forms( $force_refresh = false ) {
		if ( ! self::has_api_key() ) {
			return array(
				'forms'      => array(),
				'configured' => false,
			);
		}

		if ( ! $force_refresh ) {
			$cached = get_transient( self::FORMS_TRANSIENT );
			if ( is_array( $cached ) && isset( $cached['forms'] ) ) {
				$cached['configured'] = true;
				return $cached;
			}
		}

		$response = self::request( '/forms' );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$raw_forms = array();
		if ( isset( $response['forms'] ) && is_array( $response['forms'] ) ) {
			$raw_forms = $response['forms'];
		}

		$forms = array();
		foreach ( $raw_forms as $form ) {
			if ( ! is_array( $form ) ) {
				continue;
			}

			$forms[] = array(
				'id'     => isset( $form['id'] ) ? sanitize_text_field( (string) $form['id'] ) : '',
				'title'  => isset( $form['title'] ) ? sanitize_text_field( (string) $form['title'] ) : '',
				'slug'   => isset( $form['slug'] ) ? sanitize_text_field( (string) $form['slug'] ) : '',
				'status' => isset( $form['status'] ) ? sanitize_text_field( (string) $form['status'] ) : '',
			);
		}

		$payload = array(
			'forms'      => $forms,
			'configured' => true,
		);

		set_transient( self::FORMS_TRANSIENT, $payload, self::FORMS_TTL );

		return $payload;
	}

	/**
	 * Tests the stored key by listing forms (uncached).
	 *
	 * @return array|WP_Error
	 */
	public static function test_connection() {
		$result = self::list_forms( true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result['configured'] ) ) {
			return new WP_Error(
				'gudform_no_api_key',
				__( 'Add an API key and save settings before testing the connection.', 'gudform' ),
				array( 'status' => 400 )
			);
		}

		return $result;
	}

	/**
	 * Drops the cached forms list.
	 *
	 * @return void
	 */
	public static function flush_forms_cache() {
		delete_transient( self::FORMS_TRANSIENT );
	}

	/**
	 * GET an API path with the stored bearer key.
	 *
	 * @param string $path Path beginning with a slash, e.g. /forms.
	 * @return array|WP_Error Decoded JSON object.
	 */
	private static function request( $path ) {
		$key = self::get_api_key();
		if ( '' === $key ) {
			return new WP_Error(
				'gudform_no_api_key',
				__( 'No GudForm API key is stored.', 'gudform' ),
				array( 'status' => 400 )
			);
		}

		$url = GUDFORM_API_BASE . $path;

		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 15,
				'headers'    => array(
					'Authorization' => 'Bearer ' . $key,
					'Accept'        => 'application/json',
				),
				'user-agent' => 'GudForm-WordPress/' . GUDFORM_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'gudform_http_error',
				sprintf(
					/* translators: %s: error message from WordPress HTTP API */
					__( 'Could not reach GudForm: %s', 'gudform' ),
					$response->get_error_message()
				),
				array( 'status' => 502 )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( 401 === $code ) {
			return new WP_Error(
				'gudform_unauthorized',
				__( 'GudForm rejected the API key.', 'gudform' ),
				array( 'status' => 401 )
			);
		}

		if ( 429 === $code ) {
			return new WP_Error(
				'gudform_rate_limited',
				__( 'GudForm rate limit reached. Wait a minute and try again.', 'gudform' ),
				array( 'status' => 429 )
			);
		}

		if ( $code < 200 || $code >= 300 ) {
			$message = __( 'GudForm returned an unexpected error.', 'gudform' );
			if ( is_array( $data ) && isset( $data['error'] ) && is_string( $data['error'] ) ) {
				$message = sanitize_text_field( $data['error'] );
			}

			return new WP_Error(
				'gudform_api_error',
				$message,
				array( 'status' => $code > 0 ? $code : 502 )
			);
		}

		if ( ! is_array( $data ) ) {
			return new WP_Error(
				'gudform_invalid_response',
				__( 'GudForm returned a response that was not JSON.', 'gudform' ),
				array( 'status' => 502 )
			);
		}

		return $data;
	}
}
