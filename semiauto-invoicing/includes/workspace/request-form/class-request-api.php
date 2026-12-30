<?php
/**
 * Receives the request forms.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Api' ) ) {
	/**
	 * Three public addresses: a task for the robot check, names of products, and the request itself. They use admin-ajax.php, which
	 * works on shops that close the REST API to visitors. Pages with a form can be cached: nothing on them runs out, because the
	 * task is fetched when the visitor starts to fill in the form. It takes the place of a nonce, which visitors all share anyway.
	 */
	class OG_PSR_Request_Api {

		/**
		 * Suggestions of one search.
		 */
		const SUGGESTIONS = 10;

		/**
		 * Connects the addresses.
		 */
		public static function init() {
			foreach ( array( 'start', 'products', 'send' ) as $name ) {
				add_action( 'wp_ajax_ogpsr_request_' . $name, array( __CLASS__, $name ) );
				add_action( 'wp_ajax_nopriv_ogpsr_request_' . $name, array( __CLASS__, $name ) );
			}
		}

		// phpcs:disable WordPress.Security.NonceVerification -- Public form: OG_PSR_Request_Guard checks a signed task instead of a nonce, and nothing here acts for a signed-in user.

		/**
		 * Gives a task for the robot check.
		 */
		public static function start() {
			nocache_headers();
			wp_send_json_success( OG_PSR_Request_Guard::create( self::get_form() ) );
		}

		/**
		 * Suggests products every visitor can see.
		 */
		public static function products() {
			$text = isset( $_POST['text'] ) && is_string( $_POST['text'] ) ? mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['text'] ) ) ), 0, 60 ) : '';
			$rows = array();
			if ( mb_strlen( $text ) >= 2 ) {
				$ids = get_posts(
					array(
						'post_type'        => 'product',
						'post_status'      => 'publish',
						's'                => $text,
						'numberposts'      => self::SUGGESTIONS,
						'suppress_filters' => false,
						'fields'           => 'ids',
					)
				);
				foreach ( $ids as $id ) {
					$product = OG_PSR_Request_Fields::get_public_product( $id );
					if ( $product && 'hidden' !== $product->get_catalog_visibility() ) {
						$rows[] = array(
							'id'   => $product->get_id(),
							'name' => OG_PSR_Order_Source::to_text( $product->get_name() ),
						);
					}
				}
			}
			wp_send_json_success( $rows );
		}

		/**
		 * Receives a request.
		 */
		public static function send() {
			nocache_headers();
			$form   = self::get_form();
			$check  = isset( $_POST['check'] ) && is_array( $_POST['check'] ) ? map_deep( wp_unslash( $_POST['check'] ), 'sanitize_text_field' ) : array();
			$trap   = isset( $_POST['homepage'] ) && is_scalar( $_POST['homepage'] ) ? sanitize_text_field( wp_unslash( $_POST['homepage'] ) ) : '';
			$result = OG_PSR_Request_Guard::check( $form, $check, $trap );
			if ( is_wp_error( $result ) ) {
				self::refuse( $result );
			}
			// One task, one request: a second click or a repeated transmission gets the answer of the first.
			$task = 'rq_' . substr( $check['hash'], 0, 32 );
			if ( ! OG_PSR_Sales_Document_Numbering::lock( $task ) ) {
				self::refuse( new WP_Error( 'busy', __( 'The shop is busy. Please try again in a minute.', 'semiauto-invoicing' ) ) );
			}
			try {
				$id     = (int) get_transient( 'ogpsr_' . $task );
				$is_new = $id < 1;
				$id     = $is_new ? self::receive( $form ) : $id;
				if ( $is_new && ! is_wp_error( $id ) ) {
					set_transient( 'ogpsr_' . $task, $id, OG_PSR_Request_Guard::TIME + HOUR_IN_SECONDS );
				}
			} catch ( \Throwable $e ) {
				OG_PSR_Logger::error( 'Quote request not saved: ' . $e->getMessage() );
				$is_new = false;
				$id     = new WP_Error( 'failed', __( 'Your request could not be saved. Your text is still here. Please try again or write to us by e-mail.', 'semiauto-invoicing' ) );
			} finally {
				OG_PSR_Sales_Document_Numbering::unlock( $task );
			}
			if ( is_wp_error( $id ) ) {
				self::refuse( $id );
			}
			if ( $is_new ) {
				OG_PSR_Request_Guard::count_request();
				self::notify( $id );
			}
			wp_send_json_success( array( 'text' => OG_PSR_Request_Forms::get_text( $form, 'thanks' ) ) );
		}

		/**
		 * Checks and saves the entries.
		 *
		 * @param array $form Form.
		 * @return int|WP_Error Request ID. The data of an error holds the problems by field.
		 */
		private static function receive( array $form ) {
			$fields = OG_PSR_Request_Forms::get_fields( $form );
			$input  = isset( $_POST['field'] ) && is_array( $_POST['field'] ) ? wp_unslash( $_POST['field'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every kind of field sanitizes its own entry.

			list( $values, $errors ) = OG_PSR_Request_Fields::clean( $fields, $input );
			if ( 'check' === $form['privacy'] && empty( $_POST['privacy'] ) ) {
				$errors['privacy'] = __( 'Please agree, so that we may answer your request.', 'semiauto-invoicing' );
			}
			if ( $errors ) {
				return new WP_Error( 'fields', __( 'Please check the marked fields.', 'semiauto-invoicing' ), $errors );
			}
			$entries = array();
			foreach ( $fields as $field ) {
				if ( isset( $values[ $field['id'] ] ) && ! in_array( $values[ $field['id'] ], array( '', array() ), true ) ) {
					$entries[] = array_intersect_key( $field, array_flip( array( 'id', 'type', 'label' ) ) ) + array( 'value' => $values[ $field['id'] ] );
				}
			}
			$entries = self::add_product( $entries, $fields );
			$text    = '';
			foreach ( $entries as $entry ) {
				$text .= OG_PSR_Request_Fields::get_text( $entry, $entry['value'] ) . "\n";
			}
			if ( OG_PSR_Request_Guard::is_blocked( $values['name'], $values['email'], $text ) ) {
				return new WP_Error( 'blocked', OG_PSR_Request_Guard::get_refusal() );
			}
			$data = array(
				'form'      => $form['id'],
				'form_name' => OG_PSR_Request_Forms::get_text( $form, 'name' ),
				'fields'    => $entries,
				'page'      => self::get_page(),
				'privacy'   => 'no' === $form['privacy'] ? '' : OG_PSR_Request_Forms::get_text( $form, 'privacy_text' ),
				'agreed'    => 'check' === $form['privacy'],
			);
			/**
			 * Filters a checked request before it is saved, for example to keep its files.
			 *
			 * @param array|WP_Error $data Request.
			 * @param array          $form Form.
			 */
			$data = apply_filters( 'ogpsr_request_data', $data, $form );
			return is_wp_error( $data ) ? $data : OG_PSR_Request_Store::add( $data );
		}

		/**
		 * Adds the product of the page when the form does not ask for products.
		 *
		 * @param array $entries Entries.
		 * @param array $fields  Fields of the form.
		 * @return array
		 */
		private static function add_product( array $entries, array $fields ) {
			$product = isset( $_POST['about'] ) && is_scalar( $_POST['about'] ) ? OG_PSR_Request_Fields::get_public_product( absint( wp_unslash( $_POST['about'] ) ) ) : null;
			if ( $product && ! in_array( 'products', array_column( $fields, 'type' ), true ) ) {
				$entries[] = array(
					'id'    => 'products',
					'type'  => 'products',
					'label' => OG_PSR_Request_Fields::get_standard()['products']['label'],
					'value' => array(
						array(
							'product' => $product->get_id(),
							'name'    => OG_PSR_Order_Source::to_text( $product->get_name() ),
							'qty'     => '1',
						),
					),
				);
			}
			return $entries;
		}

		// phpcs:enable WordPress.Security.NonceVerification

		/**
		 * Tells the shop. A failed e-mail never loses the request: it is in the list and on the dashboard.
		 *
		 * @param int $id Request ID.
		 */
		private static function notify( $id ) {
			$request = OG_PSR_Request_Store::get( $id );
			try {
				$email = WC()->mailer()->get_emails()['OG_PSR_Email_Request'] ?? null;
				if ( $email && $email->is_enabled() && ! $email->trigger( $request ) ) {
					OG_PSR_Logger::error( 'The e-mail about quote request ' . $id . ' could not be sent.' );
				}
				/**
				 * Runs after a new request was saved and the shop was told.
				 *
				 * @param array $request Request.
				 */
				do_action( 'ogpsr_request_received', $request );
			} catch ( \Throwable $e ) {
				OG_PSR_Logger::error( 'E-mail about quote request ' . $id . ' failed: ' . $e->getMessage() );
			}
		}

		/**
		 * Form the visitor filled in.
		 *
		 * @return array
		 */
		private static function get_form() {
			$id = isset( $_POST['form'] ) && is_string( $_POST['form'] ) ? sanitize_key( wp_unslash( $_POST['form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only chooses the form.
			return OG_PSR_Request_Forms::get( $id );
		}

		/**
		 * Page of the shop on which the form was, without what follows the question mark.
		 *
		 * @return string
		 */
		private static function get_page() {
			$page = strtok( (string) wp_get_raw_referer(), '?#' );
			return $page && wp_validate_redirect( $page, '' ) ? esc_url_raw( $page ) : '';
		}

		/**
		 * Answers with a problem.
		 *
		 * @param WP_Error $error Problem.
		 */
		private static function refuse( WP_Error $error ) {
			wp_send_json_error(
				array(
					'code'   => $error->get_error_code(),
					'text'   => $error->get_error_message(),
					'fields' => (object) ( is_array( $error->get_error_data() ) ? $error->get_error_data() : array() ),
				)
			);
		}
	}
}
