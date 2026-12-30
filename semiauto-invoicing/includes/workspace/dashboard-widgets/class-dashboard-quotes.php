<?php
/**
 * Dashboard widget: quotes.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Dashboard_Quotes' ) ) {
	/**
	 * Quotes that wait for an answer now, those answered or ended in the period, and what the shop has to do.
	 */
	class OG_PSR_Dashboard_Quotes extends OG_PSR_Dashboard_Widget {

		/**
		 * ID.
		 *
		 * @return string
		 */
		public function get_id() {
			return 'quotes';
		}

		/**
		 * Title.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'SemiAuto Invoicing: Quotes', 'semiauto-invoicing' );
		}

		/**
		 * Counts the quotes by their state, the same state as in the list of quotes.
		 *
		 * @param int $from Start of the period.
		 * @return array
		 */
		public function count( $from ) {
			$data = array_fill_keys( array( 'waiting', 'accepted', 'declined', 'expired', 'answered', 'soon', 'unsent' ), OG_PSR_Dashboard_Figures::get_empty() );

			list( $open, $has_more ) = OG_PSR_Dashboard_Figures::find(
				array(
					'type'       => 'shop_order',
					'status'     => array( 'wc-pending' ),
					'meta_key'   => OG_PSR_Quotes::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Stored figures, loaded after the page.
					'meta_value' => OG_PSR_Quotes::OPEN, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Stored figures, loaded after the page.
				)
			);
			foreach ( $open as $id ) {
				$order = wc_get_order( $id );
				if ( $order instanceof WC_Order ) {
					foreach ( self::get_open_kinds( $order, $from ) as $kind ) {
						OG_PSR_Dashboard_Figures::add( $data[ $kind ], (float) $order->get_total(), $order->get_currency() );
					}
				}
			}

			list( $done, $has_more_done ) = OG_PSR_Dashboard_Figures::find(
				array(
					'type'          => 'shop_order',
					'status'        => array_keys( wc_get_order_statuses() ),
					'date_modified' => '>=' . $from, // An answer is saved with the order.
					'meta_key'      => OG_PSR_Quotes::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Stored figures, loaded after the page.
					'meta_value'    => array( OG_PSR_Quotes::ORDERED, OG_PSR_Quotes::DECLINED ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Stored figures, loaded after the page.
					'meta_compare'  => 'IN',
				)
			);
			foreach ( $done as $id ) {
				$order = wc_get_order( $id );
				if ( $order instanceof WC_Order && self::get_answer_time( $order ) >= $from ) {
					$kind = OG_PSR_Quotes::DECLINED === OG_PSR_Quotes::get_mark( $order ) ? 'declined' : 'accepted';
					OG_PSR_Dashboard_Figures::add( $data[ $kind ], (float) $order->get_total(), $order->get_currency() );
				}
			}
			$data['limited'] = $has_more || $has_more_done;
			return $data;
		}

		/**
		 * What a quote that is not an order yet counts for.
		 *
		 * @param WC_Order $order Order.
		 * @param int      $from  Start of the period.
		 * @return string[]
		 */
		private static function get_open_kinds( WC_Order $order, $from ) {
			$document = OG_PSR_Type_Quote::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order->get_id() ) );
			$state    = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID )->get_state( $order, $document );
			if ( 'accepted' === $state['id'] ) {
				return self::get_answer_time( $order ) >= $from ? array( 'accepted', 'answered' ) : array( 'answered' );
			}
			if ( 'answered' === ( $state['group'] ?? '' ) ) {
				return array( 'answered' );
			}
			switch ( $state['id'] ) {
				case 'expired':
					return OG_PSR_Quotes::get_data( $order )['valid'] >= wp_date( 'Y-m-d', $from ) ? array( 'expired' ) : array();
				case 'soon':
					return array( 'waiting', 'soon' );
				case 'sent':
					return array( 'waiting' );
				default:
					return array( 'unsent' );
			}
		}

		/**
		 * When a quote was answered: by the customer online, else when the shop noted it.
		 *
		 * @param WC_Order $order Order.
		 * @return int Time.
		 */
		private static function get_answer_time( WC_Order $order ) {
			if ( class_exists( 'OG_PSR_Quote_Trail' ) ) {
				$kind = OG_PSR_Quotes::DECLINED === OG_PSR_Quotes::get_mark( $order ) ? OG_PSR_Quote_Trail::DECLINED : OG_PSR_Quote_Trail::ACCEPTED;
				foreach ( array_reverse( OG_PSR_Quote_Trail::get( $order ) ) as $entry ) {
					if ( $kind === $entry['kind'] ) {
						return (int) $entry['time'];
					}
				}
			}
			$document = OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order->get_id() );
			foreach ( $document ? array_reverse( $document->get_history() ) : array() as $event ) {
				if ( 'note' === ( $event['event'] ?? '' ) ) {
					return (int) ( $event['time'] ?? 0 );
				}
			}
			$date = $order->get_date_created();
			return $date ? $date->getTimestamp() : 0;
		}

		/**
		 * Draws the content.
		 *
		 * @param array $data Figures.
		 * @param int   $days Days of the period.
		 */
		public function render( array $data, $days ) {
			$tile = static function ( $kind, $label, $state, $detail ) use ( $data ) {
				$sums = OG_PSR_Dashboard_Figures::format_sums( $data[ $kind ]['sums'] );
				return array(
					'label'   => $label,
					'number'  => $data[ $kind ]['count'],
					'detail'  => esc_html( $detail ) . ( '' !== $sums ? '<br>' . $sums : '' ),
					'url'     => OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, OG_PSR_Section_Quotes::LIST, array( 'state' => $state ) ),
					'limited' => $data['limited'],
				);
			};
			$period = self::get_period_label( $days );
			self::render_tiles(
				array(
					$tile( 'waiting', __( 'Sent', 'semiauto-invoicing' ), 'open', __( 'waiting for an answer now', 'semiauto-invoicing' ) ),
					$tile( 'accepted', __( 'Accepted', 'semiauto-invoicing' ), 'ordered', $period ),
					$tile( 'declined', __( 'Declined', 'semiauto-invoicing' ), 'declined', $period ),
					$tile( 'expired', __( 'Expired', 'semiauto-invoicing' ), 'expired', $period ),
				)
			);

			$rows = array();
			if ( class_exists( 'OG_PSR_Request_Store' ) && class_exists( 'OG_PSR_Request_Admin' ) ) {
				$rows[] = array(
					'icon'  => 'dashicons-email',
					'text'  => __( 'New quote requests', 'semiauto-invoicing' ),
					'url'   => OG_PSR_Request_Admin::get_url(),
					'value' => (int) ( OG_PSR_Request_Store::count()[ OG_PSR_Request_Store::FRESH ] ?? 0 ),
				);
			}
			$rows[] = array(
				'icon'  => 'dashicons-format-chat',
				'text'  => __( 'Customer answered, your turn', 'semiauto-invoicing' ),
				'url'   => OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, OG_PSR_Section_Quotes::LIST, array( 'state' => 'answered' ) ),
				'value' => $data['answered']['count'],
			);
			$rows[] = array(
				'icon'  => 'dashicons-clock',
				'text'  => __( 'Ends soon, follow up', 'semiauto-invoicing' ),
				'url'   => OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, OG_PSR_Section_Quotes::LIST, array( 'state' => 'open' ) ),
				'value' => $data['soon']['count'],
			);
			$rows[] = array(
				'icon'  => 'dashicons-edit',
				'text'  => __( 'Not sent yet', 'semiauto-invoicing' ),
				'url'   => OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, OG_PSR_Section_Quotes::LIST ),
				'value' => $data['unsent']['count'],
			);
			$rows   = array_values(
				array_filter(
					$rows,
					static function ( $row ) {
						return $row['value'] > 0;
					}
				)
			);
			self::render_rows( __( 'To do', 'semiauto-invoicing' ), $rows );
		}

		/**
		 * Links below the content.
		 *
		 * @return array<string, string>
		 */
		public function get_links() {
			return array(
				OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID ) => __( 'All quotes', 'semiauto-invoicing' ),
				OG_PSR_Quote_Requests::get_editor_url()   => __( 'New quote', 'semiauto-invoicing' ),
			);
		}
	}
}
