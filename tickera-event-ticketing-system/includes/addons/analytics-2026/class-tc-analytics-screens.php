<?php
/**
 * Analytics tabs: Overview, Sales, Audience, Marketing, Check-in, Events, Settings.
 *
 * Every tab reads the analytics index (SQL aggregates). Until the index has read every
 * existing ticket once, Overview shows the basic report (read straight from the tickets,
 * always complete) and the other tabs say they are being prepared.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Screens' ) ) {

	class TC_Analytics_Screens {

		/** @var array Chart data for the script, by chart ID. */
		protected static $charts = array();

		/** Data for the script. */
		public static function charts() {
			return self::$charts;
		}

		/* ------------------------------------------------------------------ */
		/* Small pieces                                                       */
		/* ------------------------------------------------------------------ */

		protected static function n( $v, $dec = 0 ) {
			return number_format_i18n( $v, $dec );
		}

		protected static function m( $v ) {
			return TC_Analytics_Page::money( $v );
		}

		protected static function title_of( $id ) {
			return $id ? html_entity_decode( get_the_title( $id ), ENT_QUOTES, get_bloginfo( 'charset' ) ) : '';
		}

		/**
		 * Change against the comparison, as a chip.
		 *
		 * @param float      $now    Now.
		 * @param float|null $before Before (null = no comparison).
		 * @param bool       $invert Lower is better (refunds, failures).
		 * @param bool       $money  The figure is money (for "+amount" when before was zero).
		 * @return string HTML.
		 */
		public static function delta( $now, $before, $invert = false, $money = false ) {
			if ( null === $before ) {
				return '';
			}
			if ( (float) $before <= 0 ) {
				// No percent from zero: show the plain increase, and say why.
				return (float) $now > 0 ? '<span class="tca-delta is-new" title="' . esc_attr__( 'Nothing in the period before', 'tickera-event-ticketing-system' ) . '">+' . esc_html( $money ? self::m( $now ) : self::n( $now, $now == (int) $now ? 0 : 2 ) ) . '</span>' : '';
			}
			$ch   = 100 * ( $now - $before ) / $before;
			$good = $invert ? $ch < 0 : $ch > 0;
			$cls  = abs( $ch ) < 0.5 ? 'is-flat' : ( $good ? 'is-up' : 'is-down' );
			$sign = $ch > 0 ? '+' : ( $ch < 0 ? '−' : '' );
			$aria = $ch > 0 ? __( 'up', 'tickera-event-ticketing-system' ) : __( 'down', 'tickera-event-ticketing-system' );
			return '<span class="tca-delta ' . esc_attr( $cls ) . '" title="' . esc_attr( sprintf( /* translators: %s: value before */ __( 'Before: %s', 'tickera-event-ticketing-system' ), self::n( $before, $before == (int) $before ? 0 : 2 ) ) ) . '"><span class="screen-reader-text">' . esc_html( $aria ) . ' </span>' . esc_html( $sign . self::n( abs( $ch ), abs( $ch ) < 10 ? 1 : 0 ) . '%' ) . '</span>';
		}

		/** One KPI tile. */
		protected static function kpi( $label, $value, $delta = '', $sub = '', $extra_class = '' ) {
			echo '<div class="tca-kpi ' . esc_attr( $extra_class ) . '"><span>' . esc_html( $label ) . '</span><b>' . esc_html( $value ) . '</b>';
			echo '<small>' . $delta . ( $sub ? ' <em>' . esc_html( $sub ) . '</em>' : '' ) . '</small></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- delta() escapes.
		}

		/** Card opener. */
		protected static function card( $title, $sub = '', $actions = '', $class = '' ) {
			echo '<section class="tca-card ' . esc_attr( $class ) . '"><header><h3>' . esc_html( $title ) . '</h3>' . $actions . '</header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Actions are built escaped.
			if ( $sub ) {
				echo '<p class="tca-sub">' . esc_html( $sub ) . '</p>';
			}
		}

		protected static function end() {
			echo '</section>';
		}

		protected static function csv_btn( $table_id, $name ) {
			return '<button type="button" class="tca-btn" data-csv="' . esc_attr( $table_id ) . '" data-name="' . esc_attr( sanitize_file_name( $name ) . '.csv' ) . '">' . esc_html__( 'Download CSV', 'tickera-event-ticketing-system' ) . '</button>';
		}

		protected static function empty_note( $text ) {
			echo '<p class="tca-empty">' . esc_html( $text ) . '</p>';
		}

		/**
		 * Horizontal bars (HTML, readable without script, prints well).
		 *
		 * @param array $rows List of [ label, value, shown text, note ].
		 */
		protected static function hbars( $rows ) {
			$max = 0;
			foreach ( $rows as $r ) {
				$max = max( $max, (float) $r[1] );
			}
			echo '<ul class="tca-hbars">';
			foreach ( $rows as $r ) {
				$w = $max > 0 ? max( (float) $r[1] > 0 ? 1.5 : 0, 100 * $r[1] / $max ) : 0;
				echo '<li><span class="tca-hb-label">' . esc_html( $r[0] ) . '</span><span class="tca-hb-track"><i style="width:' . esc_attr( round( $w, 2 ) ) . '%"></i></span><span class="tca-hb-val">' . esc_html( $r[2] ) . ( ! empty( $r[3] ) ? ' <small>' . esc_html( $r[3] ) . '</small>' : '' ) . '</span></li>';
			}
			echo '</ul>';
		}

		/**
		 * A plain table with a CSV button.
		 *
		 * @param string $id   Table ID.
		 * @param array  $head Column titles; a title starting with "#" is numeric.
		 * @param array  $rows Rows of cells (escaped here; an array cell is [ html ]).
		 * @param array  $foot Footer cells.
		 * @param bool   $sort Sortable headers.
		 */
		protected static function table( $id, $head, $rows, $foot = array(), $sort = false ) {
			echo '<div class="tca-scroll"><table class="tca-table' . ( $sort ? ' is-sortable' : '' ) . '" id="' . esc_attr( $id ) . '"><thead><tr>';
			foreach ( $head as $i => $h ) {
				$num = 0 === strpos( $h, '#' );
				echo '<th scope="col"' . ( $num ? ' class="num"' : '' ) . '>' . esc_html( ltrim( $h, '#' ) ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $rows as $row ) {
				echo '<tr>';
				foreach ( array_values( $row ) as $i => $cell ) {
					$num = isset( $head[ $i ] ) && 0 === strpos( $head[ $i ], '#' );
					$tag = 0 === $i ? 'th scope="row"' : 'td';
					$sv  = '';
					if ( is_array( $cell ) ) {
						$sv   = isset( $cell[1] ) ? ' data-sort="' . esc_attr( $cell[1] ) . '"' : '';
						$html = $cell[0];
					} else {
						$html = esc_html( (string) $cell );
					}
					echo '<' . $tag . ( $num ? ' class="num"' : '' ) . $sv . '>' . $html . '</' . strtok( $tag, ' ' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Cells are escaped above or built escaped.
				}
				echo '</tr>';
			}
			echo '</tbody>';
			if ( $foot ) {
				echo '<tfoot><tr>';
				foreach ( array_values( $foot ) as $i => $cell ) {
					$num = isset( $head[ $i ] ) && 0 === strpos( $head[ $i ], '#' );
					echo 0 === $i ? '<th scope="row">' : '<td' . ( $num ? ' class="num"' : '' ) . '>';
					echo esc_html( (string) $cell );
					echo 0 === $i ? '</th>' : '</td>';
				}
				echo '</tr></tfoot>';
			}
			echo '</table></div>';
		}

		/** Placeholder of a tab while the index is being filled. */
		protected static function preparing() {
			$p = TC_Analytics_Index::progress();
			echo '<section class="tca-card tca-preparing"><h3>' . esc_html__( 'This report is being prepared', 'tickera-event-ticketing-system' ) . '</h3><p>';
			/* translators: %s: percent */
			echo esc_html( sprintf( __( 'Analytics is reading every ticket sold so far, once (%s%% done). Keep this page open to make it faster; it also continues in the background. Overview already shows your complete totals.', 'tickera-event-ticketing-system' ), $p['percent'] ) );
			echo '</p></section>';
		}

		/** Chart placeholder plus its data. */
		protected static function chart( $id, $data, $height = 240 ) {
			self::$charts[ $id ] = $data;
			echo '<div class="tca-plot" data-chart-id="' . esc_attr( $id ) . '" style="height:' . (int) $height . 'px"></div>';
			echo '<button type="button" class="tca-link tca-as-table" data-for="' . esc_attr( $id ) . '">' . esc_html__( 'Show as table', 'tickera-event-ticketing-system' ) . '</button><div class="tca-table-view" data-for="' . esc_attr( $id ) . '" hidden></div>';
		}

		/** Day label. */
		protected static function day( $d, $with_year = false ) {
			return date_i18n( $with_year ? get_option( 'date_format' ) : _x( 'M j', 'short date in analytics charts', 'tickera-event-ticketing-system' ), strtotime( $d ) );
		}

		/* ------------------------------------------------------------------ */
		/* Overview                                                           */
		/* ------------------------------------------------------------------ */

		public static function overview( $c ) {
			if ( ! TC_Analytics_Index::ready() ) {
				TC_Analytics_Page::render_basic( $c );
				return;
			}
			$q  = $c['q'];
			$p  = $c['p'];
			$ov = $q->overview();
			$pv = $p ? $p->overview() : null;

			$views  = TC_Analytics_Settings::get( 'track_views' ) ? array_sum( $q->views() ) : 0;
			$pviews = ( $p && TC_Analytics_Settings::get( 'track_views' ) ) ? array_sum( $p->views() ) : null;

			// Lifetime capacity of the picked event / date.
			$summary = $c['event_id'] ? $c['report']->summary() : null;
			$pacing  = $c['event_id'] ? $q->pacing( isset( $c['compare_event'] ) ? $c['compare_event'] : 0 ) : null;
			$fc      = ( $pacing && $summary ) ? $q->forecast( $pacing, (int) $summary['sold'], $summary['capacity'] ) : null;

			echo '<div class="tca-kpis tca-kpis-6">';
			self::kpi( __( 'Revenue', 'tickera-event-ticketing-system' ), self::m( $ov['revenue'] ), self::delta( $ov['revenue'], $pv ? $pv['revenue'] : null, false, true ), $ov['discount'] > 0 ? sprintf( /* translators: %s: amount */ __( '%s in discounts', 'tickera-event-ticketing-system' ), self::m( $ov['discount'] ) ) : '' );
			self::kpi( __( 'Tickets sold', 'tickera-event-ticketing-system' ), self::n( $ov['tickets'] ), self::delta( $ov['tickets'], $pv ? $pv['tickets'] : null ), $ov['pending'] ? sprintf( /* translators: %s: tickets */ __( '%s unpaid', 'tickera-event-ticketing-system' ), self::n( $ov['pending'] ) ) : '' );
			self::kpi( __( 'Orders', 'tickera-event-ticketing-system' ), self::n( $ov['orders'] ), self::delta( $ov['orders'], $pv ? $pv['orders'] : null ), sprintf( /* translators: %s: average order value */ __( '%s per order', 'tickera-event-ticketing-system' ), self::m( $ov['aov'] ) ) );
			self::kpi( __( 'Buyers', 'tickera-event-ticketing-system' ), self::n( $ov['buyers'] ), self::delta( $ov['buyers'], $pv ? $pv['buyers'] : null ), sprintf( /* translators: 1: new buyers, 2: returning buyers */ __( '%1$s new, %2$s returning', 'tickera-event-ticketing-system' ), self::n( $ov['new_buyers'] ), self::n( $ov['returning'] ) ) );
			self::kpi( __( 'Checked in', 'tickera-event-ticketing-system' ), self::n( $ov['checked'] ), self::delta( $ov['checked'], $pv ? $pv['checked'] : null ), sprintf( /* translators: %s: percent */ __( '%s%% of tickets sold', 'tickera-event-ticketing-system' ), self::n( $ov['checkin_rate'], 1 ) ) );
			if ( TC_Analytics_Settings::get( 'track_views' ) && ( $views || $pviews ) ) {
				$rate = $views ? 100 * $ov['orders'] / $views : 0;
				self::kpi( __( 'Event page visits', 'tickera-event-ticketing-system' ), self::n( $views ), self::delta( $views, $pviews ), sprintf( /* translators: %s: percent */ __( '%s%% ordered', 'tickera-event-ticketing-system' ), self::n( $rate, 1 ) ) );
			} else {
				self::kpi( __( 'Refunded', 'tickera-event-ticketing-system' ), self::n( $ov['refunded'] ), self::delta( $ov['refunded'], $pv ? $pv['refunded'] : null, true ), $ov['refunded_amount'] > 0 ? self::m( $ov['refunded_amount'] ) : sprintf( /* translators: %s: percent */ __( '%s%% of tickets', 'tickera-event-ticketing-system' ), self::n( $ov['refund_rate'], 1 ) ) );
			}
			echo '</div>';

			// Insights and things to act on.
			$alerts = TC_Analytics_Alerts::current();
			if ( $c['event_id'] ) {
				$alerts = array_values(
					array_filter(
						$alerts,
						function ( $a ) use ( $c ) {
							return false !== strpos( $a[0], '|' . $c['event_id'] . '|' ) || 0 === strpos( $a[0], 'gateway|' );
						}
					)
				);
			}
			$tips = TC_Analytics_Insights::build(
				array(
					'overview'   => $ov,
					'previous'   => $pv,
					'heatmap'    => $q->heatmap(),
					'lead'       => $q->lead_time(),
					'coupons'    => $q->by_column( 'coupon' ),
					'payments'   => $q->payments(),
					'channels'   => $q->channels(),
					'pacing'     => $pacing,
					'forecast'   => $fc,
					'checkin'    => $q->checkin_overview(),
					'sizes'      => $q->order_sizes(),
					'slots'      => ( $c['recurring'] && '' === $c['occurrence'] ) ? $q->slots() : array(),
					'conversion' => $views ? array( 'views' => $views, 'rate' => 100 * $ov['orders'] / $views ) : array(),
				)
			);
			if ( $tips || $alerts ) {
				echo '<section class="tca-card tca-insights"><header><h3>' . esc_html__( 'Insights', 'tickera-event-ticketing-system' ) . '</h3></header><ul>';
				foreach ( $alerts as $a ) {
					echo '<li class="is-' . esc_attr( $a[1] ) . ' is-alert"><a href="' . esc_url( $a[3] ) . '">' . esc_html( $a[2] ) . '</a></li>';
				}
				foreach ( $tips as $t ) {
					echo '<li class="is-' . esc_attr( $t[0] ) . '">' . esc_html( $t[1] ) . '</li>';
				}
				echo '</ul></section>';
			}

			if ( $pacing ) {
				self::pacing_card( $c, $pacing, $fc, $summary );
			} elseif ( $c['event_id'] && $c['recurring'] && '' === $c['occurrence'] ) {
				echo '<p class="tca-note">' . esc_html__( 'Pick a date above to see its sales pace and forecast against earlier dates.', 'tickera-event-ticketing-system' ) . '</p>';
			}

			self::sales_card( $c );

			if ( $c['event_id'] ) {
				TC_Analytics_Page::types_card( $c );
			} else {
				self::events_table( $c, 8 );
			}
		}

		/** Sales over time, with the comparison period as a second line. */
		protected static function sales_card( $c ) {
			$q    = $c['q'];
			$p    = $c['p'];
			$span = $c['days'];
			$unit = $span <= 62 ? 'day' : ( $span <= 400 ? 'week' : 'month' );
			$cur  = $q->sales_series( $unit );
			$prev = $p ? $p->sales_series( $unit ) : array();
			$lab  = array();
			$tip  = array();
			foreach ( $cur as $i => $r ) {
				$lab[] = 'month' === $unit ? date_i18n( 'M Y', strtotime( $r[0] . '-01' ) ) : self::day( $r[0] );
				$t     = 'week' === $unit ? sprintf( /* translators: %s: date */ __( 'Week of %s', 'tickera-event-ticketing-system' ), self::day( $r[0], true ) ) : ( 'month' === $unit ? date_i18n( 'F Y', strtotime( $r[0] . '-01' ) ) : self::day( $r[0], true ) );
				$tip[] = $t;
			}
			$series = array(
				array(
					'name'   => __( 'This period', 'tickera-event-ticketing-system' ),
					'n'      => array_map( 'intval', array_column( $cur, 1 ) ),
					'r'      => array_map( 'floatval', array_column( $cur, 2 ) ),
					'rf'     => array_map( array( __CLASS__, 'm' ), array_column( $cur, 2 ) ),
					'style'  => 'main',
				),
			);
			if ( $prev ) {
				$prev     = array_slice( $prev, -count( $cur ) );
				$series[] = array(
					'name'  => 'year' === $c['compare'] ? __( 'Same period last year', 'tickera-event-ticketing-system' ) : __( 'Period before', 'tickera-event-ticketing-system' ),
					'n'     => array_map( 'intval', array_column( $prev, 1 ) ),
					'r'     => array_map( 'floatval', array_column( $prev, 2 ) ),
					'rf'    => array_map( array( __CLASS__, 'm' ), array_column( $prev, 2 ) ),
					'style' => 'ref',
				);
			}
			$seg = '<div class="tca-seg" role="tablist" aria-label="' . esc_attr__( 'Measure', 'tickera-event-ticketing-system' ) . '"><button type="button" role="tab" data-metric="n" aria-selected="true">' . esc_html__( 'Tickets', 'tickera-event-ticketing-system' ) . '</button><button type="button" role="tab" data-metric="r" aria-selected="false">' . esc_html__( 'Revenue', 'tickera-event-ticketing-system' ) . '</button></div>';
			self::card( __( 'Sales over time', 'tickera-event-ticketing-system' ), 'day' === $unit ? __( 'Per day, by order date. Paid orders.', 'tickera-event-ticketing-system' ) : ( 'week' === $unit ? __( 'Per week, by order date. Paid orders.', 'tickera-event-ticketing-system' ) : __( 'Per month, by order date. Paid orders.', 'tickera-event-ticketing-system' ) ), $seg, 'tca-chart-card' );
			if ( ! array_sum( array_column( $cur, 1 ) ) && ( ! $prev || ! array_sum( array_column( $prev, 1 ) ) ) ) {
				self::empty_note( __( 'No tickets sold in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				self::chart(
					'sales',
					array(
						'type'   => 'line',
						'labels' => $lab,
						'tips'   => $tip,
						'series'   => $series,
						'metric'   => 'n',
						'mainBars' => true,
						'head'     => array( __( 'Date', 'tickera-event-ticketing-system' ) ),
					),
					260
				);
			}
			self::end();
		}

		/** Pace of the selection against a reference, and the forecast. */
		protected static function pacing_card( $c, $pc, $fc, $summary ) {
			$cur   = $pc['current'];
			$ref   = $pc['reference'];
			$today = $pc['today'];
			$labels = array();
			$tips   = array();
			foreach ( array_keys( $cur ) as $o ) {
				$labels[] = 0 === $o ? __( 'Start', 'tickera-event-ticketing-system' ) : sprintf( /* translators: %s: days */ _x( '%sd', 'days before the start, short', 'tickera-event-ticketing-system' ), self::n( -$o ) );
				$tips[]   = 0 === $o ? __( 'Day of the event', 'tickera-event-ticketing-system' ) : sprintf( /* translators: %s: days */ _n( '%s day before', '%s days before', -$o, 'tickera-event-ticketing-system' ), self::n( -$o ) );
			}
			$mine = array();
			foreach ( $cur as $o => $n ) {
				$mine[] = ( null === $today || $o <= $today ) ? $n : null;
			}
			$series = array(
				array(
					'name'  => '' !== $c['occurrence'] ? __( 'This date', 'tickera-event-ticketing-system' ) : __( 'This event', 'tickera-event-ticketing-system' ),
					'n'     => $mine,
					'style' => 'main',
				),
			);
			if ( $ref ) {
				$rv = array();
				foreach ( array_keys( $cur ) as $o ) {
					$rv[] = isset( $ref[ $o ] ) ? $ref[ $o ] : null;
				}
				$series[] = array(
					'name'  => $pc['reference_label'],
					'n'     => $rv,
					'style' => 'ref',
				);
			}
			if ( $fc && null !== $today && $today < 0 ) {
				// Straight line from today to the forecast on the day of the event.
				$proj = array();
				$keys = array_keys( $cur );
				$t0   = $cur[ $today ];
				foreach ( $keys as $o ) {
					$proj[] = $o < $today ? null : round( $t0 + ( $fc['projected'] - $t0 ) * ( $o - $today ) / max( 1, -$today ), 1 );
				}
				$series[] = array(
					'name'  => __( 'Forecast', 'tickera-event-ticketing-system' ),
					'n'     => $proj,
					'style' => 'proj',
				);
			}
			$cap = ( $summary && null !== $summary['capacity'] ) ? (int) $summary['capacity'] : null;

			$picker = '';
			if ( $pc['choices'] && ! ( $c['recurring'] && ! $pc['reference_id'] && $ref ) ) {
				$picker  = '<form method="get" class="tca-inline-form" action="' . esc_url( admin_url( 'edit.php' ) ) . '">';
				foreach ( TC_Analytics_Page::keep_args( $c, array( 'compare_event' ) ) as $k => $v ) {
					$picker .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
				}
				$picker .= '<label><span>' . esc_html__( 'Compare with', 'tickera-event-ticketing-system' ) . '</span><select name="compare_event" data-autosubmit>';
				foreach ( $pc['choices'] as $id => $label ) {
					$picker .= '<option value="' . esc_attr( $id ) . '"' . selected( $pc['reference_id'], $id, false ) . '>' . esc_html( $label ) . '</option>';
				}
				$picker .= '</select></label></form>';
			}
			self::card( __( 'Sales pace and forecast', 'tickera-event-ticketing-system' ), __( 'Tickets sold so far, by days before the start, next to a similar earlier event or date.', 'tickera-event-ticketing-system' ), $picker, 'tca-chart-card tca-pacing' );
			echo '<div class="tca-pace-figs">';
			$sold = $summary ? (int) $summary['sold'] : 0;
			echo '<div><span>' . esc_html__( 'Sold so far', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html( self::n( $sold ) ) . '</b>' . ( $cap ? '<small>' . esc_html( sprintf( /* translators: 1: percent, 2: capacity */ __( '%1$s%% of %2$s', 'tickera-event-ticketing-system' ), self::n( 100 * $sold / max( 1, $cap ), 0 ), self::n( $cap ) ) ) . '</small>' : '' ) . '</div>';
			if ( ! empty( $pc['over'] ) ) {
				echo '<div><span>' . esc_html__( 'Status', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html__( 'Over', 'tickera-event-ticketing-system' ) . '</b></div>';
			} elseif ( $fc ) {
				echo '<div><span>' . esc_html__( 'Expected by the start', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html( self::n( $fc['projected'] ) ) . '</b><small>' . esc_html( 'reference' === $fc['method'] ? sprintf( /* translators: %s: reference */ __( 'Based on %s', 'tickera-event-ticketing-system' ), $pc['reference_label'] ) : sprintf( /* translators: %s: tickets per day */ __( 'At %s tickets a day (last 14 days)', 'tickera-event-ticketing-system' ), self::n( $fc['per_day'], 1 ) ) ) . '</small></div>';
				if ( $cap ) {
					echo '<div><span>' . esc_html__( 'Sell-out', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html( $fc['sellout'] ? self::day( $fc['sellout'], true ) : __( 'Not expected', 'tickera-event-ticketing-system' ) ) . '</b><small>' . esc_html( null !== $fc['share'] ? sprintf( /* translators: %s: percent */ __( 'About %s%% full at the start', 'tickera-event-ticketing-system' ), self::n( $fc['share'] ) ) : '' ) . '</small></div>';
				}
				echo '<div><span>' . esc_html__( 'Days to go', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html( self::n( $fc['days_left'] ) ) . '</b></div>';
			}
			if ( $ref && null !== $today && isset( $ref[ $today ], $cur[ $today ] ) && $ref[ $today ] > 0 ) {
				$ch = 100 * ( $cur[ $today ] - $ref[ $today ] ) / $ref[ $today ];
				echo '<div><span>' . esc_html__( 'Against the reference', 'tickera-event-ticketing-system' ) . '</span><b class="' . ( $ch >= 0 ? 'is-up' : 'is-down' ) . '">' . esc_html( ( $ch >= 0 ? '+' : '−' ) . self::n( abs( $ch ), 0 ) . '%' ) . '</b><small>' . esc_html( sprintf( /* translators: 1: tickets now, 2: reference tickets */ __( '%1$s now, %2$s then', 'tickera-event-ticketing-system' ), self::n( $cur[ $today ] ), self::n( $ref[ $today ], 0 ) ) ) . '</small></div>';
			}
			echo '</div>';
			self::chart(
				'pacing',
				array(
					'type'   => 'line',
					'labels' => $labels,
					'tips'   => $tips,
					'series' => $series,
					'metric' => 'n',
					'cap'    => $cap,
					'capLabel' => __( 'Capacity', 'tickera-event-ticketing-system' ),
					'today'  => null !== $today ? array_search( $today, array_keys( $cur ), true ) : null,
					'todayLabel' => __( 'Today', 'tickera-event-ticketing-system' ),
					'head'   => array( __( 'Days before', 'tickera-event-ticketing-system' ) ),
				),
				260
			);
			self::end();
		}

		/* ------------------------------------------------------------------ */
		/* Sales                                                              */
		/* ------------------------------------------------------------------ */

		public static function sales( $c ) {
			if ( ! TC_Analytics_Index::ready() ) {
				self::preparing();
				return;
			}
			$q = $c['q'];
			echo '<div class="tca-grid">';
			self::heatmap_card( $q );
			self::lead_card( $q );
			echo '</div><div class="tca-grid">';
			self::sizes_card( $q );
			self::states_card( $q );
			echo '</div>';
			self::payments_card( $c );
			self::coupons_card( $c );
			if ( $c['event_id'] ) {
				TC_Analytics_Page::types_card( $c );
			}
			if ( $c['recurring'] && '' === $c['occurrence'] ) {
				self::slots_card( $q );
				TC_Analytics_Page::dates_card( $c );
			}
		}

		protected static function heatmap_card( $q ) {
			global $wp_locale;
			$grid = $q->heatmap();
			$max  = 0;
			$sum  = 0;
			foreach ( $grid as $row ) {
				$max  = max( $max, max( $row ) );
				$sum += array_sum( $row );
			}
			self::card( __( 'When people buy', 'tickera-event-ticketing-system' ), __( 'Tickets by weekday and hour of the order (site time). Darker is more.', 'tickera-event-ticketing-system' ), '', 'tca-heat-card' );
			if ( ! $sum ) {
				self::empty_note( __( 'No sales in this period.', 'tickera-event-ticketing-system' ) );
				self::end();
				return;
			}
			$start = (int) get_option( 'start_of_week', 1 );
			echo '<div class="tca-scroll"><table class="tca-heat" id="tca-heat"><thead><tr><th scope="col"><span class="screen-reader-text">' . esc_html__( 'Day', 'tickera-event-ticketing-system' ) . '</span></th>';
			for ( $h = 0; $h < 24; $h++ ) {
				echo '<th scope="col">' . ( 0 === $h % 3 ? esc_html( sprintf( '%02d', $h ) ) : '<span class="screen-reader-text">' . esc_html( sprintf( '%02d', $h ) ) . '</span>' ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			for ( $i = 0; $i < 7; $i++ ) {
				$d = ( $start + $i ) % 7;
				echo '<tr><th scope="row">' . esc_html( $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $d ) ) ) . '</th>';
				for ( $h = 0; $h < 24; $h++ ) {
					$v    = $grid[ $d ][ $h ];
					$step = $v > 0 ? min( 5, 1 + (int) floor( 5 * $v / ( $max + 0.0001 ) ) ) : 0;
					/* translators: 1: weekday, 2: hour, 3: tickets */
					$tip = sprintf( __( '%1$s %2$s: %3$s tickets', 'tickera-event-ticketing-system' ), $wp_locale->get_weekday( $d ), sprintf( '%02d:00', $h ), self::n( $v ) );
					echo '<td class="s' . (int) $step . '" title="' . esc_attr( $tip ) . '"><span class="screen-reader-text">' . esc_html( $tip ) . '</span></td>';
				}
				echo '</tr>';
			}
			echo '</tbody></table></div>';
			echo '<div class="tca-heat-key" aria-hidden="true"><span>' . esc_html__( 'Fewer', 'tickera-event-ticketing-system' ) . '</span><i class="s1"></i><i class="s2"></i><i class="s3"></i><i class="s4"></i><i class="s5"></i><span>' . esc_html__( 'More', 'tickera-event-ticketing-system' ) . '</span></div>';
			self::end();
		}

		protected static function lead_card( $q ) {
			$rows  = $q->lead_time();
			$total = array_sum( array_column( $rows, 1 ) );
			$names = array(
				'same'  => __( 'Same day', 'tickera-event-ticketing-system' ),
				'1-3'   => __( '1-3 days before', 'tickera-event-ticketing-system' ),
				'4-7'   => __( '4-7 days before', 'tickera-event-ticketing-system' ),
				'8-14'  => __( '1-2 weeks before', 'tickera-event-ticketing-system' ),
				'15-30' => __( '2-4 weeks before', 'tickera-event-ticketing-system' ),
				'31-60' => __( '1-2 months before', 'tickera-event-ticketing-system' ),
				'61+'   => __( 'More than 2 months', 'tickera-event-ticketing-system' ),
			);
			self::card( __( 'How early people buy', 'tickera-event-ticketing-system' ), __( 'Days between the order and the event date.', 'tickera-event-ticketing-system' ) );
			if ( ! $total ) {
				self::empty_note( __( 'No sales in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				$bars = array();
				foreach ( $rows as $r ) {
					$bars[] = array( $names[ $r[0] ], $r[1], self::n( 100 * $r[1] / $total, 0 ) . '%', self::n( $r[1] ) );
				}
				self::hbars( $bars );
			}
			self::end();
		}

		protected static function sizes_card( $q ) {
			$rows  = $q->order_sizes();
			$total = array_sum( array_column( $rows, 1 ) );
			self::card( __( 'Tickets per order', 'tickera-event-ticketing-system' ), __( 'Paid orders by how many tickets they have.', 'tickera-event-ticketing-system' ) );
			if ( ! $total ) {
				self::empty_note( __( 'No sales in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				$bars = array();
				foreach ( $rows as $r ) {
					/* translators: %s: number of tickets */
					$bars[] = array( sprintf( _n( '%s ticket', '%s tickets', '1' === (string) $r[0] ? 1 : 2, 'tickera-event-ticketing-system' ), $r[0] ), $r[1], self::n( 100 * $r[1] / $total, 0 ) . '%', sprintf( /* translators: %s: orders */ _n( '%s order', '%s orders', $r[1], 'tickera-event-ticketing-system' ), self::n( $r[1] ) ) );
				}
				self::hbars( $bars );
			}
			self::end();
		}

		protected static function states_card( $q ) {
			$st    = $q->states();
			$names = array(
				'paid'      => __( 'Paid', 'tickera-event-ticketing-system' ),
				'pending'   => __( 'Waiting for payment', 'tickera-event-ticketing-system' ),
				'refunded'  => __( 'Refunded', 'tickera-event-ticketing-system' ),
				'cancelled' => __( 'Cancelled or failed', 'tickera-event-ticketing-system' ),
				'other'     => __( 'Other', 'tickera-event-ticketing-system' ),
			);
			$total = 0;
			foreach ( $st as $s ) {
				$total += $s['orders'];
			}
			self::card( __( 'How orders ended', 'tickera-event-ticketing-system' ), __( 'Every order placed in the period, by its status now.', 'tickera-event-ticketing-system' ) );
			if ( ! $total ) {
				self::empty_note( __( 'No orders in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				$bars = array();
				foreach ( $names as $k => $label ) {
					if ( empty( $st[ $k ] ) ) {
						continue;
					}
					/* translators: 1: orders, 2: amount */
					$bars[] = array( $label, $st[ $k ]['orders'], self::n( 100 * $st[ $k ]['orders'] / $total, 0 ) . '%', sprintf( _n( '%1$s order, %2$s', '%1$s orders, %2$s', $st[ $k ]['orders'], 'tickera-event-ticketing-system' ), self::n( $st[ $k ]['orders'] ), self::m( $st[ $k ]['amount'] ) ) );
				}
				self::hbars( $bars );
			}
			self::end();
		}

		protected static function payments_card( $c ) {
			$q    = $c['q'];
			$rows = $q->payments();
			$rev  = array();
			foreach ( $q->by_column( 'gateway' ) as $g ) {
				$rev[ $g['key'] ] = $g['revenue'];
			}
			self::card( __( 'Payment methods', 'tickera-event-ticketing-system' ), __( 'Orders per payment method and how they ended. "Not paid" counts orders still unpaid a day after they were placed.', 'tickera-event-ticketing-system' ), self::csv_btn( 'tca-pay', $c['file'] . '-payments' ) );
			if ( ! $rows ) {
				self::empty_note( __( 'No orders in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				$out = array();
				foreach ( $rows as $r ) {
					$out[] = array(
						'' !== $r['key'] ? $r['key'] : __( 'Free or not known', 'tickera-event-ticketing-system' ),
						self::n( $r['orders'] ),
						self::n( $r['paid'] ),
						self::n( $r['failed'] ),
						self::n( $r['cancelled'] ),
						self::n( $r['unpaid'] ),
						self::n( $r['refunded'] ),
						array( '<span class="' . ( $r['rate'] < 75 && $r['orders'] >= 5 ? 'tca-bad' : '' ) . '">' . esc_html( self::n( $r['rate'], 1 ) . '%' ) . '</span>', $r['rate'] ),
						array( esc_html( self::m( isset( $rev[ $r['key'] ] ) ? $rev[ $r['key'] ] : 0 ) ), isset( $rev[ $r['key'] ] ) ? $rev[ $r['key'] ] : 0 ),
					);
				}
				self::table( 'tca-pay', array( __( 'Payment method', 'tickera-event-ticketing-system' ), '#' . __( 'Orders', 'tickera-event-ticketing-system' ), '#' . __( 'Paid', 'tickera-event-ticketing-system' ), '#' . __( 'Failed', 'tickera-event-ticketing-system' ), '#' . __( 'Cancelled', 'tickera-event-ticketing-system' ), '#' . __( 'Not paid', 'tickera-event-ticketing-system' ), '#' . __( 'Refunded', 'tickera-event-ticketing-system' ), '#' . __( 'Success rate', 'tickera-event-ticketing-system' ), '#' . __( 'Revenue', 'tickera-event-ticketing-system' ) ), $out, array(), true );
			}
			self::end();
		}

		protected static function coupons_card( $c ) {
			$rows = $c['q']->by_column( 'coupon' );
			$ov   = $c['q']->overview();
			self::card( __( 'Discount codes', 'tickera-event-ticketing-system' ), __( 'Paid orders that used a code.', 'tickera-event-ticketing-system' ), $rows ? self::csv_btn( 'tca-coupons', $c['file'] . '-codes' ) : '' );
			if ( ! $rows ) {
				self::empty_note( __( 'No discount codes were used in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				$out = array();
				foreach ( $rows as $r ) {
					$out[] = array( $r['key'], self::n( $r['orders'] ), self::n( $r['tickets'] ), array( esc_html( self::n( $ov['tickets'] ? 100 * $r['tickets'] / $ov['tickets'] : 0, 1 ) . '%' ), $ov['tickets'] ? $r['tickets'] / $ov['tickets'] : 0 ), array( esc_html( self::m( $r['discount'] ) ), $r['discount'] ), array( esc_html( self::m( $r['revenue'] ) ), $r['revenue'] ) );
				}
				self::table( 'tca-coupons', array( __( 'Code', 'tickera-event-ticketing-system' ), '#' . __( 'Orders', 'tickera-event-ticketing-system' ), '#' . __( 'Tickets', 'tickera-event-ticketing-system' ), '#' . __( 'Share of tickets', 'tickera-event-ticketing-system' ), '#' . __( 'Discount given', 'tickera-event-ticketing-system' ), '#' . __( 'Revenue', 'tickera-event-ticketing-system' ) ), $out, array(), true );
			}
			self::end();
		}

		protected static function slots_card( $q ) {
			global $wp_locale;
			$s = $q->slots();
			if ( ! $s['weekday'] ) {
				return;
			}
			echo '<div class="tca-grid">';
			self::card( __( 'Best weekdays', 'tickera-event-ticketing-system' ), __( 'Average tickets per date, by the weekday of the date.', 'tickera-event-ticketing-system' ) );
			$bars = array();
			foreach ( $s['weekday'] as $d => $x ) {
				$avg    = $x['dates'] ? $x['sold'] / $x['dates'] : 0;
				$bars[] = array( $wp_locale->get_weekday( $d ), $avg, self::n( $avg, 1 ), sprintf( /* translators: %s: dates */ _n( '%s date', '%s dates', $x['dates'], 'tickera-event-ticketing-system' ), self::n( $x['dates'] ) ) );
			}
			self::hbars( $bars );
			self::end();
			self::card( __( 'Best start times', 'tickera-event-ticketing-system' ), __( 'Average tickets per date, by the start time.', 'tickera-event-ticketing-system' ) );
			$bars = array();
			foreach ( $s['time'] as $h => $x ) {
				$avg    = $x['dates'] ? $x['sold'] / $x['dates'] : 0;
				$bars[] = array( $h, $avg, self::n( $avg, 1 ), sprintf( /* translators: %s: dates */ _n( '%s date', '%s dates', $x['dates'], 'tickera-event-ticketing-system' ), self::n( $x['dates'] ) ) );
			}
			self::hbars( $bars );
			self::end();
			echo '</div>';
		}

		/* ------------------------------------------------------------------ */
		/* Audience                                                           */
		/* ------------------------------------------------------------------ */

		public static function audience( $c ) {
			if ( ! TC_Analytics_Index::ready() ) {
				self::preparing();
				return;
			}
			$q  = $c['q'];
			$ov = $q->overview();
			echo '<div class="tca-kpis">';
			self::kpi( __( 'Buyers', 'tickera-event-ticketing-system' ), self::n( $ov['buyers'] ) );
			self::kpi( __( 'New buyers', 'tickera-event-ticketing-system' ), self::n( $ov['new_buyers'] ), '', $ov['buyers'] ? self::n( 100 * $ov['new_buyers'] / $ov['buyers'], 0 ) . '%' : '' );
			self::kpi( __( 'Returning buyers', 'tickera-event-ticketing-system' ), self::n( $ov['returning'] ), '', $ov['buyers'] ? self::n( 100 * $ov['returning'] / $ov['buyers'], 0 ) . '%' : '' );
			self::kpi( __( 'Spent per buyer', 'tickera-event-ticketing-system' ), self::m( $ov['buyers'] ? $ov['revenue'] / $ov['buyers'] : 0 ), '', sprintf( /* translators: %s: tickets */ __( '%s tickets each', 'tickera-event-ticketing-system' ), self::n( $ov['buyers'] ? $ov['tickets'] / $ov['buyers'] : 0, 1 ) ) );
			echo '</div>';

			echo '<div class="tca-grid">';
			self::card( __( 'Loyalty', 'tickera-event-ticketing-system' ), __( 'Buyers of this period by how many of your events they have bought for, ever.', 'tickera-event-ticketing-system' ) );
			$rows = $q->loyalty();
			$tot  = array_sum( array_column( $rows, 1 ) );
			if ( ! $tot ) {
				self::empty_note( __( 'No buyers in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				$bars = array();
				foreach ( $rows as $r ) {
					/* translators: %s: number of events */
					$bars[] = array( sprintf( _n( '%s event', '%s events', '1' === (string) $r[0] ? 1 : 2, 'tickera-event-ticketing-system' ), $r[0] ), $r[1], self::n( 100 * $r[1] / $tot, 0 ) . '%', self::n( $r[1] ) );
				}
				self::hbars( $bars );
			}
			self::end();

			self::card( __( 'Countries', 'tickera-event-ticketing-system' ), __( 'Paid orders by the billing country of the buyer.', 'tickera-event-ticketing-system' ) );
			$rows = $q->by_column( 'country' );
			$tot  = array_sum( array_column( $rows, 'orders' ) );
			$known = array_filter(
				$rows,
				function ( $r ) {
					return '' !== $r['key'];
				}
			);
			if ( ! $known ) {
				self::empty_note( __( 'The checkout does not ask for a country, so this is not known.', 'tickera-event-ticketing-system' ) );
			} else {
				$names = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries() : array();
				$bars  = array();
				foreach ( array_slice( $rows, 0, 12 ) as $r ) {
					$label  = '' === $r['key'] ? __( 'Not known', 'tickera-event-ticketing-system' ) : ( isset( $names[ $r['key'] ] ) ? html_entity_decode( $names[ $r['key'] ], ENT_QUOTES ) : $r['key'] );
					$bars[] = array( $label, $r['orders'], self::n( 100 * $r['orders'] / max( 1, $tot ), 0 ) . '%', self::m( $r['revenue'] ) );
				}
				self::hbars( $bars );
			}
			self::end();
			echo '</div>';

			self::buyers_card( $c );
			self::answers_cards( $c );
		}

		protected static function buyers_card( $c ) {
			$rows = $c['q']->top_buyers( 15 );
			self::card( __( 'Top buyers', 'tickera-event-ticketing-system' ), __( 'By what they spent in the period.', 'tickera-event-ticketing-system' ), $rows ? self::csv_btn( 'tca-buyers', $c['file'] . '-buyers' ) : '' );
			if ( ! $rows ) {
				self::empty_note( __( 'No buyers in this period.', 'tickera-event-ticketing-system' ) );
				self::end();
				return;
			}
			$out = array();
			foreach ( $rows as $r ) {
				$who  = self::buyer_of_order( $r['last_order'] );
				$link = self::order_link( $r['last_order'] );
				$row  = array(
					array( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $who ) . '</a>' : esc_html( $who ) ),
					self::n( $r['orders'] ),
					self::n( $r['tickets'] ),
				);
				if ( ! $c['event_id'] ) {
					$row[] = self::n( $r['events'] );
				}
				$row[] = array( esc_html( self::m( $r['revenue'] ) ), $r['revenue'] );
				$out[] = $row;
			}
			$head = array( __( 'Buyer', 'tickera-event-ticketing-system' ), '#' . __( 'Orders', 'tickera-event-ticketing-system' ), '#' . __( 'Tickets', 'tickera-event-ticketing-system' ) );
			if ( ! $c['event_id'] ) {
				$head[] = '#' . __( 'Events', 'tickera-event-ticketing-system' );
			}
			$head[] = '#' . __( 'Spent', 'tickera-event-ticketing-system' );
			self::table( 'tca-buyers', $head, $out, array(), true );
			self::end();
		}

		/** Name and e-mail of the buyer of an order. */
		protected static function buyer_of_order( $order_id ) {
			if ( function_exists( 'wc_get_order' ) && in_array( get_post_type( $order_id ), array( 'shop_order', 'shop_order_placehold' ), true ) ) {
				$o = wc_get_order( $order_id );
				if ( $o ) {
					return trim( $o->get_formatted_billing_full_name() . ' <' . $o->get_billing_email() . '>' );
				}
			}
			$cart  = get_post_meta( $order_id, 'tc_cart_info', true );
			$b     = is_array( $cart ) && isset( $cart['buyer_data'] ) && is_array( $cart['buyer_data'] ) ? $cart['buyer_data'] : array();
			$name  = trim( ( isset( $b['first_name_post_meta'] ) ? $b['first_name_post_meta'] : '' ) . ' ' . ( isset( $b['last_name_post_meta'] ) ? $b['last_name_post_meta'] : '' ) );
			$email = isset( $b['email_post_meta'] ) ? $b['email_post_meta'] : '';
			return trim( $name . ( $email ? ' <' . $email . '>' : '' ) ) ?: '#' . $order_id;
		}

		protected static function order_link( $order_id ) {
			if ( function_exists( 'wc_get_order' ) && in_array( get_post_type( $order_id ), array( 'shop_order', 'shop_order_placehold' ), true ) ) {
				$o = wc_get_order( $order_id );
				return $o ? $o->get_edit_order_url() : '';
			}
			return 'tc_orders' === get_post_type( $order_id ) ? get_edit_post_link( $order_id, 'raw' ) : '';
		}

		protected static function answers_cards( $c ) {
			$fields = TC_Analytics_Index::answer_fields();
			if ( ! $fields ) {
				return;
			}
			$rows = $c['q']->answers();
			echo '<h3 class="tca-h">' . esc_html__( 'Attendee answers', 'tickera-event-ticketing-system' ) . '</h3>';
			echo '<p class="tca-note">' . esc_html__( 'Choice and number fields of your forms (Custom Forms). Attendee fields count tickets, buyer fields count orders. Text fields are never read here.', 'tickera-event-ticketing-system' ) . '</p>';
			if ( ! $rows ) {
				echo '<section class="tca-card">';
				self::empty_note( __( 'No answers in this period yet.', 'tickera-event-ticketing-system' ) );
				echo '</section>';
				return;
			}
			echo '<div class="tca-grid tca-grid-auto">';
			foreach ( $rows as $f ) {
				$sub = 'buyer' === $f['scope'] ? sprintf( /* translators: %s: orders */ _n( 'Buyer form, %s order answered', 'Buyer form, %s orders answered', $f['total'], 'tickera-event-ticketing-system' ), self::n( $f['total'] ) ) : sprintf( /* translators: %s: tickets */ _n( 'Attendee form, %s ticket answered', 'Attendee form, %s tickets answered', $f['total'], 'tickera-event-ticketing-system' ), self::n( $f['total'] ) );
				self::card( $f['label'], $sub );
				if ( 'number' === $f['type'] ) {
					$st = $f['stats'];
					echo '<div class="tca-pace-figs"><div><span>' . esc_html__( 'Average', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html( self::n( $st['avg'], 1 ) ) . '</b></div><div><span>' . esc_html__( 'Total', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html( self::n( $st['sum'] ) ) . '</b></div><div><span>' . esc_html__( 'Lowest', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html( self::n( $st['min'] ) ) . '</b></div><div><span>' . esc_html__( 'Highest', 'tickera-event-ticketing-system' ) . '</span><b>' . esc_html( self::n( $st['max'] ) ) . '</b></div></div>';
				} else {
					$bars = array();
					foreach ( $f['rows'] as $r ) {
						$bars[] = array( $r[0], $r[1], self::n( $r[2], 0 ) . '%', self::n( $r[1] ) );
					}
					self::hbars( $bars );
				}
				self::end();
			}
			echo '</div>';
		}

		/* ------------------------------------------------------------------ */
		/* Marketing                                                          */
		/* ------------------------------------------------------------------ */

		public static function marketing( $c ) {
			if ( ! TC_Analytics_Index::ready() ) {
				self::preparing();
				return;
			}
			$q      = $c['q'];
			$ov     = $q->overview();
			$labels = TC_Analytics_Source::channels();
			$rows   = $q->channels();
			$known  = 0;
			foreach ( $rows as $r ) {
				if ( '' !== $r['key'] ) {
					$known += $r['orders'];
				}
			}
			$note = TC_Analytics_Report::is_bridge()
				? __( 'From WooCommerce order attribution (and Tickera when that is turned off). Orders placed before the update show as "Not known".', 'tickera-event-ticketing-system' )
				: __( 'Recorded by Tickera at checkout: the last campaign or website the buyer came from in that visit. Orders placed before the update show as "Not known".', 'tickera-event-ticketing-system' );

			echo '<div class="tca-grid">';
			self::card( __( 'Where buyers come from', 'tickera-event-ticketing-system' ), $note, $rows ? self::csv_btn( 'tca-channels', $c['file'] . '-channels' ) : '' );
			if ( ! $rows ) {
				self::empty_note( __( 'No sales in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				$bars = array();
				$tab  = array();
				foreach ( $rows as $r ) {
					$name   = isset( $labels[ $r['key'] ] ) ? $labels[ $r['key'] ] : $r['key'];
					$bars[] = array( $name, $r['revenue'], self::n( $ov['revenue'] > 0 ? 100 * $r['revenue'] / $ov['revenue'] : 0, 0 ) . '%', self::m( $r['revenue'] ) );
					$tab[]  = array( $name, self::n( $r['orders'] ), self::n( $r['tickets'] ), self::n( $r['buyers'] ), array( esc_html( self::m( $r['revenue'] ) ), $r['revenue'] ), array( esc_html( self::m( $r['orders'] ? $r['revenue'] / $r['orders'] : 0 ) ), $r['orders'] ? $r['revenue'] / $r['orders'] : 0 ) );
				}
				self::hbars( $bars );
				echo '<details class="tca-more"><summary>' . esc_html__( 'Show as table', 'tickera-event-ticketing-system' ) . '</summary>';
				self::table( 'tca-channels', array( __( 'Channel', 'tickera-event-ticketing-system' ), '#' . __( 'Orders', 'tickera-event-ticketing-system' ), '#' . __( 'Tickets', 'tickera-event-ticketing-system' ), '#' . __( 'Buyers', 'tickera-event-ticketing-system' ), '#' . __( 'Revenue', 'tickera-event-ticketing-system' ), '#' . __( 'Per order', 'tickera-event-ticketing-system' ) ), $tab, array(), true );
				echo '</details>';
			}
			self::end();

			self::card( __( 'Devices', 'tickera-event-ticketing-system' ), __( 'Paid orders by the device they were placed on.', 'tickera-event-ticketing-system' ) );
			$dev   = $q->devices();
			$names = array(
				'mobile'  => __( 'Phone', 'tickera-event-ticketing-system' ),
				'tablet'  => __( 'Tablet', 'tickera-event-ticketing-system' ),
				'desktop' => __( 'Computer', 'tickera-event-ticketing-system' ),
				''        => __( 'Not known', 'tickera-event-ticketing-system' ),
			);
			$tot = array_sum( array_column( $dev, 'orders' ) );
			if ( ! $tot ) {
				self::empty_note( __( 'No sales in this period.', 'tickera-event-ticketing-system' ) );
			} else {
				$bars = array();
				foreach ( $dev as $r ) {
					$bars[] = array( isset( $names[ $r['key'] ] ) ? $names[ $r['key'] ] : $r['key'], $r['orders'], self::n( 100 * $r['orders'] / $tot, 0 ) . '%', self::n( $r['orders'] ) );
				}
				self::hbars( $bars );
			}
			self::end();
			echo '</div>';

			$src = $q->sources( 30 );
			self::card( __( 'Sources and campaigns', 'tickera-event-ticketing-system' ), __( 'Websites and utm campaigns behind paid orders. Add ?utm_source=...&utm_campaign=... to the links you share to see them here.', 'tickera-event-ticketing-system' ), $src ? self::csv_btn( 'tca-sources', $c['file'] . '-sources' ) : '' );
			if ( ! $src ) {
				self::empty_note( __( 'No known sources in this period yet.', 'tickera-event-ticketing-system' ) );
			} else {
				$out = array();
				foreach ( $src as $r ) {
					$out[] = array( '' !== $r['src'] ? $r['src'] : '-', isset( $labels[ $r['channel'] ] ) ? $labels[ $r['channel'] ] : $r['channel'], '' !== $r['medium'] ? $r['medium'] : '-', '' !== $r['campaign'] ? $r['campaign'] : '-', self::n( $r['orders'] ), self::n( $r['tickets'] ), array( esc_html( self::m( $r['revenue'] ) ), $r['revenue'] ) );
				}
				self::table( 'tca-sources', array( __( 'Source', 'tickera-event-ticketing-system' ), __( 'Channel', 'tickera-event-ticketing-system' ), __( 'Medium', 'tickera-event-ticketing-system' ), __( 'Campaign', 'tickera-event-ticketing-system' ), '#' . __( 'Orders', 'tickera-event-ticketing-system' ), '#' . __( 'Tickets', 'tickera-event-ticketing-system' ), '#' . __( 'Revenue', 'tickera-event-ticketing-system' ) ), $out, array(), true );
			}
			self::end();

			self::visits_card( $c );
		}

		protected static function visits_card( $c ) {
			$q = $c['q'];
			if ( ! TC_Analytics_Settings::get( 'track_views' ) ) {
				self::card( __( 'Event page visits', 'tickera-event-ticketing-system' ) );
				self::empty_note( __( 'Counting event page visits is turned off in Analytics > Settings.', 'tickera-event-ticketing-system' ) );
				self::end();
				return;
			}
			$since = TC_Analytics_Query::views_since();
			$sub   = $since ? sprintf( /* translators: %s: date */ __( 'Counted since %s: one visit per event per browser tab, without cookies. Your own visits as an editor are not counted.', 'tickera-event-ticketing-system' ), self::day( $since, true ) ) : __( 'Counting starts with the first visit after this update: one visit per event per browser tab, without cookies.', 'tickera-event-ticketing-system' );
			self::card( __( 'Event page visits and conversion', 'tickera-event-ticketing-system' ), $sub, '', 'tca-chart-card' );
			$series = $q->views_series();
			if ( ! $since || ! array_sum( array_column( $series, 1 ) ) ) {
				self::empty_note( __( 'No visits counted in this period yet.', 'tickera-event-ticketing-system' ) );
				self::end();
				return;
			}
			$lab = array();
			$tip = array();
			foreach ( $series as $r ) {
				$lab[] = self::day( $r[0] );
				$tip[] = self::day( $r[0], true );
			}
			self::chart(
				'visits',
				array(
					'type'   => 'line',
					'labels' => $lab,
					'tips'   => $tip,
					'series' => array(
						array(
							'name'  => __( 'Visits', 'tickera-event-ticketing-system' ),
							'n'     => array_map( 'intval', array_column( $series, 1 ) ),
							'style' => 'main',
						),
					),
					'metric' => 'n',
					'head'   => array( __( 'Date', 'tickera-event-ticketing-system' ) ),
				),
				200
			);
			// Conversion per event.
			$views = $q->views();
			$ev    = array();
			foreach ( $q->events() as $e ) {
				$ev[ $e['event'] ] = $e;
			}
			$out = array();
			foreach ( $views as $id => $v ) {
				$o     = isset( $ev[ $id ] ) ? $ev[ $id ]['orders'] : 0;
				$out[] = array( self::title_of( $id ), self::n( $v ), self::n( $o ), array( esc_html( self::n( $v ? 100 * $o / $v : 0, 1 ) . '%' ), $v ? $o / $v : 0 ), array( esc_html( self::m( $v && isset( $ev[ $id ] ) ? $ev[ $id ]['revenue'] / $v : 0 ) ), $v && isset( $ev[ $id ] ) ? $ev[ $id ]['revenue'] / $v : 0 ) );
			}
			usort(
				$out,
				function ( $a, $b ) {
					return $b[3][1] <=> $a[3][1];
				}
			);
			echo '<div class="tca-table-head">' . self::csv_btn( 'tca-conv', $c['file'] . '-conversion' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built escaped.
			self::table( 'tca-conv', array( __( 'Event', 'tickera-event-ticketing-system' ), '#' . __( 'Visits', 'tickera-event-ticketing-system' ), '#' . __( 'Orders', 'tickera-event-ticketing-system' ), '#' . __( 'Conversion', 'tickera-event-ticketing-system' ), '#' . __( 'Revenue per visit', 'tickera-event-ticketing-system' ) ), $out, array(), true );
			self::end();
		}

		/* ------------------------------------------------------------------ */
		/* Check-in                                                           */
		/* ------------------------------------------------------------------ */

		public static function checkin( $c ) {
			if ( ! TC_Analytics_Index::ready() ) {
				self::preparing();
				return;
			}
			$q  = $c['q'];
			$ci = $q->checkin_overview();
			$sc = $ci['scans'];
			echo '<div class="tca-kpis tca-kpis-5">';
			self::kpi( __( 'Checked in', 'tickera-event-ticketing-system' ), self::n( $ci['checked'] ), '', sprintf( /* translators: %s: percent */ __( '%s%% of paid tickets', 'tickera-event-ticketing-system' ), self::n( $ci['rate'], 1 ) ) );
			self::kpi( __( 'Not yet / no-show', 'tickera-event-ticketing-system' ), self::n( max( 0, $ci['paid'] - $ci['checked'] ) ), '', sprintf( /* translators: %s: tickets */ __( '%s for dates that are over', 'tickera-event-ticketing-system' ), self::n( $ci['no_show'] ) ) );
			self::kpi( __( 'Refused scans', 'tickera-event-ticketing-system' ), self::n( ( isset( $sc['fail_in'] ) ? $sc['fail_in'] : 0 ) + ( isset( $sc['fail_out'] ) ? $sc['fail_out'] : 0 ) ), '', __( 'Wrong date, already used, not paid...', 'tickera-event-ticketing-system' ) );
			self::kpi( __( 'Check-outs', 'tickera-event-ticketing-system' ), self::n( isset( $sc['pass_out'] ) ? $sc['pass_out'] : 0 ), '', __( 'When the app scans people out', 'tickera-event-ticketing-system' ) );
			self::kpi( __( 'Paid tickets', 'tickera-event-ticketing-system' ), self::n( $ci['paid'] ) );
			echo '</div>';
			echo '<p class="tca-note">' . esc_html__( 'Check-in figures cover every ticket of the selection, whatever the period.', 'tickera-event-ticketing-system' ) . '</p>';

			// Live door view.
			$live_args = array( 'event_id' => $c['event_id'], 'occurrence' => $c['occurrence'] );
			echo '<section class="tca-card tca-live" id="tca-live" data-nonce="' . esc_attr( wp_create_nonce( 'tc_analytics_live' ) ) . '" data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-args="' . esc_attr( wp_json_encode( $live_args ) ) . '">';
			echo '<header><h3>' . esc_html__( 'Live at the door', 'tickera-event-ticketing-system' ) . ' <span class="tca-live-dot" aria-hidden="true"></span></h3><button type="button" class="tca-btn" data-live-toggle aria-pressed="false">' . esc_html__( 'Start live view', 'tickera-event-ticketing-system' ) . '</button></header>';
			echo '<p class="tca-sub">' . esc_html__( 'Today\'s scans, refreshed every 15 seconds while live view is on. Keep it open on a screen at the entrance or in the office.', 'tickera-event-ticketing-system' ) . '</p>';
			echo '<div class="tca-live-body"></div></section>';

			$ar = $q->arrivals( 15 );
			self::card( __( 'Arrivals', 'tickera-event-ticketing-system' ), 'minutes' === $ar['unit'] && ! empty( $ar['day'] ) ? sprintf( /* translators: %s: date */ __( 'First check-in of every ticket, per 15 minutes, %s.', 'tickera-event-ticketing-system' ), self::day( $ar['day'], true ) ) : __( 'First check-in of every ticket, per day.', 'tickera-event-ticketing-system' ), '', 'tca-chart-card' );
			if ( ! $ar['rows'] ) {
				self::empty_note( __( 'No check-ins yet. They show up here as soon as the door starts scanning.', 'tickera-event-ticketing-system' ) );
			} else {
				$lab = array();
				foreach ( $ar['rows'] as $r ) {
					$lab[] = 'day' === $ar['unit'] ? self::day( $r[0] ) : $r[0];
				}
				$peak = max( array_column( $ar['rows'], 1 ) );
				self::chart(
					'arrivals',
					array(
						'type'   => 'bars',
						'labels' => $lab,
						'tips'   => $lab,
						'series' => array(
							array(
								'name'  => __( 'Check-ins', 'tickera-event-ticketing-system' ),
								'n'     => array_map( 'intval', array_column( $ar['rows'], 1 ) ),
								'style' => 'main',
							),
						),
						'metric' => 'n',
						'head'   => array( 'day' === $ar['unit'] ? __( 'Date', 'tickera-event-ticketing-system' ) : __( 'Time', 'tickera-event-ticketing-system' ) ),
					),
					220
				);
				if ( 'minutes' === $ar['unit'] ) {
					/* translators: %s: check-ins */
					echo '<p class="tca-note">' . esc_html( sprintf( __( 'Busiest 15 minutes: %s check-ins. Plan staff and gates for that rush.', 'tickera-event-ticketing-system' ), self::n( $peak ) ) ) . '</p>';
				}
			}
			self::end();

			echo '<div class="tca-grid">';
			$gates = $q->gates();
			self::card( __( 'Gates and devices', 'tickera-event-ticketing-system' ), __( 'Scans per check-in API key (each app or scanner uses one).', 'tickera-event-ticketing-system' ), $gates ? self::csv_btn( 'tca-gates', $c['file'] . '-gates' ) : '' );
			if ( ! $gates ) {
				self::empty_note( __( 'No scans yet.', 'tickera-event-ticketing-system' ) );
			} else {
				$out = array();
				foreach ( $gates as $g ) {
					$mins  = $g['last'] > $g['first'] ? ( $g['last'] - $g['first'] ) / 60 : 0;
					$out[] = array( self::gate_name( $g['key'] ), self::n( $g['pass'] ), self::n( $g['fail'] ), self::n( $g['out'] ), $mins >= 5 ? self::n( $g['pass'] / $mins, 1 ) : '-', $g['first'] ? gmdate( get_option( 'time_format' ), $g['first'] ) . ' - ' . gmdate( get_option( 'time_format' ), $g['last'] ) : '-' );
				}
				self::table( 'tca-gates', array( __( 'Gate', 'tickera-event-ticketing-system' ), '#' . __( 'Checked in', 'tickera-event-ticketing-system' ), '#' . __( 'Refused', 'tickera-event-ticketing-system' ), '#' . __( 'Out', 'tickera-event-ticketing-system' ), '#' . __( 'Per minute', 'tickera-event-ticketing-system' ), __( 'First - last scan', 'tickera-event-ticketing-system' ) ), $out );
			}
			self::end();

			$bt = $q->checkin_by_type();
			self::card( __( 'Check-in by ticket type', 'tickera-event-ticketing-system' ), __( 'Share of paid tickets that came in.', 'tickera-event-ticketing-system' ) );
			if ( ! $bt ) {
				self::empty_note( __( 'No paid tickets.', 'tickera-event-ticketing-system' ) );
			} else {
				$bars = array();
				foreach ( $bt as $type => $r ) {
					$bars[] = array( self::title_of( $type ) ?: '#' . $type, $r['rate'], self::n( $r['rate'], 0 ) . '%', sprintf( /* translators: 1: checked in, 2: paid */ __( '%1$s of %2$s', 'tickera-event-ticketing-system' ), self::n( $r['checked'] ), self::n( $r['paid'] ) ) );
				}
				self::hbars( $bars );
			}
			self::end();
			echo '</div>';

			if ( $c['event_id'] ) {
				self::no_show_card( $c );
			}
		}

		/** Name of a check-in API key. */
		public static function gate_name( $key ) {
			if ( ! $key ) {
				return __( 'WordPress admin', 'tickera-event-ticketing-system' );
			}
			$name = (string) get_post_meta( $key, 'api_key_name', true );
			return '' !== $name ? $name : sprintf( /* translators: %s: ID */ __( 'API key #%s', 'tickera-event-ticketing-system' ), $key );
		}

		protected static function no_show_card( $c ) {
			$ids = $c['q']->no_show_tickets( 500 );
			self::card( __( 'Not checked in', 'tickera-event-ticketing-system' ), __( 'Paid tickets of this selection that never came in (newest first, up to 500).', 'tickera-event-ticketing-system' ), $ids ? self::csv_btn( 'tca-noshow', $c['file'] . '-not-checked-in' ) : '' );
			if ( ! $ids ) {
				self::empty_note( __( 'Everyone came in.', 'tickera-event-ticketing-system' ) );
				self::end();
				return;
			}
			_prime_post_caches( $ids, false, true );
			$out = array();
			foreach ( $ids as $id ) {
				$name  = trim( get_post_meta( $id, 'first_name', true ) . ' ' . get_post_meta( $id, 'last_name', true ) );
				$out[] = array( (string) get_post_meta( $id, 'ticket_code', true ), '' !== $name ? $name : '-', self::title_of( (int) get_post_meta( $id, 'ticket_type_id', true ) ), array( '<a href="' . esc_url( get_edit_post_link( $id, 'raw' ) ?: '#' ) . '">' . esc_html__( 'Open', 'tickera-event-ticketing-system' ) . '</a>' ) );
			}
			echo '<details class="tca-more"><summary>' . esc_html( sprintf( /* translators: %s: tickets */ _n( 'Show %s ticket', 'Show %s tickets', count( $ids ), 'tickera-event-ticketing-system' ), self::n( count( $ids ) ) ) ) . '</summary>';
			self::table( 'tca-noshow', array( __( 'Ticket code', 'tickera-event-ticketing-system' ), __( 'Attendee', 'tickera-event-ticketing-system' ), __( 'Ticket type', 'tickera-event-ticketing-system' ), '' ), $out );
			echo '</details>';
			self::end();
		}

		/** Live view data (AJAX). */
		public static function ajax_live() {
			check_ajax_referer( 'tc_analytics_live', 'nonce' );
			if ( ! current_user_can( TC_Analytics_Page::CAP ) && ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( null, 403 );
			}
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
			$q = new TC_Analytics_Query(
				array(
					'event_id'   => isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0,
					'occurrence' => isset( $_POST['occurrence'] ) ? sanitize_text_field( wp_unslash( $_POST['occurrence'] ) ) : '',
				)
			);
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			$l      = $q->live();
			$gates  = array();
			$names  = array();
			foreach ( $l['gates'] as $g ) {
				$names[ $g['key'] ] = self::gate_name( $g['key'] );
				$gates[]            = array( $names[ $g['key'] ], $g['pass'], $g['fail'], $g['recent'], $g['last'] ? gmdate( get_option( 'time_format' ), $g['last'] ) : '' );
			}
			$recent = array();
			foreach ( $l['recent'] as $r ) {
				$tid      = (int) $r['ticket_id'];
				$recent[] = array(
					gmdate( 'H:i:s', (int) $r['scanned'] ),
					isset( $names[ (int) $r['api_key_id'] ] ) ? $names[ (int) $r['api_key_id'] ] : self::gate_name( (int) $r['api_key_id'] ),
					'Pass' === $r['status'] ? ( 'out' === $r['direction'] ? 'out' : 'in' ) : 'fail',
					self::title_of( (int) get_post_meta( $tid, 'ticket_type_id', true ) ),
					(string) get_post_meta( $tid, 'ticket_code', true ),
				);
			}
			$per = array();
			foreach ( $l['per5'] as $p ) {
				$per[] = array( gmdate( 'H:i', $p[0] ), $p[1] );
			}
			wp_send_json_success(
				array(
					'time'   => gmdate( get_option( 'time_format' ), $l['now'] ),
					'today'  => $l['today'],
					'fails'  => $l['fails'],
					'inside' => $l['inside'],
					'last15' => $l['last15'],
					'per5'   => $per,
					'gates'  => $gates,
					'recent' => $recent,
				)
			);
		}

		/* ------------------------------------------------------------------ */
		/* Events                                                             */
		/* ------------------------------------------------------------------ */

		public static function events( $c ) {
			if ( ! TC_Analytics_Index::ready() ) {
				self::preparing();
				return;
			}
			self::events_table( $c, 0 );
		}

		/**
		 * Every event with sales in the period, side by side.
		 *
		 * @param array $c     Context.
		 * @param int   $limit 0 = all.
		 */
		protected static function events_table( $c, $limit ) {
			$q     = $c['q'];
			$rows  = $q->events();
			$views = TC_Analytics_Settings::get( 'track_views' ) ? $q->views() : array();
			$title = $limit ? __( 'Top events', 'tickera-event-ticketing-system' ) : __( 'Events side by side', 'tickera-event-ticketing-system' );
			$more  = $limit && count( $rows ) > $limit ? '<a class="tca-btn" href="' . esc_url( TC_Analytics_Page::tab_url( $c, 'events' ) ) . '">' . esc_html__( 'All events', 'tickera-event-ticketing-system' ) . '</a>' : '';
			self::card( $title, __( 'Sales in the period. Click a column to sort, an event for its own report.', 'tickera-event-ticketing-system' ), $more . ( $rows ? self::csv_btn( 'tca-events', $c['file'] . '-events' ) : '' ) );
			if ( ! $rows ) {
				self::empty_note( __( 'No sales in this period.', 'tickera-event-ticketing-system' ) );
				self::end();
				return;
			}
			if ( $limit ) {
				$rows = array_slice( $rows, 0, $limit );
			}
			$out = array();
			foreach ( $rows as $r ) {
				$start = (string) get_post_meta( $r['event'], 'event_date_time', true );
				$url   = TC_Analytics_Page::tab_url( array_merge( $c, array( 'event_id' => $r['event'], 'occurrence' => '' ) ), 'overview' );
				$v     = isset( $views[ $r['event'] ] ) ? $views[ $r['event'] ] : 0;
				$rep   = new TC_Analytics_Report( $r['event'] );
				$sum   = ( class_exists( 'TC_Recurring_Event' ) && \TC_Recurring_Event::is_recurring( $r['event'] ) ) ? null : $rep->summary();
				$fill  = ( $sum && null !== $sum['capacity'] && $sum['capacity'] > 0 ) ? 100 * $sum['sold'] / $sum['capacity'] : null;
				$row   = array(
					array( '<a href="' . esc_url( $url ) . '">' . esc_html( self::title_of( $r['event'] ) ) . '</a>', self::title_of( $r['event'] ) ),
					array( esc_html( $start ? date_i18n( get_option( 'date_format' ), strtotime( $start ) ) : '-' ), $start ),
					array( esc_html( self::n( $r['sold'] ) ), $r['sold'] ),
					array( esc_html( self::m( $r['revenue'] ) ), $r['revenue'] ),
					array( esc_html( self::n( $r['orders'] ) ), $r['orders'] ),
					array( esc_html( null === $fill ? '-' : self::n( $fill, 0 ) . '%' ), null === $fill ? -1 : $fill ),
					array( esc_html( self::n( $r['rate'], 0 ) . '%' ), $r['rate'] ),
					array( esc_html( self::n( $r['refunded'] ) ), $r['refunded'] ),
				);
				if ( $views ) {
					$row[] = array( esc_html( $v ? self::n( $v ) : '-' ), $v );
					$row[] = array( esc_html( $v ? self::n( 100 * $r['orders'] / $v, 1 ) . '%' : '-' ), $v ? $r['orders'] / $v : -1 );
				}
				$out[] = $row;
			}
			$head = array( __( 'Event', 'tickera-event-ticketing-system' ), __( 'Starts', 'tickera-event-ticketing-system' ), '#' . __( 'Sold', 'tickera-event-ticketing-system' ), '#' . __( 'Revenue', 'tickera-event-ticketing-system' ), '#' . __( 'Orders', 'tickera-event-ticketing-system' ), '#' . __( 'Full', 'tickera-event-ticketing-system' ), '#' . __( 'Checked in', 'tickera-event-ticketing-system' ), '#' . __( 'Refunded', 'tickera-event-ticketing-system' ) );
			if ( $views ) {
				$head[] = '#' . __( 'Visits', 'tickera-event-ticketing-system' );
				$head[] = '#' . __( 'Conversion', 'tickera-event-ticketing-system' );
			}
			self::table( 'tca-events', $head, $out, array(), true );
			self::end();
		}

		/* ------------------------------------------------------------------ */
		/* Settings                                                           */
		/* ------------------------------------------------------------------ */

		public static function settings( $c ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				echo '<section class="tca-card"><p>' . esc_html__( 'Only site administrators can change Analytics settings.', 'tickera-event-ticketing-system' ) . '</p></section>';
				return;
			}
			$s = TC_Analytics_Settings::all();
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Notices after a redirect.
			if ( isset( $_GET['saved'] ) ) {
				echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Settings saved.', 'tickera-event-ticketing-system' ) . '</p></div>';
			}
			if ( isset( $_GET['test'] ) ) {
				$ok = 'sent' === sanitize_key( wp_unslash( $_GET['test'] ) );
				echo '<div class="notice ' . ( $ok ? 'notice-success' : 'notice-error' ) . ' inline"><p>' . esc_html( $ok ? __( 'Test report sent.', 'tickera-event-ticketing-system' ) : __( 'The e-mail could not be sent. Check the e-mail setup of the site.', 'tickera-event-ticketing-system' ) ) . '</p></div>';
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			$check = function ( $key, $label, $help = '' ) use ( $s ) {
				echo '<label class="tca-check"><input type="checkbox" name="' . esc_attr( $key ) . '" value="1"' . checked( ! empty( $s[ $key ] ), true, false ) . '> <span><b>' . esc_html( $label ) . '</b>' . ( $help ? '<small>' . esc_html( $help ) . '</small>' : '' ) . '</span></label>';
			};
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tca-settings">';
			wp_nonce_field( 'tc_analytics_settings' );
			echo '<input type="hidden" name="action" value="tc_analytics_settings">';

			self::card( __( 'Tracking', 'tickera-event-ticketing-system' ), __( 'Neither stores personal data: no IP address, no user account, no tracking across sites. If your privacy policy lists cookies, add tc_src (a session cookie that ends when the browser closes).', 'tickera-event-ticketing-system' ) );
			$check( 'track_views', __( 'Count event page visits', 'tickera-event-ticketing-system' ), __( 'One visit per event per browser tab, sent after the page is shown. Gives visits and conversion per event.', 'tickera-event-ticketing-system' ) );
			$check( 'track_source', __( 'Record where buyers come from', 'tickera-event-ticketing-system' ), TC_Analytics_Report::is_bridge() ? __( 'WooCommerce order attribution is used when it is on. When it is off, Tickera keeps the last campaign or website of the visit in a session cookie (tc_src) and saves it on the order.', 'tickera-event-ticketing-system' ) : __( 'Keeps the last campaign or website of the visit in a session cookie (tc_src) and saves it on the order.', 'tickera-event-ticketing-system' ) );
			self::end();

			self::card( __( 'Alerts by e-mail', 'tickera-event-ticketing-system' ), __( 'Checked every morning. Each alert is sent once (low, sold out) or at most once a week (stalled sales, failing payments). They are always listed in Insights on the Overview tab.', 'tickera-event-ticketing-system' ) );
			$check( 'alerts', __( 'Send alerts', 'tickera-event-ticketing-system' ) );
			echo '<div class="tca-sub-settings">';
			$check( 'alert_stalled', __( 'Sales have stopped', 'tickera-event-ticketing-system' ) );
			echo '<label class="tca-num"><span>' . esc_html__( 'Days without a sale', 'tickera-event-ticketing-system' ) . '</span><input type="number" min="1" max="60" name="stall_days" value="' . esc_attr( $s['stall_days'] ) . '"></label>';
			$check( 'alert_low', __( 'Few tickets left', 'tickera-event-ticketing-system' ) );
			echo '<label class="tca-num"><span>' . esc_html__( 'When this share is left (%)', 'tickera-event-ticketing-system' ) . '</span><input type="number" min="1" max="90" name="low_pct" value="' . esc_attr( $s['low_pct'] ) . '"></label>';
			$check( 'alert_soldout', __( 'Sold out', 'tickera-event-ticketing-system' ) );
			$check( 'alert_gateway', __( 'A payment method keeps failing', 'tickera-event-ticketing-system' ) );
			echo '</div>';
			self::end();

			self::card( __( 'Weekly report', 'tickera-event-ticketing-system' ), __( 'A short summary of the past week: revenue, tickets, top events and insights.', 'tickera-event-ticketing-system' ) );
			$check( 'report_weekly', __( 'Send the weekly report', 'tickera-event-ticketing-system' ) );
			global $wp_locale;
			echo '<label class="tca-num"><span>' . esc_html__( 'Day', 'tickera-event-ticketing-system' ) . '</span><select name="report_day">';
			for ( $d = 0; $d < 7; $d++ ) {
				echo '<option value="' . (int) $d . '"' . selected( (int) $s['report_day'], $d, false ) . '>' . esc_html( $wp_locale->get_weekday( $d ) ) . '</option>';
			}
			echo '</select></label>';
			self::end();

			self::card( __( 'Recipients', 'tickera-event-ticketing-system' ), __( 'E-mail addresses for alerts and reports, separated by commas.', 'tickera-event-ticketing-system' ) );
			echo '<input type="text" class="tca-wide" name="recipients" value="' . esc_attr( $s['recipients'] ) . '" placeholder="' . esc_attr( get_option( 'admin_email' ) ) . '">';
			self::end();

			echo '<p class="tca-actions"><button type="submit" class="button button-primary">' . esc_html__( 'Save settings', 'tickera-event-ticketing-system' ) . '</button> ';
			echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tc_analytics_test_report' ), 'tc_analytics_test_report' ) ) . '">' . esc_html__( 'Send a test report now', 'tickera-event-ticketing-system' ) . '</a></p>';
			echo '</form>';
		}
	}
}
