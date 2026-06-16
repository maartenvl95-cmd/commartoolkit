<?php
/**
 * Module: volledige admin-inrichting kopiëren naar nieuwe gebruikers.
 *
 * Neemt ALLE inrichtings-usermeta van een template-gebruiker over — voor elk
 * post type plus dashboard, menu's, kolomzichtbaarheid en items-per-pagina —
 * naar elke nieuw aangemaakte gebruiker met de doelrol. Eén account inrichten,
 * de rest erft het exact.
 *
 * Veilig door een whitelist: alleen layout-gerelateerde keys komen mee, nooit
 * tokens, capabilities of andere gevoelige usermeta.
 *
 * De wp-config-constante COMMAR_EDITOR_DEFAULTS_TEMPLATE_USER_ID overschrijft
 * de keuze in de instellingen.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Editor_Defaults extends CT_Module {

	public function id() {
		return 'editor_defaults';
	}

	public function title() {
		return __( 'Admin-inrichting kopiëren', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Kopieert de volledige admin-inrichting (meta-box volgorde en zichtbaarheid, schermindeling, kolommen, items-per-pagina) van een template-gebruiker naar elke nieuwe gebruiker met de doelrol — voor alle post types.', 'commar-toolkit' );
	}

	public function fields() {
		$user_options = array( 0 => __( '— Geen template ingesteld —', 'commar-toolkit' ) );
		foreach ( get_users( array( 'orderby' => 'display_name', 'order' => 'ASC' ) ) as $u ) {
			if ( ! $u instanceof WP_User ) {
				continue;
			}
			$roles = ! empty( $u->roles ) ? implode( ', ', $u->roles ) : __( 'geen rol', 'commar-toolkit' );
			$user_options[ $u->ID ] = sprintf( '%1$s (%2$s) [%3$s]', $u->display_name, $u->user_login, $roles );
		}

		$role_options = array();
		if ( function_exists( 'wp_roles' ) ) {
			foreach ( wp_roles()->get_names() as $slug => $name ) {
				$role_options[ $slug ] = translate_user_role( $name );
			}
		}

		$has_constant = defined( 'COMMAR_EDITOR_DEFAULTS_TEMPLATE_USER_ID' );

		return array(
			array(
				'key'     => 'template_user',
				'label'   => __( 'Template-gebruiker', 'commar-toolkit' ),
				'type'    => 'select',
				'options' => $user_options,
				'default' => 0,
				'help'    => $has_constant
					? __( 'Let op: de constante COMMAR_EDITOR_DEFAULTS_TEMPLATE_USER_ID in wp-config.php overschrijft deze keuze.', 'commar-toolkit' )
					: __( 'Richt dit ene account naar wens in; nieuwe gebruikers erven exact dezelfde inrichting.', 'commar-toolkit' ),
			),
			array(
				'key'     => 'target_role',
				'label'   => __( 'Doelrol', 'commar-toolkit' ),
				'type'    => 'select',
				'options' => $role_options,
				'default' => 'editor',
				'help'    => __( 'Nieuwe gebruikers met deze rol krijgen de inrichting.', 'commar-toolkit' ),
			),
		);
	}

	public function run() {
		add_action( 'user_register', array( $this, 'apply_to_new_user' ), 20, 1 );
	}

	/**
	 * Constante heeft voorrang op de opgeslagen keuze.
	 *
	 * @return int
	 */
	private function template_user_id() {
		if ( defined( 'COMMAR_EDITOR_DEFAULTS_TEMPLATE_USER_ID' ) ) {
			return absint( COMMAR_EDITOR_DEFAULTS_TEMPLATE_USER_ID );
		}
		return absint( $this->get( 'template_user' ) );
	}

	/**
	 * Whitelist: alleen layout-gerelateerde usermeta mag gekopieerd worden.
	 * Sluit tokens, capabilities, user-level e.d. categorisch uit.
	 *
	 * @param string $key
	 * @return bool
	 */
	private function is_allowed_key( $key ) {
		if ( ! is_string( $key ) || '' === $key ) {
			return false;
		}

		// Meta-box volgorde/zichtbaarheid en schermindeling per post type/scherm.
		foreach ( array( 'meta-box-order_', 'metaboxhidden_', 'closedpostboxes_', 'screen_layout_' ) as $prefix ) {
			if ( 0 === strpos( $key, $prefix ) ) {
				return true;
			}
		}

		// Verborgen kolommen in lijstweergaven: manage{scherm}columnshidden.
		if ( 0 === strpos( $key, 'manage' ) && 'columnshidden' === substr( $key, -13 ) ) {
			return true;
		}

		// Schermopties "aantal per pagina": *_per_page.
		if ( '_per_page' === substr( $key, -9 ) ) {
			return true;
		}

		return false;
	}

	/**
	 * @param int $user_id
	 */
	public function apply_to_new_user( $user_id ) {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user instanceof WP_User ) {
			return;
		}

		$target = $this->get( 'target_role' );
		$target = $target ? $target : 'editor';
		if ( ! in_array( $target, (array) $user->roles, true ) ) {
			return;
		}

		$template_id = $this->template_user_id();
		if ( $template_id <= 0 || $template_id === $user_id || ! get_userdata( $template_id ) ) {
			return;
		}

		// Ontdek alle inrichtings-keys op het template-account.
		$all_meta = get_user_meta( $template_id );
		$keys     = array();
		foreach ( array_keys( (array) $all_meta ) as $key ) {
			if ( $this->is_allowed_key( $key ) ) {
				$keys[] = $key;
			}
		}

		/**
		 * Filter de te kopiëren keys (bijv. om er nog iets bij/af te halen).
		 *
		 * @param string[]                  $keys
		 * @param int                       $template_id
		 * @param CT_Module_Editor_Defaults $module
		 */
		$keys = apply_filters( 'commar_toolkit_editor_defaults_meta_keys', $keys, $template_id, $this );

		foreach ( (array) $keys as $key ) {
			// Whitelist opnieuw afdwingen, ook na de filter.
			if ( ! $this->is_allowed_key( $key ) ) {
				continue;
			}
			$value = get_user_meta( $template_id, $key, true );
			if ( '' === $value || false === $value || null === $value ) {
				continue;
			}
			update_user_meta( $user_id, $key, $value );
		}
	}
}
