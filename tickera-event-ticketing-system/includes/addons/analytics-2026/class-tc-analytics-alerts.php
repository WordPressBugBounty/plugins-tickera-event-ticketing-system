<?php
/**
 * Analytics alerts and the weekly report.
 *
 * - "Needs attention" on the Analytics screen is always worked out live.
 * - E-mails (alerts once a day, a report once a week) go out only when an admin turns
 *   them on in Analytics > Settings. Each alert is sent once (low, sold out) or at most
 *   once a week (stalled sales, failing payments).
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Alerts' ) ) {

	class TC_Analytics_Alerts {

		const CRON = 'tickera_analytics_daily';
		const SENT = 'tc_analytics_alerts_sent';

		public static function init() {
			add_action( self::CRON, array( __CLASS__, 'daily' ) );
			add_action( 'admin_post_tc_analytics_test_report', array( __CLASS__, 'test_report' ) );
		}

		/** (Re)schedule the daily run at 08:00 site time, or remove it when nothing is on. */
		public static function schedule() {
			$on   = TC_Analytics_Settings::get( 'alerts' ) || TC_Analytics_Settings::get( 'report_weekly' );
			$next = wp_next_scheduled( self::CRON );
			if ( ! $on ) {
				if ( $next ) {
					wp_clear_scheduled_hook( self::CRON );
				}
				return;
			}
			if ( $next ) {
				return;
			}
			$at = new \DateTime( 'today 08:00', wp_timezone() );
			if ( $at->getTimestamp() <= time() ) {
				$at->modify( '+1 day' );
			}
			wp_schedule_event( $at->getTimestamp(), 'daily', self::CRON );
		}

		/* ------------------------------------------------------------------ */
		/* Alerts                                                             */
		/* ------------------------------------------------------------------ */

		/**
		 * What needs attention now.
		 *
		 * @param int $limit Upcoming events/dates to look at.
		 * @return array List of [ key, tone warn|up|info, text, url ].
		 */
		public static function current( $limit = 40 ) {
			$s   = TC_Analytics_Settings::all();
			$out = array();
			try {
				foreach ( self::upcoming( $limit ) as $u ) {
					$r    = new TC_Analytics_Report( $u['event'], $u['occurrence'] );
					$sum  = $r->summary();
					$name = $u['label'];
					$url  = add_query_arg( array_filter( array( 'post_type' => 'tc_events', 'page' => TC_Analytics_Page::SLUG, 'event_id' => $u['event'], 'occurrence' => $u['occurrence'] ) ), admin_url( 'edit.php' ) );
					$key  = $u['event'] . '|' . $u['occurrence'];
					if ( null !== $sum['left'] && $sum['capacity'] > 0 ) {
						if ( 0 === (int) $sum['left'] ) {
							if ( $s['alert_soldout'] ) {
								/* translators: %s: event (and date) */
								$out[] = array( 'soldout|' . $key, 'up', sprintf( __( '%s is sold out.', 'tickera-event-ticketing-system' ), $name ), $url );
							}
							continue;
						}
						if ( $s['alert_low'] && 100 * $sum['left'] / $sum['capacity'] <= (int) $s['low_pct'] ) {
							/* translators: 1: event (and date), 2: tickets left, 3: capacity */
							$out[] = array( 'low|' . $key, 'warn', sprintf( __( '%1$s: only %2$s of %3$s tickets left.', 'tickera-event-ticketing-system' ), $name, number_format_i18n( $sum['left'] ), number_format_i18n( $sum['capacity'] ) ), $url );
						}
					}
					if ( $s['alert_stalled'] && $u['last_sale'] && $u['days_to_start'] > 1 ) {
						$quiet = (int) floor( ( time() - $u['last_sale'] ) / DAY_IN_SECONDS );
						if ( $quiet >= (int) $s['stall_days'] ) {
							/* translators: 1: event (and date), 2: days without sales, 3: days to the start */
							$out[] = array( 'stalled|' . $key, 'warn', sprintf( __( '%1$s: no tickets sold for %2$s days, %3$s days before it starts.', 'tickera-event-ticketing-system' ), $name, number_format_i18n( $quiet ), number_format_i18n( $u['days_to_start'] ) ), $url );
						}
					}
				}
				if ( $s['alert_gateway'] ) {
					$q = new TC_Analytics_Query( array( 'from' => wp_date( 'Y-m-d', time() - 2 * DAY_IN_SECONDS ), 'to' => wp_date( 'Y-m-d' ) ) );
					foreach ( $q->payments() as $p ) {
						$done = $p['orders'] - $p['open'];
						$bad  = $p['failed'] + $p['unpaid'];
						if ( '' !== $p['key'] && $done >= 5 && $bad / $done >= .3 ) {
							/* translators: 1: payment method, 2: failed orders, 3: orders */
							$out[] = array( 'gateway|' . $p['key'], 'warn', sprintf( __( '%1$s: %2$s of the last %3$s orders failed or were not paid in the last two days.', 'tickera-event-ticketing-system' ), $p['key'], number_format_i18n( $bad ), number_format_i18n( $done ) ), add_query_arg( array( 'post_type' => 'tc_events', 'page' => TC_Analytics_Page::SLUG, 'tab' => 'sales' ), admin_url( 'edit.php' ) ) );
						}
					}
				}
			} catch ( \Throwable $e ) {
				return $out;
			}
			return $out;
		}

		/**
		 * Upcoming events (next 90 days) and dates of recurring events (next 30 days) that have sales.
		 *
		 * @return array List of { event, occurrence, label, last_sale, days_to_start }.
		 */
		protected static function upcoming( $limit ) {
			global $wpdb;
			$t    = TC_Analytics_Index::tickets_table();
			$now  = current_time( 'mysql' );
			$soon = wp_date( 'Y-m-d H:i:s', time() + 30 * DAY_IN_SECONDS );
			$out  = array();
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Index table.
			// Only events that are still published: tickets of a deleted or unpublished event stay in the index.
			$dated = $wpdb->get_results( $wpdb->prepare( "SELECT i.event_id, i.occurrence, MAX(CASE WHEN i.state = 'paid' THEN i.ordered_ts ELSE 0 END) AS last_sale FROM {$t} i INNER JOIN {$wpdb->posts} ev ON ev.ID = i.event_id AND ev.post_status = 'publish' WHERE i.occurrence >= %s AND i.occurrence <= %s GROUP BY i.event_id, i.occurrence ORDER BY i.occurrence ASC LIMIT %d", $now, $soon, (int) $limit ), ARRAY_A );
			$single = $wpdb->get_results( "SELECT event_id, MAX(CASE WHEN state = 'paid' THEN ordered_ts ELSE 0 END) AS last_sale FROM {$t} WHERE occurrence = '' GROUP BY event_id", ARRAY_A );
			// phpcs:enable
			foreach ( (array) $dated as $r ) {
				$out[] = array(
					'event'         => (int) $r['event_id'],
					'occurrence'    => (string) $r['occurrence'],
					'label'         => html_entity_decode( get_the_title( (int) $r['event_id'] ), ENT_QUOTES, get_bloginfo( 'charset' ) ) . ' (' . ( class_exists( 'TC_Recurring_Event' ) ? \TC_Recurring_Event::format_start( $r['occurrence'] ) : $r['occurrence'] ) . ')',
					'last_sale'     => (int) $r['last_sale'],
					'days_to_start' => (int) floor( ( strtotime( $r['occurrence'] ) - strtotime( $now ) ) / DAY_IN_SECONDS ),
				);
			}
			$far = wp_date( 'Y-m-d H:i:s', time() + 90 * DAY_IN_SECONDS );
			foreach ( (array) $single as $r ) {
				$id    = (int) $r['event_id'];
				$start = (string) get_post_meta( $id, 'event_date_time', true );
				if ( '' === $start || $start < $now || $start > $far || 'publish' !== get_post_status( $id ) ) {
					continue;
				}
				if ( class_exists( 'TC_Recurring_Event' ) && \TC_Recurring_Event::is_recurring( $id ) ) {
					continue;
				}
				$out[] = array(
					'event'         => $id,
					'occurrence'    => '',
					'label'         => html_entity_decode( get_the_title( $id ), ENT_QUOTES, get_bloginfo( 'charset' ) ),
					'last_sale'     => (int) $r['last_sale'],
					'days_to_start' => (int) floor( ( strtotime( $start ) - strtotime( $now ) ) / DAY_IN_SECONDS ),
				);
			}
			return array_slice( $out, 0, (int) $limit );
		}

		/** The daily run: alerts, and the weekly report on its day. */
		public static function daily() {
			try {
				$s = TC_Analytics_Settings::all();
				if ( $s['alerts'] ) {
					self::send_alerts();
				}
				if ( $s['report_weekly'] && (int) wp_date( 'w' ) === (int) $s['report_day'] && get_option( 'tc_analytics_report_sent' ) !== wp_date( 'o-W' ) ) {
					update_option( 'tc_analytics_report_sent', wp_date( 'o-W' ), false );
					self::send_report();
				}
			} catch ( \Throwable $e ) {
				return;
			}
		}

		/** E-mail new alerts. */
		protected static function send_alerts() {
			$sent = get_option( self::SENT, array() );
			$sent = is_array( $sent ) ? $sent : array();
			$new  = array();
			foreach ( self::current() as $a ) {
				$once = in_array( strtok( $a[0], '|' ), array( 'soldout', 'low' ), true );
				if ( isset( $sent[ $a[0] ] ) && ( $once || time() - $sent[ $a[0] ] < 7 * DAY_IN_SECONDS ) ) {
					continue;
				}
				$sent[ $a[0] ] = time();
				$new[]         = $a;
			}
			// Forget entries older than half a year.
			foreach ( $sent as $k => $ts ) {
				if ( time() - $ts > 180 * DAY_IN_SECONDS ) {
					unset( $sent[ $k ] );
				}
			}
			update_option( self::SENT, $sent, false );
			if ( ! $new ) {
				return;
			}
			/* translators: %s: site name */
			self::mail( sprintf( __( '[%s] Ticket sales: needs attention', 'tickera-event-ticketing-system' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), self::alerts_html( $new ) );
		}

		/**
		 * The alert e-mail as HTML.
		 *
		 * @param array $alerts List of [ key, tone, text, url ].
		 * @return string
		 */
		public static function alerts_html( $alerts ) {
			$colors = array(
				'warn' => array( '#FFF7EB', '#B54708' ),
				'up'   => array( '#EEF8F3', '#12805C' ),
				'info' => array( '#F3F2F6', '#5b4bb0' ),
			);
			$h  = '<div style="font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#1A1428;max-width:620px">';
			$h .= '<h2 style="margin:0 0 4px">' . esc_html__( 'Your ticket sales need attention', 'tickera-event-ticketing-system' ) . '</h2>';
			/* translators: %s: date */
			$h .= '<p style="margin:0 0 16px;color:#6B7280">' . esc_html( sprintf( __( 'Checked on %s', 'tickera-event-ticketing-system' ), date_i18n( get_option( 'date_format' ) ) ) ) . '</p>';
			foreach ( $alerts as $a ) {
				$c  = isset( $colors[ $a[1] ] ) ? $colors[ $a[1] ] : $colors['info'];
				$h .= '<p style="margin:0 0 8px;padding:12px 14px;border-radius:10px;background:' . $c[0] . ';border-left:4px solid ' . $c[1] . '"><a href="' . esc_url( $a[3] ) . '" style="color:#1A1428;font-weight:600;text-decoration:none">' . esc_html( $a[2] ) . '</a></p>';
			}
			$h .= '<p style="margin:20px 0"><a href="' . esc_url( add_query_arg( array( 'post_type' => 'tc_events', 'page' => TC_Analytics_Page::SLUG ), admin_url( 'edit.php' ) ) ) . '" style="display:inline-block;background:#6b5f89;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-weight:600">' . esc_html__( 'Open Analytics', 'tickera-event-ticketing-system' ) . '</a></p>';
			$h .= '</div>';
			return $h;
		}

		/* ------------------------------------------------------------------ */
		/* Weekly report                                                      */
		/* ------------------------------------------------------------------ */

		/** The report as HTML (last 7 days against the 7 before). */
		public static function report_html() {
			$to   = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
			$from = wp_date( 'Y-m-d', time() - 7 * DAY_IN_SECONDS );
			$q    = new TC_Analytics_Query( array( 'from' => $from, 'to' => $to ) );
			$p    = $q->previous();
			$ov   = $q->overview();
			$pv   = $p ? $p->overview() : null;
			$row  = function ( $label, $now, $before, $money = false ) {
				$fmt   = $money ? TC_Analytics_Page::money( $now ) : number_format_i18n( $now );
				$delta = '';
				if ( $before > 0 ) {
					$ch    = 100 * ( $now - $before ) / $before;
					$delta = ( $ch >= 0 ? '+' : '' ) . number_format_i18n( $ch, 0 ) . '%';
				}
				return '<tr><td style="padding:6px 12px 6px 0;color:#6B7280">' . esc_html( $label ) . '</td><td style="padding:6px 12px;font-weight:600;font-size:16px">' . esc_html( $fmt ) . '</td><td style="padding:6px 0;color:#6B7280">' . esc_html( $delta ) . '</td></tr>';
			};
			$h  = '<div style="font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#1A1428;max-width:620px">';
			/* translators: 1: from date, 2: to date */
			$h .= '<h2 style="margin:0 0 4px">' . esc_html__( 'Your week in ticket sales', 'tickera-event-ticketing-system' ) . '</h2><p style="margin:0 0 16px;color:#6B7280">' . esc_html( sprintf( __( '%1$s to %2$s, against the week before', 'tickera-event-ticketing-system' ), date_i18n( get_option( 'date_format' ), strtotime( $from ) ), date_i18n( get_option( 'date_format' ), strtotime( $to ) ) ) ) . '</p>';
			$h .= '<table style="border-collapse:collapse;margin:0 0 20px">';
			$h .= $row( __( 'Revenue', 'tickera-event-ticketing-system' ), $ov['revenue'], $pv ? $pv['revenue'] : 0, true );
			$h .= $row( __( 'Tickets sold', 'tickera-event-ticketing-system' ), $ov['tickets'], $pv ? $pv['tickets'] : 0 );
			$h .= $row( __( 'Orders', 'tickera-event-ticketing-system' ), $ov['orders'], $pv ? $pv['orders'] : 0 );
			$h .= $row( __( 'Buyers', 'tickera-event-ticketing-system' ), $ov['buyers'], $pv ? $pv['buyers'] : 0 );
			$h .= $row( __( 'Checked in', 'tickera-event-ticketing-system' ), $ov['checked'], $pv ? $pv['checked'] : 0 );
			$h .= '</table>';
			$events = array_slice( $q->events(), 0, 5 );
			if ( $events ) {
				$h .= '<h3 style="margin:0 0 8px">' . esc_html__( 'Top events this week', 'tickera-event-ticketing-system' ) . '</h3><table style="border-collapse:collapse;width:100%;margin:0 0 20px">';
				foreach ( $events as $e ) {
					$h .= '<tr><td style="padding:6px 0;border-bottom:1px solid #ECEAF1">' . esc_html( html_entity_decode( get_the_title( $e['event'] ), ENT_QUOTES, get_bloginfo( 'charset' ) ) ) . '</td><td style="padding:6px 0;border-bottom:1px solid #ECEAF1;text-align:right">' . esc_html( number_format_i18n( $e['sold'] ) ) . ' &middot; ' . esc_html( TC_Analytics_Page::money( $e['revenue'] ) ) . '</td></tr>';
				}
				$h .= '</table>';
			}
			$tips = TC_Analytics_Insights::build(
				array(
					'overview' => $ov,
					'previous' => $pv,
					'heatmap'  => $q->heatmap(),
					'lead'     => $q->lead_time(),
					'coupons'  => $q->by_column( 'coupon' ),
					'payments' => $q->payments(),
					'channels' => $q->channels(),
					'sizes'    => $q->order_sizes(),
				),
				4
			);
			$alerts = self::current();
			if ( $tips || $alerts ) {
				$h .= '<h3 style="margin:0 0 8px">' . esc_html__( 'Worth knowing', 'tickera-event-ticketing-system' ) . '</h3><ul style="margin:0 0 20px;padding-left:18px">';
				foreach ( $alerts as $a ) {
					$h .= '<li style="margin:0 0 6px"><b>' . esc_html( $a[2] ) . '</b></li>';
				}
				foreach ( $tips as $t ) {
					$h .= '<li style="margin:0 0 6px">' . esc_html( $t[1] ) . '</li>';
				}
				$h .= '</ul>';
			}
			$h .= '<p><a href="' . esc_url( add_query_arg( array( 'post_type' => 'tc_events', 'page' => TC_Analytics_Page::SLUG, 'from' => $from, 'to' => $to ), admin_url( 'edit.php' ) ) ) . '" style="display:inline-block;background:#6b5f89;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-weight:600">' . esc_html__( 'Open Analytics', 'tickera-event-ticketing-system' ) . '</a></p>';
			$h .= '</div>';
			return $h;
		}

		/** Send the weekly report. */
		public static function send_report() {
			/* translators: %s: site name */
			return self::mail( sprintf( __( '[%s] Your week in ticket sales', 'tickera-event-ticketing-system' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), self::report_html() );
		}

		/** "Send a test report now". */
		public static function test_report() {
			check_admin_referer( 'tc_analytics_test_report' );
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'tickera-event-ticketing-system' ), 403 );
			}
			$ok = self::send_report();
			wp_safe_redirect( add_query_arg( array( 'post_type' => 'tc_events', 'page' => TC_Analytics_Page::SLUG, 'tab' => 'settings', 'test' => $ok ? 'sent' : 'failed' ), admin_url( 'edit.php' ) ) );
			exit;
		}

		/** HTML mail to the recipients. */
		protected static function mail( $subject, $html ) {
			$type = function () {
				return 'text/html';
			};
			add_filter( 'wp_mail_content_type', $type );
			$ok = wp_mail( TC_Analytics_Settings::recipients(), $subject, $html );
			remove_filter( 'wp_mail_content_type', $type );
			return (bool) $ok;
		}
	}
}
