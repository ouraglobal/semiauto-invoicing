<?php
/**
 * Payment reminder, A4. HTML only; the styles are in assets/css/ogpsr-document-template.css and ogpsr-sales-documents.css.
 *
 * @package SemiAutoInvoicing
 *
 * @var array  $ogpsr_document Content of the reminder.
 * @var string $ogpsr_logo     Logo as a data address, '' for none.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ogpsr_reference = OG_PSR_Type_Payment_Request::get_reference( $ogpsr_document );
$ogpsr_title     = OG_PSR_Type_Reminder::get_title( $ogpsr_document['level'] );
$ogpsr_cards     = array(
	__( 'Date', 'semiauto-invoicing' )          => $ogpsr_document['date'],
	__( 'Invoice', 'semiauto-invoicing' )       => $ogpsr_document['invoice'],
	__( 'Order', 'semiauto-invoicing' )         => '#' . $ogpsr_document['order'] . ' (' . $ogpsr_document['ordered'] . ')',
	__( 'Was due on', 'semiauto-invoicing' )    => $ogpsr_document['due'],
	__( 'Please pay by', 'semiauto-invoicing' ) => $ogpsr_document['pay_by'],
);
// This filter is documented in payment-request.php.
$ogpsr_code = (string) apply_filters( 'ogpsr_payment_request_code', '', $ogpsr_document );
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', $ogpsr_document['locale'] ) ); ?>" class="ogpsr-format-a4">
<head>
	<meta charset="utf-8">
	<title><?php echo esc_html( $ogpsr_title . ' ' . $ogpsr_document['number'] ); ?></title>
</head>
<body class="ogpsr-format-a4">
	<table class="ogpsr-header-table">
		<tr>
			<td class="ogpsr-w-50">
				<?php if ( '' !== $ogpsr_logo ) : ?>
					<img src="<?php echo esc_url( $ogpsr_logo, array( 'data' ) ); ?>" class="ogpsr-logo-img" alt="">
				<?php endif; ?>
				<div class="ogpsr-business-title"><?php echo esc_html( $ogpsr_document['seller']['name'] ); ?></div>
				<?php foreach ( $ogpsr_document['seller']['lines'] as $ogpsr_line ) : ?>
					<div class="ogpsr-sales-seller"><?php echo esc_html( $ogpsr_line ); ?></div>
				<?php endforeach; ?>
			</td>
			<td class="ogpsr-w-50 ogpsr-text-right">
				<div class="ogpsr-doc-title-badge ogpsr-brand-text"><?php echo esc_html( $ogpsr_title ); ?></div>
				<div class="ogpsr-doc-number-sub"><?php echo esc_html( $ogpsr_document['number'] ); ?></div>
			</td>
		</tr>
	</table>

	<table class="ogpsr-metric-cards-table">
		<tr>
			<?php foreach ( array_filter( $ogpsr_cards, 'strlen' ) as $ogpsr_label => $ogpsr_value ) : ?>
				<td>
					<div class="ogpsr-metric-card">
						<div class="ogpsr-metric-label"><?php echo esc_html( $ogpsr_label ); ?></div>
						<div class="ogpsr-metric-val"><?php echo esc_html( $ogpsr_value ); ?></div>
					</div>
				</td>
			<?php endforeach; ?>
		</tr>
	</table>

	<table class="ogpsr-address-table">
		<tr>
			<td class="ogpsr-w-50 ogpsr-sales-from">
				<div class="ogpsr-address-card">
					<div class="ogpsr-address-card-title"><?php esc_html_e( 'For', 'semiauto-invoicing' ); ?></div>
					<?php foreach ( $ogpsr_document['customer']['address'] as $ogpsr_line ) : ?>
						<div><?php echo esc_html( $ogpsr_line ); ?></div>
					<?php endforeach; ?>
				</div>
				<div class="ogpsr-sales-note"><?php echo esc_html( OG_PSR_Type_Reminder::get_intro( $ogpsr_document['level'] ) ); ?></div>
			</td>
			<td class="ogpsr-w-50">
				<div class="ogpsr-address-card ogpsr-sales-amount">
					<div class="ogpsr-address-card-title"><?php esc_html_e( 'Amount to pay', 'semiauto-invoicing' ); ?></div>
					<div class="ogpsr-sales-amount-value ogpsr-brand-text"><?php echo esc_html( $ogpsr_document['amount'] ); ?></div>
					<?php if ( '' !== $ogpsr_document['part'] ) : ?>
						<div><?php echo esc_html( $ogpsr_document['part'] ); ?></div>
					<?php endif; ?>
					<div class="ogpsr-sales-note">
						<div class="ogpsr-address-card-title"><?php esc_html_e( 'Payment reference', 'semiauto-invoicing' ); ?></div>
						<div class="ogpsr-sales-amount-value"><?php echo esc_html( $ogpsr_reference ); ?></div>
					</div>
				</div>
			</td>
		</tr>
	</table>

	<table class="ogpsr-items-table">
		<thead>
			<tr>
				<th class="ogpsr-brand-bg"><?php esc_html_e( 'Payment for', 'semiauto-invoicing' ); ?></th>
				<th class="ogpsr-brand-bg ogpsr-text-center"><?php esc_html_e( 'Quantity', 'semiauto-invoicing' ); ?></th>
				<th class="ogpsr-brand-bg ogpsr-text-right"><?php esc_html_e( 'Amount', 'semiauto-invoicing' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $ogpsr_document['items'] as $ogpsr_line ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $ogpsr_line['name'] ); ?></strong>
						<?php foreach ( $ogpsr_line['details'] as $ogpsr_detail ) : ?>
							<div class="ogpsr-item-meta"><?php echo esc_html( $ogpsr_detail ); ?></div>
						<?php endforeach; ?>
					</td>
					<td class="ogpsr-text-center"><?php echo esc_html( $ogpsr_line['quantity'] ); ?></td>
					<td class="ogpsr-text-right"><?php echo esc_html( $ogpsr_line['amount'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<table class="ogpsr-summary-table">
		<tr>
			<td class="ogpsr-w-50 ogpsr-sales-payments">
				<?php if ( $ogpsr_document['bank'] ) : ?>
					<div class="ogpsr-address-card-title"><?php esc_html_e( 'Bank transfer', 'semiauto-invoicing' ); ?></div>
					<?php foreach ( $ogpsr_document['bank'] as $ogpsr_account ) : ?>
						<div class="ogpsr-sales-note">
							<?php foreach ( OG_PSR_Payment_Details::get_account_lines( $ogpsr_account ) as $ogpsr_label => $ogpsr_value ) : ?>
								<div><?php echo esc_html( $ogpsr_label . ': ' . $ogpsr_value ); ?></div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
				<?php if ( '' !== $ogpsr_code ) : ?>
					<div class="ogpsr-sales-note">
						<img src="<?php echo esc_url( $ogpsr_code, array( 'data' ) ); ?>" width="120" height="120" alt="">
						<div><?php esc_html_e( 'Scan with your banking app: account, amount and reference are filled in.', 'semiauto-invoicing' ); ?></div>
					</div>
				<?php endif; ?>
				<?php if ( '' !== $ogpsr_document['link'] ) : ?>
					<div class="ogpsr-sales-note">
						<div class="ogpsr-address-card-title"><?php esc_html_e( 'Pay online', 'semiauto-invoicing' ); ?></div>
						<a href="<?php echo esc_url( $ogpsr_document['link'] ); ?>"><?php esc_html_e( 'Open the payment page', 'semiauto-invoicing' ); ?></a>
					</div>
				<?php endif; ?>
			</td>
			<td class="ogpsr-w-50">
				<table class="ogpsr-totals-card">
					<?php foreach ( $ogpsr_document['summary'] as $ogpsr_row ) : ?>
						<tr>
							<td><?php echo esc_html( $ogpsr_row['label'] ); ?></td>
							<td class="ogpsr-text-right"><?php echo esc_html( $ogpsr_row['amount'] ); ?></td>
						</tr>
					<?php endforeach; ?>
					<tr class="ogpsr-grand-total-row ogpsr-brand-bg">
						<td><?php esc_html_e( 'Amount to pay:', 'semiauto-invoicing' ); ?></td>
						<td class="ogpsr-text-right"><?php echo esc_html( $ogpsr_document['amount'] ); ?></td>
					</tr>
				</table>
				<?php if ( $ogpsr_document['has_tax'] ) : ?>
					<div class="ogpsr-sales-note"><?php esc_html_e( 'All amounts include tax.', 'semiauto-invoicing' ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
	</table>

	<?php if ( '' !== $ogpsr_document['note'] ) : ?>
		<div class="ogpsr-sales-note"><?php echo nl2br( esc_html( $ogpsr_document['note'] ) ); ?></div>
	<?php endif; ?>
	<div class="ogpsr-notes-box"><?php esc_html_e( 'If you have paid in the meantime, please ignore this reminder. It is not an invoice and contains no additional costs.', 'semiauto-invoicing' ); ?></div>
</body>
</html>
