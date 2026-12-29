<?php
/**
 * Iframe embed for the shortcode and Gutenberg block.
 *
 * @package GudForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders hosted GudForm iframes and the resize listener.
 */
class GudForm_Embed {

	const SCRIPT_HANDLE  = 'gudform-resize';
	const STYLE_HANDLE   = 'gudform-embed';
	const MIN_HEIGHT     = 200;
	const MAX_HEIGHT     = 4000;
	const DEFAULT_HEIGHT = 600;

	/**
	 * Hooks shortcode, assets, and block registration.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'init', array( $this, 'register_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_resize' ) );
	}

	/**
	 * Registers the resize script and embed CSS (enqueued on demand).
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_script(
			self::SCRIPT_HANDLE,
			GUDFORM_PLUGIN_URL . 'assets/js/gudform-resize.js',
			array(),
			GUDFORM_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_register_style(
			self::STYLE_HANDLE,
			GUDFORM_PLUGIN_URL . 'assets/css/gudform-embed.css',
			array(),
			GUDFORM_VERSION
		);
	}

	/**
	 * Enqueues the resize script in the block editor so previews can grow.
	 *
	 * @return void
	 */
	public function enqueue_editor_resize() {
		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_enqueue_style( self::STYLE_HANDLE );
	}

	/**
	 * Registers [gudform slug="" height="600"].
	 *
	 * @return void
	 */
	public function register_shortcode() {
		add_shortcode( 'gudform', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Registers the GudForm block from the built block.json.
	 *
	 * @return void
	 */
	public function register_block() {
		$block_dir = GUDFORM_PLUGIN_DIR . 'build';
		if ( ! file_exists( $block_dir . '/block.json' ) ) {
			return;
		}

		register_block_type(
			$block_dir,
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);

		$asset = $block_dir . '/index.asset.php';
		if ( file_exists( $asset ) ) {
			wp_set_script_translations( 'gudform-form-editor-script', 'gudform', GUDFORM_PLUGIN_DIR . 'languages' );
		}
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'slug'   => '',
				'height' => (string) self::DEFAULT_HEIGHT,
			),
			$atts,
			'gudform'
		);

		return $this->markup( $atts['slug'], $atts['height'] );
	}

	/**
	 * Block render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		$slug   = isset( $attributes['slug'] ) ? $attributes['slug'] : '';
		$height = isset( $attributes['height'] ) ? $attributes['height'] : self::DEFAULT_HEIGHT;

		return $this->markup( $slug, $height );
	}

	/**
	 * Builds the iframe HTML and enqueues resize assets.
	 *
	 * @param string     $slug   Public form slug.
	 * @param string|int $height Initial iframe height in pixels.
	 * @return string
	 */
	public function markup( $slug, $height ) {
		$slug   = self::sanitize_slug( $slug );
		$height = self::sanitize_height( $height );

		if ( '' === $slug ) {
			return '';
		}

		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_enqueue_style( self::STYLE_HANDLE );

		$src   = GUDFORM_EMBED_BASE . '/f/' . rawurlencode( $slug ) . '?embed=1';
		$title = sprintf(
			/* translators: %s: form slug */
			__( 'GudForm: %s', 'gudform' ),
			$slug
		);

		return sprintf(
			'<div class="gudform-embed"><iframe src="%1$s" title="%2$s" height="%3$d" style="width:100%%;max-width:100%%;border:0;height:%3$dpx;" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" data-gudform-embed="1"></iframe></div>',
			esc_url( $src ),
			esc_attr( $title ),
			$height
		);
	}

	/**
	 * Restricts slugs to the characters GudForm uses in public URLs.
	 *
	 * @param mixed $slug Raw slug.
	 * @return string
	 */
	public static function sanitize_slug( $slug ) {
		if ( ! is_string( $slug ) && ! is_numeric( $slug ) ) {
			return '';
		}

		$slug = strtolower( (string) $slug );
		$slug = preg_replace( '/[^a-z0-9_-]/', '', $slug );

		if ( ! is_string( $slug ) ) {
			return '';
		}

		return substr( $slug, 0, 100 );
	}

	/**
	 * Clamps height to a usable pixel range.
	 *
	 * @param mixed $height Raw height.
	 * @return int
	 */
	public static function sanitize_height( $height ) {
		$height = absint( $height );
		if ( $height < self::MIN_HEIGHT ) {
			return self::DEFAULT_HEIGHT;
		}

		if ( $height > self::MAX_HEIGHT ) {
			return self::MAX_HEIGHT;
		}

		return $height;
	}
}
