<?php
/**
 * Tabs "Returns and gifts" and "Settings" in the section "Documents".
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Section_Parcel_Documents' ) ) {
	/**
	 * List, create and send return slips and gift receipts, with the page parts all sales documents use.
	 */
	class OG_PSR_Section_Parcel_Documents {

		/**
		 * Tab with the documents.
		 */
		const TAB = 'returns-gifts';

		/**
		 * Tab with the settings.
		 */
		const SETTINGS = 'settings';

		/**
		 * Hooks. After the premium tabs, so the settings stay the last one.
		 */
		public static function init() {
			add_filter( 'ogpsr_workspace_tabs', array( __CLASS__, 'add_tabs' ), 50, 2 );
		}

		/**
		 * Adds the tabs.
		 *
		 * @param array[] $tabs Tabs.
		 * @param string  $id   Section ID.
		 * @return array[]
		 */
		public static function add_tabs( $tabs, $id ) {
			if ( OG_PSR_Section_Documents::ID !== $id ) {
				return $tabs;
			}
			return (array) $tabs + array(
				self::TAB      => array(
					'label'  => __( 'Returns and gifts', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-migrate',
					'render' => array( __CLASS__, 'render' ),
				),
				self::SETTINGS => array(
					'label'  => __( 'Settings', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-admin-generic',
					'render' => array( __CLASS__, 'render_settings' ),
				),
			);
		}

		/**
		 * Page of a document.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string
		 */
		public static function get_document_url( OG_PSR_Sales_Document $document ) {
			return OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, self::TAB, array( 'document' => $document->get_id() ) );
		}

		/**
		 * Page on which a document is created.
		 *
		 * @param OG_PSR_Type_Parcel_Document $type     Type.
		 * @param int                         $order_id Order ID, 0 to choose one.
		 * @return string
		 */
		public static function get_create_url( OG_PSR_Type_Parcel_Document $type, $order_id = 0 ) {
			return OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, self::TAB, array( 'type' => $type->get_id() ) + ( $order_id > 0 ? array( 'order' => (int) $order_id ) : array() ) );
		}

		/**
		 * Settings of both types.
		 */
		public static function render_settings() {
			OG_PSR_Workspace_Requests::render_message();
			foreach ( self::get_types() as $type ) {
				OG_PSR_Workspace_Settings::render( $type );
			}
		}

		/**
		 * One document, the steps to create one, or the list.
		 */
		public static function render() {
			OG_PSR_Workspace_Requests::render_message();
			$id = OG_PSR_Sales_Document_Page::get_query_id( 'document' );
			if ( $id > 0 ) {
				$document = OG_PSR_Type_Parcel_Document::refresh( OG_PSR_Sales_Document_Store::get( $id ) );
				if ( $document && OG_PSR_Parcel_Document_Requests::get_type( $document->get_type() ) ) {
					self::render_document( $document );
					return;
				}
				OG_PSR_Sales_Document_Page::render_notice( 'error', __( 'This document does not exist.', 'semiauto-invoicing' ) );
			}
			$type = OG_PSR_Parcel_Document_Requests::get_type( isset( $_GET['type'] ) && is_string( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			if ( $type ) {
				self::render_create( $type );
				return;
			}
			self::render_list();
		}

		/**
		 * List of both kinds, newest first.
		 */
		private static function render_list() {
			$filter = OG_PSR_Workspace_Table::get_filter();
			$kind   = isset( $_GET['kind'] ) && is_string( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			$types  = self::get_types();
			$kind   = isset( $types[ $kind ] ) ? $kind : (string) array_key_first( $types );
			$query  = array( 'limit' => 1 );
			if ( isset( $filter['search'] ) ) {
				$query['search'] = $filter['search'];
			}
			$range = OG_PSR_Workspace_Table::get_period_range();
			if ( null !== $range ) {
				$query['range'] = $range;
			}
			$filters = array();
			foreach ( $types as $id => $type ) {
				$filters[ $id ] = array(
					'label' => $type->get_label(),
					'count' => OG_PSR_Sales_Document_Store::find( array( 'type' => $id ) + $query )['total'],
					'url'   => OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, self::TAB, $filter + array( 'kind' => $id ) ),
				);
			}
			$total          = $filters[ $kind ]['count'];
			$query['limit'] = OG_PSR_Workspace_Table::PER_PAGE;
			$query['page']  = OG_PSR_Workspace_Table::get_page_number( $total );
			$rows           = array_map( array( __CLASS__, 'get_row' ), $total > 0 ? OG_PSR_Sales_Document_Store::find( array( 'type' => $kind ) + $query )['items'] : array() );
			$all            = array_sum( array_column( $filters, 'count' ) );

			OG_PSR_Workspace_Page::open_card( __( 'Returns and gifts', 'semiauto-invoicing' ), 'dashicons-migrate' );
			echo '<div class="ogpsr-ws-toolbar">';
			foreach ( $types as $id => $type ) {
				/* translators: %s: document name */
				echo '<a class="button' . ( $id === $kind ? ' button-primary' : '' ) . '" href="' . esc_url( self::get_create_url( $type ) ) . '">' . esc_html( sprintf( __( 'Create: %s', 'semiauto-invoicing' ), $type->get_label() ) ) . '</a> ';
			}
			echo '</div>';
			if ( $all > 0 || array() !== $filter ) {
				/* translators: %s: number of documents */
				OG_PSR_Workspace_Table::render_search( OG_PSR_Section_Documents::ID, self::TAB, __( 'Number, order or customer', 'semiauto-invoicing' ), sprintf( _n( '%s document', '%s documents', $all, 'semiauto-invoicing' ), number_format_i18n( $all ) ) );
				OG_PSR_Workspace_Table::render_filters( $filters, $kind );
			}
			if ( $rows ) {
				OG_PSR_Workspace_Table::render(
					array(
						'number'   => __( 'Number', 'semiauto-invoicing' ),
						'order'    => __( 'Order', 'semiauto-invoicing' ),
						'customer' => __( 'Customer', 'semiauto-invoicing' ),
						'date'     => __( 'Date', 'semiauto-invoicing' ),
						'status'   => __( 'Status', 'semiauto-invoicing' ),
						'open'     => __( 'Next step', 'semiauto-invoicing' ),
					),
					$rows,
					$total,
					$filters[ $kind ]['url']
				);
			} elseif ( $all > 0 || array() !== $filter ) {
				OG_PSR_Workspace_Page::render_empty( $types[ $kind ]->get_icon(), __( 'Nothing found here.', 'semiauto-invoicing' ) );
			} else {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-migrate', __( 'Nothing here yet. A return slip goes into the parcel when goods come back; a gift receipt goes with a present and shows no prices.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Row of the list.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return array<string, string> Safe HTML.
		 */
		private static function get_row( OG_PSR_Sales_Document $document ) {
			$document = OG_PSR_Type_Parcel_Document::refresh( $document );
			$content  = $document->get_content();
			$badge    = OG_PSR_Parcel_Document_Requests::get_type( $document->get_type() )->get_state( $document );
			$order    = wc_get_order( $document->get_order_id() );
			$url      = self::get_document_url( $document );
			$label    = OG_PSR_Sales_Document::STATUS_CREATED === $document->get_status() ? __( 'Send', 'semiauto-invoicing' ) : __( 'View', 'semiauto-invoicing' );
			return array(
				'number'   => '<a href="' . esc_url( $url ) . '">' . esc_html( $document->get_number() ) . '</a>',
				'order'    => $order instanceof WC_Order ? OG_PSR_Section_Documents::link_order( $order ) : '#' . esc_html( $content['order'] ?? '' ),
				'customer' => esc_html( $content['customer']['name'] ?? '' ),
				'date'     => esc_html( $content['date'] ?? '' ),
				'status'   => OG_PSR_Workspace_Page::get_badge( $badge[0], $badge[1] ),
				/* translators: 1: action, 2: document number */
				'open'     => '<a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( '%1$s: %2$s', 'semiauto-invoicing' ), $label, $document->get_number() ) ) . '">' . esc_html( $label ) . '</a>',
			);
		}

		/**
		 * One document.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 */
		private static function render_document( OG_PSR_Sales_Document $document ) {
			$type   = OG_PSR_Parcel_Document_Requests::get_type( $document->get_type() );
			$order  = wc_get_order( $document->get_order_id() );
			$order  = $order instanceof WC_Order ? $order : null;
			$name   = $type->get_label() . ' ' . $document->get_number();
			$is_old = $type->is_out_of_date( $document );
			$newer  = OG_PSR_Sales_Document_Store::get( $document->get_replaced_by() );
			OG_PSR_Sales_Document_Page::render_title( $name, $type->get_state( $document ), $document->get_content(), OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, self::TAB, array( 'kind' => $type->get_id() ) ), __( 'All returns and gifts', 'semiauto-invoicing' ) );
			if ( $is_old && $order ) {
				$refusal = $type->get_refusal( new OG_PSR_Order_Source( $order ) );
				$text    = __( 'Items, an address or your settings changed after this document was made. The document stays as it is.', 'semiauto-invoicing' );
				OG_PSR_Sales_Document_Page::render_notice( 'warning', $text . ( $refusal ? ' ' . $refusal->get_error_message() : '' ), $refusal ? '' : self::get_create_url( $type, $order->get_id() ), __( 'Make a new version', 'semiauto-invoicing' ) );
			}
			OG_PSR_Sales_Document_Page::render_chain( $document, $order );
			echo '<div class="ogpsr-ws-cols"><div>';
			OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_shop_url( $document ), $name );
			echo '</div><div>';
			OG_PSR_Workspace_Page::open_card( __( 'Send', 'semiauto-invoicing' ), 'dashicons-email-alt' );
			if ( ! $is_old && ! $newer && $order ) {
				OG_PSR_Sales_Document_Page::render_send_form( $document );
			} else {
				echo '<p class="ogpsr-ws-note">' . esc_html( $newer ? __( 'A newer version replaced this document.', 'semiauto-invoicing' ) : __( 'Send the new version instead.', 'semiauto-invoicing' ) );
				if ( $newer ) {
					echo ' <a href="' . esc_url( self::get_document_url( $newer ) ) . '">' . esc_html( $newer->get_number() ) . '</a>';
				}
				echo '</p>';
			}
			echo '<a class="button ogpsr-ws-wide" href="' . esc_url( OG_PSR_Sales_Document_Files::get_shop_url( $document, true ) ) . '">' . esc_html__( 'Download PDF', 'semiauto-invoicing' ) . '</a>';
			OG_PSR_Workspace_Page::close_card();
			OG_PSR_Sales_Document_Page::render_history( $document );
			echo '</div></div>';
		}

		/**
		 * Choose an order, then check and create.
		 *
		 * @param OG_PSR_Type_Parcel_Document $type Type.
		 */
		private static function render_create( OG_PSR_Type_Parcel_Document $type ) {
			$order_id = OG_PSR_Sales_Document_Page::get_query_id( 'order' );
			$source   = $order_id > 0 ? OG_PSR_Sales_Document_Type::get_source( $order_id ) : null;
			$refusal  = is_wp_error( $source ) ? $source : ( $source ? $type->get_refusal( $source ) : null );
			$is_check = $source && null === $refusal;
			OG_PSR_Sales_Document_Page::render_steps( $is_check );
			if ( $is_check ) {
				self::render_check( $type, $source );
				return;
			}
			if ( null !== $refusal ) {
				$is_address = 'ogpsr_no_return_address' === $refusal->get_error_code();
				$is_order   = $source instanceof OG_PSR_Order_Source;
				$url        = $is_order ? $source->get_order()->get_edit_order_url() : '';
				/* translators: %s: order number */
				$label = $is_order ? sprintf( __( 'Open order #%s', 'semiauto-invoicing' ), $source->get_number() ) : '';
				OG_PSR_Sales_Document_Page::render_notice( 'warning', $refusal->get_error_message(), $is_address ? OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, self::SETTINGS ) : $url, $is_address ? __( 'Enter the return address', 'semiauto-invoicing' ) : $label );
			}
			OG_PSR_Sales_Document_Page::render_types( $type );
			self::render_orders( $type );
		}

		/**
		 * Step 1: the latest orders with goods, or the ones searched for.
		 *
		 * @param OG_PSR_Type_Parcel_Document $type Type.
		 */
		private static function render_orders( OG_PSR_Type_Parcel_Document $type ) {
			$search = OG_PSR_Workspace_Table::get_filter()['search'] ?? '';
			OG_PSR_Workspace_Page::open_card( __( 'For which order?', 'semiauto-invoicing' ), 'dashicons-cart' );
			echo '<form class="ogpsr-ws-search" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search">';
			foreach ( array(
				'page' => OG_PSR_Workspace_Menu::get_slug( OG_PSR_Section_Documents::ID ),
				'tab'  => self::TAB,
				'type' => $type->get_id(),
			) as $name => $value ) {
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
			}
			$hint = __( 'Order number or customer', 'semiauto-invoicing' );
			echo '<input type="search" name="search" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr( $hint ) . '" aria-label="' . esc_attr( $hint ) . '"><button type="submit" class="button">' . esc_html__( 'Search', 'semiauto-invoicing' ) . '</button></form>';

			$orders = '' !== $search ? array_map( 'wc_get_order', array_slice( OG_PSR_Section_Documents::search( $search ), 0, 5 * OG_PSR_Section_Payments::CHOICES ) ) : wc_get_orders(
				array(
					'type'    => 'shop_order',
					'status'  => array( 'completed', 'processing' ),
					'limit'   => 5 * OG_PSR_Section_Payments::CHOICES,
					'orderby' => 'date',
					'order'   => 'DESC',
				)
			);
			$rows   = array();
			foreach ( $orders as $order ) {
				if ( ! $order instanceof WC_Order || count( $rows ) >= OG_PSR_Section_Payments::CHOICES ) {
					continue;
				}
				$refusal = $type->get_refusal( new OG_PSR_Order_Source( $order ) );
				$current = OG_PSR_Type_Parcel_Document::refresh( OG_PSR_Sales_Document_Store::get_current( $type->get_id(), $order->get_id() ) );
				if ( '' === $search && null !== $refusal ) {
					continue;
				}
				/* translators: %s: order number */
				$choose = '<a class="button" href="' . esc_url( self::get_create_url( $type, $order->get_id() ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Choose order #%s', 'semiauto-invoicing' ), $order->get_order_number() ) ) . '">' . esc_html__( 'Choose', 'semiauto-invoicing' ) . '</a>';
				if ( $current && ( null !== $refusal || ! $type->is_out_of_date( $current ) ) ) {
					$choose = '<a href="' . esc_url( self::get_document_url( $current ) ) . '">' . esc_html( $current->get_number() ) . '</a>';
				} elseif ( null !== $refusal ) {
					$choose = '<span class="ogpsr-ws-reason">' . esc_html( $refusal->get_error_message() ) . '</span>';
				}
				$date   = $order->get_date_created();
				$rows[] = array(
					'order'    => OG_PSR_Section_Documents::link_order( $order ),
					'customer' => esc_html( OG_PSR_Section_Overview::get_customer( $order ) ),
					'date'     => esc_html( $date ? wp_date( get_option( 'date_format' ), $date->getTimestamp() ) : '' ),
					'choose'   => $choose,
				);
			}
			if ( $rows ) {
				if ( '' === $search ) {
					echo '<p class="ogpsr-ws-note ogpsr-ws-note--list">' . esc_html__( 'Latest paid orders', 'semiauto-invoicing' ) . '</p>';
				}
				OG_PSR_Workspace_Table::render(
					array(
						'order'    => __( 'Order', 'semiauto-invoicing' ),
						'customer' => __( 'Customer', 'semiauto-invoicing' ),
						'date'     => __( 'Date', 'semiauto-invoicing' ),
						'choose'   => $type->get_label(),
					),
					$rows,
					count( $rows ),
					''
				);
			} else {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-cart', '' !== $search ? __( 'No order found. Try another number or name.', 'semiauto-invoicing' ) : __( 'No paid order fits. Search for another order.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Step 2: the PDF as it will be, and the buttons.
		 *
		 * @param OG_PSR_Type_Parcel_Document $type   Type.
		 * @param OG_PSR_Order_Source         $source Source.
		 */
		private static function render_check( OG_PSR_Type_Parcel_Document $type, OG_PSR_Order_Source $source ) {
			$current = OG_PSR_Type_Parcel_Document::refresh( OG_PSR_Sales_Document_Store::get_current( $type->get_id(), $source->get_id() ) );
			echo '<div class="ogpsr-ws-cols"><div>';
			OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_preview_url( $type->get_id(), $source->get_id() ), __( 'Preview', 'semiauto-invoicing' ) );
			echo '</div><div>';
			/* translators: 1: document name, 2: order number */
			OG_PSR_Workspace_Page::open_card( sprintf( __( '%1$s for order #%2$s', 'semiauto-invoicing' ), $type->get_label(), $source->get_number() ), $type->get_icon() );
			if ( $current && ! $type->is_out_of_date( $current ) ) {
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'This order already has this document, and nothing on it changed since.', 'semiauto-invoicing' ) . '</p>';
				/* translators: %s: document number */
				echo '<a class="button button-primary ogpsr-ws-wide" href="' . esc_url( self::get_document_url( $current ) ) . '">' . esc_html( sprintf( __( 'Open %s', 'semiauto-invoicing' ), $current->get_number() ) ) . '</a>';
			} else {
				if ( $current ) {
					/* translators: %s: document number */
					echo '<p class="ogpsr-ws-note">' . esc_html( sprintf( __( 'It replaces %s, because items, an address or your settings changed.', 'semiauto-invoicing' ), $current->get_number() ) ) . '</p>';
				}
				OG_PSR_Sales_Document_Page::render_create_form( $type, $source->get_id(), $source->get_customer()['email'] );
				if ( OG_PSR_Type_Gift_Receipt::ID === $type->get_id() ) {
					echo '<p class="ogpsr-ws-note">' . esc_html__( 'The e-mail goes to the buyer. For the parcel choose "Create only" and print the page.', 'semiauto-invoicing' ) . '</p>';
				}
			}
			echo '<p class="ogpsr-ws-note ogpsr-ws-note--end"><a href="' . esc_url( self::get_create_url( $type ) ) . '">' . esc_html__( 'Choose another order', 'semiauto-invoicing' ) . '</a></p>';
			OG_PSR_Workspace_Page::close_card();
			echo '</div></div>';
		}

		/**
		 * Both types.
		 *
		 * @return array<string, OG_PSR_Type_Parcel_Document>
		 */
		private static function get_types() {
			return array_filter(
				array(
					OG_PSR_Type_Return_Slip::ID  => OG_PSR_Parcel_Document_Requests::get_type( OG_PSR_Type_Return_Slip::ID ),
					OG_PSR_Type_Gift_Receipt::ID => OG_PSR_Parcel_Document_Requests::get_type( OG_PSR_Type_Gift_Receipt::ID ),
				)
			);
		}
	}
}
