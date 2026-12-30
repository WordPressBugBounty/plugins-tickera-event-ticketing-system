<?php
/**
 * Tickera > Get started (2026): the onboarding, in place of the installation wizard.
 *
 * A setup checklist in four groups (Basics, Your first event, Selling, Event
 * day) that reads the site as it is and ticks done steps by itself. The few
 * settings the wizard used to ask for are done right here, with the same
 * options and functions the wizard used:
 *   - how you sell: Tickera's own checkout or WooCommerce (tickera_wizard_mode),
 *   - currency and taxes (tickera_general_setting, standalone only),
 *   - the Tickera pages ($tc->create_pages(), standalone only).
 *
 * The wizard's files stay (add-ons may hook into them), but every way into the
 * wizard now opens this page. Sites that finished or skipped the wizard are
 * never redirected; nothing is changed on them.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Welcome_2026' ) ) {

	class TC_Welcome_2026 {

		const SLUG = 'tc_welcome';

		/** The plugins screen was about to open the wizard: open Get started instead. */
		protected static $redirect = false;

		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'menu' ), 99 );
			add_filter( 'tickera_admin_2026_page_head', array( __CLASS__, 'page_head' ) );
			add_filter( 'tickera_admin_2026_standalone_pages', array( __CLASS__, 'standalone' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );

			// In place of the wizard.
			add_action( 'admin_init', array( __CLASS__, 'wizard_page' ), 1 );
			add_action( 'admin_init', array( __CLASS__, 'before_activation_redirect' ), 9 );
			add_action( 'admin_init', array( __CLASS__, 'after_activation_redirect' ), 11 );

			// Settings saved on the page.
			add_action( 'admin_post_tc_welcome_mode', array( __CLASS__, 'save_mode' ) );
			add_action( 'admin_post_tc_welcome_money', array( __CLASS__, 'save_money' ) );
			add_action( 'admin_post_tc_welcome_pages', array( __CLASS__, 'create_pages' ) );
		}

		public static function url( $anchor = '' ) {
			return admin_url( 'edit.php?post_type=tc_events&page=' . self::SLUG ) . ( $anchor ? '#' . $anchor : '' );
		}

		public static function menu() {
			add_submenu_page(
				'edit.php?post_type=tc_events',
				__( 'Get started', 'tickera-event-ticketing-system' ),
				__( 'Get started', 'tickera-event-ticketing-system' ),
				'manage_options',
				self::SLUG,
				array( __CLASS__, 'render' )
			);
		}

		public static function page_head( $heads ) {
			$heads[ 'tc_events_page_' . self::SLUG ] = array(
				'eyebrow' => __( 'Tickera', 'tickera-event-ticketing-system' ),
				'title'   => __( 'Get', 'tickera-event-ticketing-system' ),
				'em'      => _x( 'started', 'page title, second word in italics', 'tickera-event-ticketing-system' ),
				'desc'    => __( 'Everything you need to sell your first tickets, in order. Done steps are ticked by themselves.', 'tickera-event-ticketing-system' ),
			);
			return $heads;
		}

		public static function standalone( $pages ) {
			$pages[] = self::SLUG;
			return $pages;
		}

		public static function assets() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which assets load.
			if ( ! isset( $_GET['page'] ) || self::SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
				return;
			}
			$path = __DIR__ . '/assets/welcome-2026.css';
			wp_enqueue_style( 'tc-welcome-2026', plugins_url( 'assets/welcome-2026.css', __FILE__ ), array(), file_exists( $path ) ? (string) filemtime( $path ) : '1.0.0' );
		}

		/* ------------------------------------------------------------------ */
		/* In place of the wizard                                             */
		/* ------------------------------------------------------------------ */

		/** Any link to the wizard opens Get started (Freemius first path, old notices, bookmarks). */
		public static function wizard_page() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing.
			if ( isset( $_GET['page'] ) && 'tc-installation-wizard' === sanitize_key( wp_unslash( $_GET['page'] ) ) && current_user_can( 'manage_options' ) ) {
				self::mark_wizard_done();
				wp_safe_redirect( self::url() );
				exit;
			}
		}

		/**
		 * Tickera opens the wizard from the plugins screen until it is finished.
		 * Mark it finished first (so Tickera runs its setup and does not redirect),
		 * then open Get started once, after Tickera's own setup has run.
		 */
		public static function before_activation_redirect() {
			global $pagenow;
			if ( 'plugins.php' !== $pagenow || is_network_admin() || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
				return;
			}
			if ( ! in_array( get_option( 'tickera_wizard_step' ), array( 'finish', 'skipped' ), true ) ) {
				self::mark_wizard_done();
				self::$redirect = true;
			}
		}

		public static function after_activation_redirect() {
			if ( self::$redirect ) {
				self::$redirect = false;
				wp_safe_redirect( self::url() );
				exit;
			}
		}

		protected static function mark_wizard_done() {
			if ( ! in_array( get_option( 'tickera_wizard_step' ), array( 'finish', 'skipped' ), true ) ) {
				update_option( 'tickera_wizard_step', 'finish' );
			}
		}

		/* ------------------------------------------------------------------ */
		/* Saving                                                             */
		/* ------------------------------------------------------------------ */

		protected static function guard( $action ) {
			check_admin_referer( $action );
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'tickera-event-ticketing-system' ), 403 );
			}
		}

		protected static function back( $anchor, $notice ) {
			wp_safe_redirect( add_query_arg( 'tc_done', $notice, self::url() ) . '#' . $anchor );
			exit;
		}

		public static function save_mode() {
			self::guard( 'tc_welcome_mode' );
			$mode = isset( $_POST['mode'] ) && 'wc' === sanitize_key( wp_unslash( $_POST['mode'] ) ) ? 'wc' : 'sa';
			update_option( 'tickera_wizard_mode', $mode );
			self::back( 'tcw-mode', 'mode' );
		}

		/** Same fields and the same option as the wizard's "Settings" step. */
		public static function save_money() {
			self::guard( 'tc_welcome_money' );
			$s = get_option( 'tickera_general_setting', array() );
			$s = is_array( $s ) ? $s : array();
			foreach ( array( 'currencies', 'currency_symbol', 'currency_position', 'price_format', 'show_tax_rate', 'tax_rate', 'tax_inclusive', 'tax_label' ) as $k ) {
				if ( isset( $_POST[ $k ] ) ) {
					$s[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ) );
				}
			}
			$s['show_tax_rate'] = isset( $s['show_tax_rate'] ) && 'yes' === $s['show_tax_rate'] ? 'yes' : 'no';
			$s['tax_inclusive'] = isset( $s['tax_inclusive'] ) && 'yes' === $s['tax_inclusive'] ? 'yes' : 'no';
			// Only the fields of this form were sanitized and changed; other keys (add-ons) stay as they are.
			update_option( 'tickera_general_setting', $s );
			self::back( 'tcw-money', 'money' );
		}

		/** Same as the wizard's "Pages setup" step. */
		public static function create_pages() {
			global $tc;
			self::guard( 'tc_welcome_pages' );
			if ( $tc && method_exists( $tc, 'create_pages' ) ) {
				$tc->create_pages();
				$s                                    = get_option( 'tickera_general_setting', array() );
				$s                                    = is_array( $s ) ? $s : array();
				$s['tc_process_payment_use_virtual'] = 'no';
				$s['tc_ipn_page_use_virtual']        = 'no';
				update_option( 'tickera_general_setting', $s );
			}
			self::back( 'tcw-pages', 'pages' );
		}

		/* ------------------------------------------------------------------ */
		/* What is set up                                                     */
		/* ------------------------------------------------------------------ */

		protected static function is_bridge() {
			return (bool) tickera_apply_filters( 'tickera_bridge_for_woocommerce_is_active', false );
		}

		protected static function plugin_state( $file ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$installed = get_plugins();
			return isset( $installed[ $file ] ) ? ( is_plugin_active( $file ) ? 'active' : 'inactive' ) : 'missing';
		}

		protected static function count_posts( $args ) {
			$q = new \WP_Query(
				array_merge(
					array(
						'posts_per_page'         => 1,
						'fields'                 => 'ids',
						'no_found_rows'          => false,
						'update_post_meta_cache' => false,
						'update_post_term_cache' => false,
					),
					$args
				)
			);
			return (int) $q->found_posts;
		}

		/** Tickera pages the shop needs (cart, payment, confirmation, order details): missing ones. */
		protected static function missing_pages() {
			$need    = array(
				'tickera_cart_page_id'         => __( 'Cart', 'tickera-event-ticketing-system' ),
				'tickera_payment_page_id'      => __( 'Payment', 'tickera-event-ticketing-system' ),
				'tickera_confirmation_page_id' => __( 'Payment Confirmation', 'tickera-event-ticketing-system' ),
				'tickera_order_page_id'        => __( 'Order Details', 'tickera-event-ticketing-system' ),
			);
			$missing = array();
			foreach ( $need as $option => $label ) {
				$id = (int) get_option( $option );
				if ( ! $id || 'publish' !== get_post_status( $id ) ) {
					$missing[] = $label;
				}
			}
			return $missing;
		}

		/**
		 * Groups of steps. Each step: key, title, text, done (true|false|null), status, link, button, optional, form (callable).
		 *
		 * @return array
		 */
		public static function groups() {
			global $tc;
			$d      = 'tickera-event-ticketing-system';
			$bridge = self::is_bridge();
			$mode   = $bridge ? 'wc' : (string) get_option( 'tickera_wizard_mode', '' );
			$woo    = 'wc' === $mode;

			/* Basics */
			$basics = array();
			$basics[] = array(
				'key'    => 'mode',
				'title'  => __( 'Choose how you sell', $d ),
				'text'   => $bridge
					? __( 'You sell through WooCommerce: tickets are WooCommerce products and buyers use its cart and checkout.', $d )
					: __( "Tickera's own cart and checkout, or WooCommerce with the Bridge for WooCommerce add-on.", $d ),
				'done'   => '' !== $mode,
				'status' => $bridge ? __( 'WooCommerce (Bridge for WooCommerce is active)', $d ) : ( 'wc' === $mode ? __( 'WooCommerce', $d ) : ( 'sa' === $mode ? __( "Tickera's own checkout", $d ) : '' ) ),
				'form'   => $bridge ? null : array( __CLASS__, 'form_mode' ),
			);
			if ( $woo && ! $bridge ) {
				$state    = self::plugin_state( 'bridge-for-woocommerce/bridge-for-woocommerce.php' );
				$basics[] = array(
					'key'    => 'bridge',
					'title'  => __( 'Turn on Bridge for WooCommerce', $d ),
					'text'   => __( 'Selling through WooCommerce needs WooCommerce and the Bridge for WooCommerce add-on, both active.', $d ),
					'done'   => false,
					'status' => 'inactive' === $state ? __( 'Installed, not active', $d ) : __( 'Not installed', $d ),
					'link'   => 'inactive' === $state ? admin_url( 'plugins.php?plugin_status=inactive' ) : 'https://tickera.com/addons/bridge-for-woocommerce/',
					'button' => 'inactive' === $state ? __( 'Activate it', $d ) : __( 'Get the add-on', $d ),
					'blank'  => 'inactive' !== $state,
				);
			}
			if ( ! $woo ) {
				$money    = get_option( 'tickera_general_setting', array() );
				$currency = is_array( $money ) && ! empty( $money['currencies'] ) ? (string) $money['currencies'] : '';
				$taxes    = is_array( $money ) && isset( $money['show_tax_rate'] ) && 'yes' === $money['show_tax_rate'];
				$basics[] = array(
					'key'    => 'money',
					'title'  => __( 'Set your currency and taxes', $d ),
					'text'   => __( 'How prices look on your site and whether tax is added to them.', $d ),
					'done'   => '' !== $currency,
					/* translators: 1: currency code, 2: "with tax 20%" or "no tax" */
					'status' => '' !== $currency ? sprintf( __( '%1$s, %2$s', $d ), $currency, $taxes ? sprintf( /* translators: %s: tax rate */ __( 'tax %s%%', $d ), isset( $money['tax_rate'] ) ? $money['tax_rate'] : '0' ) : __( 'no tax', $d ) ) : '',
					'form'   => array( __CLASS__, 'form_money' ),
				);
				$missing  = self::missing_pages();
				$basics[] = array(
					'key'    => 'pages',
					'title'  => __( 'Create the ticket pages', $d ),
					'text'   => __( 'Cart, payment, payment confirmation and order details: the pages buyers go through. Made for you in one click.', $d ),
					'done'   => ! $missing,
					/* translators: %s: list of page names */
					'status' => $missing ? sprintf( __( 'Missing: %s', $d ), implode( ', ', $missing ) ) : __( 'All pages are in place', $d ),
					'form'   => $missing ? array( __CLASS__, 'form_pages' ) : null,
					'link'   => $missing ? '' : admin_url( 'edit.php?post_type=tc_events&page=tc_settings&tab=general' ),
					'button' => $missing ? '' : __( 'Page settings', $d ),
				);
			} elseif ( $bridge ) {
				$basics[] = array(
					'key'    => 'money',
					'title'  => __( 'Currency and taxes', $d ),
					'text'   => __( 'With WooCommerce, prices, currency and taxes come from WooCommerce.', $d ),
					'done'   => true,
					/* translators: %s: currency code */
					'status' => function_exists( 'get_woocommerce_currency' ) ? sprintf( __( 'Currency: %s', $d ), get_woocommerce_currency() ) : '',
					'link'   => admin_url( 'admin.php?page=wc-settings' ),
					'button' => __( 'WooCommerce settings', $d ),
				);
			}

			/* Your first event */
			$events = self::count_posts( array( 'post_type' => 'tc_events', 'post_status' => 'publish' ) );
			$types  = $bridge
				? self::count_posts(
					array(
						'post_type'   => 'product',
						'post_status' => 'publish',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Ticket products.
						'meta_key'    => '_tc_is_ticket',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Ticket products.
						'meta_value'  => 'yes',
					)
				)
				: self::count_posts( array( 'post_type' => 'tc_tickets', 'post_status' => 'publish' ) );
			$event = array(
				array(
					'key'    => 'event',
					'title'  => __( 'Create your first event', $d ),
					'text'   => __( 'Name, date and place. A weekly class or a nightly show can repeat, with the Recurring Events add-on.', $d ),
					'done'   => $events > 0,
					/* translators: %s: number of events */
					'status' => $events ? sprintf( _n( '%s event published', '%s events published', $events, $d ), number_format_i18n( $events ) ) : '',
					'link'   => $events ? admin_url( 'edit.php?post_type=tc_events' ) : admin_url( 'post-new.php?post_type=tc_events' ),
					'button' => $events ? __( 'See events', $d ) : __( 'Create an event', $d ),
				),
				array(
					'key'    => 'tickets',
					'title'  => __( 'Add ticket types', $d ),
					'text'   => $woo
						? __( 'Tickets are WooCommerce products: make a product, tick "Product is a Ticket" and pick the event.', $d )
						: __( 'Standard, VIP, early bird: a price and how many there are for each.', $d ),
					'done'   => $types > 0,
					/* translators: %s: number of ticket types */
					'status' => $types ? sprintf( _n( '%s ticket type', '%s ticket types', $types, $d ), number_format_i18n( $types ) ) : '',
					'link'   => $woo ? admin_url( 'post-new.php?post_type=product' ) : admin_url( 'edit.php?post_type=tc_tickets' ),
					'button' => __( 'Add ticket types', $d ),
				),
				array(
					'key'      => 'design',
					'title'    => __( 'Design your ticket', $d ),
					'text'     => __( 'The PDF ticket your buyers get: your logo, colours and the QR code for the door.', $d ),
					'done'     => null,
					'status'   => __( 'Optional: a ready design is used until you change it', $d ),
					'link'     => admin_url( 'edit.php?post_type=tc_events&page=tc-ticket-designer' ),
					'button'   => __( 'Open the designer', $d ),
					'optional' => true,
				),
			);

			/* Selling */
			if ( $bridge ) {
				$gateways = function_exists( 'WC' ) && WC()->payment_gateways() ? count( WC()->payment_gateways()->get_available_payment_gateways() ) : 0;
				$pay_link = admin_url( 'admin.php?page=wc-settings&tab=checkout' );
			} else {
				$gateways = ( $tc && method_exists( $tc, 'active_payment_gateways' ) ) ? (int) $tc->active_payment_gateways() : 0;
				$pay_link = admin_url( 'edit.php?post_type=tc_events&page=tc_settings&tab=gateways' );
			}
			$sold    = self::count_posts( array( 'post_type' => 'tc_tickets_instances', 'post_status' => 'publish' ) );
			$selling = array(
				array(
					'key'    => 'payments',
					'title'  => __( 'Get paid', $d ),
					'text'   => $woo
						? __( 'Buyers pay through your WooCommerce checkout: switch on at least one payment method.', $d )
						: __( 'Switch on a payment gateway, such as Stripe or PayPal, so buyers can pay for their tickets.', $d ),
					'done'   => $gateways > 0,
					/* translators: %s: number of payment methods */
					'status' => $gateways ? sprintf( _n( '%s payment method on', '%s payment methods on', $gateways, $d ), number_format_i18n( $gateways ) ) : '',
					'link'   => $woo && ! $bridge ? '' : $pay_link,
					'button' => __( 'Payment settings', $d ),
				),
				array(
					'key'    => 'sale',
					'title'  => __( 'Sell your first ticket', $d ),
					'text'   => __( 'Open the event page and buy a ticket yourself: you see exactly what your buyers see, e-mail included.', $d ),
					'done'   => $sold > 0,
					/* translators: %s: number of tickets */
					'status' => $sold ? sprintf( _n( '%s ticket issued', '%s tickets issued', $sold, $d ), number_format_i18n( $sold ) ) : '',
					'link'   => $sold ? admin_url( 'edit.php?post_type=tc_events&page=tc_analytics' ) : admin_url( 'edit.php?post_type=tc_events' ),
					'button' => $sold ? __( 'See analytics', $d ) : __( 'Open an event', $d ),
				),
			);

			/* Event day */
			$keys  = self::count_posts( array( 'post_type' => 'tc_api_keys', 'post_status' => 'publish' ) );
			$check = self::plugin_state( 'checkinera-premium/index.php' );
			$door  = array(
				array(
					'key'    => 'checkin',
					'title'  => __( 'Create a check-in key', $d ),
					'text'   => __( 'An API key lets a phone or this computer check tickets in, for one event or all of them.', $d ),
					'done'   => $keys > 0,
					/* translators: %s: number of keys */
					'status' => $keys ? sprintf( _n( '%s check-in key', '%s check-in keys', $keys, $d ), number_format_i18n( $keys ) ) : '',
					'link'   => admin_url( 'edit.php?post_type=tc_events&page=tc_settings&tab=api' ),
					'button' => __( 'Check-in keys', $d ),
				),
				array(
					'key'      => 'apps',
					'title'    => __( 'Pick how you scan at the door', $d ),
					'text'     => __( 'Free: the Barcode Reader in Tickera, with a USB scanner on this computer. Premium: the Checkinera check-in app on any phone, tablet or computer, with the camera, also offline.', $d ),
					'done'     => null,
					'status'   => 'active' === $check ? __( 'Checkinera is active', $d ) : __( 'Optional', $d ),
					'link'     => 'active' === $check ? admin_url( 'admin.php?page=tc_admin_checkinera' ) : admin_url( 'edit.php?post_type=tc_events&page=tc_barcode_reader' ),
					'button'   => 'active' === $check ? __( 'Open Checkinera', $d ) : __( 'Open the Barcode Reader', $d ),
					'optional' => true,
					'links'    => array(
						array( __( 'checkinera.com', $d ), 'https://checkinera.com/' ),
						'active' === $check
							? array( __( 'Web app', $d ), admin_url( 'admin.php?page=tc_admin_checkinera' ) )
							: array( __( 'About Checkinera', $d ), 'https://tickera.com/addons/checkinera/' ),
					),
				),
			);

			return array(
				array( 'title' => __( 'Basics', $d ), 'steps' => $basics ),
				array( 'title' => __( 'Your first event', $d ), 'steps' => $event ),
				array( 'title' => __( 'Selling', $d ), 'steps' => $selling ),
				array( 'title' => __( 'Event day', $d ), 'steps' => $door ),
			);
		}

		/** All steps in order (flat). */
		public static function steps() {
			$out = array();
			foreach ( self::groups() as $g ) {
				foreach ( $g['steps'] as $s ) {
					$out[] = $s;
				}
			}
			return $out;
		}

		/**
		 * Official add-ons worth knowing about: installed ones link to their screen.
		 *
		 * @return array
		 */
		public static function addons() {
			$d    = 'tickera-event-ticketing-system';
			$list = array(
				array( 'tickera-recurring-events/tickera-recurring-events.php', __( 'Recurring Events', $d ), __( 'One event, every date: weekly classes, nightly shows, time slots.', $d ), admin_url( 'edit.php?post_type=tc_events' ) ),
				array( 'seating-charts/seating-charts.php', __( 'Seating Charts', $d ), __( 'Draw your venue and let buyers pick their seats.', $d ), admin_url( 'edit.php?post_type=tc_seat_charts' ) ),
				array( 'checkinera-premium/index.php', __( 'Checkinera', $d ), __( 'Check-in app for phones, tablets and computers, works offline.', $d ), admin_url( 'admin.php?page=tc_admin_checkinera' ) ),
				array( 'bridge-for-woocommerce/bridge-for-woocommerce.php', __( 'Bridge for WooCommerce', $d ), __( 'Sell tickets as WooCommerce products, with its checkout and payments.', $d ), admin_url( 'edit.php?post_type=product' ) ),
				array( 'custom-forms/tickera-custom-forms.php', __( 'Custom Forms', $d ), __( 'Ask buyers and attendees for anything you need.', $d ), admin_url( 'edit.php?post_type=tc_events&page=tc_custom_fields' ) ),
				array( 'csv-export/index.php', __( 'CSV Export', $d ), __( 'Attendee lists for spreadsheets, per event and per date.', $d ), admin_url( 'edit.php?post_type=tc_events&page=tc_export_csv_mix' ) ),
			);
			$out  = array();
			foreach ( $list as $a ) {
				list( $file, $name, $text, $link ) = $a;
				$state = self::plugin_state( $file );
				$out[] = array(
					'name'  => $name,
					'text'  => $text,
					'state' => $state,
					'link'  => 'active' === $state ? $link : ( 'inactive' === $state ? admin_url( 'plugins.php?plugin_status=inactive' ) : 'https://tickera.com/tickera-events-add-ons/' ),
				);
			}
			return $out;
		}

		/* ------------------------------------------------------------------ */
		/* Forms                                                              */
		/* ------------------------------------------------------------------ */

		public static function form_mode() {
			$mode = (string) get_option( 'tickera_wizard_mode', 'sa' );
			$mode = 'wc' === $mode ? 'wc' : 'sa';
			?>
			<form class="tcw-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tc_welcome_mode' ); ?>
				<input type="hidden" name="action" value="tc_welcome_mode">
				<div class="tcw-choice">
					<label>
						<input type="radio" name="mode" value="sa" <?php checked( $mode, 'sa' ); ?>>
						<span>
							<b><?php esc_html_e( "Tickera's own checkout", 'tickera-event-ticketing-system' ); ?></b>
							<small><?php esc_html_e( 'Simple and complete: Tickera cart, payment gateways and e-mails.', 'tickera-event-ticketing-system' ); ?></small>
						</span>
					</label>
					<label>
						<input type="radio" name="mode" value="wc" <?php checked( $mode, 'wc' ); ?>>
						<span>
							<b><?php esc_html_e( 'WooCommerce', 'tickera-event-ticketing-system' ); ?></b>
							<small><?php esc_html_e( 'Tickets next to your other products, with WooCommerce payments. Needs the Bridge for WooCommerce add-on.', 'tickera-event-ticketing-system' ); ?></small>
						</span>
					</label>
				</div>
				<button type="submit" class="tcw-btn is-primary"><?php esc_html_e( 'Save', 'tickera-event-ticketing-system' ); ?></button>
			</form>
			<?php
		}

		public static function form_money() {
			$s          = get_option( 'tickera_general_setting', array() );
			$s          = is_array( $s ) ? $s : array();
			$settings   = get_option( 'tickera_settings' );
			$currencies = is_array( $settings ) && isset( $settings['gateways']['currencies'] ) && is_array( $settings['gateways']['currencies'] ) ? $settings['gateways']['currencies'] : array( 'USD' => 'USD' );
			ksort( $currencies );
			$cur    = isset( $s['currencies'] ) && '' !== $s['currencies'] ? $s['currencies'] : 'USD';
			// The field shows what is saved; prices show the code when no symbol is saved.
			$saved  = isset( $s['currency_symbol'] ) ? (string) $s['currency_symbol'] : '';
			$symbol = '' !== $saved ? $saved : $cur;
			$pos    = isset( $s['currency_position'] ) ? $s['currency_position'] : 'pre_nospace';
			$format = isset( $s['price_format'] ) ? $s['price_format'] : 'us';
			$taxes  = isset( $s['show_tax_rate'] ) && 'yes' === $s['show_tax_rate'];
			$incl   = isset( $s['tax_inclusive'] ) && 'yes' === $s['tax_inclusive'];
			?>
			<form class="tcw-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tc_welcome_money' ); ?>
				<input type="hidden" name="action" value="tc_welcome_money">
				<div class="tcw-fields">
					<label><span><?php esc_html_e( 'Currency', 'tickera-event-ticketing-system' ); ?></span>
						<select name="currencies">
							<?php foreach ( $currencies as $code => $title ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $cur, $code ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><span><?php esc_html_e( 'Symbol', 'tickera-event-ticketing-system' ); ?></span>
						<input type="text" name="currency_symbol" value="<?php echo esc_attr( $saved ); ?>" placeholder="<?php echo esc_attr( tickera_currency_symbol_for( $cur ) ); ?>" maxlength="10">
						<small><?php echo esc_html( sprintf( /* translators: 1: currency code, 2: example symbol */ __( 'Leave empty to show the code (%1$s) next to prices, or enter a symbol such as %2$s.', 'tickera-event-ticketing-system' ), $cur, tickera_currency_symbol_for( $cur ) ) ); ?></small>
					</label>
					<label><span><?php esc_html_e( 'Symbol position', 'tickera-event-ticketing-system' ); ?></span>
						<select name="currency_position">
							<option value="pre_space" <?php selected( $pos, 'pre_space' ); ?>><?php echo esc_html( $symbol . ' 10' ); ?></option>
							<option value="pre_nospace" <?php selected( $pos, 'pre_nospace' ); ?>><?php echo esc_html( $symbol . '10' ); ?></option>
							<option value="post_nospace" <?php selected( $pos, 'post_nospace' ); ?>><?php echo esc_html( '10' . $symbol ); ?></option>
							<option value="post_space" <?php selected( $pos, 'post_space' ); ?>><?php echo esc_html( '10 ' . $symbol ); ?></option>
						</select>
					</label>
					<label><span><?php esc_html_e( 'Price format', 'tickera-event-ticketing-system' ); ?></span>
						<select name="price_format">
							<option value="us" <?php selected( $format, 'us' ); ?>>1,234.56</option>
							<option value="eu" <?php selected( $format, 'eu' ); ?>>1.234,56</option>
							<option value="french_comma" <?php selected( $format, 'french_comma' ); ?>>1 234,56</option>
							<option value="french_dot" <?php selected( $format, 'french_dot' ); ?>>1 234.56</option>
						</select>
					</label>
					<label><span><?php esc_html_e( 'Taxes', 'tickera-event-ticketing-system' ); ?></span>
						<select name="show_tax_rate" data-tcw-taxes>
							<option value="no" <?php selected( ! $taxes ); ?>><?php esc_html_e( 'No tax', 'tickera-event-ticketing-system' ); ?></option>
							<option value="yes" <?php selected( $taxes ); ?>><?php esc_html_e( 'Add tax to prices', 'tickera-event-ticketing-system' ); ?></option>
						</select>
					</label>
					<label class="tcw-tax"><span><?php esc_html_e( 'Tax rate (%)', 'tickera-event-ticketing-system' ); ?></span>
						<input type="text" inputmode="decimal" name="tax_rate" value="<?php echo esc_attr( isset( $s['tax_rate'] ) ? $s['tax_rate'] : '0' ); ?>">
					</label>
					<label class="tcw-tax"><span><?php esc_html_e( 'Prices include tax', 'tickera-event-ticketing-system' ); ?></span>
						<select name="tax_inclusive">
							<option value="no" <?php selected( ! $incl ); ?>><?php esc_html_e( 'No, tax is added', 'tickera-event-ticketing-system' ); ?></option>
							<option value="yes" <?php selected( $incl ); ?>><?php esc_html_e( 'Yes, already included', 'tickera-event-ticketing-system' ); ?></option>
						</select>
					</label>
					<label class="tcw-tax"><span><?php esc_html_e( 'Tax label', 'tickera-event-ticketing-system' ); ?></span>
						<input type="text" name="tax_label" value="<?php echo esc_attr( isset( $s['tax_label'] ) ? $s['tax_label'] : 'Tax' ); ?>">
					</label>
				</div>
				<button type="submit" class="tcw-btn is-primary"><?php esc_html_e( 'Save', 'tickera-event-ticketing-system' ); ?></button>
				<a class="tcw-more" href="<?php echo esc_url( admin_url( 'edit.php?post_type=tc_events&page=tc_settings&tab=general' ) ); ?>"><?php esc_html_e( 'All settings', 'tickera-event-ticketing-system' ); ?></a>
			</form>
			<script>
			( function () {
				var sel = document.querySelector( '[data-tcw-taxes]' );
				if ( ! sel ) { return; }
				var sync = function () {
					document.querySelectorAll( '.tcw-tax' ).forEach( function ( el ) { el.hidden = 'yes' !== sel.value; } );
				};
				sel.addEventListener( 'change', sync );
				sync();
			}() );
			</script>
			<?php
		}

		public static function form_pages() {
			?>
			<form class="tcw-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tc_welcome_pages' ); ?>
				<input type="hidden" name="action" value="tc_welcome_pages">
				<button type="submit" class="tcw-btn is-primary"><?php esc_html_e( 'Create the pages', 'tickera-event-ticketing-system' ); ?></button>
				<span class="tcw-note"><?php esc_html_e( 'Pages that already exist are kept.', 'tickera-event-ticketing-system' ); ?></span>
			</form>
			<?php
		}

		/* ------------------------------------------------------------------ */
		/* Screen                                                             */
		/* ------------------------------------------------------------------ */

		public static function render() {
			$groups = self::groups();
			$need   = array();
			foreach ( $groups as $g ) {
				foreach ( $g['steps'] as $s ) {
					if ( empty( $s['optional'] ) ) {
						$need[] = $s;
					}
				}
			}
			$done  = count(
				array_filter(
					$need,
					function ( $s ) {
						return ! empty( $s['done'] );
					}
				)
			);
			$total = count( $need );
			$next  = null;
			foreach ( $need as $s ) {
				if ( empty( $s['done'] ) ) {
					$next = $s['key'];
					break;
				}
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice after a save.
			$saved = isset( $_GET['tc_done'] ) ? sanitize_key( wp_unslash( $_GET['tc_done'] ) ) : '';
			$check = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
			?>
			<div class="wrap tcw">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Get started', 'tickera-event-ticketing-system' ); ?></h1>

				<?php if ( $saved ) : ?>
					<div class="tcw-saved" role="status">
						<?php
						$msg = array(
							'mode'  => __( 'Saved: how you sell.', 'tickera-event-ticketing-system' ),
							'money' => __( 'Saved: currency and taxes.', 'tickera-event-ticketing-system' ),
							'pages' => __( 'The ticket pages are ready.', 'tickera-event-ticketing-system' ),
						);
						echo esc_html( isset( $msg[ $saved ] ) ? $msg[ $saved ] : __( 'Saved.', 'tickera-event-ticketing-system' ) );
						?>
					</div>
				<?php endif; ?>

				<section class="tcw-progress" aria-label="<?php esc_attr_e( 'Setup progress', 'tickera-event-ticketing-system' ); ?>">
					<div>
						<b>
							<?php
							if ( $done === $total ) {
								esc_html_e( 'You are all set. Happy selling!', 'tickera-event-ticketing-system' );
							} else {
								/* translators: 1: steps done, 2: steps in all */
								echo esc_html( sprintf( __( '%1$s of %2$s steps done', 'tickera-event-ticketing-system' ), number_format_i18n( $done ), number_format_i18n( $total ) ) );
							}
							?>
						</b>
						<span><?php esc_html_e( 'Steps tick themselves as you go. Come back here any time from the Tickera menu.', 'tickera-event-ticketing-system' ); ?></span>
					</div>
					<div class="tcw-bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( $total ); ?>" aria-valuenow="<?php echo esc_attr( $done ); ?>"><i style="width: <?php echo esc_attr( $total ? round( 100 * $done / $total ) : 0 ); ?>%"></i></div>
				</section>

				<?php
				$n = 0;
				foreach ( $groups as $g ) :
					if ( ! $g['steps'] ) {
						continue;
					}
					$g_done = count( array_filter( $g['steps'], function ( $s ) { return ! empty( $s['done'] ) || ! empty( $s['optional'] ); } ) ); // phpcs:ignore Generic.Functions.OpeningFunctionBraceKernighanRitchie -- Short closure.
					?>
					<section class="tcw-group">
						<header>
							<h2><?php echo esc_html( $g['title'] ); ?></h2>
							<?php if ( count( $g['steps'] ) === $g_done ) : ?>
								<span class="tcw-chip is-done"><?php esc_html_e( 'Done', 'tickera-event-ticketing-system' ); ?></span>
							<?php endif; ?>
						</header>
						<ol class="tcw-steps" start="<?php echo esc_attr( $n + 1 ); ?>">
							<?php
							foreach ( $g['steps'] as $s ) :
								++$n;
								$is_done = ! empty( $s['done'] );
								$is_next = $next === $s['key'];
								$cls     = $is_done ? 'is-done' : ( $is_next ? 'is-next' : '' );
								$cls    .= ! empty( $s['optional'] ) ? ' is-optional' : '';
								$form    = isset( $s['form'] ) && is_callable( $s['form'] ) ? $s['form'] : null;
								$status  = isset( $s['status'] ) ? (string) $s['status'] : '';
								?>
								<li class="tcw-step <?php echo esc_attr( trim( $cls ) ); ?>" id="tcw-<?php echo esc_attr( $s['key'] ); ?>">
									<span class="tcw-num" aria-hidden="true"><?php echo $is_done ? $check : esc_html( $n ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
									<div class="tcw-body">
										<h3>
											<?php echo esc_html( $s['title'] ); ?>
											<?php if ( $is_done ) : ?>
												<span class="screen-reader-text"><?php esc_html_e( '(done)', 'tickera-event-ticketing-system' ); ?></span>
											<?php endif; ?>
										</h3>
										<p><?php echo esc_html( $s['text'] ); ?></p>
										<?php if ( ! empty( $s['links'] ) ) : ?>
											<p class="tcw-links">
												<?php foreach ( $s['links'] as $li => $l ) : ?>
													<?php echo $li ? '<span aria-hidden="true">&middot;</span>' : ''; ?>
													<a href="<?php echo esc_url( $l[1] ); ?>"<?php echo 0 === strpos( $l[1], admin_url() ) ? '' : ' target="_blank" rel="noopener"'; ?>><?php echo esc_html( $l[0] ); ?></a>
												<?php endforeach; ?>
											</p>
										<?php endif; ?>
										<?php if ( '' !== $status ) : ?>
											<small><?php echo esc_html( $status ); ?></small>
										<?php endif; ?>
										<?php if ( $form ) : ?>
											<details class="tcw-details" <?php echo ( ! $is_done || $saved === $s['key'] ) ? 'open' : ''; ?>>
												<summary><?php echo $is_done ? esc_html__( 'Change', 'tickera-event-ticketing-system' ) : esc_html__( 'Set it up here', 'tickera-event-ticketing-system' ); ?></summary>
												<?php call_user_func( $form ); ?>
											</details>
										<?php endif; ?>
									</div>
									<?php if ( ! empty( $s['link'] ) && ! empty( $s['button'] ) ) : ?>
										<a class="tcw-btn<?php echo $is_next && ! $form ? ' is-primary' : ''; ?>" href="<?php echo esc_url( $s['link'] ); ?>"<?php echo ! empty( $s['blank'] ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $s['button'] ); ?></a>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					</section>
				<?php endforeach; ?>

				<h2 class="tcw-h2"><?php esc_html_e( 'Do more with add-ons', 'tickera-event-ticketing-system' ); ?></h2>
				<div class="tcw-addons">
					<?php foreach ( self::addons() as $a ) : ?>
						<a class="tcw-addon is-<?php echo esc_attr( $a['state'] ); ?>" href="<?php echo esc_url( $a['link'] ); ?>"<?php echo 'missing' === $a['state'] ? ' target="_blank" rel="noopener"' : ''; ?>>
							<b><?php echo esc_html( $a['name'] ); ?></b>
							<span><?php echo esc_html( $a['text'] ); ?></span>
							<em>
								<?php
								if ( 'active' === $a['state'] ) {
									esc_html_e( 'Active: open', 'tickera-event-ticketing-system' );
								} elseif ( 'inactive' === $a['state'] ) {
									esc_html_e( 'Installed: activate it in Plugins', 'tickera-event-ticketing-system' );
								} else {
									esc_html_e( 'Learn more', 'tickera-event-ticketing-system' );
								}
								?>
							</em>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
			<?php
		}
	}

	TC_Welcome_2026::init();
}
