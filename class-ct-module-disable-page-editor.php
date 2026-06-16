<?php
/**
 * Module: Elementor "Bewerk pagina"-knop verbergen in de adminbalk.
 *
 * Voor gekozen rollen (standaard editor) verdwijnt de Elementor-knop, zodat zij
 * pagina's niet rechtstreeks in Elementor openen. Werkt op de voorkant én in de
 * beheeromgeving; de knop wordt server-side verwijderd, met een CSS-vangnet.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Hide_Elementor_Edit extends CT_Module {

	public function id() {
		return 'hide_elementor_edit';
	}

	public function title() {
		return __( 'Elementor "Bewerk pagina" verbergen', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Verbergt de Elementor-knop in de adminbalk voor de gekozen rollen.', 'commar-toolkit' );
	}

	public function fields() {
		return array(
			array(
				'key'     => 'roles',
				'label'   => __( 'Rollen', 'commar-toolkit' ),
				'type'    => 'text',
				'default' => 'editor',
				'help'    => __( 'Kommagescheiden rol-slugs. Voor deze rollen wordt de knop verborgen.', 'commar-toolkit' ),
			),
		);
	}

	public function run() {
		add_action( 'admin_bar_menu', array( $this, 'remove_node' ), 999 );
		add_action( 'wp_head', array( $this, 'css_fallback' ), 100 );
		add_action( 'admin_head', array( $this, 'css_fallback' ), 100 );
	}

	/**
	 * @return string[]
	 */
	private function roles() {
		return array_filter( array_map( 'trim', explode( ',', (string) $this->get( 'roles' ) ) ) );
	}

	/**
	 * Geldt de regel voor de huidige gebruiker?
	 *
	 * @return bool
	 */
	private function applies() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$roles = $this->roles();
		if ( empty( $roles ) ) {
			return false;
		}
		$user = wp_get_current_user();
		return (bool) array_intersect( $roles, (array) $user->roles );
	}

	/**
	 * @param WP_Admin_Bar $wp_admin_bar
	 */
	public function remove_node( $wp_admin_bar ) {
		if ( ! $this->applies() ) {
			return;
		}
		$wp_admin_bar->remove_node( 'elementor_edit_page' );
	}

	public function css_fallback() {
		if ( ! is_admin_bar_showing() || ! $this->applies() ) {
			return;
		}
		echo '<style id="commar-hide-elementor-edit">#wp-admin-bar-elementor_edit_page{display:none !important;}</style>';
	}
}
