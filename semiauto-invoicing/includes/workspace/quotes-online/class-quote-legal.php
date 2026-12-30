<?php
/**
 * Rules of online orders that a quote accepted on the web has to follow.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Legal' ) ) {
	/**
	 * Words of the button, pages the customer needs and what a private customer has to get.
	 *
	 * Sources: Directive 2011/83/EU, Articles 6, 8, 11a and 16 (the same in all member states, Article 4); Directive 2000/31/EC,
	 * Articles 10 and 11; Norwegian Cancellation Act, sections 16 to 18; Swiss UCA, Article 3(1)(s); United Kingdom SI 2013/3134,
	 * regulation 14; Japanese Act on Specified Commercial Transactions, Article 12-6; Malaysian Consumer Protection (Electronic
	 * Trade Transactions) Regulations 2024, regulation 6; Singapore ETA, section 16; Australian ETA, section 15D; UAE Federal
	 * Decree-Law 14/2023, Articles 5 and 6.
	 */
	class OG_PSR_Quote_Legal {

		/**
		 * Words of the button as printed in Article 8(2) of Directive 2011/83/EU in each language; Norwegian from section 16 of
		 * the Cancellation Act.
		 */
		const BUTTON = array(
			'bg' => 'Поръчка със задължение за плащане',
			'cs' => 'Objednávka zavazující k platbě',
			'da' => 'Ordre med betalingsforpligtelse',
			'de' => 'Zahlungspflichtig bestellen',
			'el' => 'Παραγγελία με υποχρέωση πληρωμής',
			'en' => 'Order with obligation to pay',
			'es' => 'Pedido con obligación de pago',
			'et' => 'Tellimus koos maksekohustusega',
			'fi' => 'Tilaukseen liittyy maksuvelvollisuus',
			'fr' => 'Commande avec obligation de paiement',
			'hr' => 'Narudžba s obvezom plaćanja',
			'hu' => 'Fizetési kötelezettséggel járó megrendelés',
			'it' => 'Ordine con obbligo di pagare',
			'lt' => 'Užsakymas su mokėjimo pareiga',
			'lv' => 'Pasūtījums ar pienākumu maksāt',
			'mt' => 'Ordni b\'obbligu ta’ pagament',
			'nb' => 'Bestilling med forpliktelse til å betale',
			'nl' => 'Bestelling met betalingsverplichting',
			'pl' => 'Zamówienie z obowiązkiem zapłaty',
			'pt' => 'Encomenda com obrigação de pagar',
			'ro' => 'Comandă ce implică o obligație de plată',
			'sk' => 'Objednávka s povinnosťou platby',
			'sl' => 'Naročilo z obveznostjo plačila',
			'sv' => 'Beställning förenad med betalningsskyldighet',
		);

		/**
		 * Words of the button.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		public static function get_button( WC_Order $order ) {
			$language = strtolower( substr( determine_locale(), 0, 2 ) );
			$label    = self::BUTTON[ $language ] ?? __( 'Order with obligation to pay', 'semiauto-invoicing' );
			/**
			 * Filters the words of the button with which a customer accepts a quote. They must say that the customer has to pay.
			 *
			 * @param string   $label Words.
			 * @param WC_Order $order Order.
			 */
			return (string) apply_filters( 'ogpsr_quote_accept_label', $label, $order );
		}

		/**
		 * Whether the customer orders as a company.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		public static function is_business( WC_Order $order ) {
			return '' !== trim( (string) $order->get_billing_company() ) || '' !== trim( (string) $order->get_meta( '_vat_number' ) );
		}

		/**
		 * Whether the customer is a private person with a right of withdrawal: European Economic Area and United Kingdom.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		public static function has_withdrawal_right( WC_Order $order ) {
			return ! self::is_business( $order ) && in_array( $order->get_billing_country(), array_merge( WC()->countries->get_european_union_countries(), array( 'GB', 'IS', 'LI', 'NO' ) ), true );
		}

		/**
		 * Page with the shop's terms.
		 *
		 * @return int Page ID, 0 without one.
		 */
		public static function get_terms_page() {
			return self::get_public_page( (int) wc_terms_and_conditions_page_id() );
		}

		/**
		 * Terms the customer has to accept: the text for quotes, else the terms page of WooCommerce.
		 *
		 * @return array|null text, link and mark; the mark changes with the text. Null without terms.
		 */
		public static function get_terms() {
			$text = trim( str_replace( "\r\n", "\n", OG_PSR_Quote_Link::get_setting( 'terms' ) ) );
			$page = '' === $text ? self::get_terms_page() : 0;
			if ( '' === $text && 0 === $page ) {
				return null;
			}
			$link = $page > 0 ? (string) get_permalink( $page ) : '';
			$text = $page > 0 ? self::get_page_text( $page ) : wp_strip_all_tags( $text );
			return array(
				'text' => $text,
				'link' => $link,
				'mark' => hash( 'sha256', $page . "\n" . $text ),
			);
		}

		/**
		 * Page about the right of withdrawal.
		 *
		 * @return int Page ID, 0 without one.
		 */
		public static function get_info_page() {
			return self::get_public_page( (int) OG_PSR_Quote_Link::get_setting( 'info' ) );
		}

		/**
		 * A page only when visitors can read it.
		 *
		 * @param int $page Page ID.
		 * @return int
		 */
		private static function get_public_page( $page ) {
			return $page > 0 && 'publish' === get_post_status( $page ) ? $page : 0;
		}

		/**
		 * Text of a page for the confirmation: the customer must be able to keep it, and a link can change.
		 *
		 * @param int $page Page ID.
		 * @return string Plain text.
		 */
		public static function get_page_text( $page ) {
			$post = $page > 0 ? get_post( $page ) : null;
			if ( ! $post ) {
				return '';
			}
			$html = (string) preg_replace( '~</(p|div|h[1-6]|li|tr)>|<br\s*/?>~i', "$0\n", strip_shortcodes( do_blocks( $post->post_content ) ) );
			return trim( (string) preg_replace( "/\n\s*\n+/", "\n\n", html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
		}

		/**
		 * WooCommerce's page on which a private customer withdraws from a contract.
		 *
		 * @return string Address, '' when it is switched off.
		 */
		public static function get_withdrawal_url() {
			$url = '';
			if ( class_exists( 'Automattic\WooCommerce\Utilities\FeaturesUtil' ) && Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled( 'order_withdrawal' ) ) {
				$slug = (string) ( WC()->query->get_query_vars()['order-withdrawal'] ?? '' );
				$page = (string) wc_get_page_permalink( 'myaccount', '' );
				$url  = '' !== $slug && '' !== $page ? wc_get_endpoint_url( $slug, '', $page ) : '';
			}
			/**
			 * Filters the page on which private customers withdraw from a contract, for shops with another solution.
			 *
			 * @param string $url Address, '' for none.
			 */
			return (string) apply_filters( 'ogpsr_quote_withdrawal_url', $url );
		}

		/**
		 * What the shop still has to set up before this private customer accepts online.
		 *
		 * @param WC_Order $order Order.
		 * @return string[]
		 */
		public static function get_missing( WC_Order $order ) {
			$missing = array();
			if ( ! self::has_withdrawal_right( $order ) || ! OG_PSR_Quote_Answers::may_accept( $order ) ) {
				return $missing;
			}
			if ( 0 === self::get_info_page() ) {
				$missing[] = __( 'Choose your page about the right of withdrawal in the settings of the quotes.', 'semiauto-invoicing' );
			}
			// Article 11a of Directive 2011/83/EU, applied from 19 June 2026.
			if ( in_array( $order->get_billing_country(), WC()->countries->get_european_union_countries(), true ) && '' === self::get_withdrawal_url() ) {
				$missing[] = __( 'Switch on "Order withdrawal" under WooCommerce > Settings > Advanced > Features.', 'semiauto-invoicing' );
			}
			return $missing;
		}

		/**
		 * Request to begin before the withdrawal period ends (Articles 8(8) and 16(a) and (m) of Directive 2011/83/EU).
		 *
		 * @param WC_Order $order Order.
		 * @return string '' when the quote has goods only.
		 */
		public static function get_early_request( WC_Order $order ) {
			if ( ! self::has_withdrawal_right( $order ) ) {
				return '';
			}
			$is_service = array() !== $order->get_items( 'fee' );
			foreach ( $order->get_items() as $item ) {
				$product = $item->get_product();
				if ( $product && $product->is_downloadable() ) {
					return __( 'Please deliver digital content before the withdrawal period ends. I know that I lose my right of withdrawal when the delivery begins.', 'semiauto-invoicing' );
				}
				$is_service = $is_service || ! $product || $product->is_virtual();
			}
			return $is_service ? __( 'Please begin with services before the withdrawal period ends. I know that I lose my right of withdrawal when the service is fully performed, and that I pay for the part already performed if I withdraw before that.', 'semiauto-invoicing' ) : '';
		}
	}
}
