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
		add_filter( 'wp_insert_post_data', array( $this, '_wp_insert_post_data' ), 10, 2 );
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

		$post_id       = ! empty( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		$saved_content = '';
		if ( $post_id && Unomoon_Form_Config::NAME === get_post_type( $post_id ) ) {
			$saved_content = (string) get_post_meta( $post_id, self::BASE_CONTENT_KEY, true );
			if ( '' === $saved_content ) {
				$saved_content = (string) get_post_field( 'post_content', $post_id, 'raw' );
			}
		}

		$removed = array();
		$content = self::filter_content( wp_unslash( $data['post_content'] ), $saved_content, $removed );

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
		$this->_set_notice( $post_id, wp_unslash( $data['post_title'] ?? '' ), $removed );

		return $data;
	}

	/**
	 * Return the content without restricted shortcodes that do not exist in the saved content.
	 * Only the shortcodes themselves are removed. Any text between them is kept.
	 *
	 * @param string $content       New content.
	 * @param string $saved_content Saved content.
	 * @param array  $removed       Removed shortcodes.
	 * @return string
	 */
	public static function filter_content( $content, $saved_content, &$removed = array() ) {
		$removed  = array();
		$saved    = self::_get_signatures( $saved_content );
		$filtered = $content;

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

			// Never lose the form content when the regular expression fails.
			if ( null === $filtered ) {
				$removed = array();
				return $content;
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
		$counts = array_count_values( self::_get_signatures( $content ) );
		foreach ( array_count_values( self::_get_signatures( $saved_content ) ) as $signature => $count ) {
			if ( ( $counts[ $signature ] ?? 0 ) < $count ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Return the names of the upload fields that the content displays.
	 * do_shortcode() itself finds the shortcodes, so that the result is always the same as the displayed form.
	 *
	 * @param string $content Form content.
	 * @return string[]
	 */
	public static function get_field_names( $content ) {
		global $shortcode_tags;

		$names    = array();
		$callback = function ( $atts ) use ( &$names ) {
			if ( is_array( $atts ) && isset( $atts['name'] ) && '' !== $atts['name'] ) {
				$names[] = $atts['name'];
			}
			return '';
		};

		// Only the upload fields are processed, in the same way as WP_Embed::run_shortcode() does.
		$original_shortcode_tags = $shortcode_tags;
		try {
			$shortcode_tags = array_fill_keys( self::SHORTCODES, $callback ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
			do_shortcode( $content );
		} finally {
			$shortcode_tags = $original_shortcode_tags; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the original value.
		}

		return array_values( array_unique( $names ) );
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
	 * Return the signatures of the restricted shortcodes in the content.
	 *
	 * @param string $content Form content.
	 * @return string[]
	 */
	protected static function _get_signatures( $content ) {
		$signatures  = array();
		$has_closing = self::_has_closing( $content );
		preg_match_all( self::_get_regex(), $content, $matches, PREG_SET_ORDER );
		foreach ( $matches as $match ) {
			if ( empty( $match[5] ) && ! self::_is_escaped( $match, $has_closing ) ) {
				$signatures[] = self::_get_signature( $match );
			}
		}
		return $signatures;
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
	 * Set the removed shortcodes of the form to the notice. The previous ones of the same form are replaced.
	 * When there is no current user (e.g. WP-CLI), it is displayed to the next user who manages forms.
	 *
	 * @param int      $post_id Form ID. 0 when the form is being created.
	 * @param string   $title   Form title.
	 * @param string[] $removed Removed shortcodes.
	 */
	protected function _set_notice( $post_id, $title, $removed ) {
		$user_id = get_current_user_id();
		$notices = get_transient( self::NOTICE_KEY . $user_id );
		$notices = is_array( $notices ) ? $notices : array();

		if ( $removed ) {
			$notices[ $post_id ? $post_id : 'new-' . count( $notices ) ] = array(
				'title'      => $title,
				'shortcodes' => $removed,
			);
		} elseif ( isset( $notices[ $post_id ] ) ) {
			unset( $notices[ $post_id ] );
		} else {
			return;
		}

		set_transient( self::NOTICE_KEY . $user_id, $notices, $user_id ? MINUTE_IN_SECONDS * 5 : DAY_IN_SECONDS );
	}

	/**
	 * Display the removed shortcodes.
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

		if ( ! $notices ) {
			return;
		}
		?>
		<div class="notice notice-error">
			<p>
				<strong><?php esc_html_e( 'Unomoon Form: Some form tags were removed', 'unomoon-form' ); ?></strong><br>
				<?php esc_html_e( 'Since version 5.2, the [unomoonform_file] and [unomoonform_image] form tags can no longer be added or changed. The following form tags were removed:', 'unomoon-form' ); ?>
			</p>
			<ul>
				<?php foreach ( $notices as $notice ) : ?>
					<?php foreach ( $notice['shortcodes'] as $shortcode ) : ?>
						<li><?php echo esc_html( '' !== $notice['title'] ? $notice['title'] : __( '(no title)', 'unomoon-form' ) ); ?>: <code><?php echo esc_html( $shortcode ); ?></code></li>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
