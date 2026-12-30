<?php
/**
 * Section "Payments" with payment requests and receipts.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Section_Payment_Requests' ) ) {
	/**
	 * Extends the section with receipts: a tab for the payment requests, their part of "Create document" and their
	 * settings. Everything about receipts stays in the parent class.
	 */
	class OG_PSR_Section_Payment_Requests extends OG_PSR_Section_Payments {

		/**
		 * Tab ID.
		 */
		const TAB = 'requests';

		/**
		 * Hooks.
		 */
		public static function init() {
			add_action( 'admin_init', array( __CLASS__, 'open_own_tab' ) );
			add_action( 'add_meta_boxes', array( __CLASS__, 'refresh_order' ), 5, 2 );
			// Before the handlers of OG_PSR_Workspace_Requests (priority 10), which check the form.
			add_action( 'admin_post_ogpsr_sales_create', array( __CLASS__, 'refresh_before_request' ), 5 );
			add_action( 'admin_post_ogpsr_sales_send', array( __CLASS__, 'refresh_before_request' ), 5 );
		}

		/**
		 * Description.
		 *
		 * @return string
		 */
		public function get_description() {
			return __( 'Ask for payments and confirm the money you received.', 'semiauto-invoicing' );
		}

		/**
		 * Tabs. Receipts stay the first one, because links without a tab lead to them.
		 *
		 * @return array<string, array>
		 */
		protected function get_own_tabs() {
			$tabs = parent::get_own_tabs();
			return array_slice( $tabs, 0, 1, true ) + array(
				self::TAB => array(
					'label'  => __( 'Payment requests', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-money-alt',
					'render' => array( $this, 'render_requests' ),
				),
			) + $tabs;
		}

		/**
		 * Links to a document lead to the tab of the receipts; a payment request opens in its own tab.
		 */
		public static function open_own_tab() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			$tab  = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'receipts';
			// phpcs:enable
			$id = OG_PSR_Sales_Document_Page::get_query_id( 'document' );
			if ( $id <= 0 || 'receipts' !== $tab || OG_PSR_Workspace_Menu::get_slug( self::ID ) !== $page || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			$document = OG_PSR_Sales_Document_Store::get( $id );
			if ( $document && OG_PSR_Type_Payment_Request::ID === $document->get_type() ) {
				wp_safe_redirect( self::get_request_url( $document ) );
				exit;
			}
		}

		/**
		 * Looks for a changed bank account or due date before a payment request is created or sent.
		 */
		public static function refresh_before_request() {
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return; // Refused by the handler itself.
			}
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by the handler; this only compares what is saved.
			$document = isset( $_POST['document'] ) && is_scalar( $_POST['document'] ) ? absint( wp_unslash( $_POST['document'] ) ) : 0;
			$order    = isset( $_POST['order'] ) && is_scalar( $_POST['order'] ) ? absint( wp_unslash( $_POST['order'] ) ) : 0;
			// phpcs:enable
			if ( $document > 0 ) {
				OG_PSR_Type_Payment_Request::refresh( OG_PSR_Sales_Document_Store::get( $document ) );
			} elseif ( $order > 0 ) {
				OG_PSR_Type_Payment_Request::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Payment_Request::ID, $order ) );
			}
		}

		/**
		 * The same before the order box is drawn.
		 *
		 * @param string           $screen Screen.
		 * @param WP_Post|WC_Order $post   Order.
		 */
		public static function refresh_order( $screen, $post = null ) {
			$order = $post instanceof WP_Post && 'shop_order' !== $post->post_type ? false : wc_get_order( $post );
			if ( $order instanceof WC_Order && current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				OG_PSR_Type_Payment_Request::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Payment_Request::ID, $order->get_id() ) );
			}
		}

		/**
		 * Page of a payment request.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string
		 */
		public static function get_request_url( OG_PSR_Sales_Document $document ) {
			return OG_PSR_Workspace_Page::get_url( self::ID, self::TAB, array( 'document' => $document->get_id() ) );
		}

		/**
		 * Settings of both document types.
		 */
		public function render_settings() {
			parent::render_settings();
			OG_PSR_Workspace_Settings::render( self::get_type() );
		}

		/**
		 * "Create document": the payment request here, the receipt as before.
		 */
		public function render_create() {
			$type = isset( $_GET['type'] ) && is_string( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			if ( OG_PSR_Type_Payment_Request::ID !== $type ) {
				parent::render_create();
				return;
			}
			OG_PSR_Workspace_Requests::render_message();
			$type     = self::get_type();
			$order_id = OG_PSR_Sales_Document_Page::get_query_id( 'order' );
			$source   = $order_id > 0 ? OG_PSR_Sales_Document_Type::get_source( $order_id ) : null;
			$refusal  = is_wp_error( $source ) ? $source : ( $source ? $type->get_refusal( $source ) : null );
			$is_check = $source && null === $refusal;
			OG_PSR_Sales_Document_Page::render_steps( $is_check );
			if ( $is_check ) {
				$this->render_check( $source );
				return;
			}
			if ( null !== $refusal ) {
				$is_order = $source instanceof OG_PSR_Order_Source;
				/* translators: %s: order number */
				OG_PSR_Sales_Document_Page::render_notice( 'warning', $refusal->get_error_message(), $is_order ? $source->get_order()->get_edit_order_url() : '', $is_order ? sprintf( __( 'Open order #%s', 'semiauto-invoicing' ), $source->get_number() ) : '' );
			}
			OG_PSR_Sales_Document_Page::render_types( $type );
			$this->render_orders();
		}

		/**
		 * Step 1: unpaid orders without a payment request, or the ones searched for.
		 */
		private function render_orders() {
			$type   = self::get_type();
			$search = OG_PSR_Workspace_Table::get_filter()['search'] ?? '';
			OG_PSR_Workspace_Page::open_card( __( 'For which order?', 'semiauto-invoicing' ), 'dashicons-cart' );
			echo '<form class="ogpsr-ws-search" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search">';
			foreach ( array(
				'page' => OG_PSR_Workspace_Menu::get_slug( self::ID ),
				'tab'  => 'create',
				'type' => $type->get_id(),
			) as $name => $value ) {
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
			}
			$hint = __( 'Order number or customer', 'semiauto-invoicing' );
			echo '<input type="search" name="search" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr( $hint ) . '" aria-label="' . esc_attr( $hint ) . '"><button type="submit" class="button">' . esc_html__( 'Search', 'semiauto-invoicing' ) . '</button></form>';

			$orders  = '' !== $search ? array_map( 'wc_get_order', array_slice( OG_PSR_Section_Documents::search( $search ), 0, 5 * self::CHOICES ) ) : wc_get_orders(
				array(
					'type'    => 'shop_order',
					'status'  => array( 'pending', 'on-hold' ),
					'limit'   => 5 * self::CHOICES,
					'orderby' => 'date',
					'order'   => 'DESC',
				)
			);
			$rows    = array();
			$blocked = null;
			foreach ( $orders as $order ) {
				if ( ! $order instanceof WC_Order || count( $rows ) >= self::CHOICES ) {
					continue;
				}
				$refusal = $type->get_refusal( new OG_PSR_Order_Source( $order ) );
				$current = OG_PSR_Type_Payment_Request::refresh( OG_PSR_Sales_Document_Store::get_current( $type->get_id(), $order->get_id() ) );
				if ( null !== $refusal && 'ogpsr_no_way_to_pay' === $refusal->get_error_code() ) {
					$blocked = $refusal;
				}
				if ( '' === $search && ( null !== $refusal || $current ) ) {
					continue; // Without a search: only orders that still need the document.
				}
				/* translators: %s: order number */
				$choose = '<a class="button" href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type, $order->get_id() ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Choose order #%s', 'semiauto-invoicing' ), $order->get_order_number() ) ) . '">' . esc_html__( 'Choose', 'semiauto-invoicing' ) . '</a>';
				if ( $current && ( null !== $refusal || ! $type->is_out_of_date( $current ) ) ) {
					$choose = '<a href="' . esc_url( self::get_request_url( $current ) ) . '">' . esc_html( $current->get_number() ) . '</a>';
				} elseif ( null !== $refusal ) {
					$choose = '<span class="ogpsr-ws-reason">' . esc_html( $refusal->get_error_message() ) . '</span>';
				}
				$date   = $order->get_date_created();
				$rows[] = array(
					'order'    => OG_PSR_Section_Documents::link_order( $order ),
					'customer' => esc_html( OG_PSR_Section_Overview::get_customer( $order ) ),
					'date'     => esc_html( $date ? wp_date( get_option( 'date_format' ), $date->getTimestamp() ) : '' ),
					'total'    => OG_PSR_Section_Overview::format_price( (float) $order->get_total(), $order->get_currency() ),
					'choose'   => $choose,
				);
			}
			if ( '' === $search && $blocked ) {
				OG_PSR_Sales_Document_Page::render_notice( 'warning', $blocked->get_error_message(), admin_url( 'admin.php?page=wc-settings&tab=checkout&section=bacs' ), __( 'Enter the bank account', 'semiauto-invoicing' ) );
			} elseif ( '' === $search ) {
				echo '<p class="ogpsr-ws-note ogpsr-ws-note--list">' . esc_html__( 'Latest unpaid orders without a payment request', 'semiauto-invoicing' ) . '</p>';
			}
			if ( $rows ) {
				OG_PSR_Workspace_Table::render(
					array(
						'order'    => __( 'Order', 'semiauto-invoicing' ),
						'customer' => __( 'Customer', 'semiauto-invoicing' ),
						'date'     => __( 'Date', 'semiauto-invoicing' ),
						'total'    => __( 'Total', 'semiauto-invoicing' ),
						'choose'   => $type->get_label(),
					),
					$rows,
					count( $rows ),
					''
				);
			} elseif ( '' !== $search || ! $blocked ) {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-cart', '' !== $search ? __( 'No order found. Try another number or name.', 'semiauto-invoicing' ) : __( 'No unpaid order needs a payment request. Search for another order.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Step 2: the PDF as it will be, and the buttons.
		 *
		 * @param OG_PSR_Order_Source $source Source.
		 */
		private function render_check( OG_PSR_Order_Source $source ) {
			$type = self::get_type();
			self::render_cancel_warning( $source->get_order() );
			$current = OG_PSR_Type_Payment_Request::refresh( OG_PSR_Sales_Document_Store::get_current( $type->get_id(), $source->get_id() ) );
			echo '<div class="ogpsr-ws-cols"><div>';
			OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_preview_url( $type->get_id(), $source->get_id() ), __( 'Preview', 'semiauto-invoicing' ) );
			echo '</div><div>';
			/* translators: %s: order number */
			OG_PSR_Workspace_Page::open_card( sprintf( __( 'Payment request for order #%s', 'semiauto-invoicing' ), $source->get_number() ), $type->get_icon() );
			if ( $current && ! $type->is_out_of_date( $current ) ) {
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'This order already has a payment request, and nothing changed since.', 'semiauto-invoicing' ) . '</p>';
				/* translators: %s: document number */
				echo '<a class="button button-primary ogpsr-ws-wide" href="' . esc_url( self::get_request_url( $current ) ) . '">' . esc_html( sprintf( __( 'Open %s', 'semiauto-invoicing' ), $current->get_number() ) ) . '</a>';
			} else {
				if ( $current ) {
					/* translators: %s: document number */
					echo '<p class="ogpsr-ws-note">' . esc_html( sprintf( __( 'It replaces %s, because the order, the due date or your bank account changed.', 'semiauto-invoicing' ), $current->get_number() ) ) . '</p>';
				}
				OG_PSR_Sales_Document_Page::render_create_form( $type, $source->get_id(), $source->get_customer()['email'] );
			}
			echo '<p class="ogpsr-ws-note ogpsr-ws-note--end"><a href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type ) ) . '">' . esc_html__( 'Choose another order', 'semiauto-invoicing' ) . '</a></p>';
			OG_PSR_Workspace_Page::close_card();
			echo '</div></div>';
		}

		/**
		 * List of the payment requests, or one of them.
		 */
		public function render_requests() {
			OG_PSR_Workspace_Requests::render_message();
			$type = self::get_type();
			$id   = OG_PSR_Sales_Document_Page::get_query_id( 'document' );
			if ( $id > 0 ) {
				$document = OG_PSR_Type_Payment_Request::refresh( OG_PSR_Sales_Document_Store::get( $id ) );
				if ( $document && $type->get_id() === $document->get_type() ) {
					$this->render_request( $document );
					return;
				}
				OG_PSR_Sales_Document_Page::render_notice( 'error', __( 'This document does not exist.', 'semiauto-invoicing' ) );
			}
			$filter = OG_PSR_Workspace_Table::get_filter();
			$query  = array(
				'type'  => $type->get_id(),
				'limit' => 1,
			);
			if ( isset( $filter['search'] ) ) {
				$query['search'] = $filter['search'];
			}
			$range = OG_PSR_Workspace_Table::get_period_range();
			if ( null !== $range ) {
				$query['range'] = $range;
			}
			$total          = OG_PSR_Sales_Document_Store::find( $query )['total'];
			$query['limit'] = OG_PSR_Workspace_Table::PER_PAGE;
			$query['page']  = OG_PSR_Workspace_Table::get_page_number( $total );
			$rows           = array_map( array( $this, 'get_request_row' ), OG_PSR_Sales_Document_Store::find( $query )['items'] );

			OG_PSR_Workspace_Page::open_card( __( 'Payment requests', 'semiauto-invoicing' ), $type->get_icon() );
			echo '<div class="ogpsr-ws-toolbar"><a class="button button-primary" href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type ) ) . '">' . esc_html__( 'Create payment request', 'semiauto-invoicing' ) . '</a></div>';
			if ( $total > 0 || array() !== $filter ) {
				/* translators: %s: number of payment requests */
				OG_PSR_Workspace_Table::render_search( self::ID, self::TAB, __( 'Number, order or customer', 'semiauto-invoicing' ), sprintf( _n( '%s payment request', '%s payment requests', $total, 'semiauto-invoicing' ), number_format_i18n( $total ) ) );
			}
			if ( $total > 0 ) {
				OG_PSR_Workspace_Table::render(
					array(
						'number'   => __( 'Number', 'semiauto-invoicing' ),
						'order'    => __( 'Order', 'semiauto-invoicing' ),
						'customer' => __( 'Customer', 'semiauto-invoicing' ),
						'due'      => __( 'Due', 'semiauto-invoicing' ),
						'amount'   => __( 'Amount', 'semiauto-invoicing' ),
						'status'   => __( 'Status', 'semiauto-invoicing' ),
						'next'     => __( 'Next step', 'semiauto-invoicing' ),
					),
					$rows,
					$total,
					OG_PSR_Workspace_Page::get_url( self::ID, self::TAB, $filter )
				);
			} else {
				OG_PSR_Workspace_Page::render_empty( $type->get_icon(), array() !== $filter ? __( 'Nothing found. Try another word or period.', 'semiauto-invoicing' ) : __( 'No payment requests yet. Create one for an order that is not paid.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Row of the list.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return array<string, string> Safe HTML.
		 */
		private function get_request_row( OG_PSR_Sales_Document $document ) {
			$document = OG_PSR_Type_Payment_Request::refresh( $document );
			$content  = $document->get_content();
			$state    = self::get_type()->get_state( $document );
			$order    = wc_get_order( $document->get_order_id() );
			$url      = self::get_request_url( $document );
			return array(
				'number'   => '<a href="' . esc_url( $url ) . '">' . esc_html( $document->get_number() ) . '</a>',
				'order'    => $order instanceof WC_Order ? OG_PSR_Section_Documents::link_order( $order ) : '#' . esc_html( $content['order'] ?? '' ),
				'customer' => esc_html( $content['customer']['name'] ?? '' ),
				'due'      => esc_html( $content['due'] ?? '' ),
				'amount'   => '<span class="ogpsr-ws-price">' . esc_html( $content['amount'] ?? '' ) . '</span>',
				'status'   => OG_PSR_Workspace_Page::get_badge( $state['tone'], $state['text'] ),
				/* translators: 1: action, 2: document number */
				'next'     => '<a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( '%1$s: %2$s', 'semiauto-invoicing' ), $state['next'], $document->get_number() ) ) . '">' . esc_html( $state['next'] ) . '</a>',
			);
		}

		/**
		 * One payment request.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 */
		private function render_request( OG_PSR_Sales_Document $document ) {
			$type    = self::get_type();
			$state   = $type->get_state( $document );
			$order   = wc_get_order( $document->get_order_id() );
			$order   = $order instanceof WC_Order ? $order : null;
			$name    = $type->get_label() . ' ' . $document->get_number();
			$is_old  = $state['is_open'] && $type->is_out_of_date( $document );
			$can_ask = $state['is_open'] && ! $is_old;
			OG_PSR_Sales_Document_Page::render_title( $name, array( $state['tone'], $state['text'] ), $document->get_content(), OG_PSR_Workspace_Page::get_url( self::ID, self::TAB ), __( 'All payment requests', 'semiauto-invoicing' ) );
			if ( $is_old ) {
				$refusal = $type->get_refusal( new OG_PSR_Order_Source( $order ) );
				$text    = __( 'The order, the due date or your bank account changed after this payment request was made. The document stays as it is.', 'semiauto-invoicing' );
				OG_PSR_Sales_Document_Page::render_notice( 'warning', $text . ( $refusal ? ' ' . $refusal->get_error_message() : '' ), $refusal ? '' : OG_PSR_Workspace_Requests::get_create_url( $type, $document->get_order_id() ), __( 'Make a new version', 'semiauto-invoicing' ) );
			} elseif ( 'ok' === $state['tone'] ) {
				$receipt = OG_PSR_Sales_Document_Registry::get( 'receipt' );
				$can     = $receipt && null === $receipt->get_refusal( new OG_PSR_Order_Source( $order ) ) && ! OG_PSR_Sales_Document_Store::get_current( 'receipt', $order->get_id() );
				OG_PSR_Sales_Document_Page::render_notice( 'success', __( 'The order is paid. This payment request is settled.', 'semiauto-invoicing' ), $can ? OG_PSR_Workspace_Requests::get_create_url( $receipt, $order->get_id() ) : '', __( 'Create receipt', 'semiauto-invoicing' ) );
			}
			if ( $can_ask ) {
				self::render_cancel_warning( $order );
			}
			OG_PSR_Sales_Document_Page::render_chain( $document, $order );
			echo '<div class="ogpsr-ws-cols"><div>';
			OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_shop_url( $document ), $name );
			echo '</div><div>';
			OG_PSR_Workspace_Page::open_card( __( 'Send', 'semiauto-invoicing' ), 'dashicons-email-alt' );
			if ( $can_ask ) {
				OG_PSR_Sales_Document_Page::render_send_form( $document );
			} else {
				$newer = OG_PSR_Sales_Document_Store::get( $document->get_replaced_by() );
				$text  = $is_old ? __( 'Send the new version instead.', 'semiauto-invoicing' ) : __( 'There is nothing left to ask for.', 'semiauto-invoicing' );
				echo '<p class="ogpsr-ws-note">' . esc_html( $newer ? __( 'A newer version replaced this payment request.', 'semiauto-invoicing' ) : $text );
				if ( $newer ) {
					echo ' <a href="' . esc_url( self::get_request_url( $newer ) ) . '">' . esc_html( $newer->get_number() ) . '</a>';
				}
				echo '</p>';
			}
			echo '<a class="button ogpsr-ws-wide" href="' . esc_url( OG_PSR_Sales_Document_Files::get_shop_url( $document, true ) ) . '">' . esc_html__( 'Download PDF', 'semiauto-invoicing' ) . '</a>';
			OG_PSR_Workspace_Page::close_card();
			OG_PSR_Sales_Document_Page::render_history( $document );
			echo '</div></div>';
		}

		/**
		 * Says when WooCommerce will cancel the order before the customer can pay by the due date.
		 *
		 * @param WC_Order $order Order.
		 */
		private static function render_cancel_warning( WC_Order $order ) {
			$minutes = OG_PSR_Payment_Details::get_cancel_minutes( $order );
			if ( $minutes > 0 ) {
				/* translators: %s: number of minutes */
				OG_PSR_Sales_Document_Page::render_notice( 'warning', sprintf( _n( 'WooCommerce cancels this order by itself when it is not paid within %s minute. To give the customer more time, change the order to "On hold" or empty "Hold stock".', 'WooCommerce cancels this order by itself when it is not paid within %s minutes. To give the customer more time, change the order to "On hold" or empty "Hold stock".', $minutes, 'semiauto-invoicing' ), number_format_i18n( $minutes ) ), admin_url( 'admin.php?page=wc-settings&tab=products&section=inventory' ), __( 'Open "Hold stock"', 'semiauto-invoicing' ) );
			}
		}

		/**
		 * The document type.
		 *
		 * @return OG_PSR_Type_Payment_Request
		 */
		private static function get_type() {
			return OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Payment_Request::ID );
		}
	}
}
