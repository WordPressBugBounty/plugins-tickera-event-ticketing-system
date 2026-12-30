<?php
/**
 * Tickera > Analytics: the screen (filters, period, tabs). The tabs themselves are in
 * class-tc-analytics-screens.php.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Page' ) ) {

	/**
	 * The screen.
	 */
	class TC_Analytics_Page {

		/** Menu slug. */
		const SLUG = 'tc_analytics';

		/** Who can open it: the people who can see orders (revenue is shown). */
		const CAP = 'manage_orders_cap';

		/**
		 * Register hooks.
		 *
		 * @return void
		 */
		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'menu' ), 98 );
			add_action( 'wp_ajax_tc_analytics_fill', array( __CLASS__, 'ajax_fill' ) );
			add_action( 'wp_ajax_tc_analytics_live', array( '\\Tickera\\TC_Analytics_Screens', 'ajax_live' ) );
			add_action( 'admin_post_tc_analytics_rebuild', array( __CLASS__, 'rebuild' ) );
			add_filter( 'tickera_admin_2026_page_head', array( __CLASS__, 'page_head' ) );
			add_filter( 'tickera_admin_2026_standalone_pages', array( __CLASS__, 'standalone' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		}

		/**
		 * Tickera > Analytics, right after Attendees & Tickets.
		 *
		 * @return void
		 */
		public static function menu() {
			global $submenu;
			$parent = 'edit.php?post_type=tc_events';
			$cap    = current_user_can( self::CAP ) ? self::CAP : 'manage_options';
			add_submenu_page( $parent, __( 'Analytics', 'tickera-event-ticketing-system' ), __( 'Analytics', 'tickera-event-ticketing-system' ), $cap, self::SLUG, array( __CLASS__, 'render' ) );
			if ( empty( $submenu[ $parent ] ) || ! is_array( $submenu[ $parent ] ) ) {
				return;
			}
			$items = array_values( $submenu[ $parent ] );
			$mine  = null;
			foreach ( $items as $i => $item ) {
				if ( isset( $item[2] ) && self::SLUG === $item[2] ) {
					$mine = $item;
					unset( $items[ $i ] );
				}
			}
			if ( ! $mine ) {
				return;
			}
			$items = array_values( $items );
			$at    = count( $items );
			foreach ( $items as $i => $item ) {
				if ( isset( $item[2] ) && 'edit.php?post_type=tc_tickets_instances' === $item[2] ) {
					$at = $i + 1;
					break;
				}
			}
			array_splice( $items, $at, 0, array( $mine ) );
			$submenu[ $parent ] = $items; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Places the item after Attendees & Tickets.
		}

		/**
		 * One batch of the first fill, while an admin has Analytics open.
		 *
		 * @return void
		 */
		public static function ajax_fill() {
			check_ajax_referer( 'tc_analytics_fill', 'nonce' );
			if ( ! current_user_can( self::CAP ) && ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( null, 403 );
			}
			$start = microtime( true );
			do {
				$p = TC_Analytics_Index::fill_batch();
			} while ( ! $p['done'] && microtime( true ) - $start < 4 );
			wp_send_json_success( $p );
		}

		/**
		 * "Rebuild data": index every ticket again.
		 *
		 * @return void
		 */
		public static function rebuild() {
			check_admin_referer( 'tc_analytics_rebuild' );
			if ( ! current_user_can( self::CAP ) && ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'tickera-event-ticketing-system' ), 403 );
			}
			TC_Analytics_Index::install();
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked above.
			$back = array(
				'event_id'   => isset( $_GET['event_id'] ) ? absint( $_GET['event_id'] ) : 0,
				'occurrence' => isset( $_GET['occurrence'] ) ? sanitize_text_field( wp_unslash( $_GET['occurrence'] ) ) : '',
			);
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::url( array_filter( $back ) ) );
			exit;
		}

		/**
		 * Progress of the first fill, and the "Rebuild data" button.
		 *
		 * @return void
		 */
		protected static function data_bar( $c = array() ) {
			$p = TC_Analytics_Index::progress();
			if ( ! $p['done'] ) {
				// The overview reads the newest tickets only while the fill runs: say so, not that
				// the numbers are already complete.
				$limited = ! empty( $c['report'] ) && isset( $c['tab'] ) && 'overview' === $c['tab'] && $c['report']->live_limited();
				?>
				<div class="tca-card tca-fill" id="tca-fill" data-nonce="<?php echo esc_attr( wp_create_nonce( 'tc_analytics_fill' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
					<div>
						<b><?php esc_html_e( 'Preparing your data', 'tickera-event-ticketing-system' ); ?> <span class="tca-fill-pct"><?php echo esc_html( $p['percent'] ); ?>%</span></b>
						<span class="tca-fill-text" data-done="<?php esc_attr_e( 'Done: every ticket is read. From now on new sales and check-ins are added as they happen.', 'tickera-event-ticketing-system' ); ?>">
							<?php
							/* translators: 1: tickets read, 2: all tickets */
							$tpl = $limited
								? __( 'Reading every ticket sold so far, once (%1$s of %2$s). Until this is done the numbers below cover the newest tickets only.', 'tickera-event-ticketing-system' )
								: __( 'Reading every ticket sold so far, once (%1$s of %2$s). The numbers below are already complete, the screen just gets faster when this is done.', 'tickera-event-ticketing-system' );
							echo esc_html( sprintf( $tpl, number_format_i18n( $p['indexed'] ), number_format_i18n( $p['total'] ) ) );
							?>
						</span>
						<template class="tca-fill-tpl"><?php echo esc_html( $tpl ); ?></template>
					</div>
					<div class="tca-fill-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $p['percent'] ); ?>"><i style="width: <?php echo esc_attr( $p['percent'] ); ?>%"></i></div>
				</div>
				<?php
			}
		}

		/**
		 * The "Rebuild data" link at the bottom of the screen.
		 *
		 * @return void
		 */
		protected static function rebuild_link( $event_id = 0, $occurrence = '' ) {
			$url = wp_nonce_url( add_query_arg( array_filter( array( 'action' => 'tc_analytics_rebuild', 'event_id' => $event_id, 'occurrence' => $occurrence ) ), admin_url( 'admin-post.php' ) ), 'tc_analytics_rebuild' );
			?>
			<p class="tca-rebuild">
				<?php esc_html_e( 'Numbers look off after a database import or a manual change?', 'tickera-event-ticketing-system' ); ?>
				<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Rebuild data', 'tickera-event-ticketing-system' ); ?></a>
			</p>
			<?php
		}

		/**
		 * 2026 page header.
		 *
		 * @param array $heads Heads by screen ID.
		 * @return array
		 */
		public static function page_head( $heads ) {
			$heads[ 'tc_events_page_' . self::SLUG ] = array(
				'eyebrow' => __( 'Tickera', 'tickera-event-ticketing-system' ),
				'title'   => __( 'Ticket', 'tickera-event-ticketing-system' ),
				'em'      => _x( 'analytics', 'page title, second word in italics', 'tickera-event-ticketing-system' ),
				'desc'    => __( 'Sales, buyers, marketing and check-ins, per event and per date, with insights and forecasts.', 'tickera-event-ticketing-system' ),
			);
			return $heads;
		}

		/**
		 * The screen uses the 2026 styles.
		 *
		 * @param array $pages Page slugs.
		 * @return array
		 */
		public static function standalone( $pages ) {
			$pages[] = self::SLUG;
			return $pages;
		}

		/**
		 * Whether the current screen is this page.
		 *
		 * @return bool
		 */
		protected static function is_page() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which assets load.
			return is_admin() && isset( $_GET['page'] ) && self::SLUG === sanitize_key( wp_unslash( $_GET['page'] ) );
		}

		/**
		 * CSS and JS.
		 *
		 * @return void
		 */
		public static function assets() {
			if ( ! self::is_page() ) {
				return;
			}
			$dir = __DIR__ . '/assets/';
			$url = plugins_url( 'assets/', __FILE__ );
			wp_enqueue_style( 'tc-analytics-2026', $url . 'analytics-2026.css', array(), (string) filemtime( $dir . 'analytics-2026.css' ) );
			wp_enqueue_script( 'tc-analytics-2026', $url . 'analytics-2026.js', array(), (string) filemtime( $dir . 'analytics-2026.js' ), true );
		}

		/* ------------------------------------------------------------------ */
		/* Helpers                                                            */
		/* ------------------------------------------------------------------ */

		/**
		 * Money as the shop shows it.
		 *
		 * @param float $amount Amount.
		 * @return string Plain text.
		 */
		public static function money( $amount ) {
			if ( TC_Analytics_Report::is_bridge() && function_exists( 'wc_price' ) ) {
				return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
			}
			// Plain apply_filters(), as Tickera itself does: tickera_apply_filters() would also run the
			// old "tc_" alias of the same formatter and format the amount twice (1.234,50 -> 1,23).
			$out = has_filter( 'tickera_cart_currency_and_format' ) ? apply_filters( 'tickera_cart_currency_and_format', round( (float) $amount, 2 ) ) : number_format_i18n( $amount, 2 );
			return html_entity_decode( wp_strip_all_tags( (string) $out ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		}

		/**
		 * Events for the picker: upcoming first, then past; newest edits are not a factor.
		 *
		 * @return array id => title.
		 */
		protected static function events() {
			$ids = get_posts(
				array(
					'post_type'      => 'tc_events',
					'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'orderby'        => 'title',
					'order'          => 'ASC',
					'no_found_rows'  => true,
				)
			);
			$out = array();
			foreach ( $ids as $id ) {
				$out[ (int) $id ] = html_entity_decode( get_the_title( $id ), ENT_QUOTES, get_bloginfo( 'charset' ) );
			}
			return $out;
		}

		/**
		 * Dates for the date picker of a recurring event: dates that have tickets and the next upcoming ones.
		 *
		 * @param int $event_id Event ID.
		 * @return array start => label.
		 */
		protected static function dates( $event_id ) {
			global $wpdb;
			$out = array();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Distinct dates that have tickets.
			$sold = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT occ.meta_value FROM {$wpdb->postmeta} occ INNER JOIN {$wpdb->postmeta} ev ON ev.post_id = occ.post_id AND ev.meta_key = 'event_id' AND ev.meta_value = %s WHERE occ.meta_key = 'tc_occurrence_start'", (string) (int) $event_id ) );
			foreach ( (array) $sold as $start ) {
				$out[ (string) $start ] = true;
			}
			foreach ( \TC_Recurring_Occurrences::get_upcoming_occurrences( $event_id, 30 ) as $occ ) {
				$out[ $occ->start_datetime ] = true;
			}
			ksort( $out );
			foreach ( array_keys( $out ) as $start ) {
				$out[ $start ] = \TC_Recurring_Event::format_start( $start );
			}
			return $out;
		}

		/**
		 * Link to this page with some arguments.
		 *
		 * @param array $args Query arguments.
		 * @return string
		 */
		protected static function url( $args = array() ) {
			return add_query_arg( array_merge( array( 'post_type' => 'tc_events', 'page' => self::SLUG ), $args ), admin_url( 'edit.php' ) );
		}

		/**
		 * A "Y-m-d" from the request, or the default.
		 *
		 * @param string $key     Request key.
		 * @param string $default Default.
		 * @return string
		 */
		protected static function day_param( $key, $default ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filter.
			$v = isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : $default;
		}

		/* ------------------------------------------------------------------ */
		/* Screen                                                             */
		/* ------------------------------------------------------------------ */

		/** Tabs. */
		public static function tabs() {
			$tabs = array(
				'overview'  => __( 'Overview', 'tickera-event-ticketing-system' ),
				'sales'     => __( 'Sales', 'tickera-event-ticketing-system' ),
				'audience'  => __( 'Audience', 'tickera-event-ticketing-system' ),
				'marketing' => __( 'Marketing', 'tickera-event-ticketing-system' ),
				'checkin'   => __( 'Check-in', 'tickera-event-ticketing-system' ),
				'events'    => __( 'Events', 'tickera-event-ticketing-system' ),
			);
			if ( current_user_can( 'manage_options' ) ) {
				$tabs['settings'] = __( 'Settings', 'tickera-event-ticketing-system' );
			}
			return $tabs;
		}

		/** Period choices. */
		public static function ranges() {
			return array(
				'7d'     => __( 'Last 7 days', 'tickera-event-ticketing-system' ),
				'30d'    => __( 'Last 30 days', 'tickera-event-ticketing-system' ),
				'90d'    => __( 'Last 90 days', 'tickera-event-ticketing-system' ),
				'12m'    => __( 'Last 12 months', 'tickera-event-ticketing-system' ),
				'ytd'    => __( 'This year', 'tickera-event-ticketing-system' ),
				'all'    => __( 'All time', 'tickera-event-ticketing-system' ),
				'custom' => __( 'Custom dates', 'tickera-event-ticketing-system' ),
			);
		}

		/**
		 * Everything a tab needs: filters, the period, the queries.
		 *
		 * @return array
		 */
		protected static function context() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only report filters.
			$get        = wp_unslash( $_GET );
			$event_id   = isset( $get['event_id'] ) ? absint( $get['event_id'] ) : 0;
			$occurrence = isset( $get['occurrence'] ) ? sanitize_text_field( $get['occurrence'] ) : '';
			$tab        = isset( $get['tab'] ) ? sanitize_key( $get['tab'] ) : 'overview';
			$range      = isset( $get['range'] ) ? sanitize_key( $get['range'] ) : '';
			$compare    = isset( $get['compare'] ) ? sanitize_key( $get['compare'] ) : 'prev';
			$cmp_event  = isset( $get['compare_event'] ) ? absint( $get['compare_event'] ) : 0;
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			$tabs = self::tabs();
			if ( ! isset( $tabs[ $tab ] ) ) {
				$tab = 'overview';
			}
			$events = self::events();
			if ( $event_id && ! isset( $events[ $event_id ] ) ) {
				$event_id = 0;
			}
			$recurring = $event_id && class_exists( 'TC_Recurring_Event' ) && \TC_Recurring_Event::is_recurring( $event_id );
			$dates     = $recurring ? self::dates( $event_id ) : array();
			if ( '' !== $occurrence && ! isset( $dates[ $occurrence ] ) ) {
				$occurrence = '';
			}
			$ranges = self::ranges();
			if ( ! isset( $ranges[ $range ] ) ) {
				// One event: its whole sale. All events: the last 30 days.
				$range = $event_id ? 'all' : '30d';
			}
			if ( ! in_array( $compare, array( 'prev', 'year', 'none' ), true ) ) {
				$compare = 'prev';
			}
			$today = wp_date( 'Y-m-d' );
			$ago   = function ( $days ) {
				return wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS );
			};
			$from = '';
			$to   = '';
			switch ( $range ) {
				case '7d':
					$from = $ago( 6 );
					$to   = $today;
					break;
				case '30d':
					$from = $ago( 29 );
					$to   = $today;
					break;
				case '90d':
					$from = $ago( 89 );
					$to   = $today;
					break;
				case '12m':
					$from = $ago( 364 );
					$to   = $today;
					break;
				case 'ytd':
					$from = wp_date( 'Y' ) . '-01-01';
					$to   = $today;
					break;
				case 'custom':
					$from = self::day_param( 'from', $ago( 29 ) );
					$to   = self::day_param( 'to', $today );
					if ( $to < $from ) {
						$to = $from;
					}
					break;
			}
			$filter = array(
				'event_id'   => $event_id,
				'occurrence' => $occurrence,
				'from'       => $from,
				'to'         => $to,
			);
			$q = new TC_Analytics_Query( $filter );
			$p = null;
			if ( '' !== $from && 'prev' === $compare ) {
				$p = $q->previous();
			} elseif ( '' !== $from && 'year' === $compare ) {
				$p = new TC_Analytics_Query(
					array_merge(
						$filter,
						array(
							'from' => ( new \DateTime( $from ) )->modify( '-1 year' )->format( 'Y-m-d' ),
							'to'   => ( new \DateTime( $to ) )->modify( '-1 year' )->format( 'Y-m-d' ),
						)
					)
				);
			}
			if ( '' !== $from ) {
				$days = (int) ( new \DateTime( $from ) )->diff( new \DateTime( $to ) )->days + 1;
			} else {
				$first = self::first_sale( $event_id, $occurrence );
				$days  = $first ? (int) ( new \DateTime( $first ) )->diff( new \DateTime( $today ) )->days + 1 : 30;
			}
			$title = $event_id ? $events[ $event_id ] : __( 'All events', 'tickera-event-ticketing-system' );
			return array(
				'tab'           => $tab,
				'event_id'      => $event_id,
				'occurrence'    => $occurrence,
				'events'        => $events,
				'dates'         => $dates,
				'recurring'     => $recurring,
				'range'         => $range,
				'from'          => $from,
				'to'            => $to,
				'days'          => $days,
				'compare'       => $compare,
				'compare_event' => $cmp_event,
				'q'             => $q,
				'p'             => $p,
				'report'        => new TC_Analytics_Report( $event_id, $occurrence ),
				'title'         => $title,
				'file'          => sanitize_title( $title . ( $occurrence ? ' ' . $occurrence : '' ) . ' ' . ( '' !== $from ? $from . ' ' . $to : 'all-time' ) ),
			);
		}

		/** First order day of the selection (index), or ''. */
		protected static function first_sale( $event_id, $occurrence ) {
			global $wpdb;
			$t = TC_Analytics_Index::tickets_table();
			$w = "state = 'paid' AND ordered_local <> ''";
			if ( $event_id ) {
				$w .= $wpdb->prepare( ' AND event_id = %d', $event_id );
			}
			if ( '' !== $occurrence ) {
				$w .= $wpdb->prepare( ' AND occurrence = %s', $occurrence );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Index table.
			$d = (string) $wpdb->get_var( "SELECT MIN(ordered_local) FROM {$t} WHERE {$w}" );
			return '' !== $d ? substr( $d, 0, 10 ) : '';
		}

		/**
		 * Query arguments that keep the current view.
		 *
		 * @param array $c      Context.
		 * @param array $except Keys to leave out.
		 * @return array
		 */
		public static function keep_args( $c, $except = array() ) {
			$args = array(
				'post_type'     => 'tc_events',
				'page'          => self::SLUG,
				'tab'           => 'overview' !== $c['tab'] ? $c['tab'] : '',
				'event_id'      => $c['event_id'] ? $c['event_id'] : '',
				'occurrence'    => $c['occurrence'],
				'range'         => $c['range'],
				'from'          => 'custom' === $c['range'] ? $c['from'] : '',
				'to'            => 'custom' === $c['range'] ? $c['to'] : '',
				'compare'       => 'prev' !== $c['compare'] ? $c['compare'] : '',
				'compare_event' => ! empty( $c['compare_event'] ) ? $c['compare_event'] : '',
			);
			foreach ( $except as $k ) {
				unset( $args[ $k ] );
			}
			return array_filter(
				$args,
				function ( $v ) {
					return '' !== $v && null !== $v;
				}
			);
		}

		/** Link to a tab with the same filters. */
		public static function tab_url( $c, $tab ) {
			$c['tab'] = $tab;
			return add_query_arg( self::keep_args( $c, array( 'post_type', 'page' ) ), self::url() );
		}

		/**
		 * How the shop shows money, for the charts (axes and tooltips): worked out from the
		 * same formatter as the tables, so it follows WooCommerce (Bridge) or Tickera settings.
		 *
		 * @return array { pre, post, th, dec, dInt, dFrac }
		 */
		public static function money_format() {
			$one   = self::money( 1 );
			$big   = self::money( 1234567.25 );
			$frac  = self::money( 1.5 );
			$pre   = '';
			$post  = '';
			if ( preg_match( '/^(\D*)1/u', $one, $m ) ) {
				$pre = $m[1];
			}
			if ( preg_match( '/\d(\D*)$/u', $one, $m ) ) {
				$post = $m[1];
			}
			$core = trim( substr( $big, strlen( $pre ) ), "\xC2\xA0 " );
			if ( '' !== $post ) {
				$core = substr( $core, 0, strlen( $core ) - strlen( ltrim( $post, "\xC2\xA0 " ) ) );
				$core = rtrim( $core, "\xC2\xA0 " );
			}
			$th     = preg_match( '/^1(\D+)234/u', $core, $m ) ? $m[1] : '';
			$dec    = preg_match( '/567(\D+)25?/u', $core, $m ) ? $m[1] : '.';
			$d_int  = preg_match( '/1(\D+)(\d+)\D*$/u', $one, $m ) ? strlen( $m[2] ) : 0;
			$d_frac = preg_match( '/1(\D+)(\d+)\D*$/u', $frac, $m ) ? strlen( $m[2] ) : 0;
			if ( TC_Analytics_Report::is_bridge() && function_exists( 'wc_get_price_decimals' ) ) {
				// WooCommerce: its own settings, also when it shows no decimals.
				$th     = wc_get_price_thousand_separator();
				$dec    = wc_get_price_decimal_separator();
				$d_int  = wc_get_price_decimals();
				$d_frac = wc_get_price_decimals();
			}
			return array(
				'pre'   => $pre,
				'post'  => $post,
				'th'    => $th,
				'dec'   => $dec,
				'dInt'  => $d_int,
				'dFrac' => $d_frac,
			);
		}

		/**
		 * Render.
		 *
		 * @return void
		 */
		public static function render() {
			$c    = self::context();
			$tabs = self::tabs();
			?>
			<div class="wrap tca" data-tab="<?php echo esc_attr( $c['tab'] ); ?>">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Analytics', 'tickera-event-ticketing-system' ); ?></h1>
				<?php self::data_bar( $c ); ?>

				<form class="tca-filters" method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
					<input type="hidden" name="post_type" value="tc_events">
					<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
					<?php if ( 'overview' !== $c['tab'] ) : ?>
						<input type="hidden" name="tab" value="<?php echo esc_attr( $c['tab'] ); ?>">
					<?php endif; ?>
					<label class="tca-field">
						<span><?php esc_html_e( 'Event', 'tickera-event-ticketing-system' ); ?></span>
						<select name="event_id" data-autosubmit>
							<option value="0"><?php esc_html_e( 'All events', 'tickera-event-ticketing-system' ); ?></option>
							<?php foreach ( $c['events'] as $id => $name ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $c['event_id'], $id ); ?>><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<?php if ( $c['recurring'] ) : ?>
						<label class="tca-field">
							<span><?php esc_html_e( 'Date', 'tickera-event-ticketing-system' ); ?></span>
							<select name="occurrence" data-autosubmit>
								<option value=""><?php esc_html_e( 'All dates', 'tickera-event-ticketing-system' ); ?></option>
								<?php foreach ( $c['dates'] as $start => $label ) : ?>
									<option value="<?php echo esc_attr( $start ); ?>" <?php selected( $c['occurrence'], $start ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endif; ?>
					<?php if ( 'settings' !== $c['tab'] ) : ?>
						<label class="tca-field tca-field-sm">
							<span><?php esc_html_e( 'Period', 'tickera-event-ticketing-system' ); ?></span>
							<select name="range" data-autosubmit data-range>
								<?php foreach ( self::ranges() as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['range'], $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<span class="tca-custom" <?php echo 'custom' === $c['range'] ? '' : 'hidden'; ?>>
							<label class="tca-field tca-field-xs"><span><?php esc_html_e( 'From', 'tickera-event-ticketing-system' ); ?></span><input type="date" name="from" value="<?php echo esc_attr( $c['from'] ); ?>"></label>
							<label class="tca-field tca-field-xs"><span><?php esc_html_e( 'To', 'tickera-event-ticketing-system' ); ?></span><input type="date" name="to" value="<?php echo esc_attr( $c['to'] ); ?>"></label>
							<button type="submit" class="tca-btn"><?php esc_html_e( 'Apply', 'tickera-event-ticketing-system' ); ?></button>
						</span>
						<?php if ( 'all' !== $c['range'] ) : ?>
							<label class="tca-field tca-field-sm">
								<span><?php esc_html_e( 'Compare with', 'tickera-event-ticketing-system' ); ?></span>
								<select name="compare" data-autosubmit>
									<option value="prev" <?php selected( $c['compare'], 'prev' ); ?>><?php esc_html_e( 'Period before', 'tickera-event-ticketing-system' ); ?></option>
									<option value="year" <?php selected( $c['compare'], 'year' ); ?>><?php esc_html_e( 'Same period last year', 'tickera-event-ticketing-system' ); ?></option>
									<option value="none" <?php selected( $c['compare'], 'none' ); ?>><?php esc_html_e( 'No comparison', 'tickera-event-ticketing-system' ); ?></option>
								</select>
							</label>
						<?php endif; ?>
					<?php endif; ?>
					<noscript><button type="submit" class="button"><?php esc_html_e( 'Show', 'tickera-event-ticketing-system' ); ?></button></noscript>
					<button type="button" class="tca-btn tca-print" data-print><?php esc_html_e( 'Download PDF', 'tickera-event-ticketing-system' ); ?></button>
				</form>

				<div class="tca-title">
					<h2><?php echo esc_html( $c['title'] ); ?></h2>
					<?php if ( '' !== $c['occurrence'] ) : ?>
						<span class="tca-chip"><?php echo esc_html( $c['dates'][ $c['occurrence'] ] ); ?></span>
					<?php elseif ( $c['recurring'] ) : ?>
						<span class="tca-chip"><?php esc_html_e( 'All dates', 'tickera-event-ticketing-system' ); ?></span>
					<?php endif; ?>
					<?php if ( 'settings' !== $c['tab'] && TC_Analytics_Index::ready() ) : ?>
						<span class="tca-chip tca-chip-period">
							<?php
							echo esc_html(
								'' !== $c['from']
									? date_i18n( get_option( 'date_format' ), strtotime( $c['from'] ) ) . ' - ' . date_i18n( get_option( 'date_format' ), strtotime( $c['to'] ) )
									: __( 'All time', 'tickera-event-ticketing-system' )
							);
							?>
						</span>
					<?php endif; ?>
				</div>

				<nav class="tca-tabs" aria-label="<?php esc_attr_e( 'Reports', 'tickera-event-ticketing-system' ); ?>">
					<?php foreach ( $tabs as $k => $label ) : ?>
						<a href="<?php echo esc_url( self::tab_url( $c, $k ) ); ?>" class="<?php echo $k === $c['tab'] ? 'is-active' : ''; ?>" <?php echo $k === $c['tab'] ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>

				<?php
				try {
					call_user_func( array( '\Tickera\TC_Analytics_Screens', $c['tab'] ), $c );
				} catch ( \Throwable $e ) {
					echo '<section class="tca-card"><p class="tca-empty">' . esc_html__( 'This report could not be shown. Try "Rebuild data" below.', 'tickera-event-ticketing-system' ) . '</p></section>';
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'Tickera Analytics: ' . $e->getMessage() . ' ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug only.
					}
				}
				?>

				<?php self::rebuild_link( $c['event_id'], $c['occurrence'] ); ?>
				<script type="application/json" id="tca-data"><?php echo wp_json_encode( self::script_data() ); ?></script>
			</div>
			<?php
		}

		/** @var array Data of the basic view (sales and check-ins) for the script. */
		protected static $basic = array();

		/** Data for the script. */
		protected static function script_data() {
			return array_merge(
				self::$basic,
				array(
					'charts' => (object) TC_Analytics_Screens::charts(),
					'money'  => self::money_format(),
					'locale' => str_replace( '_', '-', get_user_locale() ),
					'i18n'   => array(
						'tickets'   => __( 'tickets', 'tickera-event-ticketing-system' ),
						'ticket'    => __( 'ticket', 'tickera-event-ticketing-system' ),
						'checkins'  => __( 'check-ins', 'tickera-event-ticketing-system' ),
						'checkin'   => __( 'check-in', 'tickera-event-ticketing-system' ),
						'week'      => __( 'Week of %s', 'tickera-event-ticketing-system' ),
						'noSales'   => __( 'No tickets sold in this period.', 'tickera-event-ticketing-system' ),
						'table'     => __( 'Show as table', 'tickera-event-ticketing-system' ),
						'chart'     => __( 'Show as chart', 'tickera-event-ticketing-system' ),
						'date'      => __( 'Date', 'tickera-event-ticketing-system' ),
						'time'      => __( 'Time', 'tickera-event-ticketing-system' ),
						'revenue'   => __( 'Revenue', 'tickera-event-ticketing-system' ),
						'sold'      => __( 'Tickets sold', 'tickera-event-ticketing-system' ),
						'checkedIn' => __( 'Checked in', 'tickera-event-ticketing-system' ),
						'liveStart' => __( 'Start live view', 'tickera-event-ticketing-system' ),
						'liveStop'  => __( 'Stop live view', 'tickera-event-ticketing-system' ),
						'liveToday' => __( 'Checked in today', 'tickera-event-ticketing-system' ),
						'live15'    => __( 'Last 15 minutes', 'tickera-event-ticketing-system' ),
						'liveIn'    => __( 'Inside now', 'tickera-event-ticketing-system' ),
						'liveFail'  => __( 'Refused today', 'tickera-event-ticketing-system' ),
						'liveGate'  => __( 'Gate', 'tickera-event-ticketing-system' ),
						'liveIns'   => __( 'In', 'tickera-event-ticketing-system' ),
						'liveRef'   => __( 'Refused', 'tickera-event-ticketing-system' ),
						'live15s'   => __( '15 min', 'tickera-event-ticketing-system' ),
						'liveLast'  => __( 'Last scan', 'tickera-event-ticketing-system' ),
						'liveRecent' => __( 'Latest scans', 'tickera-event-ticketing-system' ),
						'liveNone'  => __( 'No scans today yet.', 'tickera-event-ticketing-system' ),
						'liveAt'    => __( 'Updated %s', 'tickera-event-ticketing-system' ),
						'liveOk'    => __( 'In', 'tickera-event-ticketing-system' ),
						'liveOut'   => __( 'Out', 'tickera-event-ticketing-system' ),
						'liveBad'   => __( 'Refused', 'tickera-event-ticketing-system' ),
						'per5'      => __( 'Arrivals per 5 minutes, last hour', 'tickera-event-ticketing-system' ),
						'today'     => __( 'Today', 'tickera-event-ticketing-system' ),
					),
				)
			);
		}

		/**
		 * The basic report, read straight from the tickets: shown until the analytics data is ready.
		 *
		 * @param array $c Context.
		 */
		public static function render_basic( $c ) {
			$report  = $c['report'];
			$summary = $report->summary();
			$sales   = array();
			foreach ( $report->sales_by_day( 365 ) as $row ) {
				$sales[] = array(
					'd' => $row[0],
					'n' => $row[1],
					'm' => self::money( $row[2] ),
				);
			}
			$checkins     = $report->checkins_over_time();
			self::$basic  = array(
				'sales'    => $sales,
				'checkins' => $checkins,
			);
			$event_id     = $c['event_id'];
			$recurring    = $c['recurring'];
			if ( $report->live_limited() ) {
				$fill = TC_Analytics_Index::progress();
				?>
				<div class="tca-card tca-preparing tca-limited" id="tca-limited">
					<h3><?php esc_html_e( 'Partial numbers: the newest tickets only', 'tickera-event-ticketing-system' ); ?></h3>
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: tickets counted, 2: percent of the first fill */
								__( 'Analytics is still reading every ticket sold so far (%2$s%% done). Until that is done this report counts the newest %1$s tickets only, so the totals are lower than the real ones. The complete numbers show up here as soon as the reading is finished.', 'tickera-event-ticketing-system' ),
								number_format_i18n( $report->live_limit() ),
								$fill['percent']
							)
						);
						?>
					</p>
				</div>
				<?php
			}
			?>
			<div class="tca-kpis">
				<div class="tca-kpi">
					<span><?php esc_html_e( 'Tickets sold', 'tickera-event-ticketing-system' ); ?></span>
					<b><?php echo esc_html( number_format_i18n( $summary['sold'] ) ); ?></b>
					<small>
						<?php
						$extra = array();
						if ( $summary['pending'] ) {
							/* translators: %s: number of tickets */
							$extra[] = sprintf( __( '%s unpaid', 'tickera-event-ticketing-system' ), number_format_i18n( $summary['pending'] ) );
						}
						if ( $summary['refunded'] ) {
							/* translators: %s: number of tickets */
							$extra[] = sprintf( __( '%s refunded', 'tickera-event-ticketing-system' ), number_format_i18n( $summary['refunded'] ) );
						}
						if ( $summary['cancelled'] ) {
							/* translators: %s: number of tickets */
							$extra[] = sprintf( __( '%s cancelled', 'tickera-event-ticketing-system' ), number_format_i18n( $summary['cancelled'] ) );
						}
						echo esc_html( $extra ? implode( ', ', $extra ) : __( 'Paid orders only', 'tickera-event-ticketing-system' ) );
						?>
					</small>
				</div>
				<div class="tca-kpi">
					<span><?php esc_html_e( 'Revenue', 'tickera-event-ticketing-system' ); ?></span>
					<b><?php echo esc_html( self::money( $summary['revenue'] ) ); ?></b>
					<small>
						<?php
						/* translators: %s: number of orders */
						echo esc_html( sprintf( _n( 'From %s order', 'From %s orders', $summary['orders'], 'tickera-event-ticketing-system' ), number_format_i18n( $summary['orders'] ) ) );
						?>
					</small>
				</div>
				<div class="tca-kpi">
					<span><?php esc_html_e( 'Checked in', 'tickera-event-ticketing-system' ); ?></span>
					<b><?php echo esc_html( number_format_i18n( $summary['checked'] ) ); ?></b>
					<small class="tca-meter" style="--tca-p: <?php echo esc_attr( min( 100, (float) $summary['rate'] ) ); ?>%">
						<?php
						/* translators: %s: percentage */
						echo esc_html( sprintf( __( '%s%% of tickets sold', 'tickera-event-ticketing-system' ), number_format_i18n( $summary['rate'], 1 ) ) );
						?>
					</small>
				</div>
				<div class="tca-kpi">
					<span><?php esc_html_e( 'Tickets left', 'tickera-event-ticketing-system' ); ?></span>
					<?php if ( null !== $summary['left'] ) : ?>
						<b><?php echo esc_html( number_format_i18n( $summary['left'] ) ); ?></b>
						<small>
							<?php
							/* translators: %s: capacity */
							echo esc_html( sprintf( __( 'Of %s', 'tickera-event-ticketing-system' ), number_format_i18n( $summary['capacity'] ) ) );
							?>
						</small>
					<?php else : ?>
						<b class="tca-na">-</b>
						<small>
							<?php
							if ( ! $event_id ) {
								esc_html_e( 'Pick an event', 'tickera-event-ticketing-system' );
							} elseif ( $recurring ) {
								esc_html_e( 'Pick a date: every date has its own tickets', 'tickera-event-ticketing-system' );
							} else {
								esc_html_e( 'Some ticket types have no limit', 'tickera-event-ticketing-system' );
							}
							?>
						</small>
					<?php endif; ?>
				</div>
			</div>

			<div class="tca-grid">
				<section class="tca-card tca-chart-card" data-chart="sales">
					<header>
						<h3><?php esc_html_e( 'Tickets sold over time', 'tickera-event-ticketing-system' ); ?></h3>
						<div class="tca-seg" role="tablist" aria-label="<?php esc_attr_e( 'Period', 'tickera-event-ticketing-system' ); ?>">
							<?php foreach ( array( 7 => __( '7 days', 'tickera-event-ticketing-system' ), 30 => __( '30 days', 'tickera-event-ticketing-system' ), 90 => __( '90 days', 'tickera-event-ticketing-system' ), 365 => __( '12 months', 'tickera-event-ticketing-system' ) ) as $n => $label ) : ?>
								<button type="button" role="tab" data-days="<?php echo esc_attr( $n ); ?>" aria-selected="<?php echo 30 === $n ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</div>
					</header>
					<p class="tca-sub"><?php esc_html_e( 'By order date. Paid orders.', 'tickera-event-ticketing-system' ); ?> <b class="tca-period-total"></b></p>
					<div class="tca-plot"></div>
					<button type="button" class="tca-link tca-as-table"><?php esc_html_e( 'Show as table', 'tickera-event-ticketing-system' ); ?></button>
					<div class="tca-table-view" hidden></div>
				</section>

				<section class="tca-card tca-chart-card" data-chart="checkins">
					<header>
						<h3><?php esc_html_e( 'Check-ins', 'tickera-event-ticketing-system' ); ?></h3>
					</header>
					<p class="tca-sub">
						<?php
						if ( 'hour' === $checkins['unit'] && ! empty( $checkins['day'] ) ) {
							/* translators: %s: date */
							echo esc_html( sprintf( __( 'By hour, %s.', 'tickera-event-ticketing-system' ), date_i18n( get_option( 'date_format' ), strtotime( $checkins['day'] ) ) ) );
						} elseif ( 'day' === $checkins['unit'] ) {
							esc_html_e( 'By day. First check-in of every ticket.', 'tickera-event-ticketing-system' );
						}
						?>
					</p>
					<div class="tca-plot"></div>
					<?php if ( ! $checkins['rows'] ) : ?>
						<p class="tca-empty"><?php esc_html_e( 'No check-ins yet. They show up here as soon as the door starts scanning.', 'tickera-event-ticketing-system' ); ?></p>
					<?php else : ?>
						<button type="button" class="tca-link tca-as-table"><?php esc_html_e( 'Show as table', 'tickera-event-ticketing-system' ); ?></button>
						<div class="tca-table-view" hidden></div>
					<?php endif; ?>
				</section>
			</div>
			<?php
			self::types_card( $c );
			if ( $recurring && '' === $c['occurrence'] ) {
				self::dates_card( $c );
			}
		}

		/**
		 * Ticket types of the selection (all time).
		 *
		 * @param array $c Context.
		 */
		public static function types_card( $c ) {
			$report   = $c['report'];
			$summary  = $report->summary();
			$types    = $report->by_type();
			$event_id = $c['event_id'];
			?>
			<section class="tca-card">
				<header>
					<h3><?php esc_html_e( 'By ticket type', 'tickera-event-ticketing-system' ); ?> <span class="tca-chip"><?php esc_html_e( 'All time', 'tickera-event-ticketing-system' ); ?></span></h3>
					<button type="button" class="tca-btn" data-csv="tca-types" data-name="<?php echo esc_attr( sanitize_title( $c['title'] . ( $c['occurrence'] ? ' ' . $c['occurrence'] : '' ) ) . '-ticket-types.csv' ); ?>"><?php esc_html_e( 'Download CSV', 'tickera-event-ticketing-system' ); ?></button>
				</header>
				<?php if ( $types ) : ?>
					<div class="tca-scroll">
						<table class="tca-table" id="tca-types">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Ticket type', 'tickera-event-ticketing-system' ); ?></th>
									<?php if ( ! $event_id ) : ?>
										<th scope="col"><?php esc_html_e( 'Event', 'tickera-event-ticketing-system' ); ?></th>
									<?php endif; ?>
									<th scope="col" class="num"><?php esc_html_e( 'Sold', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Left', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Checked in', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Unpaid', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Refunded', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Cancelled', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Revenue', 'tickera-event-ticketing-system' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $types as $row ) : ?>
									<tr>
										<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
										<?php if ( ! $event_id ) : ?>
											<td><?php echo esc_html( $row['event'] ); ?></td>
										<?php endif; ?>
										<td class="num"><?php echo esc_html( number_format_i18n( $row['sold'] ) ); ?></td>
										<td class="num"><?php echo null === $row['left'] ? '<span class="tca-na" title="' . esc_attr__( 'No limit, or pick a date', 'tickera-event-ticketing-system' ) . '">-</span>' : esc_html( number_format_i18n( $row['left'] ) ); ?></td>
										<td class="num"><?php echo esc_html( number_format_i18n( $row['checked'] ) ); ?> <small><?php echo esc_html( number_format_i18n( $row['rate'], 0 ) . '%' ); ?></small></td>
										<td class="num"><?php echo esc_html( number_format_i18n( $row['pending'] ) ); ?></td>
										<td class="num"><?php echo esc_html( number_format_i18n( $row['refunded'] ) ); ?></td>
										<td class="num"><?php echo esc_html( number_format_i18n( $row['cancelled'] ) ); ?></td>
										<td class="num"><?php echo esc_html( self::money( $row['revenue'] ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
							<tfoot>
								<tr>
									<th scope="row"><?php esc_html_e( 'Total', 'tickera-event-ticketing-system' ); ?></th>
									<?php if ( ! $event_id ) : ?>
										<td></td>
									<?php endif; ?>
									<td class="num"><?php echo esc_html( number_format_i18n( $summary['sold'] ) ); ?></td>
									<td class="num"><?php echo null === $summary['left'] ? '-' : esc_html( number_format_i18n( $summary['left'] ) ); ?></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $summary['checked'] ) ); ?></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $summary['pending'] ) ); ?></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $summary['refunded'] ) ); ?></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $summary['cancelled'] ) ); ?></td>
									<td class="num"><?php echo esc_html( self::money( $summary['revenue'] ) ); ?></td>
								</tr>
							</tfoot>
						</table>
					</div>
				<?php else : ?>
					<p class="tca-empty"><?php esc_html_e( 'No ticket types yet.', 'tickera-event-ticketing-system' ); ?></p>
				<?php endif; ?>
			</section>
			<?php
		}

		/**
		 * Dates of a recurring event between two days (its own date range, "dfrom"/"dto").
		 *
		 * @param array $c Context.
		 */
		public static function dates_card( $c ) {
			$event_id = $c['event_id'];
			$today    = wp_date( 'Y-m-d' );
			$from     = self::day_param( 'dfrom', $today );
			$to       = self::day_param( 'dto', wp_date( 'Y-m-d', time() + 30 * DAY_IN_SECONDS ) );
			if ( $to < $from ) {
				$to = $from;
			}
			$by_date = $c['report']->by_date( $from, $to );
			?>
			<section class="tca-card">
				<header>
					<h3><?php esc_html_e( 'By date', 'tickera-event-ticketing-system' ); ?></h3>
					<form class="tca-range" method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
						<?php foreach ( self::keep_args( $c, array( 'occurrence' ) ) as $k => $v ) : ?>
							<input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>">
						<?php endforeach; ?>
						<label><span><?php esc_html_e( 'From', 'tickera-event-ticketing-system' ); ?></span><input type="date" name="dfrom" value="<?php echo esc_attr( $from ); ?>"></label>
						<label><span><?php esc_html_e( 'To', 'tickera-event-ticketing-system' ); ?></span><input type="date" name="dto" value="<?php echo esc_attr( $to ); ?>"></label>
						<button type="submit" class="tca-btn"><?php esc_html_e( 'Apply', 'tickera-event-ticketing-system' ); ?></button>
					</form>
					<button type="button" class="tca-btn" data-csv="tca-dates" data-name="<?php echo esc_attr( sanitize_title( $c['title'] ) . '-dates.csv' ); ?>"><?php esc_html_e( 'Download CSV', 'tickera-event-ticketing-system' ); ?></button>
				</header>
				<?php if ( $by_date ) : ?>
					<div class="tca-scroll">
						<table class="tca-table" id="tca-dates">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Date', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Sold', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Left', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Checked in', 'tickera-event-ticketing-system' ); ?></th>
									<th scope="col" class="num"><?php esc_html_e( 'Revenue', 'tickera-event-ticketing-system' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								$tot = array( 0, 0, 0.0 );
								foreach ( $by_date as $row ) :
									$tot[0] += $row['sold'];
									$tot[1] += $row['checked'];
									$tot[2] += $row['revenue'];
									$is_out  = null !== $row['left'] && 0 === (int) $row['left'];
									?>
									<tr<?php echo $is_out ? ' class="is-out"' : ''; ?>>
										<th scope="row"><a href="<?php echo esc_url( self::url( array_merge( self::keep_args( $c, array( 'post_type', 'page', 'occurrence', 'tab' ) ), array( 'occurrence' => $row['start'] ) ) ) ); ?>"><?php echo esc_html( \TC_Recurring_Event::format_start( $row['start'] ) ); ?></a></th>
										<td class="num"><?php echo esc_html( number_format_i18n( $row['sold'] ) ); ?></td>
										<td class="num"><?php echo null === $row['left'] ? '-' : ( $is_out ? '<span class="tca-badge">' . esc_html__( 'Sold out', 'tickera-event-ticketing-system' ) . '</span>' : esc_html( number_format_i18n( $row['left'] ) ) ); ?></td>
										<td class="num"><?php echo esc_html( number_format_i18n( $row['checked'] ) ); ?></td>
										<td class="num"><?php echo esc_html( self::money( $row['revenue'] ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
							<tfoot>
								<tr>
									<th scope="row">
										<?php
										/* translators: %s: number of dates */
										echo esc_html( sprintf( _n( 'Total, %s date', 'Total, %s dates', count( $by_date ), 'tickera-event-ticketing-system' ), number_format_i18n( count( $by_date ) ) ) );
										?>
									</th>
									<td class="num"><?php echo esc_html( number_format_i18n( $tot[0] ) ); ?></td>
									<td class="num"></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $tot[1] ) ); ?></td>
									<td class="num"><?php echo esc_html( self::money( $tot[2] ) ); ?></td>
								</tr>
							</tfoot>
						</table>
					</div>
					<p class="tca-note"><?php esc_html_e( 'Every date of the schedule is listed, also dates without tickets. Click a date for its own report.', 'tickera-event-ticketing-system' ); ?></p>
				<?php else : ?>
					<p class="tca-empty"><?php esc_html_e( 'No dates in this period.', 'tickera-event-ticketing-system' ); ?></p>
				<?php endif; ?>
			</section>
			<?php
		}
	}
}
