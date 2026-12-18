<?php
/**
 * Invoicing problem email (plain text).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/plain/ogpsr-admin-problem.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var array[]  $problems           Problems with document, status, reason, fix and url.
 * @var int      $more               Problems that are not listed.
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";

echo esc_html__( 'These documents were not created or delivered automatically. The orders themselves are not changed.', 'semiauto-invoicing' ) . "\n\n";

foreach ( $problems as $ogpsr_problem ) {
	echo esc_html( $ogpsr_problem['document'] . ' - ' . $ogpsr_problem['status'] ) . "\n";
	echo esc_html( $ogpsr_problem['reason'] ) . "\n";
	if ( '' !== $ogpsr_problem['fix'] ) {
		echo esc_html( __( 'What to do:', 'semiauto-invoicing' ) . ' ' . $ogpsr_problem['fix'] ) . "\n";
	}
	echo esc_url_raw( $ogpsr_problem['url'] ) . "\n\n";
}

if ( $more > 0 ) {
	/* translators: %d: number of further problems */
	echo esc_html( sprintf( _n( 'and %d more: see WooCommerce > Status > Logs, source semiauto-invoicing.', 'and %d more: see WooCommerce > Status > Logs, source semiauto-invoicing.', $more, 'semiauto-invoicing' ), $more ) ) . "\n\n";
}

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo esc_html__( 'Each problem is emailed once. Change the recipient or switch this email off under WooCommerce > Settings > Emails.', 'semiauto-invoicing' ) . "\n\n";

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
