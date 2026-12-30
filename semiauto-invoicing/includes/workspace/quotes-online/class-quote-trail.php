<?php
/**
 * What the customer and the shop wrote and decided about a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Trail' ) ) {
	/**
	 * Kept on the order, so it stays with the quote and with the order it becomes. Every entry names the version of the quote
	 * it is about. The entries of all kinds are read, exported and erased here, whoever wrote them.
	 */
	class OG_PSR_Quote_Trail {

		const META = '_ogpsr_quote_trail';

		const COMMENT  = 'comment';
		const CHANGE   = 'change';
		const ACCEPTED = 'accepted';
		const DECLINED = 'declined';
		const REPLY    = 'reply';
		const SEEN     = 'seen';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'woocommerce_privacy_remove_order_personal_data', array( __CLASS__, 'erase' ) );
			add_filter( 'woocommerce_privacy_export_order_personal_data', array( __CLASS__, 'export' ), 10, 2 );
		}

		/**
		 * All entries, the oldest first.
		 *
		 * @param WC_Order $order Order.
		 * @return array[] Each with kind, time, name, text, document, number, terms and user.
		 */
		public static function get( WC_Order $order ) {
			$trail = $order->get_meta( self::META );
			return is_array( $trail ) ? array_values( array_filter( $trail, 'is_array' ) ) : array();
		}

		/**
		 * Entries the customer sees.
		 *
		 * @param WC_Order $order Order.
		 * @return array[]
		 */
		public static function get_public( WC_Order $order ) {
			return array_values(
				array_filter(
					self::get( $order ),
					static function ( $entry ) {
						return self::SEEN !== $entry['kind'];
					}
				)
			);
		}

		/**
		 * Adds an entry. Call it with the lock of the quote.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param string                     $kind     Kind.
		 * @param string                     $name     Name the customer entered.
		 * @param string                     $text     Text.
		 * @param OG_PSR_Sales_Document|null $document Version of the quote.
		 * @param string                     $terms    Terms the customer accepted.
		 */
		public static function add( WC_Order $order, $kind, $name, $text, $document, $terms = '' ) {
			$trail   = self::get( $order );
			$trail[] = array(
				'kind'     => $kind,
				'time'     => time(),
				'name'     => $name,
				'text'     => $text,
				'document' => $document ? $document->get_id() : 0,
				'number'   => $document ? $document->get_number() : '',
				'terms'    => $terms,
				'user'     => in_array( $kind, array( self::REPLY, self::SEEN ), true ) ? get_current_user_id() : 0,
			);
			$order->update_meta_data( self::META, $trail );
			$order->save_meta_data();
		}

		/**
		 * Acceptance of a version.
		 *
		 * @param WC_Order $order       Order.
		 * @param int      $document_id Version, 0 for the last acceptance of any version.
		 * @return array|null
		 */
		public static function get_acceptance( WC_Order $order, $document_id = 0 ) {
			foreach ( array_reverse( self::get( $order ) ) as $entry ) {
				if ( self::ACCEPTED === $entry['kind'] && ( 0 === $document_id || (int) $entry['document'] === $document_id ) ) {
					return $entry;
				}
			}
			return null;
		}

		/**
		 * Last message of the customer the shop has not answered. A reply answers it, and so does a new version of the quote.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Current version.
		 * @return array|null
		 */
		public static function get_unanswered( WC_Order $order, $document ) {
			$trail = self::get( $order );
			$last  = end( $trail );
			if ( ! $last || ! in_array( $last['kind'], array( self::COMMENT, self::CHANGE ), true ) ) {
				return null;
			}
			$is_new = $document && $document->get_id() !== (int) $last['document'] && $document->get_time() >= (int) $last['time'];
			return $is_new ? null : $last;
		}

		/**
		 * Name of an entry.
		 *
		 * @param array $entry Entry.
		 * @return string
		 */
		public static function get_title( array $entry ) {
			$names = array(
				self::COMMENT  => __( 'Comment', 'semiauto-invoicing' ),
				self::CHANGE   => __( 'Change requested', 'semiauto-invoicing' ),
				self::ACCEPTED => __( 'Accepted', 'semiauto-invoicing' ),
				self::DECLINED => __( 'Declined', 'semiauto-invoicing' ),
				self::REPLY    => __( 'Answer of the shop', 'semiauto-invoicing' ),
				self::SEEN     => __( 'Done without an answer', 'semiauto-invoicing' ),
			);
			return $names[ $entry['kind'] ] ?? '';
		}

		/**
		 * Date and time of an entry.
		 *
		 * @param array $entry Entry.
		 * @return string
		 */
		public static function get_when( array $entry ) {
			return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] );
		}

		/**
		 * Removes names and texts when WooCommerce erases an order. That a version was accepted, and when, stays: it belongs to
		 * the order.
		 *
		 * @param WC_Order $order Order.
		 */
		public static function erase( $order ) {
			if ( ! $order instanceof WC_Order || ! $order->meta_exists( self::META ) ) {
				return;
			}
			$trail = self::get( $order );
			foreach ( $trail as $index => $entry ) {
				$trail[ $index ]['name'] = '';
				$trail[ $index ]['text'] = '';
			}
			$order->update_meta_data( self::META, $trail );
			$order->delete_meta_data( OG_PSR_Quote_Link::META );
			$order->save_meta_data();
		}

		/**
		 * Adds the entries to the export of an order.
		 *
		 * @param array    $data  Data.
		 * @param WC_Order $order Order.
		 * @return array
		 */
		public static function export( $data, $order ) {
			$data = (array) $data;
			foreach ( $order instanceof WC_Order ? self::get( $order ) : array() as $entry ) {
				$data[] = array(
					'name'  => trim( __( 'Quote', 'semiauto-invoicing' ) . ' ' . $entry['number'] ) . ': ' . self::get_title( $entry ),
					'value' => implode( ', ', array_filter( array( self::get_when( $entry ), $entry['name'], $entry['text'] ), 'strlen' ) ),
				);
			}
			return $data;
		}
	}
}
