<?php
/**
 * Analytics queries on the index tables: everything is a GROUP BY in the
 * database, so the screen stays fast with hundreds of thousands of tickets.
 *
 * Filter (array):
 *   event_id   int     0 = all events
 *   occurrence string  "Y-m-d H:i:s" of a recurring date, '' = all dates
 *   from, to   string  "Y-m-d", order date (site time), '' = no limit
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Query' ) ) {

	class TC_Analytics_Query {

		/** @var array Normalized filter. */
		protected $f;

		public function __construct( $filter = array() ) {
			$this->f = array(
				'event_id'   => isset( $filter['event_id'] ) ? (int) $filter['event_id'] : 0,
				'occurrence' => isset( $filter['occurrence'] ) ? (string) $filter['occurrence'] : '',
				'from'       => isset( $filter['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $filter['from'] ) ? $filter['from'] : '',
				'to'         => isset( $filter['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $filter['to'] ) ? $filter['to'] : '',
			);
			TC_Analytics_Index::flush();
		}

		public function filter() {
			return $this->f;
		}

		/**
		 * The same filter one period earlier (same length), or null when there is no period.
		 *
		 * @return TC_Analytics_Query|null
		 */
		public function previous() {
			if ( '' === $this->f['from'] || '' === $this->f['to'] ) {
				return null;
			}
			$from = new \DateTime( $this->f['from'] );
			$to   = new \DateTime( $this->f['to'] );
			$days = (int) $from->diff( $to )->days + 1;
			$pto  = ( clone $from )->modify( '-1 day' );
			$pfr  = ( clone $pto )->modify( '-' . ( $days - 1 ) . ' days' );
			return new self( array_merge( $this->f, array( 'from' => $pfr->format( 'Y-m-d' ), 'to' => $pto->format( 'Y-m-d' ) ) ) );
		}

		/**
		 * WHERE clause for the tickets table.
		 *
		 * @param string $alias  Table alias.
		 * @param bool   $period Apply the order-date period.
		 * @return string Prepared SQL.
		 */
		protected function where( $alias = 't', $period = true ) {
			global $wpdb;
			$w = array( '1=1' );
			if ( $this->f['event_id'] ) {
				$w[] = $wpdb->prepare( "{$alias}.event_id = %d", $this->f['event_id'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Alias is code.
			}
			if ( '' !== $this->f['occurrence'] ) {
				$w[] = $wpdb->prepare( "{$alias}.occurrence = %s", $this->f['occurrence'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Alias is code.
			}
			if ( $period && '' !== $this->f['from'] ) {
				$w[] = $wpdb->prepare( "{$alias}.ordered_local >= %s", $this->f['from'] . ' 00:00:00' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Alias is code.
			}
			if ( $period && '' !== $this->f['to'] ) {
				$w[] = $wpdb->prepare( "{$alias}.ordered_local <= %s", $this->f['to'] . ' 23:59:59' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Alias is code.
			}
			return implode( ' AND ', $w );
		}

		protected function t() {
			return TC_Analytics_Index::tickets_table();
		}

		/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Index tables; every value goes through where() / prepare(). */

		/**
		 * Headline numbers for the period.
		 *
		 * @return array
		 */
		public function overview() {
			global $wpdb;
			$t   = $this->t();
			$w   = $this->where();
			$row = $wpdb->get_row(
				"SELECT
					SUM(CASE WHEN state = 'paid' THEN 1 ELSE 0 END) AS tickets,
					SUM(CASE WHEN state = 'paid' THEN revenue ELSE 0 END) AS revenue,
					COUNT(DISTINCT CASE WHEN state = 'paid' THEN order_id END) AS orders,
					COUNT(DISTINCT CASE WHEN state = 'paid' AND buyer <> '' THEN buyer END) AS buyers,
					SUM(CASE WHEN state = 'paid' THEN discount ELSE 0 END) AS discount,
					SUM(CASE WHEN state = 'paid' AND checkins > 0 THEN 1 ELSE 0 END) AS checked,
					SUM(CASE WHEN state = 'pending' THEN 1 ELSE 0 END) AS pending,
					SUM(CASE WHEN state = 'refunded' THEN 1 ELSE 0 END) AS refunded,
					SUM(CASE WHEN state = 'refunded' THEN revenue ELSE 0 END) AS refunded_amount,
					SUM(CASE WHEN state = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
				FROM {$t} t WHERE {$w}",
				ARRAY_A
			);
			$o = array();
			foreach ( (array) $row as $k => $v ) {
				$o[ $k ] = in_array( $k, array( 'revenue', 'discount', 'refunded_amount' ), true ) ? round( (float) $v, 2 ) : (int) $v;
			}
			$o['aov']           = $o['orders'] ? round( $o['revenue'] / $o['orders'], 2 ) : 0.0;
			$o['per_order']     = $o['orders'] ? round( $o['tickets'] / $o['orders'], 2 ) : 0.0;
			$o['checkin_rate']  = $o['tickets'] ? round( 100 * $o['checked'] / $o['tickets'], 1 ) : 0.0;
			$sold_and_back      = $o['tickets'] + $o['refunded'];
			$o['refund_rate']   = $sold_and_back ? round( 100 * $o['refunded'] / $sold_and_back, 1 ) : 0.0;
			$o['returning']     = $this->returning_buyers();
			$o['new_buyers']    = max( 0, $o['buyers'] - $o['returning'] );
			return $o;
		}

		/**
		 * Buyers of the period who had bought before it (any event).
		 *
		 * @return int
		 */
		public function returning_buyers() {
			global $wpdb;
			$t = $this->t();
			$w = $this->where();
			return (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM (
					SELECT t.buyer, MIN(t.ordered_ts) AS first_here FROM {$t} t WHERE {$w} AND t.state = 'paid' AND t.buyer <> '' GROUP BY t.buyer
				) b WHERE EXISTS (
					SELECT 1 FROM {$t} p WHERE p.buyer = b.buyer AND p.state = 'paid' AND p.ordered_ts < b.first_here
				)"
			);
		}

		/**
		 * Paid tickets and revenue per day, week or month of the order date (empty buckets included).
		 *
		 * @param string $unit day|week|month.
		 * @return array List of [ key, tickets, revenue ].
		 */
		public function sales_series( $unit = 'day' ) {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results( "SELECT SUBSTR(ordered_local, 1, 10) AS d, COUNT(*) AS n, SUM(revenue) AS r FROM {$t} t WHERE {$w} AND state = 'paid' AND ordered_local <> '' GROUP BY SUBSTR(ordered_local, 1, 10) ORDER BY d", ARRAY_A );
			$by   = array();
			foreach ( (array) $rows as $r ) {
				$k = self::bucket( $r['d'], $unit );
				if ( ! isset( $by[ $k ] ) ) {
					$by[ $k ] = array( $k, 0, 0.0 );
				}
				$by[ $k ][1] += (int) $r['n'];
				$by[ $k ][2] += (float) $r['r'];
			}
			// Empty buckets from the start of the period (or the first sale) to its end (or today).
			$from = '' !== $this->f['from'] ? $this->f['from'] : ( $rows ? $rows[0]['d'] : wp_date( 'Y-m-d' ) );
			$to   = '' !== $this->f['to'] ? min( $this->f['to'], max( wp_date( 'Y-m-d' ), $rows ? end( $rows )['d'] : '' ) ) : wp_date( 'Y-m-d' );
			$out  = array();
			$d    = new \DateTime( $from );
			$end  = new \DateTime( $to );
			$n    = 0;
			while ( $d <= $end && $n < 3700 ) {
				$k = self::bucket( $d->format( 'Y-m-d' ), $unit );
				if ( ! isset( $out[ $k ] ) ) {
					$out[ $k ] = isset( $by[ $k ] ) ? $by[ $k ] : array( $k, 0, 0.0 );
				}
				$d->modify( '+1 day' );
				++$n;
			}
			foreach ( $out as $k => $v ) {
				$out[ $k ][2] = round( $v[2], 2 );
			}
			return array_values( $out );
		}

		/**
		 * Bucket key of a day: the day, the Monday of its week, or "Y-m".
		 */
		public static function bucket( $day, $unit ) {
			if ( 'month' === $unit ) {
				return substr( $day, 0, 7 );
			}
			if ( 'week' === $unit ) {
				$d = new \DateTime( $day );
				$d->modify( '-' . ( ( (int) $d->format( 'N' ) ) - 1 ) . ' days' );
				return $d->format( 'Y-m-d' );
			}
			return $day;
		}

		/**
		 * When people buy: paid tickets by weekday (0 = Sunday) and hour.
		 *
		 * @return int[][] [ dow ][ hour ] => tickets.
		 */
		public function heatmap() {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$grid = array_fill( 0, 7, array_fill( 0, 24, 0 ) );
			foreach ( (array) $wpdb->get_results( "SELECT ordered_dow AS d, ordered_hour AS h, COUNT(*) AS n FROM {$t} t WHERE {$w} AND state = 'paid' AND ordered_ts > 0 GROUP BY ordered_dow, ordered_hour", ARRAY_A ) as $r ) {
				$grid[ (int) $r['d'] ][ (int) $r['h'] ] = (int) $r['n'];
			}
			return $grid;
		}

		/**
		 * How long before the event people buy (days between order and the ticket's date).
		 *
		 * @return array List of [ label key, tickets ].
		 */
		public function lead_time() {
			global $wpdb;
			$t      = $this->t();
			$w      = $this->where();
			$starts = array();
			// Event start for tickets without a recurring date.
			$rows = $wpdb->get_results( "SELECT event_id, occurrence, SUBSTR(ordered_local, 1, 10) AS d, COUNT(*) AS n FROM {$t} t WHERE {$w} AND state = 'paid' AND ordered_local <> '' GROUP BY event_id, occurrence, SUBSTR(ordered_local, 1, 10)", ARRAY_A );
			$buckets = array(
				'same'  => 0,
				'1-3'   => 0,
				'4-7'   => 0,
				'8-14'  => 0,
				'15-30' => 0,
				'31-60' => 0,
				'61+'   => 0,
			);
			foreach ( (array) $rows as $r ) {
				$start = (string) $r['occurrence'];
				if ( '' === $start ) {
					$e = (int) $r['event_id'];
					if ( ! isset( $starts[ $e ] ) ) {
						$starts[ $e ] = (string) get_post_meta( $e, 'event_date_time', true );
					}
					$start = $starts[ $e ];
				}
				if ( '' === $start ) {
					continue;
				}
				$days = (int) floor( ( strtotime( substr( $start, 0, 10 ) . ' 00:00:00 UTC' ) - strtotime( $r['d'] . ' 00:00:00 UTC' ) ) / DAY_IN_SECONDS );
				$days = max( 0, $days );
				$k    = 0 === $days ? 'same' : ( $days <= 3 ? '1-3' : ( $days <= 7 ? '4-7' : ( $days <= 14 ? '8-14' : ( $days <= 30 ? '15-30' : ( $days <= 60 ? '31-60' : '61+' ) ) ) ) );
				$buckets[ $k ] += (int) $r['n'];
			}
			$out = array();
			foreach ( $buckets as $k => $n ) {
				$out[] = array( $k, $n );
			}
			return $out;
		}

		/**
		 * Paid sales grouped by one column: gateway, coupon or country.
		 *
		 * @param string $col gateway|coupon|country.
		 * @return array Rows: key, orders, tickets, revenue, discount.
		 */
		public function by_column( $col ) {
			global $wpdb;
			if ( ! in_array( $col, array( 'gateway', 'coupon', 'country' ), true ) ) {
				return array();
			}
			$t    = $this->t();
			$w    = $this->where();
			$skip = 'coupon' === $col ? "AND coupon <> ''" : '';
			$rows = $wpdb->get_results( "SELECT {$col} AS k, COUNT(DISTINCT order_id) AS orders, COUNT(*) AS tickets, SUM(revenue) AS revenue, SUM(discount) AS discount FROM {$t} t WHERE {$w} AND state = 'paid' {$skip} GROUP BY {$col} ORDER BY revenue DESC, tickets DESC", ARRAY_A );
			$out  = array();
			foreach ( (array) $rows as $r ) {
				$out[] = array(
					'key'      => (string) $r['k'],
					'orders'   => (int) $r['orders'],
					'tickets'  => (int) $r['tickets'],
					'revenue'  => round( (float) $r['revenue'], 2 ),
					'discount' => round( (float) $r['discount'], 2 ),
				);
			}
			return $out;
		}

		/**
		 * Order statuses of the period: tickets and amount per state.
		 *
		 * @return array state => [ tickets, orders, amount ].
		 */
		public function states() {
			global $wpdb;
			$t   = $this->t();
			$w   = $this->where();
			$out = array();
			foreach ( (array) $wpdb->get_results( "SELECT state, COUNT(*) AS n, COUNT(DISTINCT order_id) AS o, SUM(revenue) AS r FROM {$t} t WHERE {$w} GROUP BY state", ARRAY_A ) as $r ) {
				$out[ $r['state'] ] = array(
					'tickets' => (int) $r['n'],
					'orders'  => (int) $r['o'],
					'amount'  => round( (float) $r['r'], 2 ),
				);
			}
			return $out;
		}

		/**
		 * Biggest buyers of the period: buyer hash, orders, tickets, revenue, events, latest order.
		 *
		 * @param int $limit Rows.
		 * @return array
		 */
		public function top_buyers( $limit = 10 ) {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT buyer, COUNT(DISTINCT order_id) AS orders, COUNT(*) AS tickets, SUM(revenue) AS revenue, COUNT(DISTINCT event_id) AS events, MAX(order_id) AS last_order FROM {$t} t WHERE {$w} AND state = 'paid' AND buyer <> '' GROUP BY buyer ORDER BY revenue DESC, tickets DESC LIMIT %d", max( 1, (int) $limit ) ), ARRAY_A );
			$out  = array();
			foreach ( (array) $rows as $r ) {
				$out[] = array(
					'buyer'      => (string) $r['buyer'],
					'orders'     => (int) $r['orders'],
					'tickets'    => (int) $r['tickets'],
					'revenue'    => round( (float) $r['revenue'], 2 ),
					'events'     => (int) $r['events'],
					'last_order' => (int) $r['last_order'],
				);
			}
			return $out;
		}

		/**
		 * How many events the buyers of the period came to (loyalty): 1, 2, 3, 4-5, 6+ events, all time.
		 *
		 * @return array List of [ label, buyers ].
		 */
		public function loyalty() {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results(
				"SELECT a.events AS e, COUNT(*) AS n FROM (
					SELECT p.buyer, COUNT(DISTINCT p.event_id) AS events FROM {$t} p
					WHERE p.state = 'paid' AND p.buyer IN ( SELECT t.buyer FROM {$t} t WHERE {$w} AND t.state = 'paid' AND t.buyer <> '' )
					GROUP BY p.buyer
				) a GROUP BY a.events",
				ARRAY_A
			);
			$b = array( '1' => 0, '2' => 0, '3' => 0, '4-5' => 0, '6+' => 0 );
			foreach ( (array) $rows as $r ) {
				$e = (int) $r['e'];
				$k = $e <= 3 ? (string) max( 1, $e ) : ( $e <= 5 ? '4-5' : '6+' );
				$b[ $k ] += (int) $r['n'];
			}
			$out = array();
			foreach ( $b as $k => $n ) {
				$out[] = array( $k, $n );
			}
			return $out;
		}

		/**
		 * Every event with sales in the period: sold, revenue, checked in, refunded, first date.
		 *
		 * @return array
		 */
		public function events() {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results(
				"SELECT event_id,
					SUM(CASE WHEN state = 'paid' THEN 1 ELSE 0 END) AS sold,
					SUM(CASE WHEN state = 'paid' THEN revenue ELSE 0 END) AS revenue,
					SUM(CASE WHEN state = 'paid' AND checkins > 0 THEN 1 ELSE 0 END) AS checked,
					SUM(CASE WHEN state = 'refunded' THEN 1 ELSE 0 END) AS refunded,
					SUM(CASE WHEN state = 'pending' THEN 1 ELSE 0 END) AS pending,
					COUNT(DISTINCT CASE WHEN state = 'paid' THEN order_id END) AS orders
				FROM {$t} t WHERE {$w} GROUP BY event_id ORDER BY revenue DESC",
				ARRAY_A
			);
			$out = array();
			foreach ( (array) $rows as $r ) {
				$sold  = (int) $r['sold'];
				$out[] = array(
					'event'    => (int) $r['event_id'],
					'sold'     => $sold,
					'orders'   => (int) $r['orders'],
					'revenue'  => round( (float) $r['revenue'], 2 ),
					'checked'  => (int) $r['checked'],
					'rate'     => $sold ? round( 100 * (int) $r['checked'] / $sold, 1 ) : 0.0,
					'refunded' => (int) $r['refunded'],
					'pending'  => (int) $r['pending'],
				);
			}
			return $out;
		}

		/**
		 * Dates of a recurring event by weekday and by start time: which slots sell best.
		 *
		 * @return array { weekday: [ dow => [dates, sold, checked] ], time: [ "H:i" => [dates, sold, checked] ] }
		 */
		public function slots() {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results(
				"SELECT occurrence,
					SUM(CASE WHEN state = 'paid' THEN 1 ELSE 0 END) AS sold,
					SUM(CASE WHEN state = 'paid' AND checkins > 0 THEN 1 ELSE 0 END) AS checked
				FROM {$t} t WHERE {$w} AND occurrence <> '' GROUP BY occurrence",
				ARRAY_A
			);
			$dow  = array();
			$time = array();
			foreach ( (array) $rows as $r ) {
				$ts = strtotime( $r['occurrence'] . ' UTC' );
				if ( ! $ts ) {
					continue;
				}
				$d = (int) gmdate( 'w', $ts );
				$h = gmdate( 'H:i', $ts );
				foreach ( array( array( &$dow, $d ), array( &$time, $h ) ) as $pair ) {
					$arr = &$pair[0];
					$k   = $pair[1];
					if ( ! isset( $arr[ $k ] ) ) {
						$arr[ $k ] = array(
							'dates'   => 0,
							'sold'    => 0,
							'checked' => 0,
						);
					}
					++$arr[ $k ]['dates'];
					$arr[ $k ]['sold']    += (int) $r['sold'];
					$arr[ $k ]['checked'] += (int) $r['checked'];
					unset( $arr );
				}
			}
			ksort( $dow );
			ksort( $time );
			return array(
				'weekday' => $dow,
				'time'    => $time,
			);
		}

		/* ------------------------------------------------------------------ */
		/* Check-in                                                           */
		/* ------------------------------------------------------------------ */

		/**
		 * Check-in numbers: paid tickets, checked in, no-shows (dates that are over), scans by status.
		 *
		 * @return array
		 */
		public function checkin_overview() {
			global $wpdb;
			$t   = $this->t();
			$s   = TC_Analytics_Index::scans_table();
			$w   = $this->where( 't', false );
			$now = current_time( 'mysql' );
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT
						SUM(CASE WHEN state = 'paid' THEN 1 ELSE 0 END) AS paid,
						SUM(CASE WHEN state = 'paid' AND checkins > 0 THEN 1 ELSE 0 END) AS checked,
						SUM(CASE WHEN state = 'paid' AND checkins = 0 AND occurrence <> '' AND occurrence < %s THEN 1 ELSE 0 END) AS no_show_dated
					FROM {$t} t WHERE {$w}",
					$now
				),
				ARRAY_A
			);
			$o = array_map( 'intval', (array) $row );
			// Tickets of single (not recurring) events that are over and were never checked in.
			$o['no_show'] = $o['no_show_dated'] + $this->no_show_single( $now );
			unset( $o['no_show_dated'] );
			$o['rate'] = $o['paid'] ? round( 100 * $o['checked'] / $o['paid'], 1 ) : 0.0;
			$scans     = array();
			$ws        = $this->where( 's', false );
			$ws        = str_replace( array( 's.from', 's.to' ), '', $ws );
			foreach ( (array) $wpdb->get_results( "SELECT s.status AS st, s.direction AS dir, COUNT(*) AS n FROM {$s} s WHERE " . $this->scan_where() . ' GROUP BY s.status, s.direction', ARRAY_A ) as $r ) {
				$scans[ ( 'Pass' === $r['st'] ? 'pass' : 'fail' ) . '_' . $r['dir'] ] = ( isset( $scans[ ( 'Pass' === $r['st'] ? 'pass' : 'fail' ) . '_' . $r['dir'] ] ) ? $scans[ ( 'Pass' === $r['st'] ? 'pass' : 'fail' ) . '_' . $r['dir'] ] : 0 ) + (int) $r['n'];
			}
			$o['scans'] = $scans;
			return $o;
		}

		/**
		 * Paid, never checked-in tickets of single events whose end has passed.
		 */
		protected function no_show_single( $now ) {
			global $wpdb;
			$t     = $this->t();
			$w     = $this->where( 't', false );
			$count = 0;
			$rows  = $wpdb->get_results( "SELECT event_id, COUNT(*) AS n FROM {$t} t WHERE {$w} AND state = 'paid' AND checkins = 0 AND occurrence = '' GROUP BY event_id", ARRAY_A );
			foreach ( (array) $rows as $r ) {
				$end = (string) get_post_meta( (int) $r['event_id'], 'event_end_date_time', true );
				if ( '' !== $end && $end < $now ) {
					$count += (int) $r['n'];
				}
			}
			return $count;
		}

		/**
		 * WHERE clause for the scans table (event and date only).
		 */
		protected function scan_where() {
			global $wpdb;
			$w = array( '1=1' );
			if ( $this->f['event_id'] ) {
				$w[] = $wpdb->prepare( 's.event_id = %d', $this->f['event_id'] );
			}
			if ( '' !== $this->f['occurrence'] ) {
				$w[] = $wpdb->prepare( 's.occurrence = %s', $this->f['occurrence'] );
			}
			return implode( ' AND ', $w );
		}

		/**
		 * Arrivals (first pass of each ticket) in steps of N minutes on one day, or per day otherwise.
		 *
		 * @param int $step Minutes (15 by default).
		 * @return array { unit: minutes|day, day?, rows: [ label, count ] }
		 */
		public function arrivals( $step = 15 ) {
			global $wpdb;
			$t     = $this->t();
			$w     = $this->where( 't', false );
			$stamp = array_map( 'intval', (array) $wpdb->get_col( "SELECT first_in FROM {$t} t WHERE {$w} AND state = 'paid' AND checkins > 0 AND first_in > 0" ) );
			if ( ! $stamp ) {
				return array(
					'unit' => 'minutes',
					'rows' => array(),
				);
			}
			// first_in is a local timestamp (as Tickera stores check-ins), read with gmdate().
			$first = gmdate( 'Y-m-d', min( $stamp ) );
			$last  = gmdate( 'Y-m-d', max( $stamp ) );
			if ( $first === $last ) {
				$step = max( 5, (int) $step );
				$lo   = (int) floor( ( min( $stamp ) % DAY_IN_SECONDS ) / ( $step * 60 ) );
				$hi   = (int) floor( ( max( $stamp ) % DAY_IN_SECONDS ) / ( $step * 60 ) );
				$rows = array();
				for ( $i = $lo; $i <= $hi; $i++ ) {
					$rows[ $i ] = array( sprintf( '%02d:%02d', intdiv( $i * $step, 60 ), ( $i * $step ) % 60 ), 0 );
				}
				foreach ( $stamp as $ts ) {
					++$rows[ (int) floor( ( $ts % DAY_IN_SECONDS ) / ( $step * 60 ) ) ][1];
				}
				return array(
					'unit' => 'minutes',
					'day'  => $first,
					'rows' => array_values( $rows ),
				);
			}
			$rows = array();
			$d    = new \DateTime( $first, new \DateTimeZone( 'UTC' ) );
			$end  = new \DateTime( $last, new \DateTimeZone( 'UTC' ) );
			$n    = 0;
			while ( $d <= $end && $n < 400 ) {
				$rows[ $d->format( 'Y-m-d' ) ] = array( $d->format( 'Y-m-d' ), 0 );
				$d->modify( '+1 day' );
				++$n;
			}
			foreach ( $stamp as $ts ) {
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

		/**
		 * Scans per gate (API key): passes, failed, check-outs, first and last scan.
		 *
		 * @return array
		 */
		public function gates() {
			global $wpdb;
			$s    = TC_Analytics_Index::scans_table();
			$rows = $wpdb->get_results(
				"SELECT s.api_key_id AS k,
					SUM(CASE WHEN s.status = 'Pass' AND s.direction = 'in' THEN 1 ELSE 0 END) AS pass,
					SUM(CASE WHEN s.status <> 'Pass' THEN 1 ELSE 0 END) AS fail,
					SUM(CASE WHEN s.status = 'Pass' AND s.direction = 'out' THEN 1 ELSE 0 END) AS out_n,
					MIN(s.scanned) AS first_scan, MAX(s.scanned) AS last_scan
				FROM {$s} s WHERE " . $this->scan_where() . ' GROUP BY s.api_key_id ORDER BY pass DESC',
				ARRAY_A
			);
			$out = array();
			foreach ( (array) $rows as $r ) {
				$out[] = array(
					'key'   => (int) $r['k'],
					'pass'  => (int) $r['pass'],
					'fail'  => (int) $r['fail'],
					'out'   => (int) $r['out_n'],
					'first' => (int) $r['first_scan'],
					'last'  => (int) $r['last_scan'],
				);
			}
			return $out;
		}

		/**
		 * Check-in rate per ticket type.
		 *
		 * @return array type_id => [ paid, checked, rate ]
		 */
		public function checkin_by_type() {
			global $wpdb;
			$t   = $this->t();
			$w   = $this->where( 't', false );
			$out = array();
			foreach ( (array) $wpdb->get_results( "SELECT type_id, COUNT(*) AS paid, SUM(CASE WHEN checkins > 0 THEN 1 ELSE 0 END) AS checked FROM {$t} t WHERE {$w} AND state = 'paid' GROUP BY type_id ORDER BY paid DESC", ARRAY_A ) as $r ) {
				$p                          = (int) $r['paid'];
				$out[ (int) $r['type_id'] ] = array(
					'paid'    => $p,
					'checked' => (int) $r['checked'],
					'rate'    => $p ? round( 100 * (int) $r['checked'] / $p, 1 ) : 0.0,
				);
			}
			return $out;
		}

		/**
		 * Paid tickets not checked in (for a date that is over, or any): ticket IDs, newest first.
		 *
		 * @param int $limit Rows.
		 * @return int[]
		 */
		public function no_show_tickets( $limit = 200 ) {
			global $wpdb;
			$t = $this->t();
			$w = $this->where( 't', false );
			return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ticket_id FROM {$t} t WHERE {$w} AND state = 'paid' AND checkins = 0 ORDER BY ticket_id DESC LIMIT %d", max( 1, (int) $limit ) ) ) );
		}


		/* ------------------------------------------------------------------ */
		/* Audience and marketing                                             */
		/* ------------------------------------------------------------------ */

		/**
		 * Paid sales per channel (direct, search, social, e-mail, ads, AI assistants...).
		 *
		 * @return array Rows: key, orders, tickets, revenue, buyers.
		 */
		public function channels() {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results( "SELECT channel AS k, COUNT(DISTINCT order_id) AS orders, COUNT(*) AS tickets, SUM(revenue) AS revenue, COUNT(DISTINCT CASE WHEN buyer <> '' THEN buyer END) AS buyers FROM {$t} t WHERE {$w} AND state = 'paid' GROUP BY channel ORDER BY revenue DESC, tickets DESC", ARRAY_A );
			return $this->money_rows( $rows, array( 'orders', 'tickets', 'buyers' ) );
		}

		/**
		 * Paid sales per source, medium and campaign (top N).
		 *
		 * @param int $limit Rows.
		 * @return array Rows: channel, source, medium, campaign, orders, tickets, revenue.
		 */
		public function sources( $limit = 25 ) {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT channel, src, medium, campaign, COUNT(DISTINCT order_id) AS orders, COUNT(*) AS tickets, SUM(revenue) AS revenue FROM {$t} t WHERE {$w} AND state = 'paid' AND ( src <> '' OR campaign <> '' ) GROUP BY channel, src, medium, campaign ORDER BY revenue DESC, tickets DESC LIMIT %d", max( 1, (int) $limit ) ), ARRAY_A );
			return $this->money_rows( $rows, array( 'orders', 'tickets' ) );
		}

		/**
		 * Paid orders per device class.
		 *
		 * @return array Rows: key, orders, tickets, revenue.
		 */
		public function devices() {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results( "SELECT device AS k, COUNT(DISTINCT order_id) AS orders, COUNT(*) AS tickets, SUM(revenue) AS revenue FROM {$t} t WHERE {$w} AND state = 'paid' GROUP BY device ORDER BY orders DESC", ARRAY_A );
			return $this->money_rows( $rows, array( 'orders', 'tickets' ) );
		}

		/** Cast rows: integers, revenue rounded. */
		protected function money_rows( $rows, $ints ) {
			$out = array();
			foreach ( (array) $rows as $r ) {
				foreach ( $ints as $k ) {
					$r[ $k ] = (int) $r[ $k ];
				}
				$r['revenue'] = round( (float) $r['revenue'], 2 );
				if ( isset( $r['k'] ) ) {
					$r['key'] = (string) $r['k'];
					unset( $r['k'] );
				}
				$out[] = $r;
			}
			return $out;
		}

		/**
		 * Event page views in the period (per event, or of the picked event).
		 *
		 * @return array event_id => views.
		 */
		public function views() {
			global $wpdb;
			$v = TC_Analytics_Index::views_table();
			$w = array( '1=1' );
			if ( $this->f['event_id'] ) {
				$w[] = $wpdb->prepare( 'event_id = %d', $this->f['event_id'] );
			}
			if ( '' !== $this->f['from'] ) {
				$w[] = $wpdb->prepare( 'day >= %s', $this->f['from'] );
			}
			if ( '' !== $this->f['to'] ) {
				$w[] = $wpdb->prepare( 'day <= %s', $this->f['to'] );
			}
			$out = array();
			foreach ( (array) $wpdb->get_results( "SELECT event_id, SUM(views) AS n FROM {$v} WHERE " . implode( ' AND ', $w ) . ' GROUP BY event_id', ARRAY_A ) as $r ) {
				$out[ (int) $r['event_id'] ] = (int) $r['n'];
			}
			return $out;
		}

		/**
		 * Views per day in the period (empty days included).
		 *
		 * @return array List of [ day, views ].
		 */
		public function views_series() {
			global $wpdb;
			$v = TC_Analytics_Index::views_table();
			$w = array( '1=1' );
			if ( $this->f['event_id'] ) {
				$w[] = $wpdb->prepare( 'event_id = %d', $this->f['event_id'] );
			}
			$by = array();
			foreach ( (array) $wpdb->get_results( "SELECT day, SUM(views) AS n FROM {$v} WHERE " . implode( ' AND ', $w ) . ' GROUP BY day', ARRAY_A ) as $r ) {
				$by[ $r['day'] ] = (int) $r['n'];
			}
			$from = '' !== $this->f['from'] ? $this->f['from'] : ( $by ? min( array_keys( $by ) ) : wp_date( 'Y-m-d' ) );
			$to   = '' !== $this->f['to'] ? min( $this->f['to'], wp_date( 'Y-m-d' ) ) : wp_date( 'Y-m-d' );
			$out  = array();
			$d    = new \DateTime( $from );
			$end  = new \DateTime( $to );
			$n    = 0;
			while ( $d <= $end && $n < 3700 ) {
				$k     = $d->format( 'Y-m-d' );
				$out[] = array( $k, isset( $by[ $k ] ) ? $by[ $k ] : 0 );
				$d->modify( '+1 day' );
				++$n;
			}
			return $out;
		}

		/** First day with a counted view (0 = never). */
		public static function views_since() {
			global $wpdb;
			$v = TC_Analytics_Index::views_table();
			return (string) $wpdb->get_var( "SELECT MIN(day) FROM {$v}" );
		}

		/* ------------------------------------------------------------------ */
		/* Orders                                                             */
		/* ------------------------------------------------------------------ */

		/**
		 * How many tickets people buy at once: paid orders by size.
		 *
		 * @return array List of [ label, orders, tickets ].
		 */
		public function order_sizes() {
			global $wpdb;
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results( "SELECT o.n AS n, COUNT(*) AS orders FROM ( SELECT order_id, COUNT(*) AS n FROM {$t} t WHERE {$w} AND state = 'paid' GROUP BY order_id ) o GROUP BY o.n", ARRAY_A );
			$b    = array(
				'1'   => array( '1', 0, 0 ),
				'2'   => array( '2', 0, 0 ),
				'3-4' => array( '3-4', 0, 0 ),
				'5-9' => array( '5-9', 0, 0 ),
				'10+' => array( '10+', 0, 0 ),
			);
			foreach ( (array) $rows as $r ) {
				$n = (int) $r['n'];
				$k = 1 === $n ? '1' : ( 2 === $n ? '2' : ( $n <= 4 ? '3-4' : ( $n <= 9 ? '5-9' : '10+' ) ) );
				$b[ $k ][1] += (int) $r['orders'];
				$b[ $k ][2] += (int) $r['orders'] * $n;
			}
			return array_values( $b );
		}

		/**
		 * Orders per payment method and how they ended: paid, failed, cancelled, left unpaid.
		 * Pending orders younger than a day are still "in progress" and not counted as left unpaid.
		 *
		 * @return array Rows: key, orders, paid, failed, cancelled, unpaid, refunded, rate (paid share), lost (amount not paid).
		 */
		public function payments() {
			global $wpdb;
			$t     = $this->t();
			$w     = $this->where();
			$stale = time() - DAY_IN_SECONDS;
			$rows  = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT gateway AS k,
						COUNT(DISTINCT order_id) AS orders,
						COUNT(DISTINCT CASE WHEN state = 'paid' THEN order_id END) AS paid,
						COUNT(DISTINCT CASE WHEN status_raw IN ('wc-failed') THEN order_id END) AS failed,
						COUNT(DISTINCT CASE WHEN state = 'cancelled' AND status_raw NOT IN ('wc-failed') THEN order_id END) AS cancelled,
						COUNT(DISTINCT CASE WHEN state = 'pending' AND ordered_ts < %d THEN order_id END) AS unpaid,
						COUNT(DISTINCT CASE WHEN state = 'pending' AND ordered_ts >= %d THEN order_id END) AS open_n,
						COUNT(DISTINCT CASE WHEN state = 'refunded' THEN order_id END) AS refunded,
						SUM(CASE WHEN state IN ('cancelled','pending') THEN revenue ELSE 0 END) AS lost
					FROM {$t} t WHERE {$w} AND state <> 'other' GROUP BY gateway ORDER BY orders DESC",
					$stale,
					$stale
				),
				ARRAY_A
			);
			$out = array();
			foreach ( (array) $rows as $r ) {
				$done  = (int) $r['orders'] - (int) $r['open_n'];
				$out[] = array(
					'key'       => (string) $r['k'],
					'orders'    => (int) $r['orders'],
					'paid'      => (int) $r['paid'],
					'failed'    => (int) $r['failed'],
					'cancelled' => (int) $r['cancelled'],
					'unpaid'    => (int) $r['unpaid'],
					'open'      => (int) $r['open_n'],
					'refunded'  => (int) $r['refunded'],
					'rate'      => $done > 0 ? round( 100 * ( (int) $r['paid'] + (int) $r['refunded'] ) / $done, 1 ) : 0.0,
					'lost'      => round( (float) $r['lost'], 2 ),
				);
			}
			return $out;
		}

		/* ------------------------------------------------------------------ */
		/* Attendee answers (Custom Forms)                                    */
		/* ------------------------------------------------------------------ */

		/**
		 * Answers to choice and number fields: per field, how many tickets (attendee forms)
		 * or orders (buyer forms) picked each value. Paid tickets only.
		 *
		 * @return array List of fields: id, label, scope, type, total, rows [ value, count, share ], stats (number fields).
		 */
		public function answers() {
			global $wpdb;
			$fields = TC_Analytics_Index::answer_fields();
			if ( ! $fields ) {
				return array();
			}
			$a    = TC_Analytics_Index::answers_table();
			$t    = $this->t();
			$w    = $this->where();
			$rows = $wpdb->get_results(
				"SELECT a.field_id AS f, a.scope AS sc, a.value AS v, COUNT(DISTINCT a.ticket_id) AS tickets, COUNT(DISTINCT a.order_id) AS orders
				FROM {$a} a INNER JOIN {$t} t ON t.ticket_id = a.ticket_id
				WHERE {$w} AND t.state = 'paid' GROUP BY a.field_id, a.scope, a.value",
				ARRAY_A
			);
			$answered = array();
			foreach ( (array) $wpdb->get_results( "SELECT a.field_id AS f, COUNT(DISTINCT a.ticket_id) AS tickets, COUNT(DISTINCT a.order_id) AS orders FROM {$a} a INNER JOIN {$t} t ON t.ticket_id = a.ticket_id WHERE {$w} AND t.state = 'paid' GROUP BY a.field_id", ARRAY_A ) as $r ) {
				$answered[ (int) $r['f'] ] = $r;
			}
			$out = array();
			foreach ( (array) $rows as $r ) {
				$id = (int) $r['f'];
				if ( ! isset( $fields[ $id ] ) ) {
					continue;
				}
				$f = $fields[ $id ];
				if ( ! isset( $out[ $id ] ) ) {
					$out[ $id ] = array(
						'id'      => $id,
						'label'   => $f['label'],
						'scope'   => $f['scope'],
						'type'    => $f['type'],
						'total'   => isset( $answered[ $id ] ) ? (int) ( 'buyer' === $f['scope'] ? $answered[ $id ]['orders'] : $answered[ $id ]['tickets'] ) : 0,
						'rows'    => array(),
						'numbers' => array(),
					);
				}
				$n = (int) ( 'buyer' === $f['scope'] ? $r['orders'] : $r['tickets'] );
				if ( 'number' === $f['type'] ) {
					$out[ $id ]['numbers'][] = array( (float) $r['v'], $n );
				} else {
					$out[ $id ]['rows'][ (string) $r['v'] ] = $n;
				}
			}
			foreach ( $out as $id => $o ) {
				if ( 'number' === $o['type'] ) {
					$sum = 0.0;
					$cnt = 0;
					$min = null;
					$max = null;
					foreach ( $o['numbers'] as $p ) {
						$sum += $p[0] * $p[1];
						$cnt += $p[1];
						$min  = null === $min ? $p[0] : min( $min, $p[0] );
						$max  = null === $max ? $p[0] : max( $max, $p[0] );
					}
					$out[ $id ]['stats'] = array(
						'count' => $cnt,
						'sum'   => round( $sum, 2 ),
						'avg'   => $cnt ? round( $sum / $cnt, 2 ) : 0,
						'min'   => $min,
						'max'   => $max,
					);
					$out[ $id ]['rows'] = array();
				} else {
					// Every offered choice is listed, also the ones nobody picked.
					$list = array();
					foreach ( $fields[ $id ]['choices'] as $c ) {
						$list[ $c ] = isset( $o['rows'][ $c ] ) ? $o['rows'][ $c ] : 0;
					}
					foreach ( $o['rows'] as $v => $n ) {
						if ( ! isset( $list[ $v ] ) ) {
							$list[ $v ] = $n;
						}
					}
					arsort( $list );
					$rows = array();
					foreach ( $list as $v => $n ) {
						$rows[] = array( (string) $v, (int) $n, $o['total'] ? round( 100 * $n / $o['total'], 1 ) : 0.0 );
					}
					$out[ $id ]['rows'] = $rows;
				}
				unset( $out[ $id ]['numbers'] );
			}
			return array_values( $out );
		}

		/* ------------------------------------------------------------------ */
		/* Pacing and forecast                                                */
		/* ------------------------------------------------------------------ */

		/**
		 * Start of the selection: the recurring date, or the event's start.
		 *
		 * @return string "Y-m-d H:i:s" or ''.
		 */
		public function start() {
			if ( '' !== $this->f['occurrence'] ) {
				return $this->f['occurrence'];
			}
			return $this->f['event_id'] ? (string) get_post_meta( $this->f['event_id'], 'event_date_time', true ) : '';
		}

		/**
		 * Paid tickets by day before the start (cumulative), from N days before to the start.
		 *
		 * @param int    $days       Days before the start.
		 * @param int    $event_id   Event.
		 * @param string $occurrence Date ('' = the event).
		 * @param string $start      Start "Y-m-d H:i:s".
		 * @return array [ offset (-days..0) => cumulative tickets ], or empty.
		 */
		public static function curve( $days, $event_id, $occurrence, $start ) {
			global $wpdb;
			if ( '' === $start || ! $event_id ) {
				return array();
			}
			$t = TC_Analytics_Index::tickets_table();
			$w = $wpdb->prepare( 'event_id = %d', $event_id );
			if ( '' !== $occurrence ) {
				$w .= $wpdb->prepare( ' AND occurrence = %s', $occurrence );
			}
			$rows  = $wpdb->get_results( "SELECT SUBSTR(ordered_local, 1, 10) AS d, COUNT(*) AS n FROM {$t} WHERE {$w} AND state = 'paid' AND ordered_local <> '' GROUP BY SUBSTR(ordered_local, 1, 10)", ARRAY_A );
			$day0  = strtotime( substr( $start, 0, 10 ) . ' 00:00:00 UTC' );
			$by    = array();
			$early = 0;
			foreach ( (array) $rows as $r ) {
				$off = (int) round( ( strtotime( $r['d'] . ' 00:00:00 UTC' ) - $day0 ) / DAY_IN_SECONDS );
				if ( $off < -$days ) {
					$early += (int) $r['n'];
				} else {
					$off        = min( 0, $off );
					$by[ $off ] = ( isset( $by[ $off ] ) ? $by[ $off ] : 0 ) + (int) $r['n'];
				}
			}
			$out = array();
			$cum = $early;
			for ( $o = -$days; $o <= 0; $o++ ) {
				$cum      += isset( $by[ $o ] ) ? $by[ $o ] : 0;
				$out[ $o ] = $cum;
			}
			return $out;
		}

		/**
		 * Pacing of the selection against a reference: an earlier event, or (for a date of a
		 * recurring event) the average of its earlier dates.
		 *
		 * @param int $compare Event ID to compare with (0 = automatic).
		 * @param int $days    Days before the start.
		 * @return array|null { start, today (offset, or null when over), current [offset=>n], reference [offset=>n], reference_label, reference_final, reference_id, choices [id=>label] }
		 */
		public function pacing( $compare = 0, $days = 60 ) {
			$event = $this->f['event_id'];
			$start = $this->start();
			if ( ! $event || '' === $start ) {
				return null;
			}
			$recurring = class_exists( 'TC_Recurring_Event' ) && \TC_Recurring_Event::is_recurring( $event );
			if ( $recurring && '' === $this->f['occurrence'] ) {
				return null;
			}
			$today = (int) round( ( strtotime( wp_date( 'Y-m-d' ) . ' 00:00:00 UTC' ) - strtotime( substr( $start, 0, 10 ) . ' 00:00:00 UTC' ) ) / DAY_IN_SECONDS );
			if ( $today < -$days ) {
				// Far ahead: show the whole road from today on (and two weeks before it).
				$days = min( 365, 14 - $today );
			}
			$cur   = self::curve( $days, $event, $this->f['occurrence'], $start );
			$out   = array(
				'start'           => $start,
				'days'            => $days,
				'today'           => $today <= 0 && $today >= -$days ? $today : ( $today > 0 ? 0 : null ),
				'over'            => $today > 0,
				'current'         => $cur,
				'reference'       => array(),
				'reference_label' => '',
				'reference_final' => 0,
				'reference_id'    => 0,
				'choices'         => array(),
			);
			// Earlier events with sales, newest first.
			$choices = $this->past_events( $event );
			$out['choices'] = $choices;
			if ( $recurring && ! $compare ) {
				$past = $this->past_dates( $event, $this->f['occurrence'] );
				if ( $past ) {
					$sum = array();
					foreach ( $past as $p ) {
						foreach ( self::curve( $days, $event, $p, $p ) as $o => $n ) {
							$sum[ $o ] = ( isset( $sum[ $o ] ) ? $sum[ $o ] : 0 ) + $n;
						}
					}
					foreach ( $sum as $o => $n ) {
						$sum[ $o ] = round( $n / count( $past ), 1 );
					}
					$out['reference']       = $sum;
					$out['reference_final'] = isset( $sum[0] ) ? $sum[0] : 0;
					/* translators: %s: number of dates */
					$out['reference_label'] = sprintf( _n( 'Average of %s earlier date', 'Average of %s earlier dates', count( $past ), 'tickera-event-ticketing-system' ), number_format_i18n( count( $past ) ) );
					return $out;
				}
			}
			if ( ! $compare && $choices ) {
				$compare = (int) key( $choices );
			}
			if ( $compare && isset( $choices[ $compare ] ) ) {
				$ref                    = self::curve( $days, $compare, '', (string) get_post_meta( $compare, 'event_date_time', true ) );
				$out['reference']       = $ref;
				$out['reference_final'] = isset( $ref[0] ) ? $ref[0] : 0;
				$out['reference_label'] = $choices[ $compare ];
				$out['reference_id']    = $compare;
			}
			return $out;
		}

		/**
		 * Earlier single events (start before now) with paid tickets, newest first (max 30).
		 *
		 * @param int $except Event to leave out.
		 * @return array id => title.
		 */
		public function past_events( $except = 0 ) {
			global $wpdb;
			$t   = $this->t();
			$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT event_id FROM {$t} WHERE state = 'paid' AND occurrence = '' AND event_id <> %d", (int) $except ) ) );
			$now = current_time( 'mysql' );
			$out = array();
			foreach ( $ids as $id ) {
				$start = (string) get_post_meta( $id, 'event_date_time', true );
				if ( '' !== $start && $start < $now && 'tc_events' === get_post_type( $id ) ) {
					$out[ $id ] = array( $start, html_entity_decode( get_the_title( $id ), ENT_QUOTES, get_bloginfo( 'charset' ) ) );
				}
			}
			uasort(
				$out,
				function ( $a, $b ) {
					return strcmp( $b[0], $a[0] );
				}
			);
			$out = array_slice( $out, 0, 30, true );
			foreach ( $out as $id => $v ) {
				$out[ $id ] = $v[1] . ' (' . date_i18n( get_option( 'date_format' ), strtotime( $v[0] ) ) . ')';
			}
			return $out;
		}

		/**
		 * Earlier dates of a recurring event that had paid tickets (max 12, newest first).
		 */
		protected function past_dates( $event, $before ) {
			global $wpdb;
			$t   = $this->t();
			$now = current_time( 'mysql' );
			$lim = min( $now, $before );
			return array_map( 'strval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT occurrence FROM {$t} WHERE event_id = %d AND state = 'paid' AND occurrence <> '' AND occurrence < %s GROUP BY occurrence ORDER BY occurrence DESC LIMIT 12", (int) $event, $lim ) ) );
		}

		/**
		 * Forecast of the selection: final tickets and, when there is a limit, when it sells out.
		 *
		 * Two methods, the first that applies:
		 *  1. Reference curve: sold now x (reference final / reference at the same day before).
		 *  2. Recent pace: tickets per day over the last 14 days, until the start.
		 *
		 * @param array    $pacing   pacing().
		 * @param int      $sold     Paid tickets now.
		 * @param int|null $capacity Limit, null = none.
		 * @return array|null { method, projected, capacity, sellout (Y-m-d|null), per_day, days_left, share (projected / capacity %) }
		 */
		public function forecast( $pacing, $sold, $capacity ) {
			if ( ! $pacing || ! empty( $pacing['over'] ) || null === $pacing['today'] ) {
				return null;
			}
			$today     = (int) $pacing['today'];
			$days_left = -$today;
			$cur       = $pacing['current'];
			$from      = max( (int) min( array_keys( $cur ) ), $today - 14 );
			$recent    = isset( $cur[ $today ], $cur[ $from ] ) ? ( $cur[ $today ] - $cur[ $from ] ) : 0;
			$span      = max( 1, $today - $from );
			$per_day   = round( $recent / $span, 2 );
			$method    = 'pace';
			$projected = $sold + $per_day * $days_left;
			$ref       = $pacing['reference'];
			if ( $ref && isset( $ref[ $today ] ) && $ref[ $today ] > 0 && $pacing['reference_final'] > 0 && $sold > 0 ) {
				$projected = $sold * ( $pacing['reference_final'] / $ref[ $today ] );
				$method    = 'reference';
			}
			$projected = (int) round( $projected );
			$sellout   = null;
			if ( null !== $capacity && $capacity > 0 ) {
				$left = max( 0, (int) $capacity - $sold );
				if ( 0 === $left ) {
					$sellout = wp_date( 'Y-m-d' );
				} elseif ( 'reference' === $method && $projected >= $capacity ) {
					// The first day the reference curve, scaled to this sale, reaches the limit.
					$ratio = $sold / $ref[ $today ];
					foreach ( $ref as $o => $n ) {
						if ( $o >= $today && $n * $ratio >= $capacity ) {
							$sellout = wp_date( 'Y-m-d', time() + ( $o - $today ) * DAY_IN_SECONDS );
							break;
						}
					}
				} elseif ( 'pace' === $method && $per_day > 0 && $left / $per_day <= $days_left ) {
					$sellout = wp_date( 'Y-m-d', time() + (int) ceil( $left / $per_day ) * DAY_IN_SECONDS );
				}
				$projected = min( $projected, (int) $capacity );
			}
			return array(
				'method'    => $method,
				'projected' => max( $sold, $projected ),
				'capacity'  => $capacity,
				'sellout'   => $sellout,
				'per_day'   => $per_day,
				'days_left' => $days_left,
				'share'     => ( null !== $capacity && $capacity > 0 ) ? round( 100 * max( $sold, $projected ) / $capacity, 0 ) : null,
			);
		}

		/* ------------------------------------------------------------------ */
		/* Live                                                               */
		/* ------------------------------------------------------------------ */

		/**
		 * The door right now: scans of today (site time) for the selection.
		 *
		 * @return array
		 */
		public function live() {
			global $wpdb;
			$s     = TC_Analytics_Index::scans_table();
			$now   = (int) current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Scans are stored as local timestamps.
			$day0  = $now - ( $now % DAY_IN_SECONDS );
			$w     = $this->scan_where() . $wpdb->prepare( ' AND s.scanned >= %d', $day0 );
			$scans = $wpdb->get_results( "SELECT s.ticket_id, s.scanned, s.status, s.direction, s.api_key_id FROM {$s} s WHERE {$w} ORDER BY s.scanned ASC", ARRAY_A );
			$bins  = array();
			for ( $i = 11; $i >= 0; $i-- ) {
				$bins[ $i ] = 0;
			}
			$in_today = array();
			$last     = array();
			$gates    = array();
			$fails    = 0;
			$has_out  = false;
			foreach ( (array) $scans as $r ) {
				$ts   = (int) $r['scanned'];
				$pass = 'Pass' === $r['status'];
				$gate = (int) $r['api_key_id'];
				if ( ! isset( $gates[ $gate ] ) ) {
					$gates[ $gate ] = array(
						'key'    => $gate,
						'pass'   => 0,
						'fail'   => 0,
						'recent' => 0,
						'last'   => 0,
					);
				}
				$gates[ $gate ]['last'] = max( $gates[ $gate ]['last'], $ts );
				if ( ! $pass ) {
					++$fails;
					++$gates[ $gate ]['fail'];
					continue;
				}
				if ( 'out' === $r['direction'] ) {
					$has_out = true;
				} else {
					++$gates[ $gate ]['pass'];
					if ( $ts >= $now - 15 * MINUTE_IN_SECONDS ) {
						++$gates[ $gate ]['recent'];
					}
					if ( ! isset( $in_today[ $r['ticket_id'] ] ) ) {
						$in_today[ $r['ticket_id'] ] = $ts;
						$ago                         = $now - $ts;
						if ( $ago >= 0 && $ago < 60 * MINUTE_IN_SECONDS ) {
							++$bins[ (int) floor( $ago / ( 5 * MINUTE_IN_SECONDS ) ) ];
						}
					}
				}
				$last[ $r['ticket_id'] ] = $r['direction'];
			}
			$inside = null;
			if ( $has_out ) {
				$inside = 0;
				foreach ( $last as $dir ) {
					if ( 'in' === $dir ) {
						++$inside;
					}
				}
			}
			$recent = $wpdb->get_results( "SELECT s.ticket_id, s.scanned, s.status, s.direction, s.api_key_id FROM {$s} s WHERE {$w} ORDER BY s.scanned DESC, s.id DESC LIMIT 12", ARRAY_A );
			$per    = array();
			foreach ( array_reverse( $bins, true ) as $i => $n ) {
				$per[] = array( $now - ( $i + 1 ) * 5 * MINUTE_IN_SECONDS, $n );
			}
			$rate15 = 0;
			foreach ( $gates as $g ) {
				$rate15 += $g['recent'];
			}
			return array(
				'now'      => $now,
				'today'    => count( $in_today ),
				'fails'    => $fails,
				'inside'   => $inside,
				'last15'   => $rate15,
				'per5'     => $per,
				'gates'    => array_values( $gates ),
				'recent'   => (array) $recent,
			);
		}

		/* phpcs:enable */
	}
}
