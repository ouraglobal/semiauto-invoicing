<?php
/**
 * Base class of a sales document type.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Type' ) ) {
	/**
	 * What a type decides itself: its names, when it is refused, what it prints and its settings. Creating, numbering,
	 * saving and replacing are the same for all types.
	 */
	abstract class OG_PSR_Sales_Document_Type {

		/**
		 * Type ID, part of settings, folders and addresses.
		 *
		 * @return string
		 */
		abstract public function get_id();

		/**
		 * Name of one document.
		 *
		 * @return string
		 */
		abstract public function get_label();

		/**
		 * What the document is for, in a few words.
		 *
		 * @return string
		 */
		abstract public function get_purpose();

		/**
		 * Dashicon class.
		 *
		 * @return string
		 */
		abstract public function get_icon();

		/**
		 * Prefix of the numbers while the shop has not chosen one.
		 *
		 * @return string
		 */
		abstract public function get_default_prefix();

		/**
		 * ID of the WooCommerce e-mail that sends it.
		 *
		 * @return string
		 */
		abstract public function get_email_id();

		/**
		 * Reason why the document cannot be made now, with what to do. Null when it can.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		abstract protected function check( OG_PSR_Document_Source $source );

		/**
		 * Everything the template prints, apart from number and date.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		abstract protected function get_content( OG_PSR_Document_Source $source );

		/**
		 * Settings fields in the format of WooCommerce.
		 *
		 * @return array[]
		 */
		abstract public function get_settings();

		/**
		 * Adds hooks of the type. Called once, on init.
		 */
		public function start() {}

		/**
		 * PDF template.
		 *
		 * @return string Absolute path.
		 */
		public function get_template() {
			return OG_PSR_PATH . 'templates/sales-documents/' . $this->get_id() . '.php';
		}

		/**
		 * Name of one of the type's options.
		 *
		 * @param string $key Key.
		 * @return string
		 */
		public function get_option_name( $key ) {
			return 'ogpsr_sales_' . $this->get_id() . '_' . $key;
		}

		/**
		 * Value of one of the type's settings. The default is the one its field shows.
		 *
		 * @param string $key Key.
		 * @return string
		 */
		public function get_setting( $key ) {
			$name    = $this->get_option_name( $key );
			$default = '';
			foreach ( $this->get_settings() as $field ) {
				if ( ( $field['id'] ?? '' ) === $name ) {
					$default = $field['default'] ?? '';
				}
			}
			return (string) get_option( $name, $default );
		}

		/**
		 * Whether a customer finds the document in their account.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return bool
		 */
		public function is_visible_to_customer( OG_PSR_Sales_Document $document ) {
			return OG_PSR_Sales_Document::STATUS_SENT === $document->get_status();
		}

		/**
		 * Reason why the document cannot be made now. Null when it can.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		final public function get_refusal( OG_PSR_Document_Source $source ) {
			if ( $source->is_erased() ) {
				return new WP_Error( 'ogpsr_erased', __( 'The customer\'s personal data was erased from this order, so no new document can be made from it.', 'semiauto-invoicing' ) );
			}
			return $this->check( $source );
		}

		/**
		 * Source of an order.
		 *
		 * @param int $order_id Order ID.
		 * @return OG_PSR_Order_Source|WP_Error
		 */
		public static function get_source( $order_id ) {
			$order = $order_id > 0 ? wc_get_order( $order_id ) : false;
			if ( ! $order instanceof WC_Order || in_array( $order->get_status(), array( 'trash', 'auto-draft', 'checkout-draft' ), true ) ) {
				return new WP_Error( 'ogpsr_no_order', __( 'This order does not exist any more.', 'semiauto-invoicing' ) );
			}
			return new OG_PSR_Order_Source( $order );
		}

		/**
		 * Creates the document of an order. As long as nothing changed in the order, the existing document is returned, so
		 * clicking twice makes one document. After a change a new one with its own number replaces it.
		 *
		 * @param int $order_id Order ID.
		 * @return OG_PSR_Sales_Document|WP_Error
		 */
		final public function create( $order_id ) {
			$lock = 'doc_' . $this->get_id() . '_' . (int) $order_id;
			if ( ! OG_PSR_Sales_Document_Numbering::lock( $lock ) ) {
				return new WP_Error( 'ogpsr_busy', __( 'This document is being created at the moment. Please try again in a minute.', 'semiauto-invoicing' ) );
			}
			$number = '';
			$file   = '';
			$saved  = false;
			try {
				$source = self::get_source( $order_id );
				if ( is_wp_error( $source ) ) {
					return $source;
				}
				$refusal = $this->get_refusal( $source );
				if ( null !== $refusal ) {
					return $refusal;
				}
				$current = OG_PSR_Sales_Document_Store::get_current( $this->get_id(), $order_id );
				if ( $current && $current->get_signature() === $source->get_signature() ) {
					$restored = OG_PSR_Sales_Document_Files::restore( $current );
					return is_wp_error( $restored ) ? $this->fail( $order_id, $restored ) : $current;
				}

				$number  = OG_PSR_Sales_Document_Numbering::take( $this );
				$content = $this->build_content( $source, $number );
				$pdf     = OG_PSR_Sales_Document_Renderer::render( $this, $content );
				if ( is_wp_error( $pdf ) ) {
					return $this->fail( $order_id, $pdf );
				}
				$file = OG_PSR_Sales_Document_Files::write( $this->get_id(), $number, $pdf );
				if ( is_wp_error( $file ) ) {
					$reason = $file;
					$file   = '';
					return $this->fail( $order_id, $reason );
				}
				$customer = $source->get_customer();
				$document = OG_PSR_Sales_Document_Store::add(
					array(
						'type'        => $this->get_id(),
						'number'      => $number,
						'order_id'    => (int) $order_id,
						'customer_id' => $customer['id'],
						'email'       => $customer['email'],
						'content'     => $content,
						'file'        => $file,
						'signature'   => $source->get_signature(),
						'time'        => $content['time'],
					)
				);
				if ( is_wp_error( $document ) ) {
					return $this->fail( $order_id, $document );
				}
				$saved = true;
				if ( $current ) {
					OG_PSR_Sales_Document_Store::replace( $current, $document );
				}
			} catch ( \Throwable $e ) {
				return $this->fail( $order_id, new WP_Error( 'ogpsr_failed', $e->getMessage() ) );
			} finally {
				if ( ! $saved ) {
					if ( is_string( $file ) && '' !== $file ) {
						OG_PSR_Sales_Document_Files::delete( $file );
					}
					if ( '' !== $number ) {
						OG_PSR_Sales_Document_Numbering::give_back( $this, $number );
					}
				}
				OG_PSR_Sales_Document_Numbering::unlock( $lock );
			}
			/* translators: 1: document name, 2: document number */
			$source->get_order()->add_order_note( sprintf( __( '%1$s %2$s created.', 'semiauto-invoicing' ), $this->get_label(), $number ) );
			OG_PSR_PDF_Generator::report_success( $order_id, $this->get_problem_format() );
			return $document;
		}

		/**
		 * The document as it would be printed now. Nothing is saved and no number is used.
		 *
		 * @param int $order_id Order ID.
		 * @return string|WP_Error PDF.
		 */
		final public function preview( $order_id ) {
			$source = self::get_source( $order_id );
			if ( is_wp_error( $source ) ) {
				return $source;
			}
			$refusal = $this->get_refusal( $source );
			if ( null !== $refusal ) {
				return $refusal;
			}
			try {
				return OG_PSR_Sales_Document_Renderer::render( $this, $this->build_content( $source, __( 'Preview', 'semiauto-invoicing' ) ) );
			} catch ( \Throwable $e ) {
				return new WP_Error( 'ogpsr_failed', $e->getMessage() );
			}
		}

		/**
		 * Whether the order changed after the document was made.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return bool
		 */
		final public function is_out_of_date( OG_PSR_Sales_Document $document ) {
			if ( OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() ) {
				return false;
			}
			$source = self::get_source( $document->get_order_id() );
			return ! is_wp_error( $source ) && ! $source->is_erased() && $source->get_signature() !== $document->get_signature();
		}

		/**
		 * Key of the type in the list of problems.
		 *
		 * @return string
		 */
		final public function get_problem_format() {
			return 'sales-' . $this->get_id();
		}

		/**
		 * Reports a failure to the shop and hands its reason on.
		 *
		 * @param int      $order_id Order ID.
		 * @param WP_Error $reason   Reason.
		 * @return WP_Error
		 */
		private function fail( $order_id, WP_Error $reason ) {
			OG_PSR_Logger::error( $this->get_label() . ': ' . $reason->get_error_message(), $order_id );
			OG_PSR_PDF_Generator::report_failure( $order_id, $this->get_problem_format(), $reason->get_error_message() );
			return $reason;
		}

		/**
		 * Content with the parts all types share, in the language of the shop also when the admin area uses another one.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @param string                 $number Number.
		 * @return array
		 */
		private function build_content( OG_PSR_Document_Source $source, $number ) {
			/**
			 * Filters the language of a sales document.
			 *
			 * @param string                 $locale Locale.
			 * @param OG_PSR_Document_Source $source Source.
			 */
			$locale    = (string) apply_filters( 'ogpsr_sales_document_locale', get_locale(), $source );
			$switched  = switch_to_locale( $locale );
			$generator = new OG_PSR_PDF_Generator();
			add_filter( 'woocommerce_currency_symbol', array( $generator, 'filter_currency_symbol' ), 999, 2 );
			try {
				$customer = $source->get_customer();
				$time     = time();
				return array(
					'locale'   => $locale,
					'title'    => $this->get_label(),
					'number'   => $number,
					'time'     => $time,
					'date'     => self::format_date( $time ),
					'order'    => $source->get_number(),
					'ordered'  => self::format_date( $source->get_date() ),
					'customer' => $customer,
					'currency' => $source->get_currency(),
					'seller'   => self::get_seller(),
					'lines'    => $source->get_lines(),
					'rows'     => $source->get_rows(),
				) + $this->get_content( $source );
			} finally {
				remove_filter( 'woocommerce_currency_symbol', array( $generator, 'filter_currency_symbol' ), 999 );
				if ( $switched ) {
					restore_previous_locale();
				}
			}
		}

		/**
		 * Date in the format of the site.
		 *
		 * @param int $time Timestamp.
		 * @return string '' without a date.
		 */
		protected static function format_date( $time ) {
			return $time > 0 ? (string) wp_date( (string) get_option( 'date_format' ), $time ) : '';
		}

		/**
		 * Seller from the plugin's settings.
		 *
		 * @return array{name: string, lines: string[]}
		 */
		private static function get_seller() {
			$get   = static function ( $key ) {
				return trim( (string) OG_PSR_Settings::get( $key ) );
			};
			$tax   = $get( 'ogpsr_vat_number' );
			$lines = array(
				$get( 'ogpsr_business_address' ),
				$get( 'ogpsr_business_address_2' ),
				trim( $get( 'ogpsr_business_postcode' ) . ' ' . $get( 'ogpsr_business_city' ) ),
				OG_PSR_PDF_Generator::format_country_state( $get( 'ogpsr_business_country' ), $get( 'ogpsr_business_state' ) ),
				$get( 'ogpsr_business_contact' ),
				/* translators: %s: tax number of the shop */
				'' !== $tax ? sprintf( __( 'Tax number: %s', 'semiauto-invoicing' ), $tax ) : '',
			);
			$name  = $get( 'ogpsr_business_name' );
			return array(
				'name'  => '' !== $name ? $name : OG_PSR_Order_Source::to_text( get_bloginfo( 'name' ) ),
				'lines' => array_values( array_filter( $lines, 'strlen' ) ),
			);
		}
	}
}
