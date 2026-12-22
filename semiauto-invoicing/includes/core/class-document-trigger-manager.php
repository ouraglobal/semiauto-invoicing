<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Automates Document generation on Order Status triggers
 *
 * @package SemiAutoInvoicing
 */
final class OG_PSR_Document_Trigger_Manager {
    /**
     * Scheduled action that makes the outdated documents of an order again.
     */
    const REFRESH_HOOK = 'ogpsr_refresh_documents';

    /**
     * Scheduled action that creates the documents a status change should have created. A server that ends the request
     * early (too much work at once, a time or memory limit) reports nothing, so the result is checked later.
     */
    const CHECK_HOOK = 'ogpsr_check_documents';

    /**
     * Attempts to create a missing document before the shop is told.
     */
    private const CHECK_ATTEMPTS = 3;

    private const DOCUMENT_SETTINGS = array(
        'thermal'   => 'ogpsr_thermal_generation_trigger',
        'a4'        => 'ogpsr_a4_generation_trigger',
        'packaging' => 'ogpsr_packaging_generation_trigger',
    );

    /**
     * Register hooks dynamically based on store settings
     */
    public static function init() {
        $statuses = array();
        foreach ( self::DOCUMENT_SETTINGS as $setting_key ) {
            $statuses[] = sanitize_key( OG_PSR_Settings::get( $setting_key, '' ) );
        }
        // Planned before anything is created (priority 1), so the check also runs when the request ends early.
        foreach ( array_unique( array_filter( $statuses ) ) as $status ) {
            add_action( 'woocommerce_order_status_' . $status, static function ( $order_id ) use($status) {
                self::plan_check( $order_id, $status );
            }, 1 );
        }
        add_action(
            self::CHECK_HOOK,
            array(__CLASS__, 'check_documents'),
            10,
            3
        );
        foreach ( self::DOCUMENT_SETTINGS as $document_type => $setting_key ) {
            $status = sanitize_key( OG_PSR_Settings::get( $setting_key, '' ) );
            if ( '' === $status ) {
                continue;
            }
            add_action( 'woocommerce_order_status_' . $status, function ( $order_id ) use($document_type) {
                self::generate_document( (int) $order_id, $document_type );
            }, 20 );
        }
        // REST API Order Creation Trigger
        add_action(
            'woocommerce_rest_insert_shop_order_object',
            array(__CLASS__, 'handle_rest_order_creation'),
            20,
            3
        );
        // New orders that start as "Pending payment": classic checkout, and orders the shop adds (after WooCommerce saved
        // them at priority 40).
        add_action( 'woocommerce_checkout_order_processed', array(__CLASS__, 'handle_new_pending_order'), 20 );
        add_action( 'woocommerce_process_shop_order_meta', array(__CLASS__, 'handle_new_pending_order'), 60 );
        add_action( 'woocommerce_update_order', array(__CLASS__, 'schedule_refresh'), 20 );
        add_action( self::REFRESH_HOOK, array(__CLASS__, 'refresh_documents') );
    }

    /**
     * Creates the documents set to "Pending payment" for a new order. WooCommerce announces no status change for an
     * order that starts with this status (checkout, or added by the shop).
     *
     * @param int $order_id Order ID.
     */
    public static function handle_new_pending_order( $order_id ) {
        if ( !in_array( 'pending', array_map( static fn( $setting_key ) => (string) OG_PSR_Settings::get( $setting_key, '' ), self::DOCUMENT_SETTINGS ), true ) ) {
            return;
        }
        $order = wc_get_order( $order_id );
        if ( !$order instanceof WC_Order || !$order->has_status( 'pending' ) ) {
            return;
        }
        self::plan_check( $order->get_id(), 'pending' );
        foreach ( self::DOCUMENT_SETTINGS as $document_type => $setting_key ) {
            if ( 'pending' === OG_PSR_Settings::get( $setting_key, '' ) && '' === OG_PSR_PDF_Generator::get_customer_file( $order, $document_type ) ) {
                self::generate_document( $order->get_id(), $document_type );
            }
        }
    }

