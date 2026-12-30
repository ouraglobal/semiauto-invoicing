<?php
/**
 * E-mail with a payment request.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Payment_Request' ) && class_exists( 'WC_Email' ) ) {
	/**
	 * Sent to the customer with the payment request as a PDF. The text has everything needed to pay, so the customer can
	 * copy the bank account from it.
	 */
	class OG_PSR_Email_Payment_Request extends WC_Email {

		/**
		 * Payment request that is sent.
		 *
		 * @var OG_PSR_Sales_Document|null
		 */
		public $document = null;

		/**
		 * Sets up the e-mail.
		 */
		public function __construct() {
			$this->id             = 'ogpsr_sales_payment_request';
			$this->customer_email = true;
			$this->manual         = true;
			$this->title          = __( 'SemiAuto Invoicing: Payment request', 'semiauto-invoicing' );
			$this->description    = __( 'Asks the customer to pay an order, with the payment request as a PDF.', 'semiauto-invoicing' );
			$this->template_html  = 'sales-documents/email-payment-request.php';
			$this->template_plain = 'sales-documents/plain/email-payment-request.php';
			$this->template_base  = OG_PSR_PATH . 'templates/';
			$this->placeholders   = array(
				'{document_number}' => '',
				'{order_number}'    => '',
			);
			parent::__construct();
		}

		/**
		 * Subject.
		 *
		 * @return string
		 */
		public function get_default_subject() {
			/* translators: {document_number} and {order_number} are replaced; keep them as they are. */
			return __( 'Payment request {document_number} for order #{order_number}', 'semiauto-invoicing' );
		}

		/**
		 * Heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			return __( 'Your order is waiting for payment', 'semiauto-invoicing' );
		}

		/**
		 * Subject without line breaks or tags.
		 *
		 * @return string
		 */
		public function get_subject() {
			return sanitize_text_field( parent::get_subject() );
		}

		/**
		 * Sends the e-mail.
		 *
		 * @param OG_PSR_Sales_Document $document Payment request.
		 * @param string                $to       Address.
		 * @param string                $path     PDF file.
		 * @return bool
		 */
		public function trigger( $document, $to, $path ) {
			if ( ! $document instanceof OG_PSR_Sales_Document || ! $this->is_enabled() ) {
				return false;
			}
			$content = $document->get_content();
			$order   = wc_get_order( $document->get_order_id() );
			$this->setup_locale();
			$this->document                          = $document;
			$this->object                            = $order ? $order : false;
			$this->recipient                         = $to;
			$this->placeholders['{document_number}'] = $document->get_number();
			$this->placeholders['{order_number}']    = (string) ( $content['order'] ?? '' );

			$attachments = (array) $this->get_attachments();
			$attachments[ OG_PSR_Sales_Document_Files::get_name( $document ) ] = $path;

			$sent = '' !== (string) $this->get_recipient() && (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $attachments );
			$this->restore_locale();
			return $sent;
		}

		/**
		 * HTML text.
		 *
		 * @return string
		 */
		public function get_content_html() {
			return $this->get_body( $this->template_html, false );
		}

		/**
		 * Plain text.
		 *
		 * @return string
		 */
		public function get_content_plain() {
			return $this->get_body( $this->template_plain, true );
		}

		/**
		 * Fills a template.
		 *
		 * @param string $template Template.
		 * @param bool   $plain    Whether it is plain text.
		 * @return string
		 */
		private function get_body( $template, $plain ) {
			$content = $this->document ? $this->document->get_content() : array(
				'number' => 'PR-0001',
				'order'  => '1001',
			);
			return wc_get_template_html(
				$template,
				array(
					'number'             => (string) $content['number'],
					'order_number'       => (string) ( $content['order'] ?? '' ),
					'customer_name'      => (string) ( $content['customer']['name'] ?? '' ),
					'amount'             => (string) ( $content['amount'] ?? '' ),
					'due'                => (string) ( $content['due'] ?? '' ),
					'was_due'            => ! empty( $content['was_due'] ),
					'reference'          => OG_PSR_Type_Payment_Request::get_reference( $content ),
					'bank'               => array_map( array( 'OG_PSR_Payment_Details', 'get_account_lines' ), (array) ( $content['bank'] ?? array() ) ),
					'link'               => (string) ( $content['link'] ?? '' ),
					'note'               => (string) ( $content['note'] ?? '' ),
					'email_heading'      => $this->get_heading(),
					'additional_content' => $this->get_additional_content(),
					'sent_to_admin'      => false,
					'plain_text'         => $plain,
					'email'              => $this,
				),
				'',
				$this->template_base
			);
		}
	}
}
