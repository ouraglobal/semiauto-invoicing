<?php
/**
 * Confirmation of an accepted quote, to the customer (HTML).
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

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_header', $email_heading, $email );

/* translators: %s: customer name */
echo '<p>' . esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . '</p>';
/* translators: %s: document number */
echo '<p>' . esc_html( sprintf( __( 'We received your acceptance of quote %s. This e-mail is your confirmation.', 'semiauto-invoicing' ), $number ) ) . '</p>';
if ( $entry ) {
	/* translators: 1: name, 2: date and time */
	echo '<p>' . esc_html( sprintf( __( 'Accepted by %1$s on %2$s', 'semiauto-invoicing' ), $entry['name'], OG_PSR_Quote_Trail::get_when( $entry ) ) ) . '</p>';
	if ( '' !== $entry['text'] ) {
		echo '<blockquote>' . esc_html( $entry['text'] ) . '</blockquote>';
	}
}
echo '<ul>';
foreach ( (array) ( $content['items'] ?? array() ) as $ogpsr_line ) {
	echo '<li>' . esc_html( $ogpsr_line['quantity'] . ' × ' . $ogpsr_line['name'] . ': ' . $ogpsr_line['amount'] ) . '</li>';
}
echo '</ul><p>';
foreach ( (array) ( $content['rows'] ?? array() ) as $ogpsr_row ) {
	echo esc_html( $ogpsr_row['label'] . ' ' . $ogpsr_row['amount'] ) . '<br>';
}
/* translators: %s: amount */
echo '<strong>' . esc_html( sprintf( __( 'Total: %s', 'semiauto-invoicing' ), (string) ( $content['amount'] ?? '' ) ) ) . '</strong></p>';
echo '<p>' . esc_html( $is_order ? __( 'Your order is placed.', 'semiauto-invoicing' ) : __( 'We prepare your order and contact you about the next steps.', 'semiauto-invoicing' ) ) . '</p>';
if ( '' !== $pay_link ) {
	echo '<p><a class="link" href="' . esc_url( $pay_link ) . '">' . esc_html__( 'Pay now', 'semiauto-invoicing' ) . '</a></p>';
}
if ( '' !== $link ) {
	echo '<p><a class="link" href="' . esc_url( $link ) . '">' . esc_html__( 'Open your quote', 'semiauto-invoicing' ) . '</a></p>';
}
if ( '' !== $withdrawal_link ) {
	echo '<p><a class="link" href="' . esc_url( $withdrawal_link ) . '">' . esc_html__( 'Withdraw from the contract', 'semiauto-invoicing' ) . '</a></p>';
}
foreach ( $texts as $ogpsr_title => $ogpsr_text ) {
	echo '<h2>' . esc_html( $ogpsr_title ) . '</h2>' . wp_kses_post( wpautop( esc_html( $ogpsr_text ) ) );
}

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
