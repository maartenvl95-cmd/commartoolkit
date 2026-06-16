<?php
/**
 * Module: Loop Grid paginering-fix.
 *
 * Vangt /{slug}/{nummer}/ af op requestniveau en serveert het als de pagina
 * met paged=N — identiek aan /{slug}/?paged=N. Lost de Elementor Loop Grid
 * "meer laden"/paginering-404 op wanneer de pagina-URL botst met een
 * (JetEngine) CPT-route, zonder rewrite rule.
 *
 * Gegeneraliseerd uit de losse "Kennisbank Loop Paged Request"-snippet:
 * de slug is nu instelbaar (één of meer pagina's).
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Loop_Paged extends CT_Module {

	public function id() {
		return 'loop_paged';
	}

	public function title() {
		return __( 'Loop Grid paginering-fix', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Vangt /slug/{nummer}/ af en serveert het als de pagina met paged=N. Lost de Elementor Loop Grid paginering-404 op wanneer de pagina-URL botst met een (JetEngine) CPT-route.', 'commar-toolkit' );
	}

	public function fields() {
		return array(
			array(
				'key'     => 'slugs',
				'label'   => __( 'Pagina-slugs', 'commar-toolkit' ),
				'type'    => 'textarea',
				'default' => '',
				'help'    => __( 'Eén slug per regel: de pagina waarop de Loop Grid staat (niet de CPT). Bijv. kennisbank. Genest mag: blog/nieuws. Leeg = module doet niets.', 'commar-toolkit' ),
			),
		);
	}

	public function run() {
		add_filter( 'request', array( $this, 'intercept' ) );
		add_filter( 'redirect_canonical', array( $this, 'disable_canonical' ) );
	}

	/**
	 * Vang /{slug}/{cijfers}/ af en herschrijf naar pagina + paged.
	 *
	 * @param array $query_vars
	 * @return array
	 */
	public function intercept( $query_vars ) {
		$slugs = $this->slugs();
		if ( empty( $slugs ) ) {
			return $query_vars;
		}

		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- alleen gebruikt voor padmatching, niet uitgevoerd of geprint.
		$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );

		foreach ( $slugs as $slug ) {
			$pattern = '#^' . preg_quote( $slug, '#' ) . '/([0-9]+)$#';
			if ( preg_match( $pattern, $path, $m ) ) {
				$this->intercepted( true );

				return array(
					'pagename' => $slug,
					'paged'    => (int) $m[1],
				);
			}
		}

		return $query_vars;
	}

	/**
	 * Voorkom dat WordPress' canonical-redirect ons afgevangen request wegstuurt.
	 *
	 * @param string|false $redirect_url
	 * @return string|false
	 */
	public function disable_canonical( $redirect_url ) {
		return $this->intercepted() ? false : $redirect_url;
	}

	/**
	 * Opgeslagen slugs, opgeschoond.
	 *
	 * @return string[]
	 */
	private function slugs() {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $this->get( 'slugs' ) );
		$out   = array();

		foreach ( (array) $lines as $line ) {
			$line = trim( $line );
			$line = trim( $line, '/' );
			$line = preg_replace( '#[^a-zA-Z0-9/_-]#', '', (string) $line );
			if ( '' !== $line ) {
				$out[] = $line;
			}
		}

		return $out;
	}

	/**
	 * Onthoudt of het huidige request door ons is afgevangen.
	 *
	 * @param bool|null $set
	 * @return bool
	 */
	private function intercepted( $set = null ) {
		static $flag = false;
		if ( null !== $set ) {
			$flag = (bool) $set;
		}
		return $flag;
	}
}
