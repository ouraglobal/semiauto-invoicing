<?php
/**
 * E-mail with a payment request (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/email-payment-request.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var string   $number
 * @var string   $order_number
 * @var string   $customer_name
 * @var string   $amount
 * @var string   $due
 * @var bool     $was_due
 * @var string   $reference
 * @var array[]  $bank
 * @var string   $link
 * @var string   $note
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_header', $email_heading, $email );

/* translators: %s: customer name */
echo '<p>' . esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . '</p>';
/* translators: 1: order number, 2: document number */
echo '<p>' . esc_html( sprintf( __( 'Please pay your order #%1$s. The payment request %2$s is attached as a PDF.', 'semiauto-invoicing' ), $order_number, $number ) ) . '</p><p>';
if ( '' !== $amount ) {
	/* translators: %s: amount */
	echo '<strong>' . esc_html( sprintf( __( 'Amount to pay: %s', 'semiauto-invoicing' ), $amount ) ) . '</strong><br>';
}
if ( '' !== $due ) {
	/* translators: %s: date */
	echo esc_html( sprintf( $was_due ? __( 'It was due on %s.', 'semiauto-invoicing' ) : __( 'Please pay by: %s', 'semiauto-invoicing' ), $due ) ) . '<br>';
}
/* translators: %s: payment reference */
echo '<strong>' . esc_html( sprintf( __( 'Payment reference: %s', 'semiauto-invoicing' ), $reference ) ) . '</strong></p>';

foreach ( $bank as $ogpsr_account ) {
	echo '<p>';
	foreach ( $ogpsr_account as $ogpsr_label => $ogpsr_value ) {
		echo esc_html( $ogpsr_label . ': ' . $ogpsr_value ) . '<br>';
	}
	echo '</p>';
}
if ( '' !== $link ) {
	echo '<p><a href="' . esc_url( $link ) . '">' . esc_html__( 'Pay online', 'semiauto-invoicing' ) . '</a></p>';
}
if ( '' !== $note ) {
	echo '<p>' . nl2br( esc_html( $note ) ) . '</p>';
}

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
