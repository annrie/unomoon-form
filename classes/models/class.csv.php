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
 * Unomoon_Form_CSV
 */
class Unomoon_Form_CSV {

	/**
	 * @var string
	 */
	protected $post_type;

	/**
	 * Constructor.
	 *
	 * @param string $post_type Post type name.
	 */
	public function __construct( $post_type ) {
		$this->post_type = $post_type;
	}

	/**
	 * Download CSV.
	 */
	public function download() {
		$key_of_csv_download = Unomoon_Form_Config::NAME . '-csv-download';

		if ( ! isset( $_POST[ $key_of_csv_download ] ) || ! check_admin_referer( Unomoon_Form_Config::NAME ) ) {
			return;
		}

		$csv = $this->_generate_csv();

		$file_name = 'unomoon_form_' . date_i18n( 'YmdHis' ) . '.csv';
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename=' . $file_name );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV body served with a text/csv content type, not HTML.
		echo $csv;
		exit;
	}

	/**
	 * Generate CSV.
	 *
	 * @return string
	 */
	protected function _generate_csv() {
		$posts_per_page = $this->_get_posts_per_page();
		$paged          = $this->_get_paged();

		$args = apply_filters( 'unomoonform_get_inquiry_data_args-' . $this->post_type, array() );
		if ( empty( $args ) || ! is_array( $args ) ) {
			$args = array();
		}
		$args = array_merge(
			$args,
			array(
				'post_type'      => $this->post_type,
				'posts_per_page' => $posts_per_page,
				'paged'          => $paged,
				'post_status'    => 'any',
			)
		);

		$posts_mwf = get_posts( $args );

		// CSVの内容を貯める
		$csv = '';

		// 見出しを追加
		$rows    = array();
		$rows[0] = $this->_get_csv_headings( $posts_mwf );

		// 各データを追加
		$rows = array_merge( $rows, $this->_get_rows( $posts_mwf, $rows[0] ) );

		// エンコード
		foreach ( $rows as $row ) {
			foreach ( $row as $column_name => $column ) {
				$row[ $column_name ] = $this->_escape_double_quote( $this->_escape_leading_character( $column ) );
			}
			$csv .= implode( ',', $row ) . "\r\n";
		}
		$to_encoding = apply_filters( 'unomoonform_csv_encoding-' . $this->post_type, 'sjis-win' );

		return mb_convert_encoding( $csv, $to_encoding, get_option( 'blog_charset' ) );
	}

	/**
	 * Return number of CSV output.
	 *
	 * @return int
	 */
	public function _get_posts_per_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_admin_referer() in download().
		if ( isset( $_POST['download-all'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['download-all'] ) ) ) {
			return -1;
		}

		$current_user   = wp_get_current_user();
		$posts_per_page = get_user_meta( $current_user->ID, 'edit_' . $this->post_type . '_per_page', true );
		if ( ! empty( $posts_per_page ) ) {
			return $posts_per_page;
		}

		return 20;
	}

	/**
	 * Return page number of CSV output.
	 *
	 * @return int
	 */
	public function _get_paged() {
		$posts_per_page = $this->_get_posts_per_page();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified by check_admin_referer() in download().
		$paged = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 0;
		if ( $paged > 0 && $posts_per_page > 0 ) {
			return $paged;
		}
		return 1;
	}

	/**
	 * Genrate headings of CSV.
	 *
	 * @param array $posts Array of WP_Post.
	 * @return array
	 */
	protected function _get_csv_headings( array $posts ) {
		$columns  = array(
			'ID'              => 'ID',
			'admin_mail_to'   => __( 'Admin Email To', 'unomoon-form' ),
			'response_status' => __( 'Response Status', 'unomoon-form' ),
			'post_date'       => 'post_date',
			'post_modified'   => 'post_modified',
			'post_title'      => 'post_title',
		);
		$_columns = array();
		foreach ( $posts as $post ) {
			$post_custom_keys = get_post_custom_keys( $post->ID );
			if ( ! is_array( $post_custom_keys ) ) {
				continue;
			}

			foreach ( $post_custom_keys as $key ) {
				if ( preg_match( '/^_/', $key ) ) {
					continue;
				}

				if ( Unomoon_Form_Config::TRACKINGNUMBER === $key ) {
					$columns[ $key ] = Unomoon_Form_Functions::get_tracking_number_title( $this->post_type );
					continue;
				}

				$_columns[ $key ] = $key;
			}
		}

		ksort( $_columns );
		$_columns = apply_filters( 'unomoonform_inquiry_data_columns-' . $this->post_type, $_columns );
		// array_replace() keeps keys of digits, which array_merge() renumbers.
		$columns  = array_replace( $columns, $_columns );
		$columns  = array_replace( $columns, array( 'memo' => __( 'Memo', 'unomoon-form' ) ) );
		$columns  = apply_filters( 'unomoonform_csv_columns-' . $this->post_type, $columns );
		return $columns;
	}

	/**
	 * Generate rows of CSV.
	 *
	 * @param array $posts    Array of WP_Post.
	 * @param array $headings Headings of CSV.
	 * @return array
	 */
	protected function _get_rows( array $posts, array $headings ) {
		global $post;

		$rows = array();
		foreach ( $posts as $post ) {
			setup_postdata( $post );
			$columns = array();
			foreach ( $headings as $key => $value ) {
				$contact_data_setting = new Unomoon_Form_Contact_Data_Setting( $post->ID );
				$response_statuses    = $contact_data_setting->get_response_statuses();
				$column               = '';

				if ( 'response_status' === $key ) {
					$response_status = $contact_data_setting->get( 'response_status' );
					$column          = $response_statuses[ $response_status ];
				} elseif ( 'admin_mail_to' === $key ) {
					$column = $contact_data_setting->get( 'admin_mail_to' );
				} elseif ( 'memo' === $key ) {
					$column = $contact_data_setting->get( 'memo' );
				} elseif ( Unomoon_Form_Config::TRACKINGNUMBER === $key ) {
					$column = get_post_meta( get_the_ID(), Unomoon_Form_Config::TRACKINGNUMBER, true );
				} elseif ( isset( $post->$key ) ) {
					$post_meta = $post->$key;

					if ( $contact_data_setting->is_upload_file_key( $key ) ) {
						// 過去バージョンでの不具合でメタデータが空になっていることがあるのでその場合は代替処理
						if ( '' === $post_meta ) {
							$post_meta = Unomoon_Form_Functions::get_multimedia_id__fallback( $post, $key );
						}
						$column = wp_get_attachment_url( $post_meta );
					} else {
						$column = ( '' === $post_meta || null === $post_meta || false === $post_meta ) ? '' : $post_meta;
					}
				}
				$columns[ $key ] = $column;
			}
			$rows[] = $columns;
		}
		wp_reset_postdata();
		return $rows;
	}

	/**
	 * Prefix a single quote to values starting with a character that spreadsheet
	 * apps treat as the start of a formula (CSV injection).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	protected function _escape_leading_character( $value ) {
		$value = (string) $value;
		if ( '' !== $value && false !== strpos( "=+-@\t\r\n", $value[0] ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * Escape double quotes.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	protected function _escape_double_quote( $value ) {
		$value = str_replace( '"', '""', $value );
		return '"' . $value . '"';
	}
}
