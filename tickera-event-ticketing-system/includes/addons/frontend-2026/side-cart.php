<?php
/**
 * Tickera Frontend 2026 - side cart (standalone mode).
 *
 * A slide-in cart drawer, opened from a floating cart button or right after a
 * ticket is added to the cart. It reads and writes Tickera's own cart cookie,
 * so it only runs when Tickera handles the cart itself (Bridge for WooCommerce
 * inactive). Turned on in Tickera > Settings > Appearance.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Side_Cart_2026' ) ) {

	class TC_Side_Cart_2026 {

		const OPTION = 'tc_frontend_side_cart';

		/**
		 * Defaults for the side cart settings.
		 *
		 * @return array
		 */
		public static function defaults() {
			return array(
				'enabled'   => 'no',
				'auto_open' => 'yes',
				'floating'  => 'yes',
			);
		}

		/**
		 * Saved settings merged over the defaults.
		 *
		 * @return array
		 */
		public static function settings() {
			$saved = get_option( self::OPTION, array() );
			return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}

		/**
		 * Is Tickera running with Bridge for WooCommerce (WooCommerce owns the cart)?
		 *
		 * @return bool
		 */
		public static function is_bridge() {
			return (bool) apply_filters( 'tc_bridge_for_woocommerce_is_active', false );
		}

		/**
		 * Should the side cart run on this request?
		 *
		 * @return bool
		 */
		public static function active() {
			if ( self::is_bridge() ) {
				return false;
			}
			$s = self::settings();
			return 'yes' === $s['enabled'];
		}

		public static function init() {
			add_action( 'wp_ajax_tc26_side_cart', array( __CLASS__, 'ajax' ) );
			add_action( 'wp_ajax_nopriv_tc26_side_cart', array( __CLASS__, 'ajax' ) );
			if ( is_admin() ) {
				return;
			}
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
			add_action( 'wp_footer', array( __CLASS__, 'render' ), 20 );
		}

		/**
		 * Pages where the drawer would be in the way: the cart itself and the
		 * payment / confirmation flow.
		 *
		 * @return bool
		 */
		private static function is_flow_page() {
			if ( ! is_page() ) {
				return false;
			}
			$id = (int) get_queried_object_id();
			foreach ( array( 'tickera_cart_page_id', 'tickera_payment_page_id', 'tickera_process_payment_page_id', 'tickera_confirmation_page_id', 'tickera_order_page_id' ) as $opt ) {
				if ( $id && (int) get_option( $opt ) === $id ) {
					return true;
				}
			}
			return false;
		}

		public static function enqueue() {
			if ( ! self::active() || self::is_flow_page() ) {
				return;
			}
			$base = plugin_dir_url( __FILE__ ) . 'assets/';
			$dir  = plugin_dir_path( __FILE__ ) . 'assets/';
			$cv   = file_exists( $dir . 'side-cart-2026.css' ) ? filemtime( $dir . 'side-cart-2026.css' ) : '1.0.0';
			$jv   = file_exists( $dir . 'side-cart-2026.js' ) ? filemtime( $dir . 'side-cart-2026.js' ) : '1.0.0';
			wp_enqueue_style( 'tc-side-cart-2026', $base . 'side-cart-2026.css', array(), $cv );
			wp_enqueue_script( 'tc-side-cart-2026', $base . 'side-cart-2026.js', array( 'jquery' ), $jv, true );
			$s = self::settings();
			wp_localize_script( 'tc-side-cart-2026', 'tc26SideCart', array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'tc26_side_cart' ),
				'autoOpen' => 'yes' === $s['auto_open'],
				'i18n'     => array(
					'remove'    => __( 'Remove', 'tickera-event-ticketing-system' ),
					'decrease'  => __( 'Decrease quantity', 'tickera-event-ticketing-system' ),
					'increase'  => __( 'Increase quantity', 'tickera-event-ticketing-system' ),
					'qty'       => __( 'Quantity', 'tickera-event-ticketing-system' ),
					'error'     => __( 'Something went wrong. Please try again.', 'tickera-event-ticketing-system' ),
					'removed'   => __( 'Removed from cart', 'tickera-event-ticketing-system' ),
				),
			) );
		}

		/**
		 * Cart contents in a shape the drawer can render.
		 *
		 * @return array
		 */
		public static function payload() {
			global $tc;
			$items = array();
			$count = 0;
			$total = 0.0;
			$cart  = ( $tc && method_exists( $tc, 'get_cart_cookie' ) ) ? $tc->get_cart_cookie() : array();
			foreach ( $cart as $ticket_id => $qty ) {
				$ticket_id = (int) $ticket_id;
				$qty       = (int) $qty;
				$post      = get_post( $ticket_id );
				if ( $qty < 1 || ! $post || 'tc_tickets' !== $post->post_type ) {
					continue;
				}
				$price    = function_exists( 'tickera_get_ticket_price' ) ? (float) tickera_get_ticket_price( $ticket_id ) : 0.0;
				$event_id = (int) get_post_meta( $ticket_id, 'event_name', true );
				$left     = function_exists( 'tickera_get_tickets_count_left' ) ? tickera_get_tickets_count_left( $ticket_id ) : '';
				$max      = is_numeric( $left ) ? max( $qty, (int) $left ) : 0;
				$max_order = (int) get_post_meta( $ticket_id, 'max_tickets_per_order', true );
				if ( $max_order > 0 ) {
					$max = $max ? min( $max, $max_order ) : $max_order;
				}
				/**
				 * One side cart line. Add-ons can change the labels, e.g. add the date
				 * of a recurring event to the event line.
				 *
				 * @param array $item      Line data.
				 * @param int   $ticket_id Ticket type ID.
				 */
				// Same switch as the cart page: an add-on (Seating Charts) turns the
				// quantity off for tickets that each have their own seat.
				$editable = (bool) tickera_apply_filters( 'tickera_editable_quantity', true, $ticket_id, $qty );
				$items[] = apply_filters( 'tickera_side_cart_item', array(
					'id'       => $ticket_id,
					'editable' => $editable,
					'title' => get_the_title( $ticket_id ),
					'event' => $event_id ? get_the_title( $event_id ) : '',
					'url'   => $event_id ? get_permalink( $event_id ) : '',
					'thumb' => $event_id ? (string) get_the_post_thumbnail_url( $event_id, 'thumbnail' ) : '',
					'qty'   => $qty,
					'max'   => $max,
					'price' => self::money( $price ),
					'line'  => self::money( $price * $qty ),
				), $ticket_id );
				$count += $qty;
				$total += $price * $qty;
			}
			return array(
				'items'    => $items,
				'count'    => $count,
				'subtotal' => self::money( $total ),
				'cartUrl'  => ( $tc && method_exists( $tc, 'get_cart_page' ) ) ? (string) $tc->get_cart_page( true ) : '',
			);
		}

		private static function money( $amount ) {
			return wp_strip_all_tags( (string) apply_filters( 'tc_cart_currency_and_format', $amount ) );
		}

		/**
		 * AJAX: read the cart, or change one line (qty / remove) and read it back.
		 */
		public static function ajax() {
			if ( ! check_ajax_referer( 'tc26_side_cart', 'nonce', false ) ) {
				wp_send_json_error( array( 'message' => 'bad_nonce' ), 403 );
			}
			if ( self::is_bridge() ) {
				wp_send_json_error( array( 'message' => 'bridge' ), 400 );
			}
			global $tc;
			$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : 'get';
			if ( in_array( $op, array( 'set', 'remove' ), true ) && $tc && method_exists( $tc, 'get_cart_cookie' ) ) {
				$ticket_id = isset( $_POST['ticket_id'] ) ? absint( $_POST['ticket_id'] ) : 0;
				$cart      = $tc->get_cart_cookie();
				$editable  = $ticket_id && isset( $cart[ $ticket_id ] ) ? (bool) tickera_apply_filters( 'tickera_editable_quantity', true, $ticket_id, (int) $cart[ $ticket_id ] ) : false;
				if ( $ticket_id && isset( $cart[ $ticket_id ] ) && ( 'remove' === $op || $editable ) ) {
					$qty = 'remove' === $op ? 0 : ( isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 1 );
					if ( $qty > 0 ) {
						$left = function_exists( 'tickera_get_tickets_count_left' ) ? tickera_get_tickets_count_left( $ticket_id ) : '';
						if ( is_numeric( $left ) && $qty > (int) $cart[ $ticket_id ] ) {
							$qty = min( $qty, max( (int) $left, (int) $cart[ $ticket_id ] ) );
						}
						$max_order = (int) get_post_meta( $ticket_id, 'max_tickets_per_order', true );
						if ( $max_order > 0 && $qty > $max_order ) {
							$qty = max( $max_order, 1 );
						}
						$cart[ $ticket_id ] = $qty;
					} else {
						unset( $cart[ $ticket_id ] );
					}
					$tc->set_cart_cookie( $cart );

					/**
					 * A side cart line changed (qty 0 = removed). Add-ons keep their own
					 * cart data in step, e.g. Seating Charts drops the removed seats.
					 *
					 * @param int $ticket_id Ticket type ID.
					 * @param int $qty       New quantity.
					 */
					tickera_do_action( 'tickera_side_cart_updated', $ticket_id, $qty );
				}
			}
			wp_send_json_success( self::payload() );
		}

		/**
		 * Drawer markup (filled in by JS) and the floating button.
		 */
		public static function render() {
			if ( ! self::active() || self::is_flow_page() ) {
				return;
			}
			$s     = self::settings();
			$count = 0;
			$data  = self::payload();
			$count = (int) $data['count'];
			$style = class_exists( '\Tickera\TC_Frontend_2026' ) ? \Tickera\TC_Frontend_2026::get_style() : 'minimal';
			$style = 'none' === $style ? 'minimal' : $style;
			?>
			<div class="tc26-sc tc26-sc--<?php echo esc_attr( $style ); ?>" data-tc26-sc hidden>
				<div class="tc26-sc__overlay" data-tc26-sc-close></div>
				<aside class="tc26-sc__panel" role="dialog" aria-modal="true" aria-labelledby="tc26-sc-title" tabindex="-1">
					<header class="tc26-sc__head">
						<h2 id="tc26-sc-title" class="tc26-sc__title"><?php esc_html_e( 'Your cart', 'tickera-event-ticketing-system' ); ?> <span class="tc26-sc__count" data-tc26-sc-count><?php echo esc_html( $count ); ?></span></h2>
						<button type="button" class="tc26-sc__x" data-tc26-sc-close aria-label="<?php esc_attr_e( 'Close cart', 'tickera-event-ticketing-system' ); ?>">
							<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
						</button>
					</header>
					<div class="tc26-sc__body" data-tc26-sc-body aria-live="polite"></div>
					<div class="tc26-sc__empty" data-tc26-sc-empty hidden>
						<span class="tc26-sc__empty-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5V8a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v1.5a2.5 2.5 0 0 0 0 5V16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-1.5a2.5 2.5 0 0 0 0-5z"/><path d="M14.5 8v2M14.5 12v0M14.5 14v2"/></g></svg></span>
						<p class="tc26-sc__empty-t"><?php esc_html_e( 'Your cart is empty', 'tickera-event-ticketing-system' ); ?></p>
						<p class="tc26-sc__empty-d"><?php esc_html_e( 'Tickets you add will show up here.', 'tickera-event-ticketing-system' ); ?></p>
						<button type="button" class="tc26-sc__ghost" data-tc26-sc-close><?php esc_html_e( 'Continue browsing', 'tickera-event-ticketing-system' ); ?></button>
					</div>
					<footer class="tc26-sc__foot" data-tc26-sc-foot hidden>
						<div class="tc26-sc__sub"><span><?php esc_html_e( 'Subtotal', 'tickera-event-ticketing-system' ); ?></span><strong data-tc26-sc-subtotal></strong></div>
						<p class="tc26-sc__note"><?php esc_html_e( 'Fees and discounts are applied at checkout.', 'tickera-event-ticketing-system' ); ?></p>
						<a class="tc26-sc__cta" data-tc26-sc-checkout href="<?php echo esc_url( $data['cartUrl'] ); ?>"><?php esc_html_e( 'Checkout', 'tickera-event-ticketing-system' ); ?></a>
						<button type="button" class="tc26-sc__ghost" data-tc26-sc-close><?php esc_html_e( 'Continue browsing', 'tickera-event-ticketing-system' ); ?></button>
					</footer>
				</aside>
			</div>
			<?php if ( 'yes' === $s['floating'] ) : ?>
				<button type="button" class="tc26-sc-fab tc26-sc--<?php echo esc_attr( $style ); ?>" data-tc26-sc-open aria-haspopup="dialog" <?php echo $count ? '' : 'data-empty'; ?>>
					<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5V8a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v1.5a2.5 2.5 0 0 0 0 5V16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-1.5a2.5 2.5 0 0 0 0-5z"/><path d="M14.5 8v2M14.5 12v0M14.5 14v2"/></g></svg>
					<span class="screen-reader-text"><?php esc_html_e( 'Open cart', 'tickera-event-ticketing-system' ); ?></span>
					<span class="tc26-sc-fab__n" data-tc26-sc-count><?php echo esc_html( $count ); ?></span>
				</button>
			<?php endif; ?>
			<?php
		}

		/**
		 * Save the side cart fields posted from the Appearance tab.
		 */
		public static function save_from_post() {
			$out = array();
			foreach ( array_keys( self::defaults() ) as $k ) {
				$v         = isset( $_POST['tc26_side_cart'][ $k ] ) ? sanitize_key( wp_unslash( $_POST['tc26_side_cart'][ $k ] ) ) : 'no'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked by the caller.
				$out[ $k ] = 'yes' === $v ? 'yes' : 'no';
			}
			update_option( self::OPTION, $out );
		}

		/**
		 * Settings box for the Appearance tab.
		 */
		public static function settings_box() {
			// Bridge for WooCommerce: WooCommerce owns the cart, so there is no side cart and no setting for it.
			if ( self::is_bridge() ) {
				return;
			}
			$s    = self::settings();
			$rows   = array(
				'enabled'   => array( __( 'Side cart', 'tickera-event-ticketing-system' ), __( 'Show a slide-in cart on your site, like a mini cart. People can change quantities and go to checkout without leaving the page.', 'tickera-event-ticketing-system' ) ),
				'auto_open' => array( __( 'Open after adding a ticket', 'tickera-event-ticketing-system' ), __( 'Slide the cart in as soon as a ticket is added to the cart.', 'tickera-event-ticketing-system' ) ),
				'floating'  => array( __( 'Floating cart button', 'tickera-event-ticketing-system' ), __( 'A small cart button in the corner of every page, with the number of tickets in the cart.', 'tickera-event-ticketing-system' ) ),
			);
			?>
			<div class="postbox">
				<h3 class="hndle"><span><?php esc_html_e( 'Side Cart', 'tickera-event-ticketing-system' ); ?></span></h3>
				<div class="inside">
					<table class="form-table">
						<tbody>
						<?php foreach ( $rows as $k => $r ) : ?>
							<tr valign="top">
								<th scope="row"><label><?php echo esc_html( $r[0] ); ?></label></th>
								<td>
									<label><input type="radio" name="tc26_side_cart[<?php echo esc_attr( $k ); ?>]" value="yes" <?php checked( $s[ $k ], 'yes' ); ?>> <?php esc_html_e( 'Yes', 'tickera-event-ticketing-system' ); ?></label>
									<label><input type="radio" name="tc26_side_cart[<?php echo esc_attr( $k ); ?>]" value="no" <?php checked( $s[ $k ], 'no' ); ?>> <?php esc_html_e( 'No', 'tickera-event-ticketing-system' ); ?></label>
									<p class="description"><?php echo esc_html( $r[1] ); ?></p>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
			<?php
		}
	}

	TC_Side_Cart_2026::init();
}
