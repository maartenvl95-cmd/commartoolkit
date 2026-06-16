<?php
/**
 * Module: standaard WordPress inhoud-editor uitschakelen.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Disable_Page_Editor extends CT_Module {

	public function id() {
		return 'disable_page_editor';
	}

	public function title() {
		return __( 'Pagina-editor uitschakelen', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Verwijdert de standaard WordPress inhoud-editor bij de gekozen post types. Handig wanneer Elementor de inhoud verzorgt.', 'commar-toolkit' );
	}

	public function fields() {
		return array(
			array(
				'key'     => 'post_types',
				'label'   => __( 'Post types', 'commar-toolkit' ),
				'type'    => 'text',
				'default' => 'page',
				'help'    => __( 'Kommagescheiden, bijv. page, post.', 'commar-toolkit' ),
			),
		);
	}

	public function run() {
		add_action( 'init', array( $this, 'remove_editor' ), 99 );
	}

	public function remove_editor() {
		$types = array_filter( array_map( 'trim', explode( ',', (string) $this->get( 'post_types' ) ) ) );
		foreach ( $types as $type ) {
			if ( post_type_exists( $type ) ) {
				remove_post_type_support( $type, 'editor' );
			}
		}
	}
}