    /**
     * Plans new versions of the existing documents after an order was changed, so nobody downloads an outdated one.
     * Issued and sent invoices, and the documents of cancelled, failed and refunded orders, stay as they are.
     *
     * @param int $order_id Order ID.
     */
    public static function schedule_refresh( $order_id ) {
        if ( !function_exists( 'as_schedule_single_action' ) || !did_action( 'action_scheduler_init' ) || empty( self::get_outdated_documents( $order_id ) ) ) {
            return;
        }
        $args = array((int) $order_id);
        if ( false === as_next_scheduled_action( self::REFRESH_HOOK, $args, 'semiauto-invoicing' ) ) {
            as_schedule_single_action(
                time() + MINUTE_IN_SECONDS,
                self::REFRESH_HOOK,
                $args,
                'semiauto-invoicing'
            );
        }
    }

    /**
     * Makes the outdated documents of an order again (planned by schedule_refresh()).
     *
     * @param int $order_id Order ID.
     */
    public static function refresh_documents( $order_id ) {
        foreach ( self::get_outdated_documents( $order_id ) as $document_type ) {
            self::generate_document( (int) $order_id, $document_type );
        }
    }

    /**
     * Existing documents of an order that no longer match it.
     *
     * @param int $order_id Order ID.
     * @return string[]
     */
    private static function get_outdated_documents( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( !$order instanceof WC_Order || $order->has_status( array(
            'cancelled',
            'failed',
            'refunded',
            'trash'
        ) ) ) {
            return array();
        }
        return array_filter( array_keys( self::DOCUMENT_SETTINGS ), static fn( $document_type ) => OG_PSR_PDF_Generator::is_format_enabled( $document_type ) && OG_PSR_PDF_Generator::needs_refresh( $order, $document_type ) );
    }

    /**
     * Plans the check of the documents a status change creates.
     *
     * @param int    $order_id Order ID.
     * @param string $status   Order status that creates the documents.
     * @param int    $attempt  Attempt, starting at 1.
     */
    private static function plan_check( $order_id, $status, $attempt = 1 ) {
        if ( !function_exists( 'as_schedule_single_action' ) || !did_action( 'action_scheduler_init' ) ) {
            return;
        }
        $args = array((int) $order_id, (string) $status, (int) $attempt);
        if ( false === as_next_scheduled_action( self::CHECK_HOOK, $args, 'semiauto-invoicing' ) ) {
            as_schedule_single_action(
                time() + (( 1 === $attempt ? 10 * MINUTE_IN_SECONDS : HOUR_IN_SECONDS )),
                self::CHECK_HOOK,
                $args,
                'semiauto-invoicing'
            );
        }
    }

    /**
     * Creates the documents that are missing although a status change should have created them, and tells the shop in an
     * order note. After the last attempt a document that is still missing is reported like any other failed document.
     *
     * @param int    $order_id Order ID.
     * @param string $status   Order status that should have created them.
     * @param int    $attempt  Attempt, starting at 1.
     */
    public static function check_documents( $order_id, $status, $attempt = 1 ) {
        $order = wc_get_order( $order_id );
        if ( !$order instanceof WC_Order || OG_PSR_PDF_Generator::is_personal_data_erased( $order ) || !$order->has_status( $status ) && $order->has_status( array(
            'cancelled',
            'failed',
            'refunded',
            'trash'
        ) ) ) {
            return;
        }
        $missing = self::get_missing_documents( $order, $status );
        // The next attempt is planned first: the server may end this one early as well.
        if ( !empty( $missing ) && $attempt < self::CHECK_ATTEMPTS ) {
            self::plan_check( $order_id, $status, $attempt + 1 );
        }
        foreach ( $missing as $document_type ) {
            self::generate_document( (int) $order_id, $document_type );
        }
        $order = wc_get_order( $order_id );
        $still_missing = self::get_missing_documents( $order, $status );
        $created = array();
        foreach ( array_diff( $missing, $still_missing ) as $document_type ) {
            $created[] = OG_PSR_Email_Handler::get_format_label( $document_type, (int) $order_id );
        }
        if ( !empty( $created ) ) {
            $order->add_order_note( sprintf( 
                /* translators: 1: list of documents, 2: order status */
                __( 'Created later: %1$s. They were missing after the order status changed to "%2$s", for example because the server stopped the request. Please check that the customer received the e-mail.', 'semiauto-invoicing' ),
                implode( ', ', $created ),
                wc_get_order_status_name( $status )
             ) );
        }
        if ( $attempt >= self::CHECK_ATTEMPTS ) {
            foreach ( $still_missing as $document_type ) {
                OG_PSR_PDF_Generator::report_failure( (int) $order_id, $document_type, __( 'The document is still missing after several attempts. Open the order and click "Generate".', 'semiauto-invoicing' ) );
            }
        }
    }

