<?php
/**
 * E-mail with a receipt.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Receipt' ) && class_exists( 'WC_Email' ) ) {
	/**
	 * Sends the receipt of a payment to the customer.
	 */
	class OG_PSR_Email_Receipt extends WC_Email {

		/**
		 * Receipt that is sent.
		 *
		 * @var OG_PSR_Sales_Document|null
		 */
		public $document = null;

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->id             = 'ogpsr_sales_receipt';
			$this->customer_email = true;
			$this->manual         = true;
			$this->title          = __( 'SemiAuto Invoicing: Receipt', 'semiauto-invoicing' );
			$this->description    = __( 'Sent to the customer with the receipt of a payment as a PDF.', 'semiauto-invoicing' );
			$this->template_html  = 'sales-documents/email-receipt.php';
			$this->template_plain = 'sales-documents/plain/email-receipt.php';
			$this->template_base  = OG_PSR_PATH . 'templates/';
			$this->placeholders   = array(
				'{document_number}' => '',
				'{order_number}'    => '',
			);
			parent::__construct();
		}

		/**
		 * Default subject.
		 *
		 * @return string
		 */
		public function get_default_subject() {
			/* translators: {document_number} and {order_number} are replaced; keep them as they are. */
			return __( 'Your receipt {document_number} for order #{order_number}', 'semiauto-invoicing' );
		}

		/**
		 * Default heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			return __( 'Thank you for your payment', 'semiauto-invoicing' );
		}

		/**
		 * Subject without line breaks.
		 *
		 * @return string
		 */
		public function get_subject() {
			return sanitize_text_field( parent::get_subject() );
		}

		/**
		 * Sends the receipt.
		 *
		 * @param OG_PSR_Sales_Document $document Receipt.
		 * @param string                $to       E-mail address.
		 * @param string                $path     File.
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
		 * HTML content.
		 *
		 * @return string
		 */
		public function get_content_html() {
			return $this->get_body( $this->template_html, false );
		}

		/**
		 * Text content.
		 *
		 * @return string
		 */
		public function get_content_plain() {
			return $this->get_body( $this->template_plain, true );
		}

		/**
		 * Content from a template.
		 *
		 * @param string $template Template.
		 * @param bool   $plain    Text only.
		 * @return string
		 */
		private function get_body( $template, $plain ) {
			$content = $this->document ? $this->document->get_content() : array();
			return wc_get_template_html(
				$template,
				array(
					'number'             => $this->document ? $this->document->get_number() : 'RC-0001',
					'order_number'       => (string) ( $content['order'] ?? '1001' ),
					'customer_name'      => (string) ( $content['customer']['name'] ?? '' ),
					'paid'               => (string) ( $content['paid'] ?? '' ),
					'paid_on'            => (string) ( $content['paid_on'] ?? '' ),
					'open'               => (string) ( $content['open'] ?? '' ),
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
