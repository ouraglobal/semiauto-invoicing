<?php
/**
 * E-mail with a payment request (plain text).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/plain/email-payment-request.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var string  $number
 * @var string  $order_number
 * @var string  $customer_name
 * @var string  $amount
 * @var string  $due
 * @var bool    $was_due
 * @var string  $reference
 * @var array[] $bank
 * @var string  $link
 * @var string  $note
 * @var string  $email_heading
 * @var string  $additional_content
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: customer name */
echo esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . "\n\n";
/* translators: 1: order number, 2: document number */
echo esc_html( sprintf( __( 'Please pay your order #%1$s. The payment request %2$s is attached as a PDF.', 'semiauto-invoicing' ), $order_number, $number ) ) . "\n\n";
if ( '' !== $amount ) {
	/* translators: %s: amount */
	echo esc_html( sprintf( __( 'Amount to pay: %s', 'semiauto-invoicing' ), $amount ) ) . "\n";
}
if ( '' !== $due ) {
	/* translators: %s: date */
	echo esc_html( sprintf( $was_due ? __( 'It was due on %s.', 'semiauto-invoicing' ) : __( 'Please pay by: %s', 'semiauto-invoicing' ), $due ) ) . "\n";
}
/* translators: %s: payment reference */
echo esc_html( sprintf( __( 'Payment reference: %s', 'semiauto-invoicing' ), $reference ) ) . "\n\n";
foreach ( $bank as $ogpsr_account ) {
	foreach ( $ogpsr_account as $ogpsr_label => $ogpsr_value ) {
		echo esc_html( $ogpsr_label . ': ' . $ogpsr_value ) . "\n";
	}
	echo "\n";
}
if ( '' !== $link ) {
	echo esc_html__( 'Pay online', 'semiauto-invoicing' ) . ': ' . esc_url( $link ) . "\n\n";
}
if ( '' !== $note ) {
	echo esc_html( $note ) . "\n\n";
}
if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email filter.
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
