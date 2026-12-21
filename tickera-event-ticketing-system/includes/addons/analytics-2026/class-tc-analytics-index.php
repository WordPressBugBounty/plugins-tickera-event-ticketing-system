<?php
/**
 * Analytics index: one row per ticket (and one per check-in scan) in two small
 * tables, so reports are a few SQL queries instead of reading every ticket.
 *
 * - Created on update (no change to any existing data; the tables are only read
 *   from what Tickera / WooCommerce already store).
 * - Existing tickets are indexed in the background in small batches (WP-Cron,
 *   and faster while an admin has Analytics open). Until that is done, reports
 *   read the tickets directly, as before, so numbers are never missing.
 * - New orders, status changes, refunds and check-ins update their rows at the
 *   end of the request. Any error here is caught: it can never break a checkout
 *   or a check-in.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Index' ) ) {

	class TC_Analytics_Index {

		const DB_VERSION = '2';
		const BATCH      = 300;
		const CRON       = 'tickera_analytics_fill';

		/** Tickets waiting to be (re)indexed at the end of the request. */
		protected static $queue = array();

		/** Orders waiting to be (re)indexed at the end of the request. */
		protected static $orders = array();

		protected static $hooked = false;

		public static function tickets_table() {
			global $wpdb;
			return $wpdb->prefix . 'tc_analytics_tickets';
		}

		public static function scans_table() {
			global $wpdb;
			return $wpdb->prefix . 'tc_analytics_scans';
		}

		/** Answers to choice fields of Custom Forms (one row per ticket, field and chosen value). */
		public static function answers_table() {
			global $wpdb;
			return $wpdb->prefix . 'tc_analytics_answers';
		}

		/** Event page views per day (no cookies, no personal data). */
		public static function views_table() {
			global $wpdb;
			return $wpdb->prefix . 'tc_analytics_views';
		}

		public static function init() {
			add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
			add_action( self::CRON, array( __CLASS__, 'cron_fill' ) );

			// Tickets.
			add_action( 'save_post_tc_tickets_instances', array( __CLASS__, 'touch_ticket' ), 20 );
			add_action( 'added_post_meta', array( __CLASS__, 'meta_changed' ), 20, 3 );
			add_action( 'updated_post_meta', array( __CLASS__, 'meta_changed' ), 20, 3 );
			add_action( 'deleted_post_meta', array( __CLASS__, 'meta_deleted' ), 20, 3 );
			add_action( 'transition_post_status', array( __CLASS__, 'status_changed' ), 20, 3 );
			add_action( 'deleted_post', array( __CLASS__, 'deleted_post' ), 20, 2 );

			// WooCommerce orders (Bridge), HPOS or not.
			add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'touch_order' ), 20 );
			add_action( 'woocommerce_order_refunded', array( __CLASS__, 'touch_order' ), 20 );
			add_action( 'woocommerce_update_order', array( __CLASS__, 'touch_order' ), 20 );
		}

		/* ------------------------------------------------------------------ */
		/* Tables and the first fill                                          */
		/* ------------------------------------------------------------------ */

		public static function maybe_install() {
			if ( self::DB_VERSION === get_option( 'tc_analytics_db' ) ) {
				return;
			}
			self::install();
		}

		public static function install() {
			global $wpdb;
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			$charset = $wpdb->get_charset_collate();
			$t       = self::tickets_table();
			$s       = self::scans_table();
			dbDelta(
				"CREATE TABLE {$t} (
				ticket_id BIGINT UNSIGNED NOT NULL,
				order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				event_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				type_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				occurrence VARCHAR(19) NOT NULL DEFAULT '',
				state VARCHAR(12) NOT NULL DEFAULT 'other',
				ordered_ts BIGINT NOT NULL DEFAULT 0,
				ordered_local VARCHAR(19) NOT NULL DEFAULT '',
				ordered_dow TINYINT NOT NULL DEFAULT 0,
				ordered_hour TINYINT NOT NULL DEFAULT 0,
				revenue DECIMAL(19,4) NOT NULL DEFAULT 0,
				discount DECIMAL(19,4) NOT NULL DEFAULT 0,
				gateway VARCHAR(100) NOT NULL DEFAULT '',
				coupon VARCHAR(100) NOT NULL DEFAULT '',
				buyer CHAR(32) NOT NULL DEFAULT '',
				country CHAR(2) NOT NULL DEFAULT '',
				checkins SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				first_in BIGINT NOT NULL DEFAULT 0,
				status_raw VARCHAR(30) NOT NULL DEFAULT '',
				channel VARCHAR(20) NOT NULL DEFAULT '',
				src VARCHAR(100) NOT NULL DEFAULT '',
				medium VARCHAR(60) NOT NULL DEFAULT '',
				campaign VARCHAR(100) NOT NULL DEFAULT '',
				device VARCHAR(20) NOT NULL DEFAULT '',
				PRIMARY KEY  (ticket_id),
				KEY event_occ (event_id,occurrence),
				KEY order_id (order_id),
				KEY ordered_local (ordered_local),
				KEY buyer (buyer)
				) {$charset};"
			);
			dbDelta(
				"CREATE TABLE {$s} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				ticket_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				event_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				occurrence VARCHAR(19) NOT NULL DEFAULT '',
				scanned BIGINT NOT NULL DEFAULT 0,
				status VARCHAR(10) NOT NULL DEFAULT '',
				direction VARCHAR(5) NOT NULL DEFAULT 'in',
				api_key_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY ticket_id (ticket_id),
				KEY event_occ (event_id,occurrence)
				) {$charset};"
			);
			dbDelta(
				"CREATE TABLE " . self::answers_table() . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				ticket_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				event_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				occurrence VARCHAR(19) NOT NULL DEFAULT '',
				field_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				scope VARCHAR(5) NOT NULL DEFAULT 'owner',
				value VARCHAR(190) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY ticket_id (ticket_id),
				KEY field_id (field_id),
				KEY event_occ (event_id,occurrence)
				) {$charset};"
			);
			dbDelta(
				"CREATE TABLE " . self::views_table() . " (
				event_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				day VARCHAR(10) NOT NULL DEFAULT '',
				views BIGINT UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY  (event_id,day)
				) {$charset};"
			);
			update_option( 'tc_analytics_db', self::DB_VERSION, false );
			self::restart_fill();
		}

		/** Start (or start again) indexing every existing ticket. */
		public static function restart_fill() {
			update_option(
				'tc_analytics_fill',
				array(
					'cursor' => 0,
					'done'   => false,
					'total'  => self::count_tickets(),
				),
				false
			);
			self::schedule();
		}

		protected static function schedule() {
			if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( self::CRON ) ) {
				wp_schedule_single_event( time() + 30, self::CRON );
			}
		}

		protected static function count_tickets() {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Progress of the first fill.
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'tc_tickets_instances' AND post_status IN ('publish','trash')" );
		}

		/** Whether every existing ticket is in the index (reports may use it). */
		public static function ready() {
			if ( self::DB_VERSION !== get_option( 'tc_analytics_db' ) ) {
				return false;
			}
			$fill = get_option( 'tc_analytics_fill' );
			return is_array( $fill ) && ! empty( $fill['done'] );
		}

		/** Progress of the first fill: done (bool), indexed and total tickets, percent. */
		public static function progress() {
			global $wpdb;
			$fill = get_option( 'tc_analytics_fill' );
			$fill = is_array( $fill ) ? $fill : array( 'cursor' => 0, 'done' => false, 'total' => 0 );
			$done = 0;
			if ( ! empty( $fill['cursor'] ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Progress of the first fill.
				$done = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'tc_tickets_instances' AND post_status IN ('publish','trash') AND ID <= %d", (int) $fill['cursor'] ) );
			}
			$total = max( (int) $fill['total'], $done );
			return array(
				'done'    => ! empty( $fill['done'] ),
				'indexed' => $done,
				'total'   => $total,
				'percent' => ! empty( $fill['done'] ) ? 100 : ( $total ? (int) floor( 100 * $done / $total ) : 0 ),
			);
		}

		/**
		 * Index the next batch of existing tickets.
		 *
		 * @param int $limit Tickets per batch.
		 * @return array progress()
		 */
		public static function fill_batch( $limit = self::BATCH ) {
			global $wpdb;
			if ( self::DB_VERSION !== get_option( 'tc_analytics_db' ) ) {
				self::install();
			}
			$fill = get_option( 'tc_analytics_fill' );
			if ( ! is_array( $fill ) || ! empty( $fill['done'] ) ) {
				return self::progress();
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Next batch of the first fill.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'tc_tickets_instances' AND post_status IN ('publish','trash') AND ID > %d ORDER BY ID ASC LIMIT %d", (int) $fill['cursor'], max( 1, (int) $limit ) ) );
			if ( ! $ids ) {
				$fill['done'] = true;
				update_option( 'tc_analytics_fill', $fill, false );
				return self::progress();
			}
			$ids = array_map( 'intval', $ids );
			_prime_post_caches( $ids, false, true );
			$orders = array();
			foreach ( $ids as $id ) {
				self::index_ticket( $id, $orders );
			}
			$fill['cursor'] = max( $ids );
			update_option( 'tc_analytics_fill', $fill, false );
			return self::progress();
		}

		public static function cron_fill() {
			$start = microtime( true );
			do {
				$p = self::fill_batch();
			} while ( ! $p['done'] && microtime( true ) - $start < 20 );
			if ( ! $p['done'] ) {
				self::schedule();
			}
		}

		/* ------------------------------------------------------------------ */
		/* Keeping it up to date                                              */
		/* ------------------------------------------------------------------ */

		protected static function hook_shutdown() {
			if ( ! self::$hooked ) {
				self::$hooked = true;
				add_action( 'shutdown', array( __CLASS__, 'flush' ), 1 );
			}
		}

		public static function touch_ticket( $ticket_id ) {
			$ticket_id = (int) $ticket_id;
			if ( $ticket_id ) {
				self::$queue[ $ticket_id ] = true;
				self::hook_shutdown();
			}
		}

		public static function touch_order( $order_id ) {
			$order_id = (int) ( is_object( $order_id ) && method_exists( $order_id, 'get_id' ) ? $order_id->get_id() : $order_id );
			if ( $order_id ) {
				self::$orders[ $order_id ] = true;
				self::hook_shutdown();
			}
		}

		public static function meta_changed( $meta_id, $post_id, $meta_key ) {
			static $ticket_keys = array( 'tc_checkins', 'event_id', 'ticket_type_id', 'tc_occurrence_start', 'ticket_total', 'item_id' );
			static $order_keys  = array( 'tc_payment_info', 'tc_cart_info', 'tc_discount_code', 'tc_paid_date' );
			if ( in_array( $meta_key, $ticket_keys, true ) && 'tc_tickets_instances' === get_post_type( $post_id ) ) {
				self::touch_ticket( $post_id );
			} elseif ( 0 !== strpos( (string) $meta_key, '_' ) && ! isset( self::$queue[ (int) $post_id ] ) && 'tc_tickets_instances' === get_post_type( $post_id ) && in_array( $meta_key, wp_list_pluck( self::answer_fields(), 'name' ), true ) ) {
				// An attendee answer changed (order details screen).
				self::touch_ticket( $post_id );
			} elseif ( in_array( $meta_key, $order_keys, true ) && 'tc_orders' === get_post_type( $post_id ) ) {
				self::touch_order( $post_id );
			}
		}

		public static function meta_deleted( $meta_ids, $post_id, $meta_key ) {
			self::meta_changed( 0, $post_id, $meta_key );
		}

		public static function status_changed( $new, $old, $post ) {
			if ( $new === $old || ! $post ) {
				return;
			}
			if ( 'tc_tickets_instances' === $post->post_type ) {
				self::touch_ticket( $post->ID );
			} elseif ( in_array( $post->post_type, array( 'tc_orders', 'shop_order', 'shop_order_placehold' ), true ) ) {
				self::touch_order( $post->ID );
			}
		}

		public static function deleted_post( $post_id, $post = null ) {
			if ( ! self::table_ok() ) {
				return;
			}
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Row of a deleted ticket.
			$wpdb->delete( self::tickets_table(), array( 'ticket_id' => (int) $post_id ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Scans of a deleted ticket.
			$wpdb->delete( self::scans_table(), array( 'ticket_id' => (int) $post_id ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Answers of a deleted ticket.
			$wpdb->delete( self::answers_table(), array( 'ticket_id' => (int) $post_id ) );
			if ( is_object( $post ) && 'tc_events' === $post->post_type ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Page views of a deleted event.
				$wpdb->delete( self::views_table(), array( 'event_id' => (int) $post_id ) );
			}
		}

		protected static function table_ok() {
			return self::DB_VERSION === get_option( 'tc_analytics_db' );
		}

		/** Index everything queued in this request (also called by reports before they read). */
		public static function flush() {
			if ( ! self::$queue && ! self::$orders ) {
				return;
			}
			if ( ! self::table_ok() ) {
				self::$queue  = array();
				self::$orders = array();
				return;
			}
			try {
				global $wpdb;
				foreach ( array_keys( self::$orders ) as $order_id ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Tickets of a changed order.
					$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_parent = %d AND post_type = 'tc_tickets_instances'", (int) $order_id ) );
					foreach ( $ids as $id ) {
						self::$queue[ (int) $id ] = true;
					}
				}
				$ids          = array_keys( self::$queue );
				self::$queue  = array();
				self::$orders = array();
				$orders       = array();
				foreach ( $ids as $id ) {
					self::index_ticket( $id, $orders );
				}
			} catch ( \Throwable $e ) {
				// Analytics must never break a checkout or a check-in. The ticket is picked up by "Rebuild data".
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'Tickera Analytics: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug only.
				}
			}
		}

		/* ------------------------------------------------------------------ */
		/* One ticket                                                         */
		/* ------------------------------------------------------------------ */

		/**
		 * Write (or remove) the rows of one ticket.
		 *
		 * @param int   $ticket_id Ticket instance ID.
		 * @param array $orders    Cache of order_info() for this run.
		 */
		public static function index_ticket( $ticket_id, &$orders ) {
			global $wpdb;
			$ticket_id = (int) $ticket_id;
			$row       = self::row( $ticket_id, $orders );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Index rows of one ticket.
			$wpdb->delete( self::scans_table(), array( 'ticket_id' => $ticket_id ) );
			$wpdb->delete( self::answers_table(), array( 'ticket_id' => $ticket_id ) );
			if ( ! $row ) {
				$wpdb->delete( self::tickets_table(), array( 'ticket_id' => $ticket_id ) );
				return;
			}
			$scans   = $row['_scans'];
			$answers = $row['_answers'];
			unset( $row['_scans'], $row['_answers'] );
			$wpdb->replace( self::tickets_table(), $row );
			foreach ( $scans as $scan ) {
				$wpdb->insert( self::scans_table(), $scan );
			}
			foreach ( $answers as $answer ) {
				$wpdb->insert( self::answers_table(), $answer );
			}
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		/**
		 * The index row of one ticket, or null when it is not counted (deleted, or in the trash without a cancelled order).
		 *
		 * @param int   $ticket_id Ticket instance ID.
		 * @param array $orders    Cache of order_info().
		 * @return array|null
		 */
		public static function row( $ticket_id, &$orders ) {
			$post = get_post( $ticket_id );
			if ( ! $post || 'tc_tickets_instances' !== $post->post_type || ! in_array( $post->post_status, array( 'publish', 'trash' ), true ) ) {
				return null;
			}
			$order_id = (int) $post->post_parent;
			if ( ! isset( $orders[ $order_id ] ) ) {
				$orders[ $order_id ] = self::order_info( $order_id );
			}
			$o = $orders[ $order_id ];
			// Bridge moves the tickets of a cancelled order to the trash: still counted as cancelled.
			if ( 'trash' === $post->post_status && 'cancelled' !== $o['state'] ) {
				return null;
			}
			$event = (int) get_post_meta( $ticket_id, 'event_id', true );
			$occ   = (string) get_post_meta( $ticket_id, 'tc_occurrence_start', true );
			$type  = (int) get_post_meta( $ticket_id, 'ticket_type_id', true );

			$scans = array();
			$in    = array();
			foreach ( (array) get_post_meta( $ticket_id, 'tc_checkins', true ) as $r ) {
				if ( ! is_array( $r ) ) {
					continue;
				}
				$status    = isset( $r['status'] ) ? (string) $r['status'] : '';
				$direction = isset( $r['direction'] ) && 'out' === $r['direction'] ? 'out' : 'in';
				$ts        = isset( $r['date_checked'] ) ? (int) $r['date_checked'] : 0;
				$scans[]   = array(
					'ticket_id'  => $ticket_id,
					'event_id'   => $event,
					'occurrence' => $occ,
					'scanned'    => $ts,
					'status'     => substr( $status, 0, 10 ),
					'direction'  => $direction,
					'api_key_id' => isset( $r['api_key_id'] ) ? (int) $r['api_key_id'] : 0,
				);
				if ( 'Pass' === $status && 'in' === $direction ) {
					$in[] = $ts;
				}
			}
			$in_ts  = array_filter( $in );
			$local  = $o['ts'] ? wp_date( 'Y-m-d H:i:s', $o['ts'] ) : '';
			$src    = $o['source'];
			$answers = array();
			foreach ( self::answer_values( $ticket_id, $order_id, $o ) as $a ) {
				$answers[] = array(
					'ticket_id'  => $ticket_id,
					'order_id'   => $order_id,
					'event_id'   => $event,
					'occurrence' => substr( $occ, 0, 19 ),
					'field_id'   => $a[0],
					'scope'      => $a[1],
					'value'      => $a[2],
				);
			}
			return array(
				'ticket_id'     => $ticket_id,
				'order_id'      => $order_id,
				'event_id'      => $event,
				'type_id'       => $type,
				'occurrence'    => substr( $occ, 0, 19 ),
				'state'         => $o['state'],
				'ordered_ts'    => (int) $o['ts'],
				'ordered_local' => $local,
				'ordered_dow'   => $o['ts'] ? (int) wp_date( 'w', $o['ts'] ) : 0,
				'ordered_hour'  => $o['ts'] ? (int) wp_date( 'G', $o['ts'] ) : 0,
				'revenue'       => round( self::ticket_revenue( $ticket_id, $o ), 4 ),
				'discount'      => round( self::ticket_discount( $ticket_id, $type, $o ), 4 ),
				'gateway'       => substr( $o['gateway'], 0, 100 ),
				'coupon'        => substr( $o['coupon'], 0, 100 ),
				'buyer'         => '' !== $o['email'] ? md5( strtolower( trim( $o['email'] ) ) ) : '',
				'country'       => substr( strtoupper( $o['country'] ), 0, 2 ),
				'checkins'      => min( 65535, count( $in ) ),
				'first_in'      => $in_ts ? min( $in_ts ) : 0,
				'status_raw'    => substr( $o['status_raw'], 0, 30 ),
				'channel'       => substr( $src['channel'], 0, 20 ),
				'src'           => substr( $src['source'], 0, 100 ),
				'medium'        => substr( $src['medium'], 0, 60 ),
				'campaign'      => substr( $src['campaign'], 0, 100 ),
				'device'        => substr( $src['device'], 0, 20 ),
				'_scans'        => $scans,
				'_answers'      => $answers,
			);
		}

		/**
		 * State of an order (paid, pending, refunded, cancelled or other), its date, totals and buyer.
		 *
		 * @param int $order_id Order ID.
		 * @return array
		 */
		public static function order_info( $order_id ) {
			$info = array(
				'state'    => 'other',
				'ts'       => 0,
				'count'    => 0,
				'total'    => 0.0,
				'is_woo'   => false,
				'items'    => array(),
				'discount' => array(),
				'gateway'  => '',
				'coupon'   => '',
				'email'    => '',
				'country'  => '',
				'status_raw' => '',
				'source'   => TC_Analytics_Source::empty_source(),
				'buyer_answers' => array(),
			);
			if ( ! $order_id ) {
				return $info;
			}
			if ( function_exists( 'wc_get_order' ) && in_array( get_post_type( $order_id ), array( 'shop_order', 'shop_order_placehold' ), true ) ) {
				$order = wc_get_order( $order_id );
				if ( $order ) {
					$status          = $order->get_status();
					$info['is_woo']  = true;
					$info['state']   = in_array( $status, array( 'completed', 'processing' ), true ) ? 'paid'
						: ( in_array( $status, array( 'pending', 'on-hold' ), true ) ? 'pending'
						: ( 'refunded' === $status ? 'refunded'
						: ( in_array( $status, array( 'cancelled', 'failed' ), true ) ? 'cancelled' : 'other' ) ) );
					$created         = $order->get_date_created();
					$info['ts']      = $created ? $created->getTimestamp() : 0;
					$info['gateway'] = (string) $order->get_payment_method_title();
					$info['coupon']  = implode( ', ', (array) $order->get_coupon_codes() );
					$info['email']   = (string) $order->get_billing_email();
					$info['country'] = (string) $order->get_billing_country();
					$info['status_raw'] = 'wc-' . $status;
					$info['source']  = TC_Analytics_Source::of_wc_order( $order );
					$cart            = $order->get_meta( 'tc_cart_info' );
					$info['buyer_answers'] = is_array( $cart ) && isset( $cart['buyer_data'] ) && is_array( $cart['buyer_data'] ) ? $cart['buyer_data'] : array();
					foreach ( $order->get_items() as $item_id => $item ) {
						$qty                          = max( 1, (int) $item->get_quantity() );
						$info['items'][ $item_id ]    = ( (float) $item->get_total() + (float) $item->get_total_tax() ) / $qty;
						$info['discount'][ $item_id ] = max( 0, ( (float) $item->get_subtotal() - (float) $item->get_total() ) / $qty );
					}
					return $info;
				}
			}
			$post = get_post( $order_id );
			if ( ! $post || 'tc_orders' !== $post->post_type ) {
				return $info;
			}
			$map           = array(
				'order_paid'      => 'paid',
				'order_received'  => 'pending',
				'order_refunded'  => 'refunded',
				'order_cancelled' => 'cancelled',
				'order_fraud'     => 'cancelled',
			);
			$info['state'] = isset( $map[ $post->post_status ] ) ? $map[ $post->post_status ] : 'other';
			$info['status_raw'] = (string) $post->post_status;
			$info['source']     = TC_Analytics_Source::of_meta( get_post_meta( $order_id, TC_Analytics_Source::META, true ) );
			$info['ts']    = (int) get_post_time( 'U', true, $post );
			$payment       = get_post_meta( $order_id, 'tc_payment_info', true );
			$cart          = get_post_meta( $order_id, 'tc_cart_info', true );
			$info['total'] = is_array( $payment ) && isset( $payment['total'] ) ? (float) $payment['total'] : 0.0;
			$info['count'] = count( get_children( array( 'post_parent' => $order_id, 'post_type' => 'tc_tickets_instances', 'post_status' => array( 'publish', 'trash' ), 'fields' => 'ids' ) ) );
			if ( is_array( $payment ) && ! empty( $payment['gateway_public_name'] ) ) {
				$info['gateway'] = (string) $payment['gateway_public_name'];
			} elseif ( is_array( $cart ) && ! empty( $cart['gateway_admin_name'] ) ) {
				$info['gateway'] = (string) $cart['gateway_admin_name'];
			} elseif ( is_array( $payment ) && ! empty( $payment['method'] ) ) {
				$info['gateway'] = (string) $payment['method'];
			}
			$info['coupon'] = (string) get_post_meta( $order_id, 'tc_discount_code', true );
			$buyer          = is_array( $cart ) && isset( $cart['buyer_data'] ) && is_array( $cart['buyer_data'] ) ? $cart['buyer_data'] : array();
			$info['email']  = isset( $buyer['email_post_meta'] ) ? (string) $buyer['email_post_meta'] : '';
			$info['buyer_answers'] = $buyer;
			foreach ( array( 'country_post_meta', 'billing_country_post_meta' ) as $k ) {
				if ( ! empty( $buyer[ $k ] ) && 2 === strlen( (string) $buyer[ $k ] ) ) {
					$info['country'] = (string) $buyer[ $k ];
					break;
				}
			}
			return $info;
		}

		/**
		 * Choice fields of Custom Forms (select, radio, checkbox) and number fields, when the add-on is in use.
		 * Free text is never indexed: it can hold names, e-mails and other personal data.
		 *
		 * @return array field_id => [ id, name, label, scope buyer|owner, type choice|multi|number, choices[], form ]
		 */
		public static function answer_fields() {
			static $fields = null;
			if ( null !== $fields ) {
				return $fields;
			}
			$fields = array();
			if ( ! post_type_exists( 'tc_form_fields' ) && ! post_type_exists( 'tc_forms' ) ) {
				global $wpdb;
				// The add-on may be off while its fields still exist: read them anyway (only if any exist).
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cheap existence check.
				if ( ! $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'tc_form_fields' LIMIT 1" ) ) {
					return $fields;
				}
			}
			$types = array(
				'tc_select_field_form_element'   => 'choice',
				'tc_radio_field_form_element'    => 'choice',
				'tc_checkbox_field_form_element' => 'multi',
				'tc_number_field_form_element'   => 'number',
			);
			$ids = get_posts(
				array(
					'post_type'      => 'tc_form_fields',
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			foreach ( $ids as $id ) {
				$class = (string) get_post_meta( $id, 'field_type', true );
				$name  = (string) get_post_meta( $id, 'name', true );
				if ( ! isset( $types[ $class ] ) || '' === $name ) {
					continue;
				}
				$field = get_post( $id );
				$form  = $field ? (int) $field->post_parent : 0;
				$scope = 'buyer' === get_post_meta( $form, 'form_type', true ) ? 'buyer' : 'owner';
				$choices = array();
				if ( 'number' !== $types[ $class ] && $field ) {
					foreach ( explode( ',', wp_strip_all_tags( $field->post_content ) ) as $c ) {
						$c = trim( $c );
						if ( '' !== $c ) {
							$choices[] = $c;
						}
					}
				}
				$fields[ (int) $id ] = array(
					'id'      => (int) $id,
					'name'    => $name,
					'label'   => $field ? html_entity_decode( $field->post_title, ENT_QUOTES, get_bloginfo( 'charset' ) ) : $name,
					'scope'   => $scope,
					'type'    => $types[ $class ],
					'choices' => $choices,
					'form'    => $form,
				);
			}
			return $fields;
		}

		/**
		 * Answers of one ticket (owner fields) and of its order (buyer fields).
		 *
		 * @return array List of [ field_id, scope, value ].
		 */
		protected static function answer_values( $ticket_id, $order_id, $order ) {
			$out = array();
			foreach ( self::answer_fields() as $f ) {
				if ( 'owner' === $f['scope'] ) {
					$raw = get_post_meta( $ticket_id, $f['name'], true );
				} else {
					$key = $f['name'] . '_post_meta';
					$raw = isset( $order['buyer_answers'][ $key ] ) ? $order['buyer_answers'][ $key ] : '';
				}
				if ( is_array( $raw ) ) {
					$values = $raw;
				} elseif ( 'multi' === $f['type'] ) {
					$values = explode( ',', (string) $raw );
				} else {
					$values = array( $raw );
				}
				foreach ( $values as $v ) {
					$v = trim( wp_strip_all_tags( (string) $v ) );
					if ( '' === $v ) {
						continue;
					}
					if ( 'number' === $f['type'] ) {
						if ( ! is_numeric( $v ) ) {
							continue;
						}
					} elseif ( $f['choices'] && ! in_array( $v, $f['choices'], true ) ) {
						// Only the offered choices: anything else could be typed text.
						continue;
					}
					$out[] = array( $f['id'], $f['scope'], function_exists( 'mb_substr' ) ? mb_substr( $v, 0, 190 ) : substr( $v, 0, 190 ) );
				}
			}
			return $out;
		}

		/**
		 * What one ticket was sold for (tax and fees included, as the buyer paid).
		 */
		public static function ticket_revenue( $ticket_id, $order ) {
			if ( ! empty( $order['is_woo'] ) ) {
				$item = (int) get_post_meta( $ticket_id, 'item_id', true );
				return isset( $order['items'][ $item ] ) ? (float) $order['items'][ $item ] : 0.0;
			}
			$total = get_post_meta( $ticket_id, 'ticket_total', true );
			if ( '' !== $total && is_numeric( $total ) ) {
				return (float) $total;
			}
			// Older orders: the order total shared by its tickets.
			return $order['count'] > 0 ? (float) $order['total'] / $order['count'] : 0.0;
		}

		/**
		 * Discount on one ticket: WooCommerce line subtotal minus total; standalone price minus what was paid when a code was used.
		 */
		public static function ticket_discount( $ticket_id, $type_id, $order ) {
			if ( ! empty( $order['is_woo'] ) ) {
				$item = (int) get_post_meta( $ticket_id, 'item_id', true );
				return isset( $order['discount'][ $item ] ) ? (float) $order['discount'][ $item ] : 0.0;
			}
			if ( '' === $order['coupon'] || ! $type_id ) {
				return 0.0;
			}
			$price = get_post_meta( $type_id, 'price_per_ticket', true );
			$paid  = get_post_meta( $ticket_id, 'ticket_total', true );
			if ( ! is_numeric( $price ) || ! is_numeric( $paid ) ) {
				return 0.0;
			}
			return max( 0.0, (float) $price - (float) $paid );
		}
	}
}
