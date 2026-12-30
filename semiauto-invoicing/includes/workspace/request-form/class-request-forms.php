<?php
/**
 * Settings of the request forms.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Forms' ) ) {
	/**
	 * Reads, checks and saves the forms. A text the shop left empty uses the text of the plugin in the language of the page.
	 */
	class OG_PSR_Request_Forms {

		const OPTION      = 'ogpsr_request_forms';
		const OPTION_SHOP = 'ogpsr_request_shop';

		/**
		 * The form every shop has.
		 */
		const MAIN = 'main';

		/**
		 * Settings of a form with their values before anything was saved.
		 */
		const DEFAULTS = array(
			'name'         => '',
			'title'        => '',
			'intro'        => '',
			'button'       => '',
			'thanks'       => '',
			'privacy'      => 'link',
			'privacy_text' => '',
			'guard'        => 'normal',
			'fields'       => array(),
		);

		/**
		 * Settings for all forms: "keep" are months, 0 keeps the requests.
		 */
		const SHOP = array(
			'button'      => 'no',
			'button_form' => self::MAIN,
			'keep'        => 12,
		);

		/**
		 * Texts of the plugin.
		 *
		 * @return array<string, string>
		 */
		public static function get_texts() {
			return array(
				'name'         => __( 'Request a quote', 'semiauto-invoicing' ),
				'title'        => __( 'Request a quote', 'semiauto-invoicing' ),
				'intro'        => __( 'Tell us what you need. We send you a quote by e-mail. Your request is free and does not commit you to anything.', 'semiauto-invoicing' ),
				'button'       => __( 'Send request', 'semiauto-invoicing' ),
				'thanks'       => __( 'Thank you. We have received your request and will answer by e-mail.', 'semiauto-invoicing' ),
				'privacy_text' => __( 'We use your details to answer your request.', 'semiauto-invoicing' ),
			);
		}

		/**
		 * Text of a form.
		 *
		 * @param array  $form Form.
		 * @param string $key  Setting.
		 * @return string
		 */
		public static function get_text( array $form, $key ) {
			$text = trim( (string) ( $form[ $key ] ?? '' ) );
			return '' !== $text ? $text : ( self::get_texts()[ $key ] ?? '' );
		}

		/**
		 * All saved forms as they are.
		 *
		 * @return array<string, array>
		 */
		public static function get_saved() {
			$saved = get_option( self::OPTION, array() );
			$saved = array_filter( is_array( $saved ) ? $saved : array(), 'is_array' );
			return $saved + array( self::MAIN => array() );
		}

		/**
		 * Forms that can be used.
		 *
		 * @return array<string, array>
		 */
		public static function get_all() {
			$saved = self::get_saved();
			/**
			 * Filters the forms that can be used.
			 *
			 * @param array $forms Forms by ID.
			 * @param array $saved Everything that is saved.
			 */
			$forms = (array) apply_filters( 'ogpsr_request_forms', array( self::MAIN => $saved[ self::MAIN ] ), $saved );
			foreach ( $forms as $id => $form ) {
				$forms[ $id ] = array( 'id' => (string) $id ) + $form + self::DEFAULTS;
			}
			return $forms;
		}

		/**
		 * A form. An ID that cannot be used gives the form every shop has, so a page never shows a gap.
		 *
		 * @param string $id ID.
		 * @return array
		 */
		public static function get( $id ) {
			$forms = self::get_all();
			return $forms[ (string) $id ] ?? $forms[ self::MAIN ];
		}

		/**
		 * Settings for all forms.
		 *
		 * @return array
		 */
		public static function get_shop() {
			$shop = get_option( self::OPTION_SHOP, array() );
			return array_intersect_key( is_array( $shop ) ? $shop : array(), self::SHOP ) + self::SHOP;
		}

		/**
		 * All rows for the settings, switched off ones included. The standard fields are always there.
		 *
		 * @param array $form Form.
		 * @return array<int, array>
		 */
		public static function get_rows( array $form ) {
			$standard = self::get_standard();
			$rows     = array();
			foreach ( (array) $form['fields'] as $row ) {
				$id = is_array( $row ) ? (string) ( $row['id'] ?? '' ) : '';
				if ( '' === $id || isset( $rows[ $id ] ) ) {
					continue;
				}
				$row         = isset( $standard[ $id ] ) ? array( 'type' => $standard[ $id ]['type'] ) + $row + $standard[ $id ] : $row;
				$rows[ $id ] = $row + array(
					'type'  => 'text',
					'label' => '',
					'show'  => 'optional',
					'width' => 'full',
					'help'  => '',
				);
			}
			foreach ( $standard as $id => $row ) {
				if ( ! isset( $rows[ $id ] ) ) {
					$rows[ $id ] = array( 'id' => $id ) + $row;
				}
			}
			foreach ( array( 'name', 'email' ) as $id ) {
				$rows[ $id ]['show'] = 'required';
			}
			return array_values( $rows );
		}

		/**
		 * Standard fields without their labels.
		 *
		 * @return array
		 */
		private static function get_standard() {
			return array_map(
				static function ( $field ) {
					return array( 'label' => '' ) + $field + array( 'help' => '' );
				},
				OG_PSR_Request_Fields::get_standard()
			);
		}

		/**
		 * Fields a visitor sees.
		 *
		 * @param array $form Form.
		 * @return array<int, array>
		 */
		public static function get_fields( array $form ) {
			$types    = OG_PSR_Request_Fields::get_types();
			$standard = OG_PSR_Request_Fields::get_standard();
			$fields   = array();
			/**
			 * Filters whether fields the shop added itself are shown.
			 *
			 * @param bool $has_own Whether they are.
			 */
			$has_own = (bool) apply_filters( 'ogpsr_request_own_fields', false );
			foreach ( self::get_rows( $form ) as $row ) {
				$is_own = ! isset( $standard[ $row['id'] ] );
				if ( 'off' === $row['show'] || ! isset( $types[ $row['type'] ] ) || ( $is_own && ! $has_own ) ) {
					continue;
				}
				$row['label'] = '' !== $row['label'] ? $row['label'] : ( $standard[ $row['id'] ]['label'] ?? $types[ $row['type'] ]['label'] );
				$fields[]     = $row;
			}
			return $fields;
		}

		/**
		 * Checks the settings of a form. What this version cannot edit, such as fields of Premium, stays as it was.
		 *
		 * @param array $input Unslashed input.
		 * @param array $old   Saved form.
		 * @return array
		 */
		public static function clean( array $input, array $old ) {
			$line  = static function ( $key ) use ( $input ) {
				return is_scalar( $input[ $key ] ?? null ) ? mb_substr( trim( sanitize_text_field( (string) $input[ $key ] ) ), 0, 200 ) : '';
			};
			$text  = static function ( $key ) use ( $input ) {
				return is_scalar( $input[ $key ] ?? null ) ? mb_substr( trim( sanitize_textarea_field( str_replace( "\r\n", "\n", (string) $input[ $key ] ) ) ), 0, 2000 ) : '';
			};
			$one   = static function ( $key, array $allowed ) use ( $input ) {
				return in_array( $input[ $key ] ?? '', $allowed, true ) ? $input[ $key ] : self::DEFAULTS[ $key ];
			};
			$form  = array(
				'title'        => $line( 'title' ),
				'intro'        => $text( 'intro' ),
				'button'       => $line( 'button' ),
				'thanks'       => $text( 'thanks' ),
				'privacy'      => $one( 'privacy', array( 'link', 'check', 'no' ) ),
				'privacy_text' => $text( 'privacy_text' ),
				'guard'        => $one( 'guard', array( 'normal', 'strong', 'off' ) ),
				'fields'       => self::clean_rows( is_array( $input['fields'] ?? null ) ? $input['fields'] : array(), $old + self::DEFAULTS ),
			);
			$form += $old;
			/**
			 * Filters a form before it is saved.
			 *
			 * @param array $form  Checked form.
			 * @param array $input Unslashed input.
			 * @param array $old   Saved form.
			 */
			return (array) apply_filters( 'ogpsr_request_form_clean', $form, $input, $old );
		}

		/**
		 * Checks the standard fields and keeps all others.
		 *
		 * @param array $input Rows of the input.
		 * @param array $old   Saved form.
		 * @return array<int, array>
		 */
		private static function clean_rows( array $input, array $old ) {
			$sent = array();
			foreach ( $input as $row ) {
				if ( is_array( $row ) && is_string( $row['id'] ?? null ) ) {
					$sent[ $row['id'] ] = $row;
				}
			}
			$standard = self::get_standard();
			$rows     = self::get_rows( $old );
			foreach ( $rows as $index => $row ) {
				if ( isset( $standard[ $row['id'] ], $sent[ $row['id'] ] ) ) {
					$rows[ $index ] = self::clean_row( $sent[ $row['id'] ] ) + $row;
				}
			}
			return $rows;
		}

		/**
		 * Checks name and use of a field.
		 *
		 * @param array $row Input.
		 * @return array
		 */
		public static function clean_row( array $row ) {
			return array(
				'label' => is_scalar( $row['label'] ?? null ) ? mb_substr( trim( sanitize_text_field( (string) $row['label'] ) ), 0, 200 ) : '',
				'show'  => in_array( $row['show'] ?? '', array( 'off', 'optional', 'required' ), true ) ? $row['show'] : 'optional',
			);
		}

		/**
		 * Saves a form.
		 *
		 * @param string $id   ID.
		 * @param array  $form Checked form.
		 */
		public static function save( $id, array $form ) {
			unset( $form['id'] );
			$saved        = self::get_saved();
			$saved[ $id ] = $form;
			update_option( self::OPTION, $saved );
		}
	}
}
