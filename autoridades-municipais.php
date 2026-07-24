<?php
/**
 * Plugin Name: Autoridades Municipais
 * Description: Gerencia categorias, instituicoes, cargos e autoridades para publicacao de listas oficiais do municipio.
 * Version: 1.0.0
 * Author: Codex
 * Text Domain: autoridades-municipais
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AM_PLUGIN_VERSION', '1.0.0' );
define( 'AM_PLUGIN_FILE', __FILE__ );
define( 'AM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once AM_PLUGIN_DIR . 'includes/class-am-database.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-admin.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-shortcode.php';
require_once AM_PLUGIN_DIR . 'includes/class-am-plugin.php';

register_activation_hook( AM_PLUGIN_FILE, array( 'AM_Database', 'activate' ) );

AM_Plugin::instance();
