<?php
/**
 * Module: standaardrol voor nieuwe gebruikers.
 *
 * WordPress toont in Instellingen → Algemeen niet altijd alle rollen in het
 * dropdownmenu (o.a. Redacteur/Editor en Beheerder kunnen door andere plugins
 * uit `editable_roles` gefilterd zijn). Deze module zet de standaardrol via de
 * `option_default_role`-filter, dus onafhankelijk van dat dropdownmenu.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Module_Default_Role extends CT_Module {

	public function id() {
		return 'default_role';
	}

	public function title() {
		return __( 'Standaardrol nieuwe gebruikers', 'commar-toolkit' );
	}

	public function description() {
		return __( 'Bepaalt welke rol nieuwe gebruikers krijgen — ook rollen die WordPress standaard niet in het dropdownmenu toont (zoals Redacteur).', 'commar-toolkit' );
	}

	public function fields() {
		$options = array( '' => __( '— WordPress-standaard —', 'commar-toolkit' ) );

		if ( function_exists( 'wp_roles' ) ) {
			foreach ( wp_roles()->get_names() as $slug => $name ) {
				$options[ $slug ] = translate_user_role( $name );
			}
		}

		return array(
			array(
				'key'     => 'role',
				'label'   => __( 'Rol', 'commar-toolkit' ),
				'type'    => 'select',
				'options' => $options,
				'default' => 'editor',
				'help'    => __( 'Geldt voor nieuw geregistreerde gebruikers en als voorselectie bij "Nieuwe gebruiker".', 'commar-toolkit' ),
			),
		);
	}

	public function run() {
		add_filter( 'option_default_role', array( $this, 'filter_role' ) );
	}

	/**
	 * @param string $current
	 * @return string
	 */
	public function filter_role( $current ) {
		$chosen = $this->get( 'role' );
		if ( $chosen && get_role( $chosen ) ) {
			return $chosen;
		}
		return $current;
	}
}
