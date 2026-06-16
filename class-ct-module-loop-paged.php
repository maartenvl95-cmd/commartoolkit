<?php
/**
 * Module: eigen tekstkleuren in de klassieke (TinyMCE) editor.
 *
 * Werkt o.a. in de Elementor "Tekstverwerker"-widget, die TinyMCE gebruikt.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Editor_Colors extends CT_Module {

	public function id() {
		return 'editor_colors';
	}

	public function title() {
		return __( 'Eigen tekstkleuren (editor)', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Voegt eigen kleuren toe aan de tekstkleur-kiezer van de klassieke / TinyMCE-editor.', 'commar-toolkit' );
	}

	public function fields() {
		return array(
			array(
				'key'     => 'colors',
				'label'   => __( 'Kleuren', 'commar-toolkit' ),
				'type'    => 'textarea',
				'default' => "58B465, Tussenkop groen\nEE7444, Tussenkop oranje\n4D326A, Tussenkop paars\nC64F59, Tussenkop rood\n3AADC7, Tussenkop blauw",
				'help'    => __( 'Eén kleur per regel: HEX, naam. Het hekje (#) mag, maar hoeft niet.', 'commar-toolkit' ),
			),
		);
	}

	public function run() {
		add_filter( 'tiny_mce_before_init', array( $this, 'apply_colors' ) );
	}

	public function apply_colors( $init ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $this->get( 'colors' ) );
		$pairs = array();

		foreach ( (array) $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}

			$parts = array_map( 'trim', explode( ',', $line, 2 ) );
			$hex   = ltrim( $parts[0], '#' );

			if ( ! preg_match( '/^[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $hex ) ) {
				continue;
			}

			$name    = isset( $parts[1] ) ? str_replace( '"', '', $parts[1] ) : $hex;
			$pairs[] = '"' . $hex . '", "' . $name . '"';
		}

		if ( empty( $pairs ) ) {
			return $init;
		}

		$init['textcolor_map']  = '[' . implode( ', ', $pairs ) . ']';
		$init['textcolor_rows'] = 1;

		return $init;
	}
}
