<?php
/**
 * Tickera - Barcode Reader Add-on
 * Add Barcode Reader support to Tickera plugin
 */

namespace Tickera\Addons;

if ( ! defined( 'ABSPATH' ) )
    exit; // Exit if accessed directly

if ( ! class_exists( '\Tickera\Addons\TC_Barcode_Reader_Core' ) ) {

    class TC_Barcode_Reader_Core {

        var $version = '1.3';
        var $title = 'Barcode Reader';
        var $name = 'tc_barcode_reader';
        var $dir_name = 'barcode-reader';
        var $location = 'plugins';
        var $plugin_dir = '';
        var $plugin_url = '';

        function __construct() {

            // Check if Tickera plugin is active / main Tickera class exists
            if ( class_exists( '\Tickera\TC' ) ) {

                global $tc;
                $this->plugin_dir = $tc->plugin_dir . 'includes/addons/' . $this->dir_name . '/';
                $this->plugin_url = plugins_url( '/', __FILE__ );
                tickera_add_filter( 'tickera_admin_capabilities', array( $this, 'append_capabilities' ), 10, 1, array( 'tc_admin_capabilities' ) );
                tickera_add_filter( 'tickera_staff_capabilities', array( $this, 'append_capabilities' ), 10, 1, array( 'tc_staff_capabilities' ) );
                add_action( 'tickera_add_menu_items_after_ticket_templates', array( $this, 'add_admin_menu_item_to_tc' ), 10, 1 );
                add_action( 'admin_enqueue_scripts', array( $this, 'admin_header' ) );
                add_action( 'wp_ajax_check_in_barcode', array( $this, 'check_in_barcode' ) );

                $this->title = __( 'Barcode Reader', 'tickera-event-ticketing-system' );
            }
        }

        /**
         * Waiting for ajax calls to check barcode
         */
        function check_in_barcode() {

            check_ajax_referer( 'tc_ajax_nonce', 'nonce' );

            if ( isset( $_POST[ 'api_key' ] ) && isset( $_POST[ 'barcode' ] ) && defined( 'DOING_AJAX' ) && DOING_AJAX ) {

                $api_key = sanitize_text_field( wp_unslash( $_POST[ 'api_key' ] ) );
                $barcode = sanitize_text_field( wp_unslash( $_POST[ 'barcode' ] ) );

                $api = new \Tickera\TC_API_Key( $api_key );
                $current_user = wp_get_current_user();
                $current_username = $current_user->user_login;

                if ( current_user_can( 'manage_options' ) || strtolower( $api->details->api_username ) == strtolower( $current_username ) ) {

                    $checkin = new \Tickera\TC_Checkin_API( $api->details->api_key, tickera_apply_filters( 'tickera_checkin_request_name', 'tickera_scan' ), 'return', $barcode, false );
                    $checkin_result = $checkin->ticket_checkin( false );

                    if ( is_numeric( $checkin_result ) && $checkin_result == 403 ) {

                        // Permissions issue
                        wp_send_json( (int) $checkin_result );

                    } else {

                        if ( isset( $checkin_result[ 'status' ] ) && $checkin_result[ 'status' ] == 1 ) {

                            // Success
                            wp_send_json( 1 );

                        } else {

                            // Fail. When the site knows why (check-in rules, date of the ticket), say it.
                            if ( is_array( $checkin_result ) && ! empty( $checkin_result[ 'message' ] ) ) {
                                wp_send_json( array( 'code' => 2, 'message' => wp_strip_all_tags( (string) $checkin_result[ 'message' ] ) ) );
                            }

                            wp_send_json( 2 );
                        }
                    }

                } else {
                    wp_send_json( 403 );
                }
            }
        }

        /**
         * Add additional capabilities to staff and admins
         *
         * @param $capabilities
         * @return mixed
         */
        function append_capabilities( $capabilities ) {
            $capabilities[ 'manage_' . $this->name . '_cap' ] = 1;
            return $capabilities;
        }

        /**
         * Add additional menu item under Tickera admin menu
         */
        function add_admin_menu_item_to_tc() {

            global $first_tc_menu_handler;
            $handler = 'ticket_templates';

            $admin_page_func = function () {
                require_once( $this->plugin_dir . "/includes/admin-pages/" . $this->name . ".php" );
            };

            $title = esc_html( $this->title );

            add_submenu_page(
                $first_tc_menu_handler,
                $title,
                $title,
                'manage_' . $this->name . '_cap',
                $this->name,
                $admin_page_func
            );

            tickera_do_action( 'tickera_barcode_reader_add_menu_items_after_' . $handler );
        }

        /**
         * Add scripts and CSS for the plugin
         */
        function admin_header() {

            global $tc;

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin barcode reader page check only controls addon asset loading.
            if ( $_GET && isset( $_GET[ 'page' ] ) && isset( $_GET[ 'post_type' ] ) && $this->name == sanitize_text_field( wp_unslash( $_GET[ 'page' ] ) ) && 'tc_events' == sanitize_text_field( wp_unslash( $_GET[ 'post_type' ] ) ) ) {

                wp_enqueue_script( $this->name . '-admin', $this->plugin_url . 'js/admin.js', array( 'jquery' ), $tc->version, false );
                wp_localize_script( $this->name . '-admin', 'tc_barcode_reader_vars', array(
                    'admin_ajax_url' => admin_url( 'admin-ajax.php' ),
                    'ajaxNonce' => wp_create_nonce( 'tc_ajax_nonce' ),
                    'message_barcode_default' => __( 'Select input field and scan a barcode located on the ticket.', 'tickera-event-ticketing-system' ),
                    'message_checking_in' => __( 'Checking in...', 'tickera-event-ticketing-system' ),
                    'message_insufficient_permissions' => __( 'Insufficient permissions. This API key cannot check in this ticket.', 'tickera-event-ticketing-system' ),
                    'message_barcode_status_error' => __( 'Ticket code is wrong or expired.', 'tickera-event-ticketing-system' ),
                    'message_barcode_status_success' => __( 'Ticket has been successfully checked in.', 'tickera-event-ticketing-system' ),
                    'message_barcode_status_error_exists' => __( 'Ticket does not exist.', 'tickera-event-ticketing-system' ),
                    'message_barcode_api_key_not_selected' => sprintf(
                    /* translators: %s: A link to the Tickera > Setings > API Access */
                        __( 'Please create and select an <a href="%s">API Key</a> in order to check in the ticket.', 'tickera-event-ticketing-system' ),
                        esc_url( admin_url( 'admin.php?page=tc_settings&tab=api' ) )
                    ),
                    'message_barcode_cannot_be_empty' => __( 'Ticket code cannot be empty', 'tickera-event-ticketing-system' ),
                ) );
                wp_enqueue_style( $this->name . '-admin', $this->plugin_url . 'css/admin.css', array(), $this->version );

                // New admin (Tickera 2026): check-in station layout.
                if ( class_exists( 'Tickera\TC_Admin_2026' ) ) {
                    $css = $this->plugin_dir . 'css/admin-2026.css';
                    $js = $this->plugin_dir . 'js/admin-2026.js';
                    wp_enqueue_style( $this->name . '-admin-2026', $this->plugin_url . 'css/admin-2026.css', array( $this->name . '-admin', 'tc-admin-2026' ), file_exists( $css ) ? filemtime( $css ) : $tc->version );
                    wp_enqueue_script( $this->name . '-admin-2026', $this->plugin_url . 'js/admin-2026.js', array( 'jquery', $this->name . '-admin' ), file_exists( $js ) ? filemtime( $js ) : $tc->version, true );
                    wp_localize_script( $this->name . '-admin-2026', 'tc26Barcode', array(
                        'apiUrl' => admin_url( 'edit.php?post_type=tc_events&page=tc_settings&tab=api' ),
                        'i18n' => array(
                            'keyLabel'    => __( 'Check-in key', 'tickera-event-ticketing-system' ),
                            'keyHelp'     => __( 'Only tickets for the events this key covers are accepted.', 'tickera-event-ticketing-system' ),
                            'enter'       => __( 'Enter', 'tickera-event-ticketing-system' ),
                            'checkIn'     => __( 'Check in', 'tickera-event-ticketing-system' ),
                            'checkInHelp' => __( 'Same as pressing Enter', 'tickera-event-ticketing-system' ),
                            'placeholder' => __( 'Scan a ticket or type its code', 'tickera-event-ticketing-system' ),
                            'fieldLabel'  => __( 'Ticket code', 'tickera-event-ticketing-system' ),
                            'idle'        => __( 'Click here, then scan', 'tickera-event-ticketing-system' ),
                            'ready'       => __( 'Ready to scan', 'tickera-event-ticketing-system' ),
                            'readyHelp'   => __( 'Scan the code on a ticket, or type it and press Enter or Check in.', 'tickera-event-ticketing-system' ),
                            'checking'    => __( 'Checking...', 'tickera-event-ticketing-system' ),
                            'ok'          => __( 'Checked in', 'tickera-event-ticketing-system' ),
                            'notOk'       => __( 'Not checked in', 'tickera-event-ticketing-system' ),
                            'notFound'    => __( 'Ticket not found', 'tickera-event-ticketing-system' ),
                            'noKeyTitle'  => __( 'Create a check-in key first', 'tickera-event-ticketing-system' ),
                            'noKeyHelp'   => __( 'A check-in key decides which events this station can check people in for. It takes a few seconds in Settings > API Access.', 'tickera-event-ticketing-system' ),
                            'noKeyBtn'    => __( 'Create a key', 'tickera-event-ticketing-system' ),
                            'session'     => __( 'This session', 'tickera-event-ticketing-system' ),
                            'checkedIn'   => __( 'Checked in', 'tickera-event-ticketing-system' ),
                            'problems'    => __( 'Problems', 'tickera-event-ticketing-system' ),
                            'emptyLog'    => __( 'Scans from this page show up here.', 'tickera-event-ticketing-system' ),
                            'recent'      => __( 'Recent scans', 'tickera-event-ticketing-system' ),
                            'tipTitle'    => __( 'Checking in at the door?', 'tickera-event-ticketing-system' ),
                            'tipText'     => __( 'The Checkinera app turns any phone into a scanner, works offline and syncs with this site.', 'tickera-event-ticketing-system' ),
                            'tipLink'     => __( 'See Checkinera', 'tickera-event-ticketing-system' ),
                        ),
                    ) );
                }
            }
        }
    }
}

if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
    require_once( ABSPATH . '/wp-admin/includes/plugin.php' );
}

new TC_Barcode_Reader_Core();
