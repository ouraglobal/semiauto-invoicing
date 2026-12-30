<?php
/**
 * E-mail with a payment reminder (plain text).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/plain/email-reminder.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var string  $number
 * @var string  $order_number
 * @var string  $invoice_number
 * @var string  $part
 * @var string  $customer_name
 * @var string  $intro
 * @var string  $amount
 * @var string  $due
 * @var string  $pay_by
 * @var string  $reference
 * @var array[] $bank
 * @var string  $link
 * @var string  $note
 * @var array   $seller
 * @var string  $email_heading
 * @var string  $additional_content
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ogpsr_rows = array(
	__( 'Order', 'semiauto-invoicing' )             => '#' . $order_number,
	__( 'Invoice', 'semiauto-invoicing' )           => $invoice_number,
	__( 'Payment', 'semiauto-invoicing' )           => $part,
	__( 'Was due on', 'semiauto-invoicing' )        => $due,
	__( 'Amount to pay', 'semiauto-invoicing' )     => $amount,
	__( 'Please pay by', 'semiauto-invoicing' )     => $pay_by,
	__( 'Payment reference', 'semiauto-invoicing' ) => $reference,
);

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: customer name */
echo esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . "\n\n";
echo esc_html( $intro ) . "\n\n";
foreach ( array_filter( $ogpsr_rows, 'strlen' ) as $ogpsr_label => $ogpsr_value ) {
	echo esc_html( $ogpsr_label . ': ' . $ogpsr_value ) . "\n";
}
echo "\n";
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
/* translators: %s: document number */
echo esc_html( sprintf( __( 'The reminder %s is attached as a PDF. If you have paid in the meantime, please ignore this e-mail.', 'semiauto-invoicing' ), $number ) ) . "\n\n";
if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}
if ( ! empty( $seller['name'] ) ) {
	echo esc_html( implode( "\n", array_merge( array( $seller['name'] ), (array) $seller['lines'] ) ) ) . "\n\n";
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email filter.
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
