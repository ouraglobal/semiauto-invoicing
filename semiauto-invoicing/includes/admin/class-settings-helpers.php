<?php

/**
 * Settings Tab Helpers and B2B Context Utilities
 * 
 * Provides metadata retrieval, email dispatchers, and input sanitization utilities.
 * 
 * @package SemiAutoInvoicing
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !class_exists( 'OG_PSR_Settings_Helpers' ) ) {
    class OG_PSR_Settings_Helpers {
        /**
         * Get all WooCommerce email IDs
         *
         * @return array
         */
        public static function get_wc_emails() {
            $emails = array();
            if ( function_exists( 'WC' ) ) {
                $wc_emails = WC()->mailer()->get_emails();
                foreach ( $wc_emails as $email ) {
                    if ( !empty( $email->id ) ) {
                        $emails[$email->id] = $email->get_title();
                    }
                }
            }
            return ( $emails ? $emails : array(
                'new_order'                 => __( 'New Order', 'semiauto-invoicing' ),
                'customer_completed_order'  => __( 'Completed Order', 'semiauto-invoicing' ),
                'customer_processing_order' => __( 'Processing Order', 'semiauto-invoicing' ),
                'customer_invoice'          => __( 'Customer Invoice', 'semiauto-invoicing' ),
            ) );
        }

        /**
         * The e-mails a document can be attached to: not the plugin's own, which already carry their document or none.
         *
         * @return array Email IDs and titles.
         */
        public static function get_attachment_emails() {
            return array_filter( self::get_wc_emails(), static fn( $email_id ) => 0 !== strpos( (string) $email_id, 'ogpsr_' ), ARRAY_FILTER_USE_KEY );
        }

        /**
         * Get all WooCommerce order statuses
         *
         * @return array
         */
        public static function get_order_statuses() {
            $statuses = array();
            if ( function_exists( 'wc_get_order_statuses' ) ) {
                $statuses = wc_get_order_statuses();
                $clean_statuses = array();
                foreach ( $statuses as $id => $label ) {
                    $clean_statuses[str_replace( 'wc-', '', $id )] = $label;
                }
                return $clean_statuses;
            }
            return array(
                'pending'    => __( 'Pending', 'semiauto-invoicing' ),
                'processing' => __( 'Processing', 'semiauto-invoicing' ),
                'on-hold'    => __( 'On Hold', 'semiauto-invoicing' ),
                'completed'  => __( 'Completed', 'semiauto-invoicing' ),
                'cancelled'  => __( 'Cancelled', 'semiauto-invoicing' ),
                'refunded'   => __( 'Refunded', 'semiauto-invoicing' ),
                'failed'     => __( 'Failed', 'semiauto-invoicing' ),
            );
        }

        /**
         * Helper: Sends the generated PDF to the customer via email.
         *
         * @param int    $order_id
         * @param string $file_path
         * @param string $document_type
         * @return bool
         */
        public static function send_to_customer_email( $order_id, $file_path, $document_type ) {
            $order = wc_get_order( $order_id );
            if ( !$order ) {
                return false;
            }
            // A refund has no customer of its own: its document goes to the customer of the refunded order.
            $customer_order = ( $order instanceof WC_Order_Refund ? wc_get_order( $order->get_parent_id() ) : $order );
            if ( !$customer_order instanceof WC_Order || !$customer_order->get_billing_email() ) {
                return false;
            }
            $format_labels = array(
                'thermal'   => __( 'Receipt', 'semiauto-invoicing' ),
                'a4'        => __( 'Invoice', 'semiauto-invoicing' ),
                'packaging' => __( 'Packaging Slip', 'semiauto-invoicing' ),
            );
            $doc_type = ( isset( $format_labels[$document_type] ) ? $format_labels[$document_type] : __( 'Document', 'semiauto-invoicing' ) );
            // Send through the WooCommerce mailer (store sender, branding, SMTP plugins and email logs apply).
            $emails = ( function_exists( 'WC' ) && WC()->mailer() ? WC()->mailer()->get_emails() : array() );
            if ( !isset( $emails['OG_PSR_Email_Customer_Document'] ) ) {
                return false;
            }
            $sent = (bool) $emails['OG_PSR_Email_Customer_Document']->trigger( $customer_order, $file_path, $doc_type );
            if ( $sent && 'a4' === $document_type ) {
                OG_PSR_PDF_Generator::mark_sent( $order_id );
            }
            return $sent;
        }

        /**
         * Helper to get active payment gateway titles
         * 
         * @return array
         */
        public static function get_active_payment_methods_titles() {
            if ( !function_exists( 'WC' ) ) {
                return array();
            }
            $gateways = WC()->payment_gateways->get_available_payment_gateways();
            $titles = array();
            if ( $gateways ) {
                foreach ( $gateways as $gateway ) {
                    if ( 'yes' === $gateway->enabled ) {
                        $titles[] = $gateway->get_title();
                    }
                }
            }
            return $titles;
        }

        /**
         * Helper to get BACS account options for settings
         * 
         * @return array
         */
        public static function get_bacs_account_options() {
            $accounts = get_option( 'woocommerce_bacs_accounts', array() );
            $options = array();
            if ( !empty( $accounts ) && is_array( $accounts ) ) {
                foreach ( $accounts as $index => $account ) {
                    $label = ( isset( $account['bank_name'] ) ? $account['bank_name'] : __( 'Bank', 'semiauto-invoicing' ) );
                    if ( isset( $account['iban'] ) && !empty( $account['iban'] ) ) {
                        $label .= ' - ' . substr( $account['iban'], -4 );
                    } elseif ( isset( $account['account_number'] ) && !empty( $account['account_number'] ) ) {
                        $label .= ' - ' . substr( $account['account_number'], -4 );
                    }
                    $options['bacs_' . $index] = $label;
                }
            }
            return $options;
        }

        /**
         * Sanitize callback for multiselect/array settings
         * Ensures array values are strictly sanitized with sanitize_text_field,
         * with optional allowlist filtering against registered option domains.
         * 
         * @param mixed $value
         * @param array $allowed_keys Optional allowlist of permitted scalar keys.
         * @return array
         */
        public static function sanitize_array_setting( $value, $allowed_keys = array() ) {
            if ( !is_array( $value ) ) {
                return array();
            }
            $clean = array_values( array_filter( array_map( function ( $item ) {
                return ( is_scalar( $item ) ? sanitize_text_field( wp_unslash( (string) $item ) ) : '' );
            }, $value ), function ( $item ) {
                return '' !== $item;
            } ) );
            if ( !empty( $allowed_keys ) && is_array( $allowed_keys ) ) {
                $clean = array_values( array_filter( $clean, function ( $item ) use($allowed_keys) {
                    return in_array( $item, $allowed_keys, true );
                } ) );
            }
            return $clean;
        }

        /**
         * Options of a generation trigger: an order status, or none.
         *
         * @return array<string, string>
         */
        public static function get_trigger_options() {
            return array(
                '' => __( 'Manually only', 'semiauto-invoicing' ),
            ) + self::get_order_statuses();
        }

        /**
         * Note on a document's settings tab while that document is switched off.
         *
         * @param string $format thermal, a4 or packaging.
         * @return string HTML, empty when the document is on.
         */
        public static function get_format_note( $format ) {
            if ( OG_PSR_PDF_Generator::is_format_enabled( $format ) ) {
                return '';
            }
            return ' <strong>' . esc_html__( 'This document is switched off, so it is neither created nor e-mailed.', 'semiauto-invoicing' ) . '</strong> <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=pdf_smart_receipts' ) ) . '">' . esc_html__( 'Switch it on under General > Enable Formats', 'semiauto-invoicing' ) . '</a>';
        }

        /**
         * The "Automatic A4 Invoice" choice of the General tab. It has no option of its own: it shows and changes the A4
         * Documents settings.
         *
         * @return array<int, array> WooCommerce settings fields.
         */
        public static function get_a4_automation_fields() {
            $choice = self::get_a4_automation();
            $desc = __( 'Applies to new orders. You can fine-tune it on the A4 Documents tab.', 'semiauto-invoicing' );
            if ( 'custom' === $choice ) {
                $desc = __( 'You use your own settings from the A4 Documents tab. They stay as they are unless you choose one of these.', 'semiauto-invoicing' );
            }
            $mailer = ( function_exists( 'WC' ) && WC()->mailer() ? WC()->mailer() : null );
            foreach ( ( $mailer ? $mailer->get_emails() : array() ) as $email ) {
                if ( is_object( $email ) && isset( $email->id ) && 'customer_completed_order' === $email->id && !$email->is_enabled() ) {
                    $desc .= ' ' . __( 'Note: the completed-order e-mail is switched off in WooCommerce > Settings > Emails, so no invoice is e-mailed with it.', 'semiauto-invoicing' );
                }
            }
            return array(array(
                'title' => __( 'Automatic Invoices', 'semiauto-invoicing' ),
                'type'  => 'title',
                'desc'  => __( 'Choose whether A4 invoices are made and e-mailed for you.', 'semiauto-invoicing' ),
                'id'    => 'ogpsr_a4_automation_section',
            ), array(
                'title'   => __( 'A4 Invoice', 'semiauto-invoicing' ),
                'type'    => 'radio',
                'id'      => 'ogpsr_a4_automation',
                'options' => array(
                    'auto'   => __( 'Automatic: the invoice is created when the order is completed and attached to the completed-order e-mail.', 'semiauto-invoicing' ),
                    'manual' => __( 'I decide each time: you create the invoice from the order, and it is attached to no e-mail. Customers see it in My Documents once you created it.', 'semiauto-invoicing' ),
                ),
                'default' => '',
                'value'   => $choice,
                'desc'    => $desc,
            ), array(
                'type' => 'sectionend',
                'id'   => 'ogpsr_a4_automation_section',
            ));
        }

        /**
         * The choice the saved A4 settings amount to.
         *
         * @return string auto, manual, or custom for any other combination.
         */
        public static function get_a4_automation() {
            $trigger = (string) get_option( 'ogpsr_a4_generation_trigger', '' );
            $emails = array_filter( (array) get_option( 'ogpsr_a4_email_ids', array() ) );
            if ( '' === $trigger && empty( $emails ) ) {
                return 'manual';
            }
            $formats = (array) get_option( 'ogpsr_receipt_formats', array('thermal') );
            return ( 'completed' === $trigger && in_array( 'customer_completed_order', $emails, true ) && in_array( 'a4', $formats, true ) ? 'auto' : 'custom' );
        }

        /**
         * Saves the choice into the A4 settings when it differs from what they already amount to. "Automatic" keeps the
         * other e-mails the invoice is attached to.
         *
         * @param mixed $value     Value cleaned by WooCommerce.
         * @param array $option    Setting definition.
         * @param mixed $raw_value Unslashed submitted value.
         * @return null Nothing is stored under the field's own name.
         */
        public static function save_a4_automation( $value, $option, $raw_value ) {
            unset($value, $option);
            if ( self::get_a4_automation() === $raw_value ) {
                return null;
            }
            if ( 'auto' === $raw_value ) {
                $emails = array_filter( (array) get_option( 'ogpsr_a4_email_ids', array() ) );
                update_option( 'ogpsr_a4_generation_trigger', 'completed' );
                update_option( 'ogpsr_a4_email_ids', array_values( array_unique( array_merge( $emails, array('customer_completed_order') ) ) ) );
            } elseif ( 'manual' === $raw_value ) {
                update_option( 'ogpsr_a4_generation_trigger', '' );
                update_option( 'ogpsr_a4_email_ids', array() );
            }
            return null;
        }

        /**
         * Switches the A4 format on together with a new "Automatic" choice. Once the choice is saved, removing the format
         * again is respected.
         *
         * @param mixed $formats Submitted formats.
         * @return mixed
         */
        public static function add_a4_format( $formats ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Both settings save handlers verify their nonce before they save.
            $choice = ( isset( $_POST['ogpsr_a4_automation'] ) ? sanitize_key( wp_unslash( $_POST['ogpsr_a4_automation'] ) ) : '' );
            if ( 'auto' !== $choice || 'auto' === self::get_a4_automation() ) {
                return $formats;
            }
            return array_values( array_unique( array_merge( array_filter( (array) $formats ), array('a4') ) ) );
        }

        /**
         * Warning for a "Customer Details Visibility" choice that leaves the buyer's name or address off every document.
         *
         * The fields are read the way the document data engine reads them: a never-saved or non-list value prints the
         * default fields, so it gives no warning.
         *
         * @return string Warning text, or an empty string when the name and the address are printed.
         */
        public static function get_customer_details_warning() {
            $fields = OG_PSR_Settings::get( 'ogpsr_customer_info_fields', null );
            if ( !is_array( $fields ) ) {
                return '';
            }
            $missing = array();
            if ( !array_intersect( array('first_name', 'last_name', 'company'), $fields ) ) {
                $missing[] = __( 'the customer\'s name (First Name, Last Name or Company Name)', 'semiauto-invoicing' );
            }
            if ( !in_array( 'address_1', $fields, true ) ) {
                $missing[] = __( 'the customer\'s address (Address)', 'semiauto-invoicing' );
            }
            if ( !$missing ) {
                return '';
            }
            return sprintf( 
                /* translators: %s: missing customer details, e.g. "the customer's address (Address)". */
                __( 'Documents print without %s. Tax invoices usually must show the buyer\'s name and address. Select them under General > Customer Details Visibility.', 'semiauto-invoicing' ),
                implode( __( ' and ', 'semiauto-invoicing' ), $missing )
             );
        }

    }

}