<?php
/**
 * Return slip, A4. HTML only; the styles are in assets/css/ogpsr-document-template.css and ogpsr-sales-documents.css.
 *
 * @package SemiAutoInvoicing
 *
 * @var array  $ogpsr_document Content of the document.
 * @var string $ogpsr_logo     Logo as a data address, '' for none.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ogpsr_cards = array(
	__( 'Date', 'semiauto-invoicing' )       => $ogpsr_document['date'],
	__( 'Order', 'semiauto-invoicing' )      => '#' . $ogpsr_document['order'],
	__( 'Ordered on', 'semiauto-invoicing' ) => $ogpsr_document['ordered'],
);
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', $ogpsr_document['locale'] ) ); ?>" class="ogpsr-format-a4">
<head>
	<meta charset="utf-8">
	<title><?php echo esc_html( $ogpsr_document['title'] . ' ' . $ogpsr_document['number'] ); ?></title>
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
				<div class="ogpsr-doc-title-badge ogpsr-brand-text"><?php echo esc_html( $ogpsr_document['title'] ); ?></div>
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
					<div class="ogpsr-address-card-title"><?php esc_html_e( 'From', 'semiauto-invoicing' ); ?></div>
					<?php foreach ( $ogpsr_document['from'] as $ogpsr_line ) : ?>
						<div><?php echo esc_html( $ogpsr_line ); ?></div>
					<?php endforeach; ?>
				</div>
			</td>
			<td class="ogpsr-w-50">
				<div class="ogpsr-address-card">
					<div class="ogpsr-address-card-title"><?php esc_html_e( 'Send the goods to', 'semiauto-invoicing' ); ?></div>
					<?php foreach ( $ogpsr_document['to'] as $ogpsr_line ) : ?>
						<div><strong><?php echo esc_html( $ogpsr_line ); ?></strong></div>
					<?php endforeach; ?>
				</div>
			</td>
		</tr>
	</table>

	<?php if ( '' !== $ogpsr_document['instructions'] ) : ?>
		<div class="ogpsr-sales-note ogpsr-mb-6"><?php echo nl2br( esc_html( $ogpsr_document['instructions'] ) ); ?></div>
	<?php endif; ?>

	<table class="ogpsr-items-table">
		<thead>
			<tr>
				<th class="ogpsr-brand-bg"><?php esc_html_e( 'Item', 'semiauto-invoicing' ); ?></th>
				<th class="ogpsr-brand-bg ogpsr-text-center"><?php esc_html_e( 'Received', 'semiauto-invoicing' ); ?></th>
				<th class="ogpsr-brand-bg ogpsr-text-center"><?php esc_html_e( 'Sent back', 'semiauto-invoicing' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $ogpsr_document['items'] as $ogpsr_item ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $ogpsr_item['name'] ); ?></strong>
						<?php if ( '' !== $ogpsr_item['sku'] ) : ?>
							<?php /* translators: %s: SKU */ ?>
							<div class="ogpsr-item-sku"><?php echo esc_html( sprintf( __( 'SKU: %s', 'semiauto-invoicing' ), $ogpsr_item['sku'] ) ); ?></div>
						<?php endif; ?>
						<?php foreach ( $ogpsr_item['details'] as $ogpsr_detail ) : ?>
							<div class="ogpsr-item-meta"><?php echo esc_html( $ogpsr_detail ); ?></div>
						<?php endforeach; ?>
					</td>
					<td class="ogpsr-text-center"><?php echo esc_html( $ogpsr_item['quantity'] ); ?></td>
					<td class="ogpsr-text-center">______</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<table class="ogpsr-items-table">
		<thead>
			<tr>
				<th class="ogpsr-brand-bg ogpsr-w-50"><?php esc_html_e( 'What should we do?', 'semiauto-invoicing' ); ?></th>
				<th class="ogpsr-brand-bg ogpsr-w-50"><?php esc_html_e( 'Reason (optional)', 'semiauto-invoicing' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php
			$ogpsr_choices = array(
				array( __( 'Refund', 'semiauto-invoicing' ), __( 'Does not fit or not as expected', 'semiauto-invoicing' ) ),
				array( __( 'Exchange for:', 'semiauto-invoicing' ) . ' ____________________', __( 'Wrong item', 'semiauto-invoicing' ) ),
				array( __( 'Repair or replace, the item is faulty', 'semiauto-invoicing' ), __( 'Faulty or damaged:', 'semiauto-invoicing' ) . ' ________________' ),
			);
			foreach ( $ogpsr_choices as $ogpsr_choice ) :
				?>
				<tr>
					<td><span class="ogpsr-checkbox-box"></span> <?php echo esc_html( $ogpsr_choice[0] ); ?></td>
					<td><span class="ogpsr-checkbox-box"></span> <?php echo esc_html( $ogpsr_choice[1] ); ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( $ogpsr_document['withdrawal'] ) : ?>
				<tr>
					<td colspan="2">
						<span class="ogpsr-checkbox-box"></span> <strong><?php esc_html_e( 'I withdraw from the contract for the goods sent back.', 'semiauto-invoicing' ); ?></strong>
						<div class="ogpsr-item-meta"><?php esc_html_e( 'Tick this when you use your legal right of withdrawal. You need no reason. You can also declare it in any other clear way.', 'semiauto-invoicing' ); ?></div>
						<div class="ogpsr-item-meta"><?php esc_html_e( 'Goods received on:', 'semiauto-invoicing' ); ?> ____________________</div>
					</td>
				</tr>
			<?php endif; ?>
			<tr>
				<td><?php esc_html_e( 'Date:', 'semiauto-invoicing' ); ?> ____________________</td>
				<td><?php esc_html_e( 'Signature:', 'semiauto-invoicing' ); ?> ____________________</td>
			</tr>
		</tbody>
	</table>

	<div class="ogpsr-notes-box">
		<?php
		if ( '' !== $ogpsr_document['contact'] ) {
			/* translators: %s: phone number or e-mail address of the shop */
			echo esc_html( sprintf( __( 'Questions? %s', 'semiauto-invoicing' ), $ogpsr_document['contact'] ) ) . '<br>';
		}
		esc_html_e( 'Your legal rights do not depend on this slip.', 'semiauto-invoicing' );
		?>
	</div>
</body>
</html>
