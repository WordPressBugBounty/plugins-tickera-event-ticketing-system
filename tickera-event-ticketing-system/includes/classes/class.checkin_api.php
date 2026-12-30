<?php

namespace Tickera;

if ( ! defined( 'ABSPATH' ) )
    exit; // Exit if accessed directly

if ( ! class_exists( '\Tickera\TC_Checkin_API' ) ) {

    class TC_Checkin_API {

        var $api_key = '';
        var $ticket_code = '';
        var $page_number = 1;
        var $results_per_page = 10;
        var $keyword = '';
        var $return_method = '';

        function __construct( $api_key, $request, $return_method = 'echo', $ticket_code = '', $execute_request = true ) {

            global $wp;

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API debug flag only controls temporary error display.
            if ( defined( 'TC_DEBUG' ) || isset( $_GET[ 'tc_debug' ] ) ) {

                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall
                error_reporting( E_ALL );

                // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged, PluginCheck.CodeAnalysis.PHPErrorReporting.IniDirectiveDisplay_errors
                @ini_set( 'display_errors', 'On' );
            }

            $this->api_key = $api_key;
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API checksum is sanitized and authenticated by API key/checksum flow.
            $checksum = isset( $wp->query_vars[ 'checksum' ] ) ? sanitize_text_field( $wp->query_vars[ 'checksum' ] ) : ( isset( $_REQUEST[ 'checksum' ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ 'checksum' ] ) ) : '' );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API pagination is cast and authenticated by API key/checksum flow.
            $page_number = isset( $wp->query_vars[ 'page_number' ] ) ? (int) $wp->query_vars[ 'page_number' ] : ( isset( $_REQUEST[ 'page_number' ] ) ? (int) $_REQUEST[ 'page_number' ] : tickera_apply_filters( 'tickera_ticket_info_default_page_number', 1 ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API pagination size is cast and authenticated by API key/checksum flow.
            $results_per_page = isset( $wp->query_vars[ 'results_per_page' ] ) ? (int) $wp->query_vars[ 'results_per_page' ] : ( isset( $_REQUEST[ 'results_per_page' ] ) ? (int) $_REQUEST[ 'results_per_page' ] : tickera_apply_filters( 'tickera_ticket_info_default_results_per_page', 50 ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API keyword filter is sanitized and authenticated by API key/checksum flow.
            $keyword = isset( $wp->query_vars[ 'keyword' ] ) ? sanitize_text_field( $wp->query_vars[ 'keyword' ] ) : ( isset( $_REQUEST[ 'keyword' ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ 'keyword' ] ) ) : '' );

            if ( $checksum !== '' ) {

                // Old QR code character
                $findme = 'checksum';

                $pos = strpos( $checksum, $findme );

                if ( $pos === false ) {
                    /*
                     * New code
                     * $checksum
                     */

                } else {

                    // Old code
                    $ticket_strings_array = explode( '%7C', $checksum );
                    $checksum = end( $ticket_strings_array );
                }
            }

            $this->ticket_code = tickera_apply_filters( 'tickera_ticket_code_var_name', isset( $ticket_code ) && $ticket_code != '' ? $this->extract_checksum_from_code( $ticket_code ) : $this->extract_checksum_from_code( $checksum ) );
            $this->page_number = tickera_apply_filters( 'tickera_tickets_info_page_number_var_name', $page_number );
            $this->results_per_page = tickera_apply_filters( 'tickera_tickets_info_results_per_page_var_name', $results_per_page );
            $this->keyword = tickera_apply_filters( 'tickera_tickets_info_keyword_var_name', $keyword );
            $this->return_method = $return_method;

            if ( $execute_request ) {

                header( "Cache-Control: no-cache, no-store, must-revalidate" ); // HTTP 1.1.
                header( "Pragma: no-cache" ); // HTTP 1.0.
                header( "Expires: 0" ); // Proxies.
                header( "Content-type: application/json;" );

                // Allow from any origin
                if ( isset( $_SERVER[ 'HTTP_ORIGIN' ] ) ) {
                    header( "Access-Control-Allow-Origin: " . sanitize_text_field( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) );
                    header( 'Access-Control-Allow-Credentials: true' );
                    header( 'Access-Control-Max-Age: 86400' );    // cache for 1 day
                }

                // Access-Control headers are received during OPTIONS requests
                if ( isset( $_SERVER[ 'REQUEST_METHOD' ] ) && sanitize_text_field( wp_unslash( $_SERVER[ 'REQUEST_METHOD' ] ) ) == 'OPTIONS' ) {

                    if ( isset( $_SERVER[ 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' ] ) )
                        header( "Access-Control-Allow-Methods: GET, POST, OPTIONS" );

                    if ( isset( $_SERVER[ 'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' ] ) )
                        header( "Access-Control-Allow-Headers: " . sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'] ) ) );
                }

                try {

                    if ( (int) @ini_get( 'output_buffering' ) === 1 || strtolower( @ini_get( 'output_buffering' ) ) === 'on' ) {
                        ob_flush();
                        @ob_start( 'ob_gzhandler' );
                    }

                } catch ( Exception $e ) {
                    // Do not compress
                }

                if ( $request == tickera_apply_filters( 'tickera_translation_request_name', 'tickera_translation' ) ) {
                    $this->translation();
                }

                if ( $request == tickera_apply_filters( 'tickera_check_credentials_request_name', 'tickera_check_credentials' ) ) {
                    $this->check_credentials();
                }

                if ( $request == tickera_apply_filters( 'tickera_event_essentials_request_name', 'tickera_event_essentials' ) ) {
                    $this->get_event_essentials();
                }

                if ( $request == tickera_apply_filters( 'tickera_checkins_request_name', 'tickera_checkins' ) ) {
                    $this->ticket_checkins();
                }

                if ( $request == tickera_apply_filters( 'tickera_scan_request_name', 'tickera_scan' ) ) {
                    $this->ticket_checkin( $return_method );
                }

                if ( $request == tickera_apply_filters( 'tickera_tickets_info_request_name', 'tickera_tickets_info' ) ) {
                    $this->tickets_info();
                }

                /**
                 * Any other check-in API request, for add-ons that add their own
                 * (e.g. the dates of a recurring event). The handler sends the
                 * response itself.
                 *
                 * @since 4.0.0.0
                 * @param string          $request Request name.
                 * @param TC_Checkin_API  $api     This API call.
                 */
                tickera_do_action( 'tickera_checkin_api_request', $request, $this );
            }
        }

        /**
         * Extra SQL condition for the ticket queries of the check-in apps
         * (event_essentials counts and tickets_info list). Empty by default.
         *
         * @since 4.0.0.0
         * @param string $context "event_essentials" or "tickets_info".
         * @return string Fragment starting with " AND " (already escaped), or ''.
         */
        private function tickets_sql_condition( $context ) {

            /**
             * Narrow the ticket queries of the check-in apps, e.g. to one date of a
             * recurring event. Return a fully escaped fragment starting with " AND "
             * that may use the ticket instance alias "wp", or ''.
             *
             * @since 4.0.0.0
             * @param string $condition  SQL fragment.
             * @param string $context    "event_essentials" or "tickets_info".
             * @param int    $api_key_id API key ID.
             */
            $condition = (string) tickera_apply_filters( 'tickera_checkin_api_tickets_condition', '', $context, $this->get_api_key_id() );

            // The fragment goes into a $wpdb->prepare() template.
            return str_replace( '%', '%%', $condition );
        }

        function extract_checksum_from_code( $code ) {

            if ( $code !== '' ) {

                $findme = 'checksum'; // Old or QR code characters
                $pos = strpos( $code, $findme );

                if ( $pos === false ) {
                    /*
                     * New code
                     * $checksum
                     */

                } else {

                    // Old code
                    if ( strpos( $code, '|' ) ) {
                        $ticket_strings_array = explode( '|', $code ); // Received from barcode reader addon
                        $code = end( $ticket_strings_array );
                    }

                    if ( strpos( $code, '%7C' ) ) {
                        $ticket_strings_array = explode( '%7C', $code ); // Received from mobile app when reading a QR code or from 2D barcode reader
                        $code = end( $ticket_strings_array );
                    }

                    if ( strpos( $code, '~' ) ) {
                        $ticket_strings_array = explode( '~', $code ); // Received from 2D barcode reader like this one QR Barcode Scanner Eyoyo EY-001
                        $code = end( $ticket_strings_array );
                    }
                }
            }

            return $code;
        }

        function get_api_event() {
            return get_post_meta( $this->get_api_key_id(), 'event_name', true );
        }

        function get_api_key_id() {

            if ( ! trim( $this->api_key ) )
                return;

            $args = array(
                'post_type' => 'tc_api_keys',
                'post_status' => 'publish',
                'posts_per_page' => 1,
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Must resolve the existing posts and meta.
                'meta_key' => 'api_key',
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Must resolve the existing posts and meta.
                'meta_value' => $this->api_key,
                'fields' => 'ids',
            );

            $post = get_posts( $args );

            if ( isset( $post[ 0 ] ) ) {
                return $post[ 0 ];

            } else {
                return false;
            }
        }

        function translation( $echo = true ) {

            if ( $this->get_api_key_id() ) {

                $data = array(
                    'WORDPRESS_INSTALLATION_URL' => 'WORDPRESS INSTALLATION URL',
                    'API_KEY' => 'API KEY',
                    'AUTO_LOGIN' => 'AUTO LOGIN',
                    'SIGN_IN' => 'SIGN IN',
                    'SOLD_TICKETS' => 'TICKETS SOLD',
                    'CHECKED_IN_TICKETS' => 'CHECKED-IN TICKETS',
                    'HOME_STATS' => 'Home - Stats',
                    'LIST' => 'LIST',
                    'SIGN_OUT' => 'SIGN OUT',
                    'CHECK_IN' => 'CHECK IN',
                    'CANCEL' => 'CANCEL',
                    'SEARCH' => 'Search',
                    'ID' => 'ID',
                    'CODE' => 'CODE',
                    'PURCHASED' => 'PURCHASED',
                    'DATE' => 'Date',
                    'STATUS' => 'Status',
                    'TYPE' => 'Type',
                    'CHECKED_IN_STATUS' => 'Checked-In',
                    'CHECKED_OUT_STATUS' => 'Checked-Out',
                    'CHECKINS' => 'CHECK-INS',
                    'CHECK_IN' => 'CHECK IN',
                    'CHECK_OUT' => 'CHECK OUT',
                    'CHECK_IN_DIRECTION' => 'Check-in',
                    'CHECK_OUT_DIRECTION' => 'Check-out',
                    'SUCCESS' => 'SUCCESS',
                    'SUCCESS_MESSAGE' => 'Ticket has been checked in',
                    'SUCCESS_CHECKOUT_MESSAGE' => 'Ticket has been checked out',
                    'OK' => 'OK',
                    'ERROR' => 'ERROR',
                    'ERROR_MESSAGE' => 'Wrong ticket code',
                    'PASS' => 'Pass',
                    'FAIL' => 'Fail',
                    'ERROR_LOADING_DATA' => 'Error loading data. Please check the URL and API KEY provided',
                    'API_KEY_LOGIN_ERROR' => 'Error. Please check the URL and API KEY provided',
                    'APP_TITLE' => 'Ticket Check-in',
                    'PLEASE_WAIT' => 'Please wait...',
                    'EMPTY_LIST' => 'The list is empty',
                    'ERROR_LICENSE_KEY' => 'License key is not valid. Please contact your administrator.',
                    // Dates of recurring events (Checkinera).
                    'CHOOSE_DATE' => 'Choose a date',
                    'CHOOSE_DATE_INFO' => 'Counts, the guest list and scans will be for this date only. Numbers: checked in / sold.',
                    'ALL_DATES' => 'All dates',
                    'ALL_DATES_INFO' => 'Every date and event of this API key',
                    'DATES_BACK' => 'Back',
                    'CHANGE_DATE' => 'Change',
                    'NO_UPCOMING_DATES' => 'No upcoming dates.',
                    'OFFLINE_CHANGE_DATE' => 'Connect to the internet to change the date.'
                );

            } else {
                $data = array(
                    'pass' => false // Api key is NOT valid
                );
            }

            $data = tickera_apply_filters( 'tickera_translation_data_output', $data );
            $json = tickera_sanitize_array( $data );

            if ( $echo ) {
                wp_send_json( $json );
            }

            return $json;
        }

        function check_credentials( $echo = true ) {

            $time_start = microtime( true );

            if ( $this->get_api_key_id() ) {

                $data = array(
                    'pass' => true, // Api key is valid
                    'license_key' => tickera_get_license_key(),
                    'admin_email' => tickera_get_license_email(),
                    'tc_iw_is_pr' => tickera_iw_is_pr(),
                    'check_type' => tickera_apply_filters( 'tickera_checkinera_check_type', 'email' )
                );

            } else {
                $data = array(
                    'pass' => false // Api key is NOT valid
                );
            }

            $time_end = microtime( true );
            $execution_time = ( $time_end - $time_start );
            $data[ 'execution_time' ] = $execution_time;

            // The list in version 2 (fast download, what changed since) is there.
            if ( isset( $data[ 'pass' ] ) && $data[ 'pass' ] ) {
                $data[ 'tickets_api' ] = 2;
            }
            $data = tickera_apply_filters( 'tickera_check_credentials_data_output', $data );
            $json = tickera_sanitize_array( $data );

            if ( $echo ) {
                wp_send_json( $json );
            }

            return $json;
        }

        /**
         * Render Event's Collection/Essentials.
         * Intitialize Ticket Check-in app with Event's essentials
         *
         * @param bool $echo
         * @return bool|false|float|string
         */
        function get_event_essentials( $echo = true ) {

            $start = microtime( true );

            if ( $this->get_api_key_id() ) {

                global $wpdb;

                $event_ids = (array) $this->get_api_event();
                $event_ids = self::maybe_format_event_ids_array( $event_ids );

                $order_statuses = tickera_apply_filters( 'tickera_paid_post_statuses', [ 'order_paid' ] );
                $order_statuses = array_map( 'sanitize_text_field', $order_statuses );

                $prepare_order_statuses_placeholder = implode( ',', array_fill( 0, count( $order_statuses ), '%s' ) );
                $tickets_condition = $this->tickets_sql_condition( 'event_essentials' );

                if ( in_array( 'all', $event_ids ) ) {

                    if ( ( $index = array_search( 'all', $event_ids ) ) !== false ) {
                        unset( $event_ids[ $index ] );
                    }

                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                    $query = $wpdb->prepare( "SELECT ID, " . tickera_order_status_sql( 'wp.post_parent' ) . " as parent_status FROM {$wpdb->posts} wp, {$wpdb->postmeta} wp_pm WHERE post_type = 'tc_tickets_instances' AND wp.ID = wp_pm.post_id AND wp_pm.meta_key = 'event_id' AND post_status = 'publish'{$tickets_condition} GROUP BY wp.ID HAVING (parent_status IN ($prepare_order_statuses_placeholder))", $order_statuses );

                } else {
                    $prepare_event_ids_placeholder = implode( ',', array_fill( 0, count( $event_ids ), '%d' ) );
                    $prepare_arguments = array_merge( $event_ids, $order_statuses );

                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                    $query = $wpdb->prepare( "SELECT ID, " . tickera_order_status_sql( 'wp.post_parent' ) . " as parent_status FROM {$wpdb->posts} wp, {$wpdb->postmeta} wp_pm WHERE post_type = 'tc_tickets_instances' AND wp.ID = wp_pm.post_id AND wp_pm.meta_key = 'event_id' AND wp_pm.meta_value IN ($prepare_event_ids_placeholder) AND post_status = 'publish'{$tickets_condition} GROUP BY wp.ID HAVING (parent_status IN ($prepare_order_statuses_placeholder))", $prepare_arguments );
                }

                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Query sanitized above.
                $results = $wpdb->get_results( $query, ARRAY_A );

                $event_tickets_total = 0;
                $event_checkedin_tickets = 0;
                $primed = array();

                foreach ( $results as $result_index => $result ) {

                    $result_id = $result[ 'ID' ];

                    // Read the check-ins of 1000 tickets at once (one query instead of one per ticket).
                    if ( 0 === $result_index % 1000 ) {
                        self::release_ticket_caches( $primed );
                        $primed = array_map( 'intval', wp_list_pluck( array_slice( $results, $result_index, 1000 ), 'ID' ) );
                        update_meta_cache( 'post', $primed );
                    }
                    $checkins = \Tickera\TC_Ticket_Instance::get_attendance_records( $result_id );

                    if ( $checkins ) {
                        $last_pass = null;
                        foreach ( $checkins as $checkin ) {
                            if ( 'Pass' === $checkin[ 'status' ] ) {
                                $last_pass = $checkin;
                            }
                        }
                        if ( $last_pass && 'in' === $last_pass[ 'direction' ] ) {
                            $event_checkedin_tickets++;
                        }
                    }

                    $event_tickets_total++;
                }

                $data = [
                    'sold_tickets' => $event_tickets_total,
                    'checked_tickets' => $event_checkedin_tickets,
                    'execution_time' => microtime( true ) - $start,
                    'pass' => true
                ];

                // Multiple Events
                if ( count( $event_ids ) > 1 ) {

                    $data[ 'event_name' ] = __( 'Multiple Events', 'tickera-event-ticketing-system' );
                    $data[ 'event_date_time' ] = __( 'N/A', 'tickera-event-ticketing-system' );
                    $data[ 'event_location' ] = __( 'N/A', 'tickera-event-ticketing-system' );

                } else {

                    $data[ 'event_name' ] = html_entity_decode( stripslashes( get_the_title( reset( $event_ids ) ) ) );
                    $data[ 'event_date_time' ] = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( get_post_meta( reset( $event_ids ), 'event_date_time', true ) ), false );
                    $data[ 'event_location' ] = stripslashes( get_post_meta( reset( $event_ids ), 'event_location', true ) );
                }

                $data = tickera_apply_filters( 'tickera_get_event_essentials_data_output', $data, $event_ids, $this->get_api_key_id() );
                $json = tickera_sanitize_array( $data, true, true );

                if ( $echo ) {
                    wp_send_json( $json );
                }

                return $json;
            }
        }

        /**
         * Process the allowed number of checkins a ticket instance can have.
         * Filtered by per ticket type or time basis ( e.g allowed checkins per hour, days, week, month )
         *
         * @param bool $ticket_id
         * @param bool $ticket_type
         * @return int|string
         */
        public static function get_number_of_allowed_checkins_for_ticket_instance( $ticket_id = false, $ticket_type = false ) {

            // Ticket instance id and ticket type object are required so we cannot proceed without them
            if ( ! $ticket_id || ! $ticket_type || ! $ticket_type->details ) {
                return 0;
            }

            $ticket_type_id = tickera_apply_filters( 'tickera_ticket_type_id', $ticket_type->details->ID );
            $checkins_data = \Tickera\TC_Ticket_Instance::get_attendance_records( $ticket_id );
            $pass_checkin_status = tickera_apply_filters( 'tickera_checkin_status_title_get_number_of_allowed_checkins_for_ticket_instance', 'Pass' );

            /**
             * Available Check-ins - Variables
             */
            $valid_checkins = 0;
            $available_checkins = get_post_meta( $ticket_type_id, tickera_apply_filters( 'tickera_available_checkins_per_ticket_field_name', 'available_checkins_per_ticket', $ticket_id, $ticket_type_id ), true );
            $available_checkins = ( is_numeric( $available_checkins ) ? (int) $available_checkins : 99999 ); // 99999 means unlimited check-ins but it's set for easier comparison

            /**
             * Checkins on Time Basis - Variables
             */
            $valid_time_base_checkins = 0;
            $checkins_time_basis = get_post_meta( $ticket_type_id, tickera_apply_filters( 'tickera_checkins_time_basis_field_name', 'checkins_time_basis', $ticket_id, $ticket_type_id ), true );
            $checkins_time_basis = ( $checkins_time_basis ) ? $checkins_time_basis : 'no';

            if ( 'no' == $checkins_time_basis ) {

                // Unlimited as default.
                $allowed_checkins_per_time_basis = 99999;

            } else {
                $allowed_checkins_per_time_basis = get_post_meta( $ticket_type_id, tickera_apply_filters( 'tickera_allowed_checkins_per_time_basis_field_name', 'allowed_checkins_per_time_basis', $ticket_id, $ticket_type_id ), true );
                $allowed_checkins_per_time_basis = ( is_numeric( $allowed_checkins_per_time_basis ) ) ? (int) $allowed_checkins_per_time_basis : 99999; // 99999 means unlimited check-ins but it's set for easier comparison
            }

            $basis = get_post_meta( $ticket_type_id, tickera_apply_filters( 'tickera_checkins_time_basis_type_field_name', 'checkins_time_basis_type', $ticket_id, $ticket_type_id ), true );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API timestamp is sanitized and used as the check-in time context.
            $date_checked = isset( $_GET[ 'timestamp' ] ) ? tickera_timestamp_to_local( intval( sanitize_text_field( wp_unslash( $_GET[ 'timestamp' ] ) ) ) ) : tickera_timestamp_to_local();

            $calendar_basis = get_post_meta( $ticket_type_id, tickera_apply_filters( 'tickera_checkins_time_calendar_basis_field_name', 'checkins_time_calendar_basis', $ticket_id, $ticket_type_id ), true );
            $calendar_basis = $calendar_basis ? $calendar_basis : 'no';

            $interval = [
                'hour' => 60 * 60, // Seconds * Minutes
                'day' => 60 * 60 * 24, // Seconds * Minutes * Hours
                'week' => 60 * 60 * 24 * 7, // Seconds * Minutes * Hours * Days
                'month' => 60 * 60 * 24 * 30 // Seconds * Minutes * Hours * Days
            ];

            $calendar = [
                'day' => 'today midnight',
                'week' => 'this week midnight',
                'month' => 'first day of this month midnight'
            ];

            $active_checkins = array();
            foreach ( $checkins_data as $check_in ) {
                if ( $check_in[ 'status' ] != $pass_checkin_status ) {
                    continue;
                }

                if ( 'out' === $check_in[ 'direction' ] ) {
                    array_pop( $active_checkins );
                } else {
                    $active_checkins[] = $check_in;
                }
            }

            if ( count( $active_checkins ) > 0 ) {

                foreach ( $active_checkins as $check_in ) {

                    if ( $check_in[ 'status' ] == $pass_checkin_status ) {

                        $valid_checkins++;

                        // Checkin Time Basis
                        if ( 'yes' == $checkins_time_basis ) {

                            if ( 'yes' == $calendar_basis && 'hour' != $basis ) {

                                if ( strtotime( $calendar[ $basis ], $check_in[ 'date_checked' ] ) == strtotime( $calendar[ $basis ], $date_checked ) ) {
                                    $valid_time_base_checkins++;
                                }

                            } else {

                                /*
                                 * Time difference between the current and previous date checked. In seconds.
                                 * If there's no previous date record, therefore the time difference would be 0.
                                 */
                                $time_difference = ( $check_in[ 'date_checked' ] ) ? ( intval( $date_checked ) - intval( $check_in[ 'date_checked' ] ) ) : 0;
                                $time_basis = $interval[ $basis ];

                                if ( $time_basis >= $time_difference ) {
                                    $valid_time_base_checkins++;
                                }
                            }
                        }
                    }
                }
            }

            /**
             * Calculate the remaining allowed checkins.
             *
             * Conditions:
             * 1. Fail the response if the checkin count per time basis reaches the limit.
             * 2. Fail the response if the overall checkin count reaches the configured available checkins limit.
             */
            $remaining_checkins = $available_checkins - $valid_checkins;
            $remaining_time_base_checkins = $allowed_checkins_per_time_basis - $valid_time_base_checkins;

            if ( $remaining_time_base_checkins > 0 && $remaining_checkins > 0 ) {
                return $remaining_checkins;

            } else {
                return 0;
            }
        }

        /**
         * Text for the check-in apps: the admin's own wording from the "Check-in App
         * Translation" add-on when it was changed there, otherwise the WordPress
         * translation. Extra arguments are passed to sprintf().
         *
         * @since 4.0.0.0
         * @param string $key        Key in the add-on's settings (e.g. CHECKIN_NOT_PAID).
         * @param string $english    Original English text (what the add-on's form starts with).
         * @param string $translated Same text through __().
         * @return string
         */
        public static function app_text( $key, $english, $translated ) {

            $args = array_slice( func_get_args(), 3 );
            $settings = get_option( 'tc_checkin_api_translation_settings', false );
            $text = $translated;

            if ( is_array( $settings ) && isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) && '' !== trim( $settings[ $key ] ) && $settings[ $key ] !== $english ) {
                $text = wp_strip_all_tags( $settings[ $key ] );
            }

            if ( ! $args ) {
                return $text;
            }

            try {
                return vsprintf( $text, $args );

            } catch ( \Throwable $e ) {
                // A wording with wrong placeholders must not break the scan.
                return vsprintf( $translated, $args );
            }
        }

        /**
         * Why a ticket cannot be checked in right now, or '' when it can.
         *
         * Runs the same checks as ticket_checkin() for a check-in ("in"), without
         * recording anything: paid order, check-ins left, the ticket type's
         * check-in availability and the add-on hook. Used by the admin check-in so
         * it follows the same rules as the check-in apps, with a readable reason.
         *
         * @since 4.0.0.0
         * @param int $ticket_id  Ticket instance ID.
         * @param int $api_key_id Check-in API key ID (0 = WordPress admin).
         * @return string Reason, or '' when the ticket can be checked in.
         */
        public static function checkin_refusal( $ticket_id, $api_key_id = 0 ) {

            $ticket_id = (int) $ticket_id;
            $ticket_instance = new \Tickera\TC_Ticket_Instance( $ticket_id );

            if ( ! $ticket_id || empty( $ticket_instance->details ) || empty( $ticket_instance->details->ID ) ) {
                return self::app_text( 'CHECKIN_TICKET_NOT_FOUND', 'Ticket does not exist', __( 'Ticket does not exist', 'tickera-event-ticketing-system' ) );
            }

            $ticket_type_id = tickera_apply_filters( 'tickera_ticket_type_id', $ticket_instance->details->ticket_type_id );
            $ticket_type = new \Tickera\TC_Ticket( $ticket_type_id );
            $order = new \Tickera\TC_Order( $ticket_instance->details->post_parent );

            $order_is_paid = ( isset( $order->details->post_status ) && 'order_paid' == $order->details->post_status ) ? true : false;
            $order_is_paid = tickera_apply_filters( 'tickera_order_is_paid', $order_is_paid, isset( $order->details->ID ) ? $order->details->ID : 0 );

            if ( ! $order_is_paid ) {
                return self::app_text( 'CHECKIN_NOT_PAID', 'The order of this ticket is not paid.', __( 'The order of this ticket is not paid.', 'tickera-event-ticketing-system' ) );
            }

            $ticket_event_id = tickera_apply_filters( 'tickera_ticket_checkin_ticket_type_event_id', $ticket_type->get_ticket_event( $ticket_type_id ), $ticket_type_id );

            if ( self::get_number_of_allowed_checkins_for_ticket_instance( $ticket_id, $ticket_type ) <= 0 ) {
                return self::app_text( 'CHECKIN_NO_CHECKINS_LEFT', 'This ticket has no check-ins left.', __( 'This ticket has no check-ins left.', 'tickera-event-ticketing-system' ) );
            }

            if ( ! \Tickera\TC_Ticket::is_checkin_available( $ticket_type_id, $order, $ticket_id ) ) {
                return self::checkin_availability_message( $ticket_type_id, $ticket_id, $ticket_event_id );
            }

            if ( ! tickera_apply_filters( 'tickera_ticket_checkin_allowed', true, $ticket_id, (int) $ticket_type_id, (int) $ticket_event_id, $api_key_id ) ) {

                /**
                 * Reason shown when an add-on refuses a check-in through
                 * tickera_ticket_checkin_allowed.
                 *
                 * @since 4.0.0.0
                 * @param string $message        Default reason.
                 * @param int    $ticket_id      Ticket instance ID.
                 * @param int    $ticket_type_id Ticket type ID.
                 * @param int    $event_id       Event ID.
                 * @param int    $api_key_id     Check-in API key ID (0 = WordPress admin).
                 */
                return tickera_apply_filters( 'tickera_ticket_checkin_refused_message', self::app_text( 'CHECKIN_NOT_NOW', 'This ticket cannot be checked in right now.', __( 'This ticket cannot be checked in right now.', 'tickera-event-ticketing-system' ) ), $ticket_id, (int) $ticket_type_id, (int) $ticket_event_id, $api_key_id );
            }

            return '';
        }

        /**
         * Readable reason for a ticket type's "Check-in availability" refusal.
         *
         * @since 4.0.0.0
         * @param int $ticket_type_id Ticket type ID.
         * @param int $ticket_id      Ticket instance ID.
         * @param int $event_id       Event ID.
         * @return string
         */
        private static function checkin_availability_message( $ticket_type_id, $ticket_id, $event_id ) {

            $availability = get_post_meta( $ticket_type_id, '_ticket_checkin_availability', true );
            $format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

            switch ( $availability ) {

                case 'range':
                    $from = get_post_meta( $ticket_type_id, '_ticket_checkin_availability_from_date', true );
                    $to = get_post_meta( $ticket_type_id, '_ticket_checkin_availability_to_date', true );
                    /* translators: 1: Date and time check-in opens 2: Date and time check-in closes */
                    return self::app_text( 'CHECKIN_OPEN_FROM_TO', 'Check-in for this ticket is open from %1$s to %2$s.', __( 'Check-in for this ticket is open from %1$s to %2$s.', 'tickera-event-ticketing-system' ), date_i18n( $format, strtotime( $from ) ), date_i18n( $format, strtotime( $to ) ) );

                case 'time_after_order':
                    return self::app_text( 'CHECKIN_AFTER_ORDER_ENDED', 'The check-in period after the order was placed has ended.', __( 'The check-in period after the order was placed has ended.', 'tickera-event-ticketing-system' ) );

                case 'time_after_first_checkin':
                    return self::app_text( 'CHECKIN_AFTER_FIRST_ENDED', 'The check-in period after the first check-in has ended.', __( 'The check-in period after the first check-in has ended.', 'tickera-event-ticketing-system' ) );

                case 'upon_event_starts':
                    $start = tickera_apply_filters( 'tickera_ticket_checkin_event_start', get_post_meta( $event_id, 'event_date_time', true ), $ticket_id, $ticket_type_id, $event_id );
                    /* translators: %s: Date and time the event starts */
                    return self::app_text( 'CHECKIN_WHEN_EVENT_STARTS', 'Check-in opens when the event starts (%s).', __( 'Check-in opens when the event starts (%s).', 'tickera-event-ticketing-system' ), date_i18n( $format, strtotime( $start ) ) );
            }

            return self::app_text( 'CHECKIN_NOT_AVAILABLE', 'Check-in is not available for this ticket right now.', __( 'Check-in is not available for this ticket right now.', 'tickera-event-ticketing-system' ) );
        }

        function ticket_checkins( $echo = true ) {

            if ( $this->get_api_key_id() ) {

                $ticket_id = tickera_ticket_code_to_id( $this->ticket_code );
                $check_ins = \Tickera\TC_Ticket_Instance::get_attendance_records( $ticket_id );

                $rows = [];
                $check_ins = tickera_apply_filters( 'tickera_ticket_checkins_array', $check_ins );

                if ( isset( $check_ins ) && is_array( $check_ins ) && count( $check_ins ) > 0 ) {
                    foreach ( $check_ins as $check_in ) {
                        $r[ 'date_checked' ] = tickera_apply_filters( 'tickera_check_in_date_checked', tickera_format_date( $check_in[ 'date_checked' ], false, false ), $ticket_id, $this->get_api_key_id() );
                        $r[ 'status' ] = tickera_apply_filters( 'tickera_check_in_status_title', $check_in[ 'status' ], $ticket_id, $this->get_api_key_id() );
                        $r[ 'direction' ] = $check_in[ 'direction' ];
                        $rows[] = array( 'data' => $r );
                    }
                }

                $rows = tickera_sanitize_array( $rows, false, true );
                wp_send_json( $rows );
            }
        }


        /**
         * Check if the number is from ean13 barcode
         *
         * @param type $digits
         * @return boolean
         */
        function tc_ean13_check_digit( $digits ) {

            $digits_new = $this->tc_ean13_convert( $digits );

            // First change digits to a string so that we can access individual numbers
            $digits_new = (string) $digits_new;

            // 1. Add the values of the digits in the even-numbered positions: 2, 4, 6, etc.
            $even_sum = (int) $digits_new[ 1 ] + (int) $digits_new[ 3 ] + (int) $digits_new[ 5 ] + (int) $digits_new[ 7 ] + (int) $digits_new[ 9 ] + (int) $digits_new[ 11 ];

            // 2. Multiply this result by 3.
            $even_sum_three = $even_sum * 3;

            // 3. Add the values of the digits in the odd-numbered positions: 1, 3, 5, etc.
            $odd_sum = (int) $digits_new[ 0 ] + (int) $digits_new[ 2 ] + (int) $digits_new[ 4 ] + (int) $digits_new[ 6 ] + (int) $digits_new[ 8 ] + (int) $digits_new[ 10 ];

            // 4. Sum the results of steps 2 and 3.
            $total_sum = $even_sum_three + $odd_sum;

            // 5. The check character is the smallest number which, when added to the result in step 4,  produces a multiple of 10.
            $next_ten = ( ceil( $total_sum / 10 ) ) * 10;
            $check_digit = $next_ten - $total_sum;
            $tc_new_digit = $digits_new . $check_digit;

            return ( $tc_new_digit == $digits ) ? true : false;
        }


        /**
         * Convert ean13 to normal barcode
         *
         * @param $digits
         * @return false|string
         */
        function tc_ean13_convert( $digits ) {
            $digits_count = strlen( $digits );
            $check_first = substr( $digits, 0, 1 );
            if ( $check_first !== 0 && 13 == $digits_count ) {
                $check_first = '';
            }
            $digits_new = substr( $digits, 0, -1 );
            $digits_new = $check_first . $digits_new;
            return $digits_new;
        }

        /**
         * Backward-compatible accessor for integrations that still call this method.
         * Attendance is now stored exclusively in the unified check-in log.
         *
         * @param int $ticket_instance_id Ticket instance ID.
         * @return array
         */
        function validate_ticket_checkout( $ticket_instance_id ) {
            $checkins = \Tickera\TC_Ticket_Instance::get_attendance_records( $ticket_instance_id );
            return array( 'ins' => $checkins, 'outs' => array() );
        }

        /**
         * The guest details the check-in apps get for every ticket, and their names.
         *
         * @since 4.0.0.0
         * @return array key => label.
         */
        public static function app_details() {
            return array(
                'ticket_type' => __( 'Ticket type', 'tickera-event-ticketing-system' ),
                'event' => __( 'Event', 'tickera-event-ticketing-system' ),
                'buyer_name' => __( 'Buyer name', 'tickera-event-ticketing-system' ),
                'buyer_email' => __( 'Buyer e-mail', 'tickera-event-ticketing-system' ),
                'attendee_email' => __( 'Attendee e-mail', 'tickera-event-ticketing-system' ),
            );
        }

        /**
         * Guest details the site does not give to the check-in apps (option
         * tickera_checkin_app_hidden_details, set in Checkinera > Settings). Empty: all, as before.
         *
         * @since 4.0.0.0
         * @return string[]
         */
        public static function hidden_app_details() {
            $hidden = array_values( array_intersect( array_keys( self::app_details() ), (array) get_option( 'tickera_checkin_app_hidden_details', array() ) ) );

            /**
             * Guest details the check-in apps do not get.
             *
             * @since 4.0.0.0
             * @param string[] $hidden Keys of TC_Checkin_API::app_details().
             */
            return array_values( (array) tickera_apply_filters( 'tickera_checkin_app_hidden_details', $hidden ) );
        }

        /**
         * Whether a ticket checks out too (every other scan is an exit): on for all tickets in the
         * general settings, or for the ticket's type.
         *
         * @since 4.0.0.0
         * @param int $ticket_instance_id Ticket instance ID.
         * @return bool
         */
        public static function checkout_allowed( $ticket_instance_id ) {
            $tc_general_setting = get_option( 'tickera_general_setting' );
            $globally_allowed = isset( $tc_general_setting[ 'allow_global_ticket_checkout' ] ) ? $tc_general_setting[ 'allow_global_ticket_checkout' ] : 'no';
            if ( 'yes' === $globally_allowed ) {
                return true;
            }
            $ticket_type_id = get_post_meta( $ticket_instance_id, 'ticket_type_id', true );
            $ticket_type_id = ( 'product_variation' == get_post_type( $ticket_type_id ) ) ? wp_get_post_parent_id( $ticket_type_id ) : $ticket_type_id;
            $field_name = tickera_apply_filters( 'tickera_allow_ticket_checkout_field_name', 'allow_ticket_checkout', $ticket_type_id );
            return metadata_exists( 'post', $ticket_type_id, $field_name ) && 'yes' === get_post_meta( $ticket_type_id, $field_name, true );
        }

        /**
         * Determine whether the next successful scan is an entry or an exit.
         *
         * @param int $ticket_instance_id Ticket instance ID.
         * @return string
         */
        private static function get_next_attendance_direction( $ticket_instance_id ) {
            if ( ! self::checkout_allowed( $ticket_instance_id ) ) {
                return 'in';
            }

            $records = \Tickera\TC_Ticket_Instance::get_attendance_records( $ticket_instance_id );
            for ( $index = count( $records ) - 1; $index >= 0; $index-- ) {
                if ( 'Pass' === $records[ $index ][ 'status' ] ) {
                    return 'in' === $records[ $index ][ 'direction' ] ? 'out' : 'in';
                }
            }

            return 'in';
        }

        /**
         * Check-in Attendee
         *
         * @param bool $echo
         * @return array|int|mixed|void
         * @throws \Exception
         */
        function ticket_checkin( $echo = true ) {

            /**
             * Override Ticket Checkin Process.
             * @since 3.5.2.7
             */
            $results = tickera_apply_filters( 'tickera_results_before_ticket_checkin', [], $this);

            if ( $results ) {

                $results = tickera_sanitize_array( $results, true, true );

                if ( $echo ) {
                    wp_send_json( $results );

                } else {
                    return $results;
                }
            }

            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $ean13_convert_enabled = isset( $tickera_general_settings[ 'ean_13_checker' ] ) ? $tickera_general_settings[ 'ean_13_checker' ] : 'no';

            if ( $this->get_api_key_id() ) {

                $api_key_id = $this->get_api_key_id();
                $tc_code_length = strlen( $this->ticket_code );
                $ticket_code = $this->ticket_code;

                if ( 'yes' == $ean13_convert_enabled ) {

                    // Ean 13 contains 12 numberic characters
                    if ( in_array( $tc_code_length, [ 12, 13 ] ) && is_numeric( $this->ticket_code ) ) {

                        $tc_check_ean13 = $this->tc_ean13_check_digit( $this->ticket_code );

                        if ( true == $tc_check_ean13 )
                            $ticket_code = $this->tc_ean13_convert( $this->ticket_code );
                    }
                }

                $ticket_id = tickera_ticket_code_to_id( $ticket_code );

                if ( $ticket_id ) {

                    $ticket_instance = new \Tickera\TC_Ticket_Instance( $ticket_id );
                    $ticket_type_id = tickera_apply_filters( 'tickera_ticket_type_id', $ticket_instance->details->ticket_type_id );

                    $ticket_type = new \Tickera\TC_Ticket( $ticket_type_id );
                    $order = new \Tickera\TC_Order( $ticket_instance->details->post_parent );

                    $order_is_paid = ( 'order_paid' == $order->details->post_status ) ? true : false;
                    $order_is_paid = tickera_apply_filters( 'tickera_order_is_paid', $order_is_paid, $order->details->ID );

                    // Only those paid orders is eligible for checkin
                    if ( ! $order_is_paid ) {

                        if ( $echo ) {
                            wp_send_json( __( 'Ticket does not exist', 'tickera-event-ticketing-system' ) );

                        } else {
                            return 11;
                        }
                    }

                    $ticket_event_id = tickera_apply_filters( 'tickera_ticket_checkin_ticket_type_event_id', $ticket_type->get_ticket_event( $ticket_type_id ), $ticket_type_id );

                } else {

                    if ( $echo ) {
                        wp_send_json( __( 'Ticket does not exist', 'tickera-event-ticketing-system' ) );

                    } else {
                        return 11;
                    }
                }

                // Only API key for the parent event can check-in this ticket
                $event_ids = (array) $this->get_api_event();
                $event_ids = self::maybe_format_event_ids_array( $event_ids );

                if ( ! in_array( $ticket_event_id, $event_ids ) && ! in_array( 'all', $event_ids ) ) {

                    if ( $echo ) {
                        wp_send_json( __( 'Insufficient permissions. This API key cannot check in this ticket.', 'tickera-event-ticketing-system' ) );

                    } else {

                        // Error code for insufficient permissions
                        return 403;
                    }
                    exit;
                }

                $check_ins = $ticket_instance->get_ticket_checkins();
                $checkin_direction = self::get_next_attendance_direction( $ticket_id );
                $allowed_checkins = TC_Checkin_API::get_number_of_allowed_checkins_for_ticket_instance( $ticket_id, $ticket_type );

                if ( 'out' === $checkin_direction || $allowed_checkins > 0 ) {
                    $check_in_status = tickera_apply_filters( 'tickera_checkin_status_name', true );
                    $check_in_status_bool = true;

                } else {
                    $check_in_status = tickera_apply_filters( 'tickera_checkin_status_name', false );
                    $check_in_status_bool = false;
                }

                if ( 'in' === $checkin_direction && ! \Tickera\TC_Ticket::is_checkin_available( $ticket_type_id, $order, $ticket_id ) ) {
                    $check_in_status = tickera_apply_filters( 'tickera_checkin_status_name', false );
                    $check_in_status_bool = false;
                }

                /**
                 * Last say on whether a ticket may be checked in now. Add-ons can refuse
                 * it, e.g. a ticket for another date of a recurring event.
                 *
                 * @since 4.0.0.0
                 * @param bool  $allowed         True unless an add-on refuses the check-in.
                 * @param int   $ticket_id       Ticket instance ID.
                 * @param int   $ticket_type_id  Ticket type ID.
                 * @param int   $ticket_event_id Event ID.
                 * @param mixed $api_key_id      Check-in API key ID.
                 */
                if ( 'in' === $checkin_direction && $check_in_status_bool && ! tickera_apply_filters( 'tickera_ticket_checkin_allowed', true, (int) $ticket_id, (int) $ticket_type_id, (int) $ticket_event_id, $api_key_id ) ) {
                    $check_in_status = tickera_apply_filters( 'tickera_checkin_status_name', false );
                    $check_in_status_bool = false;
                }

                // Only a check-in that went through is announced (e.g. the check-in notification e-mail):
                // not one refused for its time window, an unpaid order or another date.
                if ( $check_in_status_bool ) {
                    tickera_do_action( 'tickera_check_in_notification', $ticket_id, $api_key_id, $checkin_direction );
                }

                $new_checkins = array();

                if ( is_array( $check_ins ) ) {
                    foreach ( $check_ins as $check_in ) {
                        if ( ! isset( $check_in[ 'direction' ] ) ) {
                            $check_in[ 'direction' ] = 'in';
                        }
                        $new_checkins[] = $check_in;
                    }
                }

                $new_checkin = [
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API timestamp is sanitized and used as the check-in time context.
                    "date_checked" => isset( $_GET[ 'timestamp' ] ) ? tickera_timestamp_to_local( intval( sanitize_text_field( wp_unslash( $_GET[ 'timestamp' ] ) ) ) ) : tickera_timestamp_to_local(),
                    "status" => $check_in_status ? tickera_apply_filters( 'tickera_checkin_status_name', 'Pass' ) : tickera_apply_filters( 'tickera_checkin_status_name', 'Fail' ),
                    "api_key_id" => (int) $api_key_id,
                    "direction" => $checkin_direction
                ];

                $new_checkin = tickera_apply_filters( 'tickera_new_checkin_array', $new_checkin );
                $new_checkin[ 'direction' ] = $checkin_direction;
                $new_checkins[] = $new_checkin;
                tickera_do_action( 'tickera_before_checkin_array_update', $new_checkins );
                $new_checkins = tickera_apply_filters( 'tickera_all_attendee_checkin_records', $new_checkins );

                foreach ( $new_checkins as &$attendance_record ) {
                    if ( ! isset( $attendance_record[ 'direction' ] ) ) {
                        $attendance_record[ 'direction' ] = 'in';
                    }
                }
                unset( $attendance_record );

                \Tickera\TC_Ticket_Instance::sort_attendance_records( $new_checkins );
                update_post_meta( $ticket_id, 'tc_checkins', $new_checkins );
                tickera_checked_in_flag_sync( $ticket_id, $new_checkins );

                tickera_do_action( 'tickera_after_checkin_array_update' );

                $payment_date = tickera_apply_filters( 'tickera_checkin_payment_date', tickera_format_date( tickera_apply_filters( 'tickera_ticket_checkin_order_date', $order->details->tc_order_date, $order->details->ID ) ) );
                $payment_date = ( ! $payment_date ) ? 'N/A' : $payment_date;

                $name = tickera_apply_filters( 'tickera_checkin_owner_name', $ticket_instance->details->first_name . ' ' . $ticket_instance->details->last_name );
                $name = ( ! trim( $name ) ) ? 'N/A' : $name;

                $address = tickera_apply_filters( 'tickera_checkin_owner_address', $ticket_instance->details->address );
                $address = ( ! $address ) ? 'N/A' : $address;

                $city = tickera_apply_filters( 'tickera_checkin_owner_city', $ticket_instance->details->city );
                $city = ( ! $city ) ? 'N/A' : $city;

                $state = tickera_apply_filters( 'tickera_checkin_owner_state', $ticket_instance->details->state );
                $state = ( ! $state ) ? 'N/A' : $state;

                $country = tickera_apply_filters( 'tickera_checkin_owner_country', $ticket_instance->details->country );
                $country = ( ! $country ) ? 'N/A' : $country;

                $data = [
                    'status' => $check_in_status_bool, // False
                    'previous_status' => '',
                    'direction' => $checkin_direction,
                    'next_direction' => self::get_next_attendance_direction( $ticket_id ),
                    'pass' => true, // Api is valid
                    'name' => $name,
                    'payment_date' => $payment_date,
                    'address' => $address,
                    'city' => $city,
                    'state' => $state,
                    'country' => $country,
                    'checksum' => $this->ticket_code
                ];

                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API timestamp is sanitized before being returned in the response.
                if ( isset( $_GET[ 'timestamp' ] ) ) {
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API timestamp is sanitized before being returned in the response.
                    $data[ 'timestamp' ] = intval( sanitize_text_field( wp_unslash( $_GET[ 'timestamp' ] ) ) );
                }

                // Why a check-in was refused, for apps that can show it (others ignore the field).
                if ( 'in' === $checkin_direction && ! $check_in_status_bool ) {
                    $refusal = self::checkin_refusal( $ticket_id, $api_key_id );
                    if ( '' !== $refusal ) {
                        $data[ 'message' ] = $refusal;
                    }
                }

                $buyer_full_name = isset( $order->details->tc_cart_info[ 'buyer_data' ][ 'first_name_post_meta' ] ) ? ( $order->details->tc_cart_info[ 'buyer_data' ][ 'first_name_post_meta' ] . ' ' . $order->details->tc_cart_info[ 'buyer_data' ][ 'last_name_post_meta' ] ) : '';
                $buyer_email = isset( $order->details->tc_cart_info[ 'buyer_data' ][ 'email_post_meta' ] ) ? $order->details->tc_cart_info[ 'buyer_data' ][ 'email_post_meta' ] : '';

                $data[ 'custom_fields' ] = [
                    array( tickera_apply_filters( 'tickera_ticket_checkin_custom_field_title', 'Ticket Type' ), tickera_apply_filters( 'tickera_checkout_owner_info_ticket_title', $ticket_type->details->post_title, $ticket_type->details->ID, array(), $ticket_instance->details->ID ) ),
                    array( tickera_apply_filters( 'tickera_ticket_checkin_custom_field_title', 'Buyer Name' ), tickera_apply_filters( 'tickera_ticket_checkin_buyer_full_name', $buyer_full_name, $order->details->ID ) ),
                    array( tickera_apply_filters( 'tickera_ticket_checkin_custom_field_title', 'Buyer E-mail' ), tickera_apply_filters( 'tickera_ticket_checkin_buyer_email', $buyer_email, $order->details->ID ) ),
                ];

                $data[ 'custom_fields' ] = tickera_apply_filters( 'tickera_checkin_custom_fields', $data[ 'custom_fields' ], $ticket_instance->details->ID, $ticket_event_id, $order, $ticket_type );
                $data = tickera_apply_filters( 'tickera_checkin_output_data', $data, $api_key_id );
                $data = tickera_sanitize_array( $data, true, true );

                if ( $echo === true || 'echo' == $echo ) {
                    wp_send_json( $data );
                }

                return $data;
            }
        }

        /**
         * Load the data of many tickets at once: the tickets with their meta, and their orders,
         * ticket types and events (a few queries instead of dozens per ticket).
         *
         * @since 4.0.0.0
         * @param int[] $ids Ticket instance IDs.
         */
        public static function prime_ticket_caches( $ids ) {
            $ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
            if ( ! $ids || ! function_exists( '_prime_post_caches' ) ) {
                return;
            }
            _prime_post_caches( $ids, false, true );
            $related = array();
            foreach ( $ids as $id ) {
                $post = get_post( $id );
                if ( $post && $post->post_parent ) {
                    $related[] = (int) $post->post_parent;
                }
                $related[] = (int) get_post_meta( $id, 'ticket_type_id', true );
                $related[] = (int) get_post_meta( $id, 'event_id', true );
            }
            $related = array_values( array_unique( array_filter( $related ) ) );
            if ( $related ) {
                _prime_post_caches( $related, false, true );
            }

            /**
             * The check-in apps are about to read these tickets: add-ons can read their own data
             * for all of them at once (e.g. Bridge for WooCommerce reads the orders).
             *
             * @since 4.0.0.0
             * @param int[] $ids Ticket instance IDs.
             */
            tickera_do_action( 'tickera_checkin_prime_tickets', $ids );
        }

        /**
         * Let go of cached ticket meta (long lists are read in chunks).
         *
         * @since 4.0.0.0
         * @param int[] $ids Ticket instance IDs.
         */
        public static function release_ticket_caches( $ids ) {
            foreach ( (array) $ids as $id ) {
                wp_cache_delete( (int) $id, 'post_meta' );
            }
        }

        /**
         * Keep the time of the last change to a ticket's check-ins, so the apps can ask what
         * changed since they last looked (tickets_v2 "since").
         *
         * @since 4.0.0.0
         */
        public static function track_attendance_changes() {
            $mark = function ( $meta_id, $object_id, $meta_key ) {
                if ( 'tc_checkins' === $meta_key || 'tc_checkouts' === $meta_key ) {
                    update_post_meta( (int) $object_id, '_tc_attendance_changed', time() );
                }
            };
            add_action( 'added_post_meta', $mark, 10, 3 );
            add_action( 'updated_post_meta', $mark, 10, 3 );
            add_action( 'deleted_post_meta', function ( $meta_ids, $object_id, $meta_key ) use ( $mark ) {
                $mark( 0, $object_id, $meta_key );
            }, 10, 3 );
        }

        /**
         * List of tickets, version 2 (tc-api/{key}/tickets_info/{limit}/1/?v=2):
         *  - &before={id}: the tickets after the last one the app has (newest first), up to {limit}
         *    (at most 2000); "next" is the "before" of the next request, null at the end;
         *    the first request also gives "total".
         *  - &since={time}&max_id={id}: what changed since then: new tickets (ID above max_id)
         *    and tickets whose check-ins changed; with "total" so the app can tell when tickets
         *    went away (cancelled orders) and download the list again.
         * Every ticket is built as in version 1 (all add-on filters run) and sent in a compact
         * form: "keys" + rows of values, labels and values of the custom fields in "dict".
         *
         * @since 4.0.0.0
         */
        function tickets_v2() {
            $start = microtime( true );
            if ( ! $this->get_api_key_id() ) {
                return;
            }
            global $wpdb;

            $event_ids = self::maybe_format_event_ids_array( (array) $this->get_api_event() );
            $order_statuses = array_map( 'sanitize_text_field', (array) tickera_apply_filters( 'tickera_paid_post_statuses', [ 'order_paid' ] ) );
            $order_statuses = $order_statuses ? $order_statuses : [ 'order_paid' ];
            $limit = max( 1, min( 2000, (int) $this->results_per_page ) );
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public check-in API, authenticated by the API key.
            $before = isset( $_GET[ 'before' ] ) ? (int) $_GET[ 'before' ] : 0;
            $since = isset( $_GET[ 'since' ] ) ? (int) $_GET[ 'since' ] : 0;
            $max_id = isset( $_GET[ 'max_id' ] ) ? (int) $_GET[ 'max_id' ] : 0;
            // phpcs:enable WordPress.Security.NonceVerification.Recommended

            // The tickets of the key: paid order, its events (or all), the requested date.
            $join = "INNER JOIN {$wpdb->postmeta} tc_e ON tc_e.post_id = wp.ID AND tc_e.meta_key = 'event_id'";
            $args = [];
            if ( ! in_array( 'all', $event_ids ) ) {
                $ids = array_values( array_filter( array_map( 'intval', $event_ids ) ) );
                $ids = $ids ? $ids : [ 0 ];
                $join .= ' AND tc_e.meta_value IN (' . implode( ',', array_fill( 0, count( $ids ), '%s' ) ) . ')';
                $args = array_map( 'strval', $ids );
            }
            $where = "wp.post_type = 'tc_tickets_instances' AND wp.post_status = 'publish'" . $this->tickets_sql_condition( 'tickets_info' )
                . ' AND ' . tickera_order_status_sql( 'wp.post_parent' ) . ' IN (' . implode( ',', array_fill( 0, count( $order_statuses ), '%s' ) ) . ')';
            $args = array_merge( $args, $order_statuses );

            $out = [ 'v' => 2, 'server_time' => time() ];

            if ( $since ) {
                // New tickets, and tickets whose check-ins changed (a minute of overlap for clocks).
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                $sql = $wpdb->prepare( "SELECT DISTINCT wp.ID FROM {$wpdb->posts} wp {$join} LEFT JOIN {$wpdb->postmeta} tc_c ON tc_c.post_id = wp.ID AND tc_c.meta_key = '_tc_attendance_changed' WHERE {$where} AND ( wp.ID > %d OR CAST( tc_c.meta_value AS UNSIGNED ) >= %d ) ORDER BY wp.ID DESC LIMIT %d", array_merge( $args, [ $max_id, $since - 60, $limit + 1 ] ) );
            } else {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                $sql = $wpdb->prepare( "SELECT DISTINCT wp.ID FROM {$wpdb->posts} wp {$join} WHERE {$where}" . ( $before ? ' AND wp.ID < %d' : '' ) . ' ORDER BY wp.ID DESC LIMIT %d', array_merge( $args, $before ? [ $before, $limit + 1 ] : [ $limit + 1 ] ) );
            }
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $ids = array_map( 'intval', (array) $wpdb->get_col( $sql ) );
            $more = count( $ids ) > $limit;
            $ids = array_slice( $ids, 0, $limit );

            if ( ! $before || $since ) {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $out[ 'total' ] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT( DISTINCT wp.ID ) FROM {$wpdb->posts} wp {$join} WHERE {$where}", $args ) );
            }

            self::prime_ticket_caches( $ids );
            $rows = [];
            foreach ( $ids as $id ) {
                $r = $this->checkin_row( $id, $event_ids );
                $r[ 'id' ] = $id;
                $rows[] = $r;
            }
            self::release_ticket_caches( $ids );
            $rows = tickera_sanitize_array( $rows, true, true );

            // Compact form.
            $keys = [];
            foreach ( $rows as $r ) {
                foreach ( array_keys( $r ) as $key ) {
                    if ( ! in_array( $key, [ 'custom_fields', 'custom_ticket_info', 'custom_field_count' ], true ) && ! in_array( $key, $keys, true ) ) {
                        $keys[] = $key;
                    }
                }
            }
            $dict = [];
            $index = [];
            $word = function ( $value ) use ( &$dict, &$index ) {
                $value = is_scalar( $value ) || null === $value ? (string) $value : wp_json_encode( $value );
                if ( ! isset( $index[ $value ] ) ) {
                    $index[ $value ] = count( $dict );
                    $dict[] = $value;
                }
                return $index[ $value ];
            };
            $pairs = function ( $list ) use ( $word ) {
                $o = [];
                foreach ( (array) $list as $item ) {
                    $item = array_values( (array) $item );
                    $o[] = [ $word( isset( $item[ 0 ] ) ? $item[ 0 ] : '' ), $word( isset( $item[ 1 ] ) ? $item[ 1 ] : '' ) ];
                }
                return $o;
            };
            $packed = [];
            foreach ( $rows as $r ) {
                $row = [];
                foreach ( $keys as $key ) {
                    $row[] = array_key_exists( $key, $r ) ? $r[ $key ] : null;
                }
                $row[] = $pairs( isset( $r[ 'custom_fields' ] ) ? $r[ 'custom_fields' ] : [] );
                $row[] = $pairs( isset( $r[ 'custom_ticket_info' ] ) ? $r[ 'custom_ticket_info' ] : [] );
                $packed[] = $row;
            }

            $out[ 'keys' ] = $keys;
            $out[ 'dict' ] = $dict;
            $out[ 'rows' ] = $packed;
            $out[ 'count' ] = count( $packed );
            $out[ 'next' ] = ( $more && ! $since && $ids ) ? end( $ids ) : null;
            $out[ 'more' ] = $more;
            $out[ 'execution_time' ] = microtime( true ) - $start;
            wp_send_json( tickera_apply_filters( 'tickera_checkin_tickets_v2_output', $out, $this ) );
        }

        /**
         * One ticket of the check-in apps' list (the same for every version of the list).
         * Add-ons add their data with the filters below.
         *
         * @since 4.0.0.0
         * @param int   $result_id Ticket instance ID.
         * @param array $event_ids Events of the API key.
         * @return array
         */
        protected function checkin_row( $result_id, $event_ids ) {

            $r = array();

            $order_id = wp_get_post_parent_id( $result_id );

            $ticket_code = get_post_meta( $result_id, 'ticket_code', true );
            $ticket_first_name = get_post_meta( $result_id, 'first_name', true );
            $ticket_last_name = get_post_meta( $result_id, 'last_name', true );
            $attendee_email = get_post_meta( $result_id, 'owner_email', true );
            $ticket_type_id = get_post_meta( $result_id, 'ticket_type_id', true );
            $event_id = get_post_meta( $result_id, 'event_id', true );

            $ticket_type = new \Tickera\TC_Ticket( $ticket_type_id );
            $ticket_type_title = isset( $ticket_type->details->post_title ) ? $ticket_type->details->post_title : '';

            $event = new \Tickera\TC_Event( $event_id );
            $event_title = isset( $event->details->post_title ) ? $event->details->post_title : '';

            $order = new \Tickera\TC_Order( $order_id );
            $check_ins = \Tickera\TC_Ticket_Instance::get_attendance_records( $result_id );
            $checkin_date = '';
            $attendance_status = '';

            if ( ! empty( $check_ins ) ) {
                foreach ( $check_ins as $check_in ) {
                    if ( 'Pass' === $check_in[ 'status' ] ) {
                        $checkin_date = tickera_format_date( $check_in[ 'date_checked' ], false, false );
                        $attendance_status = $check_in[ 'direction' ];
                    }
                }
            }

            $r[ 'date_checked' ] = $checkin_date;
            $r[ 'attendance_status' ] = $attendance_status;

            // A ticket whose order no longer exists has no order details: use the ticket's date.
            $order_post_type = isset( $order->details->post_type ) ? $order->details->post_type : '';
            if ( ! $order_post_type || in_array( $order_post_type, [ 'shop_order', 'shop_order_placehold' ] ) || empty( $order->details->tc_order_date ) ) {
                $format = get_option( 'date_format' ) . ' - ' . get_option( 'time_format' );
                $r[ 'payment_date' ] = get_the_date( $format, $result_id );

            } else {
                $r[ 'payment_date' ] = tickera_format_date( $order->details->tc_order_date );
            }

            $r[ 'transaction_id' ] = $ticket_code;
            $r[ 'checksum' ] = $ticket_code;

            $buyer_full_name = isset( $order->details->tc_cart_info[ 'buyer_data' ][ 'first_name_post_meta' ] ) ? ( $order->details->tc_cart_info[ 'buyer_data' ][ 'first_name_post_meta' ] . ' ' . $order->details->tc_cart_info[ 'buyer_data' ][ 'last_name_post_meta' ] ) : '';
            $buyer_email = isset( $order->details->tc_cart_info[ 'buyer_data' ][ 'email_post_meta' ] ) ? $order->details->tc_cart_info[ 'buyer_data' ][ 'email_post_meta' ] : '';

            if ( ! empty( $ticket_first_name ) && ! empty( $ticket_last_name ) ) {
                $r[ 'buyer_first' ] = $ticket_first_name;
                $r[ 'buyer_last' ] = $ticket_last_name;

            } else {
                $buyer_data = ( isset( $order->details->tc_cart_info ) && is_array( $order->details->tc_cart_info ) && isset( $order->details->tc_cart_info[ 'buyer_data' ] ) ) ? $order->details->tc_cart_info[ 'buyer_data' ] : [];
                $r[ 'buyer_first' ] = tickera_apply_filters( 'tickera_ticket_checkin_buyer_first_name', ( isset( $buyer_data[ 'first_name_post_meta' ] ) ? $buyer_data[ 'first_name_post_meta' ] : '' ), $order_id );
                $r[ 'buyer_last' ] = tickera_apply_filters( 'tickera_ticket_checkin_buyer_last_name', ( isset( $buyer_data[ 'last_name_post_meta' ] ) ? $buyer_data[ 'last_name_post_meta' ] : '' ), $order_id );
            }

            $ticket_type_shown = tickera_apply_filters( 'tickera_checkout_owner_info_ticket_title', $ticket_type_title, $ticket_type_id, array(), $result_id );
            /**
             * The ticket type on its own (the apps show it on the guest's card). Not the "owner info"
             * title above: add-ons add more to that one (e.g. the seat), which the card shows apart.
             *
             * @since 4.0.0.0
             * @param string $title          Ticket type title.
             * @param int    $ticket_type_id Ticket type ID.
             * @param int    $result_id      Ticket instance ID.
             */
            // Details the site chose not to give to door staff (Checkinera > Settings > Guest details).
            $hidden = self::hidden_app_details();
            if ( ! in_array( 'ticket_type', $hidden, true ) ) {
                $r[ 'ticket_type' ] = (string) tickera_apply_filters( 'tickera_checkin_ticket_type_title', $ticket_type_title, $ticket_type_id, $result_id );
            }
            $r[ 'custom_fields' ] = array();
            if ( ! in_array( 'ticket_type', $hidden, true ) ) {
                $r[ 'custom_fields' ][] = array( tickera_apply_filters( 'tickera_ticket_checkin_custom_field_title', __( 'Ticket Type', 'tickera-event-ticketing-system' ) ), $ticket_type_shown );
            }
            if ( ! in_array( 'event', $hidden, true ) ) {
                $r[ 'custom_fields' ][] = array( tickera_apply_filters( 'tickera_ticket_checkin_custom_field_title', __( 'Event', 'tickera-event-ticketing-system' ) ), tickera_apply_filters( 'tickera_checkout_owner_info_event_title', $event_title, $event_id, $result_id ) );
            }
            if ( ! in_array( 'buyer_name', $hidden, true ) ) {
                $r[ 'custom_fields' ][] = array( tickera_apply_filters( 'tickera_ticket_checkin_custom_field_title', __( 'Buyer Name', 'tickera-event-ticketing-system' ) ), tickera_apply_filters( 'tickera_ticket_checkin_buyer_full_name', $buyer_full_name, $order_id ) );
            }
            if ( ! in_array( 'buyer_email', $hidden, true ) ) {
                $r[ 'custom_fields' ][] = array( tickera_apply_filters( 'tickera_ticket_checkin_custom_field_title', __( 'Buyer E-mail', 'tickera-event-ticketing-system' ) ), tickera_apply_filters( 'tickera_ticket_checkin_buyer_email', $buyer_email, $order_id ) );
            }

            if ( isset( $attendee_email ) && ! empty( $attendee_email ) && ! in_array( 'attendee_email', $hidden, true ) ) {
                $r[ 'custom_fields' ][] = array( tickera_apply_filters( 'tickera_ticket_checkin_custom_field_title', __( 'Attendee E-mail', 'tickera-event-ticketing-system' ) ), tickera_apply_filters( 'tickera_ticket_checkin_attendee_email', $attendee_email, $result_id ) );
            }

            $r = tickera_apply_filters( 'tickera_checkins_row', $r, $result_id, $event_ids, $order, $ticket_type );

            $r[ 'custom_fields' ] = tickera_apply_filters( 'tickera_checkin_custom_fields', $r[ 'custom_fields' ], $result_id, $event_ids, $order, $ticket_type );
            $r[ 'custom_field_count' ] = count( $r[ 'custom_fields' ] );
            $r[ 'allowed_checkins' ] = TC_Checkin_API::get_number_of_allowed_checkins_for_ticket_instance( $result_id, $ticket_type );
            $r[ 'custom_ticket_info' ] = tickera_apply_filters( 'tickera_checkin_custom_ticket_info', [], $r, $result_id );

            // Tickets that check out too (the apps then know, also offline, that the next scan of a
            // guest who is in is an exit). Only there when it is on, so other lists stay as they were.
            if ( self::checkout_allowed( $result_id ) ) {
                $r[ 'checkout' ] = 1;
            }

            return $r;
        }

        /**
         * Render Ticket Check-in App List of Attendees and their details
         *
         * @param bool $echo
         */
        function tickets_info( $echo = true ) {

            tickera_do_action( 'tickera_checkin_api_tickets_info', $echo, $this );

            // Version 2 of the list (newer check-in apps): see tickets_v2().
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API, authenticated by the API key.
            if ( isset( $_GET[ 'v' ] ) && 2 === (int) $_GET[ 'v' ] ) {
                $this->tickets_v2();
                return;
            }

            $start = microtime( true );

            if ( $this->get_api_key_id() ) {

                global $wpdb;

                $event_ids = (array) $this->get_api_event();
                $event_ids = self::maybe_format_event_ids_array( $event_ids );

                $order_statuses = tickera_apply_filters( 'tickera_paid_post_statuses', [ 'order_paid' ] );
                $order_statuses = array_map( 'sanitize_text_field', $order_statuses );

                $prepare_order_statuses_placeholder = implode( ',', array_fill( 0, count( $order_statuses ), '%s' ) );
                $offset = ( ( $this->page_number - 1 ) * $this->results_per_page );
                $tickets_condition = $this->tickets_sql_condition( 'tickets_info' );

                if ( in_array( 'all', $event_ids ) ) {
                    $prepare_arguments = array_merge( $order_statuses, [ $this->results_per_page ], [ $offset ] );

                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
                    $query = $wpdb->prepare( "SELECT ID, post_parent as parent, post_status, " . tickera_order_status_sql( 'wp.post_parent' ) . " as parent_status FROM {$wpdb->posts} wp, {$wpdb->postmeta} wp_pm WHERE post_type = 'tc_tickets_instances' AND wp.ID = wp_pm.post_id AND wp_pm.meta_key = 'event_id' AND post_status = 'publish'{$tickets_condition} GROUP BY wp.ID HAVING (parent_status IN ($prepare_order_statuses_placeholder)) ORDER BY ID DESC LIMIT %d OFFSET %d", $prepare_arguments );

                } else {
                    $prepare_event_ids_placeholder = implode( ',', array_fill( 0, count( $event_ids ), '%d' ) );
                    $prepare_arguments = array_merge( $event_ids, $order_statuses, [ $this->results_per_page ], [ $offset ] );

                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
                    $query = $wpdb->prepare( "SELECT ID, post_parent as parent, post_status, " . tickera_order_status_sql( 'wp.post_parent' ) . " as parent_status FROM {$wpdb->posts} wp, {$wpdb->postmeta} wp_pm WHERE post_type = 'tc_tickets_instances' AND wp.ID = wp_pm.post_id AND wp_pm.meta_key = 'event_id' AND wp_pm.meta_value IN ($prepare_event_ids_placeholder) AND post_status = 'publish'{$tickets_condition} GROUP BY wp.ID HAVING (parent_status IN ($prepare_order_statuses_placeholder)) ORDER BY ID DESC LIMIT %d OFFSET %d", $prepare_arguments );
                }

                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $results = $wpdb->get_results( $query, ARRAY_A );
                $results_count = 0;
                $rows = [];

                self::prime_ticket_caches( wp_list_pluck( $results, 'ID' ) );

                foreach ( $results as $result_id ) {

                    $r = $this->checkin_row( (int) $result_id[ 'ID' ], $event_ids );
                    $rows[] = [ 'data' => $r ];
                    $results_count++;
                }

                $additional[ 'results_count' ] = $results_count;
                $additional[ 'execution_time' ] = microtime( true ) - $start;
                $rows[] = [ 'additional' => $additional ];
                $rows = tickera_sanitize_array( $rows, true, true );

                wp_send_json( $rows );
            }
        }

        /**
         * Format Event IDs with backward compatibility
         *
         * @param $event_ids
         * @return int[]|mixed|WP_Post[]
         */
        function maybe_format_event_ids_array( $event_ids ) {

            /*
             * Identify dynamic field
             * Preserve previous format for backward compatibility
             */
            if ( is_array( reset( $event_ids ) ) ) {

                // Term/Category ID
                $term_id = array_keys( $event_ids )[ 0 ];

                // Update event ids format. Multidimentional Array Event IDs
                $md_event_ids = reset( $event_ids );

                if ( in_array( 'all', $md_event_ids ) ) {

                    // Filter event ids based on term/category
                    $event_args = [
                        'posts_per_page' => -1,
                        'post_type' => 'tc_events',
                        'fields' => 'ids',
                    ];

                    if ( 'all' != array_keys( $event_ids )[ 0 ] ) {
                        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                        $event_args[ 'tax_query' ] = [ [ 'taxonomy' => 'event_category', 'terms' => $term_id ] ];
                    }

                    $event_ids = get_posts( $event_args );

                } else {
                    $event_ids = $md_event_ids;
                }
            }

            return $event_ids;
        }
    }

    // Remember when check-ins of a ticket changed (the apps ask what changed since).
    if ( ! has_action( 'tickera_checkin_api_tracking' ) ) {
        add_action( 'tickera_checkin_api_tracking', '__return_true' );
        TC_Checkin_API::track_attendance_changes();
    }
}
