<?php
/**
 * Module: marge onder lijsten in Elementor tekst- en post-content widgets.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_List_Spacing extends CT_Module {

	public function id() {
		return 'list_spacing';
	}

	public function title() {
		return __( 'Lijst-marges', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Voegt onderlinge ruimte toe onder lijsten in de Elementor "Tekstverwerker"- en "Berichtinhoud"-widget.', 'commar-toolkit' );
	}

	public function fields() {
		return array(
			array(
				'key'     => 'margin_bottom',
				'label'   => __( 'Marge onder', 'commar-toolkit' ),
				'type'    => 'number',
				'default' => '1.5',
				'suffix'  => 'em',
				'step'    => '0.1',
			),
		);
	}

	public function css() {
		$m = $this->get( 'margin_bottom' );
		$m = is_numeric( $m ) ? $m : '1.5';

		return '.elementor-widget-text-editor ul,.elementor-widget-theme-post-content ul{margin-bottom:' . $m . 'em;}';
	}
}
