<?php
/**
 * Module: blockquote-opmaak voor Elementor tekst- en post-content widgets.
 *
 * Kleur kan een eigen hex zijn óf een globale Elementor-kleur (CSS-variabele).
 * Lettergrootte is los instelbaar voor desktop, tablet en mobiel.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Blockquote extends CT_Module {

	public function id() {
		return 'blockquote';
	}

	public function title() {
		return __( 'Blockquote-opmaak', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Stijlt blockquotes in de Elementor "Tekstverwerker"- en "Berichtinhoud"-widget.', 'commar-toolkit' );
	}

	public function fields() {
		$fields = array();

		$globals = $this->elementor_globals();
		if ( ! empty( $globals ) ) {
			$options = array();
			foreach ( $globals as $gid => $g ) {
				$options[ 'global:' . $gid ] = $g['title'];
			}
			$options['custom'] = __( 'Eigen kleur', 'commar-toolkit' );

			$fields[] = array(
				'key'     => 'color_source',
				'label'   => __( 'Kleurbron', 'commar-toolkit' ),
				'type'    => 'select',
				'options' => $options,
				'default' => 'custom',
				'help'    => __( 'Kies een globale Elementor-kleur, of stel hieronder een eigen kleur in.', 'commar-toolkit' ),
			);
		}

		$fields[] = array(
			'key'     => 'color',
			'label'   => __( 'Eigen kleur', 'commar-toolkit' ),
			'type'    => 'color',
			'default' => '#536DA7',
			'show_if' => array( 'field' => 'color_source', 'value' => 'custom' ),
		);

		$fields[] = array(
			'key'     => 'font_size',
			'label'   => __( 'Lettergrootte desktop', 'commar-toolkit' ),
			'type'    => 'number',
			'default' => 20,
			'suffix'  => 'px',
		);
		$fields[] = array(
			'key'     => 'font_size_tablet',
			'label'   => __( 'Lettergrootte tablet', 'commar-toolkit' ),
			'type'    => 'number',
			'default' => '',
			'suffix'  => 'px',
			'help'    => __( 'Leeg = zelfde als desktop. Geldt t/m 1024px.', 'commar-toolkit' ),
		);
		$fields[] = array(
			'key'     => 'font_size_mobile',
			'label'   => __( 'Lettergrootte mobiel', 'commar-toolkit' ),
			'type'    => 'number',
			'default' => '',
			'suffix'  => 'px',
			'help'    => __( 'Leeg = overgenomen. Geldt t/m 767px.', 'commar-toolkit' ),
		);

		return $fields;
	}

	public function css() {
		$color   = $this->resolve_color();
		$desktop = (int) $this->get( 'font_size' );
		$tablet  = $this->get( 'font_size_tablet' );
		$mobile  = $this->get( 'font_size_mobile' );

		$selector = '.elementor-widget-text-editor blockquote,.elementor-widget-theme-post-content blockquote';

		$css = $selector . '{'
			. 'font-style:italic;'
			. 'color:' . $color . ';'
			. 'border-left:1px solid ' . $color . ';'
			. 'margin:30px 0;'
			. 'padding:0 24px;'
			. 'font-size:' . $desktop . 'px;'
			. 'line-height:1.6;}';

		if ( is_numeric( $tablet ) ) {
			$css .= '@media(max-width:1024px){' . $selector . '{font-size:' . (int) $tablet . 'px;}}';
		}
		if ( is_numeric( $mobile ) ) {
			$css .= '@media(max-width:767px){' . $selector . '{font-size:' . (int) $mobile . 'px;}}';
		}

		return $css;
	}

	/**
	 * Bepaal de kleurwaarde: eigen hex of een globale Elementor CSS-variabele.
	 *
	 * @return string
	 */
	private function resolve_color() {
		$source = $this->get( 'color_source' );
		$hex    = $this->get( 'color' );
		$hex    = $hex ? $hex : '#536DA7';

		if ( is_string( $source ) && 0 === strpos( $source, 'global:' ) ) {
			$gid = preg_replace( '/[^a-zA-Z0-9_-]/', '', substr( $source, 7 ) );
			if ( '' !== $gid ) {
				$globals  = $this->elementor_globals();
				$fallback = ! empty( $globals[ $gid ]['color'] ) ? $globals[ $gid ]['color'] : $hex;
				return sprintf( 'var(--e-global-color-%s, %s)', $gid, $fallback );
			}
		}

		return $hex;
	}

	/**
	 * Actieve Elementor globale kleuren uit de kit lezen.
	 *
	 * @return array [ id => [ 'title' => string, 'color' => string ] ]
	 */
	private function elementor_globals() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$cache = array();

		$kit_id = (int) get_option( 'elementor_active_kit' );
		if ( ! $kit_id ) {
			return $cache;
		}

		$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		if ( ! is_array( $settings ) ) {
			return $cache;
		}

		foreach ( array( 'system_colors', 'custom_colors' ) as $group ) {
			if ( empty( $settings[ $group ] ) || ! is_array( $settings[ $group ] ) ) {
				continue;
			}
			foreach ( $settings[ $group ] as $c ) {
				if ( empty( $c['_id'] ) ) {
					continue;
				}
				$cache[ $c['_id'] ] = array(
					'title' => ( isset( $c['title'] ) && '' !== $c['title'] ) ? $c['title'] : $c['_id'],
					'color' => isset( $c['color'] ) ? $c['color'] : '',
				);
			}
		}

		return $cache;
	}
}
