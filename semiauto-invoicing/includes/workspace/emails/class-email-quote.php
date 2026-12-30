<?php
/**
 * E-mail with a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Quote' ) && class_exists( 'WC_Email' ) ) {
	/**
	 * Sent to the customer with the quote as a PDF. The text has the total and the last day, so the customer sees
	 * the most important points without opening it.
	 */
	class OG_PSR_Email_Quote extends WC_Email {

		/**
		 * Quote that is sent.
		 *
		 * @var OG_PSR_Sales_Document|null
		 */
		public $document = null;

		/**
		 * Sets up the e-mail.
		 */
		public function __construct() {
			$this->id             = 'ogpsr_sales_quote';
			$this->customer_email = true;
			$this->manual         = true;
			$this->title          = __( 'SemiAuto Invoicing: Quote', 'semiauto-invoicing' );
			$this->description    = __( 'Offers products or services to the customer, with the quote as a PDF.', 'semiauto-invoicing' );
			$this->template_html  = 'sales-documents/email-quote.php';
			$this->template_plain = 'sales-documents/plain/email-quote.php';
			$this->template_base  = OG_PSR_PATH . 'templates/';
			$this->placeholders   = array(
				'{document_number}' => '',
			);
			parent::__construct();
		}

		/**
		 * Subject.
		 *
		 * @return string
		 */
		public function get_default_subject() {
			/* translators: {document_number} and {site_title} are replaced; keep them as they are. */
			return __( 'Quote {document_number} from {site_title}', 'semiauto-invoicing' );
		}

		/**
		 * Heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			return __( 'Our quote for you', 'semiauto-invoicing' );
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
		 * @param OG_PSR_Sales_Document $document Quote.
		 * @param string                $to       Address.
		 * @param string                $path     PDF file.
		 * @return bool
		 */
		public function trigger( $document, $to, $path ) {
			if ( ! $document instanceof OG_PSR_Sales_Document || ! $this->is_enabled() ) {
				return false;
			}
			$order = wc_get_order( $document->get_order_id() );
			$this->setup_locale();
			$this->document                          = $document;
			$this->object                            = $order ? $order : false;
			$this->recipient                         = $to;
			$this->placeholders['{document_number}'] = $document->get_number();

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
				'number' => 'QU-0001',
				'amount' => OG_PSR_Order_Source::to_text( wc_price( 233.97 ) ),
				'valid'  => wp_date( get_option( 'date_format' ), time() + 30 * DAY_IN_SECONDS ),
			);
			return wc_get_template_html(
				$template,
				array(
					'number'             => (string) $content['number'],
					'customer_name'      => (string) ( $content['customer']['name'] ?? '' ),
					'amount'             => (string) ( $content['amount'] ?? '' ),
					'valid'              => (string) ( $content['valid'] ?? '' ),
					'sign'               => ! empty( $content['sign'] ),
					'answer_url'         => $this->document ? OG_PSR_Customer_Quotes::get_answer_url( $this->document ) : '',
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
