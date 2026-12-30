<?php
/**
 * What the e-mails with a return slip and a gift receipt share.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Parcel_Document' ) && class_exists( 'WC_Email' ) ) {
	/**
	 * Sends the document as a PDF. A class for one document sets its ID, texts and template name.
	 */
	abstract class OG_PSR_Email_Parcel_Document extends WC_Email {

		/**
		 * Document that is sent.
		 *
		 * @var OG_PSR_Sales_Document|null
		 */
		public $document = null;

		/**
		 * Sets up the e-mail.
		 *
		 * @param string $template Name of the template without its ending.
		 */
		public function __construct( $template ) {
			$this->customer_email = true;
			$this->manual         = true;
			$this->template_html  = 'sales-documents/' . $template . '.php';
			$this->template_plain = 'sales-documents/plain/' . $template . '.php';
			$this->template_base  = OG_PSR_PATH . 'templates/';
			$this->placeholders   = array(
				'{document_number}' => '',
				'{order_number}'    => '',
			);
			parent::__construct();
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
		 * @param OG_PSR_Sales_Document $document Document.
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
				'number' => '0001',
				'order'  => '1001',
			);
			return wc_get_template_html(
				$template,
				array(
					'number'             => (string) $content['number'],
					'order_number'       => (string) ( $content['order'] ?? '' ),
					'customer_name'      => (string) ( $content['customer']['name'] ?? '' ),
					'address'            => (array) ( $content['to'] ?? array() ),
					'instructions'       => (string) ( $content['instructions'] ?? '' ),
					'until'              => (string) ( $content['until'] ?? '' ),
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
