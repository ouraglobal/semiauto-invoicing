<?php
/**
 * Payments: documents about money.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Section_Payments' ) ) {
	/**
	 * List of the receipts, the page of one receipt, creating one in three steps, and the settings.
	 */
	class OG_PSR_Section_Payments extends OG_PSR_Workspace_Section {

		/**
		 * Section ID.
		 */
		const ID = 'payments';

		/**
		 * Orders offered to choose from.
		 */
		const CHOICES = 10;

		/**
		 * Section ID.
		 *
		 * @return string
		 */
		public function get_id() {
			return self::ID;
		}

		/**
		 * Title.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'Payments', 'semiauto-invoicing' );
		}

		/**
		 * Description.
		 *
		 * @return string
		 */
		public function get_description() {
			return __( 'Confirm the money you received.', 'semiauto-invoicing' );
		}

		/**
		 * Tabs.
		 *
		 * @return array[]
		 */
		protected function get_own_tabs() {
			return array(
				'receipts' => array(
					'label'  => __( 'Receipts', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-yes-alt',
					'render' => array( $this, 'render_receipts' ),
				),
				'create'   => array(
					'label'  => __( 'Create document', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-plus-alt2',
					'render' => array( $this, 'render_create' ),
				),
				'settings' => array(
					'label'  => __( 'Settings', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-admin-generic',
					'render' => array( $this, 'render_settings' ),
				),
			);
		}

		/**
		 * Address of a document's page.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string
		 */
		public static function get_document_url( OG_PSR_Sales_Document $document ) {
			return OG_PSR_Workspace_Page::get_url( self::ID, 'receipts', array( 'document' => $document->get_id() ) );
		}

		/**
		 * Status in words with the tone of its badge.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string[]
		 */
		public static function get_status_badge( OG_PSR_Sales_Document $document ) {
			if ( OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() ) {
				return array( 'neutral', __( 'Replaced', 'semiauto-invoicing' ) );
			}
			$history = $document->get_history();
			$last    = end( $history );
			if ( 'failed' === ( $last['event'] ?? '' ) ) {
				return array( 'error', __( 'Not sent', 'semiauto-invoicing' ) );
			}
			return OG_PSR_Sales_Document::STATUS_SENT === $document->get_status() ? array( 'ok', __( 'Sent', 'semiauto-invoicing' ) ) : array( 'info', __( 'Created', 'semiauto-invoicing' ) );
		}

		/**
		 * Settings tab.
		 */
		public function render_settings() {
			OG_PSR_Workspace_Requests::render_message();
			OG_PSR_Workspace_Settings::render( self::get_receipt() );
		}

		/**
		 * List of the receipts, or the page of one.
		 */
		public function render_receipts() {
			OG_PSR_Workspace_Requests::render_message();
			$id = self::get_query_id( 'document' );
			if ( $id > 0 ) {
				$document = OG_PSR_Sales_Document_Store::get( $id );
				if ( $document ) {
					$this->render_document( $document );
					return;
				}
				echo '<div class="notice inline notice-error ogpsr-ws-message"><p>' . esc_html__( 'This document does not exist.', 'semiauto-invoicing' ) . '</p></div>';
			}
			$filter = OG_PSR_Workspace_Table::get_filter();
			$query  = array(
				'type'  => self::get_receipt()->get_id(),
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
			$rows           = array_map( array( $this, 'get_row' ), OG_PSR_Sales_Document_Store::find( $query )['items'] );

			OG_PSR_Workspace_Page::open_card( __( 'Receipts', 'semiauto-invoicing' ), 'dashicons-yes-alt' );
			echo '<div class="ogpsr-ws-toolbar"><a class="button button-primary" href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( self::get_receipt() ) ) . '">' . esc_html__( 'Create receipt', 'semiauto-invoicing' ) . '</a></div>';
			if ( $total > 0 || array() !== $filter ) {
				/* translators: %s: number of receipts */
				OG_PSR_Workspace_Table::render_search( self::ID, 'receipts', __( 'Number, order or customer', 'semiauto-invoicing' ), sprintf( _n( '%s receipt', '%s receipts', $total, 'semiauto-invoicing' ), number_format_i18n( $total ) ) );
			}
			if ( $total > 0 ) {
				OG_PSR_Workspace_Table::render(
					array(
						'number'   => __( 'Number', 'semiauto-invoicing' ),
						'order'    => __( 'Order', 'semiauto-invoicing' ),
						'customer' => __( 'Customer', 'semiauto-invoicing' ),
						'date'     => __( 'Date', 'semiauto-invoicing' ),
						'amount'   => __( 'Amount', 'semiauto-invoicing' ),
						'status'   => __( 'Status', 'semiauto-invoicing' ),
						'next'     => __( 'Next step', 'semiauto-invoicing' ),
					),
					$rows,
					$total,
					OG_PSR_Workspace_Page::get_url( self::ID, 'receipts', $filter )
				);
			} else {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-yes-alt', array() !== $filter ? __( 'Nothing found. Try another word or period.', 'semiauto-invoicing' ) : __( 'No receipts yet. Create one for an order that is paid.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Row of the list.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string[]
		 */
		private function get_row( OG_PSR_Sales_Document $document ) {
			$content = $document->get_content();
			$badge   = self::get_status_badge( $document );
			$order   = wc_get_order( $document->get_order_id() );
			$url     = self::get_document_url( $document );
			$next    = __( 'View', 'semiauto-invoicing' );
			if ( OG_PSR_Sales_Document::STATUS_REPLACED !== $document->get_status() ) {
				if ( self::get_receipt()->is_out_of_date( $document ) ) {
					$badge = array( 'warning', __( 'Order changed', 'semiauto-invoicing' ) );
					$next  = __( 'Check', 'semiauto-invoicing' );
				} elseif ( 'ok' !== $badge[0] ) {
					$next = __( 'Send', 'semiauto-invoicing' );
				}
			}
			return array(
				'number'   => '<a href="' . esc_url( $url ) . '">' . esc_html( $document->get_number() ) . '</a>',
				'order'    => $order instanceof WC_Order ? OG_PSR_Section_Documents::link_order( $order ) : '#' . esc_html( $content['order'] ?? '' ),
				'customer' => esc_html( $content['customer']['name'] ?? '' ),
				'date'     => esc_html( $content['date'] ?? '' ),
				'amount'   => '<span class="ogpsr-ws-price">' . esc_html( $content['paid'] ?? '' ) . '</span>',
				'status'   => OG_PSR_Workspace_Page::get_badge( $badge[0], $badge[1] ),
				/* translators: 1: action, 2: document number */
				'next'     => '<a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( '%1$s: %2$s', 'semiauto-invoicing' ), $next, $document->get_number() ) ) . '">' . esc_html( $next ) . '</a>',
			);
		}

		/**
		 * Page of one document: its place in the order, the PDF, sending and history.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 */
		private function render_document( OG_PSR_Sales_Document $document ) {
			$type     = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
			$content  = $document->get_content();
			$order    = wc_get_order( $document->get_order_id() );
			$order    = $order instanceof WC_Order ? $order : null;
			$badge    = self::get_status_badge( $document );
			$name     = trim( ( $type ? $type->get_label() : '' ) . ' ' . $document->get_number() );
			$outdated = $type && $type->is_out_of_date( $document );

			echo '<div class="ogpsr-ws-title"><div><h2>' . esc_html( $name ) . ' ' . wp_kses_post( OG_PSR_Workspace_Page::get_badge( $badge[0], $badge[1] ) ) . '</h2>';
			/* translators: 1: order number, 2: customer name */
			echo '<p>' . esc_html( sprintf( __( 'Order #%1$s, %2$s', 'semiauto-invoicing' ), $content['order'] ?? '', $content['customer']['name'] ?? '' ) ) . '</p></div>';
			echo '<a href="' . esc_url( OG_PSR_Workspace_Page::get_url( self::ID ) ) . '">' . esc_html__( 'All receipts', 'semiauto-invoicing' ) . '</a></div>';

			if ( $outdated ) {
				$refusal = $type->get_refusal( new OG_PSR_Order_Source( $order ) );
				echo '<div class="notice inline notice-warning ogpsr-ws-message"><p>' . esc_html__( 'The order changed after this receipt was made. The receipt stays as it is.', 'semiauto-invoicing' );
				if ( null === $refusal ) {
					echo ' <a href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type, $document->get_order_id() ) ) . '">' . esc_html__( 'Make a new version', 'semiauto-invoicing' ) . '</a>';
				} else {
					echo ' ' . esc_html( $refusal->get_error_message() );
				}
				echo '</p></div>';
			}
			$this->render_chain( $document, $order );

			echo '<div class="ogpsr-ws-cols"><div>';
			$this->render_paper( OG_PSR_Sales_Document_Files::get_shop_url( $document ), $name );
			echo '</div><div>';

			OG_PSR_Workspace_Page::open_card( __( 'Send', 'semiauto-invoicing' ), 'dashicons-email-alt' );
			if ( OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() ) {
				$newer = OG_PSR_Sales_Document_Store::get( $document->get_replaced_by() );
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'A newer version replaced this receipt.', 'semiauto-invoicing' );
				if ( $newer ) {
					echo ' <a href="' . esc_url( self::get_document_url( $newer ) ) . '">' . esc_html( $newer->get_number() ) . '</a>';
				}
				echo '</p>';
			} elseif ( $outdated ) {
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'Send the new version instead.', 'semiauto-invoicing' ) . '</p>';
			} else {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_sales_send"><input type="hidden" name="document" value="' . esc_attr( (string) $document->get_id() ) . '">';
				wp_nonce_field( 'ogpsr_sales_send_' . $document->get_id() );
				$this->render_address( (string) ( $content['customer']['email'] ?? '' ) );
				echo '<button type="submit" class="button button-primary ogpsr-ws-wide">' . esc_html( OG_PSR_Sales_Document::STATUS_SENT === $document->get_status() ? __( 'Send again', 'semiauto-invoicing' ) : __( 'Send to customer', 'semiauto-invoicing' ) ) . '</button></form>';
			}
			echo '<a class="button ogpsr-ws-wide" href="' . esc_url( OG_PSR_Sales_Document_Files::get_shop_url( $document, true ) ) . '">' . esc_html__( 'Download PDF', 'semiauto-invoicing' ) . '</a>';
			OG_PSR_Workspace_Page::close_card();

			$this->render_history( $document );
			echo '</div></div>';
		}

		/**
		 * The documents of the order in their sequence.
		 *
		 * @param OG_PSR_Sales_Document $document Document shown.
		 * @param WC_Order|null         $order    Order.
		 */
		private function render_chain( OG_PSR_Sales_Document $document, $order ) {
			if ( ! $order ) {
				return;
			}
			$steps = array(
				array( __( 'Order', 'semiauto-invoicing' ), '#' . $order->get_order_number(), $order->get_edit_order_url(), false ),
			);
			if ( '' !== OG_PSR_Section_Overview::get_file( $order, 'a4' ) ) {
				$steps[] = array( __( 'Invoice', 'semiauto-invoicing' ), __( 'Created', 'semiauto-invoicing' ), OG_PSR_Workspace_Page::get_url( 'documents', '', array( 'search' => $order->get_order_number() ) ), false );
			}
			foreach ( array_reverse( OG_PSR_Sales_Document_Store::find( array( 'order_id' => $order->get_id() ) )['items'] ) as $entry ) {
				$type    = OG_PSR_Sales_Document_Registry::get( $entry->get_type() );
				$steps[] = array( $type ? $type->get_label() : '', $entry->get_number(), self::get_document_url( $entry ), $entry->get_id() === $document->get_id() );
			}
			OG_PSR_Workspace_Page::open_card( __( 'Everything for this order', 'semiauto-invoicing' ), 'dashicons-networking' );
			echo '<ol class="ogpsr-ws-chain">';
			foreach ( $steps as $step ) {
				echo '<li><a href="' . esc_url( $step[2] ) . '"' . ( $step[3] ? ' class="is-active" aria-current="page"' : '' ) . '><span>' . esc_html( $step[0] ) . '</span><strong>' . esc_html( $step[1] ) . '</strong></a></li>';
			}
			echo '</ol>';
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * History, newest first.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 */
		private function render_history( OG_PSR_Sales_Document $document ) {
			OG_PSR_Workspace_Page::open_card( __( 'History', 'semiauto-invoicing' ), 'dashicons-backup' );
			foreach ( array_reverse( $document->get_history() ) as $event ) {
				$detail = (string) $event['detail'];
				$texts  = array(
					'created'  => array( __( 'Created', 'semiauto-invoicing' ), 'dashicons-media-document' ),
					/* translators: %s: e-mail address */
					'sent'     => array( sprintf( __( 'Sent to %s', 'semiauto-invoicing' ), $detail ), 'dashicons-email-alt' ),
					/* translators: %s: reason */
					'failed'   => array( sprintf( __( 'Not sent: %s', 'semiauto-invoicing' ), $detail ), 'dashicons-warning' ),
					/* translators: %s: document number */
					'replaced' => array( sprintf( __( 'Replaced by %s', 'semiauto-invoicing' ), $detail ), 'dashicons-update' ),
				);
				$text = $texts[ $event['event'] ] ?? array( $detail, 'dashicons-marker' );
				$user = ! empty( $event['user'] ) ? get_userdata( (int) $event['user'] ) : false;
				$when = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $event['time'] );
				OG_PSR_Workspace_Page::render_item(
					array(
						'icon'   => $text[1],
						'title'  => $text[0],
						/* translators: 1: date and time, 2: user name */
						'detail' => $user ? sprintf( __( '%1$s, by %2$s', 'semiauto-invoicing' ), $when, $user->display_name ) : $when,
						'tone'   => 'failed' === $event['event'] ? 'late' : '',
					)
				);
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Creating a document: choose, check, send.
		 */
		public function render_create() {
			OG_PSR_Workspace_Requests::render_message();
			$type     = self::get_receipt();
			$order_id = self::get_query_id( 'order' );
			$source   = $order_id > 0 ? OG_PSR_Sales_Document_Type::get_source( $order_id ) : null;
			$refusal  = is_wp_error( $source ) ? $source : ( $source ? $type->get_refusal( $source ) : null );
			$is_check = $source && null === $refusal;

			echo '<p class="ogpsr-ws-note">' . esc_html__( 'Three steps. Nothing is sent before you say so.', 'semiauto-invoicing' ) . '</p><ol class="ogpsr-ws-steps">';
			foreach ( array( __( 'Choose', 'semiauto-invoicing' ), __( 'Check', 'semiauto-invoicing' ), __( 'Send', 'semiauto-invoicing' ) ) as $index => $label ) {
				$is_active = $is_check ? 1 === $index : 0 === $index;
				echo '<li' . ( $is_active ? ' class="is-active" aria-current="step"' : '' ) . '>' . esc_html( ( $index + 1 ) . '. ' . $label ) . '</li>';
			}
			echo '</ol>';
			if ( null !== $refusal ) {
				echo '<div class="notice inline notice-warning ogpsr-ws-message"><p>' . esc_html( $refusal->get_error_message() );
				if ( $source instanceof OG_PSR_Order_Source ) {
					/* translators: %s: order number */
					echo ' <a href="' . esc_url( $source->get_order()->get_edit_order_url() ) . '">' . esc_html( sprintf( __( 'Open order #%s', 'semiauto-invoicing' ), $source->get_number() ) ) . '</a>';
				}
				echo '</p></div>';
			}
			if ( $is_check ) {
				$this->render_check( $type, $source );
			} else {
				$this->render_choose( $type );
			}
		}

		/**
		 * Step 1: the document and its order.
		 *
		 * @param OG_PSR_Sales_Document_Type $chosen Type.
		 */
		private function render_choose( OG_PSR_Sales_Document_Type $chosen ) {
			OG_PSR_Workspace_Page::open_card( __( 'What do you need?', 'semiauto-invoicing' ), 'dashicons-media-document' );
			echo '<div class="ogpsr-ws-choices">';
			foreach ( OG_PSR_Sales_Document_Registry::get_types() as $type ) {
				$is_active = $type->get_id() === $chosen->get_id();
				echo '<a class="ogpsr-ws-choice' . ( $is_active ? ' is-active' : '' ) . '" href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type ) ) . '"' . ( $is_active ? ' aria-current="true"' : '' ) . '><span class="dashicons ' . esc_attr( $type->get_icon() ) . '" aria-hidden="true"></span><strong>' . esc_html( $type->get_label() ) . '</strong><span>' . esc_html( $type->get_purpose() ) . '</span></a>';
			}
			echo '</div>';
			OG_PSR_Workspace_Page::close_card();

			$search = OG_PSR_Workspace_Table::get_filter()['search'] ?? '';
			OG_PSR_Workspace_Page::open_card( __( 'For which order?', 'semiauto-invoicing' ), 'dashicons-cart' );
			echo '<form class="ogpsr-ws-search" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search">';
			foreach ( array(
				'page' => OG_PSR_Workspace_Menu::get_slug( self::ID ),
				'tab'  => 'create',
				'type' => $chosen->get_id(),
			) as $name => $value ) {
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
			}
			$hint = __( 'Order number or customer', 'semiauto-invoicing' );
			echo '<input type="search" name="search" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr( $hint ) . '" aria-label="' . esc_attr( $hint ) . '"><button type="submit" class="button">' . esc_html__( 'Search', 'semiauto-invoicing' ) . '</button></form>';

			$orders = '' !== $search ? array_map( 'wc_get_order', array_slice( OG_PSR_Section_Documents::search( $search ), 0, 5 * self::CHOICES ) ) : wc_get_orders(
				array(
					'type'    => 'shop_order',
					'status'  => wc_get_is_paid_statuses(),
					'limit'   => 5 * self::CHOICES,
					'orderby' => 'date',
					'order'   => 'DESC',
				)
			);
			$rows   = array();
			foreach ( $orders as $order ) {
				if ( ! $order instanceof WC_Order || count( $rows ) >= self::CHOICES ) {
					continue;
				}
				$refusal = $chosen->get_refusal( new OG_PSR_Order_Source( $order ) );
				$current = OG_PSR_Sales_Document_Store::get_current( $chosen->get_id(), $order->get_id() );
				if ( '' === $search && ( null !== $refusal || $current ) ) {
					continue; // Without a search: only orders that still need the document.
				}
				/* translators: %s: order number */
				$choose = '<a class="button" href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $chosen, $order->get_id() ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Choose order #%s', 'semiauto-invoicing' ), $order->get_order_number() ) ) . '">' . esc_html__( 'Choose', 'semiauto-invoicing' ) . '</a>';
				if ( $current && ! $chosen->is_out_of_date( $current ) ) {
					$choose = '<a href="' . esc_url( self::get_document_url( $current ) ) . '">' . esc_html( $current->get_number() ) . '</a>';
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
			if ( '' === $search ) {
				echo '<p class="ogpsr-ws-note ogpsr-ws-note--list">' . esc_html__( 'Latest paid orders without a receipt', 'semiauto-invoicing' ) . '</p>';
			}
			if ( $rows ) {
				OG_PSR_Workspace_Table::render(
					array(
						'order'    => __( 'Order', 'semiauto-invoicing' ),
						'customer' => __( 'Customer', 'semiauto-invoicing' ),
						'date'     => __( 'Date', 'semiauto-invoicing' ),
						'total'    => __( 'Total', 'semiauto-invoicing' ),
						'choose'   => $chosen->get_label(),
					),
					$rows,
					count( $rows ),
					''
				);
			} else {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-cart', '' !== $search ? __( 'No order found. Try another number or name.', 'semiauto-invoicing' ) : __( 'All paid orders shown here have their receipt. Search for another order.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Step 2: the document as it will be, and what to do with it.
		 *
		 * @param OG_PSR_Sales_Document_Type $type   Type.
		 * @param OG_PSR_Order_Source        $source Order.
		 */
		private function render_check( OG_PSR_Sales_Document_Type $type, OG_PSR_Order_Source $source ) {
			$current  = OG_PSR_Sales_Document_Store::get_current( $type->get_id(), $source->get_id() );
			$customer = $source->get_customer();
			echo '<div class="ogpsr-ws-cols"><div>';
			$this->render_paper( OG_PSR_Sales_Document_Files::get_preview_url( $type->get_id(), $source->get_id() ), __( 'Preview', 'semiauto-invoicing' ) );
			echo '</div><div>';
			/* translators: %s: order number */
			OG_PSR_Workspace_Page::open_card( sprintf( __( 'Receipt for order #%s', 'semiauto-invoicing' ), $source->get_number() ), $type->get_icon() );
			if ( $current && ! $type->is_out_of_date( $current ) ) {
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'This order already has a receipt, and nothing changed since.', 'semiauto-invoicing' ) . '</p>';
				/* translators: %s: document number */
				echo '<a class="button button-primary ogpsr-ws-wide" href="' . esc_url( self::get_document_url( $current ) ) . '">' . esc_html( sprintf( __( 'Open %s', 'semiauto-invoicing' ), $current->get_number() ) ) . '</a>';
			} else {
				if ( $current ) {
					/* translators: %s: document number */
					echo '<p class="ogpsr-ws-note">' . esc_html( sprintf( __( 'It replaces %s, because the order changed.', 'semiauto-invoicing' ), $current->get_number() ) ) . '</p>';
				}
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_sales_create"><input type="hidden" name="type" value="' . esc_attr( $type->get_id() ) . '"><input type="hidden" name="order" value="' . esc_attr( (string) $source->get_id() ) . '">';
				wp_nonce_field( 'ogpsr_sales_create_' . $source->get_id() );
				$this->render_address( $customer['email'], false );
				echo '<button type="submit" name="send" value="1" class="button button-primary ogpsr-ws-wide">' . esc_html__( 'Create and send', 'semiauto-invoicing' ) . '</button>';
				echo '<button type="submit" class="button ogpsr-ws-wide" formnovalidate>' . esc_html__( 'Create only', 'semiauto-invoicing' ) . '</button></form>';
			}
			echo '<p class="ogpsr-ws-note ogpsr-ws-note--end"><a href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type ) ) . '">' . esc_html__( 'Choose another order', 'semiauto-invoicing' ) . '</a></p>';
			OG_PSR_Workspace_Page::close_card();
			echo '</div></div>';
		}

		/**
		 * PDF on the page. Phones show no PDF inside a page, so they get a button.
		 *
		 * @param string $url   Address.
		 * @param string $title Title.
		 */
		private function render_paper( $url, $title ) {
			echo '<div class="ogpsr-ws-paper"><iframe src="' . esc_url( $url . '#toolbar=0&navpanes=0&view=FitH' ) . '" title="' . esc_attr( $title ) . '"></iframe>';
			echo '<a class="button ogpsr-ws-paper__open" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span>' . esc_html__( 'Open the PDF', 'semiauto-invoicing' ) . '</a></div>';
		}

		/**
		 * Field for the address.
		 *
		 * @param string $email    Address of the customer.
		 * @param bool   $required Whether the browser asks for it.
		 */
		private function render_address( $email, $required = true ) {
			echo '<p class="ogpsr-ws-field"><label for="ogpsr-ws-to">' . esc_html__( 'E-mail address', 'semiauto-invoicing' ) . '</label><input type="email" id="ogpsr-ws-to" name="to" value="' . esc_attr( $email ) . '"' . ( $required ? ' required' : '' ) . '></p>';
		}

		/**
		 * ID in the address.
		 *
		 * @param string $name Name.
		 * @return int
		 */
		private static function get_query_id( $name ) {
			return isset( $_GET[ $name ] ) && is_scalar( $_GET[ $name ] ) ? absint( wp_unslash( $_GET[ $name ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
		}

		/**
		 * Receipt type.
		 *
		 * @return OG_PSR_Sales_Document_Type
		 */
		private static function get_receipt() {
			return OG_PSR_Sales_Document_Registry::get( 'receipt' );
		}
	}
}
