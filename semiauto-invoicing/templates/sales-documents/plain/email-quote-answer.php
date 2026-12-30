<?php
/**
 * Answer of a customer to a quote, to the shop (plain text).
 *
 * @package SemiAutoInvoicing
 *
 * @var string     $kind
 * @var string     $number
 * @var string     $customer_name
 * @var array      $content
 * @var array|null $entry
 * @var string     $text
 * @var string     $next_step
 * @var string     $link
 * @var string     $shop_link
 * @var bool       $is_order
 * @var string     $pay_link
 * @var string     $withdrawal_link
 * @var string     $email_heading
 * @var string     $additional_content
 * @var WC_Email   $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: 1: kind of the answer, 2: document number, 3: customer name */
echo esc_html( sprintf( __( '%1$s: %2$s, %3$s', 'semiauto-invoicing' ), $entry ? OG_PSR_Quote_Trail::get_title( $entry ) : '', $number, $customer_name ) ) . "\n\n";
if ( $entry && '' !== $entry['name'] ) {
	/* translators: %s: name the customer entered */
	echo esc_html( sprintf( __( 'Accepted by: %s', 'semiauto-invoicing' ), $entry['name'] ) ) . "\n\n";
}
if ( '' !== (string) ( $content['amount'] ?? '' ) ) {
	/* translators: %s: amount */
	echo esc_html( sprintf( __( 'Total: %s', 'semiauto-invoicing' ), $content['amount'] ) ) . "\n\n";
}
if ( $entry && '' !== $entry['text'] ) {
	if ( OG_PSR_Quote_Trail::ACCEPTED === $entry['kind'] ) {
		echo esc_html__( 'The customer also agreed to this:', 'semiauto-invoicing' ) . "\n";
	}
	echo esc_html( $entry['text'] ) . "\n\n";
}
if ( '' !== $next_step ) {
	echo esc_html( $next_step ) . "\n\n";
}
echo esc_html__( 'Open the quote:', 'semiauto-invoicing' ) . "\n" . esc_url_raw( $shop_link ) . "\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email filter.
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
