<?php
/**
 * Private link of a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Link' ) ) {
	/**
	 * One link for the whole life of a quote: it shows the version the shop sent last, and stays the same when the quote
	 * becomes an order. It holds the ID of the order and a random key of 256 bits, and no personal data.
	 */
	class OG_PSR_Quote_Link {

		const QUERY = 'ogpsr_quote';
		const META  = '_ogpsr_quote_key';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_filter( 'ogpsr_quote_settings', array( __CLASS__, 'add_settings' ), 10, 2 );
			add_filter( 'ogpsr_quote_answer_url', array( __CLASS__, 'filter_url' ), 10, 2 );
		}

		/**
		 * Settings of the online part, after those of the quotes.
		 *
		 * @param array[]           $settings Settings.
		 * @param OG_PSR_Type_Quote $type     Type.
		 * @return array[]
		 */
		public static function add_settings( $settings, $type ) {
			return array_merge(
				(array) $settings,
				array(
					array(
						'title' => __( 'Online answers', 'semiauto-invoicing' ),
						'type'  => 'title',
						'desc'  => __( 'Every quote you send gets its own private link. On that page the customer reads the quote and accepts or declines it. The link stays the same when the quote becomes an order.', 'semiauto-invoicing' ),
						'id'    => 'ogpsr_sales_quote_online_section',
					),
					array(
						'title'   => __( 'Private link', 'semiauto-invoicing' ),
						'id'      => $type->get_option_name( 'link' ),
						'type'    => 'select',
						'default' => 'yes',
						'options' => array(
							'yes' => __( 'Add it to the e-mail and the customer account', 'semiauto-invoicing' ),
							'no'  => __( 'Off: customers answer by e-mail', 'semiauto-invoicing' ),
						),
						'desc'    => __( 'When you switch it off, links you have already sent stop working.', 'semiauto-invoicing' ),
					),
					array(
						'title'   => __( 'Accept online', 'semiauto-invoicing' ),
						'id'      => $type->get_option_name( 'accept' ),
						'type'    => 'select',
						'default' => 'business',
						'options' => array(
							'no'       => __( 'Nobody', 'semiauto-invoicing' ),
							'business' => __( 'Companies (with a company name or tax number)', 'semiauto-invoicing' ),
							'all'      => __( 'Companies and private customers', 'semiauto-invoicing' ),
						),
						'desc'    => __( 'Accepting is binding, so the button says that the customer orders with an obligation to pay. In the EU, private customers must also find an online function to withdraw from the contract. WooCommerce has one: WooCommerce > Settings > Advanced > Features > Order withdrawal.', 'semiauto-invoicing' ),
					),
					array(
						'title'   => __( 'Page about the right of withdrawal', 'semiauto-invoicing' ),
						'id'      => $type->get_option_name( 'info' ),
						'type'    => 'select',
						'default' => '',
						'options' => self::get_pages(),
						'desc'    => __( 'For private customers in the European Economic Area and the United Kingdom. It is linked on the page of the quote, and its text is part of the confirmation e-mail.', 'semiauto-invoicing' ),
					),
					array(
						'title'             => __( 'Terms for quotes', 'semiauto-invoicing' ),
						'id'                => $type->get_option_name( 'terms' ),
						'type'              => 'textarea',
						'default'           => '',
						'custom_attributes' => array( 'rows' => 6 ),
						'desc'              => __( 'Shown in full on the page of the quote. Customers have to tick that they read and accept them; the text they accepted is kept with the order and is part of the confirmation e-mail. Leave it empty to use the terms page of WooCommerce.', 'semiauto-invoicing' ),
					),
					array(
						'type' => 'sectionend',
						'id'   => 'ogpsr_sales_quote_online_section',
					),
				)
			);
		}

		/**
		 * Published pages of the shop.
		 *
		 * @return array<int|string, string>
		 */
		private static function get_pages() {
			static $pages = null;
			if ( null !== $pages ) {
				return $pages;
			}
			$pages = array( '' => __( 'None', 'semiauto-invoicing' ) );
			foreach ( is_admin() ? get_pages( array( 'post_status' => 'publish' ) ) : array() as $page ) {
				$pages[ $page->ID ] = $page->post_title;
			}
			return $pages;
		}

		/**
		 * Value of a setting.
		 *
		 * @param string $key link, accept, info or terms.
		 * @return string
		 */
		public static function get_setting( $key ) {
			$type = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID );
			return $type ? $type->get_setting( $key ) : '';
		}

		/**
		 * Whether the links work.
		 *
		 * @return bool
		 */
		public static function is_enabled() {
			return 'yes' === self::get_setting( 'link' );
		}

		/**
		 * Address for the e-mail and the customer's account.
		 *
		 * @param string                $url      Address.
		 * @param OG_PSR_Sales_Document $document Quote.
		 * @return string
		 */
		public static function filter_url( $url, $document ) {
			$order = $document instanceof OG_PSR_Sales_Document ? wc_get_order( $document->get_order_id() ) : false;
			return $order instanceof WC_Order ? self::get_url( $order ) : $url;
		}

		/**
		 * Address of the page of a quote. The key is made when it is needed for the first time.
		 *
		 * @param WC_Order $order Order.
		 * @return string '' when the links are off or the personal data was erased.
		 */
		public static function get_url( WC_Order $order ) {
			if ( ! self::is_enabled() || '' === OG_PSR_Quotes::get_mark( $order ) || OG_PSR_PDF_Generator::is_personal_data_erased( $order ) ) {
				return '';
			}
			$key = self::get_key( $order );
			return '' !== $key ? add_query_arg( self::QUERY, $order->get_id() . '-' . $key, home_url( '/' ) ) : '';
		}

		/**
		 * Key of a quote.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		private static function get_key( WC_Order $order ) {
			$key = (string) $order->get_meta( self::META );
			if ( '' !== $key ) {
				return $key;
			}
			$lock = 'quote_key_' . $order->get_id();
			if ( ! OG_PSR_Sales_Document_Numbering::lock( $lock ) ) {
				return '';
			}
			try {
				// Another request may have made it in the meantime.
				$order->read_meta_data( true );
				$key = (string) $order->get_meta( self::META );
				if ( '' === $key ) {
					$key = bin2hex( random_bytes( 32 ) );
					$order->update_meta_data( self::META, $key );
					$order->save_meta_data();
				}
				return $key;
			} finally {
				OG_PSR_Sales_Document_Numbering::unlock( $lock );
			}
		}

		/**
		 * Order of an address. Why an address does not work is never told.
		 *
		 * @param string $value Value from the address.
		 * @return WC_Order|null
		 */
		public static function find( $value ) {
			if ( 1 !== preg_match( '/^(\d{1,20})-([a-f0-9]{64})$/D', (string) $value, $match ) || ! self::is_enabled() ) {
				return null;
			}
			$order = wc_get_order( (int) $match[1] );
			$key   = $order instanceof WC_Order ? (string) $order->get_meta( self::META ) : '';
			if ( '' === $key || ! hash_equals( $key, $match[2] ) || '' === OG_PSR_Quotes::get_mark( $order ) || $order->has_status( 'trash' ) || OG_PSR_PDF_Generator::is_personal_data_erased( $order ) ) {
				return null;
			}
			return $order;
		}
	}
}
