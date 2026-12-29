<?php
/**
 * Plugin bootstrap.
 *
 * @package GudForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads textdomain, settings, REST, shortcode, and the Gutenberg block.
 */
class GudForm_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var GudForm_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings handler.
	 *
	 * @var GudForm_Settings
	 */
	private $settings;

	/**
	 * REST handler.
	 *
	 * @var GudForm_Rest
	 */
	private $rest;

	/**
	 * Embed handler.
	 *
	 * @var GudForm_Embed
	 */
	private $embed;

	/**
	 * Returns the shared instance.
	 *
	 * @return GudForm_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings = new GudForm_Settings();
		$this->rest     = new GudForm_Rest();
		$this->embed    = new GudForm_Embed();
	}

	/**
	 * Hooks plugin features.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		$this->settings->init();
		$this->rest->init();
		$this->embed->init();
	}

	/**
	 * Loads translations from /languages.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'gudform',
			false,
			dirname( plugin_basename( GUDFORM_PLUGIN_FILE ) ) . '/languages'
		);
	}
}
