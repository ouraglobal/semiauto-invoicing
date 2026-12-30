<?php
/**
 * Confirmation of an accepted quote, to the customer (plain text).
 *
 * @package SemiAutoInvoicing
 *
 * @var string     $kind
 * @var string     $number
 * @var string     $customer_name
 * @var array      $content
 * @var array|null $entry
 * @var string     $text
 * @var string     $link
 * @var string     $shop_link
 * @var bool       $is_order
 * @var string     $pay_link
 * @var string     $withdrawal_link
 * @var string[]   $texts            Texts the customer has to keep, by title.
 * @var string     $email_heading
 * @var string     $additional_content
 * @var WC_Email   $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: customer name */
echo esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . "\n\n";
/* translators: %s: document number */
echo esc_html( sprintf( __( 'We received your acceptance of quote %s. This e-mail is your confirmation.', 'semiauto-invoicing' ), $number ) ) . "\n\n";
if ( $entry ) {
	/* translators: 1: name, 2: date and time */
	echo esc_html( sprintf( __( 'Accepted by %1$s on %2$s', 'semiauto-invoicing' ), $entry['name'], OG_PSR_Quote_Trail::get_when( $entry ) ) ) . "\n\n";
	if ( '' !== $entry['text'] ) {
		echo esc_html( $entry['text'] ) . "\n\n";
	}
}
foreach ( (array) ( $content['items'] ?? array() ) as $ogpsr_line ) {
	echo esc_html( $ogpsr_line['quantity'] . ' x ' . $ogpsr_line['name'] . ': ' . $ogpsr_line['amount'] ) . "\n";
}
foreach ( (array) ( $content['rows'] ?? array() ) as $ogpsr_row ) {
	echo esc_html( $ogpsr_row['label'] . ' ' . $ogpsr_row['amount'] ) . "\n";
}
/* translators: %s: amount */
echo esc_html( sprintf( __( 'Total: %s', 'semiauto-invoicing' ), (string) ( $content['amount'] ?? '' ) ) ) . "\n\n";
echo esc_html( $is_order ? __( 'Your order is placed.', 'semiauto-invoicing' ) : __( 'We prepare your order and contact you about the next steps.', 'semiauto-invoicing' ) ) . "\n\n";
if ( '' !== $pay_link ) {
	echo esc_html__( 'Pay now', 'semiauto-invoicing' ) . ":\n" . esc_url_raw( $pay_link ) . "\n\n";
}
if ( '' !== $link ) {
	echo esc_html__( 'Open your quote', 'semiauto-invoicing' ) . ":\n" . esc_url_raw( $link ) . "\n\n";
}
if ( '' !== $withdrawal_link ) {
	echo esc_html__( 'Withdraw from the contract', 'semiauto-invoicing' ) . ":\n" . esc_url_raw( $withdrawal_link ) . "\n\n";
}
foreach ( $texts as $ogpsr_title => $ogpsr_text ) {
	echo esc_html( $ogpsr_title ) . "\n\n" . esc_html( $ogpsr_text ) . "\n\n";
}

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email filter.
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
