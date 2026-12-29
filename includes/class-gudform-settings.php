<?php
/**
 * Settings page (Settings > GudForm).
 *
 * @package GudForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the API key option and the settings screen.
 */
class GudForm_Settings {

	const PAGE_SLUG    = 'gudform';
	const OPTION_GROUP = 'gudform';

	/**
	 * Hooks admin UI.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GUDFORM_PLUGIN_FILE ), array( $this, 'plugin_links' ) );
	}

	/**
	 * Registers the API key setting.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::OPTION_GROUP,
			GudForm_API::OPTION_API_KEY,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_api_key' ),
				'default'           => '',
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			'gudform_api',
			__( 'API connection', 'gudform' ),
			array( $this, 'render_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			GudForm_API::OPTION_API_KEY,
			__( 'API key', 'gudform' ),
			array( $this, 'render_api_key_field' ),
			self::PAGE_SLUG,
			'gudform_api'
		);
	}

	/**
	 * Adds Settings > GudForm.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_options_page(
			__( 'GudForm', 'gudform' ),
			__( 'GudForm', 'gudform' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Loads admin script on the settings screen only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin( $hook_suffix ) {
		if ( 'settings_page_gudform' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'gudform-admin',
			GUDFORM_PLUGIN_URL . 'assets/js/gudform-admin.js',
			array(),
			GUDFORM_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_add_inline_script(
			'gudform-admin',
			'window.gudformAdmin = ' . wp_json_encode(
				array(
					'restUrl'   => rest_url( 'gudform/v1/connection' ),
					'restNonce' => wp_create_nonce( 'wp_rest' ),
					'i18n'      => array(
						'testing' => __( 'Testing...', 'gudform' ),
						'failed'  => __( 'The test request failed.', 'gudform' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Adds a Settings link on the plugins list.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function plugin_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );

		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( $url ),
				esc_html__( 'Settings', 'gudform' )
			)
		);

		return $links;
	}

	/**
	 * Sanitizes a submitted API key. An empty field keeps the stored key.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public function sanitize_api_key( $value ) {
		$clear = '';
		if ( isset( $_POST['_wpnonce'], $_POST['gudform_clear_api_key'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
			if ( wp_verify_nonce( $nonce, self::OPTION_GROUP . '-options' ) ) {
				$clear = sanitize_text_field( wp_unslash( $_POST['gudform_clear_api_key'] ) );
			}
		}

		if ( '1' === $clear ) {
			GudForm_API::flush_forms_cache();
			return '';
		}

		$value = is_string( $value ) ? trim( $value ) : '';

		if ( '' === $value ) {
			$existing = GudForm_API::get_api_key();
			return $existing;
		}

		if ( ! preg_match( '/^ff_[a-f0-9]{64}$/i', $value ) ) {
			add_settings_error(
				GudForm_API::OPTION_API_KEY,
				'gudform_api_key_invalid',
				__( 'That does not look like a GudForm API key. Keys start with ff_ followed by 64 hex characters.', 'gudform' )
			);
			return GudForm_API::get_api_key();
		}

		GudForm_API::flush_forms_cache();

		return strtolower( $value );
	}

	/**
	 * Section intro.
	 *
	 * @return void
	 */
	public function render_section() {
		echo '<p>';
		echo esc_html__( 'The key is stored in this WordPress site and is sent only to gudform.com when the plugin lists your forms. It is never output in full on this page.', 'gudform' );
		echo '</p>';
		echo '<p>';
		printf(
			wp_kses(
				/* translators: %s: GudForm homepage URL */
				__( 'Need an account? <a href="%s" target="_blank" rel="noopener noreferrer">Sign up at gudform.com</a>, then create a key under Settings, API keys.', 'gudform' ),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			),
			esc_url( 'https://www.gudform.com' )
		);
		echo '</p>';
	}

	/**
	 * API key input. Value is always empty so the secret is never echoed.
	 *
	 * @return void
	 */
	public function render_api_key_field() {
		$key = GudForm_API::get_api_key();
		?>
		<input
			type="password"
			id="gudform_api_key"
			name="<?php echo esc_attr( GudForm_API::OPTION_API_KEY ); ?>"
			value=""
			class="regular-text"
			autocomplete="new-password"
			spellcheck="false"
		/>
		<?php if ( '' !== $key ) : ?>
			<p class="description">
				<?php
				printf(
					/* translators: %s: masked API key */
					esc_html__( 'A key is stored: %s. Leave the field blank to keep it. Tick the box below to remove it.', 'gudform' ),
					esc_html( GudForm_API::mask_api_key( $key ) )
				);
				?>
			</p>
			<p>
				<label for="gudform_clear_api_key">
					<input type="checkbox" name="gudform_clear_api_key" id="gudform_clear_api_key" value="1" />
					<?php esc_html_e( 'Remove the stored API key', 'gudform' ); ?>
				</label>
			</p>
		<?php else : ?>
			<p class="description">
				<?php esc_html_e( 'Paste a key that starts with ff_. You can still embed a form by pasting its slug in the block or shortcode.', 'gudform' ); ?>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Settings page markup.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$has_key = GudForm_API::has_api_key();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post" autocomplete="off">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( __( 'Save changes', 'gudform' ) );
				?>
			</form>
			<?php if ( $has_key ) : ?>
				<h2><?php esc_html_e( 'Test connection', 'gudform' ); ?></h2>
				<p><?php esc_html_e( 'Calls GET /forms on the GudForm API with the stored key. Save a new key before testing it.', 'gudform' ); ?></p>
				<p>
					<button type="button" class="button" id="gudform-test-connection">
						<?php esc_html_e( 'Test connection', 'gudform' ); ?>
					</button>
				</p>
				<div id="gudform-test-result" role="status" aria-live="polite"></div>
			<?php endif; ?>
		</div>
		<?php
	}
}
