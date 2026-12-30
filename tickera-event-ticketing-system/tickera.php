<?php

/**
 * Plugin Name: Tickera – Sell Tickets & Manage Events
 * Plugin URI: https://tickera.com/
 * Description: Sell tickets and manage event registration on your site - PDF tickets, QR/Barcode check-in, and seamless ticket sales for WordPress.
 * Author: Tickera.com
 * Author URI: https://tickera.com/
 * Version: 4.0.0.2
 * Text Domain: tickera-event-ticketing-system
 * Domain Path: /languages/
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace Tickera;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// Exit if accessed directly
/*
 * Tickera core has the hooks the Recurring Events add-on needs (ticket instance
 * created, per-date ticket counts, check-in allowed). The add-on checks this.
 */
if ( !defined( 'TICKERA_OCCURRENCE_HOOKS' ) ) {
    define( 'TICKERA_OCCURRENCE_HOOKS', 1 );
}
// White label: the chosen name instead of "Tickera" everywhere (TICKET_PLUGIN_TITLE).
require_once __DIR__ . '/includes/white-label.php';
if ( !class_exists( '\\Tickera\\TC' ) ) {
    class TC {
        var $version = '4.0.0.2';

        var $title = 'Tickera';

        var $name = 'tc';

        var $dir_name = 'tickera-event-ticketing-system';

        var $location = 'plugins';

        var $plugin_dir = '';

        var $plugin_url = '';

        var $global_cart = false;

        var $checkout_error = false;

        var $admin_menu_position = 1000;

        var $session = '';

        var $language;

        function __construct() {
            $this->init_vars();
            // Load general functions
            require_once $this->plugin_dir . 'includes/general-functions.php';
            $this->maybe_set_session_path();
            $this->maybe_make_writtable_tcpdf_directory();
            // Load Session
            require_once $this->plugin_dir . 'includes/classes/class.session.php';
            $this->session = new TC_Session();
            require_once $this->plugin_dir . 'includes/classes/class.fields.php';
            require_once $this->plugin_dir . 'includes/classes/class.form_fields_api.php';
            // Load checkin api class
            require_once $this->plugin_dir . 'includes/classes/class.checkin_api.php';
            // Load sales api class
            require_once $this->plugin_dir . 'includes/classes/class.sales_api.php';
            // Load event class
            require_once $this->plugin_dir . 'includes/classes/class.cart_form.php';
            // Load event class
            require_once $this->plugin_dir . 'includes/classes/class.event.php';
            // Load events class
            require_once $this->plugin_dir . 'includes/classes/class.events.php';
            // Load events search class
            require_once $this->plugin_dir . 'includes/classes/class.events_search.php';
            // Load api key class
            require_once $this->plugin_dir . 'includes/classes/class.api_key.php';
            // Load api keys class
            require_once $this->plugin_dir . 'includes/classes/class.api_keys.php';
            // Load api keys search class
            require_once $this->plugin_dir . 'includes/classes/class.api_keys_search.php';
            // Load ticket class
            require_once $this->plugin_dir . 'includes/classes/class.ticket.php';
            // Load tickets class
            require_once $this->plugin_dir . 'includes/classes/class.tickets.php';
            // Load ticket instance class
            require_once $this->plugin_dir . 'includes/classes/class.ticket_instance.php';
            // Load tickets instances class
            require_once $this->plugin_dir . 'includes/classes/class.tickets_instances.php';
            // Load tickets instances search class
            require_once $this->plugin_dir . 'includes/classes/class.tickets_instances_search.php';
            // Load tickets search class
            require_once $this->plugin_dir . 'includes/classes/class.tickets_search.php';
            // Load order class
            require_once $this->plugin_dir . 'includes/classes/class.order.php';
            // Load orders class
            require_once $this->plugin_dir . 'includes/classes/class.orders.php';
            // Load orders search class
            require_once $this->plugin_dir . 'includes/classes/class.orders_search.php';
            // Load discount class
            require_once $this->plugin_dir . 'includes/classes/class.discount.php';
            // Load discounts class
            require_once $this->plugin_dir . 'includes/classes/class.discounts.php';
            // Load discounts search class
            require_once $this->plugin_dir . 'includes/classes/class.discounts_search.php';
            // Load template class
            require_once $this->plugin_dir . 'includes/classes/class.ticket_template.php';
            // Load templates class
            if ( defined( 'TC_DEV' ) ) {
                require_once $this->plugin_dir . 'includes/classes/class.ticket_templates-new.php';
            } else {
                require_once $this->plugin_dir . 'includes/classes/class.ticket_templates.php';
            }
            // Load templates search class
            require_once $this->plugin_dir . 'includes/classes/class.ticket_templates_search.php';
            // Load admin pagination class
            require_once $this->plugin_dir . 'includes/classes/class.pagination.php';
            // Load general functions
            require_once $this->plugin_dir . 'includes/classes/class.shortcodes.php';
            // Load general settings class
            require_once $this->plugin_dir . 'includes/classes/class.settings_general.php';
            // Load email settings class
            require_once $this->plugin_dir . 'includes/classes/class.settings_email.php';
            require_once $this->plugin_dir . 'includes/classes/class.shortcode_builder.php';
            require_once $this->plugin_dir . 'includes/classes/class.beaver_shortcodes.php';
            require_once $this->plugin_dir . 'includes/classes/class.elementor_shortcodes.php';
            require_once $this->plugin_dir . 'includes/classes/class.divi_shortcodes.php';
            // Load WP KSES Hook for Tickera
            require_once $this->plugin_dir . 'includes/classes/class.kses.php';
            // Loading config first
            if ( defined( 'TICKET_PLUGIN_TITLE' ) ) {
                $this->title = \TICKET_PLUGIN_TITLE;
            }
            if ( defined( 'TICKET_PLUGIN_NAME' ) ) {
                $this->name = \TICKET_PLUGIN_NAME;
            }
            if ( defined( 'TICKET_PLUGIN_DIR_NAME' ) ) {
                $this->plugin_dir = \TICKET_PLUGIN_DIR_NAME;
            }
            $this->admin_menu_position = (int) tickera_apply_filters( 'tickera_menu_position', 1000 );
            $this->title = tickera_apply_filters( 'tickera_plugin_title', $this->title );
            $this->name = tickera_apply_filters( 'tickera_plugin_name', $this->name );
            $this->plugin_dir = tickera_apply_filters( 'tickera_plugin_dir', $this->plugin_dir );
            add_action( 'plugins_loaded', array($this, 'instantiate') );
            // Admin css and scripts
            add_action( 'admin_enqueue_scripts', array($this, 'admin_scripts_styles') );
            // Add plugin admin menu
            add_action( 'admin_menu', array($this, 'add_admin_menu') );
            // Load payment gateways
            add_action( 'wp_loaded', array($this, 'load_payment_gateway_addons'), 8 );
            // Load add-ons
            add_action( 'wp_loaded', array($this, 'load_addons'), 9 );
            // Add plugin newtork admin menu
            add_action( 'network_admin_menu', array($this, 'add_network_admin_menu') );
            // Add plugin Settings link
            add_filter(
                'plugin_action_links_' . plugin_basename( __FILE__ ),
                array($this, 'plugin_action_link'),
                10,
                2
            );
            // Localize the plugin
            add_action( 'init', array($this, 'localization'), 8 );
            // Payment gateway returns
            add_action( 'template_redirect', array($this, 'handle_gateway_returns'), 1 );
            // Add additional rewrite rules
            add_filter( 'rewrite_rules_array', array($this, 'add_rewrite_rules') );
            // Add additional query vars
            add_filter( 'query_vars', array($this, 'filter_query_vars') );
            // Parse requests
            add_action( 'parse_request', array($this, 'action_parse_request') );
            // Create virtual pages
            require_once $this->plugin_dir . 'includes/classes/class.virtualpage.php';
            // Include Visual Composer shortcode
            // require_once $this->plugin_dir . 'includes/classes/class.visual_composer_shortcodes.php';
            // Register post types
            add_action( 'init', array($this, 'register_custom_posts'), 0 );
            add_action( 'admin_init', array($this, 'generate_ticket_preview'), 11 );
            add_action( 'init', array($this, 'checkin_api'), 0 );
            add_action( 'init', array($this, 'sales_api'), 0 );
            add_action( 'template_redirect', array($this, 'prepare_checkout_request'), 0 );
            add_action( 'template_redirect', array($this, 'load_cart_scripts') );
            add_action( 'template_redirect', array($this, 'non_visible_post_types_404') );
            add_action( 'template_redirect', array($this, 'maybe_cancel_order') );
            // The cart form posts to the cart page and is handled on wp_loaded. The admin_post hooks are kept for older forms, such as theme template overrides.
            add_action( 'admin_post_tickera_cart', array($this, 'update_cart') );
            add_action( 'admin_post_nopriv_tickera_cart', array($this, 'update_cart') );
            add_action( 'wp_loaded', array($this, 'update_cart') );
            add_action( 'wp_enqueue_scripts', array($this, 'front_scripts_styles') );
            add_action( 'wp_ajax_get_ticket_type_instances', array($this, 'tc_get_ticket_type_instances') );
            add_action( 'wp_ajax_nopriv_add_to_cart', array($this, 'add_to_cart') );
            add_action( 'wp_ajax_add_to_cart', array($this, 'add_to_cart') );
            add_action( 'wp_ajax_nopriv_update_cart_widget', array($this, 'update_cart_widget') );
            add_action( 'wp_ajax_update_cart_widget', array($this, 'update_cart_widget') );
            add_action( 'wp_ajax_change_order_status', array($this, 'change_order_status_ajax') );
            add_action( 'wp_ajax_change_event_status', array($this, 'change_event_status') );
            add_action( 'wp_ajax_change_ticket_status', array($this, 'change_ticket_status') );
            add_action( 'wp_ajax_change_apikey_event_category', array($this, 'change_apikey_event_category') );
            add_action( 'wp_ajax_save_attendee_info', array($this, 'save_attendee_info') );
            add_action( 'wp_ajax_tc_update_widget_cart', 'tickera_update_widget_cart' );
            add_action( 'wp_ajax_nopriv_tc_update_widget_cart', 'tickera_update_widget_cart' );
            tickera_add_filter(
                'tickera_cart_currency_and_format',
                array($this, 'get_cart_currency_and_format'),
                10,
                2,
                array('tc_cart_currency_and_format')
            );
            // Common Scripts and Styles
            add_action( 'wp_enqueue_scripts', array($this, 'common_scripts_styles') );
            add_action( 'admin_enqueue_scripts', array($this, 'common_scripts_styles') );
            // Set Cookie Fallback
            add_action( 'wp_ajax_tc_remove_order_session_data', array($this, 'ajax_remove_order_session_data') );
            add_action( 'wp_ajax_nopriv_tc_remove_order_session_data', array($this, 'ajax_remove_order_session_data') );
            add_action( 'wp_ajax_tc_remove_order_session_data_only', array($this, 'ajax_remove_order_session_data_only') );
            add_action( 'wp_ajax_nopriv_tc_remove_order_session_data_only', array($this, 'ajax_remove_order_session_data_only') );
            // register_activation_hook( __FILE__, array( $this, 'activation' ) );
            add_action( 'admin_init', array($this, 'activation') );
            add_filter(
                'tickera_order_confirmation_message_content',
                array($this, 'tc_order_confirmation_message_content'),
                10,
                2
            );
            tickera_add_filter(
                'tickera_editable_quantity_payments_page',
                array($this, 'tc_change_editable_qty'),
                10,
                1,
                array('tc_editable_quantity_payments_page')
            );
            add_action( 'admin_notices', array($this, 'admin_permalink_message') );
            add_action( 'admin_notices', array($this, 'admin_debug_notices_message') );
            add_action(
                'tickera_before_cart_submit',
                array($this, 'tc_add_age_check'),
                10,
                1
            );
            add_action(
                'tickera_before_payment',
                array($this, 'tc_show_summary'),
                10,
                1
            );
            // Display Admin notices
            tickera_add_filter(
                'tickera_admin_notices',
                array($this, 'admin_dashboard_notification'),
                10,
                2,
                array('tc_admin_notices')
            );
            // Set Tickera Setting Default values based on active addons
            add_action( 'admin_init', array($this, 'tc_default_values') );
            // Show cart menu. Tickera > Settings > General
            add_action( 'init', array($this, 'show_cart_menu_handler') );
            add_filter(
                'comments_open',
                array($this, 'comments_open'),
                10,
                2
            );
            add_filter( 'comments_template', array($this, 'no_comments_template') );
            // Load cart widget
            require_once $this->plugin_dir . 'includes/widgets/cart-widget.php';
            require_once $this->plugin_dir . 'includes/widgets/upcoming-events-widget.php';
            add_action( 'admin_init', array($this, 'generate_pdf_ticket'), 0 );
            add_action( 'wp_loaded', array($this, 'generate_pdf_ticket_front'), 11 );
            add_action( 'admin_print_styles', array($this, 'add_notices') );
            add_action( 'admin_init', array($this, 'install_actions') );
            add_filter( 'wp_get_nav_menu_items', array($this, 'remove_unnecessary_plugin_menu_items') );
            add_action( 'pre_get_posts', array($this, 'tc_events_front_page') );
            add_action( 'admin_init', array($this, 'add_required_capabilities') );
            add_action(
                'tickera_delete_plugins_data',
                array($this, 'tc_delete_plugins_data'),
                10,
                1
            );
            add_action( 'wp_ajax_tc_delete_tickets', array($this, 'tc_delete_tickets') );
            add_action( 'wp_ajax_tc_remove_event_checkins', array($this, 'tc_remove_event_checkins') );
            add_action( 'admin_notices', array($this, 'bridge_admin_notice') );
            add_action( 'wp_ajax_tc_remove_notification', array($this, 'tc_remove_notification') );
            add_action( 'wp_ajax_nopriv_tc_remove_notification', array($this, 'tc_remove_notification') );
            // Remove theme notification in Themes page
            add_action( 'wp_ajax_tc_remove_notification_theme', array($this, 'tc_remove_notification_theme_ajax') );
            add_action( 'wp_ajax_nopriv_tc_remove_notification_theme', array($this, 'tc_remove_notification_theme_ajax') );
            add_action( 'admin_init', array($this, 'tc_remove_notification_theme') );
            // Manage Tickera and add-ons dependency structure.
            if ( version_compare( get_bloginfo( 'version' ), '6.5', '>=' ) ) {
                add_filter( 'wp_plugin_dependencies_slug', array($this, 'set_dependencies_slug') );
            }
            add_action( 'admin_init', array($this, 'update_option_names') );
            add_action( 'admin_init', array($this, 'update_discount_settings') );
            add_action( 'admin_init', array($this, 'tc_migrate_unified_attendance_log') );
        }

        /**
         * Migrate legacy checkout metadata into the unified check-in log in small batches.
         */
        function tc_migrate_unified_attendance_log() {
            if ( get_option( 'tickera_unified_attendance_log_migrated', false ) ) {
                return;
            }
            global $wpdb;
            $cursor = (int) get_option( 'tickera_unified_attendance_log_migration_cursor', 0 );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time metadata migration.
            $ticket_ids = $wpdb->get_col( $wpdb->prepare(
                "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN (%s, %s) AND post_id > %d ORDER BY post_id ASC LIMIT 100",
                'tc_checkins',
                'tc_checkouts',
                $cursor
            ) );
            foreach ( $ticket_ids as $ticket_id ) {
                \Tickera\TC_Ticket_Instance::get_attendance_records( (int) $ticket_id );
            }
            if ( count( $ticket_ids ) < 100 ) {
                update_option( 'tickera_unified_attendance_log_migrated', 1, false );
                delete_option( 'tickera_unified_attendance_log_migration_cursor' );
            } else {
                update_option( 'tickera_unified_attendance_log_migration_cursor', (int) end( $ticket_ids ), false );
            }
        }

        /**
         * Instantiate Objects
         * @return void
         */
        function instantiate() : void {
            new TC_Shortcode_Builder();
        }

        /**
         * Align discount type with the new discount scope filed.
         * @return void
         * @since 3.5.5.3
         */
        function update_discount_settings() {
            $discounts = ( new TC_Discounts_Search() )->get_results();
            foreach ( $discounts as $tickera_discount ) {
                $discount_type = get_post_meta( $tickera_discount->ID, 'discount_type', true );
                $discount_scope = get_post_meta( $tickera_discount->ID, 'discount_scope', true );
                if ( !$discount_scope ) {
                    switch ( $discount_type ) {
                        case 1:
                        case 2:
                            add_post_meta( $tickera_discount->ID, 'discount_scope', 'per_item' );
                            break;
                        case 3:
                            add_post_meta( $tickera_discount->ID, 'discount_scope', 'per_order' );
                            break;
                    }
                }
            }
        }

        /**
         * Apply tickera_ prefix across Tickera options
         * @since 3.5.3.6
         */
        function update_option_names() {
            $old_prefix = 'tc_';
            $new_prefix = 'tickera_';
            $option_names = [
                'tc_settings',
                'tc_version',
                'tc_wizard_mode',
                'tc_wizard_step',
                'tc_general_setting',
                'tc_cart_page_id',
                'tc_payment_page_id',
                'tc_confirmation_page_id',
                'tc_order_page_id',
                'tc_process_payment_page_id',
                'tc_ipn_page_id',
                'tc_needs_pages',
                'tc_email_setting',
                'tc_ipn_use_virtual',
                'tc_process_payment_use_virtual',
                'tc_network_settings_admin',
                'tc_network_settings'
            ];
            foreach ( $option_names as $name ) {
                $clean = str_replace( [$old_prefix, $new_prefix], '', $name );
                $new = $new_prefix . $clean;
                $data = get_option( $new );
                if ( $data == '' || is_null( $data ) ) {
                    $deprecated = get_option( $old_prefix . $clean );
                    if ( $deprecated != '' && !is_null( $deprecated ) ) {
                        add_option( $new, tickera_sanitize_array( $deprecated, true, true ) );
                    }
                }
            }
        }

        /**
         * Set Tickera dependencies slug for free and premium versions.
         * Executes on Wordpress version 6.5 onwards.
         *
         * @param $slug
         * @return string
         * @since 3.5.3.0
         */
        function set_dependencies_slug( $slug ) {
            if ( function_exists( '\\Tickera\\tets_fs' ) && $slug == \Tickera\tets_fs()->get_slug() ) {
                $slug = $this->dir_name;
            }
            return $slug;
        }

        /**
         * Remove Notification
         * Sets a cookie to store the notification state and stops further script execution.
         * @return void
         */
        function tc_remove_notification() {
            setcookie(
                'tc_bridge_notifications',
                'true',
                time() + 86400 * 30,
                "/"
            );
            exit;
        }

        /**
         * Remove Notification Theme via AJAX
         * @return void
         */
        function tc_remove_notification_theme_ajax() {
            setcookie(
                'tc_themes_notifications',
                'true',
                time() + 86400 * 30,
                "/"
            );
            exit;
        }

        /**
         * Remove Notification for Specific Themes
         *
         * This function checks if the current theme matches a specific author or author URI.
         * If matched, it sets a cookie to indicate notifications status for the theme.
         * Otherwise, it clears the notification-related cookie.
         *
         * @return void
         */
        function tc_remove_notification_theme() {
            global $pagenow;
            if ( $pagenow && 'themes.php' == $pagenow ) {
                $theme = wp_get_theme();
                $author = $theme->get( 'Author' );
                $authorUri = $theme->get( 'AuthorURI' );
                if ( 'Themetick' == $author || 'https://themetick.com' == $authorUri ) {
                    setcookie(
                        'tc_themes_notifications',
                        'true',
                        time() + 86400 * 30,
                        "/"
                    );
                } else {
                    setcookie(
                        'tc_themes_notifications',
                        '',
                        time() + 86400 * 30,
                        "/"
                    );
                }
            }
        }

        /**
         * Retrieve initialized WordPress filesystem instance.
         *
         * @return \WP_Filesystem_Base|null
         */
        public static function get_filesystem() {
            global $wp_filesystem;
            if ( !function_exists( 'WP_Filesystem' ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            WP_Filesystem();
            return $wp_filesystem;
        }

        /**
         * Delete directories and files
         * @param $dir
         * @throws \Exception
         */
        public static function rrmdir( $dir ) {
            $wp_filesystem = self::get_filesystem();
            if ( $wp_filesystem && $wp_filesystem->is_dir( $dir ) ) {
                $wp_filesystem->delete( $dir, true, 'd' );
            }
        }

        /**
         * Generate admin notices
         *
         * @param null $message
         * @param string $notice_type
         * @return null
         */
        function admin_dashboard_notification( $message = null, $notice_type = 'notice-info' ) {
            if ( !$message ) {
                return null;
            }
            $notice_type = sanitize_html_class( $notice_type );
            $html = '<div class="notice ' . esc_attr( $notice_type ) . ' is-dismissible tc-admin-notice" style="display:none;">';
            $html .= '<p>' . wp_kses_post( $message ) . '</p>';
            $html .= '</div>';
            echo wp_kses_post( $html );
        }

        /**
         * Set Plugin Settings Default values on addons activation/deactivation
         */
        function tc_default_values() {
            $tc_active_plugins = get_option( 'active_plugins' );
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            // Tickera Settings: Deactivate "Show Cart Menu" & "Force Login" when "Bridge for Woocommerce" is enabled.
            if ( in_array( 'bridge-for-woocommerce/bridge-for-woocommerce.php', $tc_active_plugins ) ) {
                $show_cart_menu_item = ( isset( $tickera_general_settings['show_cart_menu_item'] ) ? $tickera_general_settings['show_cart_menu_item'] : '' );
                $force_login = ( isset( $tickera_general_settings['force_login'] ) ? $tickera_general_settings['force_login'] : '' );
                if ( $show_cart_menu_item || $force_login ) {
                    $tickera_general_settings['show_cart_menu_item'] = 'no';
                    $tickera_general_settings['force_login'] = 'no';
                    update_option( 'tickera_general_setting', array_map( 'sanitize_text_field', $tickera_general_settings ) );
                }
            }
        }

        /**
         * Handles Show Cart Menu in frontend
         * Setting: Tickera > Settings > General > Menu
         * Mode: Tickera Standalone
         *
         * @since 3.5.2.2
         */
        function show_cart_menu_handler() {
            $tc_active_plugins = get_option( 'active_plugins' );
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            if ( !in_array( 'bridge-for-woocommerce/bridge-for-woocommerce.php', $tc_active_plugins ) ) {
                if ( isset( $tickera_general_settings['show_cart_menu_item'] ) && 'yes' == $tickera_general_settings['show_cart_menu_item'] ) {
                    add_filter(
                        'wp_nav_menu_objects',
                        array($this, 'main_navigation_links'),
                        10,
                        2
                    );
                    $theme_location = 'primary';
                    if ( !$theme_location ) {
                        $theme_locations = get_nav_menu_locations();
                        foreach ( (array) $theme_locations as $key => $location ) {
                            $theme_location = $key;
                            break;
                        }
                    }
                    if ( !has_nav_menu( $theme_location ) ) {
                        add_filter(
                            'wp_page_menu',
                            array(&$this, 'main_navigation_links_fallback'),
                            20,
                            2
                        );
                    }
                }
            }
        }

        /**
         * Check for a specific payment gateway alternative versions
         *
         * @param string $gateway_name
         * @param string $notice_type
         * @return null
         */
        function tc_payment_gateway_alternative( $gateway_name, $notice_type = 'notice-info' ) {
            global $tickera_gateway_plugins, $tc;
            if ( !$gateway_name ) {
                return false;
            }
            $active_gateways = $tc->get_setting( 'gateways->active', array() );
            $available_gateways = array_keys( (array) $tickera_gateway_plugins );
            // Check active plugins only
            if ( !in_array( $gateway_name, $active_gateways ) ) {
                return false;
            }
            // Collect Related Gateway
            $alternative_gateway = [];
            $gateway_name_root = explode( '-', $gateway_name )[0];
            foreach ( $available_gateways as $key ) {
                if ( strpos( $key, $gateway_name_root ) !== false && $gateway_name != $key ) {
                    $alternative_gateway[] = $key;
                }
            }
            $pos = array_search( $gateway_name, $alternative_gateway );
            if ( $pos ) {
                unset($alternative_gateway[$pos]);
            }
            if ( in_array( reset( $alternative_gateway ), $active_gateways ) ) {
                return null;
            }
            if ( $alternative_gateway && in_array( $gateway_name, $active_gateways ) ) {
                foreach ( $alternative_gateway as $val ) {
                    $message = sprintf( 
                        /* translators: %s: Alternative payment method name.  */
                        __( 'Tickera <b>%s</b> is now available. Please activate it via <a href="edit.php?post_type=tc_events&page=tc_settings&tab=gateways">Tickera > Settings > Payment Gateways Tab</a>', 'tickera-event-ticketing-system' ),
                        ucfirst( str_replace( '_', ' ', $val ) )
                     );
                    tickera_apply_filters( 'tickera_admin_notices', $message, $notice_type );
                }
            }
        }

        /**
         * Calculate Individual Ticket Totals of an Order
         *
         * @param object $order
         * @param array $cart_contents
         * @param null $tc_ticket_discount
         * @return array|null
         */
        function tc_calculate_individual_ticket_totals( $order, $cart_contents, $tc_ticket_discount = null ) {
            global $tc;
            if ( !$order || !$cart_contents ) {
                return null;
            }
            // Collect Order Objects
            if ( !is_object( $order ) ) {
                $order = new TC_Order($order);
            }
            // Collect Discount Object and Metas
            $discounts = new TC_Discounts();
            $discount_code = $order->details->tc_discount_code;
            $tickera_discount = new TC_Discount();
            $discount_object = $tickera_discount->get_discount_by_code( $discount_code );
            $discount_values = false;
            if ( $discount_object ) {
                $discount_details = new TC_Discount($discount_object->ID);
                $discount_values = $discounts->calculate_tickets_discount( $cart_contents, $discount_details, $tc_ticket_discount );
            }
            // Identify if tax inclusive
            $tax_inclusive = tickera_is_tax_inclusive();
            // Collect Fee Metas
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $global_fees = ( isset( $tickera_general_settings['use_global_fees'] ) ? $tickera_general_settings['use_global_fees'] : 'no' );
            $global_fee_type = ( isset( $tickera_general_settings['global_fee_type'] ) ? $tickera_general_settings['global_fee_type'] : 'fixed' );
            $global_fee_scope = ( isset( $tickera_general_settings['global_fee_scope'] ) ? $tickera_general_settings['global_fee_scope'] : 'ticket' );
            $global_fee_value = ( isset( $tickera_general_settings['global_fee_value'] ) ? $tickera_general_settings['global_fee_value'] : 0 );
            $overall_ordered_count = array_sum( $cart_contents );
            $data = [];
            foreach ( $cart_contents as $ticket_type_id => $ordered_count ) {
                $ticket = new TC_Ticket($ticket_type_id);
                for ($x = 0; $x < $ordered_count; $x++) {
                    // Ticket Subtotal
                    $ticket_subtotal = tickera_get_ticket_price( $ticket_type_id );
                    // Ticket Discount
                    $discount_value = ( $discount_values ? $discount_values[$ticket_type_id][$x] : 0 );
                    // Ticket Fee
                    $ticket_fee = 0;
                    if ( 'yes' == $global_fees && $global_fee_value ) {
                        // Global based Ticket Fee
                        $ticket_fee = ( 'order' == $global_fee_scope ? $global_fee_value / $overall_ordered_count : $global_fee_value );
                    } elseif ( 'no' == $global_fees ) {
                        // Product based Ticket Fee
                        $ticket_fee = ( $ticket->details->ticket_fee ? $ticket->details->ticket_fee : 0 );
                    }
                    $session_cart_subtotal_pre = $this->session->get( 'cart_subtotal_pre' );
                    $ticket_fee_type = ( 'yes' == $global_fees ? $global_fee_type : $ticket->details->ticket_fee_type );
                    $ticket_subtotal_after = ( 'yes' == $global_fees && 'order' == $global_fee_scope ? $session_cart_subtotal_pre : tickera_get_ticket_price( $ticket_type_id ) );
                    if ( $ticket_fee && 'percentage' == $ticket_fee_type ) {
                        $ticket_fee = $ticket_fee / 100 * $ticket_subtotal_after;
                    }
                    // Ticket Tax
                    $tax_before_fees = ( isset( $tickera_general_settings['tax_before_fees'] ) && $tickera_general_settings['tax_before_fees'] ? $tickera_general_settings['tax_before_fees'] : 'no' );
                    $ticket_subtotal_after = ( 'no' == $tax_before_fees ? $ticket_subtotal + $ticket_fee - $discount_value : $ticket_subtotal - $discount_value );
                    $ticket_tax = ( $tax_inclusive ? $ticket_subtotal_after - $ticket_subtotal_after / ($tc->get_tax_value() / 100 + 1) : $tc->get_tax_value() / 100 * $ticket_subtotal_after );
                    // Ticket Total
                    $ticket_total = ( 'no' == $tax_before_fees ? ( $tax_inclusive ? $ticket_subtotal_after : $ticket_subtotal_after + $ticket_tax ) : (( $tax_inclusive ? $ticket_subtotal_after : $ticket_subtotal_after + $ticket_fee + $ticket_tax )) );
                    $data['ticket_subtotal_post_meta'][$ticket_type_id][] = $ticket_subtotal;
                    $data['ticket_discount_post_meta'][$ticket_type_id][] = $discount_value;
                    $data['ticket_fee_post_meta'][$ticket_type_id][] = $ticket_fee;
                    $data['ticket_tax_post_meta'][$ticket_type_id][] = $ticket_tax;
                    $data['ticket_total_post_meta'][$ticket_type_id][] = $ticket_total;
                }
            }
            return $data;
        }

        /**
         * @return bool
         */
        function tc_change_editable_qty() {
            return false;
        }

        /**
         * Display Cart Summary Table
         *
         * @param array $cart_contents
         */
        function tc_show_summary( $cart_contents ) {
            /**
             * Initialize global variables for cart totals.
             */
            global $tickera_total_fees, $tickera_tax_value, $tickera_subtotal_value;
            $tickera_total_fees = 0;
            $tickera_tax_value = 0;
            $tickera_subtotal_value = 0;
            $tickera_discount = new TC_Discounts();
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $session = $this->session->get();
            if ( isset( $session['tc_cart_subtotal'] ) && isset( $session['tc_discount_code'] ) ) {
                $tickera_discount->discounted_cart_total( (float) $session['tc_cart_subtotal'], sanitize_text_field( $session['tc_discount_code'] ) );
            } elseif ( isset( $session['tc_discount_code'] ) ) {
                $tickera_discount->discounted_cart_total( false, sanitize_text_field( $session['tc_discount_code'] ) );
            }
            $tc_show_close = true;
            if ( true == tickera_apply_filters( 'tickera_show_summary', true ) ) {
                ?>
                <div class="tickera-checkout">
                    <h3><?php 
                esc_html_e( 'Payment Summary', 'tickera-event-ticketing-system' );
                ?></h3>
                    <table cellspacing="0" class="tickera_table" cellpadding="10">
                        <thead>
                        <tr>
                            <?php 
                tickera_do_action( 'tickera_cart_col_title_before_ticket_type' );
                ?>
                            <th><?php 
                esc_html_e( 'Ticket Type', 'tickera-event-ticketing-system' );
                ?></th>
                            <?php 
                tickera_do_action( 'tickera_cart_col_title_before_ticket_price' );
                ?>
                            <th class="ticket-price-header"><?php 
                esc_html_e( 'Ticket Price', 'tickera-event-ticketing-system' );
                ?></th>
                            <?php 
                tickera_do_action( 'tickera_cart_col_title_before_quantity' );
                ?>
                            <th><?php 
                esc_html_e( 'Quantity', 'tickera-event-ticketing-system' );
                ?></th>
                            <?php 
                tickera_do_action( 'tickera_cart_col_title_before_total_price' );
                ?>
                            <th><?php 
                esc_html_e( 'Subtotal', 'tickera-event-ticketing-system' );
                ?></th>
                            <?php 
                tickera_do_action( 'tickera_cart_col_title_after_total_price' );
                ?>
                        </tr>
                        </thead>
                        <tbody>
                        <?php 
                $cart_subtotal = 0;
                foreach ( $cart_contents as $ticket_type => $ordered_count ) {
                    $ticket = new TC_Ticket($ticket_type);
                    if ( !empty( $ticket->details->post_title ) && ('tc_tickets' == get_post_type( $ticket_type ) || 'product' == get_post_type( $ticket_type )) ) {
                        // Sum of cart's tickets subtotal
                        $cart_subtotal = $cart_subtotal + tickera_get_ticket_price( $ticket->details->ID ) * $ordered_count;
                        // Used to calculate discount and individual ticket's total values
                        $this->session->set( 'cart_subtotal_pre', $cart_subtotal );
                        // Allow developer to disable quantity selector
                        $editable_qty = (bool) tickera_apply_filters(
                            'tickera_editable_quantity_payments_page',
                            true,
                            $ticket_type,
                            $ordered_count
                        );
                        // Used to calculate fee and tax. Preserve the value even when tc_cart shortcode is being rendered multiple times. Currently used in internal-hooks.php
                        $tickera_subtotal_value = $cart_subtotal;
                        ?>
                                <tr>
                                    <?php 
                        tickera_do_action(
                            'tickera_cart_col_value_before_ticket_type',
                            $ticket_type,
                            $ordered_count,
                            tickera_get_ticket_price( $ticket->details->ID )
                        );
                        ?>
                                    <td class="ticket-type"><?php 
                        echo esc_html( tickera_apply_filters( 'tickera_cart_col_before_ticket_name', $ticket->details->post_title, $ticket->details->ID ) );
                        ?> <?php 
                        tickera_do_action( 'tickera_cart_col_after_ticket_type', $ticket, $tc_show_close );
                        ?>
                                        <input type="hidden" name="ticket_cart_id[]" value="<?php 
                        echo esc_attr( (int) $ticket_type );
                        ?>">
                                    </td>
                                    <?php 
                        tickera_do_action(
                            'tickera_cart_col_value_before_ticket_price',
                            $ticket_type,
                            $ordered_count,
                            tickera_get_ticket_price( $ticket->details->ID )
                        );
                        ?>
                                    <td class="ticket-price">
                                        <span class="ticket_price"><?php 
                        echo esc_html( apply_filters( 'tickera_cart_currency_and_format', tickera_apply_filters( 'tickera_cart_price_per_ticket', tickera_get_ticket_price( $ticket->details->ID ), $ticket_type ) ) );
                        ?></span>
                                    </td>
                                    <?php 
                        tickera_do_action(
                            'tickera_cart_col_value_before_quantity',
                            $ticket_type,
                            $ordered_count,
                            tickera_get_ticket_price( $ticket->details->ID )
                        );
                        ?>
                                    <td class="ticket-quantity ticket_quantity"><?php 
                        echo esc_html( ( $editable_qty ? '' : (int) $ordered_count ) );
                        ?>
                                        <?php 
                        if ( $editable_qty ) {
                            ?>
                                            <input class="tickera_button minus" type="button" value="-">
                                        <?php 
                        }
                        ?>
                                        <input type="<?php 
                        echo esc_attr( ( $editable_qty ? 'text' : 'hidden' ) );
                        ?>" name="ticket_quantity[]" value="<?php 
                        echo esc_attr( (int) $ordered_count );
                        ?>" class="quantity" autocomplete="off">
                                        <?php 
                        if ( $editable_qty ) {
                            ?>
                                            <input class="tickera_button plus" type="button" value="+"/>
                                        <?php 
                        }
                        ?>
                                    </td>
                                    <?php 
                        tickera_do_action(
                            'tickera_cart_col_value_before_total_price',
                            $ticket_type,
                            $ordered_count,
                            tickera_get_ticket_price( $ticket->details->ID )
                        );
                        ?>
                                    <td class="ticket-total">
                                        <span class="ticket_total"><?php 
                        echo esc_html( apply_filters( 'tickera_cart_currency_and_format', tickera_apply_filters(
                            'tickera_cart_price_per_ticket_and_quantity',
                            tickera_get_ticket_price( $ticket->details->ID ) * $ordered_count,
                            $ticket_type,
                            $ordered_count
                        ) ) );
                        ?></span>
                                    </td>
                                    <?php 
                        tickera_do_action(
                            'tickera_cart_col_value_after_total_price',
                            $ticket_type,
                            $ordered_count,
                            tickera_get_ticket_price( $ticket->details->ID )
                        );
                        ?>
                                </tr>
                            <?php 
                    }
                    ?>
                        <?php 
                }
                ?>
                        <tr class="last-table-row">
                            <td class="ticket-total-all" colspan="<?php 
                echo esc_attr( (int) tickera_apply_filters( 'tickera_cart_table_colspan', '5' ) );
                ?>">
                                <?php 
                tickera_do_action( 'tickera_cart_col_value_before_total_price_subtotal', tickera_apply_filters( 'tickera_cart_subtotal', $cart_subtotal ) );
                ?>
                                <div>
                                    <span class="total_item_title"><?php 
                esc_html_e( 'SUBTOTAL: ', 'tickera-event-ticketing-system' );
                ?></span><span class="total_item_amount"><?php 
                echo esc_html( apply_filters( 'tickera_cart_currency_and_format', tickera_apply_filters( 'tickera_cart_subtotal', $cart_subtotal ) ) );
                ?></span>
                                </div>
                                <?php 
                tickera_do_action( 'tickera_cart_col_value_before_total_price_discount', tickera_apply_filters( 'tickera_cart_discount', 0 ) );
                ?>
                                <?php 
                if ( !isset( $tickera_general_settings['show_discount_field'] ) || isset( $tickera_general_settings['show_discount_field'] ) && 'yes' == $tickera_general_settings['show_discount_field'] ) {
                    ?>
                                    <div>
                                        <span class="total_item_title"><?php 
                    esc_html_e( 'DISCOUNT: ', 'tickera-event-ticketing-system' );
                    ?></span><span class="total_item_amount"><?php 
                    echo esc_html( apply_filters( 'tickera_cart_currency_and_format', tickera_apply_filters( 'tickera_cart_discount', 0 ) ) );
                    ?></span>
                                    </div>
                                <?php 
                }
                ?>
                                <?php 
                tickera_do_action( 'tickera_cart_col_value_before_total_price_total', tickera_apply_filters( 'tickera_cart_total', $cart_subtotal ) );
                ?>
                                <div>
                                    <span class="total_item_title cart_total_price_title"><?php 
                esc_html_e( 'TOTAL: ', 'tickera-event-ticketing-system' );
                ?></span><span class="total_item_amount cart_total_price"><?php 
                echo esc_html( apply_filters( 'tickera_cart_currency_and_format', tickera_apply_filters( 'tickera_cart_total', $cart_subtotal ) ) );
                ?></span>
                                </div>
                                <?php 
                tickera_do_action( 'tickera_cart_col_value_after_total_price_total' );
                ?>
                            </td>
                            <?php 
                tickera_do_action( 'tickera_cart_col_value_after_total_price_total' );
                ?>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <?php 
            }
        }

        /**
         * @param $submitted_data
         */
        function tc_delete_plugins_data( $submitted_data ) {
            $submitted_data = tickera_sanitize_array( $submitted_data, false, true );
            if ( array_key_exists( 'tickera', $submitted_data ) ) {
                // Delete posts and post metas
                $associated_posts = get_posts( [
                    'post_type'      => [
                        'tc_events',
                        'tc_tickets',
                        'tc_api_keys',
                        'tc_tickets_instances',
                        'tc_templates',
                        'tc_orders',
                        'tc_discounts'
                    ],
                    'post_status'    => 'any',
                    'fields'         => 'ids',
                    'posts_per_page' => -1,
                ] );
                foreach ( $associated_posts as $post_id ) {
                    wp_delete_post( $post_id, true );
                }
                // Delete options
                $options = [
                    'tickera_wizard_step',
                    'tickera_wizard_mode',
                    'tickera_email_setting',
                    'tickera_settings',
                    'tickera_general_setting',
                    'tickera_cart_page_id',
                    'tickera_payment_page_id',
                    'tickera_confirmation_page_id',
                    'tickera_order_page_id',
                    'tickera_process_payment_page_id',
                    'tickera_process_payment_use_virtual',
                    'tickera_ipn_page_id',
                    'tickera_ipn_use_virtual',
                    'tickera_needs_pages',
                    'tickera_version'
                ];
                foreach ( $options as $option ) {
                    delete_option( $option );
                }
                // Delete directories and files
                $upload = wp_upload_dir();
                $upload_dir = $upload['basedir'];
                $upload_dir = $upload_dir . '/sessions';
                TC::rrmdir( $upload_dir );
            }
        }

        /**
         * Process Bulk Deletion of Tickets
         * Tickera > Settings > Delete Info > Bulk Delete Tickets
         * @since 3.5.2.3
         *
         * Rename "tc_dl_delete_tickets function" to "tc_delete_tickets"
         * Rename filter hook "tc_dl_post_per_page" to "tc_delete_tickets_post_per_page"
         * Applied nonce
         * @since 3.5.2.9
         */
        function tc_delete_tickets() {
            if ( !check_ajax_referer( 'tc_ajax_nonce', 'nonce', false ) ) {
                wp_send_json_error( array(
                    'message' => __( 'Security check failed. Refresh the page and try again.', 'tickera-event-ticketing-system' ),
                ), 403 );
            }
            if ( !current_user_can( 'manage_options' ) ) {
                wp_send_json_error( array(
                    'message' => __( 'You do not have permission to perform this action.', 'tickera-event-ticketing-system' ),
                ), 403 );
            }
            $post_per_page = min( 500, max( 1, absint( tickera_apply_filters( 'tickera_delete_tickets_post_per_page', 20 ) ) ) );
            $delete_orders = ( isset( $_POST['delete_orders'] ) ? sanitize_key( wp_unslash( $_POST['delete_orders'] ) ) : 'no' );
            $events_ids = ( isset( $_POST['event_ids'] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['event_ids'] ) ) ) ) ) : array() );
            if ( !in_array( $delete_orders, array('yes', 'no'), true ) ) {
                wp_send_json_error( array(
                    'message' => __( 'Invalid order deletion option.', 'tickera-event-ticketing-system' ),
                ), 400 );
            }
            if ( !$this->tc_delete_info_event_ids_are_valid( $events_ids ) ) {
                wp_send_json_error( array(
                    'message' => __( 'Select one or more valid events.', 'tickera-event-ticketing-system' ),
                ), 400 );
            }
            // Always query the first page because each successful batch is permanently removed.
            $ticket_instances = get_posts( array(
                'post_type'      => 'tc_tickets_instances',
                'post_status'    => get_post_stati(),
                'meta_query'     => array(array(
                    'key'     => 'event_id',
                    'value'   => $events_ids,
                    'compare' => 'IN',
                )),
                'fields'         => 'ids',
                'paged'          => 1,
                'posts_per_page' => $post_per_page,
                'orderby'        => 'ID',
                'order'          => 'ASC',
                'no_found_rows'  => true,
            ) );
            if ( !$ticket_instances ) {
                wp_send_json_success( array(
                    'completed' => true,
                    'deleted'   => 0,
                    'processed' => 0,
                ) );
            }
            $batch_size = count( $ticket_instances );
            $deleted = 0;
            $failed = 0;
            if ( 'yes' === $delete_orders ) {
                $order_ids = array();
                $orphaned_ticket_ids = array();
                foreach ( $ticket_instances as $ticket_instance_id ) {
                    $order_id = wp_get_post_parent_id( $ticket_instance_id );
                    if ( $order_id && get_post( $order_id ) ) {
                        $order_ids[] = (int) $order_id;
                    } else {
                        $orphaned_ticket_ids[] = (int) $ticket_instance_id;
                    }
                }
                foreach ( array_unique( $order_ids ) as $order_id ) {
                    $associated_tickets = get_posts( array(
                        'post_type'      => 'tc_tickets_instances',
                        'post_status'    => get_post_stati(),
                        'post_parent'    => $order_id,
                        'fields'         => 'ids',
                        'posts_per_page' => -1,
                    ) );
                    foreach ( $associated_tickets as $associated_ticket_id ) {
                        if ( wp_delete_post( $associated_ticket_id, true ) ) {
                            $deleted++;
                        } else {
                            $failed++;
                        }
                    }
                    if ( wp_delete_post( $order_id, true ) ) {
                        tickera_do_action( 'tickera_after_bulk_delete_ticket_order', $order_id );
                    } else {
                        $failed++;
                    }
                }
                $ticket_instances = $orphaned_ticket_ids;
            }
            foreach ( $ticket_instances as $ticket_instance_id ) {
                if ( get_post( $ticket_instance_id ) ) {
                    if ( wp_delete_post( $ticket_instance_id, true ) ) {
                        $deleted++;
                    } else {
                        $failed++;
                    }
                }
            }
            if ( $failed ) {
                wp_send_json_error( array(
                    'message'   => __( 'Some records could not be permanently deleted. Processing stopped to prevent an endless retry.', 'tickera-event-ticketing-system' ),
                    'deleted'   => $deleted,
                    'failed'    => $failed,
                    'processed' => $batch_size,
                ), 500 );
            }
            wp_send_json_success( array(
                'completed' => $batch_size < $post_per_page,
                'deleted'   => $deleted,
                'processed' => $batch_size,
            ) );
        }

        /**
         * Remove check-in and checkout histories for tickets belonging to selected events.
         * Tickera > Settings > Delete Info > Bulk Remove Check-ins
         */
        function tc_remove_event_checkins() {
            if ( !check_ajax_referer( 'tc_ajax_nonce', 'nonce', false ) ) {
                wp_send_json_error( array(
                    'message' => __( 'Security check failed. Refresh the page and try again.', 'tickera-event-ticketing-system' ),
                ), 403 );
            }
            if ( !current_user_can( 'manage_options' ) ) {
                wp_send_json_error( array(
                    'message' => __( 'You do not have permission to perform this action.', 'tickera-event-ticketing-system' ),
                ), 403 );
            }
            $events_ids = ( isset( $_POST['event_ids'] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['event_ids'] ) ) ) ) ) : array() );
            if ( !$this->tc_delete_info_event_ids_are_valid( $events_ids ) ) {
                wp_send_json_error( array(
                    'message' => __( 'Select one or more valid events.', 'tickera-event-ticketing-system' ),
                ), 400 );
            }
            $date_from_raw = ( isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : '' );
            $date_to_raw = ( isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : '' );
            $date_from = $this->tc_parse_delete_info_date( $date_from_raw, false );
            $date_to = $this->tc_parse_delete_info_date( $date_to_raw, true );
            if ( '' !== $date_from_raw && !$date_from || '' !== $date_to_raw && !$date_to ) {
                wp_send_json_error( array(
                    'message' => __( 'Enter a valid ticket creation date and time.', 'tickera-event-ticketing-system' ),
                ), 400 );
            }
            if ( $date_from && $date_to && $date_from > $date_to ) {
                wp_send_json_error( array(
                    'message' => __( 'The From date must be earlier than the To date.', 'tickera-event-ticketing-system' ),
                ), 400 );
            }
            $post_per_page = min( 500, max( 1, absint( tickera_apply_filters( 'tickera_remove_checkins_post_per_page', 100 ) ) ) );
            $query_args = array(
                'post_type'      => 'tc_tickets_instances',
                'post_status'    => get_post_stati(),
                'meta_query'     => array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'event_id',
                        'value'   => $events_ids,
                        'compare' => 'IN',
                    ),
                    array(
                        'key'     => 'tc_checkins',
                        'value'   => array(
                            '',
                            'a:0:{}',
                            'N;',
                            'b:0;'
                        ),
                        'compare' => 'NOT IN',
                    ),
                ),
                'fields'         => 'ids',
                'paged'          => 1,
                'posts_per_page' => $post_per_page,
                'orderby'        => 'ID',
                'order'          => 'ASC',
                'no_found_rows'  => true,
            );
            if ( $date_from || $date_to ) {
                $date_clause = array(
                    'inclusive' => true,
                    'column'    => 'post_date',
                );
                if ( $date_from ) {
                    $date_clause['after'] = $date_from->format( 'Y-m-d H:i:s' );
                }
                if ( $date_to ) {
                    $date_clause['before'] = $date_to->format( 'Y-m-d H:i:s' );
                }
                $query_args['date_query'] = array($date_clause);
            }
            $preview = isset( $_POST['preview'] ) && 'yes' === sanitize_key( wp_unslash( $_POST['preview'] ) );
            if ( $preview ) {
                $preview_args = $query_args;
                $preview_args['posts_per_page'] = 1;
                $preview_args['no_found_rows'] = false;
                $preview_query = new \WP_Query($preview_args);
                wp_send_json_success( array(
                    'preview'         => true,
                    'matched_tickets' => (int) $preview_query->found_posts,
                ) );
            }
            $ticket_instances = get_posts( $query_args );
            if ( !$ticket_instances ) {
                wp_send_json_success( array(
                    'completed'         => true,
                    'tickets_updated'   => 0,
                    'checkins_removed'  => 0,
                    'checkouts_removed' => 0,
                    'processed'         => 0,
                ) );
            }
            $tickets_updated = 0;
            $checkins_removed = 0;
            $checkouts_removed = 0;
            $failed = 0;
            $batch_size = count( $ticket_instances );
            foreach ( $ticket_instances as $ticket_instance_id ) {
                $checkins = \Tickera\TC_Ticket_Instance::get_attendance_records( $ticket_instance_id );
                $checkouts = array_values( array_filter( $checkins, function ( $record ) {
                    return 'out' === $record['direction'];
                } ) );
                $had_checkins_meta = metadata_exists( 'post', $ticket_instance_id, 'tc_checkins' );
                tickera_do_action(
                    'tickera_before_bulk_remove_ticket_checkins',
                    $ticket_instance_id,
                    $checkins,
                    $checkouts
                );
                $checkins_deleted = !$had_checkins_meta || delete_post_meta( $ticket_instance_id, 'tc_checkins' );
                if ( !$checkins_deleted ) {
                    $failed++;
                    continue;
                }
                if ( !empty( $checkins ) ) {
                    $tickets_updated++;
                    $checkouts_removed += count( $checkouts );
                    $checkins_removed += count( $checkins ) - count( $checkouts );
                    tickera_do_action( 'tickera_check_in_deleted', $ticket_instance_id, array() );
                    tickera_do_action(
                        'tickera_after_bulk_remove_ticket_checkins',
                        $ticket_instance_id,
                        $checkins,
                        $checkouts
                    );
                }
            }
            if ( $failed ) {
                wp_send_json_error( array(
                    'message'           => __( 'Some check-in histories could not be removed. Processing stopped to prevent an endless retry.', 'tickera-event-ticketing-system' ),
                    'tickets_updated'   => $tickets_updated,
                    'checkins_removed'  => $checkins_removed,
                    'checkouts_removed' => $checkouts_removed,
                    'failed'            => $failed,
                    'processed'         => $batch_size,
                ), 500 );
            }
            wp_send_json_success( array(
                'completed'         => count( $ticket_instances ) < $post_per_page,
                'tickets_updated'   => $tickets_updated,
                'checkins_removed'  => $checkins_removed,
                'checkouts_removed' => $checkouts_removed,
                'processed'         => $batch_size,
            ) );
        }

        /**
         * Confirm that all requested IDs are existing Tickera events.
         *
         * @param array $event_ids Event post IDs.
         * @return bool
         */
        private function tc_delete_info_event_ids_are_valid( $event_ids ) {
            if ( empty( $event_ids ) ) {
                return false;
            }
            foreach ( $event_ids as $event_id ) {
                if ( 'tc_events' !== get_post_type( $event_id ) ) {
                    return false;
                }
            }
            return true;
        }

        /**
         * Parse a Delete Info date using the formats emitted by Tickera's date picker.
         *
         * @param string $value      Submitted date.
         * @param bool   $end_of_day Whether date-only values represent the end of the day.
         * @return \DateTimeImmutable|false|null
         */
        private function tc_parse_delete_info_date( $value, $end_of_day = false ) {
            if ( '' === $value ) {
                return null;
            }
            $formats = array(
                'Y/m/d H:i' => true,
                'Y-m-d H:i' => true,
                'Y/m/d'     => false,
                'Y-m-d'     => false,
            );
            foreach ( $formats as $format => $has_time ) {
                $date = \DateTimeImmutable::createFromFormat( '!' . $format, $value, wp_timezone() );
                $errors = \DateTimeImmutable::getLastErrors();
                if ( $date && (false === $errors || 0 === $errors['warning_count'] && 0 === $errors['error_count']) ) {
                    return ( $end_of_day && !$has_time ? $date->setTime( 23, 59, 59 ) : $date );
                }
            }
            return false;
        }

        /**
         * Render Age Confirmation Checkbox
         */
        function tc_add_age_check() {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $tc_age_check = ( isset( $tickera_general_settings['show_age_check'] ) ? $tickera_general_settings['show_age_check'] : 'no' );
            if ( 'yes' == $tc_age_check ) {
                $tc_age_text = ( isset( $tickera_general_settings['age_text'] ) ? $tickera_general_settings['age_text'] : __( 'I hereby declare that I am 16 years or older', 'tickera-event-ticketing-system' ) );
                $html = '<label class="tc-age-check-label"><input type="checkbox" id="tc_age_check" class="tc_age_check"/> ' . esc_html( $tc_age_text ) . '</label>';
                echo wp_kses( $html, wp_kses_allowed_html( 'tickera' ) );
            }
        }

        /**
         * @param $query
         */
        function tc_events_front_page( $query ) {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $show_events_as_front_page = ( isset( $tickera_general_settings['show_events_as_front_page'] ) ? $tickera_general_settings['show_events_as_front_page'] : 'no' );
            if ( $show_events_as_front_page == 'no' || 'posts' !== get_option( 'show_on_front' ) ) {
                return $query;
                //do not modify the query
            }
            // Only filter the main query on the front-end
            if ( is_admin() || !$query->is_main_query() ) {
                return;
            }
            global $wp;
            $front = false;
            /*
             * If the latest posts are showing on the home page
             * Previous condition: if ( ( is_home() && empty( $wp->query_string ) ) )
             */
            if ( is_home() || is_front_page() && empty( $wp->query_string ) ) {
                $front = true;
            }
            // If a static page is set as the home page
            if ( $query->get( 'page_id' ) == get_option( 'page_on_front' ) && get_option( 'page_on_front' ) || empty( $wp->query_string ) ) {
                $front = true;
            }
            if ( $front ) {
                $query->set( 'post_type', array('tc_events', '') );
                $query->set( 'page_id', '' );
                // Set properties to match an archive
                $query->is_page = 0;
                $query->is_singular = 0;
                $query->is_post_type_archive = 1;
                $query->is_archive = 1;
            }
        }

        function maybe_make_writtable_tcpdf_directory() {
            try {
                $wp_filesystem = self::get_filesystem();
                $tcpdf_cache_directory = $this->plugin_dir . 'includes/tcpdf/vendor/cache/';
                if ( !$wp_filesystem ) {
                    return;
                }
                if ( !$wp_filesystem->is_writable( $tcpdf_cache_directory ) ) {
                    if ( !$wp_filesystem->is_dir( $tcpdf_cache_directory ) ) {
                        $wp_filesystem->mkdir( $tcpdf_cache_directory, 0755 );
                    } else {
                        $wp_filesystem->chmod( $tcpdf_cache_directory, 0755 );
                    }
                    $filename = '.htaccess';
                    $path = $tcpdf_cache_directory . '/' . $filename;
                    if ( !$wp_filesystem->exists( $path ) ) {
                        $content = "Deny from all";
                        $wp_filesystem->put_contents( $path, $content, 0644 );
                    }
                }
            } catch ( \Exception $e ) {
                // TCPDF directory cannot be created or permissions cannot set to 0777
            }
        }

        function maybe_set_session_path() {
            $session_save_path = session_save_path();
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $create_and_force_new_session_path = ( isset( $tickera_general_settings['create_and_force_new_session_path'] ) ? $tickera_general_settings['create_and_force_new_session_path'] : 'no' );
            $create_and_force_new_session_path = ( 'no' == $create_and_force_new_session_path ? false : true );
            if ( substr( $session_save_path, 0, 6 ) == 'tcp://' ) {
                /*
                 * For memcache ( memcacheD shoult be without tcp:// )
                 * Skip the check, sessions are saved in memory and we'll assume that is properly configured
                 */
            } else {
                // Check for file-based sessions
                try {
                    $wp_filesystem = self::get_filesystem();
                    if ( !$wp_filesystem ) {
                        return;
                    }
                    if ( !$wp_filesystem->is_writable( session_save_path() ) || $create_and_force_new_session_path ) {
                        $upload = wp_upload_dir();
                        $upload_dir = $upload['basedir'];
                        $upload_dir = $upload_dir . '/sessions';
                        if ( !$wp_filesystem->is_dir( $upload_dir ) ) {
                            $wp_filesystem->mkdir( $upload_dir, 0755 );
                        }
                        $filename = '.htaccess';
                        $path = $upload_dir . '/' . $filename;
                        if ( !$wp_filesystem->exists( $path ) ) {
                            $content = "Deny from all";
                            $wp_filesystem->put_contents( $path, $content, 0644 );
                        }
                        // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- We need to use the filesystem to write the file for guests sessions
                        @ini_set( "session.save_handler", "files" );
                        @session_save_path( $upload_dir );
                    }
                } catch ( \Exception $e ) {
                    // Sessions don't work, save path is not writable
                }
            }
        }

        /**
         * Recalculate Order Totals
         *
         * @param int $order_id
         * @return array|null
         */
        function tc_recalculate_order_totals( $order_id ) {
            if ( !$order_id || 'tc_orders' != get_post_type( $order_id ) ) {
                return null;
            }
            $order_id = (int) $order_id;
            $cart_contents = [];
            $tc_ticket_discount = [];
            $tc_ticket_instances_after = [];
            // Collect Order Ticket Instances
            $tc_tickets_instances = get_posts( [
                'post_parent'    => $order_id,
                'post_type'      => 'tc_tickets_instances',
                'posts_per_page' => -1,
            ] );
            foreach ( $tc_tickets_instances as $tickets ) {
                $tc_ticket_type_id = (int) get_post_meta( $tickets->ID, 'ticket_type_id', true );
                $tc_ticket_discount[$tc_ticket_type_id][] = (float) get_post_meta( $tickets->ID, 'ticket_discount', true );
                $cart_contents[$tc_ticket_type_id] = (int) @$cart_contents[$tc_ticket_type_id] + 1;
                $tc_ticket_type_first_name = get_post_meta( $tickets->ID, 'first_name', true );
                $tc_ticket_type_last_name = get_post_meta( $tickets->ID, 'last_name', true );
                $tc_ticket_type_email = get_post_meta( $tickets->ID, 'owner_email', true );
                $tc_ticket_instances_after['owner_data']['ticket_type_id_post_meta'][$tc_ticket_type_id][] = $tc_ticket_type_id;
                $tc_ticket_instances_after['owner_data']['first_name_post_meta'][$tc_ticket_type_id][] = $tc_ticket_type_first_name;
                $tc_ticket_instances_after['owner_data']['last_name_post_meta'][$tc_ticket_type_id][] = $tc_ticket_type_last_name;
                $tc_ticket_instances_after['owner_data']['owner_email_post_meta'][$tc_ticket_type_id][] = $tc_ticket_type_email;
            }
            // Update Order Cart Contents
            update_post_meta( $order_id, 'tc_cart_contents', array_map( 'absint', $cart_contents ) );
            wp_update_post( array(
                'ID'           => $order_id,
                'post_content' => serialize( $cart_contents ),
            ) );
            // Order Object
            $order = new TC_Order($order_id);
            // Collect Individual Ticket Totals
            $cart_totals = $this->tc_calculate_individual_ticket_totals( $order, $cart_contents, $tc_ticket_discount );
            $order_payment_info = $order->details->tc_payment_info;
            $order_payment_info['total'] = 0;
            $order_payment_info['subtotal'] = 0;
            $order_payment_info['discount'] = 0;
            $order_payment_info['fees_total'] = 0;
            $order_payment_info['tax_total'] = 0;
            // Calculate Overall Totals
            foreach ( $cart_contents as $tickety_type_id => $ordered_count ) {
                // PROCESS PAYMENT INFO
                $order_payment_info['total'] = $order_payment_info['total'] + array_sum( $cart_totals['ticket_total_post_meta'][$tickety_type_id] );
                $order_payment_info['subtotal'] = $order_payment_info['subtotal'] + array_sum( $cart_totals['ticket_subtotal_post_meta'][$tickety_type_id] );
                $order_payment_info['discount'] = $order_payment_info['discount'] + array_sum( $cart_totals['ticket_discount_post_meta'][$tickety_type_id] );
                $order_payment_info['fees_total'] = $order_payment_info['fees_total'] + array_sum( $cart_totals['ticket_fee_post_meta'][$tickety_type_id] );
                $order_payment_info['tax_total'] = $order_payment_info['tax_total'] + array_sum( $cart_totals['ticket_tax_post_meta'][$tickety_type_id] );
            }
            // Process Cart Info Object
            $order_cart_info = $order->details->tc_cart_info;
            $order_cart_info['total'] = $order_payment_info['total'];
            $order_cart_info['owner_data'] = array_replace( $order_cart_info['owner_data'], $tc_ticket_instances_after['owner_data'] );
            $order_cart_info['owner_data']['ticket_subtotal_post_meta'] = $cart_totals['ticket_subtotal_post_meta'];
            $order_cart_info['owner_data']['ticket_discount_post_meta'] = $cart_totals['ticket_discount_post_meta'];
            $order_cart_info['owner_data']['ticket_fee_post_meta'] = $cart_totals['ticket_fee_post_meta'];
            $order_cart_info['owner_data']['ticket_tax_post_meta'] = $cart_totals['ticket_tax_post_meta'];
            $order_cart_info['owner_data']['ticket_total_post_meta'] = $cart_totals['ticket_total_post_meta'];
            // Update Order Metas
            update_post_meta( $order_id, 'tc_cart_info', tickera_sanitize_array( $order_cart_info, false, true ) );
            update_post_meta( $order_id, 'tc_payment_info', tickera_sanitize_array( $order_payment_info ) );
            return $cart_totals;
        }

        /**
         * Collection of Ticket Type Instances
         *
         * @return bool|false|float|string
         */
        function tc_get_ticket_type_instances() {
            if ( current_user_can( 'manage_options' ) && isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tc_ajax_nonce' ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitice with (int).
                $ticket_instance_id = ( isset( $_POST['tc_ticket_instance_id'] ) ? (int) wp_unslash( $_POST['tc_ticket_instance_id'] ) : '' );
                // Action is not allowed on paid orders
                $order_id = wp_get_post_parent_id( $ticket_instance_id );
                if ( 'order_paid' == get_post_status( (int) $order_id ) ) {
                    wp_send_json( [
                        'error' => __( 'Action is not allowed on paid orders.', 'tickera-event-ticketing-system' ),
                    ] );
                }
                $args = array(
                    'posts_per_page' => -1,
                    'order'          => 'ASC',
                    'post_type'      => 'tc_tickets',
                    'post_status'    => 'publish',
                );
                // Filter by Seating Charts
                if ( metadata_exists( 'post', $ticket_instance_id, 'chart_id' ) ) {
                    /*
                     * Temporary Disabled
                     * $chart_id = get_post_meta($ticket_instance_id,'chart_id', true);
                     * $ticket_type_ids = get_post_meta($chart_id,'tc_ticket_types', true);
                     * $args['post__in'] = explode(',',$ticket_type_ids);
                     */
                    $response = array(
                        'error' => __( 'Seating chart update is currently not allowed.', 'tickera-event-ticketing-system' ),
                    );
                    wp_send_json( $response );
                } else {
                    /* Filter by Events */
                    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Must resolve the existing posts and meta.
                    $args['meta_key'] = 'event_name';
                    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Must resolve the existing posts and meta.
                    $args['meta_value'] = get_post_meta( $ticket_instance_id, 'event_id', true );
                }
                // Place the current ticket type at the very first line of the selection field
                $ticket_type_id = get_post_meta( $ticket_instance_id, 'ticket_type_id', true );
                $collection = [[
                    'id'   => (int) $ticket_type_id,
                    'text' => get_the_title( $ticket_type_id ),
                ]];
                foreach ( get_posts( $args ) as $key => $val ) {
                    if ( $val->ID != $ticket_type_id ) {
                        // Validate Ticket type availability
                        $ticket = new TC_Ticket($val->ID);
                        if ( !$ticket->is_sold_ticket_exceeded_limit_level() ) {
                            $collection[$key + 1]['id'] = $val->ID;
                            $collection[$key + 1]['text'] = $val->post_title;
                        }
                    }
                }
                wp_send_json( array_values( $collection ) );
            } else {
                wp_send_json( [
                    'error' => __( 'Invalid action. Nonce did not matched.', 'tickera-event-ticketing-system' ),
                ] );
            }
        }

        /**
         * Save Attendees Information
         */
        function save_attendee_info() {
            check_ajax_referer( 'tc_ajax_nonce', 'nonce' );
            if ( current_user_can( 'manage_options' ) && isset( $_POST['post_id'] ) && isset( $_POST['meta_name'] ) && isset( $_POST['meta_value'] ) ) {
                $post_id = (int) $_POST['post_id'];
                $meta_name = sanitize_text_field( wp_unslash( $_POST['meta_name'] ) );
                $meta_value = sanitize_text_field( wp_unslash( $_POST['meta_value'] ) );
                $order_id = (int) get_post( $post_id )->post_parent;
                $post_type = get_post_type( $order_id );
                // Retrieve Previous Ticket Type ID
                $previous_ticket = (int) get_post_meta( $post_id, 'ticket_type_id', true );
                // Check if Updated Ticket Type has stock
                $quantity_sold = tickera_get_tickets_count_sold( $meta_value );
                $ticket_quantity = ( 'tc_orders' == $post_type ? get_post_meta( $order_id, 'quantity_available', true ) : get_post_meta( $order_id, '_stock', true ) );
                $quantity_on_hand = (int) $ticket_quantity - (int) $quantity_sold;
                // Only when there are changes and has stocks
                if ( $previous_ticket != $meta_value && ($quantity_on_hand > 0 || empty( $ticket_quantity )) ) {
                    /*
                     * Update Ticket Type.
                     *
                     *
                     * Disable Recalculate Totals.
                     * $this->tc_recalculate_order_totals( $order_id );
                     */
                    update_post_meta( $post_id, $meta_name, sanitize_text_field( $meta_value ) );
                    tickera_do_action( 'tickera_after_attendee_info_updated', $post_id, $order_id );
                } elseif ( $quantity_on_hand <= 0 ) {
                    /*
                     * Convert to JS to display error messages
                     */
                    $message = "Unable to update ticket type. No quantity left.";
                    tickera_apply_filters( 'tickera_admin_notices', $message, 'notice-error' );
                }
            }
        }

        /**
         * Install actions such as installing pages when a button is clicked.
         */
        function install_actions() {
            // Install - Add pages button
            if ( isset( $_GET['install_tickera_pages'] ) && '' !== sanitize_text_field( wp_unslash( $_GET['install_tickera_pages'] ) ) ) {
                check_admin_referer( 'install_tickera_pages' );
                self::create_pages();
                // Settings redirect
                tickera_redirect( admin_url( 'edit.php?post_type=tc_events&page=tc_settings' ) );
            }
        }

        function create_pages() {
            $pages = tickera_apply_filters( 'tickera_create_pages', array(
                'cart'            => array(
                    'name'    => _x( 'tickets-cart', 'Page slug', 'tickera-event-ticketing-system' ),
                    'title'   => _x( 'Cart', 'Page title', 'tickera-event-ticketing-system' ),
                    'content' => '[' . tickera_apply_filters( 'tickera_cart_shortcode_tag', 'tc_cart' ) . ']',
                ),
                'payment'         => array(
                    'name'    => _x( 'tickets-payment', 'Page slug', 'tickera-event-ticketing-system' ),
                    'title'   => _x( 'Payment', 'Page title', 'tickera-event-ticketing-system' ),
                    'content' => '[' . tickera_apply_filters( 'tickera_payment_shortcode_tag', 'tc_payment' ) . ']',
                ),
                'confirmation'    => array(
                    'name'    => _x( 'tickets-order-confirmation', 'Page slug', 'tickera-event-ticketing-system' ),
                    'title'   => _x( 'Payment Confirmation', 'Page title', 'tickera-event-ticketing-system' ),
                    'content' => '[' . tickera_apply_filters( 'tickera_order_confirmation_shortcode_tag', 'tc_order_confirmation' ) . ']',
                ),
                'order'           => array(
                    'name'    => _x( 'tickets-order-details', 'Page slug', 'tickera-event-ticketing-system' ),
                    'title'   => _x( 'Order Details', 'Page title', 'tickera-event-ticketing-system' ),
                    'content' => '[' . tickera_apply_filters( 'tickera_order_details_shortcode_tag', 'tc_order_details' ) . ']',
                ),
                'process_payment' => array(
                    'name'    => _x( 'tickets-process-payment', 'Page slug', 'tickera-event-ticketing-system' ),
                    'title'   => _x( 'Process Payment', 'Page title', 'tickera-event-ticketing-system' ),
                    'content' => '[' . tickera_apply_filters( 'tickera_process_payment_shortcode_tag', 'tc_process_payment' ) . ']',
                ),
                'ipn'             => array(
                    'name'    => _x( 'tickets-ipn-payment', 'Page slug', 'tickera-event-ticketing-system' ),
                    'title'   => _x( 'IPN', 'Page title', 'tickera-event-ticketing-system' ),
                    'content' => '[' . tickera_apply_filters( 'tickera_ipn_shortcode_tag', 'tc_ipn' ) . ']',
                ),
            ) );
            $pages = tickera_sanitize_array( $pages, false, true );
            foreach ( $pages as $key => $page ) {
                tickera_create_page(
                    esc_sql( $page['name'] ),
                    'tickera_' . $key . '_page_id',
                    $page['title'],
                    $page['content'],
                    ''
                );
            }
            update_option( 'tickera_needs_pages', 0 );
            flush_rewrite_rules();
        }

        function add_notices() {
            if ( 1 == get_option( 'tickera_needs_pages', 1 ) && tickera_apply_filters( 'tickera_bridge_for_woocommerce_is_active', false ) == false ) {
                add_action( 'admin_notices', array($this, 'install_notice') );
            }
        }

        function install_notice() {
            global $tc;
            // If we have just installed, show a message with the install pages button
            if ( get_option( 'tickera_needs_pages', 1 ) == 1 ) {
                include 'includes/install-notice.php';
            }
        }

        /**
         * Generate downloadable tickets' url in frontend.
         *
         * Only allow ticket downloads to those valid order statuses.
         * Invalid download url will redirect the user back to empty order details page.
         */
        function generate_pdf_ticket_front() {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce is validated below.
            $nonce = ( isset( $_GET['nonce'] ) ? sanitize_key( wp_unslash( $_GET['nonce'] ) ) : '' );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Order key is validated below.
            $order_key = ( isset( $_GET['order_key'] ) ? sanitize_key( wp_unslash( $_GET['order_key'] ) ) : '' );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Ticket is validated below.
            $ticket = ( isset( $_GET['download_ticket'] ) ? (int) $_GET['download_ticket'] : '' );
            /**
             * Version_compare for backward compatibility
             * Considering those download url links sent via email prior to updating to 3.5.2.5
             * @since 3.5.2.6
             *
             * Adjusted backward compatibility version to 3.5.3.0
             * @since 3.5.2.9
             *
             * Removed version_compare for backward compatibility.
             * Added $disable_download_hash condition
             * @since 3.5.3.4
             */
            if ( !empty( $order_key ) && !empty( $ticket ) ) {
                $general_settings = get_option( 'tickera_general_setting', [] );
                $disable_download_hash = ( isset( $general_settings['disable_ticket_download_hash'] ) && 'yes' == $general_settings['disable_ticket_download_hash'] ? true : false );
                if ( !empty( $nonce ) && hash_equals( wp_hash( $ticket . $order_key ), $nonce ) || $disable_download_hash ) {
                    $order_id = wp_get_post_parent_id( $ticket );
                    if ( $order_id ) {
                        $tickera_general_settings = get_option( 'tickera_general_setting', false );
                        $post_author = get_post_field( 'post_author', $order_id );
                        // Require users to login first.
                        if ( isset( $tickera_general_settings['force_login'] ) && $tickera_general_settings['force_login'] == 'yes' && (!is_user_logged_in() || is_user_logged_in() && $post_author != get_current_user_id()) ) {
                            if ( !current_user_can( 'manage_options' ) ) {
                                $redirect_url = (( is_ssl() ? 'https' : 'http' )) . '://' . (( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' )) . (( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' ));
                                $tc_force_login_url = esc_url( tickera_apply_filters( 'tickera_force_login_download_url', wp_login_url( $redirect_url ), wp_login_url( $redirect_url ) ) );
                                tickera_redirect( wp_login_url( $tc_force_login_url ), false, false );
                                tickera_js_redirect( $tc_force_login_url, false );
                                exit;
                            }
                        }
                        $order = new TC_Order($order_id);
                        $order_status = tickera_apply_filters( 'tickera_order_details_post_status', $order->details->post_status, $order );
                        $order_date = strtotime( $order->details->post_date );
                        $order_modified = strtotime( $order->details->post_modified );
                        $tc_order_date = $order->details->tc_order_date;
                        $alt_paid_date = $order->details->_tc_paid_date;
                        $valid_order_statuses = tickera_apply_filters( 'tickera_validate_downloadable_ticket_order_status', ['order_paid'], $order );
                        if ( in_array( $order_status, $valid_order_statuses ) ) {
                            if ( $order_key == $order_date || $order_key == $order_modified || $order_key == $tc_order_date || $alt_paid_date == $order_key ) {
                                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                                $template_id = ( isset( $_GET['template_id'] ) ? (int) $_GET['template_id'] : false );
                                $templates = new TC_Ticket_Templates();
                                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                                $templates->generate_preview( (int) $_GET['download_ticket'], true, $template_id );
                            } else {
                                $order_details_page = $this->tc_order_status_url(
                                    '',
                                    '',
                                    '',
                                    false
                                );
                                tickera_redirect( $order_details_page, true );
                            }
                        }
                    }
                }
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
        }

        /**
         * Generate downloadable ticket pdf in Admin.
         */
        function generate_pdf_ticket() {
            // admin-ajax.php fires admin_init for signed-out visitors as well, so the preview needs
            // its own permission check: only a user who manages ticket templates may render one.
            if ( !current_user_can( 'manage_options' ) && !current_user_can( 'manage_ticket_templates_cap' ) ) {
                return;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin ticket template preview routing is read-only and permission-gated by the admin page.
            if ( isset( $_GET['action'] ) && 'preview' == sanitize_text_field( wp_unslash( $_GET['action'] ) ) && isset( $_GET['page'] ) && 'tc_ticket_templates' == sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Template preview ID is read from the admin preview request.
                if ( isset( $_GET['ID'] ) ) {
                    $templates = new TC_Ticket_Templates();
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Template preview ID is cast before generating the preview.
                    $templates->generate_preview( false, false, (int) $_GET['ID'] );
                }
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Template and ticket type IDs are read from the admin preview request.
                if ( isset( $_GET['template_id'] ) && isset( $_GET['ticket_type_id'] ) ) {
                    $templates = new TC_Ticket_Templates();
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Template and ticket type preview IDs are cast before generating the preview.
                    $templates->generate_preview(
                        false,
                        false,
                        (int) $_GET['template_id'],
                        (int) $_GET['ticket_type_id']
                    );
                }
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
        }

        function no_comments_template( $template ) {
            global $post;
            if ( 'virtual_page' == $post->post_type ) {
                $template = $this->plugin_dir . 'includes/templates/no-comments.php';
            }
            return $template;
        }

        function comments_open( $open, $post_id ) {
            $cart_page_id = get_option( 'tickera_cart_page_id', false );
            $payment_page_id = get_option( 'tickera_payment_page_id', false );
            $confirmation_page_id = get_option( 'tickera_confirmation_page_id', false );
            $order_page_id = get_option( 'tickera_order_page_id', false );
            $current_post = get_post( $post_id );
            if ( $current_post && ($current_post->post_type == 'virtual_page' || $post_id == $cart_page_id || $post_id == $payment_page_id || $post_id == $confirmation_page_id || $post_id == $order_page_id) ) {
                $open = false;
            }
            return $open;
        }

        /**
         * Redirect to Installation Wizard upon plugin activation.
         */
        function activation() {
            global $pagenow, $wp_rewrite;
            if ( 'plugins.php' == $pagenow && !is_network_admin() ) {
                // Add caps on plugin page so other plugins can hook and add their own caps if needed
                $this->add_default_posts_and_metas();
                $this->add_required_capabilities();
                $wp_rewrite->flush_rules();
                // Show wizard only to admins
                if ( current_user_can( 'manage_options' ) ) {
                    $url_parameters = [
                        'page' => 'tc-installation-wizard',
                    ];
                    $current_step = get_option( 'tickera_wizard_step' );
                    $mode = get_option( 'tickera_wizard_mode' );
                    if ( $mode ) {
                        $url_parameters['mode'] = $mode;
                    }
                    if ( $current_step ) {
                        $url_parameters['step'] = $current_step;
                    }
                    $step_url = add_query_arg( [$url_parameters], admin_url( 'index.php' ) );
                    if ( !in_array( $current_step, ['finish', 'skipped'] ) ) {
                        tickera_redirect( $step_url, true );
                    }
                }
            }
        }

        function add_required_capabilities() {
            $admin_role = get_role( 'administrator' );
            $admin_capabilities = array_keys( $this->admin_capabilities() );
            foreach ( $admin_capabilities as $cap ) {
                if ( !isset( $admin_role->capabilities[$cap] ) ) {
                    if ( $admin_role ) {
                        $admin_role->add_cap( $cap );
                    } else {
                        // Do nothing
                    }
                }
            }
            $staff_role = get_role( 'staff' );
            if ( $staff_role == null ) {
                // Keep the new role so its capabilities are added on this same request.
                $staff_role = add_role( 'staff', 'Staff' );
            }
            foreach ( $this->staff_capabilities() as $cap => $value ) {
                if ( $value == 1 ) {
                    if ( !isset( $staff_role->capabilities[$cap] ) ) {
                        if ( $staff_role ) {
                            $staff_role->add_cap( $cap );
                        } else {
                            // Do nothing
                        }
                    }
                }
            }
        }

        function add_default_posts_and_metas() {
            $post_type = 'tc_templates';
            $post_status = 'publish';
            $template_counts = wp_count_posts( $post_type );
            $template_count = ( isset( $template_counts->{$post_status} ) ? (int) $template_counts->{$post_status} : 0 );
            // Add Default Ticket Template.
            // Disabled by default: classic ("legacy") ticket templates are
            // deprecated in favour of the Ticket Designer (which seeds its own
            // default), and auto-recreating a classic template would otherwise
            // resurrect the legacy Ticket Templates menu. Re-enable via the
            // 'tickera_create_default_legacy_template' filter if ever needed.
            if ( 0 == $template_count && tickera_apply_filters( 'tickera_create_default_legacy_template', false ) ) {
                $post = tickera_apply_filters( 'tickera_template_post', [
                    'post_content' => '',
                    'post_status'  => 'publish',
                    'post_title'   => __( 'Default', 'tickera-event-ticketing-system' ),
                    'post_type'    => 'tc_templates',
                ] );
                $post_id = wp_insert_post( tickera_sanitize_array( $post ) );
                // Add post metas for the template
                if ( $post_id != 0 ) {
                    update_post_meta( $post_id, 'tc_event_logo_element_cell_alignment', 'left' );
                    update_post_meta( $post_id, 'tc_event_logo_element_top_padding', '0' );
                    update_post_meta( $post_id, 'tc_event_logo_element_bottom_padding', '3' );
                    update_post_meta( $post_id, 'tc_event_terms_element_font_size', '12' );
                    update_post_meta( $post_id, 'tc_event_terms_element_font_style', '' );
                    update_post_meta( $post_id, 'tc_event_terms_element_font_color', '#7a7a7a' );
                    update_post_meta( $post_id, 'tc_event_terms_element_cell_alignment', 'left' );
                    update_post_meta( $post_id, 'tc_event_terms_element_top_padding', '1' );
                    update_post_meta( $post_id, 'tc_event_terms_element_bottom_padding', '1' );
                    update_post_meta( $post_id, 'tc_ticket_qr_code_element_qr_code_size', '50' );
                    update_post_meta( $post_id, 'tc_ticket_qr_code_element_cell_alignment', 'center' );
                    update_post_meta( $post_id, 'tc_ticket_qr_code_element_top_padding', '1' );
                    update_post_meta( $post_id, 'tc_ticket_qr_code_element_bottom_padding', '1' );
                    update_post_meta( $post_id, 'tc_event_location_element_font_size', '16' );
                    update_post_meta( $post_id, 'tc_event_location_element_font_style', '' );
                    update_post_meta( $post_id, 'tc_event_location_element_font_color', '#000000' );
                    update_post_meta( $post_id, 'tc_event_location_element_cell_alignment', 'center' );
                    update_post_meta( $post_id, 'tc_event_location_element_top_padding', '0' );
                    update_post_meta( $post_id, 'tc_event_location_element_bottom_padd', '0' );
                    update_post_meta( $post_id, 'tc_ticket_type_element_font_size', '18' );
                    update_post_meta( $post_id, 'tc_ticket_type_element_font_style', 'B' );
                    update_post_meta( $post_id, 'tc_ticket_type_element_font_color', '#e54c2d' );
                    update_post_meta( $post_id, 'tc_ticket_type_element_cell_alignment', 'right' );
                    update_post_meta( $post_id, 'tc_ticket_type_element_top_padding', '1' );
                    update_post_meta( $post_id, 'tc_ticket_type_element_bottom_padding', '3' );
                    update_post_meta( $post_id, 'rows_1', 'tc_event_logo_element,tc_ticket_type_element' );
                    update_post_meta( $post_id, 'tc_event_date_time_element_font_size', '16' );
                    update_post_meta( $post_id, 'tc_event_date_time_element_font_style', '' );
                    update_post_meta( $post_id, 'tc_event_date_time_element_font_color', '#000000' );
                    update_post_meta( $post_id, 'tc_event_date_time_element_cell_alignment', 'center' );
                    update_post_meta( $post_id, 'tc_event_date_time_element_top_padding', '2' );
                    update_post_meta( $post_id, 'tc_event_date_time_element_bottom_padding', '0' );
                    update_post_meta( $post_id, 'rows_2', 'tc_event_name_element' );
                    update_post_meta( $post_id, 'tc_event_name_element_font_size', '60' );
                    update_post_meta( $post_id, 'tc_event_name_element_font_style', '' );
                    update_post_meta( $post_id, 'tc_event_name_element_font_color', '#000000' );
                    update_post_meta( $post_id, 'tc_event_name_element_cell_alignment', 'center' );
                    update_post_meta( $post_id, 'tc_event_name_element_top_padding', '0' );
                    update_post_meta( $post_id, 'tc_event_name_element_bottom_padding', '0' );
                    update_post_meta( $post_id, 'rows_3', 'tc_event_date_time_element' );
                    update_post_meta( $post_id, 'tc_ticket_owner_name_element_font_size', '20' );
                    update_post_meta( $post_id, 'tc_ticket_owner_name_element_font_color', '#e54c2d' );
                    update_post_meta( $post_id, 'tc_ticket_owner_name_element_cell_alignment', 'center' );
                    update_post_meta( $post_id, 'tc_ticket_owner_name_element_top_padding', '3' );
                    update_post_meta( $post_id, 'tc_ticket_owner_name_element_bottom_padding', '3' );
                    update_post_meta( $post_id, 'rows_4', 'tc_event_location_element' );
                    update_post_meta( $post_id, 'rows_5', 'tc_ticket_owner_name_element' );
                    update_post_meta( $post_id, 'rows_6', 'tc_ticket_description_element' );
                    update_post_meta( $post_id, 'rows_7', 'tc_ticket_qr_code_element' );
                    update_post_meta( $post_id, 'rows_8', 'tc_event_terms_element' );
                    update_post_meta( $post_id, 'rows_9', '' );
                    update_post_meta( $post_id, 'rows_10', '' );
                    update_post_meta( $post_id, 'rows_number', '10' );
                    update_post_meta( $post_id, 'document_font', 'helvetica' );
                    update_post_meta( $post_id, 'document_ticket_size', 'A4' );
                    update_post_meta( $post_id, 'document_ticket_orientation', 'P' );
                    update_post_meta( $post_id, 'document_ticket_top_margin', '10' );
                    update_post_meta( $post_id, 'document_ticket_right_margin', '10' );
                    update_post_meta( $post_id, 'document_ticket_left_margin', '10' );
                    update_post_meta( $post_id, 'document_ticket_background_image', '' );
                    update_post_meta( $post_id, 'tc_ticket_barcode_element_barcode_type', 'C128' );
                    update_post_meta( $post_id, 'tc_ticket_barcode_element_barcode_text_visibility', 'visible' );
                    update_post_meta( $post_id, 'tc_ticket_barcode_element_1d_barcode_size', '50' );
                    update_post_meta( $post_id, 'tc_ticket_barcode_element_font_size', '8' );
                    update_post_meta( $post_id, 'tc_ticket_barcode_element_cell_alignment', 'left' );
                    update_post_meta( $post_id, 'tc_ticket_barcode_element_top_padding', '0' );
                    update_post_meta( $post_id, 'tc_ticket_barcode_element_bottom_padding', '0' );
                    update_post_meta( $post_id, 'tc_ticket_description_element_font_size', '12' );
                    update_post_meta( $post_id, 'tc_ticket_description_element_font_style', '' );
                    update_post_meta( $post_id, 'tc_ticket_description_element_font_color', '#0a0a0a' );
                    update_post_meta( $post_id, 'tc_ticket_description_element_cell_alignment', 'left' );
                    update_post_meta( $post_id, 'tc_ticket_description_element_top_padding', '0' );
                    update_post_meta( $post_id, 'tc_ticket_description_element_bottom_padding', '2' );
                    update_post_meta( $post_id, 'tc_event_location_element_bottom_padding', '0' );
                    update_post_meta( $post_id, 'tc_ticket_owner_name_element_font_style', '' );
                }
            }
            // Add random default API Key
            $post_type = 'tc_api_keys';
            $post_status = 'publish';
            $api_key_counts = wp_count_posts( $post_type );
            $api_key_count = ( isset( $api_key_counts->{$post_status} ) ? (int) $api_key_counts->{$post_status} : 0 );
            if ( 0 == $api_key_count ) {
                $post = tickera_apply_filters( 'tickera_api_key_default_post', [
                    'post_content' => '',
                    'post_status'  => 'publish',
                    'post_title'   => __( 'Default', 'tickera-event-ticketing-system' ),
                    'post_type'    => 'tc_api_keys',
                ] );
                $post_id = wp_insert_post( tickera_sanitize_array( $post ) );
                // Add post metas for the API Key
                $api_keys = new TC_API_Keys();
                if ( $post_id != 0 ) {
                    update_post_meta( $post_id, 'event_name', 'all' );
                    update_post_meta( $post_id, 'api_key_name', 'Default - All Events' );
                    update_post_meta( $post_id, 'api_key', $api_keys->get_rand_api_key() );
                    update_post_meta( $post_id, 'api_username', '' );
                }
            }
        }

        function admin_permalink_message() {
            if ( current_user_can( 'manage_options' ) && !get_option( 'permalink_structure' ) ) {
                printf( '<div class="error"><p>%s</p></div>', wp_kses_post( sprintf(
                    /* translators: 1: opening strong tag, 2: plugin name, 3: closing strong tag, 4: opening permalink settings link, 5: closing link tag */
                    __( '%1$s%2$s%3$s is almost ready. You must %4$supdate your permalink structure%5$s to something other than the default for it to work.', 'tickera-event-ticketing-system' ),
                    '<strong>',
                    esc_html( $this->title ),
                    '</strong>',
                    '<a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">',
                    '</a>'
                ) ) );
            }
        }

        function is_wp_debug_enabled() {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG && (defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY) || defined( 'WP_DEBUG' ) && WP_DEBUG && !defined( 'WP_DEBUG_DISPLAY' ) ) {
                return true;
            } else {
                return false;
            }
        }

        function is_tc_debug_enabled() {
            return ( defined( 'TC_DEBUG' ) && TC_DEBUG ? true : false );
        }

        /**
         * Make sure that debug messages are not shown
         */
        function admin_debug_notices_message() {
            if ( current_user_can( 'manage_options' ) ) {
                if ( $this->is_tc_debug_enabled() || $this->is_wp_debug_enabled() ) {
                    echo wp_kses_post( '<div class="notice notice-warning"><p>' );
                    if ( $this->is_tc_debug_enabled() && $this->is_wp_debug_enabled() ) {
                        // Both are enabled
                        echo wp_kses_post( __( 'It is recommended to turn off both <strong>TC_DEBUG</strong> and <strong>WP_DEBUG</strong> on a production site.', 'tickera-event-ticketing-system' ) );
                        echo wp_kses_post( __( ' Remove <i><strong>define(\'TC_DEBUG\', true);</strong></i> line from wp-config.php file.', 'tickera-event-ticketing-system' ) );
                        echo wp_kses_post( __( ' Edit wp-config.php file and set the the WP_DEBUG value like this: <strong>define(\'WP_DEBUG\', false);</strong> or add additional line <strong><i>define( \'WP_DEBUG_DISPLAY\', false );</i></strong> to the wp-config.php', 'tickera-event-ticketing-system' ) );
                    } elseif ( $this->is_tc_debug_enabled() && !$this->is_wp_debug_enabled() ) {
                        //Only TC_DEBUG is enabled
                        echo wp_kses_post( __( 'It is recommended to turn off <strong>TC_DEBUG</strong> on a production site.', 'tickera-event-ticketing-system' ) );
                        echo wp_kses_post( __( ' Remove <i><strong>define(\'TC_DEBUG\', true);</strong></i> line from wp-config.php file.', 'tickera-event-ticketing-system' ) );
                    } elseif ( !$this->is_tc_debug_enabled() && $this->is_wp_debug_enabled() ) {
                        // Only WP_DEBUG is enabled
                        echo wp_kses_post( __( 'It is recommended to turn off <strong>WP_DEBUG</strong> on a production site.', 'tickera-event-ticketing-system' ) );
                        echo wp_kses_post( __( ' Edit wp-config.php file and set the the WP_DEBUG value like this: <strong>define(\'WP_DEBUG\', false);</strong> or add additional line <strong><i>define( \'WP_DEBUG_DISPLAY\', false );</i></strong> to the wp-config.php', 'tickera-event-ticketing-system' ) );
                    }
                    echo wp_kses_post( '</p></div>' );
                }
            }
        }

        /**
         * DEPRECATED, use tc_get_license_key function
         *
         * @return \type
         */
        function get_license_key() {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $license_key = ( defined( 'TC_LCK' ) && TC_LCK !== '' ? TC_LCK : (( isset( $tickera_general_settings['license_key'] ) && $tickera_general_settings['license_key'] !== '' ? $tickera_general_settings['license_key'] : '' )) );
            return $license_key;
        }

        function admin_capabilities() {
            $capabilities = array(
                'manage_events_cap'                      => 1,
                'manage_ticket_types_cap'                => 1,
                'manage_discount_codes_cap'              => 1,
                'manage_orders_cap'                      => 1,
                'manage_attendees_cap'                   => 1,
                'manage_ticket_templates_cap'            => 1,
                'delete_checkins_cap'                    => 1,
                'delete_attendees_cap'                   => 1,
                'manage_ticket_templates_cap'            => 1,
                'manage_settings_cap'                    => 1,
                'save_ticket_cap'                        => 1,
                'add_discount_cap'                       => 1,
                'publish_tc_events'                      => 1,
                'edit_tc_events'                         => 1,
                'edit_others_tc_events'                  => 1,
                'delete_tc_events'                       => 1,
                'delete_others_tc_events'                => 1,
                'read_private_tc_events'                 => 1,
                'edit_tc_event'                          => 1,
                'delete_tc_event'                        => 1,
                'read_tc_event'                          => 1,
                'edit_published_tc_events'               => 1,
                'edit_private_tc_events'                 => 1,
                'delete_private_tc_events'               => 1,
                'delete_published_tc_events'             => 1,
                'create_tc_events'                       => 1,
                'publish_tc_tickets'                     => 1,
                'edit_tc_tickets'                        => 1,
                'edit_tc_ticket'                         => 1,
                'edit_others_tc_tickets'                 => 1,
                'delete_tc_tickets'                      => 1,
                'delete_others_tc_tickets'               => 1,
                'read_private_tc_tickets'                => 1,
                'delete_tc_ticket'                       => 1,
                'read_tc_ticket'                         => 1,
                'edit_published_tc_tickets'              => 1,
                'edit_private_tc_tickets'                => 1,
                'delete_private_tc_tickets'              => 1,
                'delete_published_tc_tickets'            => 1,
                'create_tc_tickets'                      => 1,
                'edit_tc_tickets_instance'               => 1,
                'read_tc_tickets_instance'               => 1,
                'delete_tc_tickets_instance'             => 1,
                'create_tc_tickets_instances'            => 1,
                'edit_tc_tickets_instances'              => 1,
                'edit_others_posts_tc_tickets_instances' => 1,
                'publish_tc_tickets_instances'           => 1,
                'read_private_tc_tickets_instances'      => 1,
                'delete_tc_tickets_instances'            => 1,
                'delete_private_tc_tickets_instances'    => 1,
                'delete_published_tc_tickets_instances'  => 1,
                'delete_others_tc_tickets_instances'     => 1,
                'edit_private_tc_tickets_instances'      => 1,
                'edit_published_tc_tickets_instances'    => 1,
                'edit_tc_order'                          => 1,
                'read_tc_order'                          => 1,
                'delete_tc_order'                        => 1,
                'create_tc_orders'                       => 1,
                'edit_tc_orders'                         => 1,
                'edit_others_posts_tc_orders'            => 1,
                'publish_tc_orders'                      => 1,
                'read_private_tc_orders'                 => 1,
                'delete_tc_orders'                       => 1,
                'delete_private_tc_orders'               => 1,
                'delete_published_tc_orders'             => 1,
                'delete_others_tc_orders'                => 1,
                'edit_private_tc_orders'                 => 1,
                'edit_published_tc_orders'               => 1,
                'read'                                   => 1,
            );
            // The role can be missing (removed/renamed by a role editor plugin, or roles not loaded yet).
            $role = get_role( 'administrator' );
            $role_capabilities = ( $role ? (array) $role->capabilities : array() );
            return tickera_apply_filters( 'tickera_admin_capabilities', array_merge( $capabilities, $role_capabilities ) );
        }

        function staff_capabilities() {
            $capabilities = array(
                'manage_events_cap'                      => 1,
                'manage_ticket_types_cap'                => 0,
                'manage_discount_codes_cap'              => 0,
                'manage_orders_cap'                      => 0,
                'manage_attendees_cap'                   => 0,
                'manage_ticket_templates_cap'            => 0,
                'delete_checkins_cap'                    => 0,
                'delete_attendees_cap'                   => 0,
                'manage_ticket_templates_cap'            => 0,
                'manage_settings_cap'                    => 0,
                'save_ticket_cap'                        => 0,
                'add_discount_cap'                       => 0,
                'publish_tc_events'                      => 0,
                'edit_tc_events'                         => 1,
                'edit_others_tc_events'                  => 0,
                'delete_tc_events'                       => 0,
                'delete_others_tc_events'                => 0,
                'read_private_tc_events'                 => 0,
                'edit_tc_event'                          => 0,
                'delete_tc_event'                        => 0,
                'read_tc_event'                          => 0,
                'edit_published_tc_events'               => 0,
                'edit_private_tc_events'                 => 0,
                'delete_private_tc_events'               => 0,
                'delete_published_tc_events'             => 0,
                'create_tc_events'                       => 0,
                'publish_tc_tickets'                     => 0,
                'edit_tc_tickets'                        => 0,
                'edit_tc_ticket'                         => 0,
                'edit_others_tc_tickets'                 => 0,
                'delete_tc_tickets'                      => 0,
                'delete_others_tc_tickets'               => 0,
                'read_private_tc_tickets'                => 0,
                'delete_tc_ticket'                       => 0,
                'read_tc_ticket'                         => 0,
                'edit_published_tc_tickets'              => 0,
                'edit_private_tc_tickets'                => 0,
                'delete_private_tc_tickets'              => 0,
                'delete_published_tc_tickets'            => 0,
                'create_tc_tickets'                      => 0,
                'edit_tc_tickets_instance'               => 1,
                'read_tc_tickets_instance'               => 1,
                'delete_tc_tickets_instance'             => 0,
                'create_tc_tickets_instances'            => 1,
                'edit_tc_tickets_instances'              => 1,
                'edit_others_posts_tc_tickets_instances' => 1,
                'publish_tc_tickets_instances'           => 1,
                'read_private_tc_tickets_instances'      => 1,
                'delete_tc_tickets_instances'            => 0,
                'delete_private_tc_tickets_instances'    => 0,
                'delete_published_tc_tickets_instances'  => 0,
                'delete_others_tc_tickets_instances'     => 0,
                'edit_private_tc_tickets_instances'      => 1,
                'edit_published_tc_tickets_instances'    => 1,
                'edit_tc_order'                          => 0,
                'read_tc_order'                          => 0,
                'delete_tc_order'                        => 0,
                'create_tc_orders'                       => 0,
                'edit_tc_orders'                         => 0,
                'edit_others_posts_tc_orders'            => 0,
                'publish_tc_orders'                      => 0,
                'read_private_tc_orders'                 => 0,
                'delete_tc_orders'                       => 0,
                'delete_private_tc_orders'               => 0,
                'delete_published_tc_orders'             => 0,
                'delete_others_tc_orders'                => 0,
                'edit_private_tc_orders'                 => 0,
                'edit_published_tc_orders'               => 0,
                'edit_posts'                             => 1,
                'read'                                   => 1,
            );
            // The role can be missing (removed/renamed by a role editor plugin, or roles not loaded yet).
            $role = get_role( 'staff' );
            $role_capabilities = ( $role ? (array) $role->capabilities : array() );
            return tickera_apply_filters( 'tickera_staff_capabilities', array_merge( $capabilities, $role_capabilities ) );
        }

        /**
         * Adds plugin links to custom theme nav menus using wp_nav_menu()
         *
         * @param $sorted_menu_items
         * @param $args
         * @return mixed
         */
        function main_navigation_links( $sorted_menu_items, $args ) {
            if ( !is_admin() ) {
                $theme_location = 'primary';
                if ( !has_nav_menu( $theme_location ) ) {
                    $theme_locations = get_nav_menu_locations();
                    foreach ( (array) $theme_locations as $key => $location ) {
                        $theme_location = $key;
                        break;
                    }
                }
            }
            $count = count( $sorted_menu_items );
            if ( $args->theme_location == $theme_location ) {
                $new_links = array();
                $label = tickera_apply_filters( 'tickera_cart_page_link_title', __( 'Cart', 'tickera-event-ticketing-system' ) );
                // Create a nav_menu_item object
                $item = array(
                    'title'            => $label,
                    'menu_item_parent' => 0,
                    'ID'               => 'tc_cart',
                    'db_id'            => '',
                    'target'           => '',
                    'xfn'              => '',
                    'current'          => '',
                    'url'              => $this->get_cart_slug( true ),
                    'classes'          => array('menu-item'),
                );
                $new_links[] = (object) $item;
                // Add the new menu item to our array
                array_splice(
                    $sorted_menu_items,
                    $count + 1,
                    0,
                    $new_links
                );
            }
            return $sorted_menu_items;
        }

        function main_navigation_links_fallback( $current_menu ) {
            if ( !is_admin() ) {
                $cart_link = new \stdClass();
                $cart_link->title = tickera_apply_filters( 'tickera_cart_page_link_title', __( 'Cart', 'tickera-event-ticketing-system' ) );
                $cart_link->menu_item_parent = 0;
                $cart_link->ID = 'tc_cart';
                $cart_link->db_id = '';
                $cart_link->url = $this->get_cart_slug( true );
                if ( tickera_current_url() == $cart_link->url ) {
                    $cart_link->classes[] = 'current_page_item';
                }
                $main_sorted_menu_items[] = $cart_link;
                ?>
                <div class="menu">
                    <ul class='nav-menu'>
                        <?php 
                foreach ( $main_sorted_menu_items as $menu_item ) {
                    ?>
                            <li class='menu-item-<?php 
                    echo esc_attr( $menu_item->ID );
                    ?>'><a id="<?php 
                    echo esc_attr( $menu_item->ID );
                    ?>" href="<?php 
                    echo esc_url( $menu_item->url );
                    ?>"><?php 
                    echo esc_html( $menu_item->title );
                    ?></a>
                                <?php 
                    if ( $menu_item->db_id !== '' ) {
                        ?>
                                    <ul class="sub-menu dropdown-menu">
                                        <?php 
                        foreach ( $sub_sorted_menu_items as $menu_item ) {
                            ?>
                                            <li class='menu-item-<?php 
                            echo esc_attr( $menu_item->ID );
                            ?>'>
                                                <a id="<?php 
                            echo esc_attr( $menu_item->ID );
                            ?>" href="<?php 
                            echo esc_url( $menu_item->url );
                            ?>"><?php 
                            echo esc_html( $menu_item->title );
                            ?></a>
                                            </li>
                                        <?php 
                        }
                        ?>
                                    </ul>
                                <?php 
                    }
                    ?>
                            </li>
                        <?php 
                }
                ?>
                    </ul>
                </div>
            <?php 
            }
        }

        function checkin_api() {
            if ( get_option( 'tickera_version', false ) == false ) {
                global $wp_rewrite;
                $wp_rewrite->flush_rules();
                update_option( 'tickera_version', sanitize_text_field( $this->version ) );
                // Strictly-fresh install (no prior Tickera version stored): the
                // classic Ticket Templates UI starts hidden in favour of the
                // Ticket Designer. Existing sites default to 'visible' (see the
                // Ticket Designer module), so this never hides it from upgraders.
                add_option( 'tc_legacy_ticket_templates', 'hidden' );
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API requests are authenticated by API key/checksum, not a browser nonce.
            if ( isset( $_REQUEST['tickera'] ) && trim( sanitize_text_field( wp_unslash( $_REQUEST['tickera'] ) ) ) != '' && isset( $_REQUEST['api_key'] ) ) {
                //api is called
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public check-in API requests are authenticated by API key/checksum, not a browser nonce.
                $api_call = new TC_Checkin_API(sanitize_text_field( wp_unslash( $_REQUEST['api_key'] ) ), sanitize_text_field( wp_unslash( $_REQUEST['tickera'] ) ));
                exit;
            }
        }

        function sales_api() {
            $tc_prior_version = get_option( 'tickera_version', false );
            if ( $tc_prior_version == false || $tc_prior_version !== $this->version ) {
                global $wp_rewrite;
                $wp_rewrite->flush_rules();
                update_option( 'tickera_version', sanitize_text_field( $this->version ) );
                // Stamp the legacy-templates mode only on a strictly-fresh install
                // (no prior version). Upgrades fall through and default to 'visible'.
                if ( $tc_prior_version == false ) {
                    add_option( 'tc_legacy_ticket_templates', 'hidden' );
                }
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public sales API requests are authenticated by API key, not a browser nonce.
            if ( isset( $_REQUEST['tickera_sales'] ) && trim( sanitize_text_field( wp_unslash( $_REQUEST['tickera_sales'] ) ) ) != '' && isset( $_REQUEST['api_key'] ) ) {
                //api is called
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public sales API requests are authenticated by API key, not a browser nonce.
                $api_call = new TC_Sales_API(sanitize_text_field( wp_unslash( $_REQUEST['api_key'] ) ), sanitize_text_field( wp_unslash( $_REQUEST['tickera_sales'] ) ));
                exit;
            }
        }

        function generate_ticket_preview() {
            if ( (current_user_can( 'manage_options' ) || current_user_can( 'edit_tc_tickets_instances' )) && (isset( $_GET['tc_preview'] ) || isset( $_GET['tc_download'] )) ) {
                $templates = new TC_Ticket_Templates();
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Ticket instance ID is cast before generating the authorized preview.
                $ticket_instance_id = ( isset( $_GET['ticket_instance_id'] ) ? (int) $_GET['ticket_instance_id'] : false );
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview download and template parameters are read after capability checks.
                $templates->generate_preview( $ticket_instance_id, ( isset( $_GET['tc_download'] ) ? true : false ), ( isset( $_GET['template_id'] ) ? (int) $_GET['template_id'] : false ) );
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
        }

        function get_tax_value() {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            return ( isset( $tickera_general_settings['tax_rate'] ) && is_numeric( $tickera_general_settings['tax_rate'] ) ? (float) $tickera_general_settings['tax_rate'] : 0 );
        }

        /**
         * Get Store Currency
         *
         * @return string
         */
        function get_store_currency() {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            return ( isset( $tickera_general_settings['currencies'] ) ? $tickera_general_settings['currencies'] : 'USD' );
        }

        /**
         * Get currency
         *
         * @return mixed|void
         */
        function get_cart_currency() {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            return tickera_apply_filters( 'tickera_cart_currency', ( isset( $tickera_general_settings['currency_symbol'] ) && $tickera_general_settings['currency_symbol'] != '' ? $tickera_general_settings['currency_symbol'] : (( isset( $tickera_general_settings['currencies'] ) ? $tickera_general_settings['currencies'] : 'USD' )) ) );
        }

        /**
         * Get currency and set amount format in cart form
         * @param $amount
         * @return string
         */
        function get_cart_currency_and_format( $amount ) {
            // Only allows numbers and decimal point
            $amount = (float) preg_replace( '/[^0-9.]/', '', $amount );
            if ( empty( $amount ) || !is_numeric( $amount ) ) {
                $amount = 0;
            }
            $amount = tickera_apply_filters( 'tickera_cart_currency_amount', $amount );
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $int_decimals = ( (int) $amount == (float) $amount ? 0 : 2 );
            $decimals = (int) tickera_apply_filters( 'tickera_cart_amount_decimals', $int_decimals );
            $price_format = ( isset( $tickera_general_settings['price_format'] ) ? $tickera_general_settings['price_format'] : 'us' );
            $currency_position = ( isset( $tickera_general_settings['currency_position'] ) ? $tickera_general_settings['currency_position'] : 'pre_nospace' );
            if ( !tickera_apply_filters( 'tickera_round_cart_total_value', true ) ) {
                $amount = floor( $amount * 100 ) / 100;
            }
            switch ( $price_format ) {
                case 'us':
                    $price = number_format(
                        $amount,
                        $decimals,
                        $dec_point = ".",
                        $thousands_sep = ","
                    );
                    break;
                case 'eu':
                    $price = number_format(
                        $amount,
                        $decimals,
                        $dec_point = ",",
                        $thousands_sep = "."
                    );
                    break;
                case 'french_comma':
                    $price = number_format(
                        $amount,
                        $decimals,
                        $dec_point = ",",
                        $thousands_sep = " "
                    );
                    break;
                case 'french_dot':
                    $price = number_format(
                        $amount,
                        $decimals,
                        $dec_point = ".",
                        $thousands_sep = " "
                    );
                    break;
            }
            tickera_do_action( 'tickera_price_format_check' );
            switch ( $currency_position ) {
                case 'pre_space':
                    return $this->get_cart_currency() . ' ' . $price;
                    break;
                case 'pre_nospace':
                    return $this->get_cart_currency() . '' . $price;
                    break;
                case 'post_nospace':
                    return $price . '' . $this->get_cart_currency();
                    break;
                case 'post_space':
                    return $price . ' ' . $this->get_cart_currency();
                    break;
            }
            tickera_do_action( 'tickera_currency_position_check' );
        }

        function save_cart_post_data() {
            $cart_nonce = ( isset( $_POST['_wpnonce'] ) ? sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ) : '' );
            if ( !empty( $_POST ) && wp_verify_nonce( $cart_nonce, 'tickera_cart_page' ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Sanitized within tickera_sanitize_array().
                $post_data = tickera_sanitize_array( wp_unslash( $_POST ), true, true );
                $post_data = ( $post_data ? $post_data : [] );
                $buyer_data = [];
                $owner_data = [];
                $session = $this->session->get();
                $session['cart_info']['coupon_code'] = ( isset( $session['tc_discount_code'] ) ? sanitize_text_field( $session['tc_discount_code'] ) : '' );
                $session['cart_info']['total'] = ( isset( $session['discounted_total'] ) ? (float) $session['discounted_total'] : 0 );
                $session['cart_info']['currency'] = $this->get_cart_currency();
                foreach ( $post_data as $field => $value ) {
                    if ( preg_match( '/buyer_data_/', $field ) ) {
                        $buyer_data[str_replace( 'buyer_data_', '', $field )] = sanitize_text_field( $value );
                    } elseif ( preg_match( '/owner_data_/', $field ) ) {
                        $owner_data[str_replace( 'owner_data_', '', $field )] = ( is_array( $value ) ? tickera_sanitize_array( $value, false, true ) : sanitize_text_field( $value ) );
                    }
                }
                $session['cart_info']['buyer_data'] = $buyer_data;
                $session['cart_info']['owner_data'] = $owner_data;
                $this->session->set( 'cart_info', $session['cart_info'] );
                tickera_do_action( 'tickera_cart_post_data_check' );
            }
        }

        /**
         * Payment gateway form
         *
         * @param bool $echo
         * @return string
         */
        function cart_payment( $echo = false ) {
            global $blog_id, $tickera_gateway_active_plugins;
            $session_discounted_total = $this->session->get( 'discounted_total' );
            $session_cart_total = $this->session->get( 'tc_cart_total' );
            $cart_total = ( !is_null( $session_cart_total ) ? (float) $session_cart_total : 0 );
            $blog_id = ( is_multisite() ? $blog_id : 1 );
            $cart = $this->get_cart_cookie();
            $content = '<div class="tickera"><form id="tc_payment_form" method="post" action="' . sanitize_text_field( $this->get_process_payment_slug( true ) ) . '">';
            if ( 0 == $cart_total ) {
                $tickera_gateway_active_plugins = array();
                $free_orders = new Gateway\TC_Gateway_Free_Orders();
                $tickera_gateway_active_plugins[0] = $free_orders;
            }
            if ( !is_null( $session_discounted_total ) && !is_null( $session_cart_total ) && round( $session_discounted_total, 2 ) == round( $session_cart_total, 2 ) ) {
                /**
                 * No session error found. Continue the process.
                 * If discount total and cart total doesn't coincide, therefore a session error occured.
                 */
            } else {
                $this->session->set( 'tc_cart_errors', __( 'Sorry, something went wrong.', 'tickera-event-ticketing-system' ) );
            }
            $session_gateway_errors = $this->session->get( 'tc_gateway_error' );
            $session_cart_errors = $this->session->get( 'tc_cart_errors' );
            if ( $session_gateway_errors || $session_cart_errors ) {
                $content .= '<div class="tc_cart_errors"><ul>';
            }
            if ( is_array( $session_gateway_errors ) ) {
                $errors = array_filter( $session_gateway_errors );
                foreach ( $errors as $error ) {
                    $content .= '<li>' . wp_kses_post( $error ) . '</li>';
                }
            } elseif ( $session_gateway_errors ) {
                $content .= '<li>' . wp_kses_post( $session_gateway_errors ) . '</li>';
            }
            if ( is_array( $session_cart_errors ) ) {
                $errors = array_filter( $session_cart_errors );
                foreach ( $errors as $error ) {
                    $content .= '<li>' . wp_kses_post( $error ) . '</li>';
                }
            } elseif ( $session_cart_errors ) {
                $content .= sprintf( '<li>%s</li>', sprintf(
                    /* translators: 1: Session error message, 2: opening cart link tag, 3: closing link tag. */
                    __( '%1$s %2$sPlease try again%3$s.', 'tickera-event-ticketing-system' ),
                    wp_kses_post( $session_cart_errors ),
                    '<a href="' . esc_url( $this->get_cart_slug( true ) ) . '">',
                    '</a>'
                ) );
            }
            if ( $session_gateway_errors || $session_cart_errors ) {
                $content .= '</ul></div>';
            }
            $content .= $this->tc_checkout_payment_form( '', $cart );
            $content .= '</form></div>';
            if ( $echo ) {
                echo wp_kses( $content, wp_kses_allowed_html( 'tickera_payment_form' ) );
            } else {
                return $content;
            }
        }

        function active_payment_gateways() {
            global $tickera_gateway_active_plugins;
            return ( $tickera_gateway_active_plugins !== NULL ? count( $tickera_gateway_active_plugins ) : NULL );
        }

        /**
         * Render Payment Gateways Form
         *
         *
         * @param $content
         * @param $cart
         * @return string
         */
        function tc_checkout_payment_form( $content, $cart ) {
            global $tickera_gateway_plugins;
            $settings = get_option( 'tickera_settings' );
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $skip_payment_summary = ( isset( $tickera_general_settings['skip_payment_summary_page'] ) ? $tickera_general_settings['skip_payment_summary_page'] : 'no' );
            $session = $this->session->get();
            $cart_total = ( isset( $session['tc_cart_total'] ) ? (float) $session['tc_cart_total'] : null );
            $gateway_plugins = (array) $tickera_gateway_plugins;
            if ( is_null( $cart_total ) ) {
                $gateway_plugins = [];
            } elseif ( 0 == $cart_total ) {
                $gateway_plugins = ( isset( $gateway_plugins['free_orders'] ) ? [
                    'free_orders' => $gateway_plugins['free_orders'],
                ] : [] );
            } else {
                unset($gateway_plugins['free_orders']);
            }
            $active_gateways = ( isset( $settings['gateways']['active'] ) && is_array( $settings['gateways']['active'] ) ? $settings['gateways']['active'] : [] );
            $gateways_to_render = [];
            $skip_payment_screen = false;
            foreach ( $gateway_plugins as $code => $plugin ) {
                if ( $this->gateway_is_network_allowed( $code ) ) {
                    $class_name = $plugin[0];
                    $gateway_defaults = ( class_exists( $class_name ) ? get_class_vars( $class_name ) : [] );
                    $is_active = in_array( $code, $active_gateways, true ) || !empty( $gateway_defaults['permanently_active'] ) || !$active_gateways && !empty( $gateway_defaults['default_status'] );
                    // Do not initialize inactive gateways on the checkout page.
                    if ( !$is_active ) {
                        continue;
                    }
                    $gateway = new $class_name();
                    $plugin_name = ( $gateway->plugin_name == 'checkout' ? '2checkout' : $gateway->plugin_name );
                    $gateway_show_priority = ( isset( $settings['gateways'][$plugin_name]['gateway_show_priority'] ) && is_numeric( $settings['gateways'][$plugin_name]['gateway_show_priority'] ) ? $settings['gateways'][$plugin_name]['gateway_show_priority'] : '30' );
                    $visible = true;
                    if ( 'custom_offline_payments' == $plugin_name && in_array( $code, $active_gateways, true ) ) {
                        $show_gateway_to_specific_user_roles = ( isset( $settings['gateways']['custom_offline_payments']['user_roles_gateway'] ) ? (array) $settings['gateways']['custom_offline_payments']['user_roles_gateway'] : ['any'] );
                        if ( in_array( 'any', $show_gateway_to_specific_user_roles, true ) ) {
                            $visible = true;
                        } else {
                            $visible = false;
                            foreach ( $show_gateway_to_specific_user_roles as $role ) {
                                if ( in_array( $role, (array) wp_get_current_user()->roles, true ) ) {
                                    $visible = true;
                                    break;
                                }
                            }
                        }
                    }
                    if ( $visible ) {
                        $gateways_to_render[] = [
                            'gateway'       => $gateway,
                            'plugin_name'   => $plugin_name,
                            'show_priority' => $gateway_show_priority,
                        ];
                    }
                }
            }
            $active_gateways_num = count( $gateways_to_render );
            $current_payment_method = ( isset( $session['tc_payment_method'] ) ? sanitize_key( $session['tc_payment_method'] ) : '' );
            $available_payment_methods = array_map( static function ( $gateway_data ) {
                return $gateway_data['gateway']->plugin_name;
            }, $gateways_to_render );
            if ( !in_array( $current_payment_method, $available_payment_methods, true ) ) {
                $current_payment_method = ( isset( $available_payment_methods[0] ) ? $available_payment_methods[0] : '' );
            }
            foreach ( $gateways_to_render as $gateway_data ) {
                $gateway = $gateway_data['gateway'];
                $plugin_name = $gateway_data['plugin_name'];
                $gateway_show_priority = $gateway_data['show_priority'];
                $is_current_gateway = $current_payment_method === $gateway->plugin_name;
                $skip_payment_screen = $gateway->skip_payment_screen;
                $content .= '<div class="tickera tickera-payment-gateways' . (( $is_current_gateway ? ' active' : '' )) . '" data-gateway_show_priority="' . (int) $gateway_show_priority . '">' . '<div class="' . esc_attr( $gateway->plugin_name ) . ' plugin-title">' . '<label>';
                $content .= '<input type="radio" class="tc_choose_gateway' . (( 1 === $active_gateways_num ? ' tickera-hide-button' : '' )) . '" id="' . esc_attr( $gateway->plugin_name ) . '" name="tc_choose_gateway" value="' . esc_attr( $gateway->plugin_name ) . '" ' . checked( $is_current_gateway, true, false ) . '/>';
                $content .= $gateway->public_name . '<img src="' . esc_url( $gateway->method_img_url ) . '" class="tickera-payment-options" alt="' . esc_attr( $gateway->plugin_name ) . '" /></label>' . '</div>' . '<div class="tc_gateway_form" id="' . esc_attr( $gateway->plugin_name ) . '">';
                $content .= '<div class="inner-wrapper">';
                $content .= '<p class="tc_redirect_message">';
                $content .= tickera_apply_filters( 'tickera_redirect_gateway_message', sprintf( 
                    /* translators: %s: Gateway public name. */
                    __( 'Redirecting to %s payment page...', 'tickera-event-ticketing-system' ),
                    $gateway->public_name
                 ), $gateway->public_name );
                $content .= '</p>';
                $content .= $gateway->payment_form( $cart ) . '<div class="actions">';
                if ( 'free_orders' == $gateway->plugin_name ) {
                    $content .= '<input type="submit" name="tc_payment_submit" id="tc_payment_confirm" class="tickera-button tc_payment_confirm" value="' . esc_attr__( 'Continue &raquo;', 'tickera-event-ticketing-system' ) . '" />';
                } else {
                    $content .= '<input type="submit" name="tc_payment_submit" id="tc_payment_confirm" class="tickera-button tc_payment_confirm" data-tc-check-value="tc-check-' . esc_attr( $plugin_name ) . '" value="' . esc_attr__( 'Continue Checkout &raquo;', 'tickera-event-ticketing-system' ) . '" />';
                }
                $content .= '</div></div></div></div>';
            }
            if ( 1 == $active_gateways_num && 'yes' == $skip_payment_summary ) {
                if ( !$skip_payment_screen ) {
                    tickera_do_action( 'tickera_before_payment', $cart );
                }
            } else {
                tickera_do_action( 'tickera_before_payment', $cart );
            }
            /*
             * Stop the process if cart error exists.
             * Drop cart error from session. Errors session will be displayed in the cart page.
             */
            $session_cart_errors = $this->session->get( 'tc_cart_errors' );
            if ( $session_cart_errors ) {
                $this->session->drop( 'tc_cart_errors' );
                return;
            }
            $session_gateway_errors = $this->session->get( 'tc_gateway_error' );
            $session_discounted_total = $this->session->get( 'discounted_total' );
            $session_cart_total = $this->session->get( 'tc_cart_total' );
            // Validate total values
            if ( !is_null( $session_discounted_total ) && !is_null( $session_cart_total ) && round( $session_discounted_total, 2 ) == round( $session_cart_total, 2 ) ) {
                if ( 1 == $active_gateways_num && 'yes' == $skip_payment_summary ) {
                    if ( $skip_payment_screen ) {
                        ?>
                        <script>
                            jQuery( document ).ready( function( $ ) {
                                <?php 
                        global $tc;
                        if ( isset( $tc->checkout_error ) && true == $tc->checkout_error || $session_gateway_errors ) {
                            // Don't redirect, there is an error on the checkout.
                        } else {
                            /* Redirect, everything is OK */
                            ?>
                                    $( "#tc_payment_form" ).submit();
                                <?php 
                        }
                        ?>
                                $( '#tc_payment_confirm' ).css( 'display', 'none' );
                                $( '.tc_redirect_message' ).css( 'display', 'block' );
                            } );
                        </script>
                    <?php 
                    }
                }
                return $content;
            }
        }

        /**
         * Check for new TC Checkin API calls
         *
         * @param $wp
         * @throws \Exception
         */
        function action_parse_request( &$wp ) {
            if ( array_key_exists( 'tickera', $wp->query_vars ) ) {
                if ( isset( $wp->query_vars['tickera'] ) && $wp->query_vars['api_key'] ) {
                    $api_call = new TC_Checkin_API(sanitize_key( $wp->query_vars['api_key'] ), sanitize_text_field( $wp->query_vars['tickera'] ));
                    exit;
                }
            }
            // Show Cart page
            if ( array_key_exists( 'tickera_cart_page', $wp->query_vars ) ) {
                $vars = [];
                $theme_file = locate_template( ['page-cart.php'] );
                if ( $theme_file != '' ) {
                    require_once $theme_file;
                    exit;
                } else {
                    $page = new TC_Virtual_Page([
                        'slug'        => $wp->request,
                        'title'       => __( 'Cart', 'tickera-event-ticketing-system' ),
                        'content'     => $this->get_template_details( $this->plugin_dir . 'includes/templates/page-cart.php', $vars ),
                        'type'        => 'virtual_page',
                        'is_page'     => TRUE,
                        'is_singular' => TRUE,
                        'is_archive'  => FALSE,
                    ]);
                }
            }
            // Show Payment Methods page
            if ( array_key_exists( 'page_payment', $wp->query_vars ) ) {
                $vars = [];
                $theme_file = locate_template( ['page-payment.php'] );
                if ( $theme_file != '' ) {
                    require_once $theme_file;
                    exit;
                } else {
                    $page = new TC_Virtual_Page([
                        'slug'        => $wp->request,
                        'title'       => __( 'Payment', 'tickera-event-ticketing-system' ),
                        'content'     => $this->get_template_details( $this->plugin_dir . 'includes/templates/page-payment.php', $vars ),
                        'type'        => 'virtual_page',
                        'is_page'     => TRUE,
                        'is_singular' => TRUE,
                        'is_archive'  => FALSE,
                    ]);
                }
                global $tickera_gateway_plugins;
                $settings = get_option( 'tickera_settings' );
                // Redirect to https if force SSL is choosen
                $gateway_force_ssl = false;
                foreach ( (array) $tickera_gateway_plugins as $code => $plugin ) {
                    $gateway = ( is_array( $plugin ) ? new $plugin[0]() : new $plugin() );
                    if ( isset( $settings['gateways']['active'] ) ) {
                        if ( in_array( $code, $settings['gateways']['active'] ) || isset( $gateway->permanently_active ) && $gateway->permanently_active ) {
                            if ( $gateway->force_ssl ) {
                                $gateway_force_ssl = true;
                            }
                        }
                    } elseif ( isset( $gateway->permanently_active ) && $gateway->permanently_active ) {
                        if ( $gateway->force_ssl ) {
                            $gateway_force_ssl = true;
                        }
                    }
                }
                if ( !is_ssl() && $gateway_force_ssl ) {
                    tickera_redirect( 'https://' . (( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' )) . (( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' )) );
                }
            }
            // Process payment page
            if ( array_key_exists( 'page_process_payment', $wp->query_vars ) ) {
                $vars = [];
                $theme_file = locate_template( ['page-process-payment.php'] );
                if ( $theme_file != '' ) {
                    require_once $theme_file;
                    exit;
                } else {
                    $page = new TC_Virtual_Page([
                        'slug'        => $wp->request,
                        'title'       => __( 'Process Payment', 'tickera-event-ticketing-system' ),
                        'content'     => $this->get_template_details( $this->plugin_dir . 'includes/templates/page-process-payment.php', $vars ),
                        'type'        => 'virtual_page',
                        'is_page'     => TRUE,
                        'is_singular' => TRUE,
                        'is_archive'  => FALSE,
                    ]);
                }
            }
            // Order status page and ticket downloads
            if ( array_key_exists( 'page_order', $wp->query_vars ) && array_key_exists( 'tc_order_key', $wp->query_vars ) ) {
                $vars = [];
                $theme_file = locate_template( ['page-order.php'] );
                if ( $theme_file != '' ) {
                    require_once $theme_file;
                    exit;
                } else {
                    $page = new TC_Virtual_Page([
                        'slug'        => $wp->request,
                        'title'       => __( 'Order', 'tickera-event-ticketing-system' ),
                        'content'     => $this->get_template_details( $this->plugin_dir . 'includes/templates/page-order.php', $vars ),
                        'type'        => 'virtual_page',
                        'is_page'     => TRUE,
                        'is_singular' => TRUE,
                        'is_archive'  => FALSE,
                    ]);
                }
            }
            // Payment confirmation page
            if ( array_key_exists( 'page_confirmation', $wp->query_vars ) ) {
                $vars = [];
                $theme_file = locate_template( ['page-confirmation.php'] );
                if ( $theme_file != '' ) {
                    require_once $theme_file;
                    exit;
                } else {
                    $page = new TC_Virtual_Page([
                        'slug'        => $wp->request,
                        'title'       => __( 'Confirmation', 'tickera-event-ticketing-system' ),
                        'content'     => $this->get_template_details( $this->plugin_dir . 'includes/templates/page-confirmation.php', $vars ),
                        'type'        => 'virtual_page',
                        'is_page'     => TRUE,
                        'is_singular' => TRUE,
                        'is_archive'  => FALSE,
                    ]);
                }
            }
        }

        function get_template_details( $template, $args = array() ) {
            ob_start();
            extract( $args );
            require_once $template;
            return ob_get_clean();
        }

        function filter_query_vars( $query_vars ) {
            $query_vars[] = 'tickera_cart_page';
            $query_vars[] = 'page_payment';
            $query_vars[] = 'page_process_payment';
            $query_vars[] = 'page_confirmation';
            $query_vars[] = 'payment_gateway_return';
            $query_vars[] = 'page_order';
            $query_vars[] = 'tc_order';
            $query_vars[] = 'tc_order_return';
            $query_vars[] = 'tc_order_key';
            $query_vars[] = 'tickera';
            $query_vars[] = 'api_key';
            $query_vars[] = 'checksum';
            $query_vars[] = 'check_in';
            $query_vars[] = 'results_per_page';
            $query_vars[] = 'page_number';
            $query_vars[] = 'keyword';
            $query_vars[] = 'tickera_tickera';
            $query_vars[] = 'period';
            $query_vars[] = 'order_id';
            $query_vars[] = 'event_id';
            return $query_vars;
        }

        function add_rewrite_rules( $rules ) {
            $new_rules['^' . $this->get_payment_gateway_return_slug() . '/(.+)'] = 'index.php?page_id=-1&payment_gateway_return=$matches[1]';
            if ( !$this->get_payment_page() ) {
                $new_rules['^' . $this->get_payment_slug()] = 'index.php?page_id=-1&page_payment';
            }
            if ( !$this->get_confirmation_page() ) {
                $new_rules['^' . $this->get_confirmation_slug() . '/(.+)'] = 'index.php?page_id=-1&page_confirmation&tc_order_return=$matches[1]';
            } else {
                $page_id = get_option( 'tickera_confirmation_page_id', false );
                $page = get_post( $page_id, OBJECT );
                if ( $page ) {
                    $parent_page_id = wp_get_post_parent_id( $page_id );
                    $parent_page = get_post( $parent_page_id, OBJECT );
                    $page_slug = ( $parent_page ? $parent_page->post_name . '/' . $page->post_name : $page->post_name );
                    $new_rules['^' . $page_slug . '/(.+)'] = 'index.php?pagename=' . $page_slug . '&tc_order_return=$matches[1]';
                }
            }
            if ( !$this->get_order_page() ) {
                $new_rules['^' . $this->get_order_slug() . '/(.+)/(.+)'] = 'index.php?page_id=-1&page_order&tc_order=$matches[1]&tc_order_key=$matches[2]';
            } else {
                $page_id = get_option( 'tickera_order_page_id', false );
                $page = get_post( $page_id, OBJECT );
                if ( $page ) {
                    $parent_page_id = wp_get_post_parent_id( $page_id );
                    $parent_page = get_post( $parent_page_id, OBJECT );
                    $page_slug = ( $parent_page ? $parent_page->post_name . '/' . $page->post_name : $page->post_name );
                    $new_rules['^' . $page_slug . '/(.+)/(.+)'] = 'index.php?pagename=' . $page_slug . '&tc_order=$matches[1]&tc_order_key=$matches[2]';
                }
            }
            $new_rules['^' . $this->get_process_payment_slug()] = 'index.php?page_id=-1&page_process_payment';
            // Check-in API
            $new_rules['^tc-api/(.+)/translation'] = 'index.php?tickera=tickera_translation&api_key=$matches[1]';
            $new_rules['^tc-api/(.+)/check_credentials'] = 'index.php?tickera=tickera_check_credentials&api_key=$matches[1]';
            $new_rules['^tc-api/(.+)/event_essentials'] = 'index.php?tickera=tickera_event_essentials&api_key=$matches[1]';
            $new_rules['^tc-api/(.+)/ticket_checkins/(.+)'] = 'index.php?tickera=tickera_checkins&api_key=$matches[1]&checksum=$matches[2]';
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- API rewrite generation preserves an optional timestamp query parameter for API checksum validation.
            if ( isset( $_GET['timestamp'] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- API rewrite generation preserves an optional timestamp query parameter for API checksum validation.
                $new_rules['^tc-api/(.+)/check_in/(.+)'] = 'index.php?tickera=tickera_scan&api_key=$matches[1]&checksum=$matches[2]&timestamp=' . (int) $_GET['timestamp'];
            } else {
                $new_rules['^tc-api/(.+)/check_in/(.+)'] = 'index.php?tickera=tickera_scan&api_key=$matches[1]&checksum=$matches[2]';
            }
            $new_rules['^tc-api/(.+)/tickets_info/(.+)/(.+)/(.+)'] = 'index.php?tickera=tickera_tickets_info&api_key=$matches[1]&results_per_page=$matches[2]&page_number=$matches[3]&keyword=$matches[4]';
            $new_rules['^tc-api/(.+)/tickets_info/(.+)/(.+)'] = 'index.php?tickera=tickera_tickets_info&api_key=$matches[1]&results_per_page=$matches[2]&page_number=$matches[3]';
            $new_rules['^tc-api/(.+)/sales_check_credentials'] = 'index.php?tickera_sales=sales_check_credentials&api_key=$matches[1]';
            $new_rules['^tc-api/(.+)/sales_stats_general/(.+)/(.+)/(.+)'] = 'index.php?tickera_sales=sales_stats_general&api_key=$matches[1]&period=$matches[2]&results_per_page=$matches[3]&page_number=$matches[4]';
            $new_rules['^tc-api/(.+)/sales_stats_event/(.+)/(.+)/(.+)/(.+)'] = 'index.php?tickera_sales=sales_stats_event&api_key=$matches[1]&event_id=$matches[2]&period=$matches[3]&results_per_page=$matches[4]&page_number=$matches[5]';
            $new_rules['^tc-api/(.+)/sales_stats_order/(.+)'] = 'index.php?tickera_sales=sales_stats_order&api_key=$matches[1]&order_id=$matches[2]';
            return array_merge( $new_rules, $rules );
        }

        function get_cart_cookie() {
            $cart = [];
            $cookie_id = 'tc_cart_' . COOKIEHASH;
            if ( isset( $_COOKIE[$cookie_id] ) ) {
                $cart_obj = json_decode( stripslashes( sanitize_text_field( wp_unslash( $_COOKIE[$cookie_id] ) ) ), true );
                foreach ( $cart_obj as $ticket_id => $qty ) {
                    if ( $qty > 0 ) {
                        $cart[(int) $ticket_id] = (int) $qty;
                    } else {
                        unset($cart[(int) $ticket_id]);
                    }
                }
            } else {
                $cart = [];
            }
            return ( isset( $cart ) ? $cart : [] );
        }

        /**
         * Saves cart array to cookie
         *
         * @param $cart
         */
        function set_cart_cookie( $cart ) {
            ob_start();
            $cookie_id = 'tc_cart_' . COOKIEHASH;
            unset($_COOKIE[$cookie_id]);
            setcookie(
                $cookie_id,
                '',
                -1,
                '/'
            );
            // Set cookie
            $cart = array_map( 'absint', $cart );
            $expire = time() + tickera_apply_filters( 'tickera_cart_cookie_expiration', 172800 );
            // 72 hrs expiration by default
            setcookie(
                $cookie_id,
                json_encode( $cart ),
                $expire,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
            $_COOKIE[$cookie_id] = json_encode( $cart );
            ob_end_flush();
        }

        /**
         * Add ticket and quantity to cart.
         * If set to skip add to cart, it will simply recreate the add to cart button.
         */
        function add_to_cart() {
            if ( isset( $_POST['ticket_id'] ) && isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tickera_add_to_cart_ajax' ) ) {
                $ticket_id = (int) $_POST['ticket_id'];
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized with (int).
                $quantity = ( isset( $_POST['tc_qty'] ) && !empty( wp_unslash( $_POST['tc_qty'] ) ) ? (int) $_POST['tc_qty'] : 1 );
                $quantity_selector = ( isset( $_POST['tc_qty_selector'] ) ? (bool) $_POST['tc_qty_selector'] : false );
                $type = ( isset( $_POST['tc_type'] ) ? sanitize_text_field( wp_unslash( $_POST['tc_type'] ) ) : 'cart' );
                $method = ( isset( $_POST['tc_open_method'] ) ? sanitize_text_field( wp_unslash( $_POST['tc_open_method'] ) ) : 'regular' );
                $title = ( isset( $_POST['tc_title'] ) ? sanitize_text_field( wp_unslash( $_POST['tc_title'] ) ) : __( 'Add to Cart', 'tickera-event-ticketing-system' ) );
                $soldout_message = ( isset( $_POST['tc_soldout_message'] ) ? sanitize_text_field( wp_unslash( $_POST['tc_soldout_message'] ) ) : __( 'Tickets are sold out.', 'tickera-event-ticketing-system' ) );
                $skip_add_to_cart = ( isset( $_POST['tc_skip_add_to_cart'] ) ? (bool) $_POST['tc_skip_add_to_cart'] : false );
                $cart = [];
                if ( !$skip_add_to_cart ) {
                    $prev_cart = $this->get_cart_cookie();
                    foreach ( $prev_cart as $id => $qty ) {
                        $cart[$id] = (int) $qty;
                    }
                    $cart[$ticket_id] = ( isset( $cart[$ticket_id] ) ? (int) $cart[$ticket_id] + $quantity : $quantity );
                    $this->set_cart_cookie( $cart );
                }
                tickera_do_action(
                    'tickera_track_added_to_cart',
                    $ticket_id,
                    $quantity,
                    $cart
                );
                if ( ob_get_length() > 0 ) {
                    ob_end_clean();
                }
                ob_start();
                echo wp_kses( TC_Shortcodes::render_ticket_cart_button( [
                    'id'              => $ticket_id,
                    'type'            => $type,
                    'open_method'     => $method,
                    'title'           => $title,
                    'soldout_message' => $soldout_message,
                    'quantity'        => $quantity_selector,
                ] ), wp_kses_allowed_html( 'tickera_add_to_cart' ) );
                ob_end_flush();
                exit;
            }
        }

        function update_cart_widget() {
            if ( isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tc_ajax_nonce' ) ) {
                $cart_contents = $this->get_cart_cookie();
                if ( !empty( $cart_contents ) ) {
                    tickera_do_action( 'tickera_cart_before_ul', $cart_contents );
                    ?>
                    <ul class='tc_cart_ul'>
                        <?php 
                    foreach ( $cart_contents as $ticket_type => $ordered_count ) {
                        ?>
                            <?php 
                        $ticket = new TC_Ticket($ticket_type);
                        ?>
                            <li id='tc_ticket_type_<?php 
                        echo esc_attr( (int) $ticket_type );
                        ?>'>
                                <?php 
                        echo wp_kses_post( tickera_apply_filters(
                            'tickera_cart_widget_item',
                            $ordered_count . ' x ' . $ticket->details->post_title . ' (' . apply_filters( 'tickera_cart_currency_and_format', tickera_get_ticket_price( $ticket->details->ID ) * $ordered_count ) . ')',
                            $ordered_count,
                            $ticket->details->post_title,
                            tickera_get_ticket_price( $ticket->details->ID )
                        ) );
                        ?>
                            </li>
                        <?php 
                    }
                    ?>
                    </ul>
                    <?php 
                    tickera_do_action( 'tickera_cart_after_ul', $cart_contents );
                    ?>
                <?php 
                } else {
                    ?>
                    <?php 
                    tickera_do_action( 'tickera_cart_before_empty' );
                    ?>
                    <span class='tc_empty_cart'><?php 
                    esc_html_e( 'The cart is empty', 'tickera-event-ticketing-system' );
                    ?></span>
                    <?php 
                    tickera_do_action( 'tickera_cart_after_empty' );
                    ?>
                <?php 
                }
                exit;
            }
        }

        /**
         * Update Cart Contents
         * This includes discount code, empty cart and proceed checkout
         *
         * @global array $required_fields_error_count  Error Codes
         *
         * Error Code 100: Required tickets' minimum quantity per order.
         * Error Code 101: Required tickets' maximums quantity per order.
         * Error Code 102: Not enough ticket quantity left.
         * Error Code 103: No item quantity added in cart.
         * Error Code 104: Maximum number of ticket purchases has been reached.
         * Error Code 105: Ticket is not saleable.
         */
        function update_cart() {
            global $tickera_cart_errors, $tickera_cart_error_number, $tickera_cart_tickets_error_codes;
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification is performed only when an actual cart action is detected. Otherwise, the method exits without processing.
            $cart_action = ( $_POST && isset( $_POST['cart_action'] ) ? sanitize_key( $_POST['cart_action'] ) : '' );
            $valid_cart_actions = [
                'empty_cart',
                'update_cart',
                'apply_coupon',
                'proceed_to_checkout'
            ];
            // Bail out before touching the Tickera session so ordinary requests (e.g. a cacheable homepage load with no cart action)
            if ( !$cart_action || !in_array( $cart_action, $valid_cart_actions, true ) ) {
                return;
            }
            ob_start();
            $session = $this->session->get();
            $tickera_cart_error_number = 0;
            $required_fields_error_count = 0;
            $cart_nonce = ( isset( $_POST['_wpnonce'] ) ? sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ) : '' );
            if ( !wp_verify_nonce( $cart_nonce, 'tickera_cart_page' ) ) {
                wp_die( esc_html__( 'Invalid cart request.', 'tickera-event-ticketing-system' ), 403 );
            }
            $cart = [];
            $updated_cart_contents = [];
            $tickera_cart_errors .= '<ul>';
            if ( in_array( $cart_action, ['proceed_to_checkout', 'update_cart'] ) ) {
                $qty_count_per_event = [];
                $ticket_cart_ids = ( isset( $_POST['ticket_cart_id'] ) ? (array) map_deep( wp_unslash( $_POST['ticket_cart_id'] ), 'absint' ) : [] );
                $ticket_cart_quantities = ( isset( $_POST['ticket_quantity'] ) ? (array) map_deep( wp_unslash( $_POST['ticket_quantity'] ), 'absint' ) : [] );
                // Restructure POST data for tickets_cart_ids
                foreach ( $ticket_cart_ids as $key => $ticket_type_id ) {
                    $updated_cart_contents[(int) $ticket_type_id] = ( isset( $ticket_cart_quantities[$key] ) ? (int) $ticket_cart_quantities[$key] : 0 );
                }
                foreach ( $updated_cart_contents as $ticket_type_id => $qty_count ) {
                    $ticket = new TC_Ticket($ticket_type_id);
                    if ( $qty_count <= 0 ) {
                        /**
                         * Remove cart item if quantity is zero
                         */
                        unset($cart[$ticket_type_id]);
                        $tickera_cart_tickets_error_codes[$ticket_type_id]['errors'][] = 103;
                    } elseif ( !TC_Ticket::is_sales_available( $ticket_type_id ) ) {
                        /**
                         * Mark the item as sold out if not saleable.
                         *
                         * Triggered by:
                         * 1. Ticket Quantity
                         * 2. Ticket Sales Availibality
                         */
                        $tickera_cart_errors .= '<li>';
                        $tickera_cart_errors .= sprintf( 
                            /* translators: %s: Ticket type name */
                            __( '"%s" tickets are sold out', 'tickera-event-ticketing-system' ),
                            ( isset( $ticket->details->post_title ) ? $ticket->details->post_title : '#' . $ticket_type_id )
                         );
                        $tickera_cart_errors .= '</li>';
                        $tickera_cart_tickets_error_codes[$ticket_type_id]['errors'][] = 105;
                        $tickera_cart_error_number++;
                    } else {
                        $event_id = get_post_meta( $ticket_type_id, 'event_name', true );
                        $event_metas = get_post_meta( $event_id );
                        $limit_on_event_level = ( isset( $event_metas['limit_level'] ) && $event_metas['limit_level'][0] ? true : false );
                        if ( $limit_on_event_level ) {
                            /**
                             * Ticket quantity limitation: Per event
                             * Retrieve the remaining quantity of an event
                             */
                            // Count all committed ticket quantity of an event
                            $qty_count_per_event[$event_id] = @$qty_count_per_event[$event_id] + $qty_count;
                            $limit_level_value = '';
                            // Unlimited as default
                            if ( isset( $event_metas['limit_level_value'] ) && '' != $event_metas['limit_level_value'][0] ) {
                                $limit_level_value = (int) $event_metas['limit_level_value'][0];
                            }
                            $event_ticket_sold_count = tickera_get_event_tickets_count_sold( $event_id );
                            $quantity_left = ( '' === $limit_level_value ? 99999 : (int) $limit_level_value - (int) $event_ticket_sold_count );
                            // Retrieve the remaining available quantity of an event
                            if ( $qty_count_per_event[$event_id] >= $quantity_left ) {
                                $quantity_left = $qty_count - ($qty_count_per_event[$event_id] - $quantity_left);
                            }
                        } else {
                            /**
                             * Ticket quantity limitation: Per ticket type (Default)
                             * Retrieve the remaining quantity of a ticket
                             */
                            $quantity_left = $ticket->get_tickets_quantity_left();
                        }
                        // Oversold stock or a used-up event limit goes negative, which update_cart_cookie() would turn positive.
                        $quantity_left = max( 0, (int) $quantity_left );
                        if ( $quantity_left >= $qty_count ) {
                            $cart[$ticket_type_id] = (int) $qty_count;
                            /**
                             * Cart item doesn't meet the minimum qty per order,
                             * assign minimum value as quantity
                             */
                            if ( $ticket->details->min_tickets_per_order && $qty_count < $ticket->details->min_tickets_per_order ) {
                                $tickera_cart_errors .= '<li>';
                                $tickera_cart_errors .= sprintf( 
                                    /* translators: 1: Ticket type name 2: A minimum number of tickets per order. */
                                    __( 'Minimum order quantity for "%1$s" is %2$s', 'tickera-event-ticketing-system' ),
                                    $ticket->details->post_title,
                                    $ticket->details->min_tickets_per_order
                                 );
                                $tickera_cart_errors .= '</li>';
                                $tickera_cart_tickets_error_codes[$ticket_type_id]['errors'][] = 100;
                                $tickera_cart_error_number++;
                            }
                            /**
                             * Cart item doesn't meet the maximum qty per order,
                             * assign maximum value as quantity
                             */
                            // Limit to 500 to avoid overload
                            $default_qty_limit = tickera_apply_filters( 'tickera_cart_quantity_default_limit', 500 );
                            if ( !$ticket->details->max_tickets_per_order && $qty_count > $default_qty_limit ) {
                                $max_tickets_per_order = $default_qty_limit;
                            } elseif ( $ticket->details->max_tickets_per_order && $qty_count > $ticket->details->max_tickets_per_order ) {
                                $max_tickets_per_order = $ticket->details->max_tickets_per_order;
                            } else {
                                $max_tickets_per_order = 0;
                            }
                            if ( $max_tickets_per_order ) {
                                $cart[$ticket_type_id] = (int) $max_tickets_per_order;
                                $tickera_cart_errors .= '<li>';
                                $tickera_cart_errors .= sprintf( 
                                    /* translators: 1: Ticket type name 2: A maximum number of tickets per order */
                                    __( 'Maximum order quantity for "%1$s" is %2$s', 'tickera-event-ticketing-system' ),
                                    $ticket->details->post_title,
                                    $max_tickets_per_order
                                 );
                                $tickera_cart_errors .= '</li>';
                                $tickera_cart_tickets_error_codes[$ticket_type_id]['errors'][] = 101;
                                $tickera_cart_error_number++;
                            }
                        } else {
                            if ( $quantity_left > 0 ) {
                                $tickera_cart_errors .= '<li>';
                                $tickera_cart_errors .= sprintf(
                                    /* translators: 1: A number of quantity left 2: Ticket type name 3: Singular or plural form of a string "ticket". */
                                    __( 'Only %1$s "%2$s" %3$s left', 'tickera-event-ticketing-system' ),
                                    $quantity_left,
                                    $ticket->details->post_title,
                                    ( $quantity_left > 1 ? __( 'tickets', 'tickera-event-ticketing-system' ) : __( 'ticket', 'tickera-event-ticketing-system' ) )
                                );
                                $tickera_cart_errors .= '</li>';
                            } else {
                                $tickera_cart_errors .= '<li>';
                                $tickera_cart_errors .= sprintf( 
                                    /* translators: %s: Ticket type name. */
                                    __( '"%s" tickets are sold out', 'tickera-event-ticketing-system' ),
                                    $ticket->details->post_title
                                 );
                                $tickera_cart_errors .= '</li>';
                            }
                            $cart[$ticket_type_id] = (int) $quantity_left;
                            $tickera_cart_tickets_error_codes[$ticket_type_id]['errors'][] = 102;
                            $tickera_cart_error_number++;
                        }
                    }
                    // Limit user purchases when Force Login is active
                    $tickera_general_settings = get_option( 'tickera_general_setting', false );
                    $force_login = ( isset( $tickera_general_settings['force_login'] ) ? $tickera_general_settings['force_login'] : 'no' );
                    $user_purchased_count = tickera_get_tickets_user_purchased_count( get_current_user_id(), $ticket_type_id );
                    if ( 'yes' == $force_login && isset( $ticket->details->max_tickets_per_user ) && $ticket->details->max_tickets_per_user && $user_purchased_count + $qty_count > $ticket->details->max_tickets_per_user ) {
                        $tickera_cart_errors .= '<li>';
                        $tickera_cart_errors .= sprintf( 
                            /* translators: %s: Ticket type name. */
                            __( '"%s" You have reached the maximum number of purchases of this ticket', 'tickera-event-ticketing-system' ),
                            $ticket->details->post_title
                         );
                        $tickera_cart_errors .= '</li>';
                        $tickera_cart_tickets_error_codes[$ticket_type_id]['errors'][] = 104;
                        $tickera_cart_error_number++;
                    }
                    $tickera_cart_errors = tickera_apply_filters( 'tickera_add_cart_errors', $tickera_cart_errors, $ticket );
                }
                $tickera_cart_error_number = tickera_apply_filters( 'tickera_cart_error_number', $tickera_cart_error_number );
                $this->update_cart_cookie( $cart );
                $tickera_discount = new TC_Discounts();
                /**
                 * @var float $total value is not necessary in the following discount process.
                 * @var string $session_discount_code pass to param to calculate discounted_total correctly.
                 */
                $session_discount_code = ( isset( $session['tc_discount_code'] ) ? sanitize_text_field( $session['tc_discount_code'] ) : '' );
                // The buyer emptied the discount code field: the code no longer applies to the cart.
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart form, same as the rest of this handler.
                if ( $session_discount_code && isset( $_POST['coupon_code'] ) && '' === trim( sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) ) ) {
                    $tickera_discount->unset_discount();
                    $session_discount_code = '';
                }
                $tickera_discount->discounted_cart_total( false, $session_discount_code );
                if ( empty( $cart ) ) {
                    $this->remove_order_session_data( false );
                }
            } elseif ( 'empty_cart' == $cart_action ) {
                $this->remove_order_session_data( false );
            } elseif ( 'apply_coupon' == $cart_action ) {
                ( new TC_Discounts() )->discounted_cart_total();
            }
            /*
             * Additional validation when proceeding to checkout.
             * Make sure all default fields have been filled in.
             */
            if ( 'proceed_to_checkout' == $cart_action ) {
                // Array of required field names
                $required_fields = ( isset( $_POST['tc_cart_required'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['tc_cart_required'] ) ) : [] );
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Sanitized within tickera_sanitize_array().
                $post_data = tickera_sanitize_array( wp_unslash( $_POST ), false, true );
                $post_data = ( $post_data ? $post_data : [] );
                // Loop through the required list, not the submitted data, so a field left out of the request counts as empty.
                foreach ( $required_fields as $required_field ) {
                    if ( !isset( $post_data[$required_field] ) || $this->is_cart_field_value_empty( $post_data[$required_field] ) ) {
                        $required_fields_error_count++;
                    }
                }
                if ( $required_fields_error_count > 0 ) {
                    $tickera_cart_errors .= '<li>' . esc_html__( 'All fields marked with * are required.', 'tickera-event-ticketing-system' ) . '</li>';
                }
                tickera_do_action( 'tickera_cart_before_error_pass_check', $tickera_cart_error_number, $tickera_cart_errors );
                if ( $tickera_cart_error_number == 0 && $required_fields_error_count == 0 && array_filter( $cart ) ) {
                    $this->save_cart_post_data();
                    tickera_do_action( 'tickera_cart_passed_successfully' );
                    // Redirect to payment page
                    if ( tickera_apply_filters( 'tickera_can_redirect_to_payment_page', true ) ) {
                        tickera_redirect( $this->get_payment_slug( true ) );
                    }
                }
            }
            $tickera_cart_errors .= '</ul>';
            $cart_errors = ( isset( $session['tc_cart_errors'] ) ? $session['tc_cart_errors'] : '' );
            $cart_errors .= $tickera_cart_errors;
            if ( !in_array( $cart_errors, ['<ul></ul>', '', null] ) ) {
                $this->session->set( 'tc_cart_errors', $cart_errors );
            }
            // Redirect to cart page
            if ( in_array( $cart_action, ['empty_cart', 'apply_coupon', 'update_cart'] ) || $tickera_cart_error_number || $required_fields_error_count || !array_filter( $cart ) ) {
                tickera_redirect( $this->get_cart_slug( true ) );
            }
        }

        /**
         * Check whether a submitted cart field is empty.
         * Array values (e.g. owner fields) count as empty if any nested value is empty.
         * Cart fields are at most two levels deep, so anything deeper is treated as invalid.
         *
         * @param mixed $value
         * @param int $depth
         * @return bool
         */
        private function is_cart_field_value_empty( $value, $depth = 0 ) {
            if ( !is_array( $value ) ) {
                return '' === trim( (string) $value );
            }
            if ( $depth >= 2 ) {
                return true;
            }
            foreach ( $value as $nested_value ) {
                if ( $this->is_cart_field_value_empty( $nested_value, $depth + 1 ) ) {
                    return true;
                }
            }
            return empty( $value );
        }

        /**
         * Collect and Return Error Notices
         *
         * @param $errors
         * @return string
         */
        function tc_cart_errors( $errors ) {
            global $tickera_cart_errors;
            $errors = $errors . $tickera_cart_errors;
            return $errors;
        }

        /**
         * Generate Unique String.
         * Use to generate Order Id
         *
         * @return false|string
         */
        function create_unique_id() {
            $data = '';
            $uid = uniqid( "", true );
            $data .= ( isset( $_SERVER['REQUEST_TIME'] ) ? (int) $_SERVER['REQUEST_TIME'] : wp_rand( 1, 999 ) );
            $data .= ( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : wp_rand( 1, 999 ) );
            $data .= ( isset( $_SERVER['LOCAL_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['LOCAL_ADDR'] ) ) : wp_rand( 1, 999 ) );
            $data .= ( isset( $_SERVER['LOCAL_PORT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['LOCAL_PORT'] ) ) : wp_rand( 1, 999 ) );
            $data .= ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : wp_rand( 1, 999 ) );
            $data .= ( isset( $_SERVER['REMOTE_PORT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_PORT'] ) ) : wp_rand( 1, 999 ) );
            $tuid = substr( strtoupper( hash( 'ripemd128', $uid . md5( $data ) ) ), 0, tickera_apply_filters( 'tickera_unique_id_length', 10 ) );
            if ( tickera_apply_filters( 'tickera_use_only_digit_order_number', false ) == true ) {
                $tuid_array = tickera_unistr_to_ords( $tuid );
                $tuid = '';
                foreach ( $tuid_array as $tuid_array_key => $val ) {
                    $tuid .= $val;
                }
            }
            return $tuid;
        }

        function maybe_skip_confirmation_screen( $gateway_class, $order ) {
            $settings = get_option( 'tickera_settings' );
            $skip_confirmation_screen = ( isset( $settings['gateways'][$gateway_class->plugin_name]['skip_confirmation_page'] ) ? $settings['gateways'][$gateway_class->plugin_name]['skip_confirmation_page'] : 'no' );
            $skip_confirmation_screen = ( isset( $gateway_class->skip_confirmation_page ) && $gateway_class->skip_confirmation_page ? true : $skip_confirmation_screen );
            // Fallback to JS redirection if headers are already sent
            if ( 'yes' == $skip_confirmation_screen ) {
                ?>
                <script type="text/javascript">
                    jQuery( document ).ready( function( $ ) {
                        jQuery( 'body' ).hide();
                    } );
                    window.location = "<?php 
                echo esc_url( $this->tc_order_status_url(
                    $order,
                    $order->details->tc_order_date,
                    '',
                    false
                ) );
                ?>";
                </script>
                <?php 
                tickera_redirect( $this->tc_order_status_url(
                    $order,
                    $order->details->tc_order_date,
                    '',
                    false
                ) );
            }
        }

        /**
         * Get order details page url.
         *
         * @param string $order
         * @param string $order_key
         * @param string $link_title
         * @param bool $link
         * @return string
         */
        function tc_order_status_url(
            $order = '',
            $order_key = '',
            $link_title = '',
            $link = true
        ) {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $use_order_details_pretty_links = ( isset( $tickera_general_settings['use_order_details_pretty_links'] ) ? $tickera_general_settings['use_order_details_pretty_links'] : 'yes' );
            if ( is_object( $order ) ) {
                $order_title = $order->details->post_title;
                $order_key = ( $order_key ? $order_key : $order->details->tc_order_date );
            }
            $order_details_arg = [];
            if ( isset( $order_title ) && $order_title ) {
                $order_details_arg['tc_order'] = $order_title;
            }
            if ( $order_key ) {
                $order_details_arg['tc_order_key'] = $order_key;
            }
            if ( 'no' == $use_order_details_pretty_links ) {
                $order_details_url = add_query_arg( $order_details_arg, trailingslashit( $this->get_order_slug( true ) ) );
            } else {
                $order_details_url = trailingslashit( $this->get_order_slug( true ) );
                $order_details_url .= ( isset( $order_title ) && $order_title ? $order_title . '/' : '' );
                $order_details_url .= ( $order_key ? $order_key : '' );
            }
            return ( $link ? '<a href="' . esc_url( $order_details_url ) . '">' . $link_title . '</a>' : $order_details_url );
        }

        /**
         * Generate content for order confirmation
         *
         * @param $content
         * @param $order
         * @return string
         */
        function tc_order_confirmation_message_content( $content, $order ) {
            $order_status_url = $this->tc_order_status_url( $order, $order->details->tc_order_date, __( 'here', 'tickera-event-ticketing-system' ) );
            switch ( $order->details->post_status ) {
                case 'order_received':
                case 'order_fraud':
                case 'order_cancelled':
                case 'order_refunded':
                    $content .= sprintf( 
                        /* translators: %s: A link to the order status page. */
                        __( 'You can check your order status %s.', 'tickera-event-ticketing-system' ),
                        $order_status_url
                     );
                    break;
                case 'order_paid':
                    $content .= sprintf( 
                        /* translators: %s: A link to the order status page. */
                        __( 'You can check your order status and download tickets %s.', 'tickera-event-ticketing-system' ),
                        $order_status_url
                     );
                    break;
            }
            return $content;
        }

        function generate_order_id() {
            $count = true;
            while ( $count ) {
                $order_id = $this->create_unique_id();
                $existing_orders = get_posts( [
                    'post_type'      => 'tc_orders',
                    'post_status'    => 'any',
                    'title'          => $order_id,
                    'fields'         => 'ids',
                    'posts_per_page' => 1,
                ] );
                $count = count( $existing_orders );
            }
            $order_id = tickera_apply_filters( 'tickera_order_id', $order_id );
            $session_order = $this->session->get( 'tc_order' );
            if ( is_null( $session_order ) ) {
                $this->session->set( 'tc_order', $order_id );
            } else {
                $order_id = sanitize_text_field( $session_order );
            }
            return $order_id;
        }

        /**
         * Deprecated
         *
         * @param type $discount_code
         */
        function update_discount_code_cookie( $discount_code ) {
            $discount_code = sanitize_text_field( $discount_code );
            $cookie_id = 'tc_discount_code_' . COOKIEHASH;
            // Put discount code in a cookie
            $expire = time() + tickera_apply_filters( 'tickera_discount_cookie_expiration', 172800 );
            // 72 hrs expire by default
            setcookie(
                $cookie_id,
                $discount_code,
                $expire,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
        }

        function update_cart_cookie( $cart ) {
            ob_start();
            $cart = array_map( 'absint', $cart );
            $cookie_id = 'tc_cart_' . COOKIEHASH;
            // Set cookie
            $expire = time() + tickera_apply_filters( 'tickera_cart_cookie_expiration', 172800 );
            //72 hrs expire by default
            @setcookie(
                $cookie_id,
                json_encode( $cart ),
                $expire,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
            // Set the cookie variable as well, just in case something goes wrong ;)
            $_COOKIE[$cookie_id] = json_encode( $cart );
            ob_end_flush();
        }

        function get_front_end_invisible_post_types() {
            $post_types = array(
                'tc_templates',
                'tc_api_keys',
                'tc_tickets',
                'tc_tickets_instances',
                'tc_orders',
                'tc_forms',
                'tc_form_fields',
                'tc_custom_fonts'
            );
            return tickera_apply_filters( 'tickera_get_front_end_invisible_post_types', $post_types );
        }

        function non_visible_post_types_404() {
            global $post;
            if ( is_single( $post ) && in_array( get_post_type( $post ), $this->get_front_end_invisible_post_types() ) ) {
                global $wp_query;
                $wp_query->set_404();
                status_header( 404 );
            }
        }

        /**
         * Setup proper directories
         */
        function init_vars() {
            global $tickera_plugin_dir, $tickera_plugin_url;
            if ( defined( 'WP_PLUGIN_URL' ) && defined( 'WP_PLUGIN_DIR' ) && file_exists( WP_PLUGIN_DIR . '/' . $this->dir_name . '/' . basename( __FILE__ ) ) ) {
                $this->location = 'subfolder-plugins';
                $this->plugin_dir = WP_PLUGIN_DIR . '/' . $this->dir_name . '/';
                $this->plugin_url = plugins_url( '/', __FILE__ );
            } elseif ( defined( 'WP_PLUGIN_URL' ) && defined( 'WP_PLUGIN_DIR' ) && file_exists( WP_PLUGIN_DIR . '/' . basename( __FILE__ ) ) ) {
                $this->location = 'plugins';
                $this->plugin_dir = WP_PLUGIN_DIR . '/';
                $this->plugin_url = plugins_url( '/', __FILE__ );
            } elseif ( is_multisite() && defined( 'WPMU_PLUGIN_URL' ) && defined( 'WPMU_PLUGIN_DIR' ) && file_exists( WPMU_PLUGIN_DIR . '/' . basename( __FILE__ ) ) ) {
                $this->location = 'mu-plugins';
                $this->plugin_dir = WPMU_PLUGIN_DIR;
                $this->plugin_url = WPMU_PLUGIN_URL;
            } else {
                wp_die( esc_html( sprintf( 
                    /* translators: %s: Tickera */
                    __( 'There was an issue determining where %s is installed. Please reinstall it.', 'tickera-event-ticketing-system' ),
                    esc_html( $this->title )
                 ) ) );
            }
            $tickera_plugin_dir = $this->plugin_dir;
            $tickera_plugin_url = $this->plugin_url;
        }

        /**
         * Add plugin admin menu items
         */
        function add_admin_menu() {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Using `_tc_` infix for add-ons
            global $first_tc_menu_handler;
            add_dashboard_page(
                '',
                '',
                'manage_options',
                'tc-installation-wizard',
                ''
            );
            $plugin_admin_menu_items = array(
                'events'           => __( 'Events', 'tickera-event-ticketing-system' ),
                'ticket_templates' => __( 'Ticket Templates', 'tickera-event-ticketing-system' ),
                'discount_codes'   => __( 'Discount Codes', 'tickera-event-ticketing-system' ),
                'settings'         => __( 'Settings', 'tickera-event-ticketing-system' ),
            );
            if ( $this->title == 'Tickera' ) {
                /*
                 * Do not show addons for (assumed) white-labeled plugin
                 *
                 * $plugin_admin_menu_items['addons'] = __('Add-ons', 'tickera-event-ticketing-system');
                 * add_filter( 'tickera_fs_show_addons', '__return_true');
                 */
            } else {
                // add_filter( 'tickera_fs_show_addons', '__return_true');
            }
            $plugin_admin_menu_items = tickera_apply_filters( 'tickera_plugin_admin_menu_items', $plugin_admin_menu_items );
            $plugin_admin_menu_items = array_map( 'sanitize_text_field', $plugin_admin_menu_items );
            // Add the sub menu items
            $number_of_sub_menu_items = 0;
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Using `_tc_` infix for add-ons
            $first_tc_menu_handler = '';
            foreach ( $plugin_admin_menu_items as $handler => $value ) {
                if ( $number_of_sub_menu_items == 0 ) {
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Using `_tc_` infix for add-ons
                    $first_tc_menu_handler = $this->name . '_' . $handler;
                    if ( has_filter( 'first_tc_menu_handler' ) ) {
                        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Using `_tc_` infix for add-ons
                        $first_tc_menu_handler = apply_filters_deprecated(
                            'first_tc_menu_handler',
                            array($first_tc_menu_handler),
                            '3.5.7.3',
                            'tickera_first_menu_handler'
                        );
                    }
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Using `_tc_` infix for add-ons
                    $first_tc_menu_handler = tickera_apply_filters( 'tickera_first_menu_handler', $first_tc_menu_handler );
                    tickera_do_action( 'tickera_add_menu_items_up' );
                } else {
                    $capability = ( 'addons' == $handler ? 'manage_options' : 'manage_' . $handler . '_cap' );
                    add_submenu_page(
                        $first_tc_menu_handler,
                        $value,
                        $value,
                        $capability,
                        $this->name . '_' . $handler,
                        'tickera_' . $handler . '_admin'
                    );
                    tickera_do_action( 'tickera_add_menu_items_after_' . $handler );
                }
                $number_of_sub_menu_items++;
            }
            tickera_do_action( 'tickera_add_menu_items_down' );
        }

        function add_network_admin_menu() {
            if ( !tickera_apply_filters( 'tickera_add_network_admin_menu', true ) ) {
                return;
            }
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Using `_tc_` infix for add-ons
            global $first_tc_network_menu_handler;
            $plugin_admin_menu_items = array(
                'network_settings' => __( 'Settings', 'tickera-event-ticketing-system' ),
            );
            tickera_apply_filters( 'tickera_plugin_network_admin_menu_items', $plugin_admin_menu_items );
            // Add the sub menu items
            $number_of_sub_menu_items = 0;
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Using `_tc_` infix for add-ons
            $first_tc_network_menu_handler = '';
            foreach ( $plugin_admin_menu_items as $handler => $value ) {
                $submenu_title = $value;
                if ( $number_of_sub_menu_items == 0 ) {
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Using `_tc_` infix for add-ons
                    $first_tc_network_menu_handler = $this->name . '_' . $handler;
                    add_menu_page(
                        $this->name,
                        $this->title,
                        'manage_' . $handler . '_cap',
                        $this->name . '_' . $handler,
                        'tickera_' . $handler . '_admin'
                    );
                    tickera_do_action( 'tickera_add_menu_items_up' );
                    add_submenu_page(
                        $this->name . '_' . $handler,
                        $submenu_title,
                        $submenu_title,
                        'manage_' . $handler . '_cap',
                        $this->name . '_' . $handler,
                        'tickera_' . $handler . '_admin'
                    );
                    tickera_do_action( 'tickera_add_menu_items_after_' . $handler );
                } else {
                    add_submenu_page(
                        $first_tc_network_menu_handler,
                        $submenu_title,
                        $submenu_title,
                        'manage_' . $handler . '_cap',
                        $this->name . '_' . $handler,
                        'tickera_' . $handler . '_admin'
                    );
                    tickera_do_action( 'tickera_add_menu_items_after_' . $handler );
                }
                $number_of_sub_menu_items++;
            }
            tickera_do_action( 'tickera_add_menu_items_down' );
        }

        /**
         * Function for adding plugin Settings link
         *
         * @param $links
         * @param $file
         * @return mixed
         */
        function plugin_action_link( $links, $file ) {
            $settings_link = '<a href = "' . esc_url( admin_url( 'edit.php?post_type=tc_events&page=tc_settings' ) ) . '">' . esc_html__( 'Settings', 'tickera-event-ticketing-system' ) . '</a>';
            // Add the link to the list
            array_unshift( $links, $settings_link );
            return $links;
        }

        /**
         * Load up the localization file if we're using WordPress in a different language
         * Place it in this plugin's "languages" folder and name it "tickera-event-ticketing-system-[value in wp-config].mo"
         */
        function localization() {
            if ( $this->location == 'mu-plugins' ) {
                // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Tickera use case
                load_muplugin_textdomain( 'tickera-event-ticketing-system', 'languages/' );
            } elseif ( $this->location == 'subfolder-plugins' ) {
                // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Tickera use case
                load_plugin_textdomain( 'tickera-event-ticketing-system', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
            } elseif ( $this->location == 'plugins' ) {
                // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Tickera use case
                load_plugin_textdomain( 'tickera-event-ticketing-system', false, 'languages/' );
            }
            $temp_locales = explode( '_', get_locale() );
            $this->language = ( $temp_locales[0] ? $temp_locales[0] : 'en' );
        }

        /**
         * Load Payment Gateways
         * @return void
         * @throws \Exception
         */
        function load_payment_gateway_addons() {
            global $tickera_gateways_currencies;
            require_once $this->plugin_dir . 'includes/classes/class.payment_gateways.php';
            if ( !is_array( $tickera_gateways_currencies ) ) {
                $tickera_gateways_currencies = [];
            }
            if ( isset( $_POST['gateway_settings'] ) && check_admin_referer( 'save_payment_gateways' ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized within tickera_sanitize_array().
                $post_data = ( isset( $_POST['tc'] ) ? tickera_sanitize_array( wp_unslash( $_POST['tc'] ), true, true ) : [] );
                $post_data = ( $post_data ? $post_data : [] );
                $settings = get_option( 'tickera_settings' );
                if ( isset( $post_data['gateways']['active'] ) ) {
                    $settings['gateways']['active'] = $post_data['gateways']['active'];
                } else {
                    $settings['gateways']['active'] = [];
                }
                update_option( 'tickera_settings', tickera_sanitize_array( $settings, true, true ) );
            }
            $dir = $this->plugin_dir . 'includes/gateways/';
            $gateway_plugins = [];
            $gateway_plugins_originals = [];
            if ( !is_dir( $dir ) ) {
                return;
            }
            if ( !($dh = opendir( $dir )) ) {
                return;
            }
            while ( ($plugin = readdir( $dh )) !== false ) {
                if ( version_compare( phpversion(), '5.3', '<' ) ) {
                    if ( in_array( $plugin, $this->gateways_require_53php() ) ) {
                        $plugin = str_replace( '.php', '.53', $plugin );
                    }
                }
                if ( substr( $plugin, -4 ) == '.php' ) {
                    if ( $this->can_use_gateway( $plugin ) || is_network_admin() ) {
                        $gateway_plugins[] = trailingslashit( $dir ) . $plugin;
                        $gateway_plugins_originals[] = $plugin;
                    }
                }
            }
            closedir( $dh );
            $gateway_plugins = tickera_apply_filters( 'tickera_gateway_plugins', $gateway_plugins, $gateway_plugins_originals );
            sort( $gateway_plugins );
            foreach ( $gateway_plugins as $file ) {
                include $file;
            }
            tickera_do_action( 'tickera_load_gateway_plugins' );
            global $tickera_gateway_plugins, $tickera_gateway_active_plugins;
            $gateways = $this->get_setting( 'gateways' );
            foreach ( (array) $tickera_gateway_plugins as $code => $plugin ) {
                $class = $plugin[0];
                $gateway = new $class();
                if ( isset( $gateways['active'] ) && in_array( $code, (array) $gateways['active'] ) && class_exists( $class ) && !$plugin[3] ) {
                    $tickera_gateway_active_plugins[] = $gateway;
                }
                if ( isset( $gateway->currencies ) && is_array( $gateway->currencies ) ) {
                    $tickera_gateways_currencies = array_merge( $gateway->currencies, $tickera_gateways_currencies );
                }
            }
            $settings = get_option( 'tickera_settings', [] );
            $settings['gateways']['currencies'] = tickera_apply_filters( 'tickera_gateways_currencies', $tickera_gateways_currencies );
            update_option( 'tickera_settings', tickera_sanitize_array( $settings, true, true ) );
        }

        /**
         * Load Add-ons
         * @return void
         */
        function load_addons() {
            // Load Ticket Template Elements
            if ( defined( 'TC_DEV' ) ) {
                require_once $this->plugin_dir . 'includes/classes/class.ticket_template_elements_new.php';
            } else {
                require_once $this->plugin_dir . 'includes/classes/class.ticket_template_elements.php';
            }
            $this->load_ticket_template_elements();
            $this->load_tc_addons();
            tickera_do_action( 'tickera_load_addons' );
            if ( !function_exists( 'activate_plugin' ) ) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
        }

        function load_ticket_template_elements() {
            if ( defined( 'TC_DEV' ) ) {
                $dir = $this->plugin_dir . 'includes/ticket-elements-new/';
            } else {
                $dir = $this->plugin_dir . 'includes/ticket-elements/';
            }
            $ticket_template_elements = [];
            if ( !is_dir( $dir ) ) {
                return;
            }
            if ( !($dh = opendir( $dir )) ) {
                return;
            }
            while ( ($plugin = readdir( $dh )) !== false ) {
                if ( substr( $plugin, -4 ) == '.php' ) {
                    $ticket_template_elements[] = $dir . '/' . $plugin;
                }
            }
            closedir( $dh );
            sort( $ticket_template_elements );
            foreach ( $ticket_template_elements as $file ) {
                include $file;
            }
            tickera_do_action( 'tickera_load_ticket_template_elements' );
        }

        function load_tc_addons() {
            $dir = $this->plugin_dir . 'includes/addons/';
            if ( !is_dir( $dir ) ) {
                return;
            }
            if ( !($dh = opendir( $dir )) ) {
                return;
            }
            while ( ($plugin_dir = readdir( $dh )) !== false ) {
                if ( $plugin_dir !== '.' && $plugin_dir !== '..' && $plugin_dir !== '.DS_Store' ) {
                    include $dir . $plugin_dir . '/index.php';
                }
            }
        }

        function gateways_require_53php() {
            return tickera_apply_filters( 'tickera_gateways_require_53php', array('beanstream.php', 'netbanx.php') );
        }

        function can_use_gateway( $plugin ) {
            $premium_gateways = array(
                'authorizenet-aim.php',
                'braintree-3ds2.php',
                'beanstream.php',
                'braintree.php',
                'ipay88.php',
                'komoju.php',
                'netbanx.php',
                'paygate.php',
                'paymill.php',
                'paypal-pro.php',
                'paypal-payments.php',
                'paypal-standard.php',
                'paytabs.php',
                'payu-latam.php',
                'payumoney.php',
                'pin.php',
                'simplify.php',
                'stripe.php',
                'stripe-elements-3ds.php',
                'voguepay.php'
            );
            if ( defined( 'FS_ACTIVATION' ) && !FS_ACTIVATION ) {
                // Do nothing if freemius activation is disabled
            } else {
                if ( !\Tickera\tets_fs()->is_free_plan() ) {
                    return true;
                } else {
                    return ( in_array( $plugin, $premium_gateways ) ? false : true );
                }
            }
        }

        function show_page_tab( $tab ) {
            tickera_do_action( 'tickera_show_page_tab_' . $tab );
            require_once $this->plugin_dir . 'includes/admin-pages/settings-' . $tab . '.php';
        }

        function show_network_page_tab( $tab ) {
            tickera_do_action( 'tickera_show_network_page_tab_' . $tab );
            require_once $this->plugin_dir . 'includes/network-admin-pages/network_settings-' . $tab . '.php';
        }

        function get_setting( $key, $default = null ) {
            $settings = get_option( 'tickera_settings' );
            $keys = explode( '->', $key );
            array_map( 'trim', $keys );
            switch ( count( $keys ) ) {
                case 1:
                    $setting = ( isset( $settings[$keys[0]] ) ? $settings[$keys[0]] : $default );
                    break;
                case 2:
                    $setting = ( isset( $settings[$keys[0]][$keys[1]] ) ? $settings[$keys[0]][$keys[1]] : $default );
                    break;
                case 3:
                    $setting = ( isset( $settings[$keys[0]][$keys[1]][$keys[2]] ) ? $settings[$keys[0]][$keys[1]][$keys[2]] : $default );
                    break;
                case 4:
                    $setting = ( isset( $settings[$keys[0]][$keys[1]][$keys[2]][$keys[3]] ) ? $settings[$keys[0]][$keys[1]][$keys[2]][$keys[3]] : $default );
                    break;
            }
            return tickera_apply_filters( "tickera_setting_" . implode( '', $keys ), $setting, $default );
        }

        function get_network_setting( $key, $default = null ) {
            $settings = get_site_option( 'tickera_network_settings' );
            $keys = explode( '->', $key );
            array_map( 'trim', $keys );
            switch ( count( $keys ) ) {
                case 1:
                    $setting = ( isset( $settings[$keys[0]] ) ? $settings[$keys[0]] : $default );
                    break;
                case 2:
                    $setting = ( isset( $settings[$keys[0]][$keys[1]] ) ? $settings[$keys[0]][$keys[1]] : $default );
                    break;
                case 3:
                    $setting = ( isset( $settings[$keys[0]][$keys[1]][$keys[2]] ) ? $settings[$keys[0]][$keys[1]][$keys[2]] : $default );
                    break;
                case 4:
                    $setting = ( isset( $settings[$keys[0]][$keys[1]][$keys[2]][$keys[3]] ) ? $settings[$keys[0]][$keys[1]][$keys[2]][$keys[3]] : $default );
                    break;
            }
            return tickera_apply_filters( "tickera_network_setting_" . implode( '', $keys ), $setting, $default );
        }

        function gateway_is_network_allowed( $gateway ) {
            $settings = get_site_option( 'tickera_network_settings', '' );
            if ( in_array( $gateway, $this->get_network_setting( 'gateways->active', [] ) ) || $gateway == 'free_orders' ) {
                return true;
            } else {
                return ( '' == $settings ? true : false );
            }
        }

        /**
         * Listen for gateway IPN returns and tie them in to proper gateway plugin
         *
         * @param $wp_query
         * @throws \Exception
         */
        function handle_gateway_returns( $wp_query ) {
            global $wp;
            if ( is_admin() ) {
                return;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Payment gateway return listeners must accept gateway GET callbacks without a browser nonce.
            if ( isset( $wp_query->query_vars['payment_gateway_return'] ) && !empty( $wp_query->query_vars['payment_gateway_return'] ) || isset( $_GET['payment_gateway_return'] ) && '' !== sanitize_key( wp_unslash( $_GET['payment_gateway_return'] ) ) ) {
                $payment_gateway = ( isset( $wp_query->query_vars['payment_gateway_return'] ) ? sanitize_key( $wp_query->query_vars['payment_gateway_return'] ) : sanitize_key( wp_unslash( $_GET['payment_gateway_return'] ) ) );
                // Validate payment gateway if it exists, active, valid and if the order belongs to it.
                if ( !tickera_is_payment_gateway_active( $payment_gateway ) ) {
                    wp_die( esc_html__( 'Payment method is unavailable. Please try again later or contact the merchant for assistance.', 'tickera-event-ticketing-system' ), '', [
                        'response' => 503,
                    ] );
                }
                $vars = array();
                $theme_file = locate_template( array('page-ipn.php') );
                if ( '' != $theme_file ) {
                    require_once $theme_file;
                    exit;
                } else {
                    $page = new TC_Virtual_Page([
                        'slug'        => $wp->request,
                        'title'       => __( 'IPN', 'tickera-event-ticketing-system' ),
                        'content'     => $this->get_template_details( $this->plugin_dir . 'includes/templates/page-ipn.php', $vars ),
                        'type'        => 'virtual_page',
                        'is_page'     => TRUE,
                        'is_singular' => TRUE,
                        'is_archive'  => FALSE,
                    ]);
                }
                tickera_do_action( 'tickera_handle_payment_return_' . $payment_gateway );
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
        }

        function get_order_payment_status( $order_id ) {
            $order = $this->get_order( $order_id );
            return $order->post_status;
        }

        /**
         * Called by payment gateways to update order statuses
         *
         * @param $order_id
         * @param $paid
         * @return bool
         */
        function update_order_payment_status( $order_id, $paid ) {
            $order = $this->get_order( $order_id );
            if ( !$order ) {
                return false;
            }
            if ( $paid ) {
                $current_payment_status = $this->get_order_payment_status( $order_id );
                $this->update_order_status( $order->ID, 'order_paid' );
                if ( $current_payment_status !== 'order_paid' ) {
                    $cart_contents = get_post_meta( $order->ID, 'tc_cart_contents', false );
                    $cart_info = get_post_meta( $order->ID, 'tc_cart_info', false );
                    $payment_info = get_post_meta( $order->ID, 'tc_payment_info', false );
                    tickera_do_action(
                        'tickera_order_updated_status_to_paid',
                        $order->ID,
                        'order_paid',
                        $cart_contents,
                        $cart_info,
                        $payment_info
                    );
                    tickera_order_created_email(
                        $order->post_name,
                        'order_paid',
                        false,
                        false,
                        false,
                        true
                    );
                }
            }
        }

        /**
         * Returns the full order details as an object
         *
         * @param $order_id
         * @return array|bool|\WP_Post|null
         */
        function get_order( $order_id ) {
            if ( is_int( $order_id ) ) {
                $id = $order_id;
            } else {
                $id = tickera_get_order_id_by_name( $order_id );
                if ( empty( $id ) ) {
                    return false;
                } else {
                    $id = $id->ID;
                }
            }
            $order = get_post( $id );
            if ( !$order ) {
                return false;
            }
            $meta = get_post_custom( $id );
            foreach ( $meta as $key => $val ) {
                $order->{$key} = maybe_unserialize( $meta[$key][0] );
            }
            return $order;
        }

        function get_cart_event_tickets( $cart_contents, $event_id ) {
            $ticket_count_global = 0;
            foreach ( $cart_contents as $ticket_type => $ticket_count ) {
                $event = get_post_meta( $ticket_type, 'event_name', true );
                if ( $event == $event_id ) {
                    $ticket_count_global = $ticket_count_global + $ticket_count;
                }
            }
            return $ticket_count_global;
        }

        /**
         * Returns all event ids based on the cart contents
         *
         * @param $cart_contents
         * @return array
         */
        function get_cart_events( $cart_contents ) {
            $event_ids = array();
            foreach ( $cart_contents as $ticket_type => $ordered_count ) {
                $ticket = new TC_Ticket($ticket_type);
                $event_id = $ticket->get_ticket_event( $ticket_type );
                if ( !in_array( $event_id, $event_ids ) ) {
                    $event_ids[] = $event_id;
                }
            }
            return $event_ids;
        }

        function get_events_creators( $cart_contents ) {
            $event_ids = $this->get_cart_events( $cart_contents );
            $promoter_ids = [];
            foreach ( $event_ids as $event_id ) {
                $event = new TC_Event($event_id);
                $promoter_ids[] = $event->details->post_author;
            }
            return $promoter_ids;
        }

        function check_for_total_paid_fraud( $total_paid, $total_needed ) {
            if ( tickera_apply_filters( 'tickera_compare_total_needed', true ) == true ) {
                return ( round( $total_paid, 2 ) == round( $total_needed, 2 ) ? false : true );
            } else {
                return false;
            }
        }

        /**
         * Called on checkout to create a new order
         *
         * @param $order_id
         * @param $cart_contents
         * @param $cart_info
         * @param $payment_info
         * @param $paid
         * @return bool
         * @throws \Exception
         */
        function create_order(
            $order_id,
            $cart_contents,
            $cart_info,
            $payment_info,
            $paid
        ) {
            global $tc;
            $cart_contents = array_map( 'absint', $cart_contents );
            $cart_info = tickera_sanitize_array( $cart_info, false, true );
            $payment_info = tickera_sanitize_array( $payment_info );
            tickera_final_cart_check( $cart_contents );
            // Make sure buyer data is available
            if ( !isset( $cart_info['buyer_data'] ) ) {
                $this->session->set( 'tc_gateway_error', __( 'Something went wrong. Cart data is not available', 'tickera-event-ticketing-system' ) );
                $this->remove_order_session_data();
                tickera_redirect( $tc->get_payment_slug( true ), true );
            }
            /*
             * Make sure the order id doesn't exists.
             * Do not continue if order exists or order_id is not supplied
             */
            if ( empty( $order_id ) || $this->get_order( $order_id ) ) {
                $this->session->set( 'tc_gateway_error', __( 'Something went wrong. The order with the same ID already exists. Please try again.', 'tickera-event-ticketing-system' ) );
                $this->remove_order_session_data();
                tickera_redirect( $tc->get_payment_slug( true ), true );
            }
            $this->set_cart_info_cookie( $cart_info );
            $this->set_order_cookie( $order_id );
            $session = $this->session->get();
            if ( !isset( $session['cart_info']['total'] ) || is_null( $session['cart_info']['total'] ) ) {
                $cart_total = (float) $session['cart_total_pre'];
                $session['cart_info']['total'] = (float) $session['tc_cart_total'];
                $cart_info = (float) $session['cart_info'];
            } else {
                $cart_total = (float) $session['cart_info']['total'];
            }
            $fraud = $this->check_for_total_paid_fraud( $payment_info['total'], $cart_total );
            $user_id = get_current_user_id();
            /**
             * Last chance for an add-on to block this order before any of its data is
             * written to the database - e.g. Tickera Seating Charts rejecting an order
             * whose cart holds a seat another order already claimed. Nothing has been
             * inserted yet at this point, so a rejection here needs no rollback.
             *
             * A hooked callback returns a non-empty, translated error string to block the
             * order (shown to the customer the same way the two checks above this one
             * are), or returns $error_message unchanged (false) to allow it through.
             *
             * Note: for gateways that charge the customer before calling create_order()
             * (most do, passing $paid = true), this still runs after that charge - it can
             * prevent a duplicate seat from being recorded, but not the charge itself.
             *
             * @since 3.6.0.10
             *
             * @param string|false $error_message Defaults to false (no error).
             * @param array        $cart_info      Buyer/attendee data for this order, including each ticket's submitted owner fields (e.g. seat_id_post_meta, chart_id_post_meta).
             * @param string       $order_id       The not-yet-created order's title/ID.
             */
            $blocking_error = tickera_apply_filters(
                'tickera_before_order_created_error',
                false,
                $cart_info,
                $order_id
            );
            if ( $blocking_error ) {
                $this->session->set( 'tc_gateway_error', $blocking_error );
                $this->remove_order_session_data();
                tickera_redirect( $tc->get_payment_slug( true ), true );
            }
            // Insert post type
            $status = ( $paid ? ( $fraud ? 'order_fraud' : 'order_paid' ) : 'order_received' );
            $order = array();
            $order['post_title'] = $order_id;
            $order['post_name'] = $order_id;
            $order['post_content'] = serialize( $cart_contents );
            $order['post_status'] = $status;
            $order['post_type'] = 'tc_orders';
            if ( $user_id != 0 ) {
                $order['post_author'] = $user_id;
            }
            $post_id = wp_insert_post( tickera_sanitize_array( $order, true ) );
            /**
             * Process Post Meta
             * Add Post Meta
             */
            // Cart Contents
            add_post_meta( $post_id, 'tc_cart_contents', array_map( 'absint', $cart_contents ) );
            // Discount code
            if ( isset( $session['tc_discount_code'] ) ) {
                add_post_meta( $post_id, 'tc_discount_code', sanitize_text_field( $session['tc_discount_code'] ) );
            }
            // Cart Info
            $ticket_summary['owner_data'] = $this->tc_calculate_individual_ticket_totals( $post_id, $cart_contents );
            $cart_info = array_merge_recursive( $cart_info, $ticket_summary );
            add_post_meta( $post_id, 'tc_cart_info', tickera_sanitize_array( $cart_info, false, true ) );
            // Save row data - buyer and ticket owners data, gateway, total, currency, coupon code, etc.
            // Payment Info
            add_post_meta( $post_id, 'tc_payment_info', tickera_sanitize_array( $payment_info ) );
            //transaction_id, total, currency, method
            // Order Date & Time
            add_post_meta( $post_id, 'tc_order_date', time() );
            // Order Paid Time
            add_post_meta( $post_id, 'tc_paid_date', ( $paid ? time() : '' ) );
            //empty means not yet paid
            // Event(s) - could be more events at once since customer may have tickets from more than one event in the cart
            add_post_meta( $post_id, 'tc_parent_event', array_map( 'absint', $this->get_cart_events( $cart_contents ) ) );
            add_post_meta( $post_id, 'tc_event_creators', array_map( 'absint', $this->get_events_creators( $cart_contents ) ) );
            // Save Ticket Owner(s) data
            $owner_data = $cart_info['owner_data'];
            $owner_records = [];
            $different_ticket_types = array_keys( $cart_contents );
            $n = 0;
            $i = 1;
            foreach ( $different_ticket_types as $different_ticket_type ) {
                $i = $i + 10;
                foreach ( $owner_data as $field_name => $field_values ) {
                    $inner_count = $cart_contents[$different_ticket_type];
                    /*
                     * Collect Ticket Types ID from cart contents' sessions instead from the frontend fields being passed via POST.
                     * This is to avoid client side manipulation
                     */
                    for ($y = 0; $y < $cart_contents[$different_ticket_type]; $y++) {
                        switch ( $field_name ) {
                            case 'ticket_type_id_post_meta':
                                $owner_record_value = $different_ticket_type;
                                break;
                            default:
                                $owner_record_value = ( isset( $field_values[$different_ticket_type] ) && isset( $field_values[$different_ticket_type][$y] ) ? $field_values[$different_ticket_type][$y] : '' );
                        }
                        $owner_records[$n . '-' . $inner_count . '-' . $i][$field_name] = $owner_record_value;
                        $inner_count++;
                    }
                }
                $n++;
            }
            $owner_record_num = 1;
            foreach ( $owner_records as $owner_record ) {
                if ( isset( $owner_record['ticket_type_id_post_meta'] ) ) {
                    $metas = [];
                    foreach ( $owner_record as $owner_field_name => $owner_field_value ) {
                        // Validate serialized object to prevent PHP Injection
                        $owner_field_value = ( is_serialized( $owner_field_value ) || !is_scalar( $owner_field_value ) ? '' : $owner_field_value );
                        if ( preg_match( '/_post_title/', $owner_field_name ) ) {
                            $title = sanitize_text_field( $owner_field_value );
                        } elseif ( preg_match( '/_post_excerpt/', $owner_field_name ) ) {
                            $excerpt = wp_filter_post_kses( $owner_field_value );
                        } elseif ( preg_match( '/_post_content/', $owner_field_name ) ) {
                            $content = wp_filter_post_kses( $owner_field_value );
                        } elseif ( preg_match( '/_post_meta/', $owner_field_name ) ) {
                            $metas[str_replace( '_post_meta', '', $owner_field_name )] = ( is_array( $owner_field_value ) ? tickera_sanitize_array( $owner_field_value, false, true ) : sanitize_text_field( $owner_field_value ) );
                        }
                    }
                    if ( tickera_apply_filters( 'tickera_use_only_digit_order_number', false ) == true ) {
                        $metas['ticket_code'] = tickera_apply_filters( 'tickera_ticket_code', $order_id . '' . $owner_record_num, $owner_record['ticket_type_id_post_meta'] );
                    } else {
                        $metas['ticket_code'] = tickera_apply_filters( 'tickera_ticket_code', $order_id . '-' . $owner_record_num, $owner_record['ticket_type_id_post_meta'] );
                    }
                    tickera_do_action( 'tickera_after_owner_post_field_type_check' );
                    $arg = array(
                        'post_author'  => ( isset( $user_id ) ? (int) $user_id : '' ),
                        'post_parent'  => $post_id,
                        'post_excerpt' => ( isset( $excerpt ) ? $excerpt : '' ),
                        'post_content' => ( isset( $content ) ? $content : '' ),
                        'post_status'  => 'publish',
                        'post_title'   => ( isset( $title ) ? $title : '' ),
                        'post_type'    => 'tc_tickets_instances',
                    );
                    $owner_record_id = @wp_insert_post( tickera_sanitize_array( $arg, true ), true );
                    $ticket_type_id = 0;
                    foreach ( $metas as $meta_name => $mata_value ) {
                        update_post_meta( $owner_record_id, sanitize_key( $meta_name ), sanitize_text_field( $mata_value ) );
                        if ( $meta_name == 'ticket_type_id' ) {
                            $ticket_type_id = $mata_value;
                        }
                    }
                    if ( $ticket_type_id == 0 || empty( $ticket_type_id ) ) {
                        $ticket_type_id = get_post_meta( $owner_record_id, 'ticket_type_id', true );
                    }
                    $ticket_type = new TC_Ticket($ticket_type_id);
                    $event_id = $ticket_type->get_ticket_event( $ticket_type_id );
                    update_post_meta( $owner_record_id, 'event_id', (int) $event_id );
                    /**
                     * Fires after a ticket instance (attendee ticket) is created for an order.
                     * Add-ons use it to store extra data on the ticket, e.g. the event date
                     * (occurrence) a recurring-event ticket was bought for.
                     *
                     * @since 4.0.0.0
                     * @param int   $owner_record_id Ticket instance ID.
                     * @param int   $ticket_type_id  Ticket type ID.
                     * @param int   $event_id        Event ID.
                     * @param int   $post_id         Order post ID.
                     * @param array $cart_info       Cart info of the order.
                     */
                    tickera_do_action(
                        'tickera_ticket_instance_created',
                        (int) $owner_record_id,
                        (int) $ticket_type_id,
                        (int) $event_id,
                        (int) $post_id,
                        $cart_info
                    );
                    $owner_record_num++;
                }
            }
            // Send order status email to the customer
            $payment_class_name = sanitize_text_field( $session['cart_info']['gateway_class'] );
            $payment_class_name = ( class_exists( $payment_class_name ) ? $payment_class_name : "\\Tickera\\Gateway\\" . $payment_class_name );
            $payment_gateway = new $payment_class_name();
            /**
             * The action is executed immediately after the order is created, regardless of the status.
             *
             * @param $order_id string          The order title (e.g C2F09IE46)
             * @param $status string            Order status (e.g order_paid, order_received)
             * @param $cart_contents string     Ticket type id as the key and value as the quantity (e.g [ 24 => 1, 65 => 3 ] )
             * @param $cart_info array          Includes the buyer and attendee information
             * @param $payment_info array       Totals, discounts, fee, payment method, soon
             */
            tickera_do_action(
                'tickera_order_created',
                $order_id,
                $status,
                $cart_contents,
                $cart_info,
                $payment_info
            );
            return $order_id;
        }

        function change_event_status() {
            if ( current_user_can( 'manage_options' ) && isset( $_POST['event_id'] ) && isset( $_POST['event_status'] ) && isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tc_ajax_nonce' ) ) {
                $event_id = (int) $_POST['event_id'];
                $post_status = sanitize_key( wp_unslash( $_POST['event_status'] ) );
                $post_data = array(
                    'ID'          => $event_id,
                    'post_status' => sanitize_key( $post_status ),
                );
                wp_update_post( tickera_sanitize_array( $post_data ) );
                exit;
            } else {
                echo esc_html( 'error' );
                exit;
            }
        }

        /**
         * Update Event Field Options based on selected Event Category
         * Page: Tickera > Settings > API Access
         */
        function change_apikey_event_category() {
            check_ajax_referer( 'tc_ajax_nonce', 'nonce' );
            if ( current_user_can( 'manage_options' ) && isset( $_POST['event_term_category'] ) ) {
                $event_ids = [];
                $current_term_category = (int) $_POST['event_term_category'];
                $wp_events_search = new TC_Events_Search('', '', -1);
                foreach ( $wp_events_search->get_results() as $event ) {
                    $event_name = get_the_title( $event->ID );
                    $event_terms = get_the_terms( $event->ID, 'event_category' );
                    if ( 'all' == $current_term_category ) {
                        $event_ids[$event->ID] = $event_name;
                    } else {
                        foreach ( (array) $event_terms as &$term ) {
                            if ( isset( $term->term_id ) && $term->term_id == $current_term_category ) {
                                $event_ids[$event->ID] = $event_name;
                                break;
                            }
                        }
                    }
                }
                wp_send_json( $event_ids );
            }
        }

        function change_ticket_status() {
            if ( current_user_can( 'manage_options' ) && isset( $_POST['ticket_id'] ) && isset( $_POST['ticket_status'] ) && isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tc_ajax_nonce' ) ) {
                $ticket_id = (int) $_POST['ticket_id'];
                $post_status = sanitize_key( wp_unslash( $_POST['ticket_status'] ) );
                $post_data = array(
                    'ID'          => $ticket_id,
                    'post_status' => sanitize_key( $post_status ),
                );
                wp_update_post( tickera_sanitize_array( $post_data ) );
                exit;
            } else {
                echo esc_html( 'error' );
                exit;
            }
        }

        function change_order_status_ajax() {
            if ( current_user_can( 'manage_options' ) && isset( $_POST['order_id'] ) && isset( $_POST['new_status'] ) && isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tc_ajax_nonce' ) ) {
                $order_id = (int) $_POST['order_id'];
                $post_status = sanitize_key( wp_unslash( $_POST['new_status'] ) );
                $post_data = array(
                    'ID'          => $order_id,
                    'post_status' => sanitize_key( $post_status ),
                );
                $order = new TC_Order($order_id);
                $old_post_status = $order->details->post_status;
                if ( 'trash' == $post_status ) {
                    $order->delete_order( false );
                } else {
                    /*
                     * Untrash attendees and tickets only if the order was in the trash
                     */
                    if ( 'trash' == $old_post_status ) {
                        $order->untrash_order();
                    }
                    echo esc_html( ( wp_update_post( tickera_sanitize_array( $post_data ) ) ? 'updated' : 'error' ) );
                }
                if ( 'order_paid' == $post_status ) {
                    /*
                     * Calling function to send an notification email for order:'.$order->post_name;
                     */
                    tickera_order_created_email(
                        $order->details->post_name,
                        $post_status,
                        false,
                        false,
                        false,
                        true
                    );
                    $payment_info = get_post_meta( $order_id, 'tc_payment_info', true );
                    tickera_do_action(
                        'tickera_order_paid_change',
                        $order_id,
                        $post_status,
                        '',
                        '',
                        $payment_info
                    );
                }
                exit;
            } else {
                echo esc_html( 'error' );
                exit;
            }
        }

        /**
         * Saves cart info array to cookie
         *
         * @param $order
         */
        function set_order_cookie( $order ) {
            ob_start();
            $cookie_id = 'tc_order_' . COOKIEHASH;
            unset($_COOKIE[$cookie_id]);
            @setcookie(
                $cookie_id,
                null,
                -1,
                '/'
            );
            $order = sanitize_text_field( $order );
            $expire = time() + tickera_apply_filters( 'tickera_cart_cookie_expiration', 172800 );
            // 72 hrs expire by default
            @setcookie(
                $cookie_id,
                $order,
                $expire,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
            $_COOKIE[$cookie_id] = $order;
            ob_end_flush();
        }

        /**
         * Saves cart info array to cookie
         *
         * @param $cart_info
         * @throws \Exception
         */
        function set_cart_info_cookie( $cart_info ) {
            ob_start();
            $cookie_id = 'cart_info_' . COOKIEHASH;
            unset($_COOKIE[$cookie_id]);
            @setcookie(
                $cookie_id,
                null,
                -1,
                '/'
            );
            $cart_info = tickera_sanitize_array( $cart_info, false, true );
            $expire = time() + tickera_apply_filters( 'tickera_cart_cookie_expiration', 172800 );
            // 72 hrs expire by default
            @setcookie(
                $cookie_id,
                json_encode( $cart_info ),
                $expire,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
            $_COOKIE[$cookie_id] = json_encode( $cart_info );
            ob_end_flush();
        }

        /**
         * Collection of order variables.
         * Make sure not to duplicate ob_start from TC_Shortcodes::tc_order_confirmation_page
         *
         * @return bool|mixed|null
         */
        function get_order_cookie() {
            $cookie_id = 'tc_order_' . COOKIEHASH;
            $order = ( isset( $_COOKIE[$cookie_id] ) ? sanitize_text_field( wp_unslash( $_COOKIE[$cookie_id] ) ) : null );
            return ( isset( $order ) ? $order : false );
        }

        function get_cart_info_cookie() {
            $cookie_id = 'cart_info_' . COOKIEHASH;
            if ( isset( $_COOKIE[$cookie_id] ) ) {
                $cart_obj = json_decode( stripslashes( sanitize_text_field( wp_unslash( $_COOKIE[$cookie_id] ) ) ), true );
                if ( $cart_obj ) {
                    foreach ( $cart_obj as $ticket_id => $qty ) {
                        $cart[(int) $ticket_id] = (int) $qty;
                    }
                }
            } else {
                $cart = [];
            }
            return ( isset( $cart ) ? $cart : [] );
        }

        /**
         * Remove order session data
         *
         * @param bool $js_fallback
         */
        function remove_order_session_data_only( $js_fallback = true ) {
            /**
             * ob_start() to ensure no content is printed before the final redirection.
             * Used for the following script tag.
             */
            $this->session->start();
            $this->session->drop( 'tc_order' );
            if ( $js_fallback ) {
                ?>
                <script type="text/javascript">
                    jQuery( document ).ready( function( $ ) {
                        $.post( tc_ajax.ajaxUrl, { action: 'tc_remove_order_session_data_only', nonce: tc_ajax.ajaxNonce }, function( data ) {} );
                    } );
                </script>
            <?php 
            }
            $this->session->close();
        }

        /**
         * Fallback for remove_order_session_data_only.
         * Additional steps to remove order session data in case the default method fails.
         */
        function ajax_remove_order_session_data_only() {
            if ( isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tc_ajax_nonce' ) ) {
                $this->session->drop( 'tc_order' );
            }
        }

        /**
         * Remove order's related session data.
         * E.g Seating chart session/cookie
         *
         * @param bool $js_fallback
         * @param bool $buffer
         */
        function remove_order_session_data( $js_fallback = true, $buffer = true ) {
            /**
             * ob_start() to ensure no content is printed before the final redirection.
             * Used for the following script tag.
             */
            if ( $buffer ) {
                ob_start();
                $this->session->start();
            }
            tickera_do_action( 'tickera_remove_order_session_data', $js_fallback );
            $session_to_unset = [
                'tc_discount_code',
                'discounted_total',
                'tc_payment_method',
                'cart_info',
                'tc_order',
                'tc_payment_info',
                'cart_subtotal_pre',
                'tc_total_fees',
                'discount_value_total',
                'tc_cart_subtotal',
                'tc_cart_total',
                'tc_tax_value',
                'tc_gateway_error',
                'tc_cart_errors',
                'stripe_payment_gateway',
                'stripe_payment_intent',
                'stripe_session_id'
            ];
            $session = $this->session->get();
            foreach ( $session_to_unset as $_session ) {
                if ( isset( $session[$_session] ) ) {
                    unset($session[$_session]);
                }
            }
            $this->session->set( false, $session );
            /**
             * Expected Warning when triggered via shortcode.
             * Cannot modify header information - headers already sent. - Shortcode is being executed right after theme renders header file.
             *
             * Resolution:
             * 1. Suppress error notice.
             * 2. Fallback via AJAX
             */
            @setcookie(
                'tc_cart_' . COOKIEHASH,
                null,
                time() - 1,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
            @setcookie(
                'tc_cart_seats_' . COOKIEHASH,
                null,
                time() - 1,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
            @setcookie(
                'cart_info_' . COOKIEHASH,
                null,
                time() - 1,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
            @setcookie(
                'tc_order_' . COOKIEHASH,
                null,
                time() - 1,
                COOKIEPATH,
                COOKIE_DOMAIN
            );
            if ( $js_fallback ) {
                ?>
                <script type="text/javascript">
                    jQuery( document ).ready( function( $ ) {
                        $.post( tc_ajax.ajaxUrl, { action: 'tc_remove_order_session_data', nonce: tc_ajax.ajaxNonce }, function( data ) {} );
                    } );
                </script>
            <?php 
            }
            if ( $buffer ) {
                $this->session->close();
                ob_end_flush();
            }
        }

        /**
         * Fallback for remove_order_session_data.
         * Additional steps to remove order session data in case the default method fails.
         */
        function ajax_remove_order_session_data() {
            if ( isset( $_POST['nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tc_ajax_nonce' ) ) {
                ob_start();
                $this->session->start();
                tickera_do_action( 'tickera_remove_order_session_data_ajax' );
                $session_to_unset = [
                    'tc_discount_code',
                    'discounted_total',
                    'tc_payment_method',
                    'cart_info',
                    'tc_order',
                    'tc_payment_info',
                    'cart_subtotal_pre',
                    'tc_total_fees',
                    'discount_value_total',
                    'tc_cart_subtotal',
                    'tc_cart_total',
                    'tc_tax_value',
                    'tc_gateway_error',
                    'tc_cart_errors',
                    'stripe_payment_gateway'
                ];
                $session = $this->session->get();
                foreach ( $session_to_unset as $_session ) {
                    if ( isset( $session[$_session] ) ) {
                        unset($session[$_session]);
                    }
                }
                $this->session->set( false, $session );
                setcookie(
                    'tc_cart_' . COOKIEHASH,
                    '',
                    time() - 1,
                    COOKIEPATH,
                    COOKIE_DOMAIN
                );
                setcookie(
                    'tc_cart_seats_' . COOKIEHASH,
                    '',
                    time() - 1,
                    COOKIEPATH,
                    COOKIE_DOMAIN
                );
                setcookie(
                    'cart_info_' . COOKIEHASH,
                    '',
                    time() - 1,
                    COOKIEPATH,
                    COOKIE_DOMAIN
                );
                setcookie(
                    'tc_order_' . COOKIEHASH,
                    '',
                    time() - 1,
                    COOKIEPATH,
                    COOKIE_DOMAIN
                );
                $this->session->close();
                ob_end_flush();
            }
        }

        function update_order_status( $order_id, $new_status ) {
            $order = array(
                'ID'          => (int) $order_id,
                'post_status' => sanitize_key( $new_status ),
            );
            $order_object = new TC_Order($order_id);
            $old_post_status = $order_object->details->post_status;
            // Untrash order if it's in trash
            if ( 'trash' == $old_post_status ) {
                $order_object->untrash_order();
            }
            wp_update_post( tickera_sanitize_array( $order ) );
        }

        /**
         * Converts the pretty order id to an actual post ID
         *
         * @param $order_id
         * @return string|null
         */
        function order_to_post_id( $order_id ) {
            $orders = get_posts( [
                'post_type'      => 'tc_orders',
                'post_status'    => 'any',
                'name'           => sanitize_title( $order_id ),
                'fields'         => 'ids',
                'posts_per_page' => 1,
            ] );
            return ( !empty( $orders ) ? reset( $orders ) : null );
        }

        function get_order_slug( $url = false ) {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $default_slug_value = ( isset( $tickera_general_settings['ticket_order_slug'] ) ? $tickera_general_settings['ticket_order_slug'] : 'order' );
            if ( $url ) {
                return ( $this->get_order_page() ? trailingslashit( $this->get_order_page( true ) ) : trailingslashit( home_url() ) . get_option( 'ticket_order_slug', $default_slug_value ) );
            }
            return $default_slug_value;
        }

        function cart_has_custom_url() {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            return ( isset( $tickera_general_settings['ticket_custom_cart_url'] ) && $tickera_general_settings['ticket_custom_cart_url'] !== '' ? true : false );
        }

        function get_cart_page( $url = false ) {
            $page = get_option( 'tickera_cart_page_id', false );
            if ( $page ) {
                return ( $url ? get_permalink( $page ) : $page );
            } else {
                return false;
            }
        }

        function get_payment_page( $url = false ) {
            $page = get_option( 'tickera_payment_page_id', false );
            if ( $page ) {
                return ( $url ? get_permalink( $page ) : $page );
            } else {
                return false;
            }
        }

        function get_process_payment_page( $url = false ) {
            $page = get_option( 'tickera_process_payment_page_id', false );
            if ( $page ) {
                return ( $url ? get_permalink( $page ) : $page );
            } else {
                return false;
            }
        }

        function get_ipn_page( $url = false ) {
            global $wp_rewrite;
            $page = get_option( 'tickera_ipn_page_id', false );
            if ( $page ) {
                return ( $url && isset( $wp_rewrite ) ? get_permalink( (int) $page ) : $page );
            } else {
                return false;
            }
        }

        function get_confirmation_page( $url = false ) {
            $page = get_option( 'tickera_confirmation_page_id', false );
            if ( $page ) {
                return ( $url ? get_permalink( $page ) : $page );
            } else {
                return false;
            }
        }

        function get_order_page( $url = false ) {
            $page = get_option( 'tickera_order_page_id', false );
            if ( $page ) {
                return ( $url ? get_permalink( $page ) : $page );
            } else {
                return false;
            }
        }

        function get_cart_slug( $url = false ) {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $default_slug_value = ( isset( $tickera_general_settings['ticket_cart_slug'] ) ? $tickera_general_settings['ticket_cart_slug'] : 'cart' );
            if ( $url ) {
                if ( $this->get_cart_page() ) {
                    return $this->get_cart_page( true );
                } else {
                    if ( isset( $tickera_general_settings['ticket_custom_cart_url'] ) && $tickera_general_settings['ticket_custom_cart_url'] !== '' ) {
                        return $tickera_general_settings['ticket_custom_cart_url'];
                    } else {
                        return trailingslashit( home_url() ) . get_option( 'ticket_cart_slug', $default_slug_value );
                    }
                }
            }
            return $default_slug_value;
        }

        function get_payment_slug( $url = false ) {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $default_slug_value = ( isset( $tickera_general_settings['ticket_payment_slug'] ) ? $tickera_general_settings['ticket_payment_slug'] : 'payment' );
            if ( $url ) {
                if ( $this->get_payment_page() ) {
                    return $this->get_payment_page( true );
                } else {
                    return trailingslashit( home_url() ) . get_option( 'tickera_ticket_payment_slug', $default_slug_value );
                }
            }
            return $default_slug_value;
        }

        function get_process_payment_slug( $url = false ) {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $default_slug_value = ( isset( $tickera_general_settings['ticket_payment_process_slug'] ) ? $tickera_general_settings['ticket_payment_process_slug'] : 'process-payment' );
            if ( $url ) {
                $tc_process_payment_use_virtual = ( isset( $tickera_general_settings['tc_process_payment_use_virtual'] ) ? $tickera_general_settings['tc_process_payment_use_virtual'] : 'no' );
                if ( $this->get_process_payment_page() && $tc_process_payment_use_virtual == 'no' ) {
                    return trailingslashit( $this->get_process_payment_page( true ) );
                } else {
                    return trailingslashit( home_url() ) . get_option( 'tickera_ticket_payment_process_slug', $default_slug_value );
                }
            }
            return $default_slug_value;
        }

        function get_cancel_url( $order_id = false ) {
            if ( $order_id ) {
                $cancel_url = ( 1 == $this->active_payment_gateways() ? add_query_arg( [
                    'tc_cancel_order' => $order_id,
                    '_wpnonce'        => wp_create_nonce( 'tc_cancel_order_' . $order_id ),
                ], $this->get_cart_slug( true ) ) : add_query_arg( [
                    'tc_cancel_order' => $order_id,
                    '_wpnonce'        => wp_create_nonce( 'tc_cancel_order_' . $order_id ),
                ], $this->get_payment_slug( true ) ) );
            } else {
                $cancel_url = $this->get_cart_slug( true );
            }
            return $cancel_url;
        }

        function maybe_cancel_order( $redirect = false ) {
            if ( isset( $_GET['tc_cancel_order'] ) && '' !== sanitize_text_field( wp_unslash( $_GET['tc_cancel_order'] ) ) ) {
                $order_id = sanitize_text_field( wp_unslash( $_GET['tc_cancel_order'] ) );
                $cancel_nonce = ( isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '' );
                if ( !wp_verify_nonce( $cancel_nonce, 'tc_cancel_order_' . $order_id ) ) {
                    return;
                }
                $order = tickera_get_order_id_by_name( $order_id );
                $order_status = get_post_status( $order->ID );
                if ( 'order_received' == $order_status ) {
                    // Cancel order if it's received / pending only (administrator can cancel other order statuses as well)
                    $this->update_order_status( $order->ID, 'order_cancelled' );
                    TC_Order::add_order_note( $order->ID, __( 'Order cancelled by client.', 'tickera-event-ticketing-system' ) );
                    if ( $redirect !== false ) {
                        ob_start();
                        $this->session->set( 'tc_gateway_error', __( 'Your transaction has been canceled.', 'tickera-event-ticketing-system' ) );
                        if ( $this->active_payment_gateways() == 1 ) {
                            tickera_redirect( $this->get_cart_slug( true ), true );
                        } else {
                            tickera_redirect( $this->get_payment_slug( true ), true );
                        }
                    }
                }
            }
        }

        function get_confirmation_slug( $url = false, $order_id = false ) {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $default_slug_value = ( isset( $tickera_general_settings['ticket_confirmation_slug'] ) ? $tickera_general_settings['ticket_confirmation_slug'] : 'confirmation' );
            $use_order_details_pretty_links = ( isset( $tickera_general_settings['use_order_details_pretty_links'] ) ? $tickera_general_settings['use_order_details_pretty_links'] : 'yes' );
            if ( $url ) {
                if ( $this->get_confirmation_page() ) {
                    if ( 'yes' == $use_order_details_pretty_links ) {
                        return trailingslashit( $this->get_confirmation_page( true ) ) . trailingslashit( $order_id );
                    } else {
                        return trailingslashit( $this->get_confirmation_page( true ) ) . '?tc_order_return=' . $order_id;
                    }
                } else {
                    return trailingslashit( home_url() ) . trailingslashit( get_option( 'tickera_ticket_confirmation_slug', $default_slug_value ) ) . trailingslashit( $order_id );
                }
            }
            return $default_slug_value;
        }

        function get_payment_gateway_return_slug( $url = false ) {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $default_slug_value = ( isset( $tickera_general_settings['ticket_payment_gateway_return_slug'] ) ? $tickera_general_settings['ticket_payment_gateway_return_slug'] : 'payment-gateway-ipn' );
            if ( $url ) {
                $tc_ipn_use_virtual = ( isset( $tickera_general_settings['tc_ipn_use_virtual'] ) ? $tickera_general_settings['tc_ipn_use_virtual'] : 'no' );
                if ( $this->get_ipn_page() && $tc_ipn_use_virtual == 'no' ) {
                    return trailingslashit( $this->get_ipn_page( true ) );
                } else {
                    return trailingslashit( home_url() ) . get_option( 'tickera_ticket_payment_gateway_return_slug', $default_slug_value );
                }
            }
            return $default_slug_value;
        }

        function register_custom_posts() {
            $tickera_general_settings = get_option( 'tickera_general_setting', false );
            $event_slug = ( isset( $tickera_general_settings['tc_event_slug'] ) && !empty( $tickera_general_settings['tc_event_slug'] ) ? $tickera_general_settings['tc_event_slug'] : 'tc-events' );
            $event_category_slug = ( isset( $tickera_general_settings['tc_event_category_slug'] ) && !empty( $tickera_general_settings['tc_event_category_slug'] ) ? $tickera_general_settings['tc_event_category_slug'] : 'tc-event-category' );
            register_post_type( 'tc_events', tickera_apply_filters( 'tickera_events_post_type_args', array(
                'labels'             => array(
                    'name'               => __( 'Events', 'tickera-event-ticketing-system' ),
                    'singular_name'      => __( 'Events', 'tickera-event-ticketing-system' ),
                    'add_new'            => __( 'Create new', 'tickera-event-ticketing-system' ),
                    'add_new_item'       => __( 'Create new event', 'tickera-event-ticketing-system' ),
                    'edit_item'          => __( 'Edit events', 'tickera-event-ticketing-system' ),
                    'edit'               => __( 'Edit', 'tickera-event-ticketing-system' ),
                    'new_item'           => __( 'New event', 'tickera-event-ticketing-system' ),
                    'view_item'          => __( 'View event', 'tickera-event-ticketing-system' ),
                    'search_items'       => __( 'Search events', 'tickera-event-ticketing-system' ),
                    'not_found'          => __( 'No events found', 'tickera-event-ticketing-system' ),
                    'not_found_in_trash' => __( 'No events found in the trash', 'tickera-event-ticketing-system' ),
                    'view'               => __( 'View Event', 'tickera-event-ticketing-system' ),
                ),
                'public'             => true,
                'menu_position'      => $this->admin_menu_position,
                'show_ui'            => ( current_user_can( 'manage_events_cap' ) ? true : false ),
                'has_archive'        => true,
                'publicly_queryable' => true,
                'capability_type'    => ['tc_event', 'tc_events'],
                'map_meta_cap'       => true,
                'capabilities'       => array(
                    'publish_posts'          => 'publish_tc_events',
                    'edit_posts'             => 'edit_tc_events',
                    'edit_others_posts'      => 'edit_others_tc_events',
                    'delete_posts'           => 'delete_tc_events',
                    'delete_others_posts'    => 'delete_others_tc_events',
                    'read_private_posts'     => 'read_private_tc_events',
                    'edit_post'              => 'edit_tc_event',
                    'delete_post'            => 'delete_tc_event',
                    'read'                   => 'read_tc_event',
                    'edit_published_posts'   => 'edit_published_tc_events',
                    'edit_private_posts'     => 'edit_private_tc_events',
                    'delete_private_posts'   => 'delete_private_tc_events',
                    'delete_published_posts' => 'delete_published_tc_events',
                    'create_posts'           => 'create_tc_events',
                ),
                'hierarchical'       => false,
                'query_var'          => true,
                'show_in_rest'       => true,
                'rewrite'            => [
                    'slug'       => $event_slug,
                    'with_front' => false,
                ],
                'supports'           => ['title', 'editor', 'thumbnail'],
            ) ) );
            register_taxonomy( 'event_category', tickera_apply_filters( 'tickera_events_category_availability', 'tc_events' ), tickera_apply_filters( 'tickera_register_event_category', [
                'hierarchical'      => true,
                'labels'            => [
                    'name'                       => _x( 'Event Categories', 'event_category', 'tickera-event-ticketing-system' ),
                    'singular_name'              => _x( 'Event Category', 'event_category', 'tickera-event-ticketing-system' ),
                    'all_items'                  => __( 'All Event Categories', 'tickera-event-ticketing-system' ),
                    'edit_item'                  => __( 'Edit Event Category', 'tickera-event-ticketing-system' ),
                    'view_item'                  => __( 'View Event Category', 'tickera-event-ticketing-system' ),
                    'update_item'                => __( 'Update Event Category', 'tickera-event-ticketing-system' ),
                    'add_new_item'               => __( 'Add New Event Category', 'tickera-event-ticketing-system' ),
                    'new_item_name'              => __( 'New Event Category Name', 'tickera-event-ticketing-system' ),
                    'parent_item'                => __( 'Parent Event Category', 'tickera-event-ticketing-system' ),
                    'parent_item_colon'          => __( 'Parent Event Category:', 'tickera-event-ticketing-system' ),
                    'search_items'               => __( 'Search Event Categories', 'tickera-event-ticketing-system' ),
                    'separate_items_with_commas' => __( 'Separate event categories with commas', 'tickera-event-ticketing-system' ),
                    'add_or_remove_items'        => __( 'Add or remove event categories', 'tickera-event-ticketing-system' ),
                    'choose_from_most_used'      => __( 'Choose from the most used event categories', 'tickera-event-ticketing-system' ),
                    'not_found'                  => __( 'No event categories found', 'tickera-event-ticketing-system' ),
                ],
                'capabilities'      => [
                    'manage_categories' => 'manage_options',
                    'edit_categories'   => 'manage_options',
                    'delete_categories' => 'manage_options',
                    'assign_categories' => 'manage_options',
                ],
                'show_ui'           => true,
                'show_in_rest'      => true,
                'show_admin_column' => true,
                'rewrite'           => [
                    'with_front' => false,
                    'slug'       => $event_category_slug,
                ],
            ] ) );
            register_post_type( 'tc_tickets', tickera_apply_filters( 'tickera_ticket_type_post_type_args', array(
                'labels'             => array(
                    'name'               => __( 'Ticket Types', 'tickera-event-ticketing-system' ),
                    'singular_name'      => __( 'Ticket', 'tickera-event-ticketing-system' ),
                    'add_new'            => __( 'Create new', 'tickera-event-ticketing-system' ),
                    'add_new_item'       => __( 'Create new ticket type', 'tickera-event-ticketing-system' ),
                    'edit_item'          => __( 'Edit Ticket', 'tickera-event-ticketing-system' ),
                    'edit'               => __( 'Edit', 'tickera-event-ticketing-system' ),
                    'new_item'           => __( 'New ticket', 'tickera-event-ticketing-system' ),
                    'view_item'          => __( 'View ticket', 'tickera-event-ticketing-system' ),
                    'search_items'       => __( 'Search tickets', 'tickera-event-ticketing-system' ),
                    'not_found'          => __( 'No tickets found', 'tickera-event-ticketing-system' ),
                    'not_found_in_trash' => __( 'No tickets found in the trash', 'tickera-event-ticketing-system' ),
                    'view'               => __( 'View Ticket', 'tickera-event-ticketing-system' ),
                ),
                'public'             => false,
                'show_ui'            => true,
                'show_in_menu'       => 'edit.php?post_type=tc_events',
                'has_archive'        => false,
                'supports'           => ['title', 'editor'],
                'publicly_queryable' => true,
                'capability_type'    => 'tc_tickets',
                'map_meta_cap'       => true,
                'capabilities'       => array(
                    'publish_posts'          => 'publish_tc_tickets',
                    'edit_posts'             => 'edit_tc_tickets',
                    'edit_others_posts'      => 'edit_others_tc_tickets',
                    'delete_posts'           => 'delete_tc_tickets',
                    'delete_others_posts'    => 'delete_others_tc_tickets',
                    'read_private_posts'     => 'read_private_tc_tickets',
                    'edit_post'              => 'edit_tc_ticket',
                    'delete_post'            => 'delete_tc_ticket',
                    'read_post'              => 'read_tc_ticket',
                    'edit_published_posts'   => 'edit_published_tc_tickets',
                    'edit_private_posts'     => 'edit_private_tc_tickets',
                    'delete_private_posts'   => 'delete_private_tc_tickets',
                    'delete_published_posts' => 'delete_published_tc_tickets',
                    'create_posts'           => 'create_tc_tickets',
                ),
                'hierarchical'       => true,
                'query_var'          => true,
            ) ) );
            register_post_type( 'tc_api_keys', array(
                'labels'             => array(
                    'name'               => __( 'API Keys', 'tickera-event-ticketing-system' ),
                    'singular_name'      => __( 'API keys', 'tickera-event-ticketing-system' ),
                    'add_new'            => __( 'Create new', 'tickera-event-ticketing-system' ),
                    'add_new_item'       => __( 'Create new API keys', 'tickera-event-ticketing-system' ),
                    'edit_item'          => __( 'Edit API keys', 'tickera-event-ticketing-system' ),
                    'edit'               => __( 'Edit', 'tickera-event-ticketing-system' ),
                    'new_item'           => __( 'New API key', 'tickera-event-ticketing-system' ),
                    'view_item'          => __( 'View API key', 'tickera-event-ticketing-system' ),
                    'search_items'       => __( 'Search API keys', 'tickera-event-ticketing-system' ),
                    'not_found'          => __( 'No API keys found', 'tickera-event-ticketing-system' ),
                    'not_found_in_trash' => __( 'No API keys found in the trash', 'tickera-event-ticketing-system' ),
                    'view'               => __( 'View API key', 'tickera-event-ticketing-system' ),
                ),
                'public'             => true,
                'show_ui'            => false,
                'publicly_queryable' => true,
                'capability_type'    => 'page',
                'hierarchical'       => false,
                'query_var'          => true,
            ) );
            register_post_type( 'tc_tickets_instances', tickera_apply_filters( 'tickera_tickets_instances_post_type_args', array(
                'labels'             => array(
                    'name'               => __( 'Attendees & Tickets', 'tickera-event-ticketing-system' ),
                    'singular_name'      => __( 'Attendee', 'tickera-event-ticketing-system' ),
                    'add_new'            => __( 'Create Attendee', 'tickera-event-ticketing-system' ),
                    'add_new_item'       => __( 'Create New Attendee', 'tickera-event-ticketing-system' ),
                    'edit_item'          => __( 'Check-in details', 'tickera-event-ticketing-system' ),
                    'edit'               => __( 'Edit', 'tickera-event-ticketing-system' ),
                    'new_item'           => __( 'New Attendee', 'tickera-event-ticketing-system' ),
                    'view_item'          => __( 'View attendee', 'tickera-event-ticketing-system' ),
                    'search_items'       => __( 'Search attendees', 'tickera-event-ticketing-system' ),
                    'not_found'          => __( 'No attendees found', 'tickera-event-ticketing-system' ),
                    'not_found_in_trash' => __( 'No attendee records found in the trash', 'tickera-event-ticketing-system' ),
                    'view'               => __( 'View attendee', 'tickera-event-ticketing-system' ),
                ),
                'public'             => false,
                'show_in_admin_bar'  => false,
                'show_ui'            => true,
                'show_in_menu'       => 'edit.php?post_type=tc_events',
                'has_archive'        => false,
                'publicly_queryable' => true,
                'capability_type'    => 'tc_tickets_instances',
                'map_meta_cap'       => true,
                'capabilities'       => array(
                    'edit_post'              => 'edit_tc_tickets_instance',
                    'read_post'              => 'read_tc_tickets_instance',
                    'delete_post'            => 'delete_tc_tickets_instance',
                    'create_posts'           => 'create_tc_tickets_instances',
                    'edit_posts'             => 'edit_tc_tickets_instances',
                    'edit_others_posts'      => 'edit_others_posts_tc_tickets_instances',
                    'publish_posts'          => 'publish_tc_tickets_instances',
                    'read_private_posts'     => 'read_private_tc_tickets_instances',
                    'read'                   => 'read',
                    'delete_posts'           => 'delete_tc_tickets_instances',
                    'delete_private_posts'   => 'delete_private_tc_tickets_instances',
                    'delete_published_posts' => 'delete_published_tc_tickets_instances',
                    'delete_others_posts'    => 'delete_others_tc_tickets_instances',
                    'edit_private_posts'     => 'edit_private_tc_tickets_instances',
                    'edit_published_posts'   => 'edit_published_tc_tickets_instances',
                ),
                'hierarchical'       => true,
                'query_var'          => true,
                'supports'           => ['title'],
            ) ) );
            register_post_type( 'tc_orders', tickera_apply_filters( 'tickera_orders_post_type_args', array(
                'labels'            => array(
                    'name'          => __( 'Orders', 'tickera-event-ticketing-system' ),
                    'singular_name' => __( 'Order', 'tickera-event-ticketing-system' ),
                    'add_new_item'  => __( 'New Order', 'tickera-event-ticketing-system' ),
                    'edit_item'     => __( 'Order details', 'tickera-event-ticketing-system' ),
                    'edit'          => __( 'Edit', 'tickera-event-ticketing-system' ),
                    'view_item'     => __( 'View order', 'tickera-event-ticketing-system' ),
                    'search_items'  => __( 'Search orders', 'tickera-event-ticketing-system' ),
                    'not_found'     => __( 'No orders found', 'tickera-event-ticketing-system' ),
                ),
                'public'            => false,
                'show_in_admin_bar' => false,
                'show_ui'           => true,
                'has_archive'       => false,
                'hierarchical'      => false,
                'rewrite'           => false,
                'query_var'         => false,
                'supports'          => ['title'],
                'capability_type'   => 'tc_orders',
                'map_meta_cap'      => true,
                'capabilities'      => array(
                    'edit_post'              => 'edit_tc_order',
                    'read_post'              => 'read_tc_order',
                    'delete_post'            => 'delete_tc_order',
                    'create_posts'           => 'create_tc_orders',
                    'edit_posts'             => 'edit_tc_orders',
                    'edit_others_posts'      => 'edit_others_posts_tc_orders',
                    'publish_posts'          => 'publish_tc_orders',
                    'read_private_posts'     => 'read_private_tc_orders',
                    'read'                   => 'read',
                    'delete_posts'           => 'delete_tc_orders',
                    'delete_private_posts'   => 'delete_private_tc_orders',
                    'delete_published_posts' => 'delete_published_tc_orders',
                    'delete_others_posts'    => 'delete_others_tc_orders',
                    'edit_private_posts'     => 'edit_private_tc_orders',
                    'edit_published_posts'   => 'edit_published_tc_orders',
                ),
                'show_in_menu'      => 'edit.php?post_type=tc_events',
            ) ) );
            register_post_status( 'order_received', array(
                'label'       => __( 'Received', 'tickera-event-ticketing-system' ),
                'label_count' => _n_noop( 'Received <span class="count">(%s)</span>', 'Received <span class="count">(%s)</span>', 'tickera-event-ticketing-system' ),
                'post_type'   => 'tc_orders',
                'public'      => true,
            ) );
            register_post_status( 'order_paid', array(
                'label'       => __( 'Paid', 'tickera-event-ticketing-system' ),
                'label_count' => _n_noop( 'Paid <span class="count">(%s)</span>', 'Paid <span class="count">(%s)</span>', 'tickera-event-ticketing-system' ),
                'post_type'   => 'tc_orders',
                'public'      => true,
            ) );
            register_post_status( 'order_cancelled', array(
                'label'       => __( 'Cancelled', 'tickera-event-ticketing-system' ),
                'label_count' => _n_noop( 'Cancelled <span class="count">(%s)</span>', 'Cancelled <span class="count">(%s)</span>', 'tickera-event-ticketing-system' ),
                'post_type'   => 'tc_orders',
                'public'      => true,
            ) );
            register_post_status( 'order_refunded', array(
                'label'       => __( 'Refunded', 'tickera-event-ticketing-system' ),
                'label_count' => _n_noop( 'Refunded <span class="count">(%s)</span>', 'Refunded <span class="count">(%s)</span>', 'tickera-event-ticketing-system' ),
                'post_type'   => 'tc_orders',
                'public'      => true,
            ) );
            register_post_status( 'order_fraud', array(
                'label'       => __( 'Fraud', 'tickera-event-ticketing-system' ),
                'label_count' => _n_noop( 'Fraud <span class="count">(%s)</span>', 'Fraud <span class="count">(%s)</span>', 'tickera-event-ticketing-system' ),
                'post_type'   => 'tc_orders',
                'public'      => true,
            ) );
            register_post_type( 'tc_templates', tickera_apply_filters( 'tickera_templates_post_type_args', array(
                'labels'             => array(
                    'name'               => __( 'Templates', 'tickera-event-ticketing-system' ),
                    'singular_name'      => __( 'Templates', 'tickera-event-ticketing-system' ),
                    'add_new'            => __( 'Create new', 'tickera-event-ticketing-system' ),
                    'add_new_item'       => __( 'Create new template', 'tickera-event-ticketing-system' ),
                    'edit_item'          => __( 'Edit templates', 'tickera-event-ticketing-system' ),
                    'edit'               => __( 'Edit', 'tickera-event-ticketing-system' ),
                    'new_item'           => __( 'New template', 'tickera-event-ticketing-system' ),
                    'view_item'          => __( 'View template', 'tickera-event-ticketing-system' ),
                    'search_items'       => __( 'Search templates', 'tickera-event-ticketing-system' ),
                    'not_found'          => __( 'No templates found', 'tickera-event-ticketing-system' ),
                    'not_found_in_trash' => __( 'No templates found in the trash', 'tickera-event-ticketing-system' ),
                    'view'               => __( 'View Template', 'tickera-event-ticketing-system' ),
                ),
                'public'             => true,
                'show_ui'            => false,
                'publicly_queryable' => true,
                'capability_type'    => 'page',
                'hierarchical'       => false,
                'query_var'          => true,
            ) ) );
        }

        function remove_unnecessary_plugin_menu_items( $items ) {
            $i = 0;
            foreach ( $items as $item ) {
                if ( $item->url == $this->get_payment_page( true ) || $item->url == $this->get_confirmation_page( true ) || $item->url == $this->get_order_page( true ) ) {
                    unset($items[$i]);
                }
                $i++;
            }
            return $items;
        }

        function in_pages_doesnt_require_media() {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page routing check for asset loading.
            $page = ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' );
            $pages_doesnt_requires_media = array(
                'tc_discount_codes',
                'tc_orders',
                'tc_attendees',
                'tc_addons'
            );
            return ( in_array( $page, $pages_doesnt_requires_media ) ? true : false );
        }

        /**
         * Get the current post type
         *
         * @return string|null
         */
        function get_current_post_type() {
            global $post, $typenow, $current_screen;
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin post type detection only validates request context against the current post.
            if ( $post && $post->post_type && isset( $_REQUEST['post_type'] ) && sanitize_text_field( wp_unslash( $_REQUEST['post_type'] ) ) == $post->post_type ) {
                /*
                 * We have a post so we can just get the post type from that.
                 * In case post type is messed up. We included additional condition to validate with request
                 */
                return $post->post_type;
            } elseif ( $typenow ) {
                // Check the global $typenow - set in admin.php
                return $typenow;
            } elseif ( $current_screen && $current_screen->post_type ) {
                // Check the global $current_screen object - set in sceen.php
                return $current_screen->post_type;
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Fallback admin post type detection reads routing context only.
            } elseif ( isset( $_REQUEST['post_type'] ) ) {
                // Lastly check the post_type querystring
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Fallback post type value is sanitized before being returned.
                return sanitize_key( wp_unslash( $_REQUEST['post_type'] ) );
            } else {
                // We do not know the post type!
                return null;
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
        }

        /**
         * Additional logic to before loading css/js files
         *
         * @return bool
         */
        function in_admin_pages_require_admin_styles() {
            $current_post_type = $this->get_current_post_type();
            $post_types_require_admin_styles = array(
                'tc_forms',
                'tc_form_fields',
                'tc_custom_fonts',
                'tc_seat_charts',
                'tc_events',
                'tc_speakers',
                'tc_tickets',
                'tc_api_keys',
                'tc_tickets_instances',
                'tc_orders',
                'tc_templates',
                'tc_volume_discount',
                'product',
                'product_variation'
            );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page routing check for asset loading.
            $tc_get_page = ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' );
            $tc_pages_array = tickera_apply_filters( 'tickera_pages_array', array('tc_ticket_templates') );
            return ( in_array( $current_post_type, $post_types_require_admin_styles ) || in_array( $tc_get_page, $tc_pages_array ) ? true : false );
        }

        function bridge_admin_notice() {
            global $pagenow;
            if ( !defined( 'TICKET_PLUGIN_TITLE' ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.NonceVerification.Recommended
                $request_data = tickera_sanitize_array( wp_unslash( $_REQUEST ), false, true );
                if ( is_plugin_active( 'woocommerce/woocommerce.php' ) == true && is_plugin_active( 'bridge-for-woocommerce/bridge-for-woocommerce.php' ) == false && !isset( $_COOKIE['tc_bridge_notifications'] ) ) {
                    $allowed_post_types = [
                        'tc_events',
                        'tc_tickets',
                        'tc_speakers',
                        'shop_order',
                        'tc_orders',
                        'product',
                        'tc_seat_charts'
                    ];
                    if ( isset( $post_type ) && in_array( $post_type, $allowed_post_types ) || isset( $request_data['post_type'] ) && 'tc_events' == $request_data['post_type'] || isset( $request_data['page'] ) && preg_match( "/tc_/", $request_data['page'] ) ) {
                        $bridge_url = 'https://tickera.com/addons/bridge-for-woocommerce/?utm_source=plugin&utm_medium=notice&utm_campaign=bridge';
                        $logo = plugin_dir_url( __FILE__ ) . 'images/bridge-for-woocommerce.svg';
                        ?>
                        <div class="notice tc-notice-bridge tc-bridge-26 is-dismissible">
                            <img class="tc-bridge-26-logo" src="<?php 
                        echo esc_url( $logo );
                        ?>" width="52" height="52" alt="">
                            <div class="tc-bridge-26-text">
                                <b><?php 
                        esc_html_e( 'Sell your tickets with WooCommerce', 'tickera-event-ticketing-system' );
                        ?></b>
                                <span><?php 
                        esc_html_e( 'WooCommerce is active on this site. With the Bridge for WooCommerce add-on, tickets become WooCommerce products: one cart and checkout for tickets and products, and every WooCommerce payment method.', 'tickera-event-ticketing-system' );
                        ?></span>
                            </div>
                            <a class="tc-bridge-26-btn" href="<?php 
                        echo esc_url( $bridge_url );
                        ?>" target="_blank" rel="noopener"><?php 
                        esc_html_e( 'Get Bridge for WooCommerce', 'tickera-event-ticketing-system' );
                        ?></a>
                        </div>
                        <?php 
                    }
                }
            }
        }

        /**
         *  Load CSS and JS in Admin pages
         */
        function admin_scripts_styles( $hook_suffix ) {
            global $wp_version, $post_type;
            // Menu Icon
            if ( $wp_version >= 3.8 ) {
                wp_register_style(
                    'tc-admin-menu-icon',
                    $this->plugin_url . 'css/admin-icon.css',
                    [],
                    $this->version
                );
                wp_enqueue_style( 'tc-admin-menu-icon' );
            }
            if ( defined( 'TC_DEV' ) ) {
                wp_enqueue_style(
                    $this->name . '-admin',
                    $this->plugin_url . 'css/admin-new.css',
                    array(),
                    $this->version
                );
            } else {
                wp_enqueue_style(
                    $this->name . '-admin',
                    $this->plugin_url . 'css/admin.css',
                    array(),
                    $this->version
                );
            }
            if ( $this->in_admin_pages_require_admin_styles() ) {
                wp_enqueue_style(
                    $this->name . '-admin-jquery-ui',
                    $this->plugin_url . 'css/jquery-ui-main.css',
                    array(),
                    $this->version
                );
                wp_enqueue_style(
                    $this->name . '-simple-dtpicker',
                    $this->plugin_url . 'css/jquery.simple-dtpicker.css',
                    array(),
                    $this->version
                );
                wp_enqueue_style(
                    'font-awesome',
                    $this->plugin_url . 'css/font-awesome.min.css',
                    array(),
                    $this->version
                );
                if ( tickera_apply_filters( 'tickera_use_admin_colors_css', true ) == true ) {
                    wp_enqueue_style(
                        $this->name . '-colors',
                        $this->plugin_url . 'css/colors.css',
                        array(),
                        $this->version
                    );
                }
            }
            if ( !$this->in_pages_doesnt_require_media() ) {
                wp_enqueue_style( 'thickbox' );
                wp_enqueue_script( 'thickbox' );
                wp_enqueue_media();
                wp_enqueue_script( 'media-upload' );
                wp_enqueue_style( 'wp-color-picker' );
            }
            global $pagenow;
            $post_type_page = ( $post_type ? $post_type : $hook_suffix );
            $allowed_post_types = tickera_apply_filters( 'tickera_admin_script_allowed_pages', [
                'tc_events',
                'tc_tickets_instances',
                'tc_tickets',
                'tc_speakers',
                'tc_orders',
                'product',
                'tc_seat_charts'
            ] );
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.NonceVerification.Recommended -- Sanitized within tickera_sanitize_array().
            $request_data = tickera_sanitize_array( wp_unslash( $_REQUEST ), false, true );
            if ( isset( $post_type_page ) && in_array( $post_type_page, $allowed_post_types ) || isset( $request_data['post_type'] ) && 'tc_events' == $request_data['post_type'] || isset( $request_data['page'] ) && preg_match( "/tc_/", $request_data['page'] ) || $pagenow == "themes.php" || $pagenow == "theme-install.php" ) {
                wp_enqueue_script(
                    'tc-jquery-validate-additional-methods',
                    $this->plugin_url . 'js/additional-methods.min.js',
                    array('tc-jquery-validate'),
                    $this->version,
                    false
                );
                if ( defined( 'TC_DEV' ) ) {
                    wp_enqueue_script(
                        $this->name . '-admin',
                        $this->plugin_url . 'js/admin-new.js',
                        array(
                            'jquery',
                            'tc-jquery-validate',
                            'tc-jquery-validate-additional-methods',
                            'jquery-ui-tooltip',
                            'jquery-ui-core',
                            'jquery-ui-sortable',
                            'jquery-ui-draggable',
                            'jquery-ui-droppable',
                            'jquery-ui-accordion',
                            'wp-color-picker',
                            'wp-i18n'
                        ),
                        wp_rand( 1, 999999999999 ),
                        false
                    );
                } else {
                    wp_enqueue_script(
                        $this->name . '-admin',
                        $this->plugin_url . 'js/admin.js',
                        array(
                            'jquery',
                            'tc-jquery-validate',
                            'tc-jquery-validate-additional-methods',
                            'jquery-ui-tooltip',
                            'jquery-ui-core',
                            'jquery-ui-sortable',
                            'jquery-ui-draggable',
                            'jquery-ui-droppable',
                            'jquery-ui-accordion',
                            'wp-color-picker',
                            'wp-i18n'
                        ),
                        $this->version,
                        false
                    );
                    add_thickbox();
                }
                if ( isset( $_COOKIE['tc_themes_notifications'] ) || defined( 'TICKET_PLUGIN_TITLE' ) ) {
                    $tc_themes_notifications = true;
                } else {
                    $tc_themes_notifications = '';
                }
                wp_set_script_translations( $this->name . '-admin', 'tickera-event-ticketing-system', plugin_dir_path( __FILE__ ) . 'languages' );
                wp_localize_script( $this->name . '-admin', 'tc_vars', array(
                    'ajaxUrl'                                    => tickera_apply_filters( 'tickera_ajaxurl', admin_url( 'admin-ajax.php', ( is_ssl() ? 'https' : 'http' ) ) ),
                    'ajaxNonce'                                  => wp_create_nonce( 'tc_ajax_nonce' ),
                    'animated_transitions'                       => tickera_apply_filters( 'tickera_animated_transitions', true ),
                    'delete_confirmation_message'                => __( 'Please confirm that you want to delete it permanently?', 'tickera-event-ticketing-system' ),
                    'bulk_delete_api_key_confirmation_message'   => __( 'Permanently delete %d API key? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'bulk_delete_api_keys_confirmation_message'  => __( 'Permanently delete %d API keys? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'bulk_delete_discount_confirmation_message'  => __( 'Permanently delete %d discount code? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'bulk_delete_discounts_confirmation_message' => __( 'Permanently delete %d discount codes? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'order_status_changed_message'               => __( 'Order status changed successfully.', 'tickera-event-ticketing-system' ),
                    'order_confirmation_email_resent_message'    => __( 'Order confirmation e-mail has been sent successfully.', 'tickera-event-ticketing-system' ),
                    'order_confirmation_email_resending_message' => __( 'Sending...', 'tickera-event-ticketing-system' ),
                    'order_confirmation_email_sent_message'      => __( 'Sent', 'tickera-event-ticketing-system' ),
                    'order_confirmation_email_failed_message'    => __( 'Failed', 'tickera-event-ticketing-system' ),
                    'multi_check_tickets_trash_message'          => __( 'Are you sure you want to delete all Ticket Types? You have tickets sold for some of the selected ticket types.', 'tickera-event-ticketing-system' ),
                    'plugin_uri'                                 => plugin_dir_url( __FILE__ ),
                    'check_for_cookie'                           => $tc_themes_notifications,
                    'please_enter_at_least_3_characters'         => __( 'Please enter at least 3 characters.', 'tickera-event-ticketing-system' ),
                    'ticket_template_insert_element'             => __( 'Are you sure you want to insert this element onto the template?', 'tickera-event-ticketing-system' ),
                    'ticket_template_modal_title'                => __( 'Please select how you’d like to proceed', 'tickera-event-ticketing-system' ),
                    'ticket_template_modal_apply'                => __( 'Apply', 'tickera-event-ticketing-system' ),
                    'ticket_template_modal_move'                 => __( 'Move', 'tickera-event-ticketing-system' ),
                    'ticket_template_modal_close'                => __( 'Close', 'tickera-event-ticketing-system' ),
                ) );
            }
            // Date Picker
            wp_enqueue_script(
                $this->name . '-simple-dtpicker',
                $this->plugin_url . 'js/jquery.simple-dtpicker.js',
                array('jquery'),
                $this->version,
                false
            );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin settings page check only controls settings screen asset loading.
            if ( isset( $_GET['page'] ) && 'tc_settings' == sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
                wp_enqueue_script(
                    'tc-sticky',
                    $this->plugin_url . 'js/jquery.sticky.js',
                    array('jquery'),
                    $this->version,
                    false
                );
                wp_localize_script( $this->name . '-admin', 'tc_vars', array(
                    'ajaxUrl'                                    => tickera_apply_filters( 'tickera_ajaxurl', admin_url( 'admin-ajax.php', ( is_ssl() ? 'https' : 'http' ) ) ),
                    'ajaxNonce'                                  => wp_create_nonce( 'tc_ajax_nonce' ),
                    'tc_check_page'                              => sanitize_key( wp_unslash( $_GET['page'] ) ),
                    'tickets_have_been_removed'                  => __( 'tickets have been deleted.', 'tickera-event-ticketing-system' ),
                    'tickets_removed_message'                    => __( '%d tickets have been permanently deleted.', 'tickera-event-ticketing-system' ),
                    'select_event_message'                       => __( 'Select at least one event.', 'tickera-event-ticketing-system' ),
                    'remove_checkins_one_confirmation_message'   => __( 'Permanently remove check-in and checkout history from %d matching ticket? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'remove_checkins_many_confirmation_message'  => __( 'Permanently remove check-in and checkout history from %d matching tickets? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'checkins_removed_message'                   => __( 'Removed history from %1$d tickets (%2$d check-ins and %3$d checkouts).', 'tickera-event-ticketing-system' ),
                    'checkins_preview_message'                   => __( 'Checking for matching check-in history...', 'tickera-event-ticketing-system' ),
                    'checkins_no_matches_message'                => __( 'No matching check-in or check-out history was found.', 'tickera-event-ticketing-system' ),
                    'checkins_cancelled_message'                 => __( 'No check-in history was removed.', 'tickera-event-ticketing-system' ),
                    'something_went_wrong'                       => __( 'Something went wrong. Please try again.', 'tickera-event-ticketing-system' ),
                    'confirm_action_message'                     => __( 'Please confirm if you want to proceed.', 'tickera-event-ticketing-system' ),
                    'bulk_delete_api_key_confirmation_message'   => __( 'Permanently delete %d API key? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'bulk_delete_api_keys_confirmation_message'  => __( 'Permanently delete %d API keys? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'bulk_delete_discount_confirmation_message'  => __( 'Permanently delete %d discount code? This cannot be undone.', 'tickera-event-ticketing-system' ),
                    'bulk_delete_discounts_confirmation_message' => __( 'Permanently delete %d discount codes? This cannot be undone.', 'tickera-event-ticketing-system' ),
                ) );
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
            // Chosen Select
            wp_enqueue_style(
                $this->name . '-chosen',
                $this->plugin_url . 'css/chosen.min.css',
                array(),
                $this->version
            );
            wp_enqueue_script(
                $this->name . '-chosen',
                $this->plugin_url . 'js/chosen.jquery.min.js',
                array(),
                $this->version,
                false
            );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page routing check for editor loading.
            if ( isset( $_GET['page'] ) && 'tc_settings' == sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
                wp_enqueue_editor();
            }
        }

        /**
         * Load CSS and JS in Frontend pages
         */
        function front_scripts_styles() {
            if ( tickera_apply_filters( 'tickera_use_default_front_css', true ) == true ) {
                wp_enqueue_style(
                    $this->name . '-front',
                    $this->plugin_url . 'css/front.css',
                    array(),
                    $this->version
                );
                wp_enqueue_style(
                    $this->name . '-elementor-sc-popup',
                    $this->plugin_url . 'css/builders/elementor-sc-popup.css',
                    array(),
                    $this->version
                );
                if ( tickera_apply_filters( 'tickera_tc-load-font-awesome', true ) == true ) {
                    wp_enqueue_style(
                        'font-awesome',
                        $this->plugin_url . 'css/font-awesome.min.css',
                        array(),
                        $this->version
                    );
                }
            }
        }

        /**
         * Prepare session-backed checkout pages before the theme sends output.
         *
         * Tickera totals are calculated while the cart shortcode renders. Keep
         * headers writable for that render so the PHP session can be reopened
         * and persisted, including when a page builder renders the shortcode.
         * These pages contain shopper-specific state and must not be cached.
         *
         * @return void
         */
        function prepare_checkout_request() {
            $page_ids = array_filter( array_map( 'absint', [
                $this->get_cart_page(),
                $this->get_payment_page(),
                $this->get_process_payment_page(),
                $this->get_confirmation_page(),
                $this->get_order_page()
            ] ) );
            $is_checkout_page = $page_ids && is_page( $page_ids );
            $is_virtual_checkout_page = get_query_var( 'tickera_cart_page' ) || get_query_var( 'page_payment' ) || get_query_var( 'page_process_payment' ) || get_query_var( 'page_confirmation' ) || get_query_var( 'page_order' );
            if ( !$is_checkout_page && !$is_virtual_checkout_page ) {
                return;
            }
            if ( !defined( 'DONOTCACHEPAGE' ) ) {
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard constant read by page caching plugins (WP Super Cache, W3TC, WP Rocket, etc.); must keep this exact name.
                define( 'DONOTCACHEPAGE', true );
            }
            nocache_headers();
            if ( 0 === ob_get_level() ) {
                ob_start();
            }
            // Initialize the session while headers are still writable. The
            // session implementation intentionally closes it after reading.
            $this->session->get();
        }

        /**
         * Load CSS and JS both in Admin and Fronted pages
         */
        function common_scripts_styles() {
            global $post_type;
            $allowed_post_types = [
                'tc_events',
                'tc_tickets',
                'tc_speakers',
                'shop_order',
                'tc_orders',
                'product',
                'tc_seat_charts'
            ];
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.NonceVerification.Recommended -- Sanitized within tickera_sanitize_array().
            $request_data = tickera_sanitize_array( wp_unslash( $_REQUEST ), false, true );
            if ( tickera_apply_filters( 'tickera_use_default_front_css', true ) == true || isset( $post_type ) && in_array( $post_type, $allowed_post_types ) || isset( $request_data['post_type'] ) && 'tc_events' == $request_data['post_type'] || isset( $request_data['page'] ) && preg_match( "/tc_/", $request_data['page'] ) ) {
                wp_enqueue_script(
                    'tc-jquery-validate',
                    $this->plugin_url . 'js/jquery.validate.min.js',
                    array('jquery'),
                    $this->version,
                    false
                );
                wp_localize_script( 'tc-jquery-validate', 'tc_jquery_validate_library_translation', array(
                    'required'    => __( 'This field is required.', 'tickera-event-ticketing-system' ),
                    'remote'      => __( 'Please fix this field.', 'tickera-event-ticketing-system' ),
                    'email'       => __( 'Please enter a valid email address.', 'tickera-event-ticketing-system' ),
                    'url'         => __( 'Please enter a valid URL.', 'tickera-event-ticketing-system' ),
                    'date'        => __( 'Please enter a valid date.', 'tickera-event-ticketing-system' ),
                    'dateISO'     => __( 'Please enter a valid date (ISO).', 'tickera-event-ticketing-system' ),
                    'number'      => __( 'Please enter a valid number.', 'tickera-event-ticketing-system' ),
                    'digits'      => __( 'Please enter only digits.', 'tickera-event-ticketing-system' ),
                    'equalTo'     => __( 'Please enter the same value again.', 'tickera-event-ticketing-system' ),
                    'maxlength'   => __( 'Please enter no more than {0} characters.', 'tickera-event-ticketing-system' ),
                    'minlength'   => __( 'Please enter at least {0} characters.', 'tickera-event-ticketing-system' ),
                    'rangelength' => __( 'Please enter a value between {0} and {1} characters long.', 'tickera-event-ticketing-system' ),
                    'range'       => __( 'Please enter a value between {0} and {1}.', 'tickera-event-ticketing-system' ),
                    'max'         => __( 'Please enter a value less than or equal to {0}.', 'tickera-event-ticketing-system' ),
                    'min'         => __( 'Please enter a value greater than or equal to {0}.', 'tickera-event-ticketing-system' ),
                    'step'        => __( 'Please enter a multiple of {0}.', 'tickera-event-ticketing-system' ),
                ) );
            }
        }

        function load_cart_scripts() {
            if ( true == tickera_apply_filters( 'tickera_use_cart_scripts', true ) ) {
                $general_settings = get_option( 'tickera_general_setting', false );
                $tc_error_message = ( isset( $general_settings['age_error_text'] ) ? $general_settings['age_error_text'] : __( 'Only customers aged 16 or older are permitted for purchase on this website', 'tickera-event-ticketing-system' ) );
                $tc_collection_data_text = ( isset( $general_settings['tc_collection_data_text'] ) ? $general_settings['tc_collection_data_text'] : '' );
                $tc_gateway_collection_data = ( isset( $general_settings['tc_gateway_collection_data'] ) ? $general_settings['tc_gateway_collection_data'] : '' );
                $show_owner_fields = ( isset( $general_settings['show_owner_fields'] ) ? $general_settings['show_owner_fields'] : 'no' );
                $tc_age_checkbox = ( 'yes' == $show_owner_fields ? ( isset( $general_settings['show_age_check'] ) ? $general_settings['show_age_check'] : 'no' ) : 'no' );
                if ( empty( $tc_collection_data_text ) ) {
                    $tc_collection_data_text = __( 'In order to continue you need to agree to provide your details.', 'tickera-event-ticketing-system' );
                }
                wp_enqueue_script(
                    'tc-cart',
                    $this->plugin_url . 'js/cart.js',
                    array('jquery'),
                    $this->version,
                    false
                );
                wp_localize_script( 'tc-cart', 'tc_ajax', array(
                    'ajaxUrl'                      => tickera_apply_filters( 'tickera_ajaxurl', admin_url( 'admin-ajax.php', ( is_ssl() ? 'https' : 'http' ) ) ),
                    'ajaxNonce'                    => wp_create_nonce( 'tc_ajax_nonce' ),
                    'empty_cart_message'           => __( 'Are you sure you want to remove all tickets from your cart?', 'tickera-event-ticketing-system' ),
                    'success_message'              => __( 'Ticket Added!', 'tickera-event-ticketing-system' ),
                    'imgUrl'                       => $this->plugin_url . 'images/ajax-loader.gif',
                    'addingMsg'                    => __( 'Adding ticket to cart...', 'tickera-event-ticketing-system' ),
                    'outMsg'                       => __( 'In Your Cart', 'tickera-event-ticketing-system' ),
                    'cart_url'                     => $this->get_cart_slug( true ),
                    'update_cart_message'          => __( 'Please update your cart before to proceed.', 'tickera-event-ticketing-system' ),
                    'empty_cart_confirmation'      => __( 'Please confirm to remove all of the items from your cart.', 'tickera-event-ticketing-system' ),
                    'tc_provide_your_details'      => $tc_collection_data_text,
                    'tc_gateway_collection_data'   => $tc_gateway_collection_data,
                    'tc_error_message'             => $tc_error_message,
                    'tc_show_age_check'            => $tc_age_checkbox,
                    'tc_field_error'               => __( 'This field is required *', 'tickera-event-ticketing-system' ),
                    'alphanumeric_characters_only' => __( 'Please use alphanumeric characters only.', 'tickera-event-ticketing-system' ),
                ) );
            }
        }

    }

    global $tc, $license_key;
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
    $tc = new TC();
}
/**
 * Deprecated function "tc_multiple_plugin_versions_active_check".
 * New function "tickera_multiple_plugin_versions_active_check"
 *
 * @since 3.5.3.0
 */
add_action( 'admin_notices', '\\Tickera\\tickera_multiple_plugin_versions_active_check' );
if ( !function_exists( '\\Tickera\\tickera_multiple_plugin_versions_active_check' ) ) {
    function tickera_multiple_plugin_versions_active_check() {
        if ( current_user_can( 'manage_options' ) ) {
            // Show warning to the admin only
            if ( is_plugin_active( 'tickera-event-ticketing-system/tickera.php' ) && is_plugin_active( 'tickera/tickera.php' ) ) {
                echo wp_kses_post( '<div class="error"><p>' );
                echo wp_kses_post( '<strong>' . wp_kses_post( __( 'You have both FREE and PREMIUM version of Tickera plugin activated. In order to avoid conflicts, please deactivate one of them. </br> Once premium version is installed, free version is no longer needed and can be removed. Leaving free version active will block premium features of Tickera!', 'tickera-event-ticketing-system' ) ) . '</strong>' );
                echo wp_kses_post( '</p></div>' );
            }
        }
    }

}
/**
 * Deprecated function "tc_is_json".
 * New function "tickera_is_json"
 *
 * @since 3.5.3.0
 */
if ( !function_exists( 'tickera_is_json' ) ) {
    function tickera_is_json(  $string  ) {
        json_decode( $string );
        return json_last_error() == JSON_ERROR_NONE;
    }

}
if ( !function_exists( '\\Tickera\\tets_fs' ) ) {
    $tickera_fs_activation = filter_input( INPUT_POST, 'fs_activation', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
    if ( $tickera_fs_activation && 'false' === $tickera_fs_activation || defined( 'FS_ACTIVATION' ) && !FS_ACTIVATION ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
        define( 'FS_ACTIVATION', false );
        // Do nothing if freemius activation is disabled
    } else {
        // Create a helper function for easy SDK access.
        function tets_fs() {
            global $tets_fs, $tc;
            if ( !isset( $tets_fs ) ) {
                if ( !defined( 'WP_FS__PRODUCT_3102_MULTISITE' ) ) {
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
                    define( 'WP_FS__PRODUCT_3102_MULTISITE', true );
                }
                $tc_fs_show = ( false == tickera_iw_is_wl() ? true : false );
                // Include Freemius SDK.
                require_once dirname( __FILE__ ) . '/freemius/start.php';
                $menu_options = array(
                    'slug'    => 'edit.php?post_type=tc_events',
                    'contact' => false,
                    'support' => false,
                    'pricing' => false,
                    'account' => $tc_fs_show,
                    'addons'  => $tc_fs_show,
                    'network' => true,
                );
                $network_menu_options = $menu_options;
                $network_menu_options['slug'] = 'tc_network_settings';
                if ( fs_is_network_admin() ) {
                    $network_menu_options['first-path'] = 'plugins.php';
                } else {
                    if ( get_option( 'tickera_wizard_step', false ) == false && get_option( 'tickera_general_setting', false ) == false ) {
                        $menu_options['first-path'] = '?page=tc-installation-wizard';
                    }
                }
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- $tets_ is the prefix
                $tets_fs = fs_dynamic_init( array(
                    'id'               => '3102',
                    'bundle_id'        => '3192',
                    'slug'             => 'tickera-event-ticketing-system',
                    'premium_slug'     => 'tickera',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_7a38a2a075ec34d6221fe925bdc65',
                    'is_premium'       => false,
                    'premium_suffix'   => '',
                    'has_addons'       => true,
                    'has_paid_plans'   => true,
                    'menu'             => $menu_options,
                    'menu_network'     => $network_menu_options,
                    'is_live'          => true,
                    'is_org_compliant' => false,
                ) );
            }
            return $tets_fs;
        }

        // Init Freemius.
        \Tickera\tets_fs();
        // Signal that SDK was initiated.
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- tets_fs is the prefix
        do_action( 'tets_fs_loaded' );
        require_once $tc->plugin_dir . 'includes/fr.php';
        if ( !function_exists( 'tickera_bridge_for_woocommerce_fs_dynamically_create_network_menu' ) ) {
            function tickera_bridge_for_woocommerce_fs_dynamically_create_network_menu() {
                if ( !woo_bridge_fs()->is_network_active() ) {
                    // If the add-on is not network active, don't do anything.
                    return;
                }
                $menu_manager = \FS_Admin_Menu_Manager::instance( 3102, 'plugin', \Tickera\tets_fs()->get_unique_affix() );
                $tc_fs_show = ( false == tickera_iw_is_wl() ? true : false );
                $menu_manager->init( array(
                    'slug'    => 'dummy',
                    'contact' => false,
                    'support' => false,
                    'pricing' => false,
                    'account' => $tc_fs_show,
                    'addons'  => $tc_fs_show,
                    'network' => false,
                ), false );
            }

        }
        if ( fs_is_network_admin() ) {
            if ( class_exists( 'TC_WooCommerce_Bridge' ) ) {
                tickera_bridge_for_woocommerce_fs_dynamically_create_network_menu();
            } else {
                /**
                 * Function: tickera_bridge_for_woocommerce_fs_dynamically_create_network_menu
                 * Issue: Callback error in Network activated.
                 * @since 3.5.4.4
                 */
                add_action( 'woo_bridge_fs_loaded', function () {
                    if ( !woo_bridge_fs()->is_network_active() ) {
                        // If the add-on is not network active, don't do anything.
                        return;
                    }
                    $menu_manager = \FS_Admin_Menu_Manager::instance( 3102, 'plugin', \Tickera\tets_fs()->get_unique_affix() );
                    $tc_fs_show = ( false == tickera_iw_is_wl() ? true : false );
                    $menu_manager->init( array(
                        'slug'    => 'dummy',
                        'contact' => false,
                        'support' => false,
                        'pricing' => false,
                        'account' => $tc_fs_show,
                        'addons'  => $tc_fs_show,
                        'network' => false,
                    ), false );
                } );
            }
        }
    }
}
/**
 * Keep the Tickera parent plugin loaded BEFORE its add-ons.
 *
 * Tickera add-ons (Slack, Pushover, …) instantiate at file-load time and bail
 * unless the parent (\Tickera\tets_fs) is already loaded — they do not re-init
 * on `tets_fs_loaded`. If WordPress loads an add-on before Tickera (e.g. after
 * Tickera was deactivated/reactivated and moved to the end of active_plugins),
 * that add-on's hooks (incl. its Settings tab) never register. Pin Tickera to
 * the top of active_plugins so it always loads first.
 */
if ( !function_exists( 'Tickera\\tickera_ensure_loads_first' ) ) {
    function tickera_ensure_loads_first() {
        if ( !function_exists( 'get_option' ) ) {
            return;
        }
        $self = plugin_basename( __FILE__ );
        // tickera/tickera.php
        $active = (array) get_option( 'active_plugins', array() );
        $idx = array_search( $self, $active, true );
        if ( false !== $idx && $idx > 0 ) {
            unset($active[$idx]);
            array_unshift( $active, $self );
            update_option( 'active_plugins', array_values( $active ) );
        }
    }

    add_action( 'activated_plugin', 'Tickera\\tickera_ensure_loads_first' );
    add_action( 'admin_init', 'Tickera\\tickera_ensure_loads_first' );
}