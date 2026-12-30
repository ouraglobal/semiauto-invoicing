<?php
/**
 * Form of a quote with its live preview.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Editor' ) ) {
	/**
	 * Draws the form. The preview beside it is filled by assets/js/ogpsr-quotes.js.
	 */
	class OG_PSR_Quote_Editor {

		/**
		 * Form and preview.
		 *
		 * @param array         $form  Form, see OG_PSR_Quote_Form.
		 * @param WC_Order|null $order Saved quote, null for a new one.
		 */
		public static function render( array $form, $order = null ) {
			$current = $order ? OG_PSR_Type_Quote::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order->get_id() ) ) : null;
			if ( $current ) {
				/* translators: %s: document number */
				OG_PSR_Sales_Document_Page::render_notice( 'info', sprintf( __( 'You are changing %s. When you create the quote again, it gets a new number and replaces it.', 'semiauto-invoicing' ), $current->get_number() ), OG_PSR_Section_Quotes::get_quote_url( $order->get_id() ), __( 'Back without changes', 'semiauto-invoicing' ) );
			}
			$data = array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'customer' => wp_create_nonce( 'get-customer-details' ),
				'leave'    => __( 'Your changes are not saved.', 'semiauto-invoicing' ),
				'failed'   => __( 'The preview could not be loaded. Your text is still here.', 'semiauto-invoicing' ),
				'working'  => __( 'Updating the preview', 'semiauto-invoicing' ),
				'ready'    => __( 'The preview is up to date', 'semiauto-invoicing' ),
			);
			echo '<form id="ogpsr-quote-form" class="ogpsr-quote" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" novalidate';
			foreach ( $data as $name => $value ) {
				echo ' data-' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
			}
			echo '><input type="hidden" name="action" value="ogpsr_quote_save"><input type="hidden" name="order" value="' . esc_attr( (string) $form['order'] ) . '"><input type="hidden" name="token" value="' . esc_attr( $form['token'] ) . '">';
			wp_nonce_field( OG_PSR_Quote_Requests::NONCE );
			// The Enter key uses the first button of a form: it saves a draft and never sends anything.
			echo '<button type="submit" class="screen-reader-text" tabindex="-1" aria-hidden="true">' . esc_html__( 'Save draft', 'semiauto-invoicing' ) . '</button>';
			echo '<div class="ogpsr-ws-cols"><div>';
			self::render_customer( $form );
			self::render_items( $form );
			self::render_details( $form );
			echo '</div><div class="ogpsr-quote-side">';
			self::render_preview();
			echo '</div></div></form>';
		}

		/**
		 * Customer.
		 *
		 * @param array $form Form.
		 */
		private static function render_customer( array $form ) {
			OG_PSR_Workspace_Page::open_card( __( 'Customer', 'semiauto-invoicing' ), 'dashicons-admin-users' );
			$user = $form['customer'] > 0 ? get_userdata( $form['customer'] ) : false;
			echo '<p class="ogpsr-ws-field"><label for="ogpsr-quote-customer">' . esc_html__( 'Customer with an account (optional)', 'semiauto-invoicing' ) . '</label>';
			echo '<select id="ogpsr-quote-customer" name="customer" class="wc-customer-search" data-allow_clear="true" data-placeholder="' . esc_attr__( 'Search by name or e-mail', 'semiauto-invoicing' ) . '"><option value=""></option>';
			if ( $user ) {
				echo '<option value="' . esc_attr( (string) $user->ID ) . '" selected>' . esc_html( $user->display_name . ' (' . $user->user_email . ')' ) . '</option>';
			}
			echo '</select></p><div class="ogpsr-quote-grid">';
			self::render_address( 'billing', $form['billing'] );
			echo '</div>';
			$has_delivery = '' !== implode( '', $form['shipping'] );
			echo '<details class="ogpsr-quote-more"' . ( $has_delivery ? ' open' : '' ) . '><summary>' . esc_html__( 'Other delivery address or place of work', 'semiauto-invoicing' ) . '</summary><div class="ogpsr-quote-grid">';
			self::render_address( 'shipping', $form['shipping'] );
			echo '</div></details>';
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Address fields.
		 *
		 * @param string   $group  billing or shipping.
		 * @param string[] $values Values.
		 */
		private static function render_address( $group, array $values ) {
			$labels = array(
				'company'    => __( 'Company', 'semiauto-invoicing' ),
				'first_name' => __( 'First name', 'semiauto-invoicing' ),
				'last_name'  => __( 'Last name', 'semiauto-invoicing' ),
				'email'      => __( 'E-mail address', 'semiauto-invoicing' ),
				'phone'      => __( 'Phone', 'semiauto-invoicing' ),
				'address_1'  => __( 'Street and number', 'semiauto-invoicing' ),
				'address_2'  => __( 'Address line 2', 'semiauto-invoicing' ),
				'postcode'   => __( 'Postcode', 'semiauto-invoicing' ),
				'city'       => __( 'City', 'semiauto-invoicing' ),
				'state'      => __( 'State or region', 'semiauto-invoicing' ),
				'country'    => __( 'Country', 'semiauto-invoicing' ),
			);
			foreach ( $labels as $key => $label ) {
				if ( ! array_key_exists( $key, $values ) ) {
					continue;
				}
				$id = 'ogpsr-quote-' . $group . '-' . $key;
				echo '<p class="ogpsr-ws-field' . ( 'company' === $key ? ' ogpsr-quote-wide' : '' ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
				if ( 'country' === $key ) {
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $group ) . '[country]"><option value="">' . esc_html__( 'Choose', 'semiauto-invoicing' ) . '</option>';
					foreach ( WC()->countries->get_countries() as $code => $name ) {
						echo '<option value="' . esc_attr( $code ) . '"' . selected( $values[ $key ], $code, false ) . '>' . esc_html( OG_PSR_Order_Source::to_text( $name ) ) . '</option>';
					}
					echo '</select></p>';
					continue;
				}
				echo '<input type="' . esc_attr( 'email' === $key ? 'email' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $group . '[' . $key . ']' ) . '" value="' . esc_attr( $values[ $key ] ) . '" autocomplete="off"></p>';
			}
		}

		/**
		 * Items.
		 *
		 * @param array $form Form.
		 */
		private static function render_items( array $form ) {
			OG_PSR_Workspace_Page::open_card( __( 'Products and services', 'semiauto-invoicing' ), 'dashicons-cart' );
			if ( wc_tax_enabled() ) {
				echo '<p class="ogpsr-ws-note">' . esc_html( wc_prices_include_tax() ? __( 'Enter prices with tax, as in your products.', 'semiauto-invoicing' ) : __( 'Enter prices without tax, as in your products. WooCommerce adds the tax.', 'semiauto-invoicing' ) ) . '</p>';
			}
			echo '<div class="ogpsr-quote-add"><select id="ogpsr-quote-product" class="wc-product-search" data-action="woocommerce_json_search_products_and_variations" data-exclude_type="variable,grouped" data-display_stock="true" data-allow_clear="true" data-placeholder="' . esc_attr__( 'Search for a product to add', 'semiauto-invoicing' ) . '" aria-label="' . esc_attr__( 'Search for a product to add', 'semiauto-invoicing' ) . '"></select>';
			echo '<button type="button" class="button" id="ogpsr-quote-own">' . esc_html__( 'Add own item', 'semiauto-invoicing' ) . '</button></div>';
			echo '<p class="ogpsr-quote-message" id="ogpsr-quote-product-message" role="alert" hidden></p>';
			echo '<div id="ogpsr-quote-lines">';
			$blank = array(
				'product' => 0,
				'name'    => '',
				'qty'     => '1',
				'price'   => '',
				'tax'     => '',
			);
			foreach ( $form['lines'] ? array_values( $form['lines'] ) : array( $blank ) as $index => $line ) {
				self::render_line( (string) $index, $line );
			}
			echo '</div><template id="ogpsr-quote-line">';
			self::render_line( '__i__', $blank );
			echo '</template>';
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * One item.
		 *
		 * @param string $index Number of the row.
		 * @param array  $line  Item.
		 */
		private static function render_line( $index, array $line ) {
			$name    = 'lines[' . $index . ']';
			$product = $line['product'] > 0 ? wc_get_product( $line['product'] ) : null;
			echo '<fieldset class="ogpsr-quote-line' . ( $line['product'] > 0 ? ' is-product' : '' ) . '"><legend class="screen-reader-text">' . esc_html__( 'Item', 'semiauto-invoicing' ) . '</legend>';
			echo '<input type="hidden" name="' . esc_attr( $name ) . '[product]" value="' . esc_attr( (string) $line['product'] ) . '" data-field="product">';
			echo '<label class="ogpsr-quote-line__name"><span>' . esc_html__( 'Name', 'semiauto-invoicing' ) . '</span><input type="text" name="' . esc_attr( $name ) . '[name]" value="' . esc_attr( $line['name'] ) . '" data-field="name" autocomplete="off"></label>';
			echo '<label><span>' . esc_html__( 'Quantity', 'semiauto-invoicing' ) . '</span><input type="text" inputmode="decimal" name="' . esc_attr( $name ) . '[qty]" value="' . esc_attr( $line['qty'] ) . '" data-field="qty" autocomplete="off"></label>';
			echo '<label><span>' . esc_html__( 'Price of one', 'semiauto-invoicing' ) . '</span><input type="text" inputmode="decimal" name="' . esc_attr( $name ) . '[price]" value="' . esc_attr( $line['price'] ) . '" data-field="price" autocomplete="off"></label>';
			if ( wc_tax_enabled() ) {
				echo '<label class="ogpsr-quote-line__tax"><span>' . esc_html__( 'Tax class', 'semiauto-invoicing' ) . '</span><select name="' . esc_attr( $name ) . '[tax]" data-field="tax">';
				foreach ( wc_get_product_tax_class_options() as $slug => $label ) {
					echo '<option value="' . esc_attr( $slug ) . '"' . selected( $line['tax'], $slug, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select></label>';
			}
			echo '<button type="button" class="button ogpsr-quote-line__remove" data-remove><span class="dashicons dashicons-trash" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Remove this item', 'semiauto-invoicing' ) . '</span></button>';
			echo '<p class="ogpsr-quote-line__hint" data-hint>' . esc_html( $product ? OG_PSR_Quote_Form::describe( $product, (string) $line['price'] )['hint'] : '' ) . '</p></fieldset>';
		}

		/**
		 * Discount, shipping, date and text.
		 *
		 * @param array $form Form.
		 */
		private static function render_details( array $form ) {
			OG_PSR_Workspace_Page::open_card( __( 'Conditions', 'semiauto-invoicing' ), 'dashicons-calendar-alt' );
			$fields = array(
				'valid'          => array( __( 'Valid until', 'semiauto-invoicing' ), 'date' ),
				'discount'       => array( __( 'Discount on all items (%)', 'semiauto-invoicing' ), 'text' ),
				'shipping_title' => array( __( 'Shipping method', 'semiauto-invoicing' ), 'text' ),
				'shipping_cost'  => array( wc_tax_enabled() ? __( 'Shipping cost without tax', 'semiauto-invoicing' ) : __( 'Shipping cost', 'semiauto-invoicing' ), 'text' ),
			);
			echo '<div class="ogpsr-quote-grid">';
			foreach ( $fields as $key => $field ) {
				echo '<p class="ogpsr-ws-field"><label for="ogpsr-quote-' . esc_attr( $key ) . '">' . esc_html( $field[0] ) . '</label><input type="' . esc_attr( $field[1] ) . '" id="ogpsr-quote-' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $form[ $key ] ) . '" autocomplete="off"' . ( 'valid' === $key ? ' min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"' : '' ) . '></p>';
			}
			echo '</div>';
			if ( wc_tax_enabled() ) {
				echo '<p class="ogpsr-ws-field ogpsr-quote-check"><label><input type="checkbox" name="no_tax" value="1"' . checked( $form['no_tax'], true, false ) . '> ' . esc_html__( 'Offer without tax, for example to a company abroad with reverse charge', 'semiauto-invoicing' ) . '</label></p>';
			}
			echo '<p class="ogpsr-ws-field"><label for="ogpsr-quote-note">' . esc_html__( 'Text for this customer', 'semiauto-invoicing' ) . '</label><textarea id="ogpsr-quote-note" name="note" rows="3">' . esc_textarea( $form['note'] ) . '</textarea></p>';
			$terms = trim( OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID )->get_setting( 'note' ) );
			echo '<p class="ogpsr-ws-note">' . esc_html( '' !== $terms ? __( 'Your conditions for every quote are printed below the items.', 'semiauto-invoicing' ) : __( 'You can print the same conditions on every quote.', 'semiauto-invoicing' ) ) . ' <a href="' . esc_url( OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, 'settings' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Change them in the settings', 'semiauto-invoicing' ) . '</a></p>';
			/**
			 * Fires below the conditions in the form of a quote. Fields added here are part of the live preview.
			 *
			 * @param array $form Form.
			 */
			do_action( 'ogpsr_quote_editor_fields', $form );
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Preview, total and buttons.
		 */
		private static function render_preview() {
			OG_PSR_Workspace_Page::open_card( __( 'Live preview', 'semiauto-invoicing' ), 'dashicons-visibility' );
			$title = __( 'Preview of the quote', 'semiauto-invoicing' );
			echo '<ul class="ogpsr-quote-errors" id="ogpsr-quote-errors" hidden></ul>';
			echo '<div class="ogpsr-ws-paper ogpsr-quote-paper" id="ogpsr-quote-paper"><p class="ogpsr-quote-paper__empty">' . esc_html__( 'Add an item to see the quote as your customer will get it.', 'semiauto-invoicing' ) . '</p>';
			echo '<iframe title="' . esc_attr( $title ) . '" hidden></iframe><iframe title="' . esc_attr( $title ) . '" hidden></iframe>';
			echo '<a class="button ogpsr-ws-paper__open" id="ogpsr-quote-open" target="_blank" rel="noopener" hidden><span class="dashicons dashicons-external" aria-hidden="true"></span>' . esc_html__( 'Open the preview', 'semiauto-invoicing' ) . '</a></div>';
			echo '<dl class="ogpsr-quote-totals" id="ogpsr-quote-rows"></dl><p class="ogpsr-quote-total"><span>' . esc_html__( 'Total', 'semiauto-invoicing' ) . '</span><strong id="ogpsr-quote-total">–</strong></p>';
			echo '<p class="ogpsr-quote-state" id="ogpsr-quote-state" role="status"></p>';
			echo '<button type="submit" name="send" value="1" class="button button-primary ogpsr-ws-wide">' . esc_html__( 'Create and send', 'semiauto-invoicing' ) . '</button>';
			echo '<button type="submit" name="create" value="1" class="button ogpsr-ws-wide">' . esc_html__( 'Create only', 'semiauto-invoicing' ) . '</button>';
			echo '<button type="submit" class="button ogpsr-ws-wide">' . esc_html__( 'Save draft', 'semiauto-invoicing' ) . '</button>';
			OG_PSR_Workspace_Page::close_card();
		}
	}
}
