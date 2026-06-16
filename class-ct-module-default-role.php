<?php
/**
 * Module: scroll-marge bij ankers (#id), los instelbaar voor mobiel en desktop.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Scroll_Margin extends CT_Module {

	public function id() {
		return 'scroll_margin';
	}

	public function title() {
		return __( 'Scroll-marge bij ankers', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Houdt ruimte vrij boven een anker-doel (#id), zodat een sticky header de titel niet bedekt.', 'commar-toolkit' );
	}

	public function fields() {
		return array(
			array(
				'key'     => 'mobile',
				'label'   => __( 'Marge mobiel', 'commar-toolkit' ),
				'type'    => 'number',
				'default' => 60,
				'suffix'  => 'px',
			),
			array(
				'key'     => 'desktop',
				'label'   => __( 'Marge desktop', 'commar-toolkit' ),
				'type'    => 'number',
				'default' => 80,
				'suffix'  => 'px',
			),
			array(
				'key'     => 'breakpoint',
				'label'   => __( 'Desktop vanaf', 'commar-toolkit' ),
				'type'    => 'number',
				'default' => 1025,
				'suffix'  => 'px',
				'help'    => __( 'Vanaf deze breedte geldt de desktop-marge. Elementor desktop start standaard boven 1024px.', 'commar-toolkit' ),
			),
		);
	}

	public function css() {
		$mobile  = (int) $this->get( 'mobile' );
		$desktop = (int) $this->get( 'desktop' );
		$bp      = (int) $this->get( 'breakpoint' );

		$css  = ':target{scroll-margin-top:' . $mobile . 'px;}';
		$css .= '@media(min-width:' . $bp . 'px){:target{scroll-margin-top:' . $desktop . 'px;}}';

		return $css;
	}
}
