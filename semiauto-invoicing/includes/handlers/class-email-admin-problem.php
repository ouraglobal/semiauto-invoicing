<?php
/**
 * Invoicing Problem Email
 *
 * WooCommerce email that tells the store which documents need attention. OG_PSR_Email_Handler collects the problems and
 * decides when the email goes out.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Admin_Problem' ) && class_exists( 'WC_Email' ) ) {

	/**
	 * Sends one summary of open invoicing problems to the store.
	 */
	class OG_PSR_Email_Admin_Problem extends WC_Email {

		/**
		 * Problems listed in one email; the rest is counted.
		 */
		const LIST_LIMIT = 50;

		/**
		 * Problems of the current email: document, status, reason, fix and url of each.
		 *
		 * @var array[]
		 */
		public $problems = array();

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->id             = 'ogpsr_admin_problem';
			$this->email_group    = 'orders';
			$this->title          = __( 'SemiAuto Invoicing: Invoicing problem', 'semiauto-invoicing' );
			$this->description    = __( 'Sent to the store when a document could not be created or delivered automatically. Problems are collected for 10 minutes and at most one email an hour is sent.', 'semiauto-invoicing' );
			$this->template_html  = 'emails/ogpsr-admin-problem.php';
			$this->template_plain = 'emails/plain/ogpsr-admin-problem.php';
			$this->template_base  = OG_PSR_PATH . 'templates/';
			$this->placeholders   = array(
				'{document_count}' => '',
			);

			parent::__construct();

			$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
		}

		/**
		 * Settings of the email: WooCommerce's own fields and the recipients.
		 */
		public function init_form_fields() {
			parent::init_form_fields();
			$recipient         = array(
				'recipient' => array(
					'title'       => __( 'Recipient(s)', 'semiauto-invoicing' ),
					'type'        => 'text',
					/* translators: %s: default recipient */
					'description' => sprintf( __( 'Enter recipients (comma separated) for this email. Defaults to %s.', 'semiauto-invoicing' ), '<code>' . esc_html( (string) get_option( 'admin_email' ) ) . '</code>' ),
					'placeholder' => '',
					'default'     => '',
					'desc_tip'    => true,
				),
			);
			$this->form_fields = array_slice( $this->form_fields, 0, 1, true ) + $recipient + $this->form_fields;
		}

		/**
		 * Recipients; an empty setting means the site admin address.
		 *
		 * @return string
		 */
		public function get_recipient() {
			if ( '' === trim( (string) $this->recipient ) ) {
				$this->recipient = (string) get_option( 'admin_email' );
			}
			return parent::get_recipient();
		}

		/**
		 * Default email subject.
		 *
		 * @return string
		 */
		public function get_default_subject() {
			/* translators: Email subject placeholders: {site_title} is the store name, {document_count} is e.g. "3 documents". */
			return __( '[{site_title}] Invoicing problem: {document_count}', 'semiauto-invoicing' );
		}

		/**
		 * Default email heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			/* translators: Email heading placeholder: {document_count} is e.g. "3 documents". */
			return __( 'Needs your attention: {document_count}', 'semiauto-invoicing' );
		}

		/**
		 * Email subject, stripped of line breaks and control characters (header injection defense).
		 *
		 * @return string
		 */
		public function get_subject() {
			$this->set_document_count();
			return sanitize_text_field( parent::get_subject() );
		}

		/**
		 * Sends the summary.
		 *
		 * @param array[] $problems Problems with document, status, reason, fix and url.
		 * @return bool Whether the email was sent.
		 */
		public function trigger( $problems ) {
			if ( ! is_array( $problems ) || empty( $problems ) || ! $this->is_enabled() || ! $this->get_recipient() ) {
				return false;
			}

			$this->problems = array_values( $problems );
			$this->object   = null;

			$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			$this->problems = array();
			return $sent;
		}

		/**
		 * HTML email content.
		 *
		 * @return string
		 */
		public function get_content_html() {
			return wc_get_template_html( $this->template_html, $this->get_template_args( false ), '', $this->template_base );
		}

		/**
		 * Plain text email content.
		 *
		 * @return string
		 */
		public function get_content_plain() {
			return wc_get_template_html( $this->template_plain, $this->get_template_args( true ), '', $this->template_base );
		}

		/**
		 * Template variables.
		 *
		 * @param bool $plain_text Plain text version.
		 * @return array
		 */
		private function get_template_args( $plain_text ) {
			$this->set_document_count();
			$problems = $this->get_listed_problems();
			return array(
				'problems'           => array_slice( $problems, 0, self::LIST_LIMIT ),
				'more'               => max( 0, count( $problems ) - self::LIST_LIMIT ),
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => true,
				'plain_text'         => $plain_text,
				'email'              => $this,
			);
		}

		/**
		 * Fills the {document_count} placeholder.
		 */
		private function set_document_count() {
			$count = count( $this->get_listed_problems() );
			/* translators: %d: number of documents */
			$this->placeholders['{document_count}'] = sprintf( _n( '%d document', '%d documents', $count, 'semiauto-invoicing' ), $count );
		}

		/**
		 * Problems of this email; WooCommerce's email preview has none, so it shows an example.
		 *
		 * @return array[]
		 */
		private function get_listed_problems() {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter: true while the settings screen previews an email.
			if ( ! empty( $this->problems ) || ! apply_filters( 'woocommerce_is_email_preview', false ) ) {
				return $this->problems;
			}
			return array(
				array(
					/* translators: 1: document, 2: order number */
					'document' => sprintf( __( '%1$s for order #%2$s', 'semiauto-invoicing' ), __( 'A4 invoice', 'semiauto-invoicing' ), '12345' ),
					'status'   => __( 'Not created', 'semiauto-invoicing' ),
					'reason'   => __( 'Example: the file could not be saved on the server.', 'semiauto-invoicing' ),
					'fix'      => __( 'Open the order and create the document again.', 'semiauto-invoicing' ),
					'url'      => admin_url( 'admin.php?page=wc-orders' ),
				),
			);
		}
	}
}
