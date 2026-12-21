<?php
/**
 * Tickera Admin 2026 — design refresh loader.
 *
 * Bundled internal module (loaded via TC::load_tc_addons). Adds a body class and
 * enqueues the 2026 design-system stylesheet on every Tickera admin screen —
 * core screens, Settings, official add-on settings (they live under the Tickera
 * CPT menu), and the onboarding wizard — aligning them with the Tickera 2026 theme.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'TC_Admin_2026' ) ) {

	class TC_Admin_2026 {

		/**
		 * Tickera custom post types. The Tickera admin menu is CPT-based
		 * (edit.php?post_type=tc_events&page=…), so every Tickera + add-on
		 * settings page carries one of these in its screen / query.
		 *
		 * @var string[]
		 */
		private static $cpts = array(
			'tc_events', 'tc_tickets', 'tc_orders', 'tc_templates',
			'tc_api_keys', 'tc_tickets_instances', 'tc_discounts',
		);

		public static function init() {
			add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
			// The onboarding wizard renders its own full-screen <head> and fires
			// this action inside it, so enqueue and print the wizard stylesheet there.
			add_action( 'tickera_admin_print_styles', array( __CLASS__, 'wizard_styles' ) );
		}

		/**
		 * Enqueue and print the wizard stylesheet inside the wizard's custom head.
		 */
		public static function wizard_styles() {
			$url = plugin_dir_url( __FILE__ ) . 'assets/tickera-wizard-2026.css';
			$path = plugin_dir_path( __FILE__ ) . 'assets/tickera-wizard-2026.css';
			$ver = file_exists( $path ) ? filemtime( $path ) : '1.0.0';
			wp_enqueue_style( 'tc-admin-2026-wizard', $url, array(), $ver );
			wp_print_styles( 'tc-admin-2026-wizard' );
		}

		/**
		 * Is the current admin screen a Tickera (or Tickera add-on) screen?
		 *
		 * @return bool
		 */
		public static function is_tickera_screen() {
			if ( function_exists( 'get_current_screen' ) ) {
				$screen = get_current_screen();
				if ( $screen && ! empty( $screen->post_type )
					&& ( in_array( $screen->post_type, self::$cpts, true ) || 0 === strpos( $screen->post_type, 'tc_' ) ) ) {
					return true;
				}
			}

			global $typenow, $plugin_page;

			// Core Tickera CPTs are listed explicitly, but any Tickera/add-on post
			// type follows the `tc_` convention (e.g. tc_speakers), so accept those too.
			$pt = isset( $typenow ) ? sanitize_key( $typenow ) : '';
			if ( $pt && ( in_array( $pt, self::$cpts, true ) || 0 === strpos( $pt, 'tc_' ) ) ) {
				return true;
			}

			// Tickera pages that don't live under the CPT menu (e.g. the
			// onboarding wizard, the Ticket Designer, and stand-alone add-on
			// screens such as Checkinera). All Tickera/add-on admin pages follow
			// the `tc_` / `tc-` page-slug convention, so style any of them.
			$page = isset( $plugin_page ) ? sanitize_key( $plugin_page ) : '';
			$standalone_pages = array( 'tc-installation-wizard' );
			if ( $page && in_array( $page, apply_filters( 'tickera_admin_2026_standalone_pages', $standalone_pages ), true ) ) {
				return true;
			}
			if ( $page && ( 0 === strpos( $page, 'tc_' ) || 0 === strpos( $page, 'tc-' ) ) ) {
				return true;
			}

			return apply_filters( 'tickera_admin_2026_is_tickera_screen', false );
		}

		/**
		 * Add the scoping body class on Tickera screens.
		 *
		 * @param string $classes Space-separated class list.
		 * @return string
		 */
		public static function body_class( $classes ) {
			if ( self::is_tickera_screen() ) {
				$classes .= ' tc-admin-2026';
				if ( self::is_settings_screen() ) {
					$classes .= ' tc26-settings';
				}
			}
			return $classes;
		}

		/**
		 * Enqueue the 2026 design-system stylesheet on Tickera screens.
		 */
		public static function enqueue() {
			self::enqueue_woo_bridge();
			if ( ! self::is_tickera_screen() ) {
				return;
			}
			$url  = plugin_dir_url( __FILE__ ) . 'assets/tickera-admin-2026.css';
			$path = plugin_dir_path( __FILE__ ) . 'assets/tickera-admin-2026.css';
			$ver  = file_exists( $path ) ? filemtime( $path ) : '1.0.0';
			wp_enqueue_style( 'tc-admin-2026', $url, array(), $ver );

			$js_url  = plugin_dir_url( __FILE__ ) . 'assets/tickera-admin-2026.js';
			$js_path = plugin_dir_path( __FILE__ ) . 'assets/tickera-admin-2026.js';
			$js_ver  = file_exists( $js_path ) ? filemtime( $js_path ) : '1.0.0';
			wp_enqueue_script( 'tc-admin-2026', $js_url, array(), $js_ver, true );
			$head = self::page_head();
			if ( $head ) {
				wp_localize_script( 'tc-admin-2026', 'tc26Head', $head );
			}
			// Delete confirmation in the 2026 style (instead of the browser's own box).
			wp_localize_script(
				'tc-admin-2026',
				'tc26Confirm',
				array(
					'title'   => __( 'Delete permanently?', 'tickera-event-ticketing-system' ),
					/* translators: %s: name of the item */
					'named'   => __( '"%s" will be deleted. This cannot be undone.', 'tickera-event-ticketing-system' ),
					'plain'   => __( 'This cannot be undone.', 'tickera-event-ticketing-system' ),
					/* translators: %s: API key title */
					'apiKey'  => __( 'API key "%s" will be deleted. Check-in apps and scanners that use it will stop working.', 'tickera-event-ticketing-system' ),
					/* translators: %d: number of API keys */
					'apiKeys' => __( '%d API keys will be deleted. Check-in apps and scanners that use them will stop working.', 'tickera-event-ticketing-system' ),
					'delete'  => __( 'Delete', 'tickera-event-ticketing-system' ),
					'cancel'  => __( 'Cancel', 'tickera-event-ticketing-system' ),
				)
			);

			$dir = plugin_dir_path( __FILE__ ) . 'assets/';
			$base = plugin_dir_url( __FILE__ ) . 'assets/';
			/* Add-ons that draw their own screens in the new style (body class tc26-settings) reuse these tokens, cards and header. */
			wp_register_style( 'tc-settings-2026', $base . 'settings-2026.css', array( 'tc-admin-2026' ), file_exists( $dir . 'settings-2026.css' ) ? filemtime( $dir . 'settings-2026.css' ) : '1.0.0' );

			if ( self::is_settings_screen() ) {
				wp_enqueue_style( 'tc-settings-2026' );
				wp_enqueue_script( 'tc-settings-2026', $base . 'settings-2026.js', array( 'tc-admin-2026' ), file_exists( $dir . 'settings-2026.js' ) ? filemtime( $dir . 'settings-2026.js' ) : '1.0.0', true );
				wp_localize_script( 'tc-settings-2026', 'tc26Settings', array(
					'i18n' => array(
						'settings'     => __( 'Settings', 'tickera-event-ticketing-system' ),
						'settingsWord' => _x( 'settings', 'second word of the settings page title, shown in italics', 'tickera-event-ticketing-system' ),
						'nav'          => __( 'Settings sections', 'tickera-event-ticketing-system' ),
						'gStore'       => __( 'Store', 'tickera-event-ticketing-system' ),
						'gSell'        => __( 'Selling', 'tickera-event-ticketing-system' ),
						'gCheckin'     => __( 'Check-in', 'tickera-event-ticketing-system' ),
						'gConnect'     => __( 'Integrations', 'tickera-event-ticketing-system' ),
						'gAddons'      => __( 'Add-ons', 'tickera-event-ticketing-system' ),
						'gTools'       => __( 'Tools', 'tickera-event-ticketing-system' ),
						'saved'        => __( 'All changes saved', 'tickera-event-ticketing-system' ),
						'unsaved'      => __( 'Unsaved changes', 'tickera-event-ticketing-system' ),
						'discard'      => __( 'Discard', 'tickera-event-ticketing-system' ),
						'apiConnTitle' => __( 'Connect the check-in app', 'tickera-event-ticketing-system' ),
						'yourUrl'      => __( 'Your site URL', 'tickera-event-ticketing-system' ),
						'copyUrl'      => __( 'Copy URL', 'tickera-event-ticketing-system' ),
						'addKey'       => __( 'Add API key', 'tickera-event-ticketing-system' ),
						'searchKeys'   => __( 'Search API keys', 'tickera-event-ticketing-system' ),
						'search'       => __( 'Search', 'tickera-event-ticketing-system' ),
						'toAttendees'  => __( 'To attendees', 'tickera-event-ticketing-system' ),
						'toBuyers'     => __( 'To buyers', 'tickera-event-ticketing-system' ),
						'toYou'        => __( 'To you', 'tickera-event-ticketing-system' ),
						'general'      => __( 'General', 'tickera-event-ticketing-system' ),
						'on'           => __( 'On', 'tickera-event-ticketing-system' ),
						'off'          => __( 'Off', 'tickera-event-ticketing-system' ),
					),
					'meta' => self::settings_menu_meta(),
				) );
			}
		}

		/**
		 * Icon, group and one-line description for each Settings tab.
		 *
		 * Core only describes its own tabs. Add-ons describe theirs through the
		 * `tickera_settings_menu_meta` filter:
		 *
		 *     add_filter( 'tickera_settings_menu_meta', function ( $meta ) {
		 *         $meta['my_tab'] = array(
		 *             'group' => 'connect', // store | sell | checkin | connect | tools | addons
		 *             'icon'  => '<svg viewBox="0 0 24 24">...</svg>', // 24x24, stroke="currentColor"
		 *             'desc'  => __( 'What this tab is for.', 'my-addon' ),
		 *         );
		 *         return $meta;
		 *     } );
		 *
		 * A tab without an entry gets a generic icon and goes to the "Add-ons" group.
		 *
		 * @return array
		 */
		public static function settings_menu_meta() {
			$svg = function ( $d ) {
				return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
			};
			$meta = array(
				'general'                   => array( 'group' => 'store', 'icon' => $svg( '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>' ), 'desc' => __( 'Store basics: attendee fields, currency, taxes and how events and tickets behave.', 'tickera-event-ticketing-system' ) ),
				'gateways'                  => array( 'group' => 'store', 'icon' => $svg( '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 10h18M7 15h3"/>' ), 'desc' => __( 'Choose how buyers pay. The money goes straight to your account.', 'tickera-event-ticketing-system' ) ),
				'email'                     => array( 'group' => 'store', 'icon' => $svg( '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>' ), 'desc' => __( 'Every message Tickera sends to attendees, buyers and you. Turn each one on or off and edit what it says.', 'tickera-event-ticketing-system' ) ),
				'appearance'                => array( 'group' => 'store', 'icon' => $svg( '<path d="M12 3a9 9 0 1 0 0 18c1.2 0 2-.8 2-2 0-.6-.3-1-.6-1.4-.3-.4-.6-.8-.6-1.4 0-1.1.9-2 2-2H17a4 4 0 0 0 4-4c0-4-4-7.2-9-7.2z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="15" cy="7.5" r="1"/>' ), 'desc' => __( 'How Tickera looks on your site: event pages, tickets table, cart and checkout.', 'tickera-event-ticketing-system' ) ),
				'api'                       => array( 'group' => 'checkin', 'icon' => $svg( '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3M18 5l2 2"/>' ), 'desc' => __( 'API keys for the check-in apps and other integrations.', 'tickera-event-ticketing-system' ) ),
				'tickera_export_mixed_data' => array( 'group' => 'tools', 'icon' => $svg( '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M13 12v6M10 15l3 3 3-3"/>' ), 'desc' => __( 'Export attendee lists to PDF, one event at a time.', 'tickera-event-ticketing-system' ) ),
				'tickera_system_info'       => array( 'group' => 'tools', 'icon' => $svg( '<rect x="4" y="4" width="16" height="7" rx="2"/><rect x="4" y="13" width="16" height="7" rx="2"/><path d="M8 7.5h.01M8 16.5h.01"/>' ), 'desc' => __( 'Your server and WordPress details, handy when you contact support.', 'tickera-event-ticketing-system' ) ),
				'tickera_delete_info'       => array( 'group' => 'tools', 'icon' => $svg( '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>' ), 'desc' => __( 'Permanently remove data stored by Tickera and its add-ons.', 'tickera-event-ticketing-system' ) ),
			);
			$meta = (array) apply_filters( 'tickera_settings_menu_meta', $meta );
			$out = array();
			foreach ( $meta as $key => $m ) {
				if ( ! is_array( $m ) ) {
					continue;
				}
				$out[ sanitize_key( $key ) ] = array(
					'group' => isset( $m['group'] ) ? sanitize_key( $m['group'] ) : 'addons',
					'icon'  => isset( $m['icon'] ) ? self::kses_svg( $m['icon'] ) : '',
					'desc'  => isset( $m['desc'] ) ? wp_strip_all_tags( $m['desc'] ) : '',
				);
			}
			return $out;
		}

		/**
		 * Keep only simple inline SVG markup (shapes, no scripts or event handlers).
		 *
		 * @param string $svg SVG markup.
		 * @return string
		 */
		private static function kses_svg( $svg ) {
			$attrs  = array( 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'd' => true, 'cx' => true, 'cy' => true, 'r' => true, 'x' => true, 'y' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'points' => true, 'aria-hidden' => true, 'xmlns' => true, 'transform' => true, 'opacity' => true );
			$allowed = array();
			foreach ( array( 'svg', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse', 'g' ) as $tag ) {
				$allowed[ $tag ] = $attrs;
			}
			return wp_kses( (string) $svg, $allowed );
		}

		/**
		 * Page header (eyebrow, title with an italic word, one-line description) for the current screen.
		 *
		 * Core describes its own screens; add-ons describe theirs through the
		 * `tickera_admin_2026_page_head` filter, keyed by screen id:
		 *
		 *     add_filter( 'tickera_admin_2026_page_head', function ( $heads ) {
		 *         $heads['edit-tc_speakers'] = array(
		 *             'eyebrow' => __( 'Events', 'my-domain' ),
		 *             'title'   => __( 'Event', 'my-domain' ),
		 *             'em'      => __( 'speakers', 'my-domain' ), // shown in italics after the title
		 *             'desc'    => __( 'People who speak or perform at your events.', 'my-domain' ),
		 *             'empty'   => __( 'Add your first speaker.', 'my-domain' ), // optional, shown when the list is empty
		 *         );
		 *         return $heads;
		 *     } );
		 *
		 * Screens nobody describes keep their own heading.
		 *
		 * @return array|null
		 */
		public static function page_head() {
			if ( ! function_exists( 'get_current_screen' ) ) {
				return null;
			}
			$screen = get_current_screen();
			if ( ! $screen ) {
				return null;
			}
			$d = 'tickera-event-ticketing-system';
			$heads = array(
				'edit-tc_events' => array(
					'eyebrow' => __( 'Events', $d ),
					'title'   => __( 'All', $d ),
					'em'      => _x( 'events', 'page title, second word in italics', $d ),
					'desc'    => __( 'Create events, follow ticket sales and see what is coming up next.', $d ),
					'empty'   => __( 'Create your first event, add ticket types and start selling.', $d ),
				),
				'edit-event_category' => array(
					'eyebrow' => __( 'Events', $d ),
					'title'   => __( 'Event', $d ),
					'em'      => _x( 'categories', 'page title, second word in italics', $d ),
					'desc'    => __( 'Group your events so buyers can browse and filter them.', $d ),
					'empty'   => __( 'Use the form to add your first category.', $d ),
				),
				'edit-tc_tickets_instances' => array(
					'eyebrow' => __( 'Sales', $d ),
					'title'   => __( 'Attendees', $d ),
					'em'      => _x( '& tickets', 'page title, second word in italics', $d ),
					'desc'    => __( 'Every ticket sold, who holds it and whether they have checked in.', $d ),
					'empty'   => __( 'Tickets show up here as soon as someone buys one.', $d ),
				),
				'tc_events_page_tc_ticket_templates' => array(
					'eyebrow' => __( 'Tickets', $d ),
					'title'   => __( 'Ticket', $d ),
					'em'      => _x( 'templates', 'page title, second word in italics', $d ),
					'desc'    => __( 'PDF ticket layouts from earlier versions. New tickets are designed in the Ticket Designer.', $d ),
				),
				'tc_events_page_tc_discount_codes' => array(
					'eyebrow' => __( 'Selling', $d ),
					'title'   => __( 'Discount', $d ),
					'em'      => _x( 'codes', 'page title, second word in italics', $d ),
					'desc'    => __( 'Codes that take an amount or a percentage off tickets, with limits and an end date.', $d ),
				),
				'tc_events_page_tc_barcode_reader' => array(
					'eyebrow' => __( 'Check-in', $d ),
					'title'   => __( 'Barcode', $d ),
					'em'      => _x( 'reader', 'page title, second word in italics', $d ),
					'desc'    => __( 'Check attendees in from this computer with a USB scanner or by typing the ticket code.', $d ),
				),
				'tc_events_page_tickera-event-ticketing-system-addons' => array(
					'eyebrow' => __( 'Tickera', $d ),
					'title'   => __( 'Add-', $d ),
					'em'      => _x( 'ons', 'page title, second word in italics', $d ),
					'desc'    => __( 'Official add-ons for seating, custom forms, exports, check-in and more.', $d ),
				),
			);
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which header to show.
			$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
			if ( '' === $action ) {
				$heads['tc_events_page_tc-ticket-designer'] = array(
					'eyebrow' => __( 'Tickets', $d ),
					'title'   => __( 'Ticket', $d ),
					'em'      => _x( 'designer', 'page title, second word in italics', $d ),
					'desc'    => __( 'Design the PDF ticket your buyers receive, then assign it to ticket types.', $d ),
				);
			}
			$heads = apply_filters( 'tickera_admin_2026_page_head', $heads, $screen );
			if ( empty( $heads[ $screen->id ] ) || ! is_array( $heads[ $screen->id ] ) ) {
				return null;
			}
			$h = $heads[ $screen->id ];
			return array(
				'eyebrow' => isset( $h['eyebrow'] ) ? wp_strip_all_tags( $h['eyebrow'] ) : '',
				'title'   => isset( $h['title'] ) ? wp_strip_all_tags( $h['title'] ) : '',
				'em'      => isset( $h['em'] ) ? wp_strip_all_tags( $h['em'] ) : '',
				'desc'    => isset( $h['desc'] ) ? wp_strip_all_tags( $h['desc'] ) : '',
				'empty'   => isset( $h['empty'] ) ? wp_strip_all_tags( $h['empty'] ) : '',
				'search'  => __( 'Search', 'tickera-event-ticketing-system' ),
				'i18n'    => array(
					'all'       => __( 'All', 'tickera-event-ticketing-system' ),
					'active'    => __( 'Active', 'tickera-event-ticketing-system' ),
					'inactive'  => __( 'Inactive', 'tickera-event-ticketing-system' ),
					'available' => __( 'Not installed', 'tickera-event-ticketing-system' ),
					'findAddon' => __( 'Find an add-on', 'tickera-event-ticketing-system' ),
					/* translators: %s: what was typed in the add-on search */
					'noAddon'   => __( 'No add-on matches "%s".', 'tickera-event-ticketing-system' ),
					'filter'    => __( 'Show add-ons', 'tickera-event-ticketing-system' ),
				),
			);
		}

		/**
		 * Tickera > Settings.
		 *
		 * @return bool
		 */
		public static function is_settings_screen() {
			global $plugin_page;
			return isset( $plugin_page ) && 'tc_settings' === $plugin_page;
		}

		/**
		 * Bridge for WooCommerce: tidy the Tickera fields on the product screen.
		 */
		public static function enqueue_woo_bridge() {
			if ( ! function_exists( 'get_current_screen' ) ) {
				return;
			}
			$screen = get_current_screen();
			$screens = array( 'product', 'shop_order', 'woocommerce_page_wc-orders' );
			if ( ! $screen || ! in_array( $screen->id, $screens, true ) ) {
				return;
			}
			if ( ! apply_filters( 'tc_bridge_for_woocommerce_is_active', false ) ) {
				return;
			}
			$url  = plugin_dir_url( __FILE__ ) . 'assets/woo-bridge-2026.css';
			$path = plugin_dir_path( __FILE__ ) . 'assets/woo-bridge-2026.css';
			$ver  = file_exists( $path ) ? filemtime( $path ) : '1.0.0';
			wp_enqueue_style( 'tc-woo-bridge-2026', $url, array(), $ver );
			if ( 'product' !== $screen->id ) {
				$js_url  = plugin_dir_url( __FILE__ ) . 'assets/woo-bridge-2026.js';
				$js_path = plugin_dir_path( __FILE__ ) . 'assets/woo-bridge-2026.js';
				$js_ver  = file_exists( $js_path ) ? filemtime( $js_path ) : '1.0.0';
				wp_enqueue_script( 'tc-woo-bridge-2026', $js_url, array( 'jquery' ), $js_ver, true );
				wp_localize_script( 'tc-woo-bridge-2026', 'tc26Bridge', array(
					'editUrl'  => admin_url( 'post.php?action=edit&post=' ),
					'tickets'  => __( 'tickets', 'tickera-event-ticketing-system' ),
					'ticket'   => __( 'ticket', 'tickera-event-ticketing-system' ),
					'clickEdit'=> __( 'Click to edit', 'tickera-event-ticketing-system' ),
				) );
			}
		}
	}

	TC_Admin_2026::init();
}
