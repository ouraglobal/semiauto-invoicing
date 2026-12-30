<?php
/**
 * List of the quote requests.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Admin' ) ) {
	/**
	 * Adds the tab "Requests" to the quotes, shows a request, and opens the quote form with its entries.
	 */
	class OG_PSR_Request_Admin {

		const TAB = 'requests';

		/**
		 * Requests named one by one on the dashboard. More are counted.
		 */
		const NAMED = 3;

		/**
		 * Quote form as the section of the quotes prints it.
		 *
		 * @var callable|null
		 */
		private static $editor = null;

		/**
		 * Connects the pages.
		 */
		public static function init() {
			add_filter( 'ogpsr_workspace_tabs', array( __CLASS__, 'add_tabs' ), 10, 2 );
			add_filter( 'ogpsr_workspace_problems', array( __CLASS__, 'add_to_dashboard' ), 7 );
			add_action( 'ogpsr_quote_cards', array( __CLASS__, 'render_quote_card' ), 5, 4 );
			add_action( 'admin_init', array( __CLASS__, 'fill_editor' ) );
			add_action( 'admin_post_ogpsr_request_state', array( __CLASS__, 'change_state' ) );
		}

		/**
		 * Adds the requests after the quotes, and shows the request above the quote form.
		 *
		 * @param array  $tabs Tabs.
		 * @param string $id   Section.
		 * @return array
		 */
		public static function add_tabs( $tabs, $id ) {
			if ( OG_PSR_Section_Quotes::ID !== $id ) {
				return $tabs;
			}
			if ( isset( $tabs['edit'] ) ) {
				self::$editor           = $tabs['edit']['render'];
				$tabs['edit']['render'] = array( __CLASS__, 'render_editor' );
			}
			return array_slice( $tabs, 0, 1, true ) + array(
				self::TAB => array(
					'label'  => __( 'Requests', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-feedback',
					'count'  => OG_PSR_Request_Store::count()[ OG_PSR_Request_Store::FRESH ],
					'render' => array( __CLASS__, 'render' ),
				),
			) + array_slice( $tabs, 1, null, true );
		}

		/**
		 * Address of the list or of a request.
		 *
		 * @param int   $id   Request ID.
		 * @param array $args Further values.
		 * @return string
		 */
		public static function get_url( $id = 0, array $args = array() ) {
			return OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, self::TAB, ( $id > 0 ? array( 'request' => (int) $id ) : array() ) + $args );
		}

		/**
		 * Shows the list or a request.
		 */
		public static function render() {
			OG_PSR_Workspace_Requests::render_message();
			$id      = OG_PSR_Sales_Document_Page::get_query_id( 'request' );
			$request = OG_PSR_Request_Store::get( $id );
			if ( $request ) {
				self::render_request( $request );
				return;
			}
			if ( $id > 0 ) {
				OG_PSR_Sales_Document_Page::render_notice( 'error', __( 'This request does not exist any more.', 'semiauto-invoicing' ) );
			}
			self::render_list();
		}

		/**
		 * Shows the list.
		 */
		private static function render_list() {
			$filter = OG_PSR_Workspace_Table::get_filter();
			$counts = OG_PSR_Request_Store::count();
			$groups = array( 'all' => __( 'All', 'semiauto-invoicing' ) ) + OG_PSR_Request_Store::get_states();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
			$state         = isset( $_GET['state'] ) && is_string( $_GET['state'] ) ? sanitize_key( wp_unslash( $_GET['state'] ) ) : 'all';
			$state         = isset( $groups[ $state ] ) ? $state : 'all';
			$counts['all'] = array_sum( $counts ) - $counts['trash'];
			$args          = array(
				'search' => $filter['search'] ?? '',
				'period' => OG_PSR_Workspace_Table::get_period_range(),
			) + ( 'all' === $state ? array() : array( 'state' => $state ) );
			$total         = OG_PSR_Request_Store::find( array( 'limit' => 1 ) + $args )['total'];
			$form_url      = OG_PSR_Request_Editor::get_url();

			OG_PSR_Workspace_Page::open_card( __( 'Quote requests', 'semiauto-invoicing' ), 'dashicons-feedback' );
			if ( $counts['all'] + $counts['trash'] > 0 ) {
				$links = array();
				foreach ( $groups as $id => $label ) {
					$links[ $id ] = array(
						'label' => $label,
						'count' => $counts[ $id ],
						'url'   => self::get_url( 0, $filter + array( 'state' => $id ) ),
					);
				}
				OG_PSR_Workspace_Table::render_filters( $links, $state );
				echo '<div class="ogpsr-quote-search">';
				/* translators: %s: number of requests */
				OG_PSR_Workspace_Table::render_search( OG_PSR_Section_Quotes::ID, self::TAB, __( 'Name, e-mail or text', 'semiauto-invoicing' ), sprintf( _n( '%s request', '%s requests', $total, 'semiauto-invoicing' ), number_format_i18n( $total ) ) );
				echo '</div>';
			}
			if ( $total > 0 ) {
				$items = OG_PSR_Request_Store::find(
					$args + array(
						'limit' => OG_PSR_Workspace_Table::PER_PAGE,
						'page'  => OG_PSR_Workspace_Table::get_page_number( $total ),
					)
				)['items'];
				OG_PSR_Workspace_Table::render(
					array(
						'customer' => __( 'Customer', 'semiauto-invoicing' ),
						'wish'     => __( 'Request', 'semiauto-invoicing' ),
						'date'     => __( 'Date', 'semiauto-invoicing' ),
						'status'   => __( 'Status', 'semiauto-invoicing' ),
						'next'     => __( 'Next step', 'semiauto-invoicing' ),
					),
					array_map( array( __CLASS__, 'get_row' ), $items ),
					$total,
					self::get_url( 0, $filter + array( 'state' => $state ) )
				);
			} elseif ( $counts['all'] + $counts['trash'] > 0 ) {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-feedback', __( 'Nothing found. Try another word, period or state.', 'semiauto-invoicing' ) );
			} else {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-feedback', __( 'No requests yet. Put the form on your website, so that visitors can ask for a quote.', 'semiauto-invoicing' ) );
				echo '<p class="ogpsr-rq-center"><a class="button button-primary" href="' . esc_url( $form_url ) . '">' . esc_html__( 'Set up the form', 'semiauto-invoicing' ) . '</a></p>';
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * One line of the list.
		 *
		 * @param array $request Request.
		 * @return array<string, string>
		 */
		private static function get_row( array $request ) {
			$name   = (string) OG_PSR_Request_Store::get_value( $request, 'name' );
			$wishes = array();
			foreach ( $request['fields'] as $field ) {
				if ( in_array( $field['type'], array( 'products', 'textarea' ), true ) ) {
					$wishes[] = OG_PSR_Request_Fields::get_text( $field, $field['value'] );
				}
			}
			$is_quoted = null !== self::get_quote( $request );
			$url       = $is_quoted ? OG_PSR_Section_Quotes::get_quote_url( $request['order'] ) : self::get_url( $request['id'] );
			$label     = $is_quoted ? __( 'Open the quote', 'semiauto-invoicing' ) : __( 'Open the request', 'semiauto-invoicing' );
			return array(
				'customer' => '<a href="' . esc_url( self::get_url( $request['id'] ) ) . '">' . esc_html( $name ) . '</a><br>' . esc_html( (string) OG_PSR_Request_Store::get_value( $request, 'company' ) ),
				'wish'     => esc_html( wp_trim_words( str_replace( "\n", ', ', implode( ', ', $wishes ) ), 14 ) ),
				'date'     => esc_html( self::get_when( $request ) ),
				'status'   => self::get_badge( $request ),
				/* translators: 1: action, 2: customer name */
				'next'     => '<a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( '%1$s: %2$s', 'semiauto-invoicing' ), $label, $name ) ) . '">' . esc_html( $label ) . '</a>',
			);
		}

		/**
		 * Quote of a request, unless it was deleted.
		 *
		 * @param array $request Request.
		 * @return WC_Order|null
		 */
		private static function get_quote( array $request ) {
			$order = $request['order'] > 0 ? wc_get_order( $request['order'] ) : null;
			return $order instanceof WC_Order && 'trash' !== $order->get_status() && '' !== OG_PSR_Quotes::get_mark( $order ) ? $order : null;
		}

		/**
		 * Day and time of a request.
		 *
		 * @param array $request Request.
		 * @return string
		 */
		private static function get_when( array $request ) {
			return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $request['time'] );
		}

		/**
		 * State as a badge.
		 *
		 * @param array $request Request.
		 * @return string
		 */
		private static function get_badge( array $request ) {
			$tones = array(
				OG_PSR_Request_Store::FRESH  => 'warning',
				OG_PSR_Request_Store::QUOTED => 'ok',
			);
			return OG_PSR_Workspace_Page::get_badge( $tones[ $request['state'] ] ?? 'neutral', OG_PSR_Request_Store::get_states()[ $request['state'] ] ?? '' );
		}

		/**
		 * Shows a request.
		 *
		 * @param array $request Request.
		 */
		private static function render_request( array $request ) {
			$name = (string) OG_PSR_Request_Store::get_value( $request, 'name' );
			echo '<div class="ogpsr-ws-title"><div><h2>' . esc_html( $name ) . ' ' . wp_kses_post( self::get_badge( $request ) ) . '</h2><p>' . esc_html( self::get_when( $request ) . ', ' . $request['form_name'] ) . '</p></div>';
			echo '<a href="' . esc_url( self::get_url() ) . '">' . esc_html__( 'All requests', 'semiauto-invoicing' ) . '</a></div>';
			echo '<div class="ogpsr-ws-cols"><div>';
			OG_PSR_Workspace_Page::open_card( __( 'What the customer entered', 'semiauto-invoicing' ), 'dashicons-feedback' );
			self::render_entries( $request );
			OG_PSR_Workspace_Page::close_card();
			echo '</div><div>';
			OG_PSR_Workspace_Page::open_card( __( 'Next step', 'semiauto-invoicing' ), 'dashicons-yes-alt' );
			if ( null !== self::get_quote( $request ) ) {
				echo '<a class="button button-primary ogpsr-ws-wide" href="' . esc_url( OG_PSR_Section_Quotes::get_quote_url( $request['order'] ) ) . '">' . esc_html__( 'Open the quote', 'semiauto-invoicing' ) . '</a>';
			} elseif ( 'trash' !== $request['state'] ) {
				echo '<p class="ogpsr-ws-note">' . esc_html__( 'The entries are filled in for you. You check the items and prices before anything is sent.', 'semiauto-invoicing' ) . '</p>';
				echo '<a class="button button-primary ogpsr-ws-wide" href="' . esc_url( self::get_write_url( $request ) ) . '">' . esc_html__( 'Write the quote', 'semiauto-invoicing' ) . '</a>';
			}
			$email = (string) OG_PSR_Request_Store::get_value( $request, 'email' );
			$phone = (string) OG_PSR_Request_Store::get_value( $request, 'phone' );
			if ( '' !== $email ) {
				echo '<a class="button ogpsr-ws-wide" href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html__( 'Ask by e-mail', 'semiauto-invoicing' ) . '</a>';
			}
			if ( '' !== $phone ) {
				echo '<a class="button ogpsr-ws-wide" href="' . esc_url( 'tel:' . preg_replace( '~[^\d+]~', '', $phone ) ) . '">' . esc_html__( 'Call', 'semiauto-invoicing' ) . '</a>';
			}
			$buttons = array(
				OG_PSR_Request_Store::FRESH  => array( 'closed' => __( 'Close without a quote', 'semiauto-invoicing' ) ),
				OG_PSR_Request_Store::QUOTED => array(),
				OG_PSR_Request_Store::CLOSED => array( 'new' => __( 'Open again', 'semiauto-invoicing' ) ),
				'trash'                      => array(
					'new'    => __( 'Restore', 'semiauto-invoicing' ),
					'delete' => __( 'Delete for good', 'semiauto-invoicing' ),
				),
			)[ $request['state'] ] ?? array();
			if ( 'trash' !== $request['state'] ) {
				$buttons['trash'] = __( 'Move to the trash', 'semiauto-invoicing' );
			}
			foreach ( $buttons as $state => $label ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_request_state"><input type="hidden" name="request" value="' . esc_attr( (string) $request['id'] ) . '"><input type="hidden" name="state" value="' . esc_attr( $state ) . '">';
				wp_nonce_field( 'ogpsr_request_state_' . $request['id'] );
				echo '<button type="submit" class="button ogpsr-ws-wide">' . esc_html( $label ) . '</button></form>';
			}
			OG_PSR_Workspace_Page::close_card();
			echo '</div></div>';
		}

		/**
		 * Entries of a request.
		 *
		 * @param array $request Request.
		 */
		public static function render_entries( array $request ) {
			echo '<dl class="ogpsr-rq-entries">';
			foreach ( $request['fields'] as $field ) {
				$text = nl2br( esc_html( OG_PSR_Request_Fields::get_text( $field, $field['value'] ) ) );
				/**
				 * Filters how an entry is shown to the shop, for example as a link to a file.
				 *
				 * @param string $text    Escaped text.
				 * @param array  $field   Field with its value.
				 * @param array  $request Request.
				 */
				$text = (string) apply_filters( 'ogpsr_request_entry', $text, $field, $request );
				echo '<dt>' . esc_html( $field['label'] ) . '</dt><dd>' . wp_kses_post( $text ) . '</dd>';
			}
			if ( '' !== $request['page'] ) {
				echo '<dt>' . esc_html__( 'Sent from', 'semiauto-invoicing' ) . '</dt><dd><a href="' . esc_url( $request['page'] ) . '" target="_blank" rel="noopener">' . esc_html( $request['page'] ) . '</a></dd>';
			}
			if ( ! empty( $request['agreed'] ) ) {
				echo '<dt>' . esc_html__( 'Agreed to', 'semiauto-invoicing' ) . '</dt><dd>' . esc_html( $request['privacy'] ) . '</dd>';
			}
			/**
			 * Prints more about a request.
			 *
			 * @param array $request Request.
			 */
			do_action( 'ogpsr_request_entries', $request );
			echo '</dl>';
		}

		/**
		 * Card with the request on the page of its quote.
		 *
		 * @param WC_Order $order    Quote.
		 * @param mixed    $document Document.
		 * @param array    $state    State.
		 * @param string   $place    "above" or "below".
		 */
		public static function render_quote_card( $order, $document, $state, $place ) {
			unset( $document, $state );
			$request = 'below' === $place ? OG_PSR_Request_Quote::get_request( $order ) : null;
			if ( $request ) {
				self::render_card( $request );
			}
		}

		/**
		 * Card with a request.
		 *
		 * @param array $request Request.
		 */
		private static function render_card( array $request ) {
			OG_PSR_Workspace_Page::open_card( __( 'Request of the customer', 'semiauto-invoicing' ), 'dashicons-feedback' );
			echo '<p class="ogpsr-ws-note">' . esc_html( self::get_when( $request ) ) . '</p>';
			self::render_entries( $request );
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Address of the quote form with the entries of a request.
		 *
		 * @param array $request Request.
		 * @return string
		 */
		private static function get_write_url( array $request ) {
			return OG_PSR_Quote_Requests::get_editor_url(
				0,
				array(
					'again'   => '1',
					'request' => $request['id'],
				)
			);
		}

		/**
		 * Fills in the quote form before it is shown. The form takes its entries from the place where it keeps what was typed when
		 * something was wrong. A request that has a quote opens that quote: one request, one quote.
		 */
		public static function fill_editor() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			$tab  = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
			// phpcs:enable
			if ( 'edit' !== $tab || OG_PSR_Workspace_Menu::get_slug( OG_PSR_Section_Quotes::ID ) !== $page || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			$request = OG_PSR_Request_Store::get( OG_PSR_Sales_Document_Page::get_query_id( 'request' ) );
			if ( ! $request ) {
				return;
			}
			if ( null !== self::get_quote( $request ) ) {
				wp_safe_redirect( OG_PSR_Section_Quotes::get_quote_url( $request['order'] ) );
				exit;
			}
			if ( $request['order'] > 0 ) {
				// The earlier draft was deleted: a new quote needs a new code.
				$request['token'] = wp_generate_uuid4();
				update_post_meta( $request['id'], OG_PSR_Request_Store::META_TOKEN, $request['token'] );
				delete_post_meta( $request['id'], OG_PSR_Request_Store::META_ORDER );
			}
			set_transient( self::get_input_key(), OG_PSR_Request_Quote::get_form( $request ), 15 * MINUTE_IN_SECONDS );
		}

		/**
		 * Shows the request above the quote form, also after a problem with an entry.
		 */
		public static function render_editor() {
			$input   = get_transient( self::get_input_key() );
			$order   = wc_get_order( OG_PSR_Sales_Document_Page::get_query_id( 'order' ) );
			$request = OG_PSR_Request_Quote::get_request( $order );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows what this user typed.
			if ( ! $request && ! $order && isset( $_GET['again'] ) && is_array( $input ) ) {
				$request = OG_PSR_Request_Store::find_by_token( (string) ( $input['token'] ?? '' ) );
			}
			if ( $request ) {
				self::render_card( $request );
			}
			if ( is_callable( self::$editor ) ) {
				call_user_func( self::$editor );
			}
		}

		/**
		 * Name under which the quote form keeps the entries of this user.
		 *
		 * @return string
		 */
		private static function get_input_key() {
			return 'ogpsr_quote_input_' . get_current_user_id();
		}

		/**
		 * Changes the state of a request.
		 */
		public static function change_state() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- The ID is part of the security code, which is verified next.
			$id    = isset( $_POST['request'] ) && is_scalar( $_POST['request'] ) ? absint( wp_unslash( $_POST['request'] ) ) : 0;
			$state = isset( $_POST['state'] ) && is_string( $_POST['state'] ) ? sanitize_key( wp_unslash( $_POST['state'] ) ) : '';
			// phpcs:enable
			self::verify( 'ogpsr_request_state_' . $id );
			$request = OG_PSR_Request_Store::get( $id );
			$states  = array(
				'new'    => array( $request && $request['order'] > 0 ? OG_PSR_Request_Store::QUOTED : OG_PSR_Request_Store::FRESH, __( 'The request is open again.', 'semiauto-invoicing' ) ),
				'closed' => array( OG_PSR_Request_Store::CLOSED, __( 'The request is closed. The customer gets no message.', 'semiauto-invoicing' ) ),
				'trash'  => array( 'trash', __( 'The request is in the trash.', 'semiauto-invoicing' ) ),
			);
			if ( $request && 'delete' === $state && 'trash' === $request['state'] ) {
				OG_PSR_Request_Store::delete( $id );
				self::finish( self::get_url(), 'success', __( 'The request is deleted.', 'semiauto-invoicing' ) );
			}
			if ( ! $request || ! isset( $states[ $state ] ) || ! OG_PSR_Request_Store::set_state( $id, $states[ $state ][0] ) ) {
				self::finish( self::get_url(), 'error', __( 'This request does not exist any more.', 'semiauto-invoicing' ) );
			}
			self::finish( 'new' === $state ? self::get_url( $id ) : self::get_url(), 'success', $states[ $state ][1] );
		}

		/**
		 * Names new requests on the dashboard.
		 *
		 * @param array $problems Problems.
		 * @return array
		 */
		public static function add_to_dashboard( $problems ) {
			$found = OG_PSR_Request_Store::find(
				array(
					'state' => OG_PSR_Request_Store::FRESH,
					'limit' => self::NAMED,
				)
			);
			if ( $found['total'] > self::NAMED ) {
				$problems[] = array(
					'tone'   => 'soon',
					'icon'   => 'dashicons-feedback',
					/* translators: %s: number of requests */
					'title'  => sprintf( _n( '%s new quote request', '%s new quote requests', $found['total'], 'semiauto-invoicing' ), number_format_i18n( $found['total'] ) ),
					'detail' => __( 'Visitors wait for your answer.', 'semiauto-invoicing' ),
					'url'    => self::get_url( 0, array( 'state' => OG_PSR_Request_Store::FRESH ) ),
					'button' => __( 'Open', 'semiauto-invoicing' ),
				);
				return $problems;
			}
			foreach ( $found['items'] as $request ) {
				$problems[] = array(
					'tone'   => 'soon',
					'icon'   => 'dashicons-feedback',
					/* translators: %s: customer name */
					'title'  => sprintf( __( 'New quote request: %s', 'semiauto-invoicing' ), OG_PSR_Request_Store::get_value( $request, 'name' ) ),
					'detail' => self::get_when( $request ),
					'url'    => self::get_url( $request['id'] ),
					'button' => __( 'Open', 'semiauto-invoicing' ),
				);
			}
			return $problems;
		}

		/**
		 * Stops without permission or security code.
		 *
		 * @param string $action Security code.
		 */
		public static function verify( $action ) {
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'semiauto-invoicing' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( $action );
		}

		/**
		 * Goes on with a message.
		 *
		 * @param string $url  Address.
		 * @param string $tone "success" or "error".
		 * @param string $text Message.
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
	}
}
