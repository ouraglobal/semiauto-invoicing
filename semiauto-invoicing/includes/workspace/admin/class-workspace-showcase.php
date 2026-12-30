<?php
/**
 * Notes about the Premium version below the lists of the workspace.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Showcase' ) ) {
	/**
	 * One static note per part of the workspace, in the look of the notes at the end of the WooCommerce settings tabs.
	 * It joins the tabs through their filter and shows a description and a link, no fields.
	 */
	class OG_PSR_Workspace_Showcase {

		/**
		 * Arguments of the addresses that open a single record instead of the list.
		 */
		const RECORDS = array( 'order', 'document', 'request' );

		/**
		 * Hook, after all tabs have been added.
		 */
		public static function init() {
			add_filter( 'ogpsr_workspace_tabs', array( __CLASS__, 'add_notes' ), 100, 2 );
		}

		/**
		 * The notes: section, tab, icon, title and text.
		 *
		 * @return array<string, array<string, array>>
		 */
		private static function get_notes() {
			$notes = array(
				'documents' => array(
					'all' => array(
						'icon'  => 'dashicons-media-spreadsheet',
						'title' => __( 'Credit Notes, E-Invoices and Summary Invoices', 'semiauto-invoicing' ),
						/* translators: %s: link "Premium version" */
						'text'  => __( 'Credit notes for your refunds, e-invoices in the format your customer needs and one summary invoice for several orders, each in its own list here, all in the %s.', 'semiauto-invoicing' ),
					),
				),
				'payments'  => array(
					'requests'  => array(
						'icon'  => 'dashicons-smartphone',
						'title' => __( 'Payment Requests with a QR Code', 'semiauto-invoicing' ),
						/* translators: %s: link "Premium version" */
						'text'  => __( 'A SEPA QR code on payment requests in euros fills in account, amount and reference in the banking app of your customer, in the %s.', 'semiauto-invoicing' ),
					),
					'reminders' => array(
						'icon'  => 'dashicons-update',
						'title' => __( 'Automatic Payment Reminders', 'semiauto-invoicing' ),
						/* translators: %s: link "Premium version" */
						'text'  => __( 'Choose who is reminded, on which days and at what time. The reminders stop once the order is marked as paid, cancelled or refunded, all in the %s.', 'semiauto-invoicing' ),
					),
				),
				'quotes'    => array(
					'quotes'       => array(
						'icon'  => 'dashicons-format-chat',
						'title' => __( 'Deposits, Reminders and Messages for Quotes', 'semiauto-invoicing' ),
						/* translators: %s: link "Premium version" */
						'text'  => __( 'Ask for a deposit first, remind customers of open quotes automatically, answer their questions on the quote, use your own buttons and collect the details an e-invoice needs, all in the %s.', 'semiauto-invoicing' ),
					),
					'request-form' => array(
						'icon'  => 'dashicons-feedback',
						'title' => __( 'Quote Form Builder', 'semiauto-invoicing' ),
						/* translators: %s: link "Premium version" */
						'text'  => __( 'Build several forms with your own fields: choices, dates, file uploads and questions that depend on earlier answers, with a live preview, all in the %s.', 'semiauto-invoicing' ),
					),
				),
			);

			/**
			 * Filters the notes about the Premium version in the workspace. An empty list shows none.
			 *
			 * @param array[] $notes Notes by section and tab.
			 */
			return (array) apply_filters( 'ogpsr_workspace_showcases', $notes );
		}

		/**
		 * Puts the note of a tab below its content.
		 *
		 * @param array[] $tabs Tabs.
		 * @param string  $id   Section ID.
		 * @return array[]
		 */
		public static function add_notes( $tabs, $id ) {
			if ( ! is_array( $tabs ) ) {
				return $tabs;
			}
			foreach ( self::get_notes()[ $id ] ?? array() as $key => $note ) {
				if ( ! isset( $tabs[ $key ]['render'] ) || ! is_callable( $tabs[ $key ]['render'] ) ) {
					continue;
				}
				$render                 = $tabs[ $key ]['render'];
				$tabs[ $key ]['render'] = static function () use ( $render, $note ) {
					call_user_func( $render );
					if ( ! self::is_record_open() ) {
						self::render( $note );
					}
				};
			}
			return $tabs;
		}

		/**
		 * Whether the page shows a single record.
		 *
		 * @return bool
		 */
		private static function is_record_open() {
			foreach ( self::RECORDS as $name ) {
				if ( ! empty( $_GET[ $name ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
					return true;
				}
			}
			return false;
		}

		/**
		 * Draws a note.
		 *
		 * @param array $note Icon, title and text.
		 */
		private static function render( array $note ) {
			$link = '<a href="' . esc_url( ogpsr_fs()->get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer" class="ogpsr-showcase-link">' . esc_html__( 'Premium version', 'semiauto-invoicing' ) . '</a>';
			echo '<div class="ogpsr-compact-showcase-banner"><div class="ogpsr-compact-showcase-banner__left">';
			echo '<div class="ogpsr-compact-showcase-banner__icon-wrap"><span class="dashicons ' . esc_attr( $note['icon'] ) . '" aria-hidden="true"></span></div>';
			echo '<div class="ogpsr-compact-showcase-banner__content"><div class="ogpsr-compact-showcase-banner__title-row"><span class="ogpsr-pro-badge">' . esc_html__( 'PRO', 'semiauto-invoicing' ) . '</span>';
			echo '<strong>' . esc_html( $note['title'] ) . '</strong></div>';
			echo '<p class="ogpsr-compact-showcase-banner__desc">' . wp_kses_post( sprintf( $note['text'], $link ) ) . '</p></div></div></div>';
		}
	}
}
