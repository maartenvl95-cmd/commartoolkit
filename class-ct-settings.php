<?php
/**
 * Plugin Name: COMMAR Toolkit
 * Plugin URI:  https://commar.nl
 * Description: Verzamelt losse snippets, CSS en tweaks in één overzichtelijke, modulaire plugin. Elke module is los in- en uit te schakelen via Instellingen → COMMAR Toolkit.
 * Version:     1.4.1
 * Author:      COMMAR
 * Author URI:  https://commar.nl
 * License:     GPL-2.0-or-later
 * Text Domain: commar-toolkit
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COMMAR_TOOLKIT_VERSION', '1.4.1' );
define( 'COMMAR_TOOLKIT_FILE', __FILE__ );
define( 'COMMAR_TOOLKIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'COMMAR_TOOLKIT_URL', plugin_dir_url( __FILE__ ) );
define( 'COMMAR_TOOLKIT_OPTION', 'commar_toolkit_settings' );

/**
 * Bron voor automatische updates op alle sites.
 *
 * Zet hier (of in wp-config.php) de URL van je GitHub-repo, bijv.
 * 'https://github.com/jouw-account/commar-toolkit/'. Laat je 'm leeg, dan
 * wordt er niet op updates gecontroleerd en gebeurt er niets.
 */
if ( ! defined( 'COMMAR_TOOLKIT_UPDATE_REPO' ) ) {
	define( 'COMMAR_TOOLKIT_UPDATE_REPO', 'https://github.com/maartenvl95-cmd/commartoolkit' );
}

/**
 * Zelf-update via Plugin Update Checker, alleen als er een repo is ingesteld.
 */
function commar_toolkit_bootstrap_updates() {
	if ( '' === COMMAR_TOOLKIT_UPDATE_REPO ) {
		return;
	}

	$loader = COMMAR_TOOLKIT_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
	if ( ! file_exists( $loader ) ) {
		return;
	}
	require_once $loader;

	$factory = '\\YahnisElsts\\PluginUpdateChecker\\v5\\PucFactory';
	if ( ! class_exists( $factory ) ) {
		return;
	}

	$checker = $factory::buildUpdateChecker(
		COMMAR_TOOLKIT_UPDATE_REPO,
		COMMAR_TOOLKIT_FILE,
		'commar-toolkit'
	);

	// Updates uit GitHub-releases halen (gebruik release-assets als die er zijn).
	$api = $checker->getVcsApi();
	if ( $api && method_exists( $api, 'enableReleaseAssets' ) ) {
		$api->enableReleaseAssets();
	}

	/**
	 * Optioneel: token voor een privé-repo (definieer in wp-config.php).
	 */
	if ( defined( 'COMMAR_TOOLKIT_UPDATE_TOKEN' ) && COMMAR_TOOLKIT_UPDATE_TOKEN ) {
		$checker->setAuthentication( COMMAR_TOOLKIT_UPDATE_TOKEN );
	}
}
commar_toolkit_bootstrap_updates();

require_once COMMAR_TOOLKIT_DIR . 'includes/abstract-ct-module.php';
require_once COMMAR_TOOLKIT_DIR . 'includes/class-ct-settings.php';
require_once COMMAR_TOOLKIT_DIR . 'includes/class-ct-plugin.php';

/**
 * Hoofd-instantie ophalen.
 *
 * @return CT_Plugin
 */
function commar_toolkit() {
	return CT_Plugin::instance();
}

commar_toolkit();
