<?php
/**
 * Payment reminder: an invoice is overdue.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Type_Reminder' ) ) {
	/**
	 * Asks again for the open amount of an overdue invoice, in the name of the shop and with a new date to pay. It adds no
	 * fee and no interest: the conditions for both differ from country to country. It states what Article XIX.2 of the
	 * Belgian Code of economic law asks for: creditor with tax number, products, due date, open amount and time to pay.
	 */
	class OG_PSR_Type_Reminder extends OG_PSR_Type_Payment_Request_For_Orders {

		/**
		 * Type ID.
		 */
		const ID = 'reminder';

		/**
		 * Type ID.
		 *
		 * @return string
		 */
		public function get_id() {
			return self::ID;
		}

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_label() {
			return __( 'Payment reminder', 'semiauto-invoicing' );
		}

		/**
		 * Purpose.
		 *
		 * @return string
		 */
		public function get_purpose() {
			return __( 'Remind of an overdue invoice', 'semiauto-invoicing' );
		}

		/**
		 * Icon.
		 *
		 * @return string
		 */
		public function get_icon() {
			return 'dashicons-bell';
		}

		/**
		 * Prefix.
		 *
		 * @return string
		 */
		public function get_default_prefix() {
			return 'RM-';
		}

		/**
		 * E-mail.
		 *
		 * @return string
		 */
		public function get_email_id() {
			return 'ogpsr_sales_reminder';
		}

		/**
		 * Template.
		 *
		 * @return string
		 */
		public function get_template() {
			return OG_PSR_PATH . 'templates/sales-documents/reminder.php';
		}

		/**
		 * Title of a reminder.
		 *
		 * @param int $level 1 to 3.
		 * @return string
		 */
		public static function get_title( $level ) {
			$titles = array(
				2 => __( 'Second payment reminder', 'semiauto-invoicing' ),
				3 => __( 'Third payment reminder', 'semiauto-invoicing' ),
			);
			return $titles[ (int) $level ] ?? __( 'Payment reminder', 'semiauto-invoicing' );
		}

		/**
		 * First sentences of a reminder. They name no consequences: UK Administration of Justice Act 1970, section 40.
		 *
		 * @param int $level 1 to 3.
		 * @return string
		 */
		public static function get_intro( $level ) {
			$texts = array(
				2 => __( 'We have not received your payment yet, although we already sent you a reminder. Please pay the open amount by the new date.', 'semiauto-invoicing' ),
				3 => __( 'We have sent you two reminders, and the amount is still open. Please pay it by the new date. If something is wrong with the order, or you cannot pay everything at once, please contact us so that we can find a solution.', 'semiauto-invoicing' ),
			);
			return $texts[ (int) $level ] ?? __( 'Perhaps you overlooked it: we have not received your payment yet. Please pay the open amount by the new date.', 'semiauto-invoicing' );
		}

		/**
		 * Only an overdue invoice can be reminded of, three times at most, each time after the date to pay of the last one.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		protected function check( OG_PSR_Document_Source $source ) {
			$refusal = parent::check( $source );
			if ( null !== $refusal && 'ogpsr_no_way_to_pay' !== $refusal->get_error_code() ) {
				return $refusal;
			}
			$order = $source->get_order();
			$claim = OG_PSR_Reminders::get_claim( $order );
			$today = wp_date( 'Y-m-d' );
			if ( ! $claim['invoice'] ) {
				return new WP_Error( 'ogpsr_no_invoice', __( 'There is no invoice yet. Create the invoice first; a reminder can follow when it is overdue.', 'semiauto-invoicing' ) );
			}
			if ( '' === $claim['due'] || $claim['amount'] <= 0 ) {
				return new WP_Error( 'ogpsr_no_due_date', __( 'No due date is stated, so nothing is overdue.', 'semiauto-invoicing' ) );
			}
			if ( $claim['due'] >= $today ) {
				/* translators: %s: date */
				return new WP_Error( 'ogpsr_not_due', sprintf( __( 'The payment is due on %s. A reminder is possible from the day after.', 'semiauto-invoicing' ), OG_PSR_Reminders::format_day( $claim['due'] ) ) );
			}
			$given = OG_PSR_Reminders::get_given( $order->get_id(), $claim['key'] );
			$last  = end( $given );
			if ( $last && OG_PSR_Reminders::get_last_day( $last ) >= $today ) {
				/* translators: 1: document number, 2: date */
				return new WP_Error( 'ogpsr_reminder_running', sprintf( __( '%1$s gives the customer until %2$s to pay. Another reminder is possible from the day after.', 'semiauto-invoicing' ), $last->get_number(), OG_PSR_Reminders::format_day( OG_PSR_Reminders::get_last_day( $last ) ) ) );
			}
			if ( count( $given ) >= OG_PSR_Reminders::MAX ) {
				return new WP_Error( 'ogpsr_reminder_last', __( 'Three reminders were sent. Please contact the customer yourself.', 'semiauto-invoicing' ) );
			}
			return '' !== $claim['link'] ? null : $refusal;
		}

		/**
		 * The content of a payment request, with the claim, the level and the new date to pay.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		protected function get_content( OG_PSR_Document_Source $source ) {
			$order   = $source->get_order();
			$content = parent::get_content( $source );
			$claim   = OG_PSR_Reminders::get_claim( $order );
			$given   = OG_PSR_Reminders::get_given( $order->get_id(), $claim['key'] );
			$pay_by  = OG_PSR_Reminders::add_days( wp_date( 'Y-m-d' ), $this->get_days_to_pay() );
			$later   = round( (float) $content['open_raw'] - $claim['amount'], wc_get_price_decimals() );
			if ( $later > 0 ) {
				$content['summary'][] = array(
					'label'  => __( 'Due later:', 'semiauto-invoicing' ),
					'amount' => '-' . $source->format( $later ),
				);
			}
			return array(
				'level'      => count( $given ) + 1,
				'claim'      => $claim['key'],
				'part'       => $claim['label'],
				// Only read: a number is given when an invoice is issued, never by a reminder.
				'invoice'    => (string) $order->get_meta( '_ogpsr_invoice_number' ),
				'amount'     => $source->format( $claim['amount'] ),
				'open_raw'   => $claim['amount'],
				'due'        => OG_PSR_Reminders::format_day( $claim['due'] ),
				'due_day'    => $claim['due'],
				'was_due'    => true,
				'pay_by'     => OG_PSR_Reminders::format_day( $pay_by ),
				'pay_by_day' => $pay_by,
				'reference'  => $claim['reference'],
				'link'       => $claim['link'],
				'details'    => OG_PSR_Reminders::get_details_signature( $claim ),
			) + $content;
		}

		/**
		 * Days the customer gets to pay, counted from the day after sending.
		 *
		 * @return int
		 */
		private function get_days_to_pay() {
			return (int) self::clean_days( $this->get_setting( 'days' ) );
		}

		/**
		 * Keeps the days within what the field allows.
		 *
		 * @param mixed $value Value.
		 * @return string
		 */
		public static function clean_days( $value ) {
			return (string) min( 60, max( 1, is_scalar( $value ) ? (int) $value : 0 ) );
		}

		/**
		 * State for lists: what happened to the reminder.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return array{tone: string, text: string, next: string, is_open: bool}
		 */
		public function get_state( OG_PSR_Sales_Document $document ) {
			$given    = OG_PSR_Reminders::is_given( $document );
			$replaced = OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status();
			$order    = wc_get_order( $document->get_order_id() );
			$history  = $document->get_history();
			$state    = array( 'info', __( 'Created', 'semiauto-invoicing' ), true );
			if ( ! $order instanceof WC_Order || $order->has_status( 'trash' ) ) {
				$state = array( 'neutral', __( 'Order deleted', 'semiauto-invoicing' ), false );
			} elseif ( $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
				$state = array( 'neutral', wc_get_order_status_name( $order->get_status() ), false );
			} elseif ( $this->is_settled( $document, $order ) ) {
				$state = array( 'ok', __( 'Paid', 'semiauto-invoicing' ), false );
			} elseif ( $replaced ) {
				$state = array( 'neutral', $given ? __( 'Sent, followed by another one', 'semiauto-invoicing' ) : __( 'Replaced', 'semiauto-invoicing' ), false );
			} elseif ( $given ) {
				$state = OG_PSR_Reminders::get_last_day( $document ) < wp_date( 'Y-m-d' ) ? array( 'error', __( 'Not paid in time', 'semiauto-invoicing' ), true ) : array( 'info', __( 'Waiting for payment', 'semiauto-invoicing' ), true );
			} elseif ( 'failed' === ( end( $history )['event'] ?? '' ) ) {
				$state = array( 'error', __( 'Not sent', 'semiauto-invoicing' ), true );
			}
			return array(
				'tone'    => $state[0],
				'text'    => $state[1],
				'next'    => $state[2] && ! $given ? __( 'Send', 'semiauto-invoicing' ) : __( 'View', 'semiauto-invoicing' ),
				'is_open' => $state[2],
			);
		}

		/**
		 * Whether the money a reminder asked for has arrived.
		 *
		 * @param OG_PSR_Sales_Document $document Reminder.
		 * @param WC_Order              $order    Order.
		 * @return bool
		 */
		private function is_settled( OG_PSR_Sales_Document $document, WC_Order $order ) {
			return OG_PSR_Payment_Details::is_paid( $order, ( new OG_PSR_Order_Source( $order ) )->get_payment()['open'] ) || (string) ( $document->get_content()['claim'] ?? '' ) !== OG_PSR_Reminders::get_claim( $order )['key'];
		}

		/**
		 * Customers get a reminder by e-mail or from the shop, not in their account.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return bool
		 */
		public function is_visible_to_customer( OG_PSR_Sales_Document $document ) {
			unset( $document );
			return false;
		}

		/**
		 * Settings fields.
		 *
		 * @return array[]
		 */
		public function get_settings() {
			$settings = array(
				array(
					'title' => __( 'Payment reminders', 'semiauto-invoicing' ),
					'type'  => 'title',
					'desc'  => __( 'A payment reminder asks again for an overdue invoice, with a new date to pay. At most three can be sent, the next one only after the date of the one before. It contains no fees, no interest and no advertising. It is not the small reminder receipt of the receipt printer.', 'semiauto-invoicing' ),
					'id'    => 'ogpsr_sales_reminder_section',
				),
				array(
					'title'             => __( 'Days to pay', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'days' ),
					'type'              => 'number',
					'default'           => '14',
					'custom_attributes' => array(
						'min'  => 1,
						'max'  => 60,
						'step' => 1,
					),
					'desc'              => __( 'Counted from the day after the reminder. Belgium and the Netherlands ask for at least 14 days for private customers before you may charge any costs yourself.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Invoice', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'attach' ),
					'type'    => 'select',
					'default' => 'yes',
					'options' => array(
						'yes' => __( 'Attach the invoice to the reminder again', 'semiauto-invoicing' ),
						'no'  => __( 'Send the reminder only', 'semiauto-invoicing' ),
					),
					'desc'    => __( 'The existing file is sent as it is. No invoice is created or changed.', 'semiauto-invoicing' ),
				),
				array(
					'title'             => __( 'Number prefix', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'prefix' ),
					'type'              => 'text',
					'default'           => $this->get_default_prefix(),
					'custom_attributes' => array( 'maxlength' => 12 ),
					'desc'              => __( 'Text before the number, for example RM-0001.', 'semiauto-invoicing' ),
				),
				array(
					'title'             => __( 'Next number', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'next' ),
					'type'              => 'number',
					'default'           => '1',
					'custom_attributes' => array(
						'min'  => 1,
						'step' => 1,
					),
					'desc'              => __( 'A number that a reminder already has is skipped.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Text on the reminder', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'note' ),
					'type'    => 'textarea',
					'default' => '',
					'desc'    => __( 'Optional, for example other ways to pay or whom to call. Please no advertising: it needs the consent of the customer in many countries.', 'semiauto-invoicing' ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ogpsr_sales_reminder_section',
				),
			);
			/**
			 * Filters the settings of the payment reminders.
			 *
			 * @param array[]              $settings Settings.
			 * @param OG_PSR_Type_Reminder $type     Type.
			 */
			return (array) apply_filters( 'ogpsr_reminder_settings', $settings, $this );
		}

		/**
		 * Only the check of the days: a reminder has none of the hooks of a payment request.
		 */
		public function start() {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $this->get_option_name( 'days' ), array( __CLASS__, 'clean_days' ) );
		}
	}
}
