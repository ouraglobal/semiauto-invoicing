<?php
/**
 * E-mail with a payment reminder (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/email-reminder.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var string   $number
 * @var string   $order_number
 * @var string   $invoice_number
 * @var string   $part
 * @var string   $customer_name
 * @var string   $intro
 * @var string   $amount
 * @var string   $due
 * @var string   $pay_by
 * @var string   $reference
 * @var array[]  $bank
 * @var string   $link
 * @var string   $note
 * @var array    $seller
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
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

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_header', $email_heading, $email );

/* translators: %s: customer name */
echo '<p>' . esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . '</p>';
echo '<p>' . esc_html( $intro ) . '</p><p>';
foreach ( array_filter( $ogpsr_rows, 'strlen' ) as $ogpsr_label => $ogpsr_value ) {
	echo esc_html( $ogpsr_label ) . ': <strong>' . esc_html( $ogpsr_value ) . '</strong><br>';
}
echo '</p>';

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
/* translators: %s: document number */
echo '<p>' . esc_html( sprintf( __( 'The reminder %s is attached as a PDF. If you have paid in the meantime, please ignore this e-mail.', 'semiauto-invoicing' ), $number ) ) . '</p>';

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}
if ( ! empty( $seller['name'] ) ) {
	echo '<p>' . implode( '<br>', array_map( 'esc_html', array_merge( array( $seller['name'] ), (array) $seller['lines'] ) ) ) . '</p>';
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
