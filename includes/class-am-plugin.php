<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AM_Plugin {
	/**
	 * @var AM_Plugin|null
	 */
	private static $instance = null;

	/**
	 * @var AM_Admin
	 */
	private $admin;

	/**
	 * @var AM_Shortcode
	 */
	private $shortcode;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		$this->admin     = new AM_Admin();
		$this->shortcode = new AM_Shortcode();

		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( 'AM_Database', 'maybe_upgrade' ) );
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'autoridades-municipais', false, dirname( plugin_basename( AM_PLUGIN_FILE ) ) . '/languages' );
	}
}
