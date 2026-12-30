<?php
/**
 * Tickera Attendees 2026 — attendee detail drawer.
 *
 * Bundled internal module (loaded via TC::load_tc_addons). On the
 * Attendees & Tickets list, clicking an attendee opens a side drawer with
 * everything about that ticket in one place: ticket and event, order and
 * buyer, custom form answers (via the same filter the check-in apps use),
 * check-in history, and actions (manual check-in, download, open order).
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Attendees_2026' ) ) {

	class TC_Attendees_2026 {

		const NONCE = 'tc_attendees_2026';

		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
			add_action( 'wp_ajax_tc_2026_attendee', array( __CLASS__, 'ajax_details' ) );
			add_action( 'wp_ajax_tc_2026_attendee_checkin', array( __CLASS__, 'ajax_checkin' ) );
			add_filter( 'manage_tc_tickets_instances_posts_columns', array( __CLASS__, 'columns' ), 30 );
			add_action( 'manage_tc_tickets_instances_posts_custom_column', array( __CLASS__, 'column' ), 20, 2 );
			add_filter( 'manage_edit-tc_tickets_instances_sortable_columns', array( __CLASS__, 'sortable' ), 30 );
			add_filter( 'list_table_primary_column', array( __CLASS__, 'primary' ), 10, 2 );
			add_action( 'all_admin_notices', array( __CLASS__, 'summary' ) );
			add_action( 'add_meta_boxes_tc_tickets_instances', array( __CLASS__, 'edit_box' ), 5 );
		}

		private static function is_list_screen() {
			global $pagenow, $typenow;
			return 'edit.php' === $pagenow && 'tc_tickets_instances' === $typenow;
		}

		public static function enqueue() {
			global $pagenow, $typenow;
			$base = plugin_dir_url( __FILE__ ) . 'assets/';
			$dir  = plugin_dir_path( __FILE__ ) . 'assets/';
			if ( 'post.php' === $pagenow && 'tc_tickets_instances' === $typenow ) {
				wp_enqueue_style( 'tc-attendees-2026', $base . 'attendees-2026.css', array(), filemtime( $dir . 'attendees-2026.css' ) );
				return;
			}
			if ( ! self::is_list_screen() ) {
				return;
			}
			wp_enqueue_style( 'tc-attendees-2026', $base . 'attendees-2026.css', array(), filemtime( $dir . 'attendees-2026.css' ) );
			wp_enqueue_script( 'tc-attendees-2026', $base . 'attendees-2026.js', array(), filemtime( $dir . 'attendees-2026.js' ), true );
			wp_localize_script( 'tc-attendees-2026', 'tcAttendees2026', array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( self::NONCE ),
				'i18n'  => array(
					'loading'      => __( 'Loading…', 'tickera-event-ticketing-system' ),
					'error'        => __( 'Could not load this attendee.', 'tickera-event-ticketing-system' ),
					'checkinError' => __( 'The check-in did not go through. Please try again.', 'tickera-event-ticketing-system' ),
					'ticket'       => __( 'Ticket', 'tickera-event-ticketing-system' ),
					'event'        => __( 'Event', 'tickera-event-ticketing-system' ),
					'ticketType'   => __( 'Ticket type', 'tickera-event-ticketing-system' ),
					'ticketCode'   => __( 'Ticket code', 'tickera-event-ticketing-system' ),
					'email'        => __( 'Attendee email', 'tickera-event-ticketing-system' ),
					'checkin'      => __( 'Check-in', 'tickera-event-ticketing-system' ),
					'notChecked'   => __( 'Not checked in', 'tickera-event-ticketing-system' ),
					'order'        => __( 'Order', 'tickera-event-ticketing-system' ),
					'status'       => __( 'Status', 'tickera-event-ticketing-system' ),
					'buyer'        => __( 'Buyer', 'tickera-event-ticketing-system' ),
					'gateway'      => __( 'Payment', 'tickera-event-ticketing-system' ),
					'date'         => __( 'Date', 'tickera-event-ticketing-system' ),
					'answers'      => __( 'Form answers', 'tickera-event-ticketing-system' ),
					'noAnswers'    => __( 'No form answers for this ticket.', 'tickera-event-ticketing-system' ),
					'history'      => __( 'Check-in history', 'tickera-event-ticketing-system' ),
					'noHistory'    => __( 'This ticket has not been scanned yet.', 'tickera-event-ticketing-system' ),
					'checkinBtn'   => __( 'Check in manually', 'tickera-event-ticketing-system' ),
					'checkedIn'    => __( 'Checked in', 'tickera-event-ticketing-system' ),
					'download'     => __( 'Download ticket', 'tickera-event-ticketing-system' ),
					'openOrder'    => __( 'Open order', 'tickera-event-ticketing-system' ),
					'edit'         => __( 'Edit attendee', 'tickera-event-ticketing-system' ),
					'close'        => __( 'Close', 'tickera-event-ticketing-system' ),
					'byAdmin'      => __( 'admin', 'tickera-event-ticketing-system' ),
					'apiKey'       => __( 'API key', 'tickera-event-ticketing-system' ),
					'checkinIn'    => __( 'In', 'tickera-event-ticketing-system' ),
					'checkinOut'   => __( 'Out', 'tickera-event-ticketing-system' ),
					'copy'         => __( 'Copy', 'tickera-event-ticketing-system' ),
					'copied'       => __( 'Copied', 'tickera-event-ticketing-system' ),
				),
			) );
		}

		/**
		 * Collects everything the drawer shows for one ticket instance.
		 */
		/* ------------------------------------------------------------------
		 * List table: richer, calmer columns.
		 * ------------------------------------------------------------------ */

		private static $map = array(
			'owner_name'     => 'tc26_attendee',
			'ticket_type_id' => 'tc26_ticket',
			'event_ID'       => 'tc26_event',
			'post_parent'    => 'tc26_order',
			'ID'             => 'tc26_checkin',
			'ticket_links'   => 'tc26_links',
		);
		private static $merged = array( 'ticket_code', 'order_status' );
		private static $rows = array();

		public static function columns( $columns ) {
			$labels = array(
				'tc26_attendee' => __( 'Attendee', 'tickera-event-ticketing-system' ),
				'tc26_ticket'   => __( 'Ticket', 'tickera-event-ticketing-system' ),
				'tc26_event'    => __( 'Event', 'tickera-event-ticketing-system' ),
				'tc26_order'    => __( 'Order', 'tickera-event-ticketing-system' ),
				'tc26_checkin'  => __( 'Check-in', 'tickera-event-ticketing-system' ),
				'tc26_links'    => '<span class="screen-reader-text">' . __( 'Ticket', 'tickera-event-ticketing-system' ) . '</span>',
			);
			$out = array();
			$links = false;
			foreach ( $columns as $key => $label ) {
				if ( in_array( $key, self::$merged, true ) ) {
					continue;
				}
				if ( isset( self::$map[ $key ] ) ) {
					if ( 'ticket_links' === $key ) {
						$links = true;
						continue;
					}
					$out[ self::$map[ $key ] ] = $labels[ self::$map[ $key ] ];
					continue;
				}
				$out[ $key ] = $label;
			}
			if ( $links ) {
				$out['tc26_links'] = $labels['tc26_links'];
			}
			return $out;
		}

		public static function sortable( $columns ) {
			foreach ( self::$map as $old => $new ) {
				if ( isset( $columns[ $old ] ) ) {
					$columns[ $new ] = $columns[ $old ];
					unset( $columns[ $old ] );
				}
			}
			return $columns;
		}

		public static function primary( $column, $screen ) {
			return 'edit-tc_tickets_instances' === $screen ? 'tc26_attendee' : $column;
		}

		private static function row( $id ) {
			if ( isset( self::$rows[ $id ] ) ) {
				return self::$rows[ $id ];
			}
			$first = (string) get_post_meta( $id, 'first_name', true );
			$last  = (string) get_post_meta( $id, 'last_name', true );
			$type_id  = (int) get_post_meta( $id, 'ticket_type_id', true );
			$event_id = 0;
			if ( $type_id && class_exists( '\Tickera\TC_Ticket' ) ) {
				$type     = new TC_Ticket( $type_id );
				$event_id = (int) $type->get_ticket_event( $type_id );
				/* A WooCommerce variation keeps the event on its parent product. */
				$parent = $event_id ? 0 : (int) wp_get_post_parent_id( $type_id );
				if ( $parent ) {
					$event_id = (int) $type->get_ticket_event( $parent );
				}
			}
			$order_id = (int) wp_get_post_parent_id( $id );
			$cart     = $order_id ? get_post_meta( $order_id, 'tc_cart_info', true ) : array();
			$buyer    = ( is_array( $cart ) && isset( $cart['buyer_data'] ) && is_array( $cart['buyer_data'] ) ) ? $cart['buyer_data'] : array();
			$order    = null;
			if ( $order_id ) {
				$order = self::order_data( $order_id, null, $cart, array(), $buyer, tickera_get_order_statuses(), get_post_status( $order_id ) );
			}
			$checks = get_post_meta( $id, 'tc_checkins', true );
			$checks = is_array( $checks ) ? array_values( array_filter( $checks, 'is_array' ) ) : array();
			// Only check-ins that went through count (a refused scan is in the log too).
			$pass_name = tickera_apply_filters( 'tickera_checkin_status_name', 'Pass' );
			$passes = 0;
			$refused = 0;
			$last_in = '';
			foreach ( $checks as $c ) {
				$ok = isset( $c['status'] ) && ( 'Pass' === $c['status'] || $pass_name === $c['status'] );
				if ( ! $ok ) {
					$refused++;
					continue;
				}
				if ( ! isset( $c['direction'] ) || 'out' !== $c['direction'] ) {
					$passes++;
					$last_in = isset( $c['date_checked'] ) ? tickera_format_date( $c['date_checked'], false, false ) : '';
				}
			}
			$ev_dt = $event_id ? get_post_meta( $event_id, 'event_date_time', true ) : '';
			/** This filter is documented below in attendee_data(). */
			$ev_dt = (string) apply_filters( 'tickera_ticket_instance_event_date', (string) $ev_dt, (int) $id, (int) $event_id );
			self::$rows[ $id ] = array(
				'name'    => self::attendee_name( $first . ' ' . $last, $order ),
				'email'   => (string) get_post_meta( $id, 'owner_email', true ),
				'code'    => (string) get_post_meta( $id, 'ticket_code', true ),
				'type'    => $type_id ? self::plain( get_the_title( $type_id ) ) : '',
				'event'   => $event_id ? self::plain( get_the_title( $event_id ) ) : '',
				'event_id' => $event_id,
				'date'    => $ev_dt ? date_i18n( get_option( 'date_format' ), strtotime( $ev_dt ) ) : '',
				'order'   => $order,
				'checks'  => $passes,
				'refused' => $refused,
				'last_in' => $last_in,
			);
			return self::$rows[ $id ];
		}

		/**
		 * Name of the API key a scan came from, and a link to it for those who may edit API keys.
		 *
		 * @param int $key_id API key ID (0 = WordPress admin).
		 * @return array api_key_name, api_key_link.
		 */
		private static function api_key_info( $key_id ) {
			static $cache = array();
			if ( ! $key_id ) {
				return array( 'api_key_name' => '', 'api_key_link' => '' );
			}
			if ( ! isset( $cache[ $key_id ] ) ) {
				$post = get_post( $key_id );
				if ( ! $post || 'tc_api_keys' !== $post->post_type ) {
					/* translators: %d: API key ID */
					$cache[ $key_id ] = array( 'api_key_name' => sprintf( __( 'API key #%d (deleted)', 'tickera-event-ticketing-system' ), $key_id ), 'api_key_link' => '' );
				} else {
					$name = trim( (string) get_post_meta( $key_id, 'api_key_name', true ) );
					$name = '' !== $name ? $name : ( trim( $post->post_title ) ? $post->post_title : sprintf( 'API key #%d', $key_id ) );
					global $tc;
					$link = ( current_user_can( 'manage_options' ) || current_user_can( 'edit_api_key_cap' ) ) && isset( $tc->name )
						? admin_url( 'edit.php?post_type=tc_events&page=' . $tc->name . '_settings&tab=api&action=edit&ID=' . $key_id )
						: '';
					$cache[ $key_id ] = array( 'api_key_name' => self::plain( $name ), 'api_key_link' => $link );
				}
			}
			return $cache[ $key_id ];
		}

		private static function initials( $name ) {
			$parts = preg_split( '/\s+/u', trim( $name ) );
			$a = isset( $parts[0] ) ? mb_substr( $parts[0], 0, 1 ) : '';
			$b = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
			return mb_strtoupper( $a . $b );
		}

		/** Text of the original column (other add-ons such as Seating Charts append to it). */
		private static function original( $col, $id ) {
			ob_start();
			do_action( 'manage_tc_tickets_instances_posts_custom_column', $col, $id );
			return trim( self::plain( preg_replace( '/<div class="row-actions".*$/s', '', ob_get_clean() ) ) );
		}

		public static function column( $name, $id ) {
			if ( 0 !== strpos( $name, 'tc26_' ) ) {
				return;
			}
			$r = self::row( $id );
			if ( 'tc26_ticket' === $name ) {
				$orig = self::original( 'ticket_type_id', $id );
				if ( '' !== $orig ) {
					$r['type'] = $orig;
				}
			}
			switch ( $name ) {
				case 'tc26_attendee':
					$label = $r['name'] ? $r['name'] : __( 'Unnamed attendee', 'tickera-event-ticketing-system' );
					$hue   = abs( crc32( $r['email'] ? $r['email'] : $label ) ) % 360;
					printf(
						'<div class="tc26-person"><span class="tc26-av" style="--h:%1$d" aria-hidden="true">%2$s</span><span class="tc26-who"><a class="row-title" href="%3$s">%4$s</a>%5$s</span></div>',
						(int) $hue,
						esc_html( self::initials( $label ) ),
						esc_url( get_edit_post_link( $id ) ),
						esc_html( $label ),
						$r['email'] ? '<span class="tc26-sub">' . esc_html( $r['email'] ) . '</span>' : ''
					);
					break;
				case 'tc26_ticket':
					printf( '<span class="tc26-main">%1$s</span>%2$s', esc_html( $r['type'] ? $r['type'] : '—' ), $r['code'] ? '<code class="tc26-code-sm">' . esc_html( $r['code'] ) . '</code>' : '' );
					break;
				case 'tc26_event':
					if ( ! $r['event'] ) {
						echo '<span class="tc26-sub">—</span>';
						break;
					}
					printf( '<a class="tc26-main tc26-clamp" href="%1$s">%2$s</a>%3$s', esc_url( add_query_arg( array( 'post_type' => 'tc_tickets_instances', 'tc_event_filter' => $r['event_id'] ), admin_url( 'edit.php' ) ) ), esc_html( $r['event'] ), $r['date'] ? '<span class="tc26-sub">' . esc_html( $r['date'] ) . '</span>' : '' );
					break;
				case 'tc26_order':
					if ( ! $r['order'] ) {
						echo '<span class="tc26-sub">—</span>';
						break;
					}
					$o = $r['order'];
					printf( '<a class="tc26-main" href="%1$s">#%2$s</a><span class="tc26-pill s-%3$s">%4$s</span>', esc_url( $o['link'] ), esc_html( ltrim( (string) $o['number'], '#' ) ), esc_attr( sanitize_html_class( $o['state'] ) ), esc_html( $o['status'] ) );
					break;
				case 'tc26_checkin':
					if ( $r['checks'] ) {
						printf(
							'<span class="tc26-in yes">%1$s</span><span class="tc26-sub">%2$s</span>',
							esc_html( $r['checks'] > 1 ? sprintf( /* translators: %d: number of check-ins */ __( 'Checked in · %d×', 'tickera-event-ticketing-system' ), $r['checks'] ) : __( 'Checked in', 'tickera-event-ticketing-system' ) ),
							esc_html( $r['last_in'] )
						);
					} else {
						echo '<span class="tc26-in">' . esc_html__( 'Not checked in', 'tickera-event-ticketing-system' ) . '</span>';
						if ( ! empty( $r['refused'] ) ) {
							/* translators: %d: number of refused scans */
							echo '<span class="tc26-sub">' . esc_html( sprintf( _n( '%d refused scan', '%d refused scans', (int) $r['refused'], 'tickera-event-ticketing-system' ), (int) $r['refused'] ) ) . '</span>';
						}
					}
					break;
				case 'tc26_links':
					ob_start();
					do_action( 'manage_tc_tickets_instances_posts_custom_column', 'ticket_links', $id );
					$html = ob_get_clean();
					preg_match_all( '/href="([^"]+)"/', $html, $m );
					$view = isset( $m[1][0] ) ? html_entity_decode( $m[1][0] ) : '';
					$down = isset( $m[1][1] ) ? html_entity_decode( $m[1][1] ) : '';
					echo '<span class="tc26-icons">';
					if ( $view ) {
						printf( '<a class="tc26-ic" href="%1$s" target="_blank" rel="noopener" title="%2$s" aria-label="%2$s"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></a>', esc_url( $view ), esc_attr__( 'View ticket', 'tickera-event-ticketing-system' ) );
					}
					if ( $down ) {
						printf( '<a class="tc26-ic" href="%1$s" title="%2$s" aria-label="%2$s"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg></a>', esc_url( $down ), esc_attr__( 'Download ticket (PDF)', 'tickera-event-ticketing-system' ) );
					}
					echo '</span>';
					break;
			}
		}

		/** Attendee card on the edit (check-in details) screen. */
		public static function edit_box( $post ) {
			add_meta_box( 'tc26-attendee-card', __( 'Attendee', 'tickera-event-ticketing-system' ), array( __CLASS__, 'edit_card' ), 'tc_tickets_instances', 'normal', 'high' );
		}

		public static function edit_card( $post ) {
			$a = self::attendee_data( $post->ID );
			if ( ! $a ) {
				return;
			}
			$orig = self::original( 'ticket_type_id', $post->ID );
			if ( '' !== $orig ) {
				$a['type'] = $orig;
			}
			$hue = abs( crc32( $a['email'] ? $a['email'] : $a['name'] ) ) % 360;
			$o   = $a['order'];
			echo '<div class="tc26-card">';
			printf(
				'<div class="tc26-card-head"><span class="tc26-av tc26-av-lg" style="--h:%1$d" aria-hidden="true">%2$s</span><div class="tc26-card-who"><b>%3$s</b>%4$s</div><span class="tc26-in%5$s">%6$s</span></div>',
				(int) $hue,
				esc_html( self::initials( $a['name'] ) ),
				esc_html( $a['name'] ),
				$a['email'] ? '<a href="mailto:' . esc_attr( $a['email'] ) . '">' . esc_html( $a['email'] ) . '</a>' : '',
				$a['checkins'] ? ' yes' : '',
				esc_html( $a['checkins'] ? __( 'Checked in', 'tickera-event-ticketing-system' ) : __( 'Not checked in', 'tickera-event-ticketing-system' ) )
			);
			echo '<dl class="tc26-facts">';
			printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html__( 'Ticket type', 'tickera-event-ticketing-system' ), esc_html( $a['type'] ? $a['type'] : '—' ) );
			printf( '<div><dt>%s</dt><dd><code>%s</code></dd></div>', esc_html__( 'Ticket code', 'tickera-event-ticketing-system' ), esc_html( $a['code'] ) );
			printf( '<div><dt>%s</dt><dd>%s%s</dd></div>', esc_html__( 'Event', 'tickera-event-ticketing-system' ), $a['event_link'] ? '<a href="' . esc_url( $a['event_link'] ) . '">' . esc_html( $a['event'] ) . '</a>' : esc_html( $a['event'] ? $a['event'] : '—' ), $a['event_date'] ? '<small>' . esc_html( $a['event_date'] ) . '</small>' : '' );
			if ( $o ) {
				printf( '<div><dt>%s</dt><dd><a href="%s">#%s</a> <span class="tc26-pill s-%s">%s</span>%s</dd></div>', esc_html__( 'Order', 'tickera-event-ticketing-system' ), esc_url( $o['link'] ), esc_html( ltrim( (string) $o['number'], '#' ) ), esc_attr( sanitize_html_class( $o['state'] ) ), esc_html( $o['status'] ), $o['buyer'] ? '<small>' . esc_html( sprintf( /* translators: %s: buyer name */ __( 'Bought by %s', 'tickera-event-ticketing-system' ), $o['buyer'] ) ) . ( $o['date'] ? ' · ' . esc_html( $o['date'] ) : '' ) . '</small>' : '' );
			}
			echo '</dl>';
			if ( $a['answers'] ) {
				echo '<h4 class="tc26-card-sub">' . esc_html__( 'Form answers', 'tickera-event-ticketing-system' ) . '</h4><dl class="tc26-facts tc26-answers">';
				foreach ( $a['answers'] as $ans ) {
					printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $ans[0] ), esc_html( '' !== $ans[1] ? $ans[1] : '—' ) );
				}
				echo '</dl>';
			}
			echo '<div class="tc26-card-actions">';
			if ( $a['download'] ) {
				printf( '<a class="button button-primary" href="%s">%s</a>', esc_url( $a['download'] ), esc_html__( 'Download ticket', 'tickera-event-ticketing-system' ) );
			}
			if ( $o ) {
				printf( '<a class="button" href="%s">%s</a>', esc_url( $o['link'] ), esc_html__( 'Open order', 'tickera-event-ticketing-system' ) );
			}
			echo '</div></div>';
		}

		/** Summary strip: attendees and check-ins for the current filters. */
		public static function summary() {
			if ( ! self::is_list_screen() ) {
				return;
			}
			global $wp_query;
			$total = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
			$vars  = isset( $wp_query->query_vars ) ? $wp_query->query_vars : array();
			$vars['fields']         = 'ids';
			$vars['posts_per_page'] = 1;
			$vars['paged']          = 1;
			$vars['no_found_rows']  = false;
			$mq = isset( $vars['meta_query'] ) && is_array( $vars['meta_query'] ) ? $vars['meta_query'] : array();
			$in = null;
			if ( tickera_checked_in_flags_ready() ) {
				// Each ticket carries the same fact as an indexed flag, so the count does not scan the
				// serialized check-in log of every ticket on the site.
				$flag_mq = $mq;
				$flag_mq[] = array( 'key' => '_tc_checked_in', 'value' => '1', 'compare' => '=' );
				$flag_vars = $vars;
				$flag_vars['meta_query'] = $flag_mq;
				$flag_query = new \WP_Query( $flag_vars );
				$in = (int) $flag_query->found_posts;
			} else {
				// The flags are still being built on this site: count from the records for now and
				// build the next batch (one page view walks 1000 tickets).
				tickera_checked_in_flags_backfill_batch( 1000 );
				// A ticket with a check-in that went through (refused scans are in the same log).
				$mq[] = array( 'key' => 'tc_checkins', 'value' => '"' . tickera_apply_filters( 'tickera_checkin_status_name', 'Pass' ) . '"', 'compare' => 'LIKE' );
				$vars['meta_query'] = $mq;
				$q   = new \WP_Query( $vars );
				$in  = (int) $q->found_posts;
			}
			$pct = $total ? round( $in / $total * 100 ) : 0;
			$event = isset( $_GET['tc_event_filter'] ) ? (int) $_GET['tc_event_filter'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="tc26-stats tc26-att-stats">';
			printf( '<div><span>%s</span><b>%s</b>%s</div>', esc_html__( 'Attendees', 'tickera-event-ticketing-system' ), esc_html( number_format_i18n( $total ) ), $event ? '<small>' . esc_html( self::plain( get_the_title( $event ) ) ) . '</small>' : '<small>' . esc_html__( 'All events', 'tickera-event-ticketing-system' ) . '</small>' );
			printf( '<div><span>%s</span><b>%s</b><small>%s</small></div>', esc_html__( 'Checked in', 'tickera-event-ticketing-system' ), esc_html( number_format_i18n( $in ) ), esc_html( sprintf( /* translators: %s: percent */ __( '%s%% of attendees', 'tickera-event-ticketing-system' ), number_format_i18n( $pct ) ) ) );
			printf( '<div><span>%s</span><b>%s</b><i class="tc26-bar"><u style="width:%d%%"></u></i></div>', esc_html__( 'Not checked in yet', 'tickera-event-ticketing-system' ), esc_html( number_format_i18n( max( 0, $total - $in ) ) ), (int) $pct );
			echo '</div>';
		}

		private static function attendee_data( $id ) {
			$instance = new TC_Ticket_Instance( $id );
			if ( empty( $instance->details ) || 'tc_tickets_instances' !== get_post_type( $id ) ) {
				return null;
			}
			$d = $instance->details;

			$type_id  = isset( $d->ticket_type_id ) ? (int) $d->ticket_type_id : 0;
			$type     = new TC_Ticket( $type_id );
			$event_id = $type_id ? (int) $type->get_ticket_event( $type_id ) : 0;
			$event_dt = $event_id ? get_post_meta( $event_id, 'event_date_time', true ) : '';
			/**
			 * Event start date shown for one ticket ("Y-m-d H:i"). Add-ons can
			 * return the ticket's own date, e.g. for a recurring event.
			 *
			 * @param string $event_dt    Event start date.
			 * @param int    $instance_id Ticket instance ID.
			 * @param int    $event_id    Event ID.
			 */
			$event_dt = (string) apply_filters( 'tickera_ticket_instance_event_date', (string) $event_dt, (int) $id, (int) $event_id );

			$order_id = (int) wp_get_post_parent_id( $id );
			$order    = $order_id ? new TC_Order( $order_id ) : null;
			$cart     = $order_id ? get_post_meta( $order_id, 'tc_cart_info', true ) : array();
			$pay      = $order_id ? get_post_meta( $order_id, 'tc_payment_info', true ) : array();
			$buyer    = isset( $cart['buyer_data'] ) ? $cart['buyer_data'] : array();
			$statuses = tickera_get_order_statuses();
			$o_status = $order_id ? get_post_status( $order_id ) : '';

			$answers = array();
			if ( $order ) {
				$answers = tickera_apply_filters( 'tickera_checkin_custom_fields', array(), $id, $event_id, $order, $type );
			}
			$answers = tickera_apply_filters( 'tickera_attendee_drawer_answers', is_array( $answers ) ? $answers : array(), $id );

			$history = array();
			foreach ( (array) $instance->get_ticket_checkins() as $c ) {
				if ( ! is_array( $c ) ) {
					continue;
				}
				$history[] = array(
					'date'      => isset( $c['date_checked'] ) ? tickera_format_date( $c['date_checked'], false, false ) : '',
					'status'    => isset( $c['status'] ) ? (string) $c['status'] : '',
					'direction' => ( isset( $c['direction'] ) && 'out' === $c['direction'] ) ? 'out' : 'in',
					'api_key'   => isset( $c['api_key_id'] ) ? (int) $c['api_key_id'] : 0,
				);
				$history[ count( $history ) - 1 ] += self::api_key_info( isset( $c['api_key_id'] ) ? (int) $c['api_key_id'] : 0 );
			}

			$download = '';
			if ( function_exists( 'tickera_get_ticket_download_link' ) ) {
				$html = tickera_get_ticket_download_link( '', '', $id, true );
				if ( $html && preg_match( '/href="([^"]+)"/', $html, $m ) ) {
					$download = html_entity_decode( $m[1] );
				}
			}

			$order_data = self::order_data( $order_id, $order, $cart, $pay, $buyer, $statuses, $o_status );
			$name       = self::attendee_name( ( isset( $d->first_name ) ? $d->first_name : '' ) . ' ' . ( isset( $d->last_name ) ? $d->last_name : '' ), $order_data );

			return array(
				'id'         => $id,
				'name'       => $name ? $name : __( 'Unnamed attendee', 'tickera-event-ticketing-system' ),
				'email'      => isset( $d->owner_email ) ? $d->owner_email : '',
				'code'       => isset( $d->ticket_code ) ? $d->ticket_code : '',
				'type'       => $type_id ? self::plain( get_the_title( $type_id ) ) : '',
				'event'      => $event_id ? self::plain( get_the_title( $event_id ) ) : '',
				'event_date' => $event_dt ? tickera_format_date( strtotime( $event_dt ), false, false ) : '',
				'event_link' => $event_id ? get_edit_post_link( $event_id, 'raw' ) : '',
				'location'   => $event_id ? self::plain( (string) get_post_meta( $event_id, 'event_location', true ) ) : '',
				'order'      => $order_data,
				'answers'    => array_values( array_map( function ( $a ) {
					$v = is_array( $a ) && isset( $a[1] ) ? $a[1] : '';
					return array( wp_strip_all_tags( is_array( $a ) && isset( $a[0] ) ? $a[0] : '' ), wp_strip_all_tags( is_array( $v ) ? implode( ', ', $v ) : (string) $v ) );
				}, $answers ) ),
				'history'    => $history,
				'checkins'   => (int) $instance->get_number_of_checkins(),
				'download'   => $download,
				'edit'       => get_edit_post_link( $id, 'raw' ),
				'can_checkin' => current_user_can( 'edit_post', $id ),
			);
		}

		/**
		 * Name shown for a ticket: the attendee's first and last name from the ticket. When the
		 * ticket has no name of its own (the checkout collected only the buyer's details), the
		 * buyer's name, as the old list showed it. Empty when neither is known.
		 *
		 * @param string     $attendee First name and last name from the ticket meta.
		 * @param array|null $order    Order data from order_data(), or null.
		 * @return string
		 */
		private static function attendee_name( $attendee, $order ) {
			$name = trim( self::plain( $attendee ) );
			if ( '' === $name && is_array( $order ) && isset( $order['buyer'] ) ) {
				$name = trim( self::plain( $order['buyer'] ) );
			}
			return $name;
		}

		private static function plain( $s ) {
			return html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		}

		/**
		 * Order block. Tickera's own orders are tc_orders posts; with Bridge for
		 * WooCommerce the parent is a WooCommerce order (HPOS or posts), so read it
		 * through the WooCommerce API when that is what we have.
		 */
		private static function order_data( $order_id, $order, $cart, $pay, $buyer, $statuses, $o_status ) {
			if ( ! $order_id ) {
				return null;
			}
			if ( function_exists( 'wc_get_order' ) && 'tc_orders' !== get_post_type( $order_id ) ) {
				$wc = wc_get_order( $order_id );
				if ( $wc ) {
					$created = $wc->get_date_created();
					$state   = 'wc-' . $wc->get_status();
					return array(
						'number'  => $wc->get_order_number(),
						'link'    => $wc->get_edit_order_url(),
						'status'  => wc_get_order_status_name( $wc->get_status() ),
						'state'   => $state,
						'buyer'   => trim( $wc->get_billing_first_name() . ' ' . $wc->get_billing_last_name() ),
						'email'   => $wc->get_billing_email(),
						'gateway' => $wc->get_payment_method_title(),
						'date'    => $created ? $created->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) : '',
						'source'  => 'woocommerce',
					);
				}
			}
			$date = isset( $order->details->tc_order_date ) ? (int) $order->details->tc_order_date : 0;
			return array(
				'number'  => self::plain( get_the_title( $order_id ) ),
				'link'    => get_edit_post_link( $order_id, 'raw' ),
				'status'  => isset( $statuses[ $o_status ] ) ? $statuses[ $o_status ] : $o_status,
				'state'   => $o_status,
				'buyer'   => trim( ( isset( $buyer['first_name_post_meta'] ) ? $buyer['first_name_post_meta'] : '' ) . ' ' . ( isset( $buyer['last_name_post_meta'] ) ? $buyer['last_name_post_meta'] : '' ) ),
				'email'   => isset( $buyer['email_post_meta'] ) ? $buyer['email_post_meta'] : '',
				'gateway' => isset( $pay['gateway_public_name'] ) ? $pay['gateway_public_name'] : ( isset( $cart['gateway_admin_name'] ) ? $cart['gateway_admin_name'] : '' ),
				'date'    => $date ? tickera_format_date( $date ) : '',
				'source'  => 'tickera',
			);
		}

		private static function guard( $id ) {
			check_ajax_referer( self::NONCE, 'nonce' );
			if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
				wp_send_json_error( array( 'message' => __( 'You are not allowed to view this attendee.', 'tickera-event-ticketing-system' ) ), 403 );
			}
		}

		public static function ajax_details() {
			$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
			self::guard( $id );
			$data = self::attendee_data( $id );
			if ( ! $data ) {
				wp_send_json_error( array( 'message' => __( 'Attendee not found.', 'tickera-event-ticketing-system' ) ), 404 );
			}
			wp_send_json_success( $data );
		}

		/**
		 * Records a manual check-in made from the admin, in the same format the
		 * check-in API uses (api_key_id 0 = WordPress admin). The same rules as the
		 * check-in apps apply; when one refuses, nothing is recorded and the reason
		 * is returned.
		 */
		public static function ajax_checkin() {
			$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
			self::guard( $id );
			if ( 'tc_tickets_instances' !== get_post_type( $id ) ) {
				wp_send_json_error( array( 'message' => __( 'Attendee not found.', 'tickera-event-ticketing-system' ) ), 404 );
			}
			$refusal = TC_Checkin_API::checkin_refusal( $id );
			if ( '' !== $refusal ) {
				wp_send_json_error( array( 'message' => $refusal, 'refused' => true ) );
			}
			$records = get_post_meta( $id, 'tc_checkins', true );
			$records = is_array( $records ) ? $records : array();
			$record  = tickera_apply_filters( 'tickera_new_checkin_array', array(
				'date_checked' => tickera_timestamp_to_local(),
				'status'       => tickera_apply_filters( 'tickera_checkin_status_name', 'Pass' ),
				'api_key_id'   => 0,
				'direction'    => 'in',
			) );
			$record['direction'] = 'in';
			$records[] = $record;
			tickera_do_action( 'tickera_before_checkin_array_update', $records );
			$records = tickera_apply_filters( 'tickera_all_attendee_checkin_records', $records );
			TC_Ticket_Instance::sort_attendance_records( $records );
			update_post_meta( $id, 'tc_checkins', $records );
			tickera_checked_in_flag_sync( $id, $records );
			tickera_do_action( 'tickera_after_checkin_array_update' );
			wp_send_json_success( self::attendee_data( $id ) );
		}
	}

	TC_Attendees_2026::init();
}
