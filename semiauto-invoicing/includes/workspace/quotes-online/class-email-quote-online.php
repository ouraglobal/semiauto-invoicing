<?php
/**
 * E-mail about an answer to a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Quote_Online' ) && class_exists( 'WC_Email' ) ) {
	/**
	 * One class for both kinds: "message" goes to the shop, "accepted" goes to the customer.
	 */
	class OG_PSR_Email_Quote_Online extends WC_Email {

		/**
		 * Kind: message or accepted.
		 *
		 * @var string
		 */
		protected $kind;

		/**
		 * Version of the quote.
		 *
		 * @var OG_PSR_Sales_Document|null
		 */
		protected $document = null;

		/**
		 * Text of the shop's answer.
		 *
		 * @var string
		 */
		private $text = '';

		/**
		 * Sets up the e-mail.
		 *
		 * @param string $kind Kind.
		 */
		public function __construct( $kind ) {
			$texts = array(
				'message'  => array( __( 'SemiAuto Invoicing: Answer to a quote', 'semiauto-invoicing' ), __( 'Tells you when a customer answers a quote on its page.', 'semiauto-invoicing' ) ),
				'accepted' => array( __( 'SemiAuto Invoicing: Quote accepted', 'semiauto-invoicing' ), __( 'Confirms to the customer that the quote was accepted online, with the quote as a PDF. Many countries prescribe this confirmation, so keep it switched on when customers can accept online.', 'semiauto-invoicing' ) ),
			);

			$this->kind           = $kind;
			$this->id             = 'ogpsr_quote_' . $kind;
			$this->customer_email = 'message' !== $kind;
			$this->title          = $texts[ $kind ][0] ?? '';
			$this->description    = $texts[ $kind ][1] ?? '';
			$this->template_html  = 'sales-documents/email-quote-' . ( 'message' === $kind ? 'answer' : 'accepted' ) . '.php';
			$this->template_plain = 'sales-documents/plain/email-quote-' . ( 'message' === $kind ? 'answer' : 'accepted' ) . '.php';
			$this->template_base  = OG_PSR_PATH . 'templates/';
			$this->placeholders   = array(
				'{document_number}' => '',
			);
			parent::__construct();
			if ( 'message' === $kind ) {
				$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
			}
		}

		/**
		 * Settings: the shop's e-mail also has a recipient.
		 */
		public function init_form_fields() {
			parent::init_form_fields();
			if ( 'message' !== $this->kind ) {
				return;
			}
			$this->form_fields = array_slice( $this->form_fields, 0, 1, true ) + array(
				'recipient' => array(
					'title'       => __( 'Recipient(s)', 'semiauto-invoicing' ),
					'type'        => 'text',
					'description' => __( 'Several addresses are separated by commas.', 'semiauto-invoicing' ),
					'placeholder' => '',
					'default'     => get_option( 'admin_email' ),
				),
			) + $this->form_fields;
		}

		/**
		 * Subject.
		 *
		 * @return string
		 */
		public function get_default_subject() {
			$subjects = array(
				/* translators: {document_number} is replaced; keep it as it is. */
				'message'  => __( 'A customer answered quote {document_number}', 'semiauto-invoicing' ),
				/* translators: {document_number} and {site_title} are replaced; keep them as they are. */
				'accepted' => __( 'You accepted quote {document_number} from {site_title}', 'semiauto-invoicing' ),
			);
			return $subjects[ $this->kind ] ?? '';
		}

		/**
		 * Heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			$headings = array(
				'message'  => __( 'Answer to a quote', 'semiauto-invoicing' ),
				'accepted' => __( 'Thank you for your order', 'semiauto-invoicing' ),
			);
			return $headings[ $this->kind ] ?? '';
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
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Version of the quote.
		 * @param string                     $text     Text of the shop.
		 * @return bool
		 */
		public function trigger( $order, $document = null, $text = '' ) {
			if ( ! $order instanceof WC_Order || ! $this->is_enabled() ) {
				return false;
			}
			$this->setup_locale();
			$this->object   = $order;
			$this->document = $document;
			$this->text     = $text;
			if ( $this->customer_email ) {
				$this->recipient = $order->get_billing_email();
			}
			$this->placeholders['{document_number}'] = $document ? $document->get_number() : (string) $order->get_order_number();

			$attachments = (array) $this->get_attachments();
			$path        = 'accepted' === $this->kind && $document ? OG_PSR_Sales_Document_Files::get_path( $document ) : '';
			if ( '' !== $path ) {
				$attachments[ OG_PSR_Sales_Document_Files::get_name( $document ) ] = $path;
			}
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
		 * What the shop does next.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $kind  Kind of the answer.
		 * @return string
		 */
		private static function get_next_step( WC_Order $order, $kind ) {
			if ( in_array( $kind, array( OG_PSR_Quote_Trail::COMMENT, OG_PSR_Quote_Trail::CHANGE ), true ) ) {
				return __( 'Next step: answer the customer on the page of the quote.', 'semiauto-invoicing' );
			}
			if ( OG_PSR_Quote_Trail::ACCEPTED !== $kind ) {
				return '';
			}
			if ( OG_PSR_Quotes::is_quote( $order ) ) {
				return __( 'Next step: turn the quote into an order, so that the customer can pay.', 'semiauto-invoicing' );
			}
			/* translators: %s: order number */
			return sprintf( __( 'The quote is now order #%s. The customer can pay it.', 'semiauto-invoicing' ), $order->get_order_number() );
		}

		/**
		 * Fills a template.
		 *
		 * @param string $template Template.
		 * @param bool   $plain    Whether it is plain text.
		 * @return string
		 */
		private function get_body( $template, $plain ) {
			$order       = $this->object instanceof WC_Order && $this->document ? $this->object : null;
			$trail       = $this->object instanceof WC_Order ? OG_PSR_Quote_Trail::get_public( $this->object ) : array();
			$accepted    = 'accepted' === $this->kind && $order ? OG_PSR_Quote_Trail::get_acceptance( $order, $this->document->get_id() ) : null;
			$is_consumer = $order && OG_PSR_Quote_Legal::has_withdrawal_right( $order );
			$last        = end( $trail );
			return wc_get_template_html(
				$template,
				array(
					'kind'               => $this->kind,
					'number'             => $this->placeholders['{document_number}'],
					'customer_name'      => $this->object instanceof WC_Order ? trim( $this->object->get_formatted_billing_full_name() ) : '',
					'content'            => $this->document ? $this->document->get_content() : array(),
					'entry'              => $accepted ? $accepted : ( $last ? $last : null ),
					'text'               => $this->text,
					'next_step'          => 'message' === $this->kind && $order && $last ? self::get_next_step( $order, $last['kind'] ) : '',
					'link'               => $this->object instanceof WC_Order ? OG_PSR_Quote_Link::get_url( $this->object ) : '',
					'shop_link'          => $this->object instanceof WC_Order ? add_query_arg( 'order', $this->object->get_id(), admin_url( 'admin.php?page=semiauto-invoicing-quotes&tab=quotes' ) ) : '',
					'is_order'           => $order && ! OG_PSR_Quotes::is_quote( $order ),
					'pay_link'           => $order && $order->needs_payment() ? $order->get_checkout_payment_url() : '',
					'withdrawal_link'    => $is_consumer ? OG_PSR_Quote_Legal::get_withdrawal_url() : '',
					'texts'              => 'accepted' === $this->kind ? array_filter(
						array(
							__( 'Right of withdrawal', 'semiauto-invoicing' )  => $is_consumer ? OG_PSR_Quote_Legal::get_page_text( OG_PSR_Quote_Legal::get_info_page() ) : '',
							__( 'Terms and conditions', 'semiauto-invoicing' ) => $accepted ? (string) ( $accepted['terms'] ?? '' ) : '',
						),
						'strlen'
					) : array(),
					'email_heading'      => $this->get_heading(),
					'additional_content' => $this->get_additional_content(),
					'sent_to_admin'      => ! $this->customer_email,
					'plain_text'         => $plain,
					'email'              => $this,
				),
				'',
				$this->template_base
			);
		}
	}
}
