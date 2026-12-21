<?php
/**
 * "Ticketing Store at a Glance" (2026): the last N days at a glance, from the
 * Analytics index, the same in standalone Tickera and with Bridge for
 * WooCommerce. Used once the index is filled; before that the classic widget
 * is shown.
 *
 * @package Tickera
 */

namespace Tickera\Addons;

use Tickera\TC_Analytics_Index;
use Tickera\TC_Analytics_Page;
use Tickera\TC_Analytics_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\Addons\TC_Stats_Dashboard_Widget_2026' ) ) {

	class TC_Stats_Dashboard_Widget_2026 {

		/** Whether the 2026 widget can be shown (Analytics index ready). */
		public static function available() {
			return class_exists( '\Tickera\TC_Analytics_Index' ) && class_exists( '\Tickera\TC_Analytics_Query' ) && class_exists( '\Tickera\TC_Analytics_Page' ) && TC_Analytics_Index::ready();
		}

		protected static function money( $amount ) {
			return TC_Analytics_Page::money( $amount );
		}

		/**
		 * Change against the previous period, as a short label and a direction.
		 *
		 * @return array [ label, up|down|flat ]
		 */
		protected static function delta( $now, $before ) {
			if ( $before <= 0 ) {
				return $now > 0 ? array( __( 'new', 'tickera-event-ticketing-system' ), 'up' ) : array( '', 'flat' );
			}
			$pct = round( 100 * ( $now - $before ) / $before );
			if ( 0.0 === (float) $pct ) {
				return array( '0%', 'flat' );
			}
			return array( ( $pct > 0 ? '+' : '' ) . number_format_i18n( $pct ) . '%', $pct > 0 ? 'up' : 'down' );
		}

		/**
		 * The next dates on sale: up to $limit events (recurring ones with their next date).
		 *
		 * @return array List of [ event_id, start "Y-m-d H:i:s", occurrence key ('' for a single event) ].
		 */
		protected static function next_up( $limit = 3 ) {
			$now  = current_time( 'mysql' );
			$list = array();
			$ids  = get_posts(
				array(
					'post_type'      => 'tc_events',
					'post_status'    => 'publish',
					'posts_per_page' => 20,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Upcoming events.
					'meta_key'       => 'event_date_time',
					'orderby'        => 'meta_value',
					'order'          => 'ASC',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Upcoming events.
					'meta_query'     => array(
						array(
							'key'     => 'event_date_time',
							'value'   => $now,
							'compare' => '>=',
							'type'    => 'DATETIME',
						),
					),
				)
			);
			$recurring = class_exists( '\TC_Recurring_Event' ) && class_exists( '\TC_Recurring_Occurrences' );
			foreach ( $ids as $id ) {
				if ( $recurring && \TC_Recurring_Event::is_recurring( $id ) ) {
					continue;
				}
				$list[] = array( (int) $id, (string) get_post_meta( $id, 'event_date_time', true ), '' );
			}
			if ( $recurring ) {
				$rec = get_posts(
					array(
						'post_type'      => 'tc_events',
						'post_status'    => 'publish',
						'posts_per_page' => 50,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Recurring events.
						'meta_query'     => array(
							array(
								'key'   => '_tc_recurring',
								'value' => '1',
							),
						),
					)
				);
				foreach ( $rec as $id ) {
					if ( ! \TC_Recurring_Event::is_recurring( $id ) ) {
						continue;
					}
					$next = \TC_Recurring_Occurrences::get_upcoming_occurrences( $id, 1 );
					if ( $next ) {
						$list[] = array( (int) $id, (string) $next[0]->start_datetime, (string) $next[0]->start_datetime );
					}
				}
			}
			usort(
				$list,
				function ( $a, $b ) {
					return strcmp( $a[1], $b[1] );
				}
			);
			return array_slice( $list, 0, $limit );
		}

		public static function render( $days ) {
			$days  = max( 1, (int) $days );
			$today = wp_date( 'Y-m-d' );
			$from  = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
			$q     = new TC_Analytics_Query( array( 'from' => $from, 'to' => $today ) );
			$now   = $q->overview();
			$prev  = $q->previous();
			$was   = $prev ? $prev->overview() : null;
			$day   = ( new TC_Analytics_Query( array( 'from' => $today, 'to' => $today ) ) )->overview();
			$daily = $q->sales_series( 'day' );
			$max   = 1;
			foreach ( $daily as $r ) {
				$max = max( $max, (int) $r[1] );
			}
			$base = admin_url( 'edit.php?post_type=tc_events&page=tc_analytics' );
			$d    = 'tickera-event-ticketing-system';
			$kpis = array(
				array(
					'label' => __( 'Revenue', $d ),
					'value' => self::money( $now['revenue'] ),
					'delta' => $was ? self::delta( $now['revenue'], $was['revenue'] ) : array( '', 'flat' ),
				),
				array(
					'label' => __( 'Tickets sold', $d ),
					'value' => number_format_i18n( $now['tickets'] ),
					'delta' => $was ? self::delta( $now['tickets'], $was['tickets'] ) : array( '', 'flat' ),
				),
				array(
					'label' => __( 'Orders', $d ),
					'value' => number_format_i18n( $now['orders'] ),
					'delta' => $was ? self::delta( $now['orders'], $was['orders'] ) : array( '', 'flat' ),
				),
				array(
					'label' => __( 'Today', $d ),
					'value' => self::money( $day['revenue'] ),
					/* translators: %s: tickets sold today */
					'note'  => sprintf( _n( '%s ticket', '%s tickets', $day['tickets'], $d ), number_format_i18n( $day['tickets'] ) ),
				),
			);
			?>
			<div class="tcdw">
				<div class="tcdw-head">
					<span>
						<?php
						/* translators: %d: number of days */
						echo esc_html( sprintf( _n( 'Last %d day', 'Last %d days', $days, $d ), $days ) );
						?>
					</span>
					<a href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Open Analytics', $d ); ?> &rarr;</a>
				</div>

				<div class="tcdw-kpis">
					<?php foreach ( $kpis as $k ) : ?>
						<div class="tcdw-kpi">
							<span><?php echo esc_html( $k['label'] ); ?></span>
							<b><?php echo esc_html( $k['value'] ); ?></b>
							<?php if ( ! empty( $k['delta'][0] ) ) : ?>
								<em class="is-<?php echo esc_attr( $k['delta'][1] ); ?>" title="<?php esc_attr_e( 'Compared with the period before', $d ); ?>"><?php echo esc_html( $k['delta'][0] ); ?></em>
							<?php elseif ( ! empty( $k['note'] ) ) : ?>
								<em class="is-flat"><?php echo esc_html( $k['note'] ); ?></em>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="tcdw-spark" role="img" aria-label="<?php esc_attr_e( 'Tickets sold per day', $d ); ?>">
					<?php
					$n = count( $daily );
					foreach ( $daily as $i => $r ) :
						$h = $r[1] ? max( 6, round( 100 * $r[1] / $max ) ) : 0;
						/* translators: 1: date, 2: tickets */
						$tip = sprintf( __( '%1$s: %2$s tickets', $d ), wp_date( get_option( 'date_format' ), strtotime( $r[0] . ' 12:00:00' ) ), number_format_i18n( $r[1] ) );
						?>
						<i style="height: <?php echo esc_attr( $h ); ?>%" title="<?php echo esc_attr( $tip ); ?>"<?php echo $i === $n - 1 ? ' class="is-today"' : ''; ?>></i>
					<?php endforeach; ?>
				</div>

				<div class="tcdw-meta">
					<?php
					/* translators: %s: number of tickets in unpaid orders */
					echo esc_html( sprintf( _n( '%s ticket waiting for payment', '%s tickets waiting for payment', $now['pending'], $d ), number_format_i18n( $now['pending'] ) ) );
					if ( $now['refunded'] ) {
						echo ' &middot; ';
						/* translators: %s: refunded tickets */
						echo esc_html( sprintf( _n( '%s refunded', '%s refunded', $now['refunded'], $d ), number_format_i18n( $now['refunded'] ) ) );
					}
					?>
				</div>

				<?php $next = self::next_up( 3 ); ?>
				<?php if ( $next ) : ?>
					<div class="tcdw-next">
						<h4><?php esc_html_e( 'Next up', $d ); ?></h4>
						<ul>
							<?php
							foreach ( $next as $row ) :
								list( $event_id, $start, $occ ) = $row;
								$sold                            = ( new TC_Analytics_Query( array( 'event_id' => $event_id, 'occurrence' => $occ ) ) )->overview();
								$link                            = add_query_arg( array_filter( array( 'event_id' => $event_id, 'occurrence' => $occ ) ), $base );
								?>
								<li>
									<a href="<?php echo esc_url( $link ); ?>">
										<b><?php echo esc_html( html_entity_decode( get_the_title( $event_id ), ENT_QUOTES, get_bloginfo( 'charset' ) ) ); ?></b>
										<span><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $start . ' UTC' ), new \DateTimeZone( 'UTC' ) ) ); ?></span>
									</a>
									<em>
										<?php
										/* translators: %s: tickets sold */
										echo esc_html( sprintf( _n( '%s sold', '%s sold', $sold['tickets'], $d ), number_format_i18n( $sold['tickets'] ) ) );
										?>
									</em>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
			<?php
		}
	}
}
