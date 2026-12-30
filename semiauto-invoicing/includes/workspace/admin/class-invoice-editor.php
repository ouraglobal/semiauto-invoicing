<?php
/**
 * Form for a new invoice, and the page after it.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Invoice_Editor' ) ) {
	/**
	 * Tab "New invoice" in "Documents": customer, items and payment on one page. It makes a normal WooCommerce order, and
	 * the order gets the invoice it would get in the shop. Names and IDs of the fields are those of the quote form, because
	 * both use the same script.
	 */
	class OG_PSR_Invoice_Editor {

		/**
		 * Tab ID.
		 */
		const TAB = 'new-invoice';

		/**
		 * Hook. Before "Returns and gifts" (50).
		 */
		public static function init() {
			add_filter( 'ogpsr_workspace_tabs', array( __CLASS__, 'add_tab' ), 45, 2 );
		}

		/**
		 * Adds the tab.
		 *
		 * @param array[] $tabs Tabs.
		 * @param string  $id   Section ID.
		 * @return array[]
		 */
		public static function add_tab( $tabs, $id ) {
			if ( OG_PSR_Section_Documents::ID !== $id ) {
				return $tabs;
			}
			return (array) $tabs + array(
				self::TAB => array(
					'label'  => __( 'New invoice', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-plus-alt2',
					'render' => array( __CLASS__, 'render' ),
				),
			);
		}

		/**
		 * Address of the tab.
		 *
		 * @param int   $order_id Order that was created, 0 for the form.
		 * @param array $args     More arguments.
		 * @return string
		 */
		public static function get_url( $order_id = 0, array $args = array() ) {
			return OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, self::TAB, ( $order_id > 0 ? array( 'order' => (int) $order_id ) : array() ) + $args );
		}

		/**
		 * The form, or the order that was created with it.
		 */
		public static function render() {
			OG_PSR_Workspace_Requests::render_message();
			$order_id = OG_PSR_Sales_Document_Page::get_query_id( 'order' );
			$order    = $order_id > 0 ? wc_get_order( $order_id ) : null;
			if ( $order instanceof WC_Order && OG_PSR_Invoice_Form::ORIGIN === $order->get_created_via() && 'trash' !== $order->get_status() ) {
				self::render_result( $order );
				return;
			}
			$form = isset( $_GET['again'] ) ? OG_PSR_Invoice_Requests::take_input() : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			self::render_form( null !== $form ? $form : OG_PSR_Invoice_Form::get_blank() );
		}

		/**
		 * The form.
		 *
		 * @param array $form Form.
		 */
		private static function render_form( array $form ) {
			$has_invoice = OG_PSR_PDF_Generator::is_format_enabled( 'a4' );
			if ( ! $has_invoice ) {
				OG_PSR_Sales_Document_Page::render_notice( 'warning', __( 'A4 invoices are switched off. You can enter the order here, but it gets no invoice.', 'semiauto-invoicing' ), admin_url( 'admin.php?page=wc-settings&tab=pdf_smart_receipts' ), __( 'Open the settings', 'semiauto-invoicing' ) );
			}
			$data = array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'customer' => wp_create_nonce( 'get-customer-details' ),
				'leave'    => __( 'Your changes are not saved.', 'semiauto-invoicing' ),
				'failed'   => __( 'The total could not be calculated. Your text is still here.', 'semiauto-invoicing' ),
				'working'  => __( 'Calculating', 'semiauto-invoicing' ),
				'ready'    => __( 'The total is up to date', 'semiauto-invoicing' ),
			);
			echo '<form id="ogpsr-quote-form" class="ogpsr-quote ogpsr-invoice" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" novalidate';
			foreach ( $data as $name => $value ) {
				echo ' data-' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
			}
			echo '><input type="hidden" name="action" value="ogpsr_invoice_save"><input type="hidden" name="kind" value="invoice"><input type="hidden" name="order" value="0"><input type="hidden" name="token" value="' . esc_attr( $form['token'] ) . '">';
			wp_nonce_field( OG_PSR_Quote_Requests::NONCE );
			// The Enter key uses the first button of a form: this one creates nothing.
			echo '<button type="submit" class="screen-reader-text" tabindex="-1" aria-hidden="true">' . esc_html__( 'Check', 'semiauto-invoicing' ) . '</button>';
			echo '<div class="ogpsr-ws-cols"><div>';
			self::render_customer( $form );
			self::render_items( $form );
			self::render_details( $form );
			echo '</div><div class="ogpsr-quote-side">';
			self::render_total( $has_invoice );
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
		 * Card "Payment and details".
		 *
		 * @param array $form Form.
		 */
		private static function render_details( array $form ) {
			OG_PSR_Workspace_Page::open_card( __( 'Payment and details', 'semiauto-invoicing' ), 'dashicons-money-alt' );
			self::render_select( 'payment', __( 'Payment', 'semiauto-invoicing' ), OG_PSR_Invoice_Form::get_payments(), $form['payment'] );
			echo '<div class="ogpsr-quote-grid ogpsr-invoice-paid">';
			self::render_select( 'method', __( 'Paid with', 'semiauto-invoicing' ), OG_PSR_Invoice_Form::get_methods(), $form['method'] );
			self::render_input( 'paid_on', __( 'Paid on', 'semiauto-invoicing' ), $form['paid_on'], 'date' );
			echo '</div><div class="ogpsr-quote-grid">';
			self::render_input( 'due', __( 'Due date (optional)', 'semiauto-invoicing' ), $form['due'], 'date', 'ogpsr-invoice-open' );
			self::render_input( 'delivered', __( 'Date of delivery or service', 'semiauto-invoicing' ), $form['delivered'], 'date' );
			self::render_input( 'discount', __( 'Discount on all items (%)', 'semiauto-invoicing' ), $form['discount'] );
			self::render_input( 'shipping_title', __( 'Shipping method', 'semiauto-invoicing' ), $form['shipping_title'] );
			self::render_input( 'shipping_cost', wc_tax_enabled() ? __( 'Shipping cost without tax', 'semiauto-invoicing' ) : __( 'Shipping cost', 'semiauto-invoicing' ), $form['shipping_cost'] );
			echo '</div>';
			if ( wc_tax_enabled() ) {
				echo '<p class="ogpsr-ws-field ogpsr-quote-check"><label><input type="checkbox" name="no_tax" value="1"' . checked( $form['no_tax'], true, false ) . '> ' . esc_html__( 'Without tax, for example to a company abroad with reverse charge', 'semiauto-invoicing' ) . '</label></p>';
			}
			/**
			 * Fires in the form of a new invoice, before the text.
			 *
			 * @param array $form Form.
			 */
			do_action( 'ogpsr_invoice_editor_fields', $form );
			echo '<p class="ogpsr-ws-field"><label for="ogpsr-invoice-note">' . esc_html__( 'Text on the invoice', 'semiauto-invoicing' ) . '</label><textarea id="ogpsr-invoice-note" name="note" rows="3">' . esc_textarea( $form['note'] ) . '</textarea></p>';
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * One line of text or a date.
		 *
		 * @param string $key     Field.
		 * @param string $label   Label.
		 * @param string $value   Value.
		 * @param string $type    text or date.
		 * @param string $classes More classes.
		 */
		public static function render_input( $key, $label, $value, $type = 'text', $classes = '' ) {
			echo '<p class="' . esc_attr( trim( 'ogpsr-ws-field ' . $classes ) ) . '"><label for="ogpsr-invoice-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><input type="' . esc_attr( $type ) . '" id="ogpsr-invoice-' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" autocomplete="off"></p>';
		}

		/**
		 * List to choose from.
		 *
		 * @param string                $key     Field.
		 * @param string                $label   Label.
		 * @param array<string, string> $options Options.
		 * @param string                $value   Value.
		 */
		private static function render_select( $key, $label, array $options, $value ) {
			echo '<p class="ogpsr-ws-field"><label for="ogpsr-invoice-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><select id="ogpsr-invoice-' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
			foreach ( $options as $id => $text ) {
				echo '<option value="' . esc_attr( $id ) . '"' . selected( $value, $id, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select></p>';
		}

		/**
		 * Card with the total and the buttons. The hidden frames belong to the script of the quotes.
		 *
		 * @param bool $has_invoice Whether A4 invoices are switched on.
		 */
		private static function render_total( $has_invoice ) {
			OG_PSR_Workspace_Page::open_card( __( 'Total', 'semiauto-invoicing' ), 'dashicons-calculator' );
			echo '<ul class="ogpsr-quote-errors" id="ogpsr-quote-errors" hidden></ul>';
			echo '<div class="ogpsr-ws-paper ogpsr-quote-paper" id="ogpsr-quote-paper"><p class="ogpsr-quote-paper__empty">' . esc_html__( 'This saves a normal WooCommerce order. Its invoice gets your design and the next number, the same as an order from your shop.', 'semiauto-invoicing' ) . '</p>';
			echo '<iframe title="" hidden></iframe><iframe title="" hidden></iframe><a class="button" id="ogpsr-quote-open" hidden></a></div>';
			echo '<dl class="ogpsr-quote-totals" id="ogpsr-quote-rows"></dl><p class="ogpsr-quote-total"><span>' . esc_html__( 'Total', 'semiauto-invoicing' ) . '</span><strong id="ogpsr-quote-total">–</strong></p>';
			echo '<p class="ogpsr-quote-state" id="ogpsr-quote-state" role="status"></p>';
			if ( $has_invoice ) {
				echo '<button type="submit" name="send" value="1" class="button button-primary ogpsr-ws-wide">' . esc_html__( 'Create and send', 'semiauto-invoicing' ) . '</button>';
				echo '<button type="submit" name="create" value="1" class="button ogpsr-ws-wide">' . esc_html__( 'Create only', 'semiauto-invoicing' ) . '</button>';
			}
			echo '<button type="submit" name="order_only" value="1" class="button ogpsr-ws-wide">' . esc_html__( 'Save the order without invoice', 'semiauto-invoicing' ) . '</button>';
			echo '<p class="ogpsr-ws-note ogpsr-ws-note--end">' . esc_html__( 'WooCommerce itself sends the customer no e-mail about this order now. Stock is reduced as usual, except while it waits for an online payment.', 'semiauto-invoicing' ) . '</p>';
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * After the form: the order, its invoice and what can follow.
		 *
		 * @param WC_Order $order Order.
		 */
		private static function render_result( WC_Order $order ) {
			$file = OG_PSR_Section_Overview::get_file( $order, 'a4' );
			$name = OG_PSR_Section_Overview::get_customer( $order );
			/* translators: %s: order number */
			$title = sprintf( __( 'Order #%s', 'semiauto-invoicing' ), $order->get_order_number() );
			$badge = OG_PSR_Section_Overview::get_payment_badge( $order );
			echo '<div class="ogpsr-ws-title"><div><h2>' . esc_html( $title ) . ' ' . wp_kses_post( OG_PSR_Workspace_Page::get_badge( $badge[0], $badge[1] ) ) . '</h2><p>' . esc_html( $name ) . ', ' . wp_kses_post( OG_PSR_Section_Overview::format_price( (float) $order->get_total(), $order->get_currency() ) ) . '</p></div>';
			echo '<a href="' . esc_url( self::get_url() ) . '">' . esc_html__( 'Another invoice', 'semiauto-invoicing' ) . '</a></div><div class="ogpsr-ws-cols"><div>';

			OG_PSR_Workspace_Page::open_card( __( 'Invoice', 'semiauto-invoicing' ), 'dashicons-media-document' );
			$is_sent = '' !== (string) $order->get_meta( '_ogpsr_a4_sent' );
			$has_a4  = OG_PSR_PDF_Generator::is_format_enabled( 'a4' );
			if ( '' !== $file ) {
				echo '<p class="ogpsr-ws-note">' . esc_html( $is_sent ? __( 'The customer has the invoice.', 'semiauto-invoicing' ) : __( 'The invoice is ready. It was not sent from here yet.', 'semiauto-invoicing' ) ) . '</p>';
				echo '<a class="button ogpsr-ws-wide" href="' . esc_url( OG_PSR_Download_Handler::get_download_url( $order->get_id(), 'a4' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Download invoice', 'semiauto-invoicing' ) . '</a>';
			} else {
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'This order has no invoice yet. Add missing details in the order first, for example for an e-invoice.', 'semiauto-invoicing' ) . '</p>';
			}
			if ( $has_a4 && ! $order->has_status( array( 'cancelled', 'failed', 'refunded' ) ) ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_invoice_send"><input type="hidden" name="order" value="' . esc_attr( (string) $order->get_id() ) . '">';
				wp_nonce_field( 'ogpsr_invoice_send_' . $order->get_id() );
				if ( '' !== $order->get_billing_email() ) {
					/* translators: %s: e-mail address */
					$label = '' !== $file ? sprintf( $is_sent ? __( 'Send again to %s', 'semiauto-invoicing' ) : __( 'Send to %s', 'semiauto-invoicing' ), $order->get_billing_email() ) : __( 'Create invoice and send', 'semiauto-invoicing' );
					echo '<button type="submit" class="button' . ( $is_sent ? '' : ' button-primary' ) . ' ogpsr-ws-wide">' . esc_html( $label ) . '</button>';
				}
				if ( '' === $order->get_billing_email() ) {
					echo '<p class="ogpsr-ws-note">' . esc_html__( 'To send it, add the e-mail address of the customer in the order.', 'semiauto-invoicing' ) . '</p>';
				}
				if ( '' === $file ) {
					echo '<button type="submit" name="create" value="1" class="button ogpsr-ws-wide">' . esc_html__( 'Create invoice only', 'semiauto-invoicing' ) . '</button>';
				}
				echo '</form>';
			}
			OG_PSR_Workspace_Page::close_card();
			echo '</div><div>';

			OG_PSR_Workspace_Page::open_card( __( 'What next?', 'semiauto-invoicing' ), 'dashicons-arrow-right-alt' );
			echo '<ul class="ogpsr-invoice-next"><li><a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html__( 'Open the order', 'semiauto-invoicing' ) . '</a></li>';
			foreach ( array( 'payment_request', 'receipt', OG_PSR_Type_Return_Slip::ID, OG_PSR_Type_Gift_Receipt::ID ) as $id ) {
				$type = OG_PSR_Sales_Document_Registry::get( $id );
				if ( $type && null === $type->get_refusal( new OG_PSR_Order_Source( $order ) ) ) {
					echo '<li><a href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type, $order->get_id() ) ) . '">' . esc_html( $type->get_label() ) . '</a> – ' . esc_html( $type->get_purpose() ) . '</li>';
				}
			}
			echo '</ul>';
			OG_PSR_Workspace_Page::close_card();
			echo '</div></div>';
		}
	}
}
