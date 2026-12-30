<?php
/**
 * Parts of the pages of a sales document.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Page' ) ) {
	/**
	 * The same parts for every document type: steps, choice of the type, title, PDF, form to send, documents of the order
	 * and history.
	 */
	class OG_PSR_Sales_Document_Page {

		/**
		 * The three steps.
		 *
		 * @param bool $is_check Whether the second step is shown.
		 */
		public static function render_steps( $is_check ) {
			echo '<p class="ogpsr-ws-note">' . esc_html__( 'Three steps. Nothing is sent before you say so.', 'semiauto-invoicing' ) . '</p><ol class="ogpsr-ws-steps">';
			foreach ( array( __( 'Choose', 'semiauto-invoicing' ), __( 'Check', 'semiauto-invoicing' ), __( 'Send', 'semiauto-invoicing' ) ) as $index => $label ) {
				$is_active = $is_check ? 1 === $index : 0 === $index;
				echo '<li' . ( $is_active ? ' class="is-active" aria-current="step"' : '' ) . '>' . esc_html( ( $index + 1 ) . '. ' . $label ) . '</li>';
			}
			echo '</ol>';
		}

		/**
		 * All document types to choose from.
		 *
		 * @param OG_PSR_Sales_Document_Type $chosen Chosen type.
		 */
		public static function render_types( OG_PSR_Sales_Document_Type $chosen ) {
			OG_PSR_Workspace_Page::open_card( __( 'What do you need?', 'semiauto-invoicing' ), 'dashicons-media-document' );
			echo '<div class="ogpsr-ws-choices">';
			foreach ( OG_PSR_Sales_Document_Registry::get_types() as $type ) {
				$is_active = $type->get_id() === $chosen->get_id();
				echo '<a class="ogpsr-ws-choice' . ( $is_active ? ' is-active' : '' ) . '" href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type ) ) . '"' . ( $is_active ? ' aria-current="true"' : '' ) . '><span class="dashicons ' . esc_attr( $type->get_icon() ) . '" aria-hidden="true"></span><strong>' . esc_html( $type->get_label() ) . '</strong><span>' . esc_html( $type->get_purpose() ) . '</span></a>';
			}
			echo '</div>';
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Title with the state.
		 *
		 * @param string   $name    Name of the document.
		 * @param string[] $badge   Tone and text.
		 * @param array    $content Content of the document.
		 * @param string   $url     List.
		 * @param string   $label   Name of the list.
		 */
		public static function render_title( $name, array $badge, array $content, $url, $label ) {
			echo '<div class="ogpsr-ws-title"><div><h2>' . esc_html( $name ) . ' ' . wp_kses_post( OG_PSR_Workspace_Page::get_badge( $badge[0], $badge[1] ) ) . '</h2>';
			/* translators: 1: order number, 2: customer name */
			echo '<p>' . esc_html( sprintf( __( 'Order #%1$s, %2$s', 'semiauto-invoicing' ), $content['order'] ?? '', $content['customer']['name'] ?? '' ) ) . '</p></div>';
			echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></div>';
		}

		/**
		 * A message with an optional link.
		 *
		 * @param string $tone  "success", "warning" or "error".
		 * @param string $text  Text.
		 * @param string $url   Address of the link.
		 * @param string $label Text of the link.
		 */
		public static function render_notice( $tone, $text, $url = '', $label = '' ) {
			echo '<div class="notice inline notice-' . esc_attr( $tone ) . ' ogpsr-ws-message"><p>' . esc_html( $text );
			if ( '' !== $url ) {
				echo ' <a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
			}
			echo '</p></div>';
		}

		/**
		 * The PDF, on phones a button that opens it.
		 *
		 * @param string $url   Address of the PDF.
		 * @param string $title Name for screen readers.
		 */
		public static function render_paper( $url, $title ) {
			echo '<div class="ogpsr-ws-paper"><iframe src="' . esc_url( $url . '#toolbar=0&navpanes=0&view=FitH' ) . '" title="' . esc_attr( $title ) . '"></iframe>';
			echo '<a class="button ogpsr-ws-paper__open" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span>' . esc_html__( 'Open the PDF', 'semiauto-invoicing' ) . '</a></div>';
		}

		/**
		 * Address field.
		 *
		 * @param string $email    Address.
		 * @param bool   $required Whether it must be filled in.
		 */
		public static function render_address( $email, $required = true ) {
			echo '<p class="ogpsr-ws-field"><label for="ogpsr-ws-to">' . esc_html__( 'E-mail address', 'semiauto-invoicing' ) . '</label><input type="email" id="ogpsr-ws-to" name="to" value="' . esc_attr( $email ) . '"' . ( $required ? ' required' : '' ) . '></p>';
		}

		/**
		 * Form that creates a document.
		 *
		 * @param OG_PSR_Sales_Document_Type $type     Type.
		 * @param int                        $order_id Order ID.
		 * @param string                     $email    Address of the customer.
		 */
		public static function render_create_form( OG_PSR_Sales_Document_Type $type, $order_id, $email ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_sales_create"><input type="hidden" name="type" value="' . esc_attr( $type->get_id() ) . '"><input type="hidden" name="order" value="' . esc_attr( (string) $order_id ) . '">';
			wp_nonce_field( 'ogpsr_sales_create_' . $order_id );
			self::render_address( $email, false );
			echo '<button type="submit" name="send" value="1" class="button button-primary ogpsr-ws-wide">' . esc_html__( 'Create and send', 'semiauto-invoicing' ) . '</button>';
			echo '<button type="submit" class="button ogpsr-ws-wide" formnovalidate>' . esc_html__( 'Create only', 'semiauto-invoicing' ) . '</button></form>';
		}

		/**
		 * Form that sends a document.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 */
		public static function render_send_form( OG_PSR_Sales_Document $document ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_sales_send"><input type="hidden" name="document" value="' . esc_attr( (string) $document->get_id() ) . '">';
			wp_nonce_field( 'ogpsr_sales_send_' . $document->get_id() );
			self::render_address( (string) ( $document->get_content()['customer']['email'] ?? '' ) );
			echo '<button type="submit" class="button button-primary ogpsr-ws-wide">' . esc_html( OG_PSR_Sales_Document::STATUS_SENT === $document->get_status() ? __( 'Send again', 'semiauto-invoicing' ) : __( 'Send to customer', 'semiauto-invoicing' ) ) . '</button></form>';
		}

		/**
		 * Everything that belongs to the order, the oldest first.
		 *
		 * @param OG_PSR_Sales_Document $document Document shown.
		 * @param WC_Order|null         $order    Order.
		 */
		public static function render_chain( OG_PSR_Sales_Document $document, $order ) {
			if ( ! $order instanceof WC_Order ) {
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
				$steps[] = array( $type ? $type->get_label() : '', $entry->get_number(), OG_PSR_Section_Payments::get_document_url( $entry ), $entry->get_id() === $document->get_id() );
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
		 * What happened to the document, the latest first.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 */
		public static function render_history( OG_PSR_Sales_Document $document ) {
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
		 * ID from the address.
		 *
		 * @param string $name Name.
		 * @return int
		 */
		public static function get_query_id( $name ) {
			return isset( $_GET[ $name ] ) && is_scalar( $_GET[ $name ] ) ? absint( wp_unslash( $_GET[ $name ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
		}
	}
}
