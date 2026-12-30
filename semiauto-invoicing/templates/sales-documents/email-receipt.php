<?php
/**
 * E-mail with a receipt (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/email-receipt.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var string   $number
 * @var string   $order_number
 * @var string   $customer_name
 * @var string   $paid
 * @var string   $paid_on
 * @var string   $open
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
/* translators: %s: order number */
echo '<p>' . esc_html( sprintf( __( 'We have received your payment for order #%s. Your receipt is attached as a PDF.', 'semiauto-invoicing' ), $order_number ) ) . '</p><p>';
/* translators: %s: document number */
echo esc_html( sprintf( __( 'Receipt: %s', 'semiauto-invoicing' ), $number ) );
if ( '' !== $paid ) {
	/* translators: %s: amount */
	echo '<br>' . esc_html( sprintf( __( 'Amount received: %s', 'semiauto-invoicing' ), $paid ) );
}
if ( '' !== $paid_on ) {
	/* translators: %s: date */
	echo '<br>' . esc_html( sprintf( __( 'Paid on: %s', 'semiauto-invoicing' ), $paid_on ) );
}
if ( '' !== $open ) {
	/* translators: %s: amount */
	echo '<br><strong>' . esc_html( sprintf( __( 'Still open: %s', 'semiauto-invoicing' ), $open ) ) . '</strong>';
}
echo '</p>';

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