    /**
     * Documents set to an order status that do not exist. One that is withheld or not allowed is not missing.
     *
     * @param WC_Order $order  Order.
     * @param string   $status Order status.
     * @return string[]
     */
    private static function get_missing_documents( $order, $status ) {
        $missing = array();
        foreach ( self::DOCUMENT_SETTINGS as $document_type => $setting_key ) {
            if ( sanitize_key( OG_PSR_Settings::get( $setting_key, '' ) ) === $status && OG_PSR_PDF_Generator::is_format_enabled( $document_type ) && OG_PSR_PDF_Generator::is_generation_allowed( $order, $document_type ) && '' === OG_PSR_PDF_Generator::get_customer_file( $order, $document_type ) && !('a4' === $document_type && (bool) apply_filters( 'ogpsr_a4_invoice_withheld', false, $order )) ) {
                $missing[] = $document_type;
            }
        }
        return $missing;
    }

    /**
     * Handle orders created via WooCommerce REST API (POST /wp-json/wc/v3/orders)
     *
     * @param WC_Order         $order   The WC_Order object
     * @param WP_REST_Request  $request The REST request object
     * @param bool             $creating True if order is being created
     */
    public static function handle_rest_order_creation( $order, $request, $creating ) {
        if ( !$creating || !$order instanceof WC_Order ) {
            return;
        }
        $order_status = $order->get_status();
        foreach ( self::DOCUMENT_SETTINGS as $document_type => $setting_key ) {
            $status = sanitize_key( OG_PSR_Settings::get( $setting_key, '' ) );
            if ( '' !== $status && $status === $order_status ) {
                self::generate_document( $order->get_id(), $document_type );
            }
        }
    }

    /**
     * Execute PDF generation using the core PDF Generator service
     */
    private static function generate_document( $order_id, $document_type ) {
        $order = wc_get_order( $order_id );
        if ( !$order ) {
            return;
        }
        if ( !class_exists( 'OG_PSR_PDF_Generator' ) ) {
            return;
        }
        // A trigger saved for a document that is switched off creates nothing: no screen would show the file.
        if ( isset( self::DOCUMENT_SETTINGS[$document_type] ) && !OG_PSR_PDF_Generator::is_format_enabled( $document_type ) ) {
            return;
        }
        // Document generation runs inside order status changes and REST order creation: an error while rendering must
        // never stop the order itself. The failure is logged and the document can be generated again from the order.
        try {
            $pdf_gen = new OG_PSR_PDF_Generator();
            switch ( $document_type ) {
                case 'thermal':
                    $pdf_gen->generate_thermal( $order_id );
                    break;
                case 'a4':
                    $pdf_gen->generate_a4( $order_id );
                    break;
                case 'packaging':
                    $pdf_gen->generate_packaging( $order_id );
                    break;
                default:
                    break;
            }
        } catch ( \Throwable $e ) {
            if ( class_exists( 'OG_PSR_Logger' ) ) {
                OG_PSR_Logger::error( 'Document generation failed (' . sanitize_key( (string) $document_type ) . '): ' . $e->getMessage(), $order_id );
            }
            OG_PSR_PDF_Generator::report_failure( $order_id, (string) $document_type, $e->getMessage() );
        }
    }

}
