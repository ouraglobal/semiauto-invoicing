<?php
/**
 * Dashboard of the workspace.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Section_Overview' ) ) {
	/**
	 * Shows what is unpaid, what needs attention and the latest documents. It only reads orders.
	 */
	class OG_PSR_Section_Overview extends OG_PSR_Workspace_Section {

		/**
		 * Option with the stored figures (not autoloaded).
		 */
		const OPTION = 'ogpsr_workspace_overview';

		/**
		 * Newest orders checked per kind; more are said on the page.
		 */
		const LIMIT = 500;

		/**
		 * Orders loaded in one step.
		 */
		const STEP = 100;

		/**
		 * To-do entries on the summary.
		 */
		const TODO_LIMIT = 5;

		/**
		 * Seconds a calculation may take to be repeated on other admin pages for the menu counter.
		 */
		const QUICK = 0.3;

		/**
		 * Problems, read once per page.
		 *
		 * @var array[]|null
		 */
		private $problems = null;

		/**
		 * Section ID.
		 *
		 * @return string
		 */
		public function get_id() {
			return OG_PSR_Workspace_Registry::HOME;
		}

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'Dashboard', 'semiauto-invoicing' );
		}

		/**
		 * Sentence below the title.
		 *
		 * @return string
		 */
		public function get_description() {
			return __( 'What needs your attention today.', 'semiauto-invoicing' );
		}

		/**
		 * Tab pages.
		 *
		 * @return array<string, array>
		 */
		protected function get_own_tabs() {
			$figures = self::get_figures();
			return array(
				'summary'   => array(
					'label'  => __( 'Summary', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-dashboard',
					'render' => array( $this, 'render_summary' ),
				),
				'unpaid'    => array(
					'label'  => __( 'Unpaid', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-clock',
					'render' => array( $this, 'render_unpaid' ),
					'count'  => count( $figures['unpaid'] ),
				),
				'attention' => array(
					'label'  => __( 'Needs attention', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-warning',
					'render' => array( $this, 'render_attention' ),
					'count'  => count( $this->get_problems() ),
				),
			);
		}

		/**
		 * Number of overdue invoices for the menu. It never slows other admin pages down: a calculation that takes long is
		 * left to the dashboard, and until then the last number stays.
		 *
		 * @return int
		 */
		public function get_menu_count() {
			$stored = self::get_stored();
			if ( null === $stored ) {
				return 0;
			}
			if ( self::is_stale( $stored ) && $stored['took'] <= self::QUICK ) {
				$stored = self::get_figures();
			}
			return count( self::get_overdue( $stored ) );
		}

		/**
		 * Summary tab.
		 */
		public function render_summary() {
			$figures = self::get_figures();
			$overdue = self::get_overdue( $figures );

			echo '<div class="ogpsr-ws-numbers">';
			$this->render_number( 'dashicons-clock', __( 'Unpaid', 'semiauto-invoicing' ), count( $figures['unpaid'] ), self::format_sums( $figures['unpaid'] ), OG_PSR_Workspace_Page::get_url( $this->get_id(), 'unpaid' ), $figures['limited'] );
			$this->render_number( 'dashicons-calendar-alt', __( 'Overdue', 'semiauto-invoicing' ), count( $overdue ), self::format_sums( $overdue ), OG_PSR_Workspace_Page::get_url( $this->get_id(), 'unpaid', array( 'show' => 'overdue' ) ), $figures['limited'], count( $overdue ) > 0 );
			$this->render_number( 'dashicons-warning', __( 'Needs attention', 'semiauto-invoicing' ), count( $this->get_problems() ), esc_html__( 'documents and settings', 'semiauto-invoicing' ), OG_PSR_Workspace_Page::get_url( $this->get_id(), 'attention' ), false, count( $this->get_problems() ) > 0 );
			/* translators: %s: number of orders */
			$placed = sprintf( _n( 'from %s order placed this month', 'from %s orders placed this month', $figures['placed'], 'semiauto-invoicing' ), number_format_i18n( $figures['placed'] ) );
			$this->render_number( 'dashicons-media-document', __( 'Invoices this month', 'semiauto-invoicing' ), $figures['month'], esc_html( $placed ), OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, 'invoices', array( 'period' => 'month' ) ) );
			echo '</div>';

			echo '<div class="ogpsr-ws-cols">';
			OG_PSR_Workspace_Page::open_card( __( 'To do', 'semiauto-invoicing' ), 'dashicons-yes-alt' );
			$this->render_todo( $overdue );
			OG_PSR_Workspace_Page::close_card();
			OG_PSR_Workspace_Page::open_card( __( 'Latest documents', 'semiauto-invoicing' ), 'dashicons-media-document', OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID ) );
			$this->render_latest();
			OG_PSR_Workspace_Page::close_card();
			echo '</div>';
		}

		/**
		 * One number of the summary; it opens its list.
		 *
		 * @param string $icon    Dashicon class.
		 * @param string $label   Name.
		 * @param int    $number  Number.
		 * @param string $detail  Safe HTML below the number.
		 * @param string $url     Address of the list.
		 * @param bool   $limited Whether there may be more than were counted.
		 * @param bool   $alert   Whether the number is shown in red.
		 */
		private function render_number( $icon, $label, $number, $detail, $url, $limited = false, $alert = false ) {
			echo '<a class="ogpsr-ws-number' . ( $alert ? ' ogpsr-ws-number--alert' : '' ) . '" href="' . esc_url( $url ) . '">';
			echo '<span class="ogpsr-ws-number__label"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . esc_html( $label ) . '</span>';
			echo '<strong>' . esc_html( number_format_i18n( $number ) . ( $limited ? '+' : '' ) ) . '</strong>';
			echo '<span class="ogpsr-ws-number__detail">' . wp_kses_post( $detail ) . '</span></a>';
		}

		/**
		 * The most urgent entries: problems first, then the invoices that are overdue the longest.
		 *
		 * @param array[] $overdue Overdue entries.
		 */
		private function render_todo( array $overdue ) {
			$problems = $this->get_problems();
			$shown    = 0;
			foreach ( array_slice( $problems, 0, self::TODO_LIMIT ) as $problem ) {
				OG_PSR_Workspace_Page::render_item( $problem );
				++$shown;
			}
			foreach ( $overdue as $entry ) {
				if ( $shown >= self::TODO_LIMIT ) {
					break;
				}
				$order = wc_get_order( $entry['id'] );
				if ( ! $order instanceof WC_Order ) {
					continue;
				}
				OG_PSR_Workspace_Page::render_item(
					array(
						'tone'   => 'late',
						'icon'   => 'dashicons-clock',
						/* translators: 1: order number, 2: "3 days overdue" */
						'title'  => sprintf( __( 'Invoice for order #%1$s is %2$s', 'semiauto-invoicing' ), $order->get_order_number(), self::format_late( $entry ) ),
						'detail' => self::get_customer( $order ) . ', ' . self::plain_price( $entry['amount'], $entry['currency'] ),
						'url'    => $order->get_edit_order_url(),
						'button' => __( 'Open order', 'semiauto-invoicing' ),
					)
				);
				++$shown;
			}
			if ( 0 === $shown ) {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-yes-alt', __( 'All done. Nothing needs your attention.', 'semiauto-invoicing' ) );
				return;
			}
			$more = count( $problems ) + count( $overdue ) - $shown;
			if ( $more > 0 ) {
				/* translators: %s: number of further entries */
				echo '<p class="ogpsr-ws-note">' . esc_html( sprintf( _n( 'and %s more, in the tabs above', 'and %s more, in the tabs above', $more, 'semiauto-invoicing' ), number_format_i18n( $more ) ) ) . '</p>';
			}
		}

		/**
		 * Unpaid tab.
		 */
		public function render_unpaid() {
			$figures = self::get_figures();
			$overdue = self::get_overdue( $figures );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter of the list.
			$show = isset( $_GET['show'] ) && 'overdue' === $_GET['show'] ? 'overdue' : 'all';
			$list = 'overdue' === $show ? $overdue : $figures['unpaid'];
			$url  = OG_PSR_Workspace_Page::get_url( $this->get_id(), 'unpaid', 'overdue' === $show ? array( 'show' => 'overdue' ) : array() );

			OG_PSR_Workspace_Page::open_card( __( 'Unpaid orders', 'semiauto-invoicing' ), 'dashicons-clock' );
			echo '<p class="ogpsr-ws-note">' . esc_html__( 'Orders on hold, and orders waiting for payment that already have an invoice. Unfinished checkouts are left out. An invoice is overdue when its due date has passed.', 'semiauto-invoicing' ) . '</p>';
			if ( $figures['limited'] ) {
				/* translators: %s: number of orders */
				echo '<p class="ogpsr-ws-note">' . esc_html( sprintf( __( 'Only the newest %s orders of each kind are checked.', 'semiauto-invoicing' ), number_format_i18n( self::LIMIT ) ) ) . '</p>';
			}
			OG_PSR_Workspace_Table::render_filters(
				array(
					'all'     => array(
						'label' => __( 'All', 'semiauto-invoicing' ),
						'count' => count( $figures['unpaid'] ),
						'url'   => OG_PSR_Workspace_Page::get_url( $this->get_id(), 'unpaid' ),
					),
					'overdue' => array(
						'label' => __( 'Overdue', 'semiauto-invoicing' ),
						'count' => count( $overdue ),
						'url'   => OG_PSR_Workspace_Page::get_url( $this->get_id(), 'unpaid', array( 'show' => 'overdue' ) ),
					),
				),
				$show
			);
			if ( empty( $list ) ) {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-yes-alt', 'overdue' === $show ? __( 'Nothing is overdue.', 'semiauto-invoicing' ) : __( 'Everything is paid.', 'semiauto-invoicing' ) );
				OG_PSR_Workspace_Page::close_card();
				return;
			}

			$rows   = array();
			$offset = ( OG_PSR_Workspace_Table::get_page_number( count( $list ) ) - 1 ) * OG_PSR_Workspace_Table::PER_PAGE;
			foreach ( array_slice( $list, $offset, OG_PSR_Workspace_Table::PER_PAGE ) as $entry ) {
				$order = wc_get_order( $entry['id'] );
				if ( ! $order instanceof WC_Order ) {
					continue;
				}
				$edit    = $order->get_edit_order_url();
				$invoice = $entry['invoice'] ? self::get_file( $order, 'a4' ) : '';
				$rows[]  = array(
					'order'    => '<a href="' . esc_url( $edit ) . '">#' . esc_html( $order->get_order_number() ) . '</a>',
					'customer' => esc_html( self::get_customer( $order ) ),
					'invoice'  => '' !== $invoice ? '<a href="' . esc_url( OG_PSR_Download_Handler::get_download_url( $order->get_id(), 'a4' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'semiauto-invoicing' ) . '</a>' : esc_html__( 'None yet', 'semiauto-invoicing' ),
					'amount'   => self::format_price( $entry['amount'], $entry['currency'] ),
					'due'      => '' !== $entry['due'] ? esc_html( self::format_day( $entry['due'] ) ) : '&ndash;',
					'status'   => $entry['late'] > 0 ? OG_PSR_Workspace_Page::get_badge( 'error', self::format_late( $entry ) ) : OG_PSR_Workspace_Page::get_badge( 'warning', __( 'Open', 'semiauto-invoicing' ) ),
					'next'     => '<a class="button" href="' . esc_url( $edit ) . '">' . esc_html__( 'Open order', 'semiauto-invoicing' ) . '</a>',
				);
			}
			OG_PSR_Workspace_Table::render(
				array(
					'order'    => __( 'Order', 'semiauto-invoicing' ),
					'customer' => __( 'Customer', 'semiauto-invoicing' ),
					'invoice'  => __( 'Invoice', 'semiauto-invoicing' ),
					'amount'   => __( 'Open amount', 'semiauto-invoicing' ),
					'due'      => __( 'Due', 'semiauto-invoicing' ),
					'status'   => __( 'Status', 'semiauto-invoicing' ),
					'next'     => __( 'Next step', 'semiauto-invoicing' ),
				),
				$rows,
				count( $list ),
				$url
			);
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Needs attention tab.
		 */
		public function render_attention() {
			OG_PSR_Workspace_Page::open_card( __( 'Needs attention', 'semiauto-invoicing' ), 'dashicons-warning' );
			$problems = $this->get_problems();
			foreach ( $problems as $problem ) {
				OG_PSR_Workspace_Page::render_item( $problem );
			}
			if ( empty( $problems ) ) {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-yes-alt', __( 'No problems with your documents.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * The five documents created last.
		 */
		private function render_latest() {
			$documents = self::get_latest_documents( 5 );
			foreach ( $documents as $document ) {
				$order = $document['order'];
				$badge = array( 'neutral', __( 'Created', 'semiauto-invoicing' ) );
				if ( 'a4' === $document['format'] || $order->has_status( array( 'cancelled', 'failed', 'refunded' ) ) ) {
					$badge = self::get_payment_badge( $order );
				}
				OG_PSR_Workspace_Page::render_item(
					array(
						'icon'    => $document['icon'],
						'title'   => $document['label'],
						/* translators: 1: order number, 2: date */
						'detail'  => sprintf( __( 'Order #%1$s, %2$s', 'semiauto-invoicing' ), $order->get_order_number(), wp_date( get_option( 'date_format' ), $document['time'] ) ),
						'url'     => OG_PSR_Download_Handler::get_download_url( $order->get_id(), $document['format'] ),
						'new_tab' => true,
						'badge'   => $badge,
					)
				);
			}
			if ( empty( $documents ) ) {
				OG_PSR_Workspace_Page::render_empty( 'dashicons-media-document', __( 'No documents yet. Your first invoice appears here.', 'semiauto-invoicing' ) );
			}
		}

		/**
		 * Documents created last, newest first.
		 *
		 * @param int $limit Number.
		 * @return array[] order, format, label, icon and time.
		 */
		public static function get_latest_documents( $limit ) {
			$formats   = array(
				'a4'        => array( __( 'Invoice', 'semiauto-invoicing' ), 'dashicons-media-document' ),
				'thermal'   => array( __( 'Receipt', 'semiauto-invoicing' ), 'dashicons-printer' ),
				'packaging' => array( __( 'Packing slip', 'semiauto-invoicing' ), 'dashicons-archive' ),
			);
			$documents = array();
			foreach ( $formats as $format => $view ) {
				$orders = wc_get_orders(
					array(
						'type'     => 'shop_order',
						'status'   => array_keys( wc_get_order_statuses() ),
						'limit'    => $limit * 2,
						'orderby'  => 'modified',
						'order'    => 'DESC',
						'meta_key' => OG_PSR_Document_Registry::get_meta_key( $format ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Few rows, on the dashboard only.
					)
				);
				foreach ( $orders as $order ) {
					$file = self::get_file( $order, $format );
					if ( '' !== $file ) {
						$documents[] = array(
							'order'  => $order,
							'format' => $format,
							'label'  => $view[0],
							'icon'   => $view[1],
							'time'   => self::get_file_time( $file, $order ),
						);
					}
				}
			}
			usort(
				$documents,
				static function ( $a, $b ) {
					return $b['time'] <=> $a['time'];
				}
			);
			return array_slice( $documents, 0, $limit );
		}

		/**
		 * Existing file of a document; it is never created here.
		 *
		 * @param WC_Order $order  Order.
		 * @param string   $format a4, thermal or packaging.
		 * @return string Path, '' when there is none.
		 */
		public static function get_file( $order, $format ) {
			$path = (string) $order->get_meta( (string) OG_PSR_Document_Registry::get_meta_key( $format ) );
			return OG_PSR_Document_Registry::validate_document_file( $path, $format ) ? $path : (string) OG_PSR_PDF_Generator::get_customer_file( $order, $format );
		}

		/**
		 * Time a file was created.
		 *
		 * @param string   $file  Path.
		 * @param WC_Order $order Its order.
		 * @return int
		 */
		private static function get_file_time( $file, $order ) {
			global $wp_filesystem;
			if ( empty( $wp_filesystem ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				WP_Filesystem();
			}
			$time = $wp_filesystem ? (int) $wp_filesystem->mtime( $file ) : 0;
			if ( $time <= 0 && $order->get_date_modified() ) {
				$time = $order->get_date_modified()->getTimestamp();
			}
			return $time;
		}

		/**
		 * Open problems, most important first.
		 *
		 * @return array[] Entries for OG_PSR_Workspace_Page::render_item().
		 */
		private function get_problems() {
			if ( null !== $this->problems ) {
				return $this->problems;
			}
			$problems = array();
			if ( ! OG_PSR_Security::ensure_directory_security() ) {
				$problems[] = array(
					'tone'   => 'late',
					'icon'   => 'dashicons-lock',
					'title'  => __( 'Documents are blocked', 'semiauto-invoicing' ),
					'detail' => __( 'The documents folder is not verified as protected from web access.', 'semiauto-invoicing' ),
					'url'    => admin_url( 'admin.php?page=wc-settings&tab=pdf_smart_receipts&section=storage' ),
					'button' => __( 'Fix this', 'semiauto-invoicing' ),
				);
			}
			$failed = get_option( OG_PSR_Email_Handler::FAILED_OPTION, array() );
			foreach ( is_array( $failed ) ? $failed : array() as $entry ) {
				$document = is_array( $entry ) && ! empty( $entry['document_id'] ) ? wc_get_order( (int) $entry['document_id'] ) : false;
				$order    = $document instanceof WC_Order_Refund ? wc_get_order( $document->get_parent_id() ) : $document;
				if ( ! $order instanceof WC_Order || 'trash' === $order->get_status() ) {
					continue;
				}
				$problems[] = array(
					'tone'   => 'soon',
					'icon'   => 'dashicons-warning',
					/* translators: 1: order number, 2: document */
					'title'  => sprintf( __( 'Order #%1$s: %2$s was not created', 'semiauto-invoicing' ), $order->get_order_number(), OG_PSR_Email_Handler::get_format_label( (string) ( $entry['format'] ?? '' ), (int) $entry['document_id'] ) ),
					'detail' => (string) ( $entry['reason'] ?? '' ),
					'url'    => $order->get_edit_order_url(),
					'button' => __( 'Fix this', 'semiauto-invoicing' ),
				);
			}
			/**
			 * Filters the problems shown on the dashboard.
			 *
			 * @param array[] $problems Problems, each with title, detail, icon, url and button, and optionally tone (late|soon).
			 */
			$problems       = (array) apply_filters( 'ogpsr_workspace_problems', $problems );
			$this->problems = array_values(
				array_filter(
					$problems,
					static function ( $problem ) {
						return is_array( $problem ) && isset( $problem['title'], $problem['detail'], $problem['icon'] );
					}
				)
			);
			return $this->problems;
		}

		/**
		 * Stored figures, calculated again when an order changed, the day changed or they are an hour old.
		 *
		 * @return array{built: int, day: string, took: float, unpaid: array[], limited: bool, month: int, placed: int}
		 */
		public static function get_figures() {
			$stored = self::get_stored();
			if ( null !== $stored && ! self::is_stale( $stored ) ) {
				return $stored;
			}
			// Cleared first: an order that changes during the calculation marks the figures as out of date again.
			update_option( OG_PSR_Workspace_Loader::STALE_OPTION, '0', false );
			$start            = microtime( true );
			$figures          = self::calculate();
			$figures['built'] = time();
			$figures['day']   = wp_date( 'Y-m-d' );
			$figures['took']  = round( microtime( true ) - $start, 3 );
			update_option( self::OPTION, $figures, false );
			return $figures;
		}

		/**
		 * Figures as stored, null when there are none.
		 *
		 * @return array|null
		 */
		private static function get_stored() {
			$stored = get_option( self::OPTION );
			return is_array( $stored ) && isset( $stored['built'], $stored['day'], $stored['took'], $stored['unpaid'], $stored['limited'], $stored['month'], $stored['placed'] ) && is_array( $stored['unpaid'] ) ? $stored : null;
		}

		/**
		 * Whether stored figures are out of date.
		 *
		 * @param array $stored Stored figures.
		 * @return bool
		 */
		private static function is_stale( array $stored ) {
			return '1' === (string) get_option( OG_PSR_Workspace_Loader::STALE_OPTION, '' ) || wp_date( 'Y-m-d' ) !== $stored['day'] || $stored['built'] < time() - HOUR_IN_SECONDS;
		}

		/**
		 * Reads the unpaid orders and the invoices of this month.
		 *
		 * @return array{unpaid: array[], limited: bool, month: int, placed: int}
		 */
		private static function calculate() {
			$invoice_key = (string) OG_PSR_Document_Registry::get_meta_key( 'a4' );
			/**
			 * Filters which orders are checked for an open amount. An order counts only when it really has one.
			 *
			 * @param array[] $queries Arguments of wc_get_orders().
			 */
			$queries = (array) apply_filters(
				'ogpsr_workspace_unpaid_queries',
				array(
					array( 'status' => array( 'wc-on-hold' ) ),
					array(
						'status'   => array( 'wc-pending' ),
						'meta_key' => $invoice_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Stored figures, see get_figures().
					),
				)
			);
			$unpaid  = array();
			$limited = false;
			foreach ( $queries as $query ) {
				$checked = 0;
				do {
					$orders = wc_get_orders(
						array_merge(
							(array) $query,
							array(
								'type'    => 'shop_order',
								'limit'   => self::STEP,
								'offset'  => $checked,
								'orderby' => 'ID',
								'order'   => 'DESC',
							)
						)
					);
					foreach ( $orders as $order ) {
						$entry = isset( $unpaid[ $order->get_id() ] ) ? null : self::get_entry( $order );
						if ( null !== $entry ) {
							$unpaid[ $order->get_id() ] = $entry;
						}
					}
					$found    = count( $orders );
					$checked += $found;
				} while ( self::STEP === $found && $checked < self::LIMIT );
				$limited = $limited || $checked >= self::LIMIT;
			}
			// Overdue the longest first, then the nearest due date, then those without one.
			usort(
				$unpaid,
				static function ( $a, $b ) {
					return array( '' === $a['due'], $a['due'], $b['id'] ) <=> array( '' === $b['due'], $b['due'], $a['id'] );
				}
			);

			$this_month = array(
				'type'         => 'shop_order',
				'status'       => array_values( array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft' ) ) ),
				'limit'        => 1,
				'paginate'     => true,
				'return'       => 'ids',
				'date_created' => '>=' . wp_date( 'Y-m-01' ),
			);
			$placed     = wc_get_orders( $this_month );
			return array(
				'unpaid'  => $unpaid,
				'limited' => $limited,
				'month'   => OG_PSR_Section_Documents::count_month(),
				'placed'  => (int) $placed->total,
			);
		}

		/**
		 * Entry of an unpaid order, null when nothing is open.
		 *
		 * @param WC_Order $order Order.
		 * @return array{id: int, amount: float, currency: string, invoice: bool, due: string, late: int}|null
		 */
		private static function get_entry( $order ) {
			$amount = self::get_open_amount( $order );
			if ( $amount <= 0 ) {
				return null;
			}
			$invoice = '' !== (string) $order->get_meta( (string) OG_PSR_Document_Registry::get_meta_key( 'a4' ) );
			$due     = $invoice ? self::get_due_day( $order ) : '';
			$late    = 0;
			if ( '' !== $due && $due < wp_date( 'Y-m-d' ) ) {
				$late = (int) ( new DateTimeImmutable( $due ) )->diff( new DateTimeImmutable( wp_date( 'Y-m-d' ) ) )->days;
			}
			return array(
				'id'       => (int) $order->get_id(),
				'amount'   => $amount,
				'currency' => (string) $order->get_currency(),
				'invoice'  => $invoice,
				'due'      => $due,
				'late'     => $late,
			);
		}

		/**
		 * Amount that is still open: what WooCommerce recorded, or the payments recorded for the invoice.
		 *
		 * @param WC_Order $order Order.
		 * @return float
		 */
		private static function get_open_amount( $order ) {
			// This filter is documented in the e-invoicing engine: null when WooCommerce's paid status applies.
			$state = apply_filters( 'ogpsr_invoice_payment_state', null, $order );
			if ( is_array( $state ) && isset( $state['due'] ) ) {
				return ! empty( $state['paid_in_full'] ) ? 0.0 : (float) $state['due'];
			}
			return $order->is_paid() ? 0.0 : max( 0.0, round( (float) $order->get_total() - (float) $order->get_total_refunded(), wc_get_price_decimals() ) );
		}

		/**
		 * Whether an order is paid, for the lists.
		 *
		 * @param WC_Order $order Order.
		 * @return string[] Tone and text of a badge.
		 */
		public static function get_payment_badge( $order ) {
			if ( $order->has_status( array( 'cancelled', 'failed', 'refunded' ) ) ) {
				return array( 'neutral', wc_get_order_status_name( $order->get_status() ) );
			}
			$entry = self::get_entry( $order );
			if ( null === $entry ) {
				return array( 'ok', __( 'Paid', 'semiauto-invoicing' ) );
			}
			return $entry['late'] > 0 ? array( 'error', self::format_late( $entry ) ) : array( 'warning', __( 'Unpaid', 'semiauto-invoicing' ) );
		}

		/**
		 * Due date as the invoice states it, '' when it states none.
		 *
		 * @param WC_Order $order Order.
		 * @return string Y-m-d.
		 */
		private static function get_due_day( $order ) {
			$entered = trim( (string) $order->get_meta( '_ogpsr_due_date' ) );
			if ( '' !== $entered ) {
				$date = date_create_immutable( $entered );
				return $date ? $date->format( 'Y-m-d' ) : '';
			}
			$created = $order->get_date_created();
			if ( ! $created || ( 'yes' !== OG_PSR_Settings::get( 'ogpsr_a4_show_due_date', 'yes' ) && 'yes' !== OG_PSR_Settings::get( 'ogpsr_a4_show_payment_terms', 'yes' ) ) ) {
				return '';
			}
			$days = max( 0, (int) OG_PSR_Settings::get( 'ogpsr_a4_payment_terms', OG_PSR_Settings::get( 'ogpsr_payment_due_days', 30 ) ) );
			return ( new DateTimeImmutable( $created->date( 'Y-m-d' ) ) )->modify( '+' . $days . ' days' )->format( 'Y-m-d' );
		}

		/**
		 * Overdue entries, the longest first.
		 *
		 * @param array $figures Figures.
		 * @return array[]
		 */
		public static function get_overdue( array $figures ) {
			return array_values(
				array_filter(
					$figures['unpaid'],
					static function ( $entry ) {
						return $entry['late'] > 0;
					}
				)
			);
		}

		/**
		 * Sum per currency; different currencies are never added together.
		 *
		 * @param array[] $entries Entries.
		 * @return string Safe HTML.
		 */
		private static function format_sums( array $entries ) {
			$sums = array();
			foreach ( $entries as $entry ) {
				$sums[ $entry['currency'] ] = ( $sums[ $entry['currency'] ] ?? 0 ) + $entry['amount'];
			}
			if ( empty( $sums ) ) {
				$sums[ get_woocommerce_currency() ] = 0;
			}
			$own = get_woocommerce_currency();
			if ( isset( $sums[ $own ] ) ) {
				$sums = array( $own => $sums[ $own ] ) + $sums;
			}
			$parts = array();
			foreach ( $sums as $currency => $sum ) {
				$parts[] = self::format_price( $sum, $currency );
			}
			return implode( '<br>', $parts );
		}

		/**
		 * Amount as WooCommerce shows it. Another currency than the shop's gets its code, as several share the sign "$".
		 *
		 * @param float  $amount   Amount.
		 * @param string $currency Currency.
		 * @return string Safe HTML.
		 */
		public static function format_price( $amount, $currency ) {
			$price = wc_price( $amount, array( 'currency' => $currency ) );
			return get_woocommerce_currency() === $currency ? $price : '<span class="ogpsr-ws-price">' . $price . ' ' . esc_html( $currency ) . '</span>';
		}

		/**
		 * Amount as plain text.
		 *
		 * @param float  $amount   Amount.
		 * @param string $currency Currency.
		 * @return string
		 */
		private static function plain_price( $amount, $currency ) {
			return html_entity_decode( wp_strip_all_tags( self::format_price( $amount, $currency ) ), ENT_QUOTES, 'UTF-8' );
		}

		/**
		 * "3 days overdue".
		 *
		 * @param array $entry Entry.
		 * @return string
		 */
		private static function format_late( array $entry ) {
			/* translators: %s: number of days */
			return sprintf( _n( '%s day overdue', '%s days overdue', $entry['late'], 'semiauto-invoicing' ), number_format_i18n( $entry['late'] ) );
		}

		/**
		 * A day in the date format of the shop.
		 *
		 * @param string $day Y-m-d.
		 * @return string
		 */
		private static function format_day( $day ) {
			$date = date_create_immutable( $day, wp_timezone() );
			return $date ? (string) wp_date( get_option( 'date_format' ), $date->getTimestamp() ) : $day;
		}

		/**
		 * Name of the customer for the lists, without any code someone typed into it. The order is not changed.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		public static function get_customer( $order ) {
			$name = trim( wp_strip_all_tags( $order->get_formatted_billing_full_name() ) );
			if ( '' === $name ) {
				$name = trim( wp_strip_all_tags( (string) $order->get_billing_company() ) );
			}
			return '' !== $name ? $name : __( 'Guest', 'semiauto-invoicing' );
		}
	}
}
