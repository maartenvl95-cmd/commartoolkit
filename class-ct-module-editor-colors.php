<?php
/**
 * Module: eigen logo op de inlogpagina.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Login_Logo extends CT_Module {

	public function id() {
		return 'login_logo';
	}

	public function title() {
		return __( 'Eigen login-logo', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Vervangt het WordPress-logo op de inlogpagina. Linkt meteen naar de eigen site i.p.v. wordpress.org.', 'commar-toolkit' );
	}

	public function fields() {
		return array(
			array(
				'key'     => 'url',
				'label'   => __( 'Logo (afbeelding)', 'commar-toolkit' ),
				'type'    => 'media',
				'default' => '',
				'help'    => __( 'SVG of PNG. Leeg = geen aanpassing.', 'commar-toolkit' ),
			),
			array(
				'key'     => 'width',
				'label'   => __( 'Breedte', 'commar-toolkit' ),
				'type'    => 'number',
				'default' => 250,
				'suffix'  => 'px',
			),
			array(
				'key'     => 'height',
				'label'   => __( 'Hoogte', 'commar-toolkit' ),
				'type'    => 'number',
				'default' => 47,
				'suffix'  => 'px',
			),
		);
	}

	public function run() {
		add_action( 'login_enqueue_scripts', array( $this, 'output' ) );
		add_filter( 'login_headerurl', array( $this, 'header_url' ) );
		add_filter( 'login_headertext', array( $this, 'header_text' ) );
	}

	public function output() {
		$url = $this->get( 'url' );
		if ( ! $url ) {
			return;
		}
		$w = (int) $this->get( 'width' );
		$h = (int) $this->get( 'height' );

		printf(
			'<style id="commar-login-logo">#login h1 a, .login h1 a{background-image:url(%1$s);width:%2$dpx;height:%3$dpx;background-size:%2$dpx %3$dpx;background-repeat:no-repeat;padding-bottom:30px;}</style>',
			esc_url( $url ),
			$w,
			$h
		);
	}

	public function header_url() {
		return home_url( '/' );
	}

	public function header_text() {
		return get_bloginfo( 'name' );
	}
}
