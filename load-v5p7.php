<?php
/**
 * Kern: laadt de modules, draait ze en bundelt de front-end CSS.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Plugin {

	/**
	 * @var CT_Plugin|null
	 */
	private static $instance = null;

	/**
	 * @var CT_Module[]
	 */
	private $modules = array();

	/**
	 * Singleton.
	 *
	 * @return CT_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->load_modules();
		new CT_Settings( $this->modules );
		$this->run_modules();
		add_action( 'wp_head', array( $this, 'print_css' ), 99 );
	}

	/**
	 * Modules registreren. Eén regel per functie.
	 */
	private function load_modules() {
		$map = array(
			'class-ct-module-disable-page-editor.php' => 'CT_Module_Disable_Page_Editor',
			'class-ct-module-login-logo.php'          => 'CT_Module_Login_Logo',
			'class-ct-module-editor-colors.php'       => 'CT_Module_Editor_Colors',
			'class-ct-module-blockquote.php'          => 'CT_Module_Blockquote',
			'class-ct-module-list-spacing.php'        => 'CT_Module_List_Spacing',
			'class-ct-module-scroll-margin.php'       => 'CT_Module_Scroll_Margin',
			'class-ct-module-loop-paged.php'          => 'CT_Module_Loop_Paged',
			'class-ct-module-default-role.php'        => 'CT_Module_Default_Role',
			'class-ct-module-editor-defaults.php'     => 'CT_Module_Editor_Defaults',
			'class-ct-module-hide-elementor-edit.php' => 'CT_Module_Hide_Elementor_Edit',
		);

		foreach ( $map as $file => $class ) {
			require_once COMMAR_TOOLKIT_DIR . 'includes/modules/' . $file;
			if ( class_exists( $class ) ) {
				$this->modules[] = new $class();
			}
		}

		/**
		 * Modules toevoegen of verwijderen van buitenaf.
		 *
		 * @param CT_Module[] $modules
		 */
		$this->modules = apply_filters( 'commar_toolkit_modules', $this->modules );
	}

	/**
	 * Ingeschakelde modules laten hooken.
	 */
	private function run_modules() {
		foreach ( $this->modules as $module ) {
			if ( $module->is_enabled() ) {
				$module->run();
			}
		}
	}

	/**
	 * Verzamel de CSS van alle actieve modules en plaats één <style> in de head.
	 */
	public function print_css() {
		$css = '';
		foreach ( $this->modules as $module ) {
			if ( $module->is_enabled() ) {
				$css .= $module->css();
			}
		}

		$css = trim( $css );
		if ( '' === $css ) {
			return;
		}

		// Veiligheidsnet: geen tags toestaan binnen de CSS.
		$css = str_replace( array( '<', '>' ), '', $css );

		echo "\n<style id=\"commar-toolkit\">" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- waarden zijn per module gesanitized (hex/int/numeriek).
	}

	/**
	 * @return CT_Module[]
	 */
	public function modules() {
		return $this->modules;
	}
}
