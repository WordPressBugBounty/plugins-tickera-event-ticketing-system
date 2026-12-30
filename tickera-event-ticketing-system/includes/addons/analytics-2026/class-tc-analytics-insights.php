<?php
/**
 * Analytics insights: short sentences that point at what matters in the numbers
 * ("Tuesday evening sells 2.4x the average hour", "behind last year's pace by 18%").
 * Each one is a plain rule on figures the screen already has; the strongest few are shown.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Insights' ) ) {

	class TC_Analytics_Insights {

		/**
		 * Insights for a selection.
		 *
		 * @param array $d Figures: overview, previous (overview|null), heatmap, lead, coupons, payments, channels, pacing, forecast, checkin, sizes, slots, conversion, days.
		 * @param int   $max How many.
		 * @return array List of [ tone up|down|warn|info, text ].
		 */
		public static function build( $d, $max = 6 ) {
			$out = array();
			$ov  = isset( $d['overview'] ) ? $d['overview'] : array();
			$pv  = isset( $d['previous'] ) ? $d['previous'] : null;

			// 1. Revenue against the previous period.
			if ( $pv && $ov && ( $pv['revenue'] > 0 || $ov['revenue'] > 0 ) ) {
				if ( $pv['revenue'] > 0 ) {
					$ch = 100 * ( $ov['revenue'] - $pv['revenue'] ) / $pv['revenue'];
					if ( abs( $ch ) >= 10 ) {
						$out[] = array(
							$ch > 0 ? 'up' : 'down',
							$ch > 0
								/* translators: 1: percent, 2: revenue now, 3: revenue before */
								? sprintf( __( 'Revenue is up %1$s%% on the period before (%2$s against %3$s).', 'tickera-event-ticketing-system' ), number_format_i18n( abs( $ch ), 0 ), TC_Analytics_Page::money( $ov['revenue'] ), TC_Analytics_Page::money( $pv['revenue'] ) )
								/* translators: 1: percent, 2: revenue now, 3: revenue before */
								: sprintf( __( 'Revenue is down %1$s%% on the period before (%2$s against %3$s).', 'tickera-event-ticketing-system' ), number_format_i18n( abs( $ch ), 0 ), TC_Analytics_Page::money( $ov['revenue'] ), TC_Analytics_Page::money( $pv['revenue'] ) ),
							min( 100, abs( $ch ) ) / 10 + 5,
						);
					}
				} elseif ( $ov['revenue'] > 0 ) {
					$out[] = array( 'up', __( 'First sales in this period: there were none in the period before.', 'tickera-event-ticketing-system' ), 4 );
				}
			}

			// 2. Pacing and forecast.
			$pc = isset( $d['pacing'] ) ? $d['pacing'] : null;
			if ( $pc && empty( $pc['over'] ) && null !== $pc['today'] && $pc['reference'] && isset( $pc['reference'][ $pc['today'] ], $pc['current'][ $pc['today'] ] ) ) {
				$ref = (float) $pc['reference'][ $pc['today'] ];
				$cur = (float) $pc['current'][ $pc['today'] ];
				if ( $ref >= 5 ) {
					$ch = 100 * ( $cur - $ref ) / $ref;
					if ( abs( $ch ) >= 5 ) {
						$out[] = array(
							$ch > 0 ? 'up' : 'down',
							$ch > 0
								/* translators: 1: percent, 2: reference (an event or "average of earlier dates") */
								? sprintf( __( 'Selling %1$s%% faster than %2$s at the same point before the start.', 'tickera-event-ticketing-system' ), number_format_i18n( abs( $ch ), 0 ), $pc['reference_label'] )
								/* translators: 1: percent, 2: reference (an event or "average of earlier dates") */
								: sprintf( __( 'Selling %1$s%% slower than %2$s at the same point before the start.', 'tickera-event-ticketing-system' ), number_format_i18n( abs( $ch ), 0 ), $pc['reference_label'] ),
							min( 100, abs( $ch ) ) / 8 + 5,
						);
					}
				}
			}
			$fc = isset( $d['forecast'] ) ? $d['forecast'] : null;
			if ( $fc ) {
				if ( $fc['sellout'] && $fc['capacity'] ) {
					/* translators: %s: date */
					$out[] = array( 'up', sprintf( __( 'At this pace it sells out around %s.', 'tickera-event-ticketing-system' ), date_i18n( get_option( 'date_format' ), strtotime( $fc['sellout'] ) ) ), 9 );
				} elseif ( null !== $fc['share'] && $fc['share'] < 60 && $fc['days_left'] <= 21 ) {
					/* translators: 1: percent, 2: days */
					$out[] = array( 'warn', sprintf( __( 'Expected to fill only about %1$s%% of the tickets, with %2$s days to go.', 'tickera-event-ticketing-system' ), number_format_i18n( $fc['share'] ), number_format_i18n( $fc['days_left'] ) ), 8 );
				}
			}

			// 3. When people buy.
			if ( ! empty( $d['heatmap'] ) ) {
				$total = 0;
				$best  = array( 0, 0, 0 );
				foreach ( $d['heatmap'] as $dow => $hours ) {
					// Two-hour windows read better than single hours.
					for ( $h = 0; $h < 24; $h++ ) {
						$v      = $hours[ $h ] + ( $h < 23 ? $hours[ $h + 1 ] : 0 );
						$total += $hours[ $h ];
						if ( $v > $best[0] ) {
							$best = array( $v, $dow, $h );
						}
					}
				}
				if ( $total >= 30 && $best[0] > 0 ) {
					$avg = $total / ( 7 * 12 );
					$x   = $best[0] / max( 0.01, $avg );
					if ( $x >= 1.8 ) {
						global $wp_locale;
						$out[] = array(
							'info',
							/* translators: 1: weekday, 2: from hour, 3: to hour, 4: times */
							sprintf( __( 'People buy most on %1$s between %2$s and %3$s: %4$sx the average two hours. A good time for posts and e-mails.', 'tickera-event-ticketing-system' ), $wp_locale->get_weekday( $best[1] ), sprintf( '%02d:00', $best[2] ), sprintf( '%02d:00', ( $best[2] + 2 ) % 24 ), number_format_i18n( $x, 1 ) ),
							min( 6, $x ),
						);
					}
				}
			}

			// 4. Lead time.
			if ( ! empty( $d['lead'] ) ) {
				$sum  = 0;
				$late = 0;
				$early = 0;
				foreach ( $d['lead'] as $r ) {
					$sum += $r[1];
					if ( in_array( $r[0], array( 'same', '1-3' ), true ) ) {
						$late += $r[1];
					}
					if ( in_array( $r[0], array( '31-60', '61+' ), true ) ) {
						$early += $r[1];
					}
				}
				if ( $sum >= 20 ) {
					if ( $late / $sum >= .4 ) {
						/* translators: %s: percent */
						$out[] = array( 'info', sprintf( __( '%s%% of tickets are bought in the last 3 days before the date. Last-minute reminders pay off.', 'tickera-event-ticketing-system' ), number_format_i18n( 100 * $late / $sum, 0 ) ), 4 + 4 * $late / $sum );
					} elseif ( $early / $sum >= .4 ) {
						/* translators: %s: percent */
						$out[] = array( 'info', sprintf( __( '%s%% of tickets are bought more than a month ahead. Early-bird prices and an early announcement matter here.', 'tickera-event-ticketing-system' ), number_format_i18n( 100 * $early / $sum, 0 ) ), 4 + 4 * $early / $sum );
					}
				}
			}

			// 5. Coupons.
			if ( ! empty( $d['coupons'] ) && $ov && $ov['tickets'] > 0 ) {
				foreach ( $d['coupons'] as $c ) {
					$share = $c['tickets'] / $ov['tickets'];
					if ( $share >= .2 && $c['discount'] > 0 ) {
						$dshare = $ov['discount'] > 0 ? $c['discount'] / $ov['discount'] : 0;
						$out[]  = array(
							'info',
							/* translators: 1: coupon code, 2: percent of tickets, 3: discount amount */
							sprintf( __( 'Code %1$s is used on %2$s%% of tickets and gave %3$s in discounts.', 'tickera-event-ticketing-system' ), $c['key'], number_format_i18n( 100 * $share, 0 ), TC_Analytics_Page::money( $c['discount'] ) ),
							3 + 4 * $share + 2 * $dshare,
						);
						break;
					}
				}
			}

			// 6. Payments that do not go through.
			if ( ! empty( $d['payments'] ) ) {
				foreach ( $d['payments'] as $p ) {
					$done = $p['orders'] - $p['open'];
					$bad  = $p['failed'] + $p['unpaid'];
					if ( $done >= 8 && '' !== $p['key'] && $bad / $done >= .2 ) {
						$out[] = array(
							'warn',
							/* translators: 1: payment method, 2: percent */
							sprintf( __( '%1$s: %2$s%% of orders failed or were never paid. Worth checking its settings.', 'tickera-event-ticketing-system' ), $p['key'], number_format_i18n( 100 * $bad / $done, 0 ) ),
							7 + 6 * $bad / $done,
						);
					}
				}
			}

			// 7. Channels.
			if ( ! empty( $d['channels'] ) && $ov && $ov['revenue'] > 0 ) {
				$labels = TC_Analytics_Source::channels();
				$known  = array_filter(
					$d['channels'],
					function ( $c ) {
						return '' !== $c['key'] && 'admin' !== $c['key'];
					}
				);
				$top = $known ? reset( $known ) : null;
				if ( $top && $top['revenue'] / $ov['revenue'] >= .35 && $top['orders'] >= 5 ) {
					/* translators: 1: channel, 2: percent */
					$out[] = array( 'info', sprintf( __( 'Most revenue comes from one channel, %1$s: %2$s%%.', 'tickera-event-ticketing-system' ), $labels[ $top['key'] ], number_format_i18n( 100 * $top['revenue'] / $ov['revenue'], 0 ) ), 4 );
				}
				foreach ( $d['channels'] as $c ) {
					if ( 'ai' === $c['key'] && $c['orders'] >= 2 ) {
						/* translators: %s: number of orders */
						$out[] = array( 'up', sprintf( _n( '%s order came from AI assistants (ChatGPT, Perplexity, Claude and others).', '%s orders came from AI assistants (ChatGPT, Perplexity, Claude and others).', $c['orders'], 'tickera-event-ticketing-system' ), number_format_i18n( $c['orders'] ) ), 3.5 );
					}
				}
			}

			// 8. Returning buyers.
			if ( $ov && $ov['buyers'] >= 20 ) {
				$r = $ov['returning'] / $ov['buyers'];
				if ( $r >= .3 ) {
					/* translators: %s: percent */
					$out[] = array( 'up', sprintf( __( '%s%% of buyers had bought from you before. A loyal audience: tell them first.', 'tickera-event-ticketing-system' ), number_format_i18n( 100 * $r, 0 ) ), 3 + 4 * $r );
				} elseif ( $r <= .08 ) {
					/* translators: %s: percent */
					$out[] = array( 'info', sprintf( __( 'Only %s%% of buyers came back from earlier events.', 'tickera-event-ticketing-system' ), number_format_i18n( 100 * $r, 0 ) ), 3 );
				}
			}

			// 9. Group buying.
			if ( ! empty( $d['sizes'] ) && $ov && $ov['orders'] >= 20 ) {
				$groups = 0;
				foreach ( $d['sizes'] as $s ) {
					if ( in_array( $s[0], array( '3-4', '5-9', '10+' ), true ) ) {
						$groups += $s[1];
					}
				}
				if ( $groups / $ov['orders'] >= .3 ) {
					/* translators: %s: percent */
					$out[] = array( 'info', sprintf( __( '%s%% of orders are for 3 or more tickets. A group price could sell more.', 'tickera-event-ticketing-system' ), number_format_i18n( 100 * $groups / $ov['orders'], 0 ) ), 4 );
				}
			}

			// 10. Refunds.
			if ( $ov && ( $ov['tickets'] + $ov['refunded'] ) >= 20 && $ov['refund_rate'] >= 8 ) {
				/* translators: %s: percent */
				$out[] = array( 'warn', sprintf( __( '%s%% of tickets were refunded.', 'tickera-event-ticketing-system' ), number_format_i18n( $ov['refund_rate'], 1 ) ), 5 + $ov['refund_rate'] / 5 );
			}

			// 11. No-shows.
			$ci = isset( $d['checkin'] ) ? $d['checkin'] : null;
			if ( $ci && $ci['paid'] >= 30 && $ci['no_show'] > 0 ) {
				$ns = $ci['no_show'] / $ci['paid'];
				if ( $ns >= .15 ) {
					/* translators: %s: percent */
					$out[] = array( 'warn', sprintf( __( '%s%% of tickets for dates that are over were never checked in. A reminder the day before helps.', 'tickera-event-ticketing-system' ), number_format_i18n( 100 * $ns, 0 ) ), 4 + 6 * $ns );
				}
			}

			// 12. Best weekday of a recurring event.
			if ( ! empty( $d['slots']['weekday'] ) && count( $d['slots']['weekday'] ) >= 2 ) {
				$avg = array();
				foreach ( $d['slots']['weekday'] as $dow => $x ) {
					if ( $x['dates'] >= 2 ) {
						$avg[ $dow ] = $x['sold'] / $x['dates'];
					}
				}
				if ( count( $avg ) >= 2 ) {
					arsort( $avg );
					$best  = key( $avg );
					$worst = array_keys( $avg )[ count( $avg ) - 1 ];
					if ( $avg[ $worst ] > 0 && $avg[ $best ] / $avg[ $worst ] >= 1.5 ) {
						global $wp_locale;
						/* translators: 1: weekday, 2: times, 3: weekday */
						$out[] = array( 'info', sprintf( __( '%1$s dates sell %2$sx more than %3$s dates.', 'tickera-event-ticketing-system' ), $wp_locale->get_weekday( $best ), number_format_i18n( $avg[ $best ] / $avg[ $worst ], 1 ), $wp_locale->get_weekday( $worst ) ), 4 );
					}
				}
			}

			// 13. Conversion of event pages.
			if ( ! empty( $d['conversion'] ) && $d['conversion']['views'] >= 200 ) {
				$c = $d['conversion'];
				/* translators: 1: percent, 2: views */
				$out[] = array( $c['rate'] >= 2 ? 'up' : 'info', sprintf( __( '%1$s%% of event page visits ended in an order (%2$s visits).', 'tickera-event-ticketing-system' ), number_format_i18n( $c['rate'], 1 ), number_format_i18n( $c['views'] ) ), 3.5 );
			}

			usort(
				$out,
				function ( $a, $b ) {
					return $b[2] <=> $a[2];
				}
			);
			$out = array_slice( $out, 0, max( 1, (int) $max ) );
			return array_map(
				function ( $i ) {
					return array( $i[0], $i[1] );
				},
				$out
			);
		}
	}
}
