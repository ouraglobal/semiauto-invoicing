<?php
/**
 * Section "Quotes".
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Section_Quotes' ) ) {
	/**
	 * All quotes with their next step, the form for a new one, and the settings.
	 */
	class OG_PSR_Section_Quotes extends OG_PSR_Workspace_Section {

		const ID   = 'quotes';
		const LIST = 'quotes';

		/**
		 * Newest quotes that are listed.
		 */
		const LIMIT = 500;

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
			return __( 'Quotes', 'semiauto-invoicing' );
		}

		/**
		 * Description.
		 *
		 * @return string
		 */
		public function get_description() {
			return __( 'Offer a price first. Turn it into an order when the customer agrees.', 'semiauto-invoicing' );
		}

		/**
		 * Tabs.
		 *
		 * @return array<string, array>
		 */
		protected function get_own_tabs() {
			return array(
				self::LIST => array(
					'label'  => __( 'All quotes', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-edit-page',
					'render' => array( $this, 'render_quotes' ),
				),
				'edit'     => array(
					'label'  => __( 'New quote', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-plus-alt2',
					'render' => array( $this, 'render_editor' ),
				),
				'settings' => array(
					'label'  => __( 'Settings', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-admin-generic',
					'render' => array( $this, 'render_settings' ),
				),
			);
		}

		/**
		 * Page of a quote.
		 *
		 * @param int $order_id    Order ID.
		 * @param int $document_id An earlier version, 0 for the current one.
		 * @return string
		 */
		public static function get_quote_url( $order_id, $document_id = 0 ) {
			return OG_PSR_Workspace_Page::get_url( self::ID, self::LIST, array( 'order' => (int) $order_id ) + ( $document_id > 0 ? array( 'document' => (int) $document_id ) : array() ) );
		}

		/**
		 * Settings tab.
		 */
		public function render_settings() {
			OG_PSR_Workspace_Requests::render_message();
			OG_PSR_Workspace_Settings::render( self::get_type() );
		}

		/**
		 * Form for a new quote, a saved one, or a copy.
		 */
		public function render_editor() {
			OG_PSR_Workspace_Requests::render_message();
			$order_id = OG_PSR_Sales_Document_Page::get_query_id( 'order' );
			$copy_id  = OG_PSR_Sales_Document_Page::get_query_id( 'copy' );
			$order    = $order_id > 0 ? wc_get_order( $order_id ) : null;
			$again    = isset( $_GET['again'] ) ? OG_PSR_Quote_Requests::take_input() : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows what this user typed.
			if ( $order_id > 0 && ! OG_PSR_Quote_Form::is_editable( $order ) ) {
				$is_quote = $order instanceof WC_Order && OG_PSR_Quotes::is_quote( $order );
				if ( $is_quote ) {
					OG_PSR_Sales_Document_Page::render_notice( 'warning', __( 'This quote was changed on the order screen of WooCommerce, so please change it there. Afterwards you create the new version here.', 'semiauto-invoicing' ), $order->get_edit_order_url(), __( 'Open the order screen', 'semiauto-invoicing' ) );
				} else {
					OG_PSR_Sales_Document_Page::render_notice( 'warning', __( 'This quote does not exist or is already an order.', 'semiauto-invoicing' ) );
				}
				echo '<p><a class="button" href="' . esc_url( $is_quote ? self::get_quote_url( $order_id ) : OG_PSR_Workspace_Page::get_url( self::ID ) ) . '">' . esc_html( $is_quote ? __( 'Back to the quote', 'semiauto-invoicing' ) : __( 'All quotes', 'semiauto-invoicing' ) ) . '</a></p>';
				return;
			}
			if ( $again && (int) $again['order'] === $order_id ) {
				$form = $again;
			} elseif ( $order ) {
				$form = OG_PSR_Quote_Form::read( $order );
			} else {
				$copy = $copy_id > 0 ? wc_get_order( $copy_id ) : null;
				$form = $copy instanceof WC_Order && '' !== OG_PSR_Quotes::get_mark( $copy ) ? OG_PSR_Quote_Form::copy( $copy ) : OG_PSR_Quote_Form::get_blank();
			}
			OG_PSR_Quote_Editor::render( $form, $order );
		}

		/**
		 * List of all quotes, or one of them.
		 */
		public function render_quotes() {
			OG_PSR_Workspace_Requests::render_message();
			$order_id = OG_PSR_Sales_Document_Page::get_query_id( 'order' );
			if ( $order_id > 0 ) {
				$order = wc_get_order( $order_id );
				if ( $order instanceof WC_Order && '' !== OG_PSR_Quotes::get_mark( $order ) ) {
					$this->render_quote( $order );
					return;
				}
				OG_PSR_Sales_Document_Page::render_notice( 'error', __( 'This quote does not exist.', 'semiauto-invoicing' ) );
			}
			$groups = array(
				'all'      => __( 'All', 'semiauto-invoicing' ),
				'draft'    => __( 'Drafts', 'semiauto-invoicing' ),
				'open'     => __( 'Open', 'semiauto-invoicing' ),
				'expired'  => __( 'Expired', 'semiauto-invoicing' ),
				'ordered'  => __( 'Ordered', 'semiauto-invoicing' ),
				'declined' => __( 'Declined', 'semiauto-invoicing' ),
			);
			/**
			 * Filters the groups above the list of quotes. A state belongs to a group through its "group".
			 *
			 * @param array<string, string> $groups Group ID => name.
			 */
			$groups = (array) apply_filters( 'ogpsr_quote_groups', $groups );
			$filter = OG_PSR_Workspace_Table::get_filter();
			$state  = isset( $_GET['state'] ) && is_string( $_GET['state'] ) ? sanitize_key( wp_unslash( $_GET['state'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
			$state  = isset( $groups[ $state ] ) ? $state : 'all';
			$quotes = $this->get_quotes( $filter );
			$counts = array_fill_keys( array_keys( $groups ), 0 );
			foreach ( $quotes as $quote ) {
				++$counts['all'];
				++$counts[ $quote['group'] ];
			}
			$shown = array_values(
				array_filter(
					$quotes,
					static function ( $quote ) use ( $state ) {
						return 'all' === $state || $quote['group'] === $state;
					}
				)
			);
			$total = count( $shown );

			OG_PSR_Workspace_Page::open_card( __( 'Quotes', 'semiauto-invoicing' ), self::get_type()->get_icon() );
			echo '<div class="ogpsr-ws-toolbar"><a class="button button-primary" href="' . esc_url( OG_PSR_Quote_Requests::get_editor_url() ) . '">' . esc_html__( 'New quote', 'semiauto-invoicing' ) . '</a></div>';
			if ( $quotes || $filter ) {
				$links = array();
				foreach ( $groups as $id => $label ) {
					$links[ $id ] = array(
						'label' => $label,
						'count' => $counts[ $id ],
						'url'   => OG_PSR_Workspace_Page::get_url( self::ID, self::LIST, $filter + array( 'state' => $id ) ),
					);
				}
				OG_PSR_Workspace_Table::render_filters( $links, $state );
				echo '<div class="ogpsr-quote-search">';
				/* translators: %s: number of quotes */
				OG_PSR_Workspace_Table::render_search( self::ID, self::LIST, __( 'Number, order or customer', 'semiauto-invoicing' ), sprintf( _n( '%s quote', '%s quotes', $total, 'semiauto-invoicing' ), number_format_i18n( $total ) ) );
				echo '</div>';
			}
			if ( $total > 0 ) {
				$rows = array_slice( $shown, ( OG_PSR_Workspace_Table::get_page_number( $total ) - 1 ) * OG_PSR_Workspace_Table::PER_PAGE, OG_PSR_Workspace_Table::PER_PAGE );
				OG_PSR_Workspace_Table::render(
					self::get_columns(),
					array_map( array( $this, 'get_row' ), $rows ),
					$total,
					OG_PSR_Workspace_Page::get_url( self::ID, self::LIST, $filter + array( 'state' => $state ) )
				);
			} else {
				OG_PSR_Workspace_Page::render_empty( self::get_type()->get_icon(), $quotes || $filter ? __( 'Nothing found. Try another word, period or state.', 'semiauto-invoicing' ) : __( 'No quotes yet. Offer a customer your products or services at a price.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Columns of the list.
		 *
		 * @return array<string, string>
		 */
		private static function get_columns() {
			/**
			 * Filters the columns of the list of quotes; the filter "ogpsr_quote_row" fills them.
			 *
			 * @param array<string, string> $columns Column ID => name.
			 */
			return (array) apply_filters(
				'ogpsr_quote_columns',
				array(
					'number'   => __( 'Number', 'semiauto-invoicing' ),
					'customer' => __( 'Customer', 'semiauto-invoicing' ),
					'valid'    => __( 'Valid until', 'semiauto-invoicing' ),
					'amount'   => __( 'Total', 'semiauto-invoicing' ),
					'status'   => __( 'Status', 'semiauto-invoicing' ),
					'next'     => __( 'Next step', 'semiauto-invoicing' ),
				)
			);
		}

		/**
		 * Newest quotes with their state.
		 *
		 * @param array $filter Search and period.
		 * @return array[] Each with order, document, state and group.
		 */
		private function get_quotes( array $filter ) {
			$ids = OG_PSR_Quotes::find( array( 'limit' => self::LIMIT ) );
			if ( ! $ids ) {
				return array();
			}
			$documents = array();
			foreach ( OG_PSR_Sales_Document_Store::find(
				array(
					'type'  => OG_PSR_Type_Quote::ID,
					'limit' => 2 * self::LIMIT,
				)
			)['items'] as $document ) {
				if ( OG_PSR_Sales_Document::STATUS_REPLACED !== $document->get_status() && ! isset( $documents[ $document->get_order_id() ] ) ) {
					$documents[ $document->get_order_id() ] = $document;
				}
			}
			$range  = OG_PSR_Workspace_Table::get_period_range();
			$search = mb_strtolower( ltrim( $filter['search'] ?? '', '#' ) );
			$quotes = array();
			foreach ( $ids as $id ) {
				$order = wc_get_order( $id );
				if ( ! $order instanceof WC_Order ) {
					continue;
				}
				$document = OG_PSR_Type_Quote::refresh( $documents[ $id ] ?? null );
				$created  = $order->get_date_created();
				$created  = $created ? gmdate( 'Y-m-d H:i:s', $created->getTimestamp() ) : '';
				if ( null !== $range && ( $created < $range[0] || $created >= $range[1] ) ) {
					continue;
				}
				$text = implode( ' ', array( $document ? $document->get_number() : '', $order->get_order_number(), $order->get_formatted_billing_full_name(), $order->get_billing_company(), $order->get_billing_email() ) );
				if ( '' !== $search && false === mb_strpos( mb_strtolower( $text ), $search ) ) {
					continue;
				}
				$state    = self::get_type()->get_state( $order, $document );
				$quotes[] = array(
					'order'    => $order,
					'document' => $document,
					'state'    => $state,
					'group'    => $state['group'] ?? ( in_array( $state['id'], array( 'draft', 'expired', 'ordered', 'declined' ), true ) ? $state['id'] : 'open' ),
				);
			}
			return $quotes;
		}

		/**
		 * Row of the list.
		 *
		 * @param array $quote Quote.
		 * @return array<string, string> Safe HTML.
		 */
		private function get_row( array $quote ) {
			$order = $quote['order'];
			$state = $quote['state'];
			/* translators: %s: order number */
			$name  = $quote['document'] ? $quote['document']->get_number() : sprintf( __( 'Draft #%s', 'semiauto-invoicing' ), $order->get_order_number() );
			$valid = date_create_immutable( OG_PSR_Quotes::get_data( $order )['valid'] . ' 12:00:00', wp_timezone() );
			$url   = in_array( $state['id'], array( 'draft', 'expired' ), true ) && OG_PSR_Quote_Form::is_editable( $order ) ? OG_PSR_Quote_Requests::get_editor_url( $order->get_id() ) : self::get_quote_url( $order->get_id() );
			$row   = array(
				'number'   => '<a href="' . esc_url( self::get_quote_url( $order->get_id() ) ) . '">' . esc_html( $name ) . '</a>',
				'customer' => esc_html( OG_PSR_Section_Overview::get_customer( $order ) ),
				'valid'    => esc_html( $valid ? wp_date( get_option( 'date_format' ), $valid->getTimestamp() ) : '' ),
				'amount'   => OG_PSR_Section_Overview::format_price( (float) $order->get_total(), $order->get_currency() ),
				'status'   => OG_PSR_Workspace_Page::get_badge( $state['tone'], $state['text'] ),
				/* translators: 1: action, 2: document number */
				'next'     => '<a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( '%1$s: %2$s', 'semiauto-invoicing' ), $state['next'], $name ) ) . '">' . esc_html( $state['next'] ) . '</a>',
			);
			/**
			 * Filters a row of the list of quotes.
			 *
			 * @param array<string, string> $row   Column ID => safe HTML.
			 * @param WC_Order              $order Order.
			 */
			return (array) apply_filters( 'ogpsr_quote_row', $row, $order );
		}

		/**
		 * One quote.
		 *
		 * @param WC_Order $order Order.
		 */
		private function render_quote( WC_Order $order ) {
			$type     = self::get_type();
			$current  = OG_PSR_Type_Quote::refresh( OG_PSR_Sales_Document_Store::get_current( $type->get_id(), $order->get_id() ) );
			$earlier  = OG_PSR_Sales_Document_Store::get( OG_PSR_Sales_Document_Page::get_query_id( 'document' ) );
			$is_old   = $earlier && $earlier->get_order_id() === $order->get_id() && $type->get_id() === $earlier->get_type() && ( ! $current || $earlier->get_id() !== $current->get_id() );
			$document = $is_old ? $earlier : $current;
			$state    = $type->get_state( $order, $current );
			$badge    = $is_old ? array( 'neutral', __( 'Replaced', 'semiauto-invoicing' ) ) : array( $state['tone'], $state['text'] );
			/* translators: %s: order number */
			$name = $document ? $type->get_label() . ' ' . $document->get_number() : sprintf( __( 'Draft #%s', 'semiauto-invoicing' ), $order->get_order_number() );

			echo '<div class="ogpsr-ws-title"><div><h2>' . esc_html( $name ) . ' ' . wp_kses_post( OG_PSR_Workspace_Page::get_badge( $badge[0], $badge[1] ) ) . '</h2><p>' . esc_html( OG_PSR_Section_Overview::get_customer( $order ) ) . '</p></div>';
			echo '<a href="' . esc_url( OG_PSR_Workspace_Page::get_url( self::ID ) ) . '">' . esc_html__( 'All quotes', 'semiauto-invoicing' ) . '</a></div>';
			if ( $is_old ) {
				OG_PSR_Sales_Document_Page::render_notice( 'warning', __( 'This is an earlier version. It is not valid any more.', 'semiauto-invoicing' ), self::get_quote_url( $order->get_id() ), __( 'Open the current version', 'semiauto-invoicing' ) );
			} elseif ( 'changed' === $state['id'] ) {
				OG_PSR_Sales_Document_Page::render_notice( 'warning', __( 'The quote was changed after this document was made. Create the new version before you send it.', 'semiauto-invoicing' ) );
			} elseif ( 'expired' === $state['id'] ) {
				OG_PSR_Sales_Document_Page::render_notice( 'warning', __( 'The last day of this quote is over. Extend it, or turn it into an order if you still agree to the price.', 'semiauto-invoicing' ) );
			}
			if ( ! $is_old ) {
				/**
				 * Fires below the title of a quote, for notices.
				 *
				 * @param WC_Order                   $order    Order.
				 * @param OG_PSR_Sales_Document|null $document Quote.
				 * @param array                      $state    State.
				 */
				do_action( 'ogpsr_quote_notices', $order, $document, $state );
			}
			if ( $document && 'ordered' === $state['id'] ) {
				OG_PSR_Sales_Document_Page::render_chain( $document, $order );
			}
			echo '<div class="ogpsr-ws-cols"><div>';
			$has_preview = null === $type->get_refusal( new OG_PSR_Order_Source( $order ) );
			if ( ! $is_old && in_array( $state['id'], array( 'draft', 'changed' ), true ) && $has_preview ) {
				OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_preview_url( $type->get_id(), $order->get_id() ), __( 'Preview', 'semiauto-invoicing' ) );
			} elseif ( $document ) {
				OG_PSR_Sales_Document_Page::render_paper( OG_PSR_Sales_Document_Files::get_shop_url( $document ), $name );
			} else {
				OG_PSR_Workspace_Page::render_empty( $type->get_icon(), __( 'There is no PDF of this quote yet.', 'semiauto-invoicing' ) );
			}
			echo '</div><div>';
			if ( $is_old ) {
				self::render_download( $document );
			} else {
				/**
				 * Fires above and below the buttons of a quote, for further cards.
				 *
				 * @param WC_Order                   $order    Order.
				 * @param OG_PSR_Sales_Document|null $document Quote.
				 * @param array                      $state    State.
				 * @param string                     $place    "above" or "below".
				 */
				do_action( 'ogpsr_quote_cards', $order, $document, $state, 'above' );
				$this->render_actions( $order, $document, $state['id'], ! empty( $state['settled'] ) );
				/** This action is documented above. */
				do_action( 'ogpsr_quote_cards', $order, $document, $state, 'below' );
			}
			if ( $document ) {
				OG_PSR_Sales_Document_Page::render_history( $document );
			}
			echo '</div></div>';
		}

		/**
		 * What can be done with a quote.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Quote.
		 * @param string                     $state    State ID.
		 * @param bool                       $settled  Whether only the shop's decision is missing.
		 */
		private function render_actions( WC_Order $order, $document, $state, $settled ) {
			$type = self::get_type();
			if ( 'ordered' === $state ) {
				OG_PSR_Workspace_Page::open_card( __( 'Next step', 'semiauto-invoicing' ), 'dashicons-yes-alt' );
				/* translators: %s: order number */
				echo '<p class="ogpsr-ws-note">' . esc_html( sprintf( __( 'This quote became order #%s.', 'semiauto-invoicing' ), $order->get_order_number() ) ) . '</p>';
				$request = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Payment_Request::ID );
				$can_ask = $request && null === $request->get_refusal( new OG_PSR_Order_Source( $order ) );
				if ( $can_ask ) {
					self::render_link( OG_PSR_Workspace_Requests::get_create_url( $request, $order->get_id() ), __( 'Create payment request', 'semiauto-invoicing' ), true );
				}
				self::render_link( $order->get_edit_order_url(), __( 'Open the order', 'semiauto-invoicing' ), ! $can_ask );
				self::render_copy_link( $order );
				if ( $document ) {
					self::render_link( OG_PSR_Sales_Document_Files::get_shop_url( $document, true ), __( 'Download PDF', 'semiauto-invoicing' ) );
				}
				OG_PSR_Workspace_Page::close_card();
				return;
			}
			if ( 'declined' === $state ) {
				OG_PSR_Workspace_Page::open_card( __( 'Declined', 'semiauto-invoicing' ), 'dashicons-dismiss' );
				if ( OG_PSR_Quotes::is_quote( $order ) ) {
					self::render_answer( $order, 'reopen', __( 'Open again', 'semiauto-invoicing' ) );
				}
				self::render_copy_link( $order );
				if ( $document ) {
					self::render_link( OG_PSR_Sales_Document_Files::get_shop_url( $document, true ), __( 'Download PDF', 'semiauto-invoicing' ) );
				}
				OG_PSR_Workspace_Page::close_card();
				return;
			}

			if ( $settled ) {
				self::render_decision( $order );
			}
			OG_PSR_Workspace_Page::open_card( $settled ? __( 'Document', 'semiauto-invoicing' ) : __( 'Send', 'semiauto-invoicing' ), 'dashicons-email-alt' );
			$refusal     = $type->get_refusal( new OG_PSR_Order_Source( $order ) );
			$is_editable = OG_PSR_Quote_Form::is_editable( $order );
			if ( $settled ) {
				$refusal = null;
			} elseif ( null !== $refusal ) {
				echo '<p class="ogpsr-ws-note">' . esc_html( $refusal->get_error_message() ) . '</p>';
			} elseif ( in_array( $state, array( 'draft', 'changed' ), true ) ) {
				OG_PSR_Sales_Document_Page::render_create_form( $type, $order->get_id(), (string) $order->get_billing_email() );
			} else {
				OG_PSR_Sales_Document_Page::render_send_form( $document );
			}
			self::render_link( $is_editable ? OG_PSR_Quote_Requests::get_editor_url( $order->get_id() ) : $order->get_edit_order_url(), $is_editable ? __( 'Change the quote', 'semiauto-invoicing' ) : __( 'Change it on the order screen', 'semiauto-invoicing' ), null !== $refusal );
			if ( $document ) {
				self::render_link( OG_PSR_Sales_Document_Files::get_shop_url( $document, true ), __( 'Download PDF', 'semiauto-invoicing' ) );
			}
			self::render_copy_link( $order );
			if ( 'draft' === $state ) {
				self::render_answer( $order, 'delete', __( 'Delete the draft', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
			if ( 'draft' !== $state && ! $settled ) {
				self::render_decision( $order );
			}
		}

		/**
		 * Card with the answer of the customer.
		 *
		 * @param WC_Order $order Order.
		 */
		private static function render_decision( WC_Order $order ) {
			OG_PSR_Workspace_Page::open_card( __( 'What did the customer say?', 'semiauto-invoicing' ), 'dashicons-format-chat' );
			self::render_answer( $order, 'order', __( 'Turn into an order', 'semiauto-invoicing' ), true );
			self::render_answer( $order, 'decline', __( 'Mark as declined', 'semiauto-invoicing' ) );
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Button that records what became of a quote.
		 *
		 * @param WC_Order $order     Order.
		 * @param string   $answer    Answer.
		 * @param string   $label     Text.
		 * @param bool     $is_accept Whether it is the main button and asks how the customer accepted.
		 */
		private static function render_answer( WC_Order $order, $answer, $label, $is_accept = false ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_quote_answer"><input type="hidden" name="order" value="' . esc_attr( (string) $order->get_id() ) . '"><input type="hidden" name="answer" value="' . esc_attr( $answer ) . '">';
			wp_nonce_field( 'ogpsr_quote_answer_' . $order->get_id(), '_wpnonce', true );
			if ( $is_accept ) {
				/**
				 * Filters how the customer accepted, when this is already known.
				 *
				 * @param string   $proof Text.
				 * @param WC_Order $order Order.
				 */
				$proof = (string) apply_filters( 'ogpsr_quote_proof', '', $order );
				echo '<p class="ogpsr-ws-field"><label for="ogpsr-quote-proof">' . esc_html__( 'How did the customer accept? (optional)', 'semiauto-invoicing' ) . '</label><input type="text" id="ogpsr-quote-proof" name="proof" maxlength="200" value="' . esc_attr( $proof ) . '" placeholder="' . esc_attr__( 'By e-mail, by phone, signed', 'semiauto-invoicing' ) . '"></p>';
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'Items and prices stay as quoted. The customer gets no e-mail from this.', 'semiauto-invoicing' ) . '</p>';
			}
			echo '<button type="submit" class="button ogpsr-ws-wide' . ( $is_accept ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '</button></form>';
		}

		/**
		 * Link that looks like the buttons.
		 *
		 * @param string $url        Address.
		 * @param string $label      Text.
		 * @param bool   $is_primary Whether it is the main one.
		 */
		private static function render_link( $url, $label, $is_primary = false ) {
			echo '<a class="button ogpsr-ws-wide' . ( $is_primary ? ' button-primary' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		}

		/**
		 * Link to a new quote with the same items.
		 *
		 * @param WC_Order $order Order.
		 */
		private static function render_copy_link( WC_Order $order ) {
			self::render_link( OG_PSR_Quote_Requests::get_editor_url( 0, array( 'copy' => $order->get_id() ) ), __( 'Copy for another customer', 'semiauto-invoicing' ) );
		}

		/**
		 * Card with only the download.
		 *
		 * @param OG_PSR_Sales_Document $document Quote.
		 */
		private static function render_download( OG_PSR_Sales_Document $document ) {
			OG_PSR_Workspace_Page::open_card( __( 'Document', 'semiauto-invoicing' ), 'dashicons-media-document' );
			self::render_link( OG_PSR_Sales_Document_Files::get_shop_url( $document, true ), __( 'Download PDF', 'semiauto-invoicing' ) );
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * The document type.
		 *
		 * @return OG_PSR_Type_Quote
		 */
		private static function get_type() {
			return OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID );
		}
	}
}
