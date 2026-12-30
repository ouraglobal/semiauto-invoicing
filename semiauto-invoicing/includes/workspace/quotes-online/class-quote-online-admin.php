<?php
/**
 * What the shop sees and does with the answers to its quotes.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Online_Admin' ) ) {
	/**
	 * Adds the customer link, the answer and the state to the page of a quote, the answer to the order, and accepted quotes to the
	 * dashboard.
	 */
	class OG_PSR_Quote_Online_Admin {

		/**
		 * Newest quotes checked for the dashboard.
		 */
		const LIMIT = 100;

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_filter( 'ogpsr_quote_state', array( __CLASS__, 'filter_state' ), 10, 3 );
			add_filter( 'ogpsr_quote_groups', array( __CLASS__, 'add_group' ) );
			add_filter( 'ogpsr_quote_proof', array( __CLASS__, 'fill_proof' ), 10, 2 );
			add_action( 'ogpsr_quote_notices', array( __CLASS__, 'render_notices' ), 10, 3 );
			add_action( 'ogpsr_quote_cards', array( __CLASS__, 'render_cards' ), 10, 4 );
			add_filter( 'ogpsr_workspace_problems', array( __CLASS__, 'add_to_dashboard' ), 8 );
			add_action( 'add_meta_boxes', array( __CLASS__, 'add_box' ), 21, 2 );
			add_action( 'admin_post_ogpsr_quote_share', array( __CLASS__, 'share' ) );
		}

		/**
		 * State after an answer of the customer. A quote the shop changed after it keeps "Changed".
		 *
		 * @param array                      $state    State.
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Quote.
		 * @return array
		 */
		public static function filter_state( $state, $order, $document ) {
			if ( ! $document || in_array( $state['id'], array( 'draft', 'changed', 'ordered', 'declined' ), true ) ) {
				return $state;
			}
			if ( null !== OG_PSR_Quote_Trail::get_acceptance( $order, $document->get_id() ) ) {
				return array(
					'id'      => 'accepted',
					'tone'    => 'ok',
					'text'    => __( 'Accepted', 'semiauto-invoicing' ),
					'next'    => __( 'Turn into an order', 'semiauto-invoicing' ),
					'group'   => 'answered',
					'settled' => true,
				);
			}
			return $state;
		}

		/**
		 * Group of the quotes that wait for the shop.
		 *
		 * @param array<string, string> $groups Groups.
		 * @return array<string, string>
		 */
		public static function add_group( $groups ) {
			$groups = (array) $groups;
			$place  = array_search( 'open', array_keys( $groups ), true );
			$place  = false === $place ? count( $groups ) : $place + 1;
			return array_slice( $groups, 0, $place, true ) + array( 'answered' => __( 'Customer answered', 'semiauto-invoicing' ) ) + array_slice( $groups, $place, null, true );
		}

		/**
		 * How the customer accepted.
		 *
		 * @param string   $proof Text.
		 * @param WC_Order $order Order.
		 * @return string
		 */
		public static function fill_proof( $proof, $order ) {
			$document = OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order->get_id() );
			$is_valid = $document && null !== OG_PSR_Quote_Trail::get_acceptance( $order, $document->get_id() ) && ! OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID )->is_out_of_date( $document );
			return $is_valid ? OG_PSR_Quote_Answers::get_proof( $order ) : (string) $proof;
		}

		/**
		 * Notices on the page of a quote.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Quote.
		 * @param array                      $state    State.
		 */
		public static function render_notices( $order, $document, $state ) {
			$accepted = OG_PSR_Quote_Trail::get_acceptance( $order );
			if ( 'accepted' === $state['id'] ) {
				/* translators: 1: name, 2: date and time */
				OG_PSR_Sales_Document_Page::render_notice( 'success', sprintf( __( 'Accepted online by %1$s on %2$s. Turn the quote into an order so that the customer can pay.', 'semiauto-invoicing' ), $accepted['name'], OG_PSR_Quote_Trail::get_when( $accepted ) ) );
			} elseif ( $accepted && 'ordered' !== $state['id'] && 'declined' !== $state['id'] && ( ! $document || 'changed' === $state['id'] || (int) $accepted['document'] !== $document->get_id() ) ) {
				/* translators: %s: document number */
				OG_PSR_Sales_Document_Page::render_notice( 'warning', sprintf( __( 'The customer accepted %s, but the quote was changed afterwards. That acceptance does not cover the change: send the new version, so that the customer can accept it.', 'semiauto-invoicing' ), $accepted['number'] ) );
			}
			if ( in_array( $state['id'], array( 'ordered', 'declined' ), true ) || ! OG_PSR_Quote_Link::is_enabled() ) {
				return;
			}
			$missing = OG_PSR_Quote_Legal::get_missing( $order );
			if ( $missing ) {
				$url = OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, 'settings' );
				OG_PSR_Sales_Document_Page::render_notice( 'warning', __( 'This private customer may accept online and has a right of withdrawal, unless an exception applies, for example for goods made to order.', 'semiauto-invoicing' ) . ' ' . implode( ' ', $missing ), $url, __( 'Settings of the quotes', 'semiauto-invoicing' ) );
			}
		}

		/**
		 * Cards with the answer and the link, below the buttons.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Quote.
		 * @param array                      $state    State.
		 * @param string                     $place    "above" or "below" the buttons.
		 */
		public static function render_cards( $order, $document, $state, $place ) {
			if ( 'below' !== $place ) {
				return;
			}
			$answers = self::get_answers( $order );
			if ( $answers ) {
				OG_PSR_Workspace_Page::open_card( __( 'Answer of the customer', 'semiauto-invoicing' ), 'dashicons-yes-alt' );
				self::render_trail( $answers );
				OG_PSR_Workspace_Page::close_card();
			}
			$link    = $document ? OG_PSR_Quote_Link::get_url( $order ) : '';
			$is_sent = $document && OG_PSR_Sales_Document::STATUS_SENT === $document->get_status();
			if ( '' === $link ) {
				return;
			}
			OG_PSR_Workspace_Page::open_card( __( 'Customer link', 'semiauto-invoicing' ), 'dashicons-admin-links' );
			if ( $is_sent ) {
				echo '<div class="ogpsr-ws-field"><label for="ogpsr-quote-link">' . esc_html__( 'Private link of this quote', 'semiauto-invoicing' ) . '</label><div class="ogpsr-qo-link"><input type="text" id="ogpsr-quote-link" readonly value="' . esc_attr( $link ) . '">';
				echo '<button type="button" class="button ogpsr-qo-copy" data-field="ogpsr-quote-link" data-done="' . esc_attr__( 'Copied', 'semiauto-invoicing' ) . '">' . esc_html__( 'Copy', 'semiauto-invoicing' ) . '</button></div></div>';
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'It is in the e-mail of the quote. It always shows the version you sent last and stays the same when the quote becomes an order. Give it to this customer only.', 'semiauto-invoicing' ) . '</p>';
				echo '<a class="button ogpsr-ws-wide" href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html__( 'See what the customer sees', 'semiauto-invoicing' ) . '</a>';
			} else {
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'The e-mail of the quote contains the link. If you want to share it yourself, for example in a chat, release this version first.', 'semiauto-invoicing' ) . '</p>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_quote_share"><input type="hidden" name="order" value="' . esc_attr( (string) $order->get_id() ) . '">';
				wp_nonce_field( 'ogpsr_quote_share_' . $order->get_id() );
				echo '<button type="submit" class="button ogpsr-ws-wide">' . esc_html__( 'Release without e-mail', 'semiauto-invoicing' ) . '</button></form>';
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Acceptances and refusals of a quote.
		 *
		 * @param WC_Order $order Order.
		 * @return array[]
		 */
		private static function get_answers( WC_Order $order ) {
			return array_values(
				array_filter(
					OG_PSR_Quote_Trail::get( $order ),
					static function ( $entry ) {
						return in_array( $entry['kind'], array( OG_PSR_Quote_Trail::ACCEPTED, OG_PSR_Quote_Trail::DECLINED ), true );
					}
				)
			);
		}

		/**
		 * List of the entries.
		 *
		 * @param array[] $trail Entries; "step" is a step of the shop.
		 */
		public static function render_trail( array $trail ) {
			echo '<ol class="ogpsr-qo-trail">';
			foreach ( $trail as $entry ) {
				$class = 'step' === $entry['kind'] ? 'is-step' : ( OG_PSR_Quote_Trail::REPLY === $entry['kind'] ? 'is-shop' : 'is-customer' );
				$user  = ! empty( $entry['user'] ) ? get_userdata( (int) $entry['user'] ) : false;
				echo '<li class="' . esc_attr( $class ) . '"><strong>' . esc_html( $entry['title'] ?? OG_PSR_Quote_Trail::get_title( $entry ) ) . '</strong>';
				echo '<span>' . esc_html( implode( ', ', array_filter( array( OG_PSR_Quote_Trail::get_when( $entry ), $entry['number'], $entry['name'], $user ? $user->display_name : '' ), 'strlen' ) ) ) . '</span>';
				if ( '' !== $entry['text'] ) {
					echo '<p>' . nl2br( esc_html( $entry['text'] ) ) . '</p>';
				}
				if ( ! empty( $entry['terms'] ) ) {
					echo '<details><summary>' . esc_html__( 'Accepted terms', 'semiauto-invoicing' ) . '</summary><p>' . nl2br( esc_html( $entry['terms'] ) ) . '</p></details>';
				}
				echo '</li>';
			}
			echo '</ol>';
		}

		/**
		 * Box with the whole way on the order screen.
		 *
		 * @param string           $screen Screen.
		 * @param WP_Post|WC_Order $post   Order.
		 */
		public static function add_box( $screen, $post = null ) {
			$order = $post instanceof WP_Post && 'shop_order' !== $post->post_type ? false : wc_get_order( $post );
			if ( ! $order instanceof WC_Order || '' === OG_PSR_Quotes::get_mark( $order ) || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			foreach ( OG_PSR_Workspace_Order_Box::get_screens() as $id ) {
				add_meta_box( 'ogpsr_quote_trail', __( 'From quote to order', 'semiauto-invoicing' ), array( __CLASS__, 'render_box' ), $id, 'side', 'default' );
			}
		}

		/**
		 * What the box shows.
		 *
		 * @param WC_Order $order Order.
		 * @return array[]
		 */
		private static function get_steps( WC_Order $order ) {
			/**
			 * Filters the entries of a quote in its order.
			 *
			 * @param array[]  $entries Acceptances and refusals.
			 * @param WC_Order $order   Order.
			 */
			return (array) apply_filters( 'ogpsr_quote_order_entries', self::get_answers( $order ), $order );
		}

		/**
		 * Content of the box.
		 *
		 * @param WC_Order|WP_Post $post Order or its post.
		 */
		public static function render_box( $post ) {
			$order = $post instanceof WC_Order ? $post : wc_get_order( $post->ID );
			$steps = self::get_steps( $order );
			if ( $steps ) {
				self::render_trail( $steps );
			} else {
				echo '<p>' . esc_html__( 'The customer has not answered online.', 'semiauto-invoicing' ) . '</p>';
			}
			echo '<a class="button" href="' . esc_url( OG_PSR_Section_Quotes::get_quote_url( $order->get_id() ) ) . '">' . esc_html__( 'Open the quote', 'semiauto-invoicing' ) . '</a>';
		}

		/**
		 * Accepted quotes that are no order yet, on the dashboard.
		 *
		 * @param array[] $problems Entries.
		 * @return array[]
		 */
		public static function add_to_dashboard( $problems ) {
			$ids = OG_PSR_Quotes::find(
				array(
					'limit'    => self::LIMIT,
					'meta_key' => OG_PSR_Quote_Trail::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only quotes with an answer, limited.
				)
			);
			foreach ( $ids as $id ) {
				$order    = wc_get_order( $id );
				$document = $order instanceof WC_Order ? OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $id ) : null;
				if ( ! $document ) {
					continue;
				}
				$entry = OG_PSR_Quotes::OPEN === OG_PSR_Quotes::get_mark( $order ) ? OG_PSR_Quote_Trail::get_acceptance( $order, $document->get_id() ) : null;
				if ( null === $entry ) {
					continue;
				}
				$problems[] = array(
					'tone'   => 'soon',
					'icon'   => 'dashicons-yes-alt',
					'title'  => $document->get_number() . ': ' . OG_PSR_Quote_Trail::get_title( $entry ),
					'detail' => OG_PSR_Section_Overview::get_customer( $order ) . ', ' . OG_PSR_Quote_Trail::get_when( $entry ),
					'url'    => OG_PSR_Section_Quotes::get_quote_url( $id ),
					'button' => __( 'Turn into an order', 'semiauto-invoicing' ),
				);
			}
			return $problems;
		}

		/**
		 * Releases a version for its link without an e-mail.
		 */
		public static function share() {
			$order_id = self::verify( 'ogpsr_quote_share_' );
			$order    = wc_get_order( $order_id );
			$document = $order instanceof WC_Order && OG_PSR_Quotes::is_quote( $order ) ? OG_PSR_Type_Quote::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order_id ) ) : null;
			if ( ! $document || OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID )->is_out_of_date( $document ) || OG_PSR_Type_Quote::is_over( $order ) ) {
				self::finish( $order_id, new WP_Error( 'ogpsr_not_ready', __( 'This version cannot be released. Create the current version first, with a last day that is not over.', 'semiauto-invoicing' ) ) );
			}
			if ( OG_PSR_Sales_Document::STATUS_SENT !== $document->get_status() ) {
				OG_PSR_Sales_Document_Store::log( $document, 'note', __( 'Released for the private link, without an e-mail.', 'semiauto-invoicing' ), OG_PSR_Sales_Document::STATUS_SENT );
			}
			self::finish( $order_id, __( 'The private link now shows this version. Copy it and give it to the customer.', 'semiauto-invoicing' ) );
		}

		/**
		 * Checks the right and the security code.
		 *
		 * @param string $action Start of the action.
		 * @return int Order ID.
		 */
		public static function verify( $action ) {
			$order_id = isset( $_POST['order'] ) && is_scalar( $_POST['order'] ) ? absint( wp_unslash( $_POST['order'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Part of the security code, verified next.
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'semiauto-invoicing' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( $action . $order_id );
			return $order_id;
		}

		/**
		 * Goes back to the quote with a message.
		 *
		 * @param int             $order_id Order ID.
		 * @param string|WP_Error $message  Message.
		 */
		public static function finish( $order_id, $message ) {
			set_transient(
				'ogpsr_sales_message_' . get_current_user_id(),
				array(
					'tone' => is_wp_error( $message ) ? 'error' : 'success',
					'text' => is_wp_error( $message ) ? $message->get_error_message() : $message,
				),
				5 * MINUTE_IN_SECONDS
			);
			wp_safe_redirect( OG_PSR_Section_Quotes::get_quote_url( $order_id ) );
			exit;
		}
	}
}
