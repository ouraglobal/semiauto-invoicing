<?php

/**
 * Email Attachment Handler
 * 
 * Manages the intelligent attachment of PDFs and XMLs to WooCommerce emails.
 * 
 * @package SemiAutoInvoicing
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class OG_PSR_Email_Handler {
    public static $is_sending_reminder = false;

    /**
     * Option holding the documents that could not be generated (not autoloaded).
     */
    const FAILED_OPTION = 'ogpsr_failed_documents';

    /**
     * Option holding the time of the last problem email and the failed attempts since (not autoloaded).
     */
    const PROBLEM_STATE_OPTION = 'ogpsr_problem_email_state';

    /**
     * Action Scheduler hook and group of the problem email.
     */
    const PROBLEM_HOOK = 'ogpsr_send_problem_email';

    const PROBLEM_GROUP = 'semiauto-invoicing';

    /**
     * Attempts to hand a problem email to the mailer before waiting for the next problem.
     */
    const PROBLEM_ATTEMPTS = 3;

    public function __construct() {
        add_filter(
            'woocommerce_email_attachments',
            array($this, 'handle_attachments'),
            10,
            4
        );
        add_filter( 'woocommerce_email_classes', array(__CLASS__, 'register_email_classes') );
        add_filter(
            'woocommerce_email_styles',
            array(__CLASS__, 'add_email_styles'),
            10,
            2
        );
        add_action(
            'ogpsr_document_generation_failed',
            array(__CLASS__, 'record_failed_document'),
            10,
            3
        );
        add_action(
            'ogpsr_document_generated',
            array(__CLASS__, 'forget_failed_document'),
            10,
            2
        );
        add_action( self::PROBLEM_HOOK, array(__CLASS__, 'send_problem_email') );
    }

    /**
     * Records a document that could not be generated and plans the problem email. A failure the store manager sees on
     * screen is not recorded.
     *
     * @param int    $document_id Order or refund ID.
     * @param string $format      Document format.
     * @param string $reason      Reason.
     */
    public static function record_failed_document( $document_id, $format, $reason ) {
        $document = ( $document_id > 0 ? wc_get_order( $document_id ) : false );
        if ( !$document instanceof WC_Abstract_Order || self::is_shown_on_screen() ) {
            return;
        }
        $failed = self::get_failed_documents();
        $key = (int) $document_id . '|' . $format;
        // Server paths do not belong in an email.
        $reason = trim( wp_strip_all_tags( str_replace( array(ABSPATH, wp_normalize_path( ABSPATH )), '', (string) $reason ) ) );
        if ( '' === $reason ) {
            $reason = __( 'No reason was given; see WooCommerce > Status > Logs, source semiauto-invoicing.', 'semiauto-invoicing' );
        }
        $failed[$key] = array(
            'document_id' => (int) $document_id,
            'format'      => (string) $format,
            'reason'      => mb_substr( $reason, 0, 500 ),
            'seen'        => time(),
            'mailed'      => !empty( $failed[$key]['mailed'] ),
        );
        self::save_failed_documents( $failed );
        if ( !$failed[$key]['mailed'] ) {
            self::schedule_problem_email();
        }
    }

    /**
     * Forgets the failure of a document that was generated after all.
     *
     * @param int    $document_id Order or refund ID.
     * @param string $format      Document format.
     */
    public static function forget_failed_document( $document_id, $format ) {
        $failed = self::get_failed_documents();
        $key = (int) $document_id . '|' . $format;
        if ( isset( $failed[$key] ) ) {
            unset($failed[$key]);
            self::save_failed_documents( $failed );
        }
    }

    /**
     * Documents that could not be generated.
     *
     * @return array<string, array>
     */
    private static function get_failed_documents() {
        $failed = get_option( self::FAILED_OPTION, array() );
        return ( is_array( $failed ) ? $failed : array() );
    }

    /**
     * Saves the failed documents: the newest 200 of the last 30 days.
     *
     * @param array $failed Failed documents.
     */
    private static function save_failed_documents( array $failed ) {
        $cutoff = time() - 30 * DAY_IN_SECONDS;
        $failed = array_filter( $failed, static function ( $entry ) use($cutoff) {
            return is_array( $entry ) && (int) ($entry['seen'] ?? 0) >= $cutoff;
        } );
        uasort( $failed, static function ( $a, $b ) {
            return (int) $b['seen'] <=> (int) $a['seen'];
        } );
        update_option( self::FAILED_OPTION, array_slice(
            $failed,
            0,
            200,
            true
        ), false );
    }

    /**
     * True when the store manager started the request and reads the error on screen: an action of this plugin, a document
     * download or a command they typed. WooCommerce's own buttons do not show it.
     *
     * @return bool
     */
    private static function is_shown_on_screen() {
        if ( wp_doing_cron() || defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return false;
        }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only: which request met the failure.
        if ( current_user_can( 'manage_woocommerce' ) ) {
            $action = ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '' );
            if ( 0 === strpos( $action, 'ogpsr' ) || isset( $_GET['ogpsr_download_order'] ) ) {
                return true;
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        return (defined( 'WP_CLI' ) && WP_CLI || 'cli' === PHP_SAPI) && !wp_doing_ajax() && !self::is_scheduled_job();
    }

    /**
     * True while Action Scheduler runs a job, also when a server starts it from the command line.
     *
     * @return bool
     */
    public static function is_scheduled_job() {
        return did_action( 'action_scheduler_begin_execute' ) > did_action( 'action_scheduler_after_execute' ) + did_action( 'action_scheduler_failed_execution' );
    }

    /**
     * Plans the problem email 10 minutes from now, or one hour after the last one. One email is planned at a time.
     *
     * @param int $delay Seconds to wait.
     */
    public static function schedule_problem_email( $delay = 600 ) {
        if ( !function_exists( 'as_schedule_single_action' ) ) {
            return;
        }
        if ( !did_action( 'action_scheduler_init' ) ) {
            add_action(
                'action_scheduler_init',
                array(__CLASS__, 'schedule_problem_email'),
                10,
                0
            );
            return;
        }
        $planned = as_get_scheduled_actions( array(
            'hook'     => self::PROBLEM_HOOK,
            'status'   => ActionScheduler_Store::STATUS_PENDING,
            'per_page' => 1,
        ), 'ids' );
        if ( !empty( $planned ) ) {
            return;
        }
        $state = self::get_problem_state();
        as_schedule_single_action(
            max( time() + (int) $delay, $state['last_sent'] + HOUR_IN_SECONDS ),
            self::PROBLEM_HOOK,
            array(),
            self::PROBLEM_GROUP
        );
    }

    /**
     * Time of the last problem email and failed attempts since.
     *
     * @return array{last_sent:int, attempts:int}
     */
    private static function get_problem_state() {
        $state = get_option( self::PROBLEM_STATE_OPTION, array() );
        return array(
            'last_sent' => ( is_array( $state ) ? (int) ($state['last_sent'] ?? 0) : 0 ),
            'attempts'  => ( is_array( $state ) ? (int) ($state['attempts'] ?? 0) : 0 ),
        );
    }

    /**
     * Sends one email with every problem that is still open and was not emailed yet (Action Scheduler job).
     */
    public static function send_problem_email() {
        $state = self::get_problem_state();
        if ( $state['last_sent'] + HOUR_IN_SECONDS > time() ) {
            self::schedule_problem_email();
            return;
        }
        $problems = self::collect_problems();
        if ( empty( $problems ) ) {
            return;
        }
        $keys = array_keys( $problems );
        $emails = WC()->mailer()->get_emails();
        $email = $emails['OG_PSR_Email_Admin_Problem'] ?? null;
        if ( !$email instanceof OG_PSR_Email_Admin_Problem || !$email->is_enabled() || !$email->get_recipient() ) {
            // Switched off: these problems are not emailed later either when the email is switched on again.
            self::mark_problems_mailed( $keys );
            return;
        }
        if ( $email->trigger( $problems ) ) {
            self::mark_problems_mailed( $keys );
            update_option( self::PROBLEM_STATE_OPTION, array(
                'last_sent' => time(),
                'attempts'  => 0,
            ), false );
            /* translators: %d: number of problems */
            OG_PSR_Logger::info( sprintf( __( 'Invoicing problem email sent (%d problems).', 'semiauto-invoicing' ), count( $problems ) ) );
            return;
        }
        ++$state['attempts'];
        $retry = $state['attempts'] < self::PROBLEM_ATTEMPTS;
        if ( !$retry ) {
            $state['attempts'] = 0;
        }
        update_option( self::PROBLEM_STATE_OPTION, $state, false );
        OG_PSR_Logger::error( 'The invoicing problem email could not be handed to the mailer.' );
        if ( $retry ) {
            self::schedule_problem_email( HOUR_IN_SECONDS );
        }
    }

    /**
     * Open problems that were not emailed yet, ready for the email: without customer details and with a link to the
     * order. Problems of deleted orders are left out.
     *
     * @return array<string, array>
     */
    private static function collect_problems() {
        $problems = array();
        foreach ( self::get_failed_documents() as $key => $entry ) {
            if ( empty( $entry['mailed'] ) ) {
                $problems[$key] = array(
                    'document_id' => (int) $entry['document_id'],
                    'label'       => self::get_format_label( (string) $entry['format'], (int) $entry['document_id'] ),
                    'status'      => __( 'Not created', 'semiauto-invoicing' ),
                    'reason'      => (string) $entry['reason'],
                    'fix'         => __( 'Open the order and create the document again. An email to your customer may have been sent without it.', 'semiauto-invoicing' ),
                );
            }
        }
        /**
         * Filters the open problems of the problem email.
         *
         * @param array[] $problems Problems keyed by ID, with document_id, label, status, reason and fix.
         */
        $problems = (array) apply_filters( 'ogpsr_admin_problems', $problems );
        $ready = array();
        foreach ( $problems as $key => $problem ) {
            $document = wc_get_order( (int) $problem['document_id'] );
            $order = ( $document instanceof WC_Order_Refund ? wc_get_order( $document->get_parent_id() ) : $document );
            if ( !$order instanceof WC_Order || 'trash' === $order->get_status() ) {
                self::mark_problems_mailed( array($key) );
                continue;
            }
            $ready[$key] = array(
                'document' => sprintf( __( '%1$s for order #%2$s', 'semiauto-invoicing' ), $problem['label'], $order->get_order_number() ),
                'status'   => (string) $problem['status'],
                'reason'   => self::hide_customer_details( (string) $problem['reason'], $order ),
                'fix'      => (string) $problem['fix'],
                'url'      => $order->get_edit_order_url(),
            );
        }
        return $ready;
    }

    /**
     * Marks problems as emailed.
     *
     * @param string[] $keys Problem IDs.
     */
    private static function mark_problems_mailed( array $keys ) {
        $failed = self::get_failed_documents();
        $changed = false;
        foreach ( $keys as $key ) {
            if ( isset( $failed[$key] ) ) {
                $failed[$key]['mailed'] = true;
                $changed = true;
            }
        }
        if ( $changed ) {
            self::save_failed_documents( $failed );
        }
        /**
         * Fires when problems were emailed, or will not be.
         *
         * @param string[] $keys Problem IDs.
         */
        do_action( 'ogpsr_admin_problems_mailed', $keys );
    }

    /**
     * Name of a document format.
     *
     * @param string $format      Document format.
     * @param int    $document_id Order or refund ID.
     * @return string
     */
    private static function get_format_label( $format, $document_id ) {
        $labels = array(
            'thermal'   => __( 'Thermal receipt', 'semiauto-invoicing' ),
            'a4'        => __( 'A4 invoice', 'semiauto-invoicing' ),
            'packaging' => __( 'Packaging slip', 'semiauto-invoicing' ),
        );
        /**
         * Filters the name of a document in the problem email.
         *
         * @param string $label       Name.
         * @param string $format      Document format.
         * @param int    $document_id Order or refund ID.
         */
        return (string) apply_filters(
            'ogpsr_problem_document_label',
            $labels[$format] ?? __( 'Document', 'semiauto-invoicing' ),
            $format,
            $document_id
        );
    }

    /**
     * Replaces the customer's name, address, contact data and recorded identifiers in a text.
     *
     * @param string   $text  Text.
     * @param WC_Order $order Order.
     * @return string
     */
    private static function hide_customer_details( $text, $order ) {
        $values = array();
        foreach ( array('billing', 'shipping') as $type ) {
            $address = (array) $order->get_address( $type );
            unset($address['country'], $address['state']);
            $values = array_merge( $values, array_values( $address ) );
            $values[] = trim( ($address['first_name'] ?? '') . ' ' . ($address['last_name'] ?? '') );
        }
        /**
         * Filters the customer details that must not appear in the problem email.
         *
         * @param string[] $values Values to hide.
         * @param WC_Order $order  Order.
         */
        $values = (array) apply_filters( 'ogpsr_problem_private_values', $values, $order );
        $values = array_unique( array_filter( array_map( 'trim', array_map( 'strval', $values ) ), static fn( $value ) => mb_strlen( $value ) >= 3 ) );
        // The longest first, so a full name is replaced before its parts.
        usort( $values, static fn( $a, $b ) => mb_strlen( $b ) <=> mb_strlen( $a ) );
        foreach ( $values as $value ) {
            $hidden = preg_replace( '/(?<![\\p{L}\\p{N}])' . preg_quote( $value, '/' ) . '(?![\\p{L}\\p{N}])/iu', '[…]', $text );
            $text = ( null !== $hidden ? $hidden : $text );
        }
        return $text;
    }

    /**
     * The e-mail ID the attachment settings use for a WooCommerce e-mail: WooCommerce sends a partial refund with the
     * "Refunded order" e-mail under the ID customer_partially_refunded_order, which the settings list as
     * customer_refunded_order.
     *
     * @param string $email_id WooCommerce e-mail ID.
     * @return string
     */
    public static function get_setting_email_id( $email_id ) {
        return ( 'customer_partially_refunded_order' === $email_id ? 'customer_refunded_order' : (string) $email_id );
    }

    /**
     * Register the customer document email and the problem email with the WooCommerce mailer.
     *
     * @param array $emails Registered WooCommerce email classes.
     * @return array
     */
    public static function register_email_classes( $emails ) {
        require_once OG_PSR_PATH . 'includes/handlers/class-email-customer-document.php';
        if ( class_exists( 'OG_PSR_Email_Customer_Document' ) ) {
            $emails['OG_PSR_Email_Customer_Document'] = new OG_PSR_Email_Customer_Document();
        }
        require_once OG_PSR_PATH . 'includes/handlers/class-email-admin-problem.php';
        if ( class_exists( 'OG_PSR_Email_Admin_Problem' ) ) {
            $emails['OG_PSR_Email_Admin_Problem'] = new OG_PSR_Email_Admin_Problem();
        }
        return $emails;
    }

    /**
     * Append the plugin email stylesheet to WooCommerce email CSS for the plugin's own emails.
     *
     * WooCommerce inlines this CSS into the message for mail client compatibility.
     *
     * @param string        $css   WooCommerce email CSS.
     * @param WC_Email|null $email Email being rendered.
     * @return string
     */
    public static function add_email_styles( $css, $email = null ) {
        if ( !is_object( $email ) || !isset( $email->id ) || !in_array( $email->id, array('ogpsr_customer_document', 'ogpsr_admin_problem'), true ) ) {
            return $css;
        }
        return $css . self::read_email_stylesheet( OG_PSR_PATH . 'assets/css/ogpsr-email.css' );
    }

    /**
     * Read a plugin email stylesheet through the WordPress Filesystem API.
     *
     * @param string $path Absolute stylesheet path inside the plugin assets directory.
     * @return string
     */
    public static function read_email_stylesheet( $path ) {
        global $wp_filesystem;
        if ( empty( $wp_filesystem ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }
        $path = wp_normalize_path( $path );
        $assets_dir = wp_normalize_path( OG_PSR_PATH . 'assets/css/' );
        if ( !$wp_filesystem || 0 !== strpos( $path, $assets_dir ) || '.css' !== substr( $path, -4 ) || !$wp_filesystem->exists( $path ) ) {
            return '';
        }
        return "\n" . (string) $wp_filesystem->get_contents( $path );
    }

    /**
     * Determine which documents to attach to outgoing emails
     */
    public function handle_attachments(
        $attachments,
        $email_id,
        $order,
        $email = null
    ) {
        if ( !$order instanceof WC_Abstract_Order ) {
            return $attachments;
        }
        // The attachment settings list WooCommerce's e-mails by ID; a partial refund is sent by the "Refunded order"
        // e-mail under its own ID.
        $setting_id = self::get_setting_email_id( $email_id );
        $order_id = $order->get_id();
        $pdf_gen = new OG_PSR_PDF_Generator();
        $formats = (array) OG_PSR_Settings::get( 'ogpsr_receipt_formats', array('thermal') );
        // 1. Thermal Receipt Attachment
        $thermal_emails = (array) OG_PSR_Settings::get( 'ogpsr_email_ids', array('new_order') );
        if ( class_exists( 'OG_PSR_Document_Registry' ) && OG_PSR_Document_Registry::is_email_attachable( 'thermal' ) && in_array( 'thermal', $formats, true ) && (in_array( $setting_id, $thermal_emails, true ) || self::$is_sending_reminder && 'customer_invoice' === $email_id) ) {
            $file = self::generate_safely( $pdf_gen, 'generate_thermal', $order_id );
            if ( $file && OG_PSR_Document_Registry::validate_document_file( $file, 'thermal' ) ) {
                $attachments[] = $file;
                /* translators: %s: WooCommerce email identifier */
                OG_PSR_Logger::info( sprintf( __( 'Attached Thermal Receipt to %s email', 'semiauto-invoicing' ), $email_id ), $order_id );
            }
        }
        // 2. A4 Invoice Attachment
        $a4_emails = (array) OG_PSR_Settings::get( 'ogpsr_a4_email_ids', array() );
        if ( class_exists( 'OG_PSR_Document_Registry' ) && OG_PSR_Document_Registry::is_email_attachable( 'a4' ) && in_array( 'a4', $formats, true ) && in_array( $setting_id, $a4_emails, true ) ) {
            $file = self::generate_safely( $pdf_gen, 'generate_a4', $order_id );
            if ( $file && OG_PSR_Document_Registry::validate_document_file( $file, 'a4' ) ) {
                $attachments[] = $file;
                /* translators: %s: WooCommerce email identifier */
                OG_PSR_Logger::info( sprintf( __( 'Attached A4 Invoice to %s email', 'semiauto-invoicing' ), $email_id ), $order_id );
                if ( $email instanceof WC_Email && $email->is_customer_email() ) {
                    OG_PSR_PDF_Generator::mark_sent( $order_id );
                }
            }
        }
        // 3. Packaging Slip Attachment
        $packaging_emails = (array) OG_PSR_Settings::get( 'ogpsr_packaging_email_ids', array() );
        if ( class_exists( 'OG_PSR_Document_Registry' ) && OG_PSR_Document_Registry::is_email_attachable( 'packaging' ) && in_array( 'packaging', $formats, true ) && in_array( $setting_id, $packaging_emails, true ) ) {
            $file = self::generate_safely( $pdf_gen, 'generate_packaging', $order_id );
            if ( $file && OG_PSR_Document_Registry::validate_document_file( $file, 'packaging' ) ) {
                $attachments[] = $file;
                /* translators: %s: WooCommerce email identifier */
                OG_PSR_Logger::info( sprintf( __( 'Attached Packaging Slip to %s email', 'semiauto-invoicing' ), $email_id ), $order_id );
            }
        }
        return $attachments;
    }

    /**
     * Generate a document for an e-mail attachment without letting a rendering error stop the e-mail.
     *
     * @param OG_PSR_PDF_Generator $pdf_gen  PDF generator.
     * @param string               $method   Generator method (generate_thermal, generate_a4 or generate_packaging).
     * @param int                  $order_id Order ID.
     * @return string|null File path, or null when the document could not be generated.
     */
    public static function generate_safely( $pdf_gen, $method, $order_id ) {
        try {
            return $pdf_gen->{$method}( $order_id );
        } catch ( \Throwable $e ) {
            OG_PSR_Logger::error( 'Document for the e-mail attachment could not be generated: ' . $e->getMessage(), $order_id );
            OG_PSR_PDF_Generator::report_failure( $order_id, str_replace( 'generate_', '', (string) $method ), $e->getMessage() );
            return null;
        }
    }

}
