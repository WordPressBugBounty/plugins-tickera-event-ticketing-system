<?php
/**
 * Tickera Events 2026 — events list redesign.
 *
 * Bundled internal module (loaded via TC::load_tc_addons). Turns the Events
 * list into an at-a-glance sales view: a summary strip (upcoming events,
 * tickets sold, next event), one "When" column with a date tile, time range,
 * venue and a relative badge, a sales bar per event, a copyable shortcode
 * and a quick link to that event's attendees.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Events_2026' ) ) {

	class TC_Events_2026 {

		private static $sales = array();

		/**
		 * Sold and left for many events at once, from one batched calculation.
		 *
		 * @var array<int,array{sold:int,left:int|null}>|null
		 */
		private static $batch = null;

		/**
		 * Set when the batched calculation cannot be used in this request (an add-on narrows
		 * the sold-ticket query), so the per-event functions stay in charge.
		 *
		 * @var bool
		 */
		private static $batch_off = false;

		public static function init() {
			add_filter( 'manage_tc_events_posts_columns', array( __CLASS__, 'columns' ), 30 );
			add_action( 'manage_tc_events_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
			add_filter( 'manage_edit-tc_events_sortable_columns', array( __CLASS__, 'sortable' ), 30 );
			add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 20, 2 );
			add_action( 'all_admin_notices', array( __CLASS__, 'summary' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
			add_filter( 'post_class', array( __CLASS__, 'row_class' ), 10, 3 );
			add_action( 'add_meta_boxes_tc_events', array( __CLASS__, 'editor_boxes' ), 20 );
			add_filter( 'get_user_option_meta-box-order_tc_events', array( __CLASS__, 'editor_box_order' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'editor_enqueue' ) );
		}

		/* ------------------------------------------------------------------
		 * Event editor
		 * ------------------------------------------------------------------ */

		private static $side = array( 'event_location-tc-metabox-wrapper', 'event_logo-tc-metabox-wrapper', 'sponsors_logo-tc-metabox-wrapper' );

		private static function is_editor() {
			global $pagenow, $typenow;
			return in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) && 'tc_events' === $typenow;
		}

		public static function editor_enqueue() {
			if ( ! self::is_editor() ) {
				return;
			}
			$base = plugin_dir_url( __FILE__ ) . 'assets/';
			$dir  = plugin_dir_path( __FILE__ ) . 'assets/';
			wp_enqueue_style( 'tc-event-editor-2026', $base . 'event-editor-2026.css', array(), filemtime( $dir . 'event-editor-2026.css' ) );
			wp_enqueue_script( 'tc-event-editor-2026', $base . 'event-editor-2026.js', array(), filemtime( $dir . 'event-editor-2026.js' ), true );
			wp_localize_script( 'tc-event-editor-2026', 'tcEventEditor2026', array(
				'i18n' => array(
					'choose'         => __( 'Choose image', 'tickera-event-ticketing-system' ),
					'remove'         => __( 'Remove image', 'tickera-event-ticketing-system' ),
					'urlPlaceholder' => __( 'Image URL, or choose one', 'tickera-event-ticketing-system' ),
					'moreInfo'       => __( 'More info', 'tickera-event-ticketing-system' ),
				),
				'short' => array(
					'event_location-tc-metabox-wrapper' => __( 'Where the event takes place.', 'tickera-event-ticketing-system' ),
					'event_logo-tc-metabox-wrapper'     => __( 'Shown on tickets and the event page.', 'tickera-event-ticketing-system' ),
					'sponsors_logo-tc-metabox-wrapper'  => __( 'Shown on tickets and the event page.', 'tickera-event-ticketing-system' ),
				),
			) );
		}

		/**
		 * Location and the two logos live in the sidebar. Under the content: Dates first,
		 * then the Tickets overview.
		 */
		public static function editor_boxes( $post ) {
			global $wp_meta_boxes;
			$screen = 'tc_events';
			$priority_map = array(
				'event_location-tc-metabox-wrapper' => 'high',
				'event_logo-tc-metabox-wrapper'     => 'low',
				'sponsors_logo-tc-metabox-wrapper'  => 'low',
			);
			foreach ( self::$side as $id ) {
				foreach ( array( 'normal', 'advanced', 'side' ) as $ctx ) {
					foreach ( array( 'high', 'core', 'default', 'low' ) as $prio ) {
						if ( ! empty( $wp_meta_boxes[ $screen ][ $ctx ][ $prio ][ $id ] ) ) {
							$box = $wp_meta_boxes[ $screen ][ $ctx ][ $prio ][ $id ];
							remove_meta_box( $id, $screen, $ctx );
							add_meta_box( $id, $box['title'], $box['callback'], $screen, 'side', $priority_map[ $id ], $box['args'] );
							break 2;
						}
					}
				}
			}
			foreach ( array( 'normal', 'advanced', 'side' ) as $ctx ) {
				foreach ( array( 'high', 'core', 'default', 'low' ) as $prio ) {
					if ( ! empty( $wp_meta_boxes[ $screen ][ $ctx ][ $prio ]['event_dates-tc-metabox-wrapper'] ) ) {
						$box = $wp_meta_boxes[ $screen ][ $ctx ][ $prio ]['event_dates-tc-metabox-wrapper'];
						remove_meta_box( 'event_dates-tc-metabox-wrapper', $screen, $ctx );
						add_meta_box( 'event_dates-tc-metabox-wrapper', $box['title'], $box['callback'], $screen, 'advanced', 'high', $box['args'] );
						break 2;
					}
				}
			}
			add_meta_box( 'tc26-tickets', __( 'Tickets', 'tickera-event-ticketing-system' ), array( __CLASS__, 'tickets_box' ), $screen, 'advanced', 'high' );
			add_action( 'do_meta_boxes', array( __CLASS__, 'editor_box_sequence' ), 10, 1 );
			/* Misc settings last. */
			foreach ( array( 'high', 'core', 'default' ) as $prio ) {
				if ( ! empty( $wp_meta_boxes[ $screen ]['advanced'][ $prio ]['event_misc-tc-metabox-wrapper'] ) ) {
					$box = $wp_meta_boxes[ $screen ]['advanced'][ $prio ]['event_misc-tc-metabox-wrapper'];
					remove_meta_box( 'event_misc-tc-metabox-wrapper', $screen, 'advanced' );
					add_meta_box( 'event_misc-tc-metabox-wrapper', $box['title'], $box['callback'], $screen, 'advanced', 'low', $box['args'] );
				}
			}
		}

		/**
		 * Boxes under the content, top first: Dates, any other high box (Repeats from
		 * the Recurring Events add-on), then Tickets.
		 */
		public static function editor_box_sequence( $screen ) {
			global $wp_meta_boxes;
			if ( 'tc_events' !== $screen || empty( $wp_meta_boxes['tc_events']['advanced']['high'] ) ) {
				return;
			}
			$high  = $wp_meta_boxes['tc_events']['advanced']['high'];
			$first = array( 'event_dates-tc-metabox-wrapper' );
			$last  = array( 'tc26-tickets' );
			$out   = array();
			foreach ( $first as $id ) {
				if ( isset( $high[ $id ] ) ) {
					$out[ $id ] = $high[ $id ];
				}
			}
			foreach ( $high as $id => $box ) {
				if ( ! in_array( $id, $first, true ) && ! in_array( $id, $last, true ) ) {
					$out[ $id ] = $box;
				}
			}
			foreach ( $last as $id ) {
				if ( isset( $high[ $id ] ) ) {
					$out[ $id ] = $high[ $id ];
				}
			}
			$wp_meta_boxes['tc_events']['advanced']['high'] = $out; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reorder only.
		}

		/** A saved drag order must not pull the moved boxes back where they were. */
		public static function editor_box_order( $order ) {
			if ( ! is_array( $order ) ) {
				return $order;
			}
			$moved = array_merge( self::$side, array( 'event_dates-tc-metabox-wrapper', 'tc26-tickets', 'event_misc-tc-metabox-wrapper' ) );
			foreach ( $order as $ctx => $ids ) {
				$list = array_filter( explode( ',', (string) $ids ), function ( $id ) use ( $moved ) { return ! in_array( $id, $moved, true ); } );
				$order[ $ctx ] = implode( ',', $list );
			}
			return $order;
		}

		public static function tickets_box( $post ) {
			$bridge = function_exists( 'wc_get_product' ) && class_exists( 'TC_WooCommerce_Bridge' );
			$ids    = array();
			if ( class_exists( '\Tickera\TC_Event' ) && $post && $post->ID ) {
				$event = new \Tickera\TC_Event( $post->ID );
				$ids   = (array) $event->get_event_ticket_types( 'any', false, false, true );
			}
			$add_url = $bridge ? admin_url( 'post-new.php?post_type=product' ) : admin_url( 'post-new.php?post_type=tc_tickets' );
			$total_sold = 0;
			$rows = array();
			foreach ( $ids as $id ) {
				$p = get_post( $id );
				if ( ! $p ) {
					continue;
				}
				$sold  = function_exists( 'tickera_get_tickets_count_sold' ) ? (int) tickera_get_tickets_count_sold( $id ) : 0;
				$total_sold += $sold;
				$cap   = null;
				$price = '';
				if ( $bridge && ( $product = wc_get_product( $id ) ) ) {
					$price = wp_strip_all_tags( html_entity_decode( $product->get_price_html(), ENT_QUOTES, get_bloginfo( 'charset' ) ) );
					if ( $product->managing_stock() && null !== $product->get_stock_quantity() ) {
						$cap = $sold + max( 0, (int) $product->get_stock_quantity() );
					}
				} else {
					$raw   = get_post_meta( $id, 'price_per_ticket', true );
					$price = '' === $raw ? '' : apply_filters( 'tc_cart_currency_and_format', $raw );
					$left  = function_exists( 'tickera_get_tickets_count_left' ) ? tickera_get_tickets_count_left( $id ) : '∞';
					$cap   = is_numeric( $left ) ? $sold + (int) $left : null;
				}
				$rows[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'status' => $p->post_status, 'price' => $price, 'sold' => $sold, 'cap' => $cap );
			}
			echo '<div class="tc26-tk">';
			echo '<div class="tc26-tk-head"><span>';
			if ( $rows ) {
				/* translators: 1: number of ticket types, 2: tickets sold */
				echo esc_html( sprintf( _n( '%1$d ticket type · %2$s sold', '%1$d ticket types · %2$s sold', count( $rows ), 'tickera-event-ticketing-system' ), count( $rows ), number_format_i18n( $total_sold ) ) );
			} else {
				esc_html_e( 'No ticket types yet. Add one so people can buy tickets for this event.', 'tickera-event-ticketing-system' );
			}
			echo '</span><a class="button" href="' . esc_url( $add_url ) . '">' . esc_html__( 'Add ticket type', 'tickera-event-ticketing-system' ) . '</a></div>';
			if ( $rows ) {
				echo '<ul class="tc26-tk-list">';
				foreach ( $rows as $r ) {
					$pct = $r['cap'] ? min( 100, round( $r['sold'] / max( 1, $r['cap'] ) * 100 ) ) : 0;
					$status = 'publish' === $r['status'] ? '' : '<span class="tc26-tk-st">' . esc_html( get_post_status_object( $r['status'] ) ? get_post_status_object( $r['status'] )->label : $r['status'] ) . '</span>';
					$edit = get_edit_post_link( $r['id'] );
					$name = esc_html( $r['title'] ? $r['title'] : __( '(no title)', 'tickera-event-ticketing-system' ) );
					printf(
						'<li>%1$s%3$s<span class="tc26-tk-price">%4$s</span><span class="tc26-tk-sold"><b>%5$s</b>%6$s<i class="tc26-bar%7$s"><u style="width:%8$d%%"></u></i></span></li>',
						$edit ? '<a class="tc26-tk-name" href="' . esc_url( $edit ) . '">' . $name . '</a>' : '<span class="tc26-tk-name">' . $name . '</span>',
						'',
						$status,
						esc_html( $r['price'] ),
						esc_html( number_format_i18n( $r['sold'] ) ),
						null === $r['cap'] ? '<em>' . esc_html__( 'sold · no limit', 'tickera-event-ticketing-system' ) . '</em>' : '<em>/ ' . esc_html( number_format_i18n( $r['cap'] ) ) . '</em>',
						$r['cap'] && $pct >= 100 ? ' full' : ( $pct >= 80 ? ' hot' : '' ),
						(int) $pct
					);
				}
				echo '</ul>';
			}
			echo '</div>';
		}

		/** Mark rows of finished events so the list can quiet them down. */
		public static function row_class( $classes, $class, $post_id ) {
			if ( is_admin() && self::is_screen() && 'tc_events' === get_post_type( $post_id ) ) {
				$d = self::dates( $post_id );
				$s = $d['s'];
				$e = $d['e'];
				$end = $e ? $e : $s;
				if ( $end && $end < current_time( 'timestamp' ) ) {
					$classes[] = 'tc26-past';
				}
			}
			return $classes;
		}

		private static function is_screen() {
			global $pagenow, $typenow;
			return 'edit.php' === $pagenow && 'tc_events' === $typenow && empty( $_GET['page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		public static function enqueue() {
			if ( ! self::is_screen() ) {
				return;
			}
			$base = plugin_dir_url( __FILE__ ) . 'assets/';
			$dir  = plugin_dir_path( __FILE__ ) . 'assets/';
			wp_enqueue_style( 'tc-events-2026', $base . 'events-2026.css', array(), filemtime( $dir . 'events-2026.css' ) );
			wp_enqueue_script( 'tc-events-2026', $base . 'events-2026.js', array(), filemtime( $dir . 'events-2026.js' ), true );
			wp_localize_script( 'tc-events-2026', 'tcEvents2026', array(
				'copied' => __( 'Copied', 'tickera-event-ticketing-system' ),
				'copy'   => __( 'Copy', 'tickera-event-ticketing-system' ),
				'more'   => __( 'More actions', 'tickera-event-ticketing-system' ),
			) );
		}

		public static function columns( $columns ) {
			$out = array();
			foreach ( $columns as $key => $label ) {
				if ( in_array( $key, array( 'event_date_time', 'event_end_date_time', 'event_location', 'event_shortcode' ), true ) ) {
					continue;
				}
				$out[ $key ] = ( 'taxonomy-event_category' === $key ) ? __( 'Category', 'tickera-event-ticketing-system' ) : $label;
				if ( 'title' === $key ) {
					$out['tc26_when']  = __( 'When & where', 'tickera-event-ticketing-system' );
					$out['tc26_sales'] = __( 'Sales', 'tickera-event-ticketing-system' );
				}
			}
			$active = isset( $out['event_active'] ) ? $out['event_active'] : null;
			unset( $out['event_active'] );
			$out['tc26_shortcode'] = __( 'Shortcode', 'tickera-event-ticketing-system' );
			if ( null !== $active ) {
				$out['event_active'] = $active;
			}
			return $out;
		}

		public static function sortable( $columns ) {
			$columns['tc26_when'] = 'event_date_time';
			return $columns;
		}

		/**
		 * Start / end shown for an event in the list. Add-ons can change them,
		 * e.g. to the next date of a recurring event.
		 */
		private static function dates( $post_id ) {
			$dates = array(
				's'    => strtotime( (string) get_post_meta( $post_id, 'event_date_time', true ) ),
				'e'    => strtotime( (string) get_post_meta( $post_id, 'event_end_date_time', true ) ),
				'note' => '',
			);
			/**
			 * @param array $dates { s: start timestamp, e: end timestamp, note: extra label }.
			 * @param int   $post_id Event ID.
			 */
			$dates = apply_filters( 'tickera_events_list_dates', $dates, (int) $post_id );
			return is_array( $dates ) ? $dates + array( 's' => 0, 'e' => 0, 'note' => '' ) : array( 's' => 0, 'e' => 0, 'note' => '' );
		}

		/**
		 * Whether the sales of the list may come from the batched calculation.
		 *
		 * An add-on that narrows the sold-ticket query (a date of a recurring event) counts a
		 * different set of tickets; tickera_get_events_tickets_sales() reports that, and the
		 * per-event functions stay in charge.
		 */
		private static function can_batch() {
			return function_exists( 'tickera_get_events_tickets_sales' ) && ! self::$batch_off;
		}

		/**
		 * Fill the batch with the sales of these events, when the batch can be used.
		 *
		 * @param int[] $event_ids Event IDs.
		 */
		private static function prime( $event_ids ) {
			if ( null === self::$batch ) {
				self::$batch = array();
			}
			if ( ! self::can_batch() ) {
				return;
			}
			$ids     = array_values( array_unique( array_filter( array_map( 'intval', (array) $event_ids ) ) ) );
			$missing = array_diff( $ids, array_keys( self::$batch ) );
			if ( $missing ) {
				$rows = tickera_get_events_tickets_sales( $missing );
				if ( is_array( $rows ) ) {
					self::$batch = self::$batch + $rows;
				} else {
					self::$batch_off = true;
				}
			}
		}

		/**
		 * IDs of the events on the current list page.
		 *
		 * @return int[]
		 */
		private static function listed_ids() {
			global $wp_query;
			$ids = array();
			if ( $wp_query instanceof \WP_Query && 'tc_events' === $wp_query->get( 'post_type' ) && ! empty( $wp_query->posts ) ) {
				foreach ( $wp_query->posts as $row ) {
					if ( isset( $row->ID ) ) {
						$ids[] = (int) $row->ID;
					}
				}
			}
			return $ids;
		}

		private static function sales( $event_id ) {
			if ( ! isset( self::$sales[ $event_id ] ) ) {
				self::prime( array_merge( array( (int) $event_id ), self::listed_ids() ) );
				if ( isset( self::$batch[ $event_id ] ) ) {
					$x = self::$batch[ $event_id ];
				} else {
					$sold = function_exists( 'tickera_get_event_tickets_count_sold' ) ? (int) tickera_get_event_tickets_count_sold( $event_id ) : 0;
					$left = function_exists( 'tickera_get_event_tickets_count_left' ) ? tickera_get_event_tickets_count_left( $event_id ) : '';
					$x    = array( 'sold' => $sold, 'left' => is_numeric( $left ) ? (int) $left : null );
				}
				/**
				 * Sales shown for an event in the list.
				 *
				 * @param array $sales    { sold: int, left: int|null (null = no limit) }.
				 * @param int   $event_id Event ID.
				 */
				self::$sales[ $event_id ] = apply_filters( 'tickera_events_list_sales', $x, (int) $event_id );
			}
			return self::$sales[ $event_id ];
		}

		private static function relative( $start, $end ) {
			$now = current_time( 'timestamp' );
			if ( $end && $end < $now ) {
				return array( 'past', __( 'Ended', 'tickera-event-ticketing-system' ) );
			}
			if ( $start && $start <= $now ) {
				return array( 'live', __( 'Happening now', 'tickera-event-ticketing-system' ) );
			}
			$days = (int) floor( ( strtotime( gmdate( 'Y-m-d', $start ) ) - strtotime( gmdate( 'Y-m-d', $now ) ) ) / DAY_IN_SECONDS );
			if ( 0 === $days ) {
				return array( 'soon', __( 'Today', 'tickera-event-ticketing-system' ) );
			}
			if ( 1 === $days ) {
				return array( 'soon', __( 'Tomorrow', 'tickera-event-ticketing-system' ) );
			}
			/* translators: %d: number of days until the event */
			return array( $days <= 14 ? 'soon' : 'later', sprintf( _n( 'In %d day', 'In %d days', $days, 'tickera-event-ticketing-system' ), $days ) );
		}

		public static function column( $name, $post_id ) {
			if ( 'tc26_when' === $name ) {
				$d = self::dates( $post_id );
				$s = $d['s'];
				$e = $d['e'];
				$loc = (string) get_post_meta( $post_id, 'event_location', true );
				if ( '' !== (string) $d['note'] ) {
					$loc = $loc ? $d['note'] . ' · ' . $loc : $d['note'];
				}
				if ( ! $s ) {
					echo '<span class="tc26-muted">' . esc_html__( 'No date set', 'tickera-event-ticketing-system' ) . '</span>';
					return;
				}
				list( $state, $label ) = self::relative( $s, $e );
				$tf    = get_option( 'time_format' );
				$same  = $e && gmdate( 'Ymd', $s ) === gmdate( 'Ymd', $e );
				$range = date_i18n( 'l', $s ) . ' · ' . date_i18n( $tf, $s );
				if ( $e ) {
					$range .= $same ? ' – ' . date_i18n( $tf, $e ) : ' – ' . date_i18n( 'M j, ' . $tf, $e );
				}
				printf(
					'<div class="tc26-when"><span class="tc26-tile %1$s"><b>%2$s</b>%3$s<i>%7$s</i></span><div><span class="tc26-range">%4$s</span>%5$s<span class="tc26-badge %1$s">%6$s</span></div></div>',
					esc_attr( $state ),
					esc_html( date_i18n( 'j', $s ) ),
					esc_html( date_i18n( 'M', $s ) ),
					esc_html( $range ),
					$loc ? '<span class="tc26-loc">' . esc_html( $loc ) . '</span>' : '',
					esc_html( $label ),
					esc_html( date_i18n( 'Y', $s ) )
				);
			}
			if ( 'tc26_sales' === $name ) {
				$x = self::sales( $post_id );
				if ( null === $x['left'] ) {
					/* translators: %s: number of tickets sold */
					printf( '<div class="tc26-sales"><b>%s</b><span>%s</span></div>', esc_html( number_format_i18n( $x['sold'] ) ), esc_html( isset( $x['label'] ) ? $x['label'] : __( 'sold · no limit', 'tickera-event-ticketing-system' ) ) );
					return;
				}
				$total = $x['sold'] + $x['left'];
				$pct   = $total ? min( 100, round( $x['sold'] / $total * 100 ) ) : 0;
				printf(
					'<div class="tc26-sales"><b>%1$s</b><span>/ %2$s</span><em>%3$s%%</em><i class="tc26-bar %4$s"><u style="width:%3$s%%"></u></i></div>',
					esc_html( number_format_i18n( $x['sold'] ) ),
					esc_html( number_format_i18n( $total ) ),
					esc_html( $pct ),
					$pct >= 100 ? 'full' : ( $pct >= 80 ? 'hot' : '' )
				);
			}
			if ( 'tc26_shortcode' === $name ) {
				$code = tickera_apply_filters( 'tickera_event_shortcode_column', '[tc_event id="' . (int) $post_id . '"]', $post_id );
				printf( '<button type="button" class="tc26-code" data-code="%1$s" title="%3$s" aria-label="%3$s"><code>%2$s</code><span aria-hidden="true"></span></button>', esc_attr( $code ), esc_html( $code ), esc_attr__( 'Copy shortcode', 'tickera-event-ticketing-system' ) );
			}
		}

		public static function row_actions( $actions, $post ) {
			if ( 'tc_events' !== $post->post_type ) {
				return $actions;
			}
			$x   = self::sales( $post->ID );
			$url = add_query_arg( array( 'post_type' => 'tc_tickets_instances', 'tc_event_filter' => $post->ID ), admin_url( 'edit.php' ) );
			/* translators: %s: number of attendees */
			$actions = array( 'tc26_attendees' => '<a href="' . esc_url( $url ) . '">' . esc_html( sprintf( __( 'Attendees (%s)', 'tickera-event-ticketing-system' ), number_format_i18n( $x['sold'] ) ) ) . '</a>' ) + $actions;
			$stats   = self::analytics_url( $post->ID );
			if ( $stats ) {
				$actions = array_slice( $actions, 0, 1, true ) + array( 'tc26_analytics' => '<a href="' . esc_url( $stats ) . '">' . esc_html__( 'Analytics', 'tickera-event-ticketing-system' ) . '</a>' ) + array_slice( $actions, 1, null, true );
			}
			return $actions;
		}

		/**
		 * Link to Analytics (of one event), or '' when the screen is not there or the user cannot open it.
		 *
		 * @param int $event_id Event ID, 0 = all events.
		 * @return string
		 */
		private static function analytics_url( $event_id = 0 ) {
			if ( ! class_exists( '\Tickera\TC_Analytics_Page' ) || ! ( current_user_can( 'manage_orders_cap' ) || current_user_can( 'manage_options' ) ) ) {
				return '';
			}
			return add_query_arg( array_filter( array( 'post_type' => 'tc_events', 'page' => 'tc_analytics', 'event_id' => (int) $event_id ) ), admin_url( 'edit.php' ) );
		}

		public static function summary() {
			if ( ! self::is_screen() ) {
				return;
			}
			$ids = get_posts( array(
				'post_type'      => 'tc_events',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			) );
			_prime_post_caches( $ids, false, true );
			self::prime( $ids );
			$now = current_time( 'timestamp' );
			$upcoming = 0;
			$sold     = 0;
			$next     = null;
			foreach ( $ids as $id ) {
				$s = strtotime( (string) get_post_meta( $id, 'event_date_time', true ) );
				$e = strtotime( (string) get_post_meta( $id, 'event_end_date_time', true ) );
				$x = self::sales( $id );
				$sold += $x['sold'];
				if ( ( $e ? $e : $s ) >= $now ) {
					$upcoming++;
					if ( $s && $s >= $now && ( ! $next || $s < $next[1] ) ) {
						$next = array( $id, $s );
					}
				}
			}
			echo '<div class="tc26-stats">';
			printf( '<div><span>%s</span><b>%s</b></div>', esc_html__( 'Upcoming events', 'tickera-event-ticketing-system' ), esc_html( number_format_i18n( $upcoming ) ) );
			$stats = self::analytics_url();
			if ( $stats ) {
				printf( '<div class="tc26-sold"><span>%1$s</span><b>%2$s</b><small><a href="%3$s">%4$s</a></small></div>', esc_html__( 'Tickets sold, all events', 'tickera-event-ticketing-system' ), esc_html( number_format_i18n( $sold ) ), esc_url( $stats ), esc_html__( 'View analytics', 'tickera-event-ticketing-system' ) . ' &rarr;' );
			} else {
				printf( '<div><span>%s</span><b>%s</b></div>', esc_html__( 'Tickets sold, all events', 'tickera-event-ticketing-system' ), esc_html( number_format_i18n( $sold ) ) );
			}
			if ( $next ) {
				list( , $label ) = self::relative( $next[1], 0 );
				printf(
					'<div class="tc26-next"><span>%1$s</span><a href="%2$s"><b>%3$s</b></a><small>%4$s · %5$s</small></div>',
					esc_html__( 'Next event', 'tickera-event-ticketing-system' ),
					esc_url( get_edit_post_link( $next[0], 'raw' ) ),
					esc_html( html_entity_decode( get_the_title( $next[0] ), ENT_QUOTES, get_bloginfo( 'charset' ) ) ),
					esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next[1] ) ),
					esc_html( $label )
				);
			} else {
				printf( '<div class="tc26-next"><span>%s</span><b>%s</b></div>', esc_html__( 'Next event', 'tickera-event-ticketing-system' ), esc_html__( 'Nothing scheduled', 'tickera-event-ticketing-system' ) );
			}
			echo '</div>';
		}
	}

	TC_Events_2026::init();
}
