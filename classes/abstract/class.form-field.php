<?php
/**
 * @package unomoon-form
 * @author websoudan
 * @license GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Unomoon_Form_Abstract_Form_Field
 */
abstract class Unomoon_Form_Abstract_Form_Field {

	/**
	 * Shortcode name.
	 *
	 * @var string
	 */
	protected $shortcode_name;

	/**
	 * Display name.
	 *
	 * @var string
	 */
	protected $display_name;

	/**
	 * @var Unomoon_Form_Form
	 */
	protected $Form;

	/**
	 * @var Unomoon_Form_Data
	 */
	protected $Data;

	/**
	 * Default attributes.
	 *
	 * @var array
	 */
	protected $defaults = array();

	/**
	 * Attirbutes of shortcode.
	 *
	 * @var array
	 */
	protected $atts = array();

	/**
	 * Form key.
	 *
	 * @var string
	 */
	protected $form_key;

	/**
	 * Types of form type.
	 * input|select|button|input_button|error|other.
	 *
	 * @var string
	 */
	protected $type = 'other';

	/**
	 * Content of shortcode.
	 *
	 * @var string
	 */
	protected $element_content = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->_set_names();
		$this->_set_defaults();
		add_filter( 'unomoonform_form_fields', array( $this, '_unomoonform_form_fields' ) );
		add_filter( 'unomoonform_tag_generator_group', array( $this, '_unomoonform_tag_generator_group' ) );
	}

	/**
	 * Add form field shortcodes.
	 *
	 * @param Unomoon_Form_Form $Form     Unomoon_Form_Form object.
	 * @param string          $form_key Form key.
	 * @param string          $view_flg View flg.
	 * @return boolean
	 */
	public function initialize( Unomoon_Form_Form $Form, $form_key, $view_flg ) {
		if ( empty( $this->shortcode_name ) ) {
			return false;
		}

		$this->Form     = $Form;
		$this->form_key = $form_key;
		$this->Data     = Unomoon_Form_Data::connect( $form_key );

		switch ( $view_flg ) {
			case 'input':
				add_shortcode( $this->shortcode_name, array( $this, '_input_page' ) );
				break;
			case 'confirm':
				add_shortcode( $this->shortcode_name, array( $this, '_confirm_page' ) );
				break;
			case 'complete':
				break;
			default:
				wp_die( esc_html( '$view_flg is not right value. $view_flg is ' . $view_flg . ' now.' ) );
		}

		return true;
	}

	/**
	 * Set shortcode_name and display_name.
	 * Overwrite required for each child class.
	 *
	 * @return array
	 */
	abstract protected function set_names();

	/**
	 * Set shortcode_name and display_name.
	 * Overwrite required for each child class.
	 */
	private function _set_names() {
		$args = $this->set_names();

		if ( empty( $args['shortcode_name'] ) || empty( $args['display_name'] ) ) {
			wp_die( esc_html( get_class( $this ) . '::set_names() returns not right values. Returned values is ' . wp_json_encode( $args ) . ' now.' ) );
		}

		$this->shortcode_name = $args['shortcode_name'];
		$this->display_name   = $args['display_name'];
	}

	/**
	 * Set default attributes.
	 *
	 * @return array
	 */
	abstract protected function set_defaults();

	/**
	 * Set default attributes.
	 */
	private function _set_defaults() {
		$this->defaults = $this->set_defaults();
	}

	/**
	 * Whether this upload field ([unomoonform_file] or [unomoonform_image]) is written in the saved form content.
	 * Since 5.2, upload fields can not be added, so the others are not displayed.
	 *
	 * @return bool
	 */
	protected function _is_saved_upload_field() {
		$name     = $this->atts['name'] ?? '';
		$is_saved = Unomoon_Form_Upload_Field_Restriction_Controller::is_saved_field(
			Unomoon_Form_Functions::get_form_id_from_form_key( $this->form_key ),
			$name,
			$this->shortcode_name
		);

		// Nothing is displayed for visitors, so tell developers why the field has disappeared.
		if ( ! $is_saved ) {
			_doing_it_wrong(
				__METHOD__,
				esc_html(
					sprintf(
						'The upload field [%1$s name="%2$s"] was not displayed because it is not written in the saved content of the form %3$s. If the form has the "required" validation rule for this field, remove it too, or the form can not be submitted.',
						$this->shortcode_name,
						$name,
						$this->form_key
					)
				),
				'5.2.1.1'
			);
		}

		return $is_saved;
	}

	/**
	 * Return the key of the posted data and files of this upload field.
	 *
	 * wp_kses_post() changes name="a&b" in the saved content into name="a&amp;b" in $this->atts.
	 * Browsers decode it and send a&b, so the posted data is looked up by the decoded name.
	 *
	 * @return string
	 */
	protected function _get_upload_field_key() {
		return Unomoon_Form_Upload_Field_Restriction_Controller::decode_name( $this->atts['name'] ?? '' );
	}

	/**
	 * Return the name of the file that is uploaded for this upload field and kept in the temporary directory.
	 *
	 * @param bool $only_uploaded True to return only the file that is in the list of the uploaded files.
	 * @return string Empty when there is no file.
	 * @throws \RuntimeException When the name or the value can not be a path in the temporary directory.
	 */
	protected function _get_uploaded_file_name( $only_uploaded = false ) {
		$key   = $this->_get_upload_field_key();
		$value = $this->Data->get_raw( $key );
		if ( empty( $value ) || ! is_string( $value ) ) {
			return '';
		}

		if ( $only_uploaded ) {
			$upload_file_keys = $this->Data->get_post_value_by_key( Unomoon_Form_Config::UPLOAD_FILE_KEYS );
			if ( ! is_array( $upload_file_keys ) || ! in_array( $key, array_map( 'strval', $upload_file_keys ), true ) ) {
				return '';
			}
		}

		$form_id  = Unomoon_Form_Functions::get_form_id_from_form_key( $this->Data->get_form_key() );
		$filepath = Unomoon_Form_Directory::generate_user_filepath( $form_id, $key, $value );

		return $filepath && file_exists( $filepath ) ? $value : '';
	}

	/**
	 * Return HTML of error message.
	 *
	 * @param  string $name Field name.
	 * @return string
	 */
	protected function get_error( $name ) {
		if ( ! is_array( $this->Data->get_validation_error( $name ) ) ) {
			return;
		}

		$error_html = '';
		$start_tag  = '<span class="error">';
		$end_tag    = '</span>';
		foreach ( $this->Data->get_validation_error( $name ) as $rule => $error ) {
			$rule  = strtolower( $rule );
			$error = apply_filters(
				'unomoonform_error_message_' . $this->form_key,
				$error,
				$name,
				$rule
			);

			$error_html .= apply_filters(
				'unomoonform_error_message_html',
				$start_tag . esc_html( $error ) . $end_tag,
				$error,
				$start_tag,
				$end_tag,
				$this->form_key,
				$name,
				$rule
			);
		}

		if ( $error_html ) {
			return apply_filters( 'unomoonform_error_message_wrapper', $error_html, $this->form_key );
		}
	}

	/**
	 * Callback of add shortcode for input page.
	 *
	 * @return string
	 */
	abstract protected function input_page();

	/**
	 * Callback of add shortcode for input page.
	 *
	 * @param array  $atts            Attributes of shortcode.
	 * @param string $element_content Content of shortcode.
	 * @return string
	 */
	public function _input_page( $atts, $element_content = null ) {
		$this->element_content = $element_content;

		if ( array_key_exists( 'value', $this->defaults ) && isset( $atts['name'] ) && ! isset( $atts['value'] ) ) {
			$atts['value'] = apply_filters(
				'unomoonform_value_' . $this->form_key,
				$this->defaults['value'],
				$atts['name']
			);
		}
		$this->atts = shortcode_atts( $this->defaults, $atts );

		return $this->input_page();
	}

	/**
	 * Callback of add shortcode for confirm page.
	 *
	 * @return string
	 */
	abstract protected function confirm_page();

	/**
	 * Callback of add shortcode for confirm page.
	 *
	 * @param array  $atts            Attributes of shortcode.
	 * @param string $element_content Content of shortcode.
	 * @return string
	 */
	public function _confirm_page( $atts, $element_content = null ) {
		$this->element_content = $element_content;
		$this->atts            = shortcode_atts( $this->defaults, $atts );

		return $this->confirm_page();
	}

	/**
	 * Return array for children of select, checkbox and radio.
	 * If including ":", Split and use the before as the name and the after as the label.
	 * The names and labels are plain text: escape them when they are output.
	 *
	 * @param string|array $_children Children.
	 * @return array
	 */
	public function get_children( $_children ) {
		$children = array();
		if ( ! empty( $_children ) && ! is_array( $_children ) ) {
			$_children = explode( ',', $_children );
		}

		if ( is_array( $_children ) ) {
			foreach ( $_children as $child ) {
				$temp_replacement = '@-[_-_]-@';
				if ( preg_match( '/(^:[^:])|([^:]:[^:])/', $child ) ) {
					$child = str_replace( '::', $temp_replacement, $child );
					$child = explode( ':', $child, 2 );
				} else {
					$child = str_replace( '::', $temp_replacement, $child );
					$child = array( $child );
				}
				foreach ( $child as $child_key => $child_value ) {
					$child[ $child_key ] = str_replace( $temp_replacement, ':', $child_value );
				}
				if ( count( $child ) === 1 ) {
					$children[ $child[0] ] = $child[0];
				} else {
					$children[ $child[0] ] = $child[1];
				}
			}
		}

		if ( $this->form_key ) {
			$children = apply_filters( 'unomoonform_choices_' . $this->form_key, $children, $this->atts );
		}

		if ( ! is_array( $children ) ) {
			return $children;
		}

		$normalized_children = array();
		foreach ( $children as $key => $label ) {
			$normalized_children[ $this->_normalize_choice( (string) $key ) ] = $this->_normalize_choice( $label );
		}

		return $normalized_children;
	}

	/**
	 * Return the text as the browser shows it and sends it back.
	 * Attributes of form shortcodes can contain HTML entities (e.g. "&amp;"), but posted values never do,
	 * so the choices are compared with posted values in this form.
	 * esc_attr() and esc_html() leave existing entities as they are, so this repeats until none are left.
	 * convert_invalid_entities() is for references such as "&#150;", which browsers read as Windows-1252.
	 * The returned value is not escaped.
	 *
	 * @param mixed $value Choice, default value or separator.
	 * @return mixed
	 */
	protected function _normalize_choice( $value ) {
		if ( ! is_string( $value ) ) {
			return $value;
		}

		do {
			$previous = $value;
			$value    = html_entity_decode( convert_invalid_entities( esc_attr( $value ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		} while ( $value !== $previous );

		return $value;
	}

	/**
	 * Generate tag generator.
	 */
	public function add_tag_generator() {
		add_action( 'unomoonform_tag_generator_dialog', array( $this, '_unomoonform_tag_generator_dialog' ) );

		if ( 'other' !== $this->type ) {
			$tag = 'unomoonform_tag_generator_' . $this->type . '_option';
		} else {
			$tag = 'unomoonform_tag_generator_option';
		}

		add_action( $tag, array( $this, '_unomoonform_tag_generator_option' ) );
	}

	/**
	 * Display tag generator wrapper.
	 */
	public function _unomoonform_tag_generator_dialog() {
		?>
		<div id="dialog-<?php echo esc_attr( $this->shortcode_name ); ?>" class="unomoonform-dialog" title="<?php echo esc_attr( $this->shortcode_name ); ?>">
			<div class="form">
				<?php $this->unomoonform_tag_generator_dialog( $this->defaults ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Display tag generator dialog.
	 * Overwrite required for each child class.
	 */
	public function unomoonform_tag_generator_dialog() {
	}

	/**
	 * Display tag generator selectbox.
	 */
	public function _unomoonform_tag_generator_option() {
		?>
		<option value="<?php echo esc_attr( $this->shortcode_name ); ?>"><?php echo esc_html( $this->display_name ); ?></option>
		<?php
	}

	/**
	 * Generate array of form fields.
	 *
	 * @param array $form_fields Array of Unomoon_Form_Abstract_Form_Field.
	 * @return array
	 */
	public function _unomoonform_form_fields( array $form_fields ) {
		return array_merge( $form_fields, array( $this->shortcode_name => $this ) );
	}

	/**
	 * Add tag generator group.
	 *
	 * @param array $group Tag generator group.
	 * @return array
	 */
	public function _unomoonform_tag_generator_group( $group ) {
		$group[ $this->type ] = $this->type;
		return $group;
	}

	/**
	 * Return display name.
	 *
	 * @return string
	 */
	public function get_display_name() {
		return $this->display_name;
	}

	/**
	 * Return shortcode name.
	 *
	 * @return string
	 */
	public function get_shortcode_name() {
		return $this->shortcode_name;
	}

	/**
	 * Return value for setting field of Tag generator dialog.
	 *
	 * @param string $key     Attribute name.
	 * @param array  $options Options.
	 * @return string
	 */
	public function get_value_for_generator( $key, $options ) {
		$attributes = array_keys( $this->defaults );
		$attributes = array_flip( $attributes );

		if ( ! isset( $attributes[ $key ] ) ) {
			return;
		}

		if ( isset( $options[ $key ] ) ) {
			return $options[ $key ];
		} else {
			return '';
		}
	}

	/**
	 * Remove HTML tags from all string options of a jQuery UI widget.
	 *
	 * The options come from the shortcode's js attribute, which anyone who can edit
	 * forms can set, including users without unfiltered_html. The date picker and month picker
	 * render some of them (button labels, month names) as HTML, so no option may carry markup.
	 *
	 * @param array $options Widget options.
	 * @return array
	 */
	protected function _strip_tags_deep( array $options ) {
		foreach ( $options as $key => $value ) {
			if ( is_array( $value ) ) {
				$options[ $key ] = $this->_strip_tags_deep( $value );
			} elseif ( is_string( $value ) ) {
				$options[ $key ] = wp_strip_all_tags( $value );
			}
		}
		return $options;
	}
}
