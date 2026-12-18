<?php
/**
 * Invoicing problem email (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/ogpsr-admin-problem.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var array[]  $problems           Problems with document, status, reason, fix and url.
 * @var int      $more               Problems that are not listed.
 * @var string   $email_heading
 * @var string   $additional_content
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_header', $email_heading, $email );

echo '<p class="ogpsr-email-message">' . esc_html__( 'These documents were not created or delivered automatically. The orders themselves are not changed.', 'semiauto-invoicing' ) . '</p>';

foreach ( $problems as $ogpsr_problem ) {
	echo '<div class="ogpsr-email-problem">';
	echo '<p class="ogpsr-email-problem-title"><strong>' . esc_html( $ogpsr_problem['document'] ) . '</strong> &ndash; ' . esc_html( $ogpsr_problem['status'] ) . '</p>';
	echo '<p class="ogpsr-email-problem-text">' . esc_html( $ogpsr_problem['reason'] ) . '</p>';
	if ( '' !== $ogpsr_problem['fix'] ) {
		echo '<p class="ogpsr-email-problem-text"><strong>' . esc_html__( 'What to do:', 'semiauto-invoicing' ) . '</strong> ' . esc_html( $ogpsr_problem['fix'] ) . '</p>';
	}
	echo '<p class="ogpsr-email-problem-text"><a href="' . esc_url( $ogpsr_problem['url'] ) . '">' . esc_html__( 'Open the order', 'semiauto-invoicing' ) . '</a></p>';
	echo '</div>';
}

if ( $more > 0 ) {
	/* translators: %d: number of further problems */
	echo '<p class="ogpsr-email-message">' . esc_html( sprintf( _n( 'and %d more: see WooCommerce > Status > Logs, source semiauto-invoicing.', 'and %d more: see WooCommerce > Status > Logs, source semiauto-invoicing.', $more, 'semiauto-invoicing' ), $more ) ) . '</p>';
}

if ( $additional_content ) {
	echo '<div class="ogpsr-email-additional-content">' . wp_kses_post( wpautop( wptexturize( $additional_content ) ) ) . '</div>';
}

echo '<p class="ogpsr-email-message">' . esc_html__( 'Each problem is emailed once. Change the recipient or switch this email off under WooCommerce > Settings > Emails.', 'semiauto-invoicing' ) . '</p>';

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
