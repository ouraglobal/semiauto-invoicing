<?php
/**
 * Kinds of fields of a request form.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Fields' ) ) {
	/**
	 * Every kind of field prints itself, checks what was entered and turns it into text. Further kinds register with a filter.
	 */
	class OG_PSR_Request_Fields {

		/**
		 * Longest entry of a short field and of a long one, and most products of one request.
		 */
		const SHORT    = 200;
		const LONG     = 5000;
		const PRODUCTS = 20;

		/**
		 * Fields every shop has, in their order. Name and e-mail are always needed to answer.
		 *
		 * @return array<string, array>
		 */
		public static function get_standard() {
			return array(
				'name'     => array(
					'type'  => 'text',
					'label' => __( 'Your name', 'semiauto-invoicing' ),
					'show'  => 'required',
					'width' => 'half',
				),
				'email'    => array(
					'type'  => 'email',
					'label' => __( 'E-mail address', 'semiauto-invoicing' ),
					'show'  => 'required',
					'width' => 'half',
				),
				'company'  => array(
					'type'  => 'text',
					'label' => __( 'Company', 'semiauto-invoicing' ),
					'show'  => 'optional',
					'width' => 'half',
				),
				'phone'    => array(
					'type'  => 'tel',
					'label' => __( 'Phone', 'semiauto-invoicing' ),
					'show'  => 'optional',
					'width' => 'half',
				),
				'country'  => array(
					'type'  => 'country',
					'label' => __( 'Country', 'semiauto-invoicing' ),
					'show'  => 'off',
					'width' => 'full',
				),
				'products' => array(
					'type'  => 'products',
					'label' => __( 'Products or services', 'semiauto-invoicing' ),
					'show'  => 'optional',
					'width' => 'full',
				),
				'message'  => array(
					'type'  => 'textarea',
					'label' => __( 'What do you need?', 'semiauto-invoicing' ),
					'show'  => 'required',
					'width' => 'full',
				),
			);
		}

		/**
		 * Kinds of fields: label, render( field, id, name, attributes ), clean( field, value ) and, for lists, text( value ).
		 *
		 * @return array<string, array>
		 */
		public static function get_types() {
			$input = array( __CLASS__, 'render_input' );
			$types = array(
				'text'     => array(
					'label'  => __( 'Short text', 'semiauto-invoicing' ),
					'render' => $input,
					'clean'  => array( __CLASS__, 'clean_text' ),
				),
				'email'    => array(
					'label'  => __( 'E-mail address', 'semiauto-invoicing' ),
					'render' => $input,
					'clean'  => array( __CLASS__, 'clean_email' ),
				),
				'tel'      => array(
					'label'  => __( 'Phone', 'semiauto-invoicing' ),
					'render' => $input,
					'clean'  => array( __CLASS__, 'clean_phone' ),
				),
				'textarea' => array(
					'label'  => __( 'Long text', 'semiauto-invoicing' ),
					'render' => array( __CLASS__, 'render_textarea' ),
					'clean'  => array( __CLASS__, 'clean_textarea' ),
				),
				'country'  => array(
					'label'  => __( 'Country', 'semiauto-invoicing' ),
					'render' => array( __CLASS__, 'render_country' ),
					'clean'  => array( __CLASS__, 'clean_country' ),
				),
				'products' => array(
					'label'  => __( 'Products or services', 'semiauto-invoicing' ),
					'render' => array( __CLASS__, 'render_products' ),
					'clean'  => array( __CLASS__, 'clean_products' ),
					'text'   => array( __CLASS__, 'get_products_text' ),
				),
			);
			/**
			 * Filters the kinds of fields of the request forms.
			 *
			 * @param array $types Kinds.
			 */
			return (array) apply_filters( 'ogpsr_request_field_types', $types );
		}

		/**
		 * Checks all entries of a form.
		 *
		 * @param array $fields Fields of the form.
		 * @param array $input  Unslashed entries by field ID.
		 * @return array{0: array, 1: array<string, string>} Values and problems, both by field ID.
		 */
		public static function clean( array $fields, array $input ) {
			$types  = self::get_types();
			$values = array();
			$errors = array();
			foreach ( $fields as $field ) {
				$id = $field['id'];
				/**
				 * Filters whether a field applies to what was entered. A field that does not apply is never required.
				 *
				 * @param bool  $applies Whether it applies.
				 * @param array $field   Field.
				 * @param array $values  Checked values of the fields before it.
				 * @param array $fields  Fields of the form.
				 */
				if ( ! apply_filters( 'ogpsr_request_field_applies', true, $field, $values, $fields ) ) {
					continue;
				}
				$value = call_user_func( $types[ $field['type'] ]['clean'], $field, $input[ $id ] ?? '' );
				if ( is_wp_error( $value ) ) {
					$errors[ $id ] = $value->get_error_message();
					continue;
				}
				if ( 'required' === $field['show'] && in_array( $value, array( '', array() ), true ) ) {
					$errors[ $id ] = __( 'Please fill in this field.', 'semiauto-invoicing' );
					continue;
				}
				$values[ $id ] = $value;
			}
			return array( $values, $errors );
		}

		/**
		 * Entry as text.
		 *
		 * @param array $field Field.
		 * @param mixed $value Value.
		 * @return string
		 */
		public static function get_text( array $field, $value ) {
			$type = self::get_types()[ $field['type'] ] ?? array();
			if ( isset( $type['text'] ) ) {
				return (string) call_user_func( $type['text'], $value );
			}
			return implode(
				', ',
				array_map(
					static function ( $part ) {
						return is_array( $part ) ? (string) ( $part['name'] ?? '' ) : (string) $part;
					},
					(array) $value
				)
			);
		}

		/**
		 * Prints attributes.
		 *
		 * @param array $attributes Attributes, true for one without a value.
		 */
		public static function print_attributes( array $attributes ) {
			foreach ( $attributes as $name => $value ) {
				if ( true === $value ) {
					echo ' ' . esc_attr( $name );
				} elseif ( '' !== $value && false !== $value && null !== $value ) {
					echo ' ' . esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
				}
			}
		}

		/**
		 * One line.
		 *
		 * @param array  $field      Field.
		 * @param string $id         ID of the element.
		 * @param string $name       Name of the element.
		 * @param array  $attributes Further attributes.
		 */
		public static function render_input( array $field, $id, $name, array $attributes ) {
			$fill = array(
				'name'    => 'name',
				'email'   => 'email',
				'company' => 'organization',
				'phone'   => 'tel',
			);
			echo '<input type="' . esc_attr( $field['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" maxlength="' . esc_attr( (string) self::SHORT ) . '" autocomplete="' . esc_attr( $fill[ $field['id'] ] ?? 'off' ) . '"';
			self::print_attributes( $attributes );
			echo '>';
		}

		/**
		 * Several lines.
		 *
		 * @param array  $field      Field.
		 * @param string $id         ID of the element.
		 * @param string $name       Name of the element.
		 * @param array  $attributes Further attributes.
		 */
		public static function render_textarea( array $field, $id, $name, array $attributes ) {
			unset( $field );
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="5" maxlength="' . esc_attr( (string) self::LONG ) . '"';
			self::print_attributes( $attributes );
			echo '></textarea>';
		}

		/**
		 * Countries the shop sells to.
		 *
		 * @param array  $field      Field.
		 * @param string $id         ID of the element.
		 * @param string $name       Name of the element.
		 * @param array  $attributes Further attributes.
		 */
		public static function render_country( array $field, $id, $name, array $attributes ) {
			unset( $field );
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" autocomplete="country"';
			self::print_attributes( $attributes );
			echo '><option value="">' . esc_html__( 'Please choose', 'semiauto-invoicing' ) . '</option>';
			foreach ( WC()->countries->get_allowed_countries() as $code => $label ) {
				echo '<option value="' . esc_attr( $code ) . '">' . esc_html( OG_PSR_Order_Source::to_text( $label ) ) . '</option>';
			}
			echo '</select>';
		}

		/**
		 * Rows with a name and a quantity. Names of products are suggested while typing; anything else can be written as well.
		 *
		 * @param array  $field      Field, "chosen" holds the products that are filled in.
		 * @param string $id         ID of the element.
		 * @param string $name       Name of the element.
		 * @param array  $attributes Further attributes.
		 */
		public static function render_products( array $field, $id, $name, array $attributes ) {
			$rows = array_values( (array) ( $field['chosen'] ?? array() ) );
			$rows = $rows ? $rows : array(
				array(
					'product' => 0,
					'name'    => '',
				),
			);
			echo '<div class="ogpsr-rf__products" data-name="' . esc_attr( $name ) . '" data-max="' . esc_attr( (string) self::PRODUCTS ) . '"><datalist id="' . esc_attr( $id . '-list' ) . '"></datalist>';
			foreach ( $rows as $index => $row ) {
				self::render_product( $row, 0 === $index ? $id : $id . '-' . $index, $id . '-list', $name . '[' . $index . ']', $attributes );
			}
			echo '<template>';
			self::render_product(
				array(
					'product' => 0,
					'name'    => '',
				),
				$id . '-__row__',
				$id . '-list',
				$name . '[__row__]',
				array()
			);
			echo '</template><button type="button" class="ogpsr-rf__add">' . esc_html__( 'Add another', 'semiauto-invoicing' ) . '</button></div>';
		}

		/**
		 * One product.
		 *
		 * @param array  $row        Product ID and name.
		 * @param string $id         ID of the element.
		 * @param string $suggestions ID of the suggestions.
		 * @param string $name       Name of the element.
		 * @param array  $attributes Further attributes.
		 */
		private static function render_product( array $row, $id, $suggestions, $name, array $attributes ) {
			echo '<div class="ogpsr-rf__product"><input type="hidden" name="' . esc_attr( $name . '[product]' ) . '" value="' . esc_attr( (string) $row['product'] ) . '">';
			echo '<input type="text" id="' . esc_attr( $id ) . '" class="ogpsr-rf__pick" name="' . esc_attr( $name . '[name]' ) . '" value="' . esc_attr( $row['name'] ) . '" list="' . esc_attr( $suggestions ) . '" maxlength="' . esc_attr( (string) self::SHORT ) . '" autocomplete="off" aria-label="' . esc_attr__( 'Product or service', 'semiauto-invoicing' ) . '" placeholder="' . esc_attr__( 'Product or service', 'semiauto-invoicing' ) . '"';
			unset( $attributes['aria-labelledby'] );
			self::print_attributes( $attributes );
			echo '><input type="number" class="ogpsr-rf__qty" name="' . esc_attr( $name . '[qty]' ) . '" value="1" min="0" step="any" inputmode="decimal" aria-label="' . esc_attr__( 'Quantity', 'semiauto-invoicing' ) . '">';
			echo '<button type="button" class="ogpsr-rf__remove" aria-label="' . esc_attr__( 'Remove this line', 'semiauto-invoicing' ) . '">&times;</button></div>';
		}

		/**
		 * Checks one line.
		 *
		 * @param array $field Field.
		 * @param mixed $value Entry.
		 * @return string|WP_Error
		 */
		public static function clean_text( array $field, $value ) {
			unset( $field );
			$text = is_scalar( $value ) ? trim( self::to_typed( sanitize_text_field( (string) $value ) ) ) : '';
			/* translators: %s: number */
			return mb_strlen( $text ) > self::SHORT ? new WP_Error( 'long', sprintf( __( 'Please use at most %s characters.', 'semiauto-invoicing' ), number_format_i18n( self::SHORT ) ) ) : $text;
		}

		/**
		 * Checks several lines.
		 *
		 * @param array $field Field.
		 * @param mixed $value Entry.
		 * @return string|WP_Error
		 */
		public static function clean_textarea( array $field, $value ) {
			unset( $field );
			$text = is_scalar( $value ) ? trim( self::to_typed( sanitize_textarea_field( str_replace( "\r\n", "\n", (string) $value ) ) ) ) : '';
			/* translators: %s: number */
			return mb_strlen( $text ) > self::LONG ? new WP_Error( 'long', sprintf( __( 'Please use at most %s characters.', 'semiauto-invoicing' ), number_format_i18n( self::LONG ) ) ) : $text;
		}

		/**
		 * Checks an e-mail address.
		 *
		 * @param array $field Field.
		 * @param mixed $value Entry.
		 * @return string|WP_Error
		 */
		public static function clean_email( array $field, $value ) {
			$text = self::clean_text( $field, $value );
			return is_wp_error( $text ) || '' === $text || is_email( $text ) ? $text : new WP_Error( 'email', __( 'Please enter a valid e-mail address.', 'semiauto-invoicing' ) );
		}

		/**
		 * Checks a phone number.
		 *
		 * @param array $field Field.
		 * @param mixed $value Entry.
		 * @return string|WP_Error
		 */
		public static function clean_phone( array $field, $value ) {
			$text = self::clean_text( $field, $value );
			return is_wp_error( $text ) || '' === $text || ( WC_Validation::is_phone( $text ) && preg_match( '~\d{3}~', (string) preg_replace( '~\D~', '', $text ) ) ) ? $text : new WP_Error( 'phone', __( 'Please enter a valid phone number.', 'semiauto-invoicing' ) );
		}

		/**
		 * Checks a country.
		 *
		 * @param array $field Field.
		 * @param mixed $value Entry.
		 * @return string|WP_Error
		 */
		public static function clean_country( array $field, $value ) {
			$text = self::clean_text( $field, $value );
			return is_wp_error( $text ) || '' === $text || isset( WC()->countries->get_allowed_countries()[ $text ] ) ? $text : new WP_Error( 'country', __( 'Please choose a country from the list.', 'semiauto-invoicing' ) );
		}

		/**
		 * Undoes the HTML signs WordPress writes into a text with "<", so that "5 < 7" is not shown as "5 &lt; 7". Every place that
		 * shows an entry escapes it.
		 *
		 * @param string $text Sanitized text.
		 * @return string
		 */
		private static function to_typed( $text ) {
			return wp_specialchars_decode( $text, ENT_QUOTES );
		}

		/**
		 * Checks the products. Only products every visitor can see are linked; everything else stays text.
		 *
		 * @param array $field Field.
		 * @param mixed $value Entry.
		 * @return array|WP_Error
		 */
		public static function clean_products( array $field, $value ) {
			$rows = array();
			foreach ( is_array( $value ) ? $value : array() as $row ) {
				$name    = self::clean_text( $field, is_array( $row ) ? ( $row['name'] ?? '' ) : '' );
				$product = self::get_public_product( is_array( $row ) && is_scalar( $row['product'] ?? null ) ? absint( $row['product'] ) : 0 );
				if ( is_wp_error( $name ) ) {
					return $name;
				}
				if ( '' === $name ) {
					continue;
				}
				$known  = $product ? OG_PSR_Order_Source::to_text( $product->get_name() ) : '';
				$parent = $product && $product->get_parent_id() > 0 ? wc_get_product( $product->get_parent_id() ) : null;
				if ( $parent && OG_PSR_Order_Source::to_text( $parent->get_name() ) === $name ) {
					$name = $known; // The page of the product names the product, the visitor chose this variation there.
				}
				$quantity = is_scalar( $row['qty'] ?? null ) ? str_replace( ',', '.', trim( (string) $row['qty'] ) ) : '';
				if ( '' === $quantity ) {
					$quantity = '1';
				}
				if ( 1 !== preg_match( '~^\d{1,9}(\.\d{1,4})?$~', $quantity ) || (float) $quantity <= 0 ) {
					return new WP_Error( 'quantity', __( 'Please enter a quantity above zero.', 'semiauto-invoicing' ) );
				}
				$rows[] = array(
					'product' => $known === $name ? $product->get_id() : 0,
					'name'    => $name,
					'qty'     => (string) (float) $quantity,
				);
			}
			/* translators: %s: number */
			return count( $rows ) > self::PRODUCTS ? new WP_Error( 'many', sprintf( __( 'Please enter at most %s products or services.', 'semiauto-invoicing' ), number_format_i18n( self::PRODUCTS ) ) ) : $rows;
		}

		/**
		 * Product, if every visitor can open its page. One that is hidden in the catalog can still be reached by its link.
		 *
		 * @param int $id Product or variation ID.
		 * @return WC_Product|null
		 */
		public static function get_public_product( $id ) {
			$product = $id > 0 ? wc_get_product( $id ) : null;
			$parent  = $product && $product->get_parent_id() > 0 ? wc_get_product( $product->get_parent_id() ) : $product;
			$shown   = $product && $parent && 'publish' === $product->get_status() && 'publish' === $parent->get_status() && '' === (string) get_post_field( 'post_password', $parent->get_id() );
			return $shown ? $product : null;
		}

		/**
		 * Products as text.
		 *
		 * @param mixed $value Products.
		 * @return string
		 */
		public static function get_products_text( $value ) {
			return implode(
				"\n",
				array_map(
					static function ( $row ) {
						return wc_format_localized_decimal( $row['qty'] ) . ' × ' . $row['name'];
					},
					is_array( $value ) ? $value : array()
				)
			);
		}
	}
}
