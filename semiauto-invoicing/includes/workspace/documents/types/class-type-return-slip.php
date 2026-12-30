<?php
/**
 * Return slip: goes into the parcel when goods come back, A4.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Type_Return_Slip' ) ) {
	/**
	 * Tells the customer where to send goods, and the shop what comes back and why. It names no deadline of its own: those
	 * differ by country and are set by the shop. Sources: bin/docs/RETURNS_AND_MANUAL_INVOICE_RULES_2026-12-29.md.
	 */
	class OG_PSR_Type_Return_Slip extends OG_PSR_Type_Parcel_Document {

		/**
		 * Type ID.
		 */
		const ID = 'return_slip';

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
			return __( 'Return slip', 'semiauto-invoicing' );
		}

		/**
		 * Purpose.
		 *
		 * @return string
		 */
		public function get_purpose() {
			return __( 'Let the customer send goods back', 'semiauto-invoicing' );
		}

		/**
		 * Icon.
		 *
		 * @return string
		 */
		public function get_icon() {
			return 'dashicons-undo';
		}

		/**
		 * Default prefix.
		 *
		 * @return string
		 */
		public function get_default_prefix() {
			return 'RS-';
		}

		/**
		 * E-mail.
		 *
		 * @return string
		 */
		public function get_email_id() {
			return 'ogpsr_sales_return_slip';
		}

		/**
		 * Template.
		 *
		 * @return string
		 */
		public function get_template() {
			return OG_PSR_PATH . 'templates/sales-documents/return-slip.php';
		}

		/**
		 * Needs goods the customer still has, and an address to send them to.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		protected function check( OG_PSR_Document_Source $source ) {
			$order   = $source->get_order();
			$refusal = self::get_common_refusal( $order );
			if ( null !== $refusal ) {
				return $refusal;
			}
			if ( ! $this->get_items( $order, true ) ) {
				return new WP_Error( 'ogpsr_no_goods', __( 'There are no goods to send back: everything in this order is virtual or refunded.', 'semiauto-invoicing' ) );
			}
			if ( ! $this->get_return_address() ) {
				return new WP_Error( 'ogpsr_no_return_address', __( 'The customer would not know where to send the goods. Enter a return address in the settings of the return slip, or your business address in the settings of the plugin.', 'semiauto-invoicing' ) );
			}
			return null;
		}

		/**
		 * Parts.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		protected function get_parts( OG_PSR_Document_Source $source ) {
			$order = $source->get_order();
			return array(
				'items'        => $this->get_items( $order, true ),
				'from'         => self::get_delivery_address( $order ),
				'to'           => $this->get_return_address(),
				'contact'      => trim( (string) OG_PSR_Settings::get( 'ogpsr_business_contact' ) ),
				'instructions' => trim( $this->get_setting( 'instructions' ) ),
				'withdrawal'   => $this->has_withdrawal( $order ),
			);
		}

		/**
		 * What is printed.
		 *
		 * @param WC_Order $order Order.
		 * @return array
		 */
		protected function get_printed( WC_Order $order ) {
			return array( self::get_delivery_fields( $order ), get_option( $this->get_option_name( 'address' ), '' ), get_option( $this->get_option_name( 'instructions' ) ), $this->has_withdrawal( $order ) );
		}

		/**
		 * Settings.
		 *
		 * @return array[]
		 */
		public function get_settings() {
			return array_merge(
				array(
					array(
						'title' => __( 'Return slip', 'semiauto-invoicing' ),
						'type'  => 'title',
						'desc'  => __( 'One A4 page the customer puts into the parcel when goods come back: both addresses, the items and what you should do. It changes nothing in the order; refunds are made in WooCommerce as usual.', 'semiauto-invoicing' ),
						'id'    => 'ogpsr_sales_return_slip_section',
					),
					array(
						'title'       => __( 'Return address', 'semiauto-invoicing' ),
						'id'          => $this->get_option_name( 'address' ),
						'type'        => 'textarea',
						'default'     => '',
						'css'         => '',
						'placeholder' => __( 'Your business address', 'semiauto-invoicing' ),
						'desc'        => __( 'Only when returns go to another address, for example a warehouse. One line per row, with the name.', 'semiauto-invoicing' ),
					),
					array(
						'title'   => __( 'Instructions', 'semiauto-invoicing' ),
						'id'      => $this->get_option_name( 'instructions' ),
						'type'    => 'textarea',
						'default' => __( 'Enter how many pieces you are sending back and tick what we should do. Put this page into the parcel and send it to the return address. Keep the proof of postage until your return is settled.', 'semiauto-invoicing' ),
						'desc'    => __( 'You can add your return period and who pays the postage. Both must match your terms and the law of the customer\'s country.', 'semiauto-invoicing' ),
					),
					array(
						'title'   => __( 'Line for withdrawal from the contract', 'semiauto-invoicing' ),
						'id'      => $this->get_option_name( 'withdrawal' ),
						'type'    => 'select',
						'default' => 'auto',
						'options' => array(
							'auto'   => __( 'For private customers in the European Economic Area and the United Kingdom', 'semiauto-invoicing' ),
							'always' => __( 'Always', 'semiauto-invoicing' ),
							'never'  => __( 'Never', 'semiauto-invoicing' ),
						),
						'desc'    => __( 'Consumers there can withdraw from most online orders with a clear statement. Sending goods back without one is not a withdrawal, so the slip offers the statement to tick.', 'semiauto-invoicing' ),
					),
				),
				$this->get_number_settings(),
				array(
					array(
						'type' => 'sectionend',
						'id'   => 'ogpsr_sales_return_slip_section',
					),
				)
			);
		}

		/**
		 * Whether the slip offers the statement of withdrawal.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		private function has_withdrawal( WC_Order $order ) {
			$rule = $this->get_setting( 'withdrawal' );
			return 'always' === $rule || ( 'never' !== $rule && class_exists( 'OG_PSR_Quote_Legal' ) && OG_PSR_Quote_Legal::has_withdrawal_right( $order ) );
		}

		/**
		 * Address the goods go to: the one for returns, else the business address.
		 *
		 * @return string[] Lines, none when neither is complete.
		 */
		private function get_return_address() {
			$own = array_values( array_filter( array_map( 'trim', (array) preg_split( '~\R~u', $this->get_setting( 'address' ) ) ), 'strlen' ) );
			if ( $own ) {
				return $own;
			}
			$get = static function ( $key ) {
				return trim( (string) OG_PSR_Settings::get( 'ogpsr_business_' . $key ) );
			};
			if ( '' === $get( 'address' ) || '' === $get( 'city' ) . $get( 'postcode' ) ) {
				return array();
			}
			$name  = $get( 'name' );
			$lines = array(
				'' !== $name ? $name : OG_PSR_Order_Source::to_text( get_bloginfo( 'name' ) ),
				$get( 'address' ),
				$get( 'address_2' ),
				trim( $get( 'postcode' ) . ' ' . $get( 'city' ) ),
				OG_PSR_PDF_Generator::format_country_state( $get( 'country' ), $get( 'state' ) ),
			);
			return array_values( array_filter( $lines, 'strlen' ) );
		}
	}
}
