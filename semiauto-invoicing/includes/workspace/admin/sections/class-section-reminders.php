<?php
/**
 * Tab "Reminders" of the payments.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Section_Reminders' ) ) {
	/**
	 * Overdue invoices with their next step, checking and sending a reminder, the reminders sent, and the settings. It joins
	 * the section "Payments" through the filter of its tabs.
	 */
	class OG_PSR_Section_Reminders {

		const TAB    = 'reminders';
		const ACTION = 'ogpsr_reminder';

		/**
		 * Hooks.
		 */
		public static function init() {
			add_filter( 'ogpsr_workspace_tabs', array( __CLASS__, 'add_tab' ), 10, 2 );
			add_action( 'admin_init', array( __CLASS__, 'open_own_tab' ) );
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'take' ) );
		}

		/**
		 * Adds the tab after the payment requests, and the settings below those of the other documents.
		 *
		 * @param array[] $tabs Tabs.
		 * @param string  $id   Section ID.
		 * @return array[]
		 */
		public static function add_tab( $tabs, $id ) {
			if ( OG_PSR_Section_Payments::ID !== $id ) {
				return $tabs;
			}
			$sorted = array();
			foreach ( (array) $tabs as $key => $tab ) {
				if ( 'create' === $key ) {
					$sorted[ self::TAB ] = array(
						'label'  => __( 'Reminders', 'semiauto-invoicing' ),
						'icon'   => self::get_type()->get_icon(),
						'render' => array( __CLASS__, 'render' ),
						'count'  => count( self::get_overdue() ),
					);
				}
				if ( 'settings' === $key ) {
					$render        = $tab['render'];
					$tab['render'] = static function () use ( $render ) {
						call_user_func( $render );
						OG_PSR_Workspace_Settings::render( self::get_type() );
					};
				}
				$sorted[ $key ] = $tab;
			}
			return $sorted;
		}

		/**
		 * Address in this tab.
		 *
		 * @param array $args Arguments: order, document or show.
		 * @return string
		 */
		public static function get_url( array $args = array() ) {
			return OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Payments::ID, self::TAB, $args );
		}

		/**
		 * The general links to a document and to "Create document" lead here for a reminder.
		 */
		public static function open_own_tab() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			$read = static function ( $name ) {
				return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_key( wp_unslash( $_GET[ $name ] ) ) : '';
			};
			// phpcs:enable
			if ( OG_PSR_Workspace_Menu::get_slug( OG_PSR_Section_Payments::ID ) !== $read( 'page' ) || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			$document = 'receipts' === $read( 'tab' ) ? OG_PSR_Sales_Document_Store::get( OG_PSR_Sales_Document_Page::get_query_id( 'document' ) ) : null;
			$order_id = OG_PSR_Sales_Document_Page::get_query_id( 'order' );
			$url      = '';
			if ( $document && OG_PSR_Type_Reminder::ID === $document->get_type() ) {
				$url = self::get_url( array( 'document' => $document->get_id() ) );
			} elseif ( 'create' === $read( 'tab' ) && OG_PSR_Type_Reminder::ID === $read( 'type' ) ) {
				$url = self::get_url( $order_id > 0 ? array( 'order' => $order_id ) : array() );
			}
			if ( '' !== $url ) {
				wp_safe_redirect( $url );
				exit;
			}
		}

		/**
		 * IDs of the overdue orders, from the stored figures of the dashboard, the longest overdue first.
		 *
		 * @return int[]
		 */
		private static function get_overdue() {
			$ids = array_column( OG_PSR_Section_Overview::get_overdue( OG_PSR_Section_Overview::get_figures() ), 'id' );
			/**
			 * Filters the orders with an overdue payment, for orders that are paid in parts.
			 *
			 * @param int[] $ids Order IDs, the longest overdue first.
			 */
			return array_values( array_unique( array_map( 'intval', (array) apply_filters( 'ogpsr_reminder_overdue', $ids ) ) ) );
		}

		/**
		 * The tab: a reminder, an order to be reminded of, or a list.
		 */
		public static function render() {
			OG_PSR_Workspace_Requests::render_message();
			$id = OG_PSR_Sales_Document_Page::get_query_id( 'document' );
			if ( $id > 0 ) {
				$document = OG_PSR_Sales_Document_Store::get( $id );
				if ( $document && OG_PSR_Type_Reminder::ID === $document->get_type() ) {
					self::render_reminder( $document );
					return;
				}
				OG_PSR_Sales_Document_Page::render_notice( 'error', __( 'This document does not exist.', 'semiauto-invoicing' ) );
			}
			$order_id = OG_PSR_Sales_Document_Page::get_query_id( 'order' );
			if ( $order_id > 0 ) {
				$source = OG_PSR_Sales_Document_Type::get_source( $order_id );
				if ( ! is_wp_error( $source ) ) {
					self::render_check( $source );
					return;
				}
				OG_PSR_Sales_Document_Page::render_notice( 'error', $source->get_error_message() );
			}
			self::render_lists();
		}

		/**
		 * Overdue invoices, or the reminders made so far.
		 */
		private static function render_lists() {
			$overdue = self::get_overdue();
			$filter  = OG_PSR_Workspace_Table::get_filter();
			$query   = array( 'type' => OG_PSR_Type_Reminder::ID ) + array_intersect_key( $filter, array( 'search' => '' ) );
			$range   = OG_PSR_Workspace_Table::get_period_range();
			$query  += null !== $range ? array( 'range' => $range ) : array();
			$total   = OG_PSR_Sales_Document_Store::find( $query + array( 'limit' => 1 ) )['total'];
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			$is_made = ( isset( $_GET['show'] ) && 'made' === $_GET['show'] ) || array() !== $filter;

			OG_PSR_Workspace_Page::open_card( __( 'Payment reminders', 'semiauto-invoicing' ), self::get_type()->get_icon() );
			echo '<p class="ogpsr-ws-note">' . esc_html__( 'An invoice is overdue when its due date has passed and money is still open. You see a reminder before you send it.', 'semiauto-invoicing' ) . '</p>';
			OG_PSR_Workspace_Table::render_filters(
				array(
					'overdue' => array(
						'label' => __( 'Overdue', 'semiauto-invoicing' ),
						'count' => count( $overdue ),
						'url'   => self::get_url(),
					),
					'made'    => array(
						'label' => __( 'Reminders made', 'semiauto-invoicing' ),
						'count' => $total,
						'url'   => self::get_url( array( 'show' => 'made' ) ),
					),
				),
				$is_made ? 'made' : 'overdue'
			);
			if ( $is_made ) {
				self::render_made( $query, $total, $filter );
			} else {
				self::render_overdue( $overdue );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Table of the overdue invoices.
		 *
		 * @param int[] $ids Order IDs.
		 */
		private static function render_overdue( array $ids ) {
			if ( ! $ids ) {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-yes-alt', __( 'Nothing is overdue.', 'semiauto-invoicing' ) );
				return;
			}
			$offset = ( OG_PSR_Workspace_Table::get_page_number( count( $ids ) ) - 1 ) * OG_PSR_Workspace_Table::PER_PAGE;
			$orders = array_filter(
				array_map( 'wc_get_order', array_slice( $ids, $offset, OG_PSR_Workspace_Table::PER_PAGE ) ),
				static function ( $order ) {
					return $order instanceof WC_Order;
				}
			);
			OG_PSR_Workspace_Table::render(
				array(
					'order'     => __( 'Order', 'semiauto-invoicing' ),
					'customer'  => __( 'Customer', 'semiauto-invoicing' ),
					'due'       => __( 'Was due on', 'semiauto-invoicing' ),
					'amount'    => __( 'Open amount', 'semiauto-invoicing' ),
					'reminders' => __( 'Reminders', 'semiauto-invoicing' ),
					'next'      => __( 'Next step', 'semiauto-invoicing' ),
				),
				array_map( array( __CLASS__, 'get_overdue_row' ), $orders ),
				count( $ids ),
				self::get_url()
			);
		}

		/**
		 * Row of an overdue invoice.
		 *
		 * @param WC_Order $order Order.
		 * @return array<string, string> Safe HTML.
		 */
		private static function get_overdue_row( WC_Order $order ) {
			$claim   = OG_PSR_Reminders::get_claim( $order );
			$given   = OG_PSR_Reminders::get_given( $order->get_id(), $claim['key'] );
			$last    = end( $given );
			$refusal = self::get_type()->get_refusal( new OG_PSR_Order_Source( $order ) );
			$text    = __( 'None yet', 'semiauto-invoicing' );
			if ( $last ) {
				/* translators: 1: number of reminders sent, 2: highest number of reminders, 3: date */
				$text = sprintf( __( '%1$s of %2$s, time to pay until %3$s', 'semiauto-invoicing' ), number_format_i18n( count( $given ) ), number_format_i18n( OG_PSR_Reminders::MAX ), OG_PSR_Reminders::format_day( OG_PSR_Reminders::get_last_day( $last ) ) );
			}
			$url  = self::get_url( array( 'order' => $order->get_id() ) );
			$next = null === $refusal ? __( 'Remind', 'semiauto-invoicing' ) : __( 'View', 'semiauto-invoicing' );
			$row  = array(
				'order'     => OG_PSR_Section_Documents::link_order( $order ),
				'customer'  => esc_html( OG_PSR_Section_Overview::get_customer( $order ) ),
				'due'       => esc_html( OG_PSR_Reminders::format_day( $claim['due'] ) ),
				'amount'    => OG_PSR_Section_Overview::format_price( $claim['amount'], $order->get_currency() ),
				'reminders' => esc_html( $text ),
				/* translators: 1: action, 2: order number */
				'next'      => '<a class="button' . ( null === $refusal ? ' button-primary' : '' ) . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( '%1$s: order #%2$s', 'semiauto-invoicing' ), $next, $order->get_order_number() ) ) . '">' . esc_html( $next ) . '</a>',
			);
			/**
			 * Filters the row of an overdue invoice.
			 *
			 * @param array<string, string> $row   Safe HTML.
			 * @param WC_Order              $order Order.
			 */
			return (array) apply_filters( 'ogpsr_reminder_row', $row, $order );
		}

		/**
		 * Table of the reminders made.
		 *
		 * @param array $query  Query.
		 * @param int   $total  Number of reminders.
		 * @param array $filter Search and period.
		 */
		private static function render_made( array $query, $total, array $filter ) {
			if ( $total > 0 || array() !== $filter ) {
				/* translators: %s: number of reminders */
				OG_PSR_Workspace_Table::render_search( OG_PSR_Section_Payments::ID, self::TAB, __( 'Number, order or customer', 'semiauto-invoicing' ), sprintf( _n( '%s reminder', '%s reminders', $total, 'semiauto-invoicing' ), number_format_i18n( $total ) ) );
			}
			if ( $total < 1 ) {
				OG_PSR_Workspace_Page::render_empty( self::get_type()->get_icon(), array() !== $filter ? __( 'Nothing found. Try another word or period.', 'semiauto-invoicing' ) : __( 'No reminders yet.', 'semiauto-invoicing' ) );
				return;
			}
			$query += array(
				'limit' => OG_PSR_Workspace_Table::PER_PAGE,
				'page'  => OG_PSR_Workspace_Table::get_page_number( $total ),
			);
			OG_PSR_Workspace_Table::render(
				array(
					'number'   => __( 'Number', 'semiauto-invoicing' ),
					'order'    => __( 'Order', 'semiauto-invoicing' ),
					'customer' => __( 'Customer', 'semiauto-invoicing' ),
					'level'    => __( 'Reminder', 'semiauto-invoicing' ),
					'pay_by'   => __( 'Time to pay until', 'semiauto-invoicing' ),
					'amount'   => __( 'Amount', 'semiauto-invoicing' ),
					'status'   => __( 'Status', 'semiauto-invoicing' ),
					'next'     => __( 'Next step', 'semiauto-invoicing' ),
				),
				array_map( array( __CLASS__, 'get_made_row' ), OG_PSR_Sales_Document_Store::find( $query )['items'] ),
				$total,
				self::get_url( array( 'show' => 'made' ) + $filter )
			);
		}

		/**
		 * Row of a reminder.
		 *
		 * @param OG_PSR_Sales_Document $document Reminder.
		 * @return array<string, string> Safe HTML.
		 */
		private static function get_made_row( OG_PSR_Sales_Document $document ) {
			$content = $document->get_content();
			$state   = self::get_type()->get_state( $document );
			$order   = wc_get_order( $document->get_order_id() );
			$url     = self::get_url( array( 'document' => $document->get_id() ) );
			return array(
				'number'   => '<a href="' . esc_url( $url ) . '">' . esc_html( $document->get_number() ) . '</a>',
				'order'    => $order instanceof WC_Order ? OG_PSR_Section_Documents::link_order( $order ) : '#' . esc_html( $content['order'] ?? '' ),
				'customer' => esc_html( $content['customer']['name'] ?? '' ),
				'level'    => esc_html( number_format_i18n( (int) ( $content['level'] ?? 1 ) ) . '.' ),
				'pay_by'   => esc_html( $content['pay_by'] ?? '' ),
				'amount'   => '<span class="ogpsr-ws-price">' . esc_html( $content['amount'] ?? '' ) . '</span>',
				'status'   => OG_PSR_Workspace_Page::get_badge( $state['tone'], $state['text'] ),
				/* translators: 1: action, 2: document number */
				'next'     => '<a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( '%1$s: %2$s', 'semiauto-invoicing' ), $state['next'], $document->get_number() ) ) . '">' . esc_html( $state['next'] ) . '</a>',
			);
		}

		/**
		 * An order: the next reminder as it will be, or why there is none.
		 *
		 * @param OG_PSR_Order_Source $source Source.
		 */
		private static function render_check( OG_PSR_Order_Source $source ) {
			$type    = self::get_type();
			$order   = $source->get_order();
			$refusal = $type->get_refusal( $source );
			$given   = OG_PSR_Reminders::get_given( $order->get_id(), OG_PSR_Reminders::get_claim( $order )['key'] );
			$last    = end( $given );
			echo '<div class="ogpsr-ws-title"><div><h2>' . esc_html( null === $refusal ? OG_PSR_Type_Reminder::get_title( count( $given ) + 1 ) : $type->get_label() ) . '</h2>';
			/* translators: 1: order number, 2: customer name */
			echo '<p>' . esc_html( sprintf( __( 'Order #%1$s, %2$s', 'semiauto-invoicing' ), $source->get_number(), OG_PSR_Section_Overview::get_customer( $order ) ) ) . '</p></div>';
			echo '<a href="' . esc_url( self::get_url() ) . '">' . esc_html__( 'All overdue invoices', 'semiauto-invoicing' ) . '</a></div>';
			if ( null !== $refusal ) {
				/* translators: %s: order number */
				OG_PSR_Sales_Document_Page::render_notice( 'warning', $refusal->get_error_message(), $order->get_edit_order_url(), sprintf( __( 'Open order #%s', 'semiauto-invoicing' ), $source->get_number() ) );
			} else {
				self::render_warnings( $order );
			}
			echo '<div class="ogpsr-ws-cols"><div>';
			if ( null === $refusal ) {
				OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_preview_url( $type->get_id(), $order->get_id() ), __( 'Preview', 'semiauto-invoicing' ) );
			} elseif ( $last ) {
				OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_shop_url( $last ), $last->get_number() );
			}
			echo '</div><div>';
			if ( null === $refusal ) {
				OG_PSR_Workspace_Page::open_card( __( 'Send', 'semiauto-invoicing' ), 'dashicons-email-alt' );
				self::render_form(
					$order,
					array(
						'send'   => __( 'Send reminder', 'semiauto-invoicing' ),
						'create' => __( 'Create only', 'semiauto-invoicing' ),
					),
					$source->get_customer()['email']
				);
				OG_PSR_Workspace_Page::close_card();
			}
			self::render_cards( $order, $given );
			echo '</div></div>';
		}

		/**
		 * One reminder.
		 *
		 * @param OG_PSR_Sales_Document $document Reminder.
		 */
		private static function render_reminder( OG_PSR_Sales_Document $document ) {
			$type    = self::get_type();
			$state   = $type->get_state( $document );
			$content = $document->get_content();
			$order   = wc_get_order( $document->get_order_id() );
			$order   = $order instanceof WC_Order ? $order : null;
			$name    = OG_PSR_Type_Reminder::get_title( $content['level'] ?? 1 ) . ' ' . $document->get_number();
			$refusal = $order ? $type->get_refusal( new OG_PSR_Order_Source( $order ) ) : null;
			$is_new  = $state['is_open'] && ! OG_PSR_Reminders::is_given( $document );
			OG_PSR_Sales_Document_Page::render_title( $name, array( $state['tone'], $state['text'] ), $content, self::get_url( array( 'show' => 'made' ) ), __( 'All reminders', 'semiauto-invoicing' ) );
			if ( $is_new && $refusal ) {
				OG_PSR_Sales_Document_Page::render_notice( 'warning', $refusal->get_error_message(), $order->get_edit_order_url(), __( 'Open order', 'semiauto-invoicing' ) );
			} elseif ( $is_new ) {
				self::render_warnings( $order );
			}
			OG_PSR_Sales_Document_Page::render_chain( $document, $order );
			echo '<div class="ogpsr-ws-cols"><div>';
			OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_shop_url( $document ), $name );
			echo '</div><div>';
			OG_PSR_Workspace_Page::open_card( __( 'Send', 'semiauto-invoicing' ), 'dashicons-email-alt' );
			$email = (string) ( $content['customer']['email'] ?? '' );
			if ( $is_new && ! $refusal ) {
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'If it was made on an earlier day, or something changed since, a new version with a new date to pay is sent.', 'semiauto-invoicing' ) . '</p>';
				self::render_form(
					$order,
					array(
						'send'   => __( 'Send reminder', 'semiauto-invoicing' ),
						'posted' => __( 'I give it to the customer myself', 'semiauto-invoicing' ),
					),
					$email
				);
			} elseif ( OG_PSR_Reminders::can_repeat( $document ) ) {
				self::render_form( $order, array( 'repeat' => __( 'Send again', 'semiauto-invoicing' ) ), $email, $document );
			} elseif ( ! $is_new ) {
				$is_next = $order && ! $refusal && $state['is_open'];
				echo '<p class="ogpsr-ws-note">' . esc_html( $is_next ? __( 'The time to pay is over.', 'semiauto-invoicing' ) : __( 'There is nothing to send.', 'semiauto-invoicing' ) );
				if ( $is_next ) {
					echo ' <a href="' . esc_url( self::get_url( array( 'order' => $order->get_id() ) ) ) . '">' . esc_html__( 'Check the next reminder', 'semiauto-invoicing' ) . '</a>';
				}
				echo '</p>';
			}
			echo '<a class="button ogpsr-ws-wide" href="' . esc_url( OG_PSR_Sales_Document_Files::get_shop_url( $document, true ) ) . '">' . esc_html__( 'Download PDF', 'semiauto-invoicing' ) . '</a>';
			OG_PSR_Workspace_Page::close_card();
			if ( $order ) {
				self::render_cards( $order, array() );
			}
			OG_PSR_Sales_Document_Page::render_history( $document );
			echo '</div></div>';
		}

		/**
		 * What the shop should know before it reminds a customer.
		 *
		 * @param WC_Order $order Order.
		 */
		private static function render_warnings( WC_Order $order ) {
			if ( '' === OG_PSR_Reminders::get_claim( $order )['key'] && '' === (string) $order->get_meta( '_ogpsr_a4_sent' ) ) {
				OG_PSR_Sales_Document_Page::render_notice( 'warning', __( 'The plugin has not sent the invoice to this customer yet. Make sure the customer has it.', 'semiauto-invoicing' ) );
			}
			if ( OG_PSR_Reminders::has_pending_payment( $order ) ) {
				/* translators: %s: payment method */
				OG_PSR_Sales_Document_Page::render_notice( 'warning', sprintf( __( 'A payment by %s has already begun for this order. Check it there first, so that nobody pays twice.', 'semiauto-invoicing' ), $order->get_payment_method_title() ), $order->get_edit_order_url(), __( 'Open order', 'semiauto-invoicing' ) );
			}
		}

		/**
		 * Reminders of the order so far, and cards of others.
		 *
		 * @param WC_Order                $order Order.
		 * @param OG_PSR_Sales_Document[] $given Reminders the customer got.
		 */
		private static function render_cards( WC_Order $order, array $given ) {
			if ( $given ) {
				OG_PSR_Workspace_Page::open_card( __( 'Reminders so far', 'semiauto-invoicing' ), 'dashicons-backup' );
				foreach ( $given as $document ) {
					OG_PSR_Workspace_Page::render_item(
						array(
							'icon'   => 'dashicons-bell',
							'title'  => OG_PSR_Type_Reminder::get_title( $document->get_content()['level'] ?? 1 ) . ' ' . $document->get_number(),
							/* translators: %s: date */
							'detail' => sprintf( __( 'Time to pay until %s', 'semiauto-invoicing' ), OG_PSR_Reminders::format_day( OG_PSR_Reminders::get_last_day( $document ) ) ),
							'url'    => self::get_url( array( 'document' => $document->get_id() ) ),
							'button' => __( 'View', 'semiauto-invoicing' ),
						)
					);
				}
				OG_PSR_Workspace_Page::close_card();
			}
			/**
			 * Fires beside a reminder, for further cards about the order.
			 *
			 * @param WC_Order $order Order.
			 */
			do_action( 'ogpsr_reminder_cards', $order );
		}

		/**
		 * Address and buttons.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param array<string, string>      $buttons  Text by what it does; the first one is the main one.
		 * @param string                     $email    Address of the customer.
		 * @param OG_PSR_Sales_Document|null $document Reminder that is sent again.
		 */
		private static function render_form( WC_Order $order, array $buttons, $email, $document = null ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '"><input type="hidden" name="order" value="' . esc_attr( (string) $order->get_id() ) . '"><input type="hidden" name="document" value="' . esc_attr( (string) ( $document ? $document->get_id() : 0 ) ) . '">';
			wp_nonce_field( self::ACTION . '_' . $order->get_id() );
			OG_PSR_Sales_Document_Page::render_address( $email );
			$is_first = true;
			foreach ( $buttons as $id => $text ) {
				echo '<button type="submit" name="do" value="' . esc_attr( $id ) . '" class="button ogpsr-ws-wide' . ( $is_first ? ' button-primary' : '' ) . '"' . ( $is_first ? '' : ' formnovalidate' ) . '>' . esc_html( $text ) . '</button>';
				$is_first = false;
			}
			echo '</form>';
		}

		/**
		 * Carries out what the shop chose.
		 */
		public static function take() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- The order ID is part of the nonce action, verified next.
			$order_id = isset( $_POST['order'] ) && is_scalar( $_POST['order'] ) ? absint( wp_unslash( $_POST['order'] ) ) : 0;
			// phpcs:enable
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'semiauto-invoicing' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( self::ACTION . '_' . $order_id );
			$how  = isset( $_POST['do'] ) && is_string( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
			$to   = isset( $_POST['to'] ) && is_string( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
			$back = self::get_url( array( 'order' => $order_id ) );
			if ( in_array( $how, array( 'send', 'repeat' ), true ) && ! is_email( $to ) ) {
				self::finish( $back, 'error', __( 'Enter a valid e-mail address.', 'semiauto-invoicing' ) );
			}
			if ( 'repeat' === $how ) {
				$document = OG_PSR_Sales_Document_Store::get( isset( $_POST['document'] ) && is_scalar( $_POST['document'] ) ? absint( wp_unslash( $_POST['document'] ) ) : 0 );
				$is_valid = $document && OG_PSR_Type_Reminder::ID === $document->get_type() && $document->get_order_id() === $order_id && OG_PSR_Reminders::can_repeat( $document );
				$result   = $is_valid ? OG_PSR_Sales_Document_Mailer::send( $document, $to ) : new WP_Error( 'ogpsr_no_repeat', __( 'This reminder can no longer be sent. The order changed, or the time to pay is over.', 'semiauto-invoicing' ) );
			} elseif ( in_array( $how, array( 'send', 'create', 'posted' ), true ) ) {
				$result = OG_PSR_Reminders::deliver( $order_id, $how, $to );
			} else {
				$result = new WP_Error( 'ogpsr_no_choice', __( 'Please choose what you want to do.', 'semiauto-invoicing' ) );
			}
			if ( is_wp_error( $result ) ) {
				self::finish( $back, 'error', $result->get_error_message() );
			}
			$texts = array(
				/* translators: %s: document number */
				'create' => __( '%s is ready. It has not been sent yet.', 'semiauto-invoicing' ),
				/* translators: %s: document number */
				'posted' => __( '%s counts as given to the customer. Download the PDF to print it.', 'semiauto-invoicing' ),
				/* translators: 1: document number, 2: e-mail address */
				'send'   => __( '%1$s was sent to %2$s.', 'semiauto-invoicing' ),
			);
			self::finish( self::get_url( array( 'document' => $result->get_id() ) ), 'success', sprintf( $texts[ $how ] ?? $texts['send'], $result->get_number(), $to ) );
		}

		/**
		 * Keeps the result for the next page, where OG_PSR_Workspace_Requests shows it once, and opens it.
		 *
		 * @param string $url  Address.
		 * @param string $tone success or error.
		 * @param string $text Text.
		 */
		public static function finish( $url, $tone, $text ) {
			set_transient(
				'ogpsr_sales_message_' . get_current_user_id(),
				array(
					'tone' => $tone,
					'text' => $text,
				),
				5 * MINUTE_IN_SECONDS
			);
			wp_safe_redirect( $url );
			exit;
		}

		/**
		 * The document type.
		 *
		 * @return OG_PSR_Type_Reminder
		 */
		private static function get_type() {
			return OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Reminder::ID );
		}
	}
}
