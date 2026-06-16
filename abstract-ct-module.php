<?php
/**
 * Opruimen bij verwijderen van de plugin.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'commar_toolkit_settings' );
