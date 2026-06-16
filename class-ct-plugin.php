<?php
/**
 * Instellingenpagina (Instellingen → COMMAR Toolkit).
 *
 * Rendert automatisch een kaart per module met aan/uit-schakelaar en velden.
 *
 * @package COMMAR_Toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CT_Settings {

	const GROUP    = 'commar_toolkit_group';
	const PAGE     = 'commar-toolkit';
	const HOOK     = 'settings_page_commar-toolkit';

	/**
	 * @var CT_Module[]
	 */
	private $modules;

	/**
	 * @param CT_Module[] $modules
	 */
	public function __construct( $modules ) {
		$this->modules = $modules;
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function add_menu() {
		add_options_page(
			__( 'COMMAR Toolkit', 'commar-toolkit' ),
			__( 'COMMAR Toolkit', 'commar-toolkit' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	public function register() {
		register_setting(
			self::GROUP,
			COMMAR_TOOLKIT_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitatie per veldtype.
	 *
	 * @param mixed $input
	 * @return array
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = array();

		foreach ( $this->modules as $module ) {
			$id  = $module->id();
			$in  = isset( $input[ $id ] ) && is_array( $input[ $id ] ) ? $input[ $id ] : array();
			$row = array();

			$row['enabled'] = empty( $in['enabled'] ) ? 0 : 1;

			foreach ( $module->fields() as $field ) {
				$key  = $field['key'];
				$type = isset( $field['type'] ) ? $field['type'] : 'text';
				$raw  = isset( $in[ $key ] ) ? $in[ $key ] : '';

				switch ( $type ) {
					case 'number':
						$raw         = trim( (string) $raw );
						$row[ $key ] = is_numeric( $raw ) ? $raw : '';
						break;

					case 'color':
						$hex         = sanitize_hex_color( (string) $raw );
						$row[ $key ] = $hex ? $hex : '';
						break;

					case 'textarea':
						$row[ $key ] = sanitize_textarea_field( (string) $raw );
						break;

					case 'media':
						$row[ $key ] = esc_url_raw( trim( (string) $raw ) );
						break;

					default:
						$row[ $key ] = sanitize_text_field( (string) $raw );
				}
			}

			$clean[ $id ] = $row;
		}

		return $clean;
	}

	/**
	 * Scripts/styles, alleen op onze eigen pagina.
	 *
	 * @param string $hook
	 */
	public function assets( $hook ) {
		if ( self::HOOK !== $hook ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );

		wp_register_style( 'commar-toolkit-admin', false, array(), COMMAR_TOOLKIT_VERSION );
		wp_enqueue_style( 'commar-toolkit-admin' );
		wp_add_inline_style( 'commar-toolkit-admin', $this->admin_css() );

		wp_register_script( 'commar-toolkit-admin', '', array( 'jquery', 'wp-color-picker' ), COMMAR_TOOLKIT_VERSION, true );
		wp_enqueue_script( 'commar-toolkit-admin' );
		wp_add_inline_script( 'commar-toolkit-admin', $this->admin_js() );
	}

	public function render_page() {
		?>
		<div class="wrap commar-toolkit">
			<h1><?php esc_html_e( 'COMMAR Toolkit', 'commar-toolkit' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Schakel functies los in of uit. Elke module bewaart zijn eigen instellingen.', 'commar-toolkit' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>
				<?php
				foreach ( $this->modules as $module ) {
					$this->render_module( $module );
				}
				?>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * @param CT_Module $module
	 */
	private function render_module( $module ) {
		$id      = $module->id();
		$enabled = $module->is_enabled();
		$base    = COMMAR_TOOLKIT_OPTION . '[' . $id . ']';
		?>
		<div class="ct-card <?php echo $enabled ? 'is-on' : ''; ?>">
			<div class="ct-card__head">
				<label class="ct-toggle">
					<input type="checkbox" class="ct-enable"
						name="<?php echo esc_attr( $base . '[enabled]' ); ?>"
						value="1" <?php checked( $enabled ); ?> />
					<span><?php echo esc_html( $module->title() ); ?></span>
				</label>
			</div>

			<?php if ( $module->description() ) : ?>
				<p class="ct-card__desc"><?php echo esc_html( $module->description() ); ?></p>
			<?php endif; ?>

			<?php
			$fields = $module->fields();
			if ( ! empty( $fields ) ) :
				?>
				<table class="form-table ct-fields" role="presentation"><tbody>
					<?php
					foreach ( $fields as $field ) {
						$this->render_field( $module, $field );
					}
					?>
				</tbody></table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * @param CT_Module $module
	 * @param array     $field
	 */
	private function render_field( $module, $field ) {
		$id     = $module->id();
		$key    = $field['key'];
		$type   = isset( $field['type'] ) ? $field['type'] : 'text';
		$label  = isset( $field['label'] ) ? $field['label'] : $key;
		$help   = isset( $field['help'] ) ? $field['help'] : '';
		$suffix = isset( $field['suffix'] ) ? $field['suffix'] : '';
		$step   = isset( $field['step'] ) ? $field['step'] : 'any';
		$name   = COMMAR_TOOLKIT_OPTION . '[' . $id . '][' . $key . ']';
		$value    = $module->value( $key );
		$field_id = 'ct-' . $id . '-' . $key;

		$tr_attr = '';
		if ( ! empty( $field['show_if']['field'] ) ) {
			$ctrl_id = 'ct-' . $id . '-' . $field['show_if']['field'];
			$want    = isset( $field['show_if']['value'] ) ? $field['show_if']['value'] : '';
			$tr_attr = sprintf( ' data-show-if="%s" data-show-if-value="%s"', esc_attr( $ctrl_id ), esc_attr( $want ) );
		}
		?>
		<tr<?php echo $tr_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributen zijn al geëscaped. ?>>
			<th scope="row"><label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<?php
				switch ( $type ) {
					case 'number':
						printf(
							'<input type="number" step="%1$s" id="%2$s" name="%3$s" value="%4$s" class="small-text" />',
							esc_attr( $step ),
							esc_attr( $field_id ),
							esc_attr( $name ),
							esc_attr( $value )
						);
						if ( $suffix ) {
							echo '<span class="ct-suffix">' . esc_html( $suffix ) . '</span>';
						}
						break;

					case 'color':
						printf(
							'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="ct-color" data-default-color="%4$s" />',
							esc_attr( $field_id ),
							esc_attr( $name ),
							esc_attr( $value ),
							esc_attr( $module->value( $key ) )
						);
						break;

					case 'textarea':
						printf(
							'<textarea id="%1$s" name="%2$s" rows="6" class="large-text code">%3$s</textarea>',
							esc_attr( $field_id ),
							esc_attr( $name ),
							esc_textarea( $value )
						);
						break;

					case 'media':
						?>
						<span class="ct-media">
							<input type="text" id="<?php echo esc_attr( $field_id ); ?>"
								name="<?php echo esc_attr( $name ); ?>"
								value="<?php echo esc_attr( $value ); ?>"
								class="regular-text ct-media-url" placeholder="https://…" />
							<button type="button" class="button ct-media-pick"><?php esc_html_e( 'Kies afbeelding', 'commar-toolkit' ); ?></button>
							<img src="<?php echo esc_url( $value ); ?>" class="ct-media-preview" alt=""
								<?php echo $value ? '' : 'style="display:none"'; ?> />
						</span>
						<?php
						break;

					case 'select':
						$options = ( isset( $field['options'] ) && is_array( $field['options'] ) ) ? $field['options'] : array();
						echo '<select id="' . esc_attr( $field_id ) . '" name="' . esc_attr( $name ) . '">';
						foreach ( $options as $opt_val => $opt_label ) {
							printf(
								'<option value="%1$s"%2$s>%3$s</option>',
								esc_attr( $opt_val ),
								selected( (string) $value, (string) $opt_val, false ),
								esc_html( $opt_label )
							);
						}
						echo '</select>';
						break;

					default:
						printf(
							'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />',
							esc_attr( $field_id ),
							esc_attr( $name ),
							esc_attr( $value )
						);
				}

				if ( $help ) {
					echo '<p class="description">' . esc_html( $help ) . '</p>';
				}
				?>
			</td>
		</tr>
		<?php
	}

	private function admin_css() {
		return '
		.commar-toolkit .ct-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 20px 4px;margin:16px 0;max-width:860px;}
		.commar-toolkit .ct-card.is-on{border-color:#2271b1;}
		.commar-toolkit .ct-card__head label{font-size:15px;font-weight:600;display:inline-flex;align-items:center;gap:8px;cursor:pointer;}
		.commar-toolkit .ct-card__desc{color:#646970;margin:6px 0 0;}
		.commar-toolkit .ct-fields{margin-top:4px;}
		.commar-toolkit .ct-card:not(.is-on) .ct-fields{opacity:.45;}
		.commar-toolkit .ct-suffix{margin-left:6px;color:#646970;}
		.commar-toolkit .ct-media-preview{display:block;max-width:250px;height:auto;margin-top:10px;background:#1d2327;padding:8px;border-radius:4px;}
		';
	}

	private function admin_js() {
		return "
		jQuery(function($){
			$('.ct-color').wpColorPicker();

			$(document).on('click', '.ct-media-pick', function(e){
				e.preventDefault();
				var \$wrap = $(this).closest('.ct-media');
				var frame = wp.media({ title: 'Selecteer afbeelding', button: { text: 'Gebruik deze' }, multiple: false });
				frame.on('select', function(){
					var att = frame.state().get('selection').first().toJSON();
					\$wrap.find('.ct-media-url').val(att.url);
					\$wrap.find('.ct-media-preview').attr('src', att.url).show();
				});
				frame.open();
			});

			function sync(\$cb){ \$cb.closest('.ct-card').toggleClass('is-on', \$cb.is(':checked')); }
			$('.ct-enable').on('change', function(){ sync($(this)); }).each(function(){ sync($(this)); });

			$('tr[data-show-if]').each(function(){
				var \$row = $(this);
				var ctrl = document.getElementById(\$row.attr('data-show-if'));
				if(!ctrl){ return; }
				var want = String(\$row.attr('data-show-if-value'));
				var upd = function(){ \$row.toggle(String($(ctrl).val()) === want); };
				$(ctrl).on('change keyup', upd); upd();
			});
		});
		";
	}
}
