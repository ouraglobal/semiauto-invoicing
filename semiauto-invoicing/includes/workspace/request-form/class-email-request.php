<?php
/**
 * E-mail to the shop about a new quote request.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Request' ) && class_exists( 'WC_Email' ) ) {
	/**
	 * An answer to this e-mail goes to the customer. It is switched off or changed under WooCommerce > Settings > Emails.
	 */
	class OG_PSR_Email_Request extends WC_Email {

		/**
		 * Request.
		 *
		 * @var array|null
		 */
		protected $request = null;

		/**
		 * Sets the texts and templates.
		 */
		public function __construct() {
			$this->id             = 'ogpsr_request';
			$this->title          = __( 'SemiAuto Invoicing: New quote request', 'semiauto-invoicing' );
			$this->description    = __( 'Tells you when a visitor asks for a quote with the form on your website.', 'semiauto-invoicing' );
			$this->template_html  = 'sales-documents/email-request.php';
			$this->template_plain = 'sales-documents/plain/email-request.php';
			$this->template_base  = OG_PSR_PATH . 'templates/';
			$this->placeholders   = array(
				'{customer_name}' => '',
				'{form_name}'     => '',
			);
			parent::__construct();
			$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
		}

		/**
		 * Adds the recipient to the settings.
		 */
		public function init_form_fields() {
			parent::init_form_fields();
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
			/* translators: {customer_name} is replaced; keep it as it is. */
			return __( 'New quote request from {customer_name}', 'semiauto-invoicing' );
		}

		/**
		 * Heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			return __( 'New quote request', 'semiauto-invoicing' );
		}

		/**
		 * Subject without line breaks: it contains the name a visitor entered.
		 *
		 * @return string
		 */
		public function get_subject() {
			return sanitize_text_field( parent::get_subject() );
		}

		/**
		 * Header lines. An answer goes to the customer.
		 *
		 * @return string
		 */
		public function get_headers() {
			$headers = 'Content-Type: ' . $this->get_content_type() . "\r\n";
			$email   = $this->request ? sanitize_email( OG_PSR_Request_Store::get_value( $this->request, 'email' ) ) : '';
			return '' !== $email ? $headers . 'Reply-To: ' . $email . "\r\n" : $headers;
		}

		/**
		 * Sends the e-mail.
		 *
		 * @param array|null $request Request.
		 * @return bool
		 */
		public function trigger( $request ) {
			if ( ! $request || ! $this->is_enabled() ) {
				return false;
			}
			$this->setup_locale();
			$this->request = $request;
			/**
			 * Filters who gets a new request.
			 *
			 * @param string $recipient Addresses, separated by commas.
			 * @param array  $request   Request.
			 */
			$recipient = (string) apply_filters( 'ogpsr_request_recipient', $this->get_recipient(), $request );

			$this->placeholders['{customer_name}'] = (string) OG_PSR_Request_Store::get_value( $request, 'name' );
			$this->placeholders['{form_name}']     = $request['form_name'];

			$sent = '' !== $recipient && (bool) $this->send( $recipient, $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
			$this->restore_locale();
			return $sent;
		}

		/**
		 * HTML text.
		 *
		 * @return string
		 */
		public function get_content_html() {
			return $this->get_body( $this->template_html );
		}

		/**
		 * Plain text.
		 *
		 * @return string
		 */
		public function get_content_plain() {
			return $this->get_body( $this->template_plain );
		}

		/**
		 * Text with example entries for the preview of WooCommerce, which has no request.
		 *
		 * @param string $template Template.
		 * @return string
		 */
		private function get_body( $template ) {
			$request = $this->request;
			if ( ! $request ) {
				$request = array(
					'id'        => 0,
					'form_name' => OG_PSR_Request_Forms::get_texts()['name'],
					'page'      => home_url( '/' ),
					'fields'    => array(),
				);
				foreach ( array( 'name', 'message' ) as $id ) {
					$field               = OG_PSR_Request_Fields::get_standard()[ $id ];
					$request['fields'][] = array(
						'id'    => $id,
						'type'  => $field['type'],
						'label' => $field['label'],
						'value' => __( 'Example', 'semiauto-invoicing' ),
					);
				}
			}
			return wc_get_template_html(
				$template,
				array(
					'request'            => $request,
					'shop_link'          => add_query_arg(
						array(
							'page'    => 'semiauto-invoicing-quotes',
							'tab'     => 'requests',
							'request' => $request['id'],
						),
						admin_url( 'admin.php' )
					),
					'email_heading'      => $this->get_heading(),
					'additional_content' => $this->get_additional_content(),
					'email'              => $this,
				),
				'',
				$this->template_base
			);
		}
	}
}
