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
 * Unomoon_Form_Upload_Field_Restriction_Controller
 *
 * Since 5.2, the [unomoonform_file] and [unomoonform_image] shortcodes can no longer be
 * added to forms. Shortcodes that already exist in a saved form are kept as
 * they are, and any other one is removed when the form is saved.
 */
class Unomoon_Form_Upload_Field_Restriction_Controller {

	/**
	 * Restricted shortcode names.
	 *
	 * @var array
	 */
	const SHORTCODES = array( 'unomoonform_file', 'unomoonform_image' );

	/**
	 * Transient key prefix for the notice of removed shortcodes.
	 */
	const NOTICE_KEY = 'unomoonform_removed_upload_fields_';

	/**
	 * Post meta key for the form content before autosaves.
	 */
	const BASE_CONTENT_KEY = '_unomoonform_content_before_autosave';

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Runs last, so that it also works when another filter changes the post type or the content.
		add_filter( 'wp_insert_post_data', array( $this, '_wp_insert_post_data' ), PHP_INT_MAX, 2 );
		add_action( 'admin_notices', array( $this, '_notice' ) );
	}

	/**
	 * Remove restricted shortcodes that do not exist in the saved form.
	 *
	 * @param array $data    Slashed, sanitized and processed post data.
	 * @param array $postarr Slashed, sanitized and processed post data before processing.
	 * @return array
	 */
	public function _wp_insert_post_data( $data, $postarr ) {
		if ( ! isset( $data['post_type'], $data['post_content'] ) || Unomoon_Form_Config::NAME !== $data['post_type'] ) {
			return $data;
		}

		$post_id         = ! empty( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		$title           = wp_unslash( $data['post_title'] ?? '' );
		$current_content = '';
		$saved_content   = '';
		if ( $post_id && Unomoon_Form_Config::NAME === get_post_type( $post_id ) ) {
			$current_content = (string) get_post_field( 'post_content', $post_id, 'raw' );
			$saved_content   = (string) get_post_meta( $post_id, self::BASE_CONTENT_KEY, true );
			if ( '' === $saved_content ) {
				$saved_content = $current_content;
			}
		}

		$removed    = array();
		$is_checked = true;
		$content    = self::filter_content( wp_unslash( $data['post_content'] ), $saved_content, $removed, $is_checked );

		// A content that could not be checked is never saved. The form stays as it is now, including its last autosave.
		if ( ! $is_checked ) {
			$data['post_content'] = wp_slash( $current_content );
			$this->_set_notice( $post_id, $title, array(), false );
			return $data;
		}

		// An autosave overwrites a draft itself, and the saved form decides which shortcodes are kept.
		// Remember the form before the autosave, so that a shortcode being edited can still be put back.
		if ( '' !== $saved_content ) {
			if ( ! defined( 'DOING_AUTOSAVE' ) || ! DOING_AUTOSAVE ) {
				delete_post_meta( $post_id, self::BASE_CONTENT_KEY );
			} elseif ( self::_has_lost_shortcodes( $content, $saved_content ) ) {
				update_post_meta( $post_id, self::BASE_CONTENT_KEY, wp_slash( $saved_content ) );
			}
		}

		if ( $removed ) {
			$data['post_content'] = wp_slash( $content );
		}
		$this->_set_notice( $post_id, $title, $removed );

		return $data;
	}

	/**
	 * Return the content without restricted shortcodes that do not exist in the saved content.
	 * Only the shortcodes themselves are removed. Any text between them is kept.
	 *
	 * When the regular expression fails, the saved content is returned as it is,
	 * so that a content that is not checked is never used.
	 *
	 * @param string $content       New content.
	 * @param string $saved_content Saved content.
	 * @param array  $removed       Removed shortcodes.
	 * @param bool   $is_checked    False when the content could not be checked.
	 * @return string
	 */
	public static function filter_content( $content, $saved_content, &$removed = array(), &$is_checked = true ) {
		$removed    = array();
		$is_checked = true;
		$filtered   = $content;
		$saved      = self::_get_signatures( $saved_content );
		if ( null === $saved ) {
			$is_checked = false;
			return $saved_content;
		}

		// Check the result again until nothing is removed.
		do {
			$permitted    = $saved;
			$has_closing  = self::_has_closing( $filtered );
			$drop_closing = array();
			$count        = count( $removed );

			$filtered = preg_replace_callback(
				self::_get_regex(),
				function ( $match ) use ( &$permitted, &$removed, &$drop_closing, $has_closing ) {
					// A closing tag is removed together with its opening tag.
					if ( ! empty( $match[5] ) ) {
						$drop = ! empty( $drop_closing[ $match[5] ] );

						$drop_closing[ $match[5] ] = false;
						return $drop ? '' : $match[0];
					}

					$drop_closing[ $match[2] ] = false;
					if ( self::_is_escaped( $match, $has_closing ) ) {
						return $match[0];
					}

					$index = array_search( self::_get_signature( $match ), $permitted, true );
					if ( false !== $index ) {
						unset( $permitted[ $index ] );
						return $match[0];
					}

					$drop_closing[ $match[2] ] = true;

					$removed[] = substr( $match[0], strlen( $match[1] ), strlen( $match[0] ) - strlen( $match[1] . $match[4] ) );
					return $match[1] . $match[4];
				},
				$filtered
			);

			if ( null === $filtered ) {
				$removed    = array();
				$is_checked = false;
				return $saved_content;
			}
		} while ( count( $removed ) > $count );

		return $filtered;
	}

	/**
	 * Whether any restricted shortcode of the saved content is not in the content.
	 *
	 * @param string $content       New content.
	 * @param string $saved_content Saved content.
	 * @return bool
	 */
	protected static function _has_lost_shortcodes( $content, $saved_content ) {
		$signatures       = self::_get_signatures( $content );
		$saved_signatures = self::_get_signatures( $saved_content );
		if ( null === $signatures || null === $saved_signatures ) {
			return true;
		}

		$counts = array_count_values( $signatures );
		foreach ( array_count_values( $saved_signatures ) as $signature => $count ) {
			if ( ( $counts[ $signature ] ?? 0 ) < $count ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Return the names of the upload fields that the content displays.
	 * do_shortcode() itself finds the shortcodes, so that the result is always the same as the displayed form.
	 * The names are decoded, so they are the same as the keys of $_FILES.
	 *
	 * @param string $content Form content.
	 * @return string[]
	 */
	public static function get_displayed_field_names( $content ) {
		global $shortcode_tags;

		$names    = array();
		$callback = function ( $atts ) use ( &$names ) {
			if ( is_array( $atts ) && isset( $atts['name'] ) && '' !== $atts['name'] ) {
				$names[] = self::decode_name( $atts['name'] );
			}
			return '';
		};

		// The form is sanitized before its shortcodes are processed.
		// e.g. [unomoonform_<x>file] becomes [unomoonform_file] when it is displayed.
		$content = wp_kses_post( $content );

		// Only the upload fields are processed, in the same way as WP_Embed::run_shortcode() does.
		$original_shortcode_tags = $shortcode_tags;
		try {
			$shortcode_tags = array_fill_keys( self::SHORTCODES, $callback ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
			do_shortcode( $content, true ); // Upload fields are never displayed in HTML attributes.
		} finally {
			$shortcode_tags = $original_shortcode_tags; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the original value.
		}

		return array_values( array_unique( $names ) );
	}

	/**
	 * Return the names of the upload fields that are written in the saved form content.
	 *
	 * The displayed form can have other upload fields, because the content is sanitized and filtered.
	 * Those have not been checked by filter_content(), so they must not work.
	 *
	 * @param int|string $form_id Form ID.
	 * @return array<string,string[]> Decoded names for each shortcode name. No name when the content can not be checked.
	 */
	public static function get_saved_field_names( $form_id ) {
		$names = array_fill_keys( self::SHORTCODES, array() );
		if ( ! $form_id || Unomoon_Form_Config::NAME !== get_post_type( $form_id ) ) {
			return $names;
		}

		$matches = self::_find_shortcodes( (string) get_post_field( 'post_content', $form_id, 'raw' ) );
		foreach ( (array) $matches as $match ) {
			$atts = shortcode_parse_atts( $match[3] );
			if ( is_array( $atts ) && isset( $atts['name'] ) && '' !== $atts['name'] ) {
				$names[ $match[2] ][] = self::decode_name( $atts['name'] );
			}
		}
		return $names;
	}

	/**
	 * Whether the upload field is written in the saved form content.
	 *
	 * @param int|string  $form_id        Form ID.
	 * @param string      $name           Field name as it is in the attribute of the shortcode.
	 * @param string|null $shortcode_name Shortcode name. Any restricted shortcode when null.
	 * @return bool
	 */
	public static function is_saved_field( $form_id, $name, $shortcode_name = null ) {
		$names = self::get_saved_field_names( $form_id );
		$names = null === $shortcode_name ? array_merge( ...array_values( $names ) ) : ( $names[ $shortcode_name ] ?? array() );
		return in_array( self::decode_name( $name ), $names, true );
	}

	/**
	 * Return the names of the upload fields whose files are accepted.
	 * They are the fields that are both displayed and written in the saved form content.
	 *
	 * @param int|string $form_id Form ID.
	 * @param string     $content Form content to display.
	 * @return string[]
	 */
	public static function get_accepted_field_names( $form_id, $content ) {
		$saved_names = array_merge( ...array_values( self::get_saved_field_names( $form_id ) ) );
		return array_values( array_intersect( self::get_displayed_field_names( $content ), $saved_names ) );
	}

	/**
	 * Decode character references in a field name, in the same way as browsers do before sending it.
	 * A name must be decoded only once: name="a&amp;amp;b" is the field a&amp;b, not a&b.
	 *
	 * @param mixed $name Field name as it is in the attribute of the shortcode.
	 * @return string
	 */
	public static function decode_name( $name ) {
		return html_entity_decode( (string) $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Regular expression for the opening and closing tags of the restricted shortcodes.
	 *
	 * 1: An extra [ for escaping, 2: Shortcode name, 3: Attributes, 4: An extra ] for escaping,
	 * 5: Shortcode name of a closing tag.
	 *
	 * @return string
	 */
	protected static function _get_regex() {
		$names = implode( '|', self::SHORTCODES );
		return '/\[(\[?)(' . $names . ')(?![\w-])([^\]\/]*+(?:\/(?!\])[^\]\/]*+)*+)\/?\](\]?)|\[\/(' . $names . ')\]/';
	}

	/**
	 * Find the opening tags of the restricted shortcodes in the content. Escaped ones are not returned.
	 *
	 * @param string $content Form content.
	 * @return array[]|null Matches of the regular expression. Null when it fails, which does not mean that there are none.
	 */
	protected static function _find_shortcodes( $content ) {
		if ( false === preg_match_all( self::_get_regex(), $content, $matches, PREG_SET_ORDER ) ) {
			return null;
		}

		$has_closing = self::_has_closing( $content );
		return array_values(
			array_filter(
				$matches,
				function ( $match ) use ( $has_closing ) {
					return empty( $match[5] ) && ! self::_is_escaped( $match, $has_closing );
				}
			)
		);
	}

	/**
	 * Return the signatures of the restricted shortcodes in the content.
	 *
	 * @param string $content Form content.
	 * @return string[]|null Null when the content can not be checked.
	 */
	protected static function _get_signatures( $content ) {
		$matches = self::_find_shortcodes( $content );
		return null === $matches ? null : array_map( array( __CLASS__, '_get_signature' ), $matches );
	}

	/**
	 * Return a string that is the same for shortcodes with the same name and attributes.
	 * Line feed codes, quotation marks and character references may differ even when a shortcode is not edited.
	 *
	 * @param array $match Matched opening tag.
	 * @return string
	 */
	protected static function _get_signature( $match ) {
		$atts = array_map(
			function ( $value ) {
				return html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			},
			(array) shortcode_parse_atts( Unomoon_Form_Functions::convert_eol( $match[3] ) )
		);
		ksort( $atts, SORT_STRING );
		return $match[2] . ' ' . wp_json_encode( $atts, JSON_PARTIAL_OUTPUT_ON_ERROR );
	}

	/**
	 * Return which of the restricted shortcodes have a closing tag in the content.
	 *
	 * @param string $content Form content.
	 * @return array<string,bool>
	 */
	protected static function _has_closing( $content ) {
		$has_closing = array();
		foreach ( self::SHORTCODES as $shortcode ) {
			$has_closing[ $shortcode ] = false !== strpos( $content, '[/' . $shortcode . ']' );
		}
		return $has_closing;
	}

	/**
	 * Whether the shortcode is escaped like [[unomoonform_file]].
	 * It may not be treated as escaped when there is a closing tag.
	 *
	 * @param array $match       Matched opening tag.
	 * @param array $has_closing Return value of _has_closing().
	 * @return bool
	 */
	protected static function _is_escaped( $match, $has_closing ) {
		return '[' === $match[1] && ']' === $match[4] && ! $has_closing[ $match[2] ];
	}

	/**
	 * Set the result of saving the form to the notice. The previous one of the same form is replaced.
	 * When there is no current user (e.g. WP-CLI), it is displayed to the next user who manages forms.
	 *
	 * @param int      $post_id    Form ID. 0 when the form is being created.
	 * @param string   $title      Form title.
	 * @param string[] $removed    Removed shortcodes.
	 * @param bool     $is_checked False when the content could not be checked, so it was not saved.
	 */
	protected function _set_notice( $post_id, $title, $removed, $is_checked = true ) {
		$user_id = get_current_user_id();
		$notices = get_transient( self::NOTICE_KEY . $user_id );
		$notices = is_array( $notices ) ? $notices : array();

		if ( $removed || ! $is_checked ) {
			$notices[ $post_id ? $post_id : 'new-' . count( $notices ) ] = array(
				'title'      => $title,
				'shortcodes' => $removed,
				'unchecked'  => ! $is_checked,
			);
		} elseif ( isset( $notices[ $post_id ] ) ) {
			unset( $notices[ $post_id ] );
		} else {
			return;
		}

		set_transient( self::NOTICE_KEY . $user_id, $notices, $user_id ? MINUTE_IN_SECONDS * 5 : DAY_IN_SECONDS );
	}

	/**
	 * Display the forms whose content was not saved, and the removed shortcodes.
	 */
	public function _notice() {
		if ( ! current_user_can( Unomoon_Form_Config::CAPABILITY ) ) {
			return;
		}

		$notices = array();
		foreach ( array( get_current_user_id(), 0 ) as $user_id ) {
			$user_notices = get_transient( self::NOTICE_KEY . $user_id );
			if ( $user_notices && is_array( $user_notices ) ) {
				$notices = array_merge( $notices, array_values( $user_notices ) );
				delete_transient( self::NOTICE_KEY . $user_id );
			}
		}

		$unchecked = array();
		$removed   = array();
		foreach ( $notices as $notice ) {
			$notice['title'] = '' !== $notice['title'] ? $notice['title'] : __( '(no title)', 'unomoon-form' );
			if ( ! empty( $notice['unchecked'] ) ) {
				$unchecked[] = $notice;
			} else {
				$removed[] = $notice;
			}
		}

		if ( $unchecked ) {
			$this->_display_unchecked_notice( $unchecked );
		}
		if ( $removed ) {
			$this->_display_removed_notice( $removed );
		}
	}

	/**
	 * Display the forms whose content was not saved because it could not be checked.
	 *
	 * @param array[] $notices Notices.
	 */
	protected function _display_unchecked_notice( $notices ) {
		?>
		<div class="notice notice-error">
			<p>
				<strong><?php esc_html_e( 'Unomoon Form: The form content was not saved', 'unomoon-form' ); ?></strong><br>
				<?php esc_html_e( 'The content of the following forms could not be checked for the [unomoonform_file] and [unomoonform_image] form tags, so the changes to it were not saved. The title and the settings were saved.', 'unomoon-form' ); ?>
			</p>
			<ul>
				<?php foreach ( $notices as $notice ) : ?>
					<li><?php echo esc_html( $notice['title'] ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><?php esc_html_e( 'Please check that these form tags do not have very long attributes, and save the form again. If this message is still displayed, the content that is already saved can not be checked. In that case, please create a new form.', 'unomoon-form' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Display the removed shortcodes.
	 *
	 * @param array[] $notices Notices.
	 */
	protected function _display_removed_notice( $notices ) {
		?>
		<div class="notice notice-error">
			<p>
				<strong><?php esc_html_e( 'Unomoon Form: Some form tags were removed', 'unomoon-form' ); ?></strong><br>
				<?php esc_html_e( 'Since version 5.2, the [unomoonform_file] and [unomoonform_image] form tags can no longer be added or changed. The following form tags were removed:', 'unomoon-form' ); ?>
			</p>
			<ul>
				<?php foreach ( $notices as $notice ) : ?>
					<?php foreach ( $notice['shortcodes'] as $shortcode ) : ?>
						<li><?php echo esc_html( $notice['title'] ); ?>: <code><?php echo esc_html( $shortcode ); ?></code></li>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
