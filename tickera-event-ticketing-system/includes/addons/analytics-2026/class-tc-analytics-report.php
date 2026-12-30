<?php
/**
 * Numbers for the Statistics screen: tickets, revenue and check-ins of one event,
 * one date of a recurring event, or all events. Works the same in standalone
 * Tickera and with Bridge for WooCommerce.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Report' ) ) {

	/**
	 * One report.
	 */
	class TC_Analytics_Report {

		/** Event ID, 0 = all events. */
		public $event_id = 0;

		/** Date of a recurring event ("Y-m-d H:i:s"), '' = all dates. */
		public $occurrence = '';

		/** Ticket rows: id, order, type, event, start, state, revenue, order_ts, checkins[]. */
		protected $tickets = null;

		/** Most tickets one report reads straight from the tickets while the index is being built. */
		const LIVE_LIMIT = 2000;

		/** Whether the live read stopped at the limit: the numbers cover the newest tickets only. */
		protected $live_limited = false;

		/**
		 * @param int    $event_id   Event ID, 0 = all.
		 * @param string $occurrence Date, '' = all.
		 */
		public function __construct( $event_id = 0, $occurrence = '' ) {
			$this->event_id   = (int) $event_id;
			$this->occurrence = (string) $occurrence;
		}

		/**
		 * Whether WooCommerce sells the tickets (Bridge for WooCommerce).
		 *
		 * @return bool
		 */
		public static function is_bridge() {
			return function_exists( 'tickera_apply_filters' ) && (bool) tickera_apply_filters( 'tickera_bridge_for_woocommerce_is_active', false );
		}

		/**
		 * Most tickets a report reads straight from the tickets in one request, while the index is
		 * still being built. A site with hundreds of thousands of tickets cannot load them all in
		 * one page view (it ran out of a 1 GB memory limit); the newest ones are enough to show a
		 * report until the index is ready.
		 *
		 * @return int
		 */
		public static function live_limit() {
			return max( 1, (int) apply_filters( 'tickera_analytics_live_limit', self::LIVE_LIMIT ) );
		}

		/**
		 * Whether the numbers came from the newest tickets only (the selection has more tickets
		 * than live_limit()). True only while the index is not ready.
		 *
		 * @return bool
		 */
		public function live_limited() {
			$this->tickets();
			return $this->live_limited;
		}

		/* ------------------------------------------------------------------ */
		/* Raw rows                                                           */
		/* ------------------------------------------------------------------ */

		/**
		 * Every ticket of the selection, with its order's state.
		 *
		 * @return array
		 */
		public function tickets() {
			if ( null !== $this->tickets ) {
				return $this->tickets;
			}
			$this->tickets = TC_Analytics_Index::ready() ? $this->tickets_from_index() : $this->tickets_live();
			return $this->tickets;
		}

		/**
		 * Rows of the report from the analytics index (one query).
		 *
		 * @return array
		 */
		protected function tickets_from_index() {
			global $wpdb;
			TC_Analytics_Index::flush();
			$where = array( '1=1' );
			$args  = array();
			if ( $this->event_id ) {
				$where[] = 'event_id = %d';
				$args[]  = $this->event_id;
			}
			if ( '' !== $this->occurrence ) {
				$where[] = 'occurrence = %s';
				$args[]  = $this->occurrence;
			}
			$table = TC_Analytics_Index::tickets_table();
			$sql   = "SELECT ticket_id, order_id, type_id, event_id, occurrence, state, ordered_ts, revenue, checkins, first_in FROM {$table} WHERE " . implode( ' AND ', $where );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Index table, values prepared below.
			$rows = $wpdb->get_results( $args ? $wpdb->prepare( $sql, $args ) : $sql, ARRAY_A );
			$out  = array();
			foreach ( (array) $rows as $r ) {
				$out[] = array(
					'id'       => (int) $r['ticket_id'],
					'order'    => (int) $r['order_id'],
					'type'     => (int) $r['type_id'],
					'event'    => (int) $r['event_id'],
					'start'    => (string) $r['occurrence'],
					'state'    => (string) $r['state'],
					'order_ts' => (int) $r['ordered_ts'],
					'revenue'  => (float) $r['revenue'],
					'checkins' => (int) $r['checkins'] ? array( (int) $r['first_in'] ) : array(),
				);
			}
			return $out;
		}

		/**
		 * Rows of the report read from the tickets themselves (before the index is filled).
		 *
		 * @return array
		 */
		protected function tickets_live() {
			$limit = self::live_limit();
			$args  = array(
				'post_type'              => 'tc_tickets_instances',
				// Bridge moves the tickets of a cancelled order to the trash: still counted as cancelled.
				'post_status'            => array( 'publish', 'trash' ),
				// The newest tickets first, at most live_limit(): one request must not read every
				// ticket of the site while the index is still being built.
				'posts_per_page'         => $limit + 1,
				'orderby'                => 'ID',
				'order'                  => 'DESC',
				// Not 'id=>parent': WordPress returns other keys for that from its query cache.
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			);
			$meta = array();
			if ( $this->event_id ) {
				$meta[] = array(
					'key'   => 'event_id',
					'value' => (string) $this->event_id,
				);
			}
			if ( '' !== $this->occurrence ) {
				$meta[] = array(
					'key'   => 'tc_occurrence_start',
					'value' => $this->occurrence,
				);
			}
			if ( $meta ) {
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Tickets of one event / date.
				$args['meta_query'] = $meta;
			}
			$ids = array_map( 'intval', get_posts( $args ) );
			if ( ! $ids ) {
				return array();
			}
			if ( count( $ids ) > $limit ) {
				$this->live_limited = true;
				$ids                = array_slice( $ids, 0, $limit );
			}
			_prime_post_caches( $ids, false, true );
			$orders = array();
			$out    = array();
			foreach ( $ids as $id ) {
				$row = TC_Analytics_Index::row( $id, $orders );
				if ( ! $row ) {
					continue;
				}
				$out[] = array(
					'id'       => $id,
					'order'    => (int) $row['order_id'],
					'type'     => (int) $row['type_id'],
					'event'    => (int) $row['event_id'],
					'start'    => (string) $row['occurrence'],
					'state'    => (string) $row['state'],
					'order_ts' => (int) $row['ordered_ts'],
					'revenue'  => (float) $row['revenue'],
					'checkins' => $row['checkins'] ? array( (int) $row['first_in'] ) : array(),
				);
			}
			return $out;
		}

		/* ------------------------------------------------------------------ */
		/* Figures                                                            */
		/* ------------------------------------------------------------------ */

		/**
		 * Headline numbers.
		 *
		 * @return array
		 */
		public function summary() {
			$s = array(
				'sold'      => 0,
				'pending'   => 0,
				'refunded'  => 0,
				'cancelled' => 0,
				'revenue'   => 0.0,
				'orders'    => 0,
				'checked'   => 0,
				'rate'      => 0.0,
				'capacity'  => null,
				'left'      => null,
			);
			$orders = array();
			foreach ( $this->tickets() as $t ) {
				if ( 'paid' === $t['state'] ) {
					++$s['sold'];
					$s['revenue']           += $t['revenue'];
					$orders[ $t['order'] ] = true;
					if ( $t['checkins'] ) {
						++$s['checked'];
					}
				} elseif ( isset( $s[ $t['state'] ] ) ) {
					++$s[ $t['state'] ];
				}
			}
			$s['orders'] = count( $orders );
			$s['rate']   = $s['sold'] ? round( 100 * $s['checked'] / $s['sold'], 1 ) : 0.0;

			$types = $this->by_type();
			$cap   = 0;
			$left  = 0;
			$known = (bool) $types;
			foreach ( $types as $row ) {
				if ( null === $row['left'] ) {
					$known = false;
					break;
				}
				// Unpaid orders hold their tickets too.
				$cap  += $row['left'] + $row['sold'] + $row['pending'];
				$left += $row['left'];
			}
			if ( $known && $this->event_id ) {
				$s['capacity'] = $cap;
				$s['left']     = $left;
			}
			return $s;
		}

		/**
		 * Ticket types of the event (all of them, sold or not); of all events when none is picked.
		 *
		 * @return int[]
		 */
		protected function event_types() {
			$ids = array();
			foreach ( $this->tickets() as $t ) {
				$ids[ $t['type'] ] = true;
			}
			if ( $this->event_id ) {
				$key   = self::is_bridge() ? '_event_name' : 'event_name';
				$types = get_posts(
					array(
						'post_type'      => self::is_bridge() ? array( 'product', 'product_variation' ) : 'tc_tickets',
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Ticket types of one event.
						'meta_key'       => $key,
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Ticket types of one event.
						'meta_value'     => (string) $this->event_id,
					)
				);
				foreach ( $types as $id ) {
					$ids[ (int) $id ] = true;
				}
			}
			unset( $ids[0] );
			return array_keys( $ids );
		}

		/**
		 * Tickets left of a ticket type for the selection, or null (unlimited / not one date).
		 *
		 * @param int $type_id Ticket type or product ID.
		 * @return int|null
		 */
		protected function left_of( $type_id ) {
			if ( ! $this->event_id ) {
				return null;
			}
			$recurring = class_exists( 'TC_Recurring_Event' ) && \TC_Recurring_Event::is_recurring( $this->event_id );
			if ( $recurring ) {
				return '' !== $this->occurrence && class_exists( 'TC_Recurring_Availability' )
					? \TC_Recurring_Availability::left( $type_id, $this->event_id, $this->occurrence )
					: null;
			}
			if ( function_exists( 'wc_get_product' ) && in_array( get_post_type( $type_id ), array( 'product', 'product_variation' ), true ) ) {
				$product = wc_get_product( $type_id );
				return ( $product && $product->managing_stock() ) ? max( 0, (int) $product->get_stock_quantity() ) : null;
			}
			if ( function_exists( 'tickera_get_tickets_count_left' ) ) {
				$left = tickera_get_tickets_count_left( $type_id );
				return is_numeric( $left ) ? max( 0, (int) $left ) : null;
			}
			return null;
		}

		/**
		 * One row per ticket type.
		 *
		 * @return array
		 */
		public function by_type() {
			$rows = array();
			foreach ( $this->event_types() as $type_id ) {
				$rows[ $type_id ] = array(
					'id'        => $type_id,
					'label'     => html_entity_decode( get_the_title( $type_id ), ENT_QUOTES, get_bloginfo( 'charset' ) ),
					'event'     => '',
					'sold'      => 0,
					'checked'   => 0,
					'pending'   => 0,
					'refunded'  => 0,
					'cancelled' => 0,
					'revenue'   => 0.0,
					'left'      => null,
				);
			}
			foreach ( $this->tickets() as $t ) {
				if ( ! isset( $rows[ $t['type'] ] ) ) {
					continue;
				}
				$r = &$rows[ $t['type'] ];
				if ( 'paid' === $t['state'] ) {
					++$r['sold'];
					$r['revenue'] += $t['revenue'];
					if ( $t['checkins'] ) {
						++$r['checked'];
					}
				} elseif ( 'pending' === $t['state'] ) {
					++$r['pending'];
				} elseif ( 'refunded' === $t['state'] ) {
					++$r['refunded'];
				} elseif ( 'cancelled' === $t['state'] ) {
					++$r['cancelled'];
				}
				if ( ! $this->event_id && '' === $r['event'] ) {
					$r['event'] = html_entity_decode( get_the_title( $t['event'] ), ENT_QUOTES, get_bloginfo( 'charset' ) );
				}
				unset( $r );
			}
			foreach ( $rows as $type_id => $row ) {
				$rows[ $type_id ]['left'] = $this->left_of( $type_id );
				$rows[ $type_id ]['rate'] = $row['sold'] ? round( 100 * $row['checked'] / $row['sold'], 1 ) : 0.0;
			}
			usort(
				$rows,
				function ( $a, $b ) {
					return $b['sold'] - $a['sold'];
				}
			);
			return array_values( $rows );
		}

		/**
		 * One row per date of a recurring event between two days (inclusive), dates
		 * without tickets included, like Venuera's "Sales by date".
		 *
		 * @param string $from "Y-m-d".
		 * @param string $to   "Y-m-d".
		 * @return array
		 */
		public function by_date( $from, $to ) {
			if ( ! $this->event_id || ! class_exists( 'TC_Recurring_Event' ) || ! \TC_Recurring_Event::is_recurring( $this->event_id ) ) {
				return array();
			}
			$rows = array();
			foreach ( \TC_Recurring_Occurrences::get_virtual_occurrences( $this->event_id, 5000, $to . ' 23:59:59', $from . ' 00:00:00' ) as $occ ) {
				if ( substr( $occ->start_datetime, 0, 10 ) < $from || substr( $occ->start_datetime, 0, 10 ) > $to ) {
					continue;
				}
				$rows[ $occ->start_datetime ] = array(
					'start'   => $occ->start_datetime,
					'end'     => $occ->end_datetime,
					'sold'    => 0,
					'checked' => 0,
					'revenue' => 0.0,
					'left'    => null,
				);
			}
			// Tickets on dates no longer in the rule are kept, so nothing sold disappears.
			foreach ( $this->tickets() as $t ) {
				$day = substr( $t['start'], 0, 10 );
				if ( '' === $t['start'] || $day < $from || $day > $to ) {
					continue;
				}
				if ( ! isset( $rows[ $t['start'] ] ) ) {
					$rows[ $t['start'] ] = array(
						'start'   => $t['start'],
						'end'     => '',
						'sold'    => 0,
						'checked' => 0,
						'revenue' => 0.0,
						'left'    => null,
					);
				}
				if ( 'paid' === $t['state'] ) {
					++$rows[ $t['start'] ]['sold'];
					$rows[ $t['start'] ]['revenue'] += $t['revenue'];
					if ( $t['checkins'] ) {
						++$rows[ $t['start'] ]['checked'];
					}
				}
			}
			ksort( $rows );
			$types = $this->event_types();
			foreach ( $rows as $start => $row ) {
				$left = 0;
				foreach ( $types as $type_id ) {
					$l = class_exists( 'TC_Recurring_Availability' ) ? \TC_Recurring_Availability::left( $type_id, $this->event_id, $start ) : null;
					if ( null === $l ) {
						$left = null;
						break;
					}
					$left += $l;
				}
				$rows[ $start ]['left'] = $types ? $left : null;
			}
			return array_values( $rows );
		}

		/**
		 * Paid tickets per day over the last N days (by order date, site time).
		 *
		 * @param int $days Days.
		 * @return array List of [ day "Y-m-d", tickets, revenue ].
		 */
		public function sales_by_day( $days ) {
			$days  = max( 1, (int) $days );
			$tz    = wp_timezone();
			$today = new \DateTime( 'today', $tz );
			$out   = array();
			for ( $i = $days - 1; $i >= 0; $i-- ) {
				$d                            = ( clone $today )->modify( "-{$i} days" )->format( 'Y-m-d' );
				$out[ $d ]                    = array( $d, 0, 0.0 );
			}
			foreach ( $this->tickets() as $t ) {
				if ( 'paid' !== $t['state'] || ! $t['order_ts'] ) {
					continue;
				}
				$d = wp_date( 'Y-m-d', $t['order_ts'], $tz );
				if ( isset( $out[ $d ] ) ) {
					++$out[ $d ][1];
					$out[ $d ][2] += $t['revenue'];
				}
			}
			return array_values( $out );
		}

		/**
		 * Check-ins over time: by hour when they all fall on one day (a single date), by day otherwise.
		 *
		 * @return array { unit: hour|day, rows: [ label key, count ] }
		 */
		public function checkins_over_time() {
			$stamps = array();
			foreach ( $this->tickets() as $t ) {
				if ( 'paid' === $t['state'] && $t['checkins'] ) {
					$stamps[] = min( array_filter( $t['checkins'] ) ? array_filter( $t['checkins'] ) : array( 0 ) );
				}
			}
			$stamps = array_values( array_filter( $stamps ) );
			if ( ! $stamps ) {
				return array(
					'unit' => 'hour',
					'rows' => array(),
				);
			}
			// date_checked is a local timestamp (Tickera shifts it to site time), so gmdate() reads it as is.
			$first_day = gmdate( 'Y-m-d', min( $stamps ) );
			$last_day  = gmdate( 'Y-m-d', max( $stamps ) );
			if ( $first_day === $last_day ) {
				$from = (int) gmdate( 'G', min( $stamps ) );
				$to   = (int) gmdate( 'G', max( $stamps ) );
				$rows = array();
				for ( $h = $from; $h <= $to; $h++ ) {
					$rows[ $h ] = array( sprintf( '%02d:00', $h ), 0 );
				}
				foreach ( $stamps as $ts ) {
					++$rows[ (int) gmdate( 'G', $ts ) ][1];
				}
				return array(
					'unit' => 'hour',
					'day'  => $first_day,
					'rows' => array_values( $rows ),
				);
			}
			$rows = array();
			$d    = new \DateTime( $first_day, new \DateTimeZone( 'UTC' ) );
			$end  = new \DateTime( $last_day, new \DateTimeZone( 'UTC' ) );
			$n    = 0;
			while ( $d <= $end && $n < 400 ) {
				$rows[ $d->format( 'Y-m-d' ) ] = array( $d->format( 'Y-m-d' ), 0 );
				$d->modify( '+1 day' );
				++$n;
			}
			foreach ( $stamps as $ts ) {
				$k = gmdate( 'Y-m-d', $ts );
				if ( isset( $rows[ $k ] ) ) {
					++$rows[ $k ][1];
				}
			}
			return array(
				'unit' => 'day',
				'rows' => array_values( $rows ),
			);
		}
	}
}
