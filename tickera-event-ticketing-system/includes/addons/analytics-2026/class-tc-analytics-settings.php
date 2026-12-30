<?php
/**
 * Analytics settings: what is tracked on the front end, alerts and the weekly report.
 * Alerts and the report are off until an admin turns them on, so an update never
 * starts sending e-mails on its own.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Settings' ) ) {

	class TC_Analytics_Settings {

		const OPTION = 'tc_analytics_settings';

		/** @var array|null */
		protected static $cache = null;

		/** Defaults. */
		public static function defaults() {
			return array(
				'track_views'    => 1,
				'track_source'   => 1,
				'alerts'         => 0,
				'alert_stalled'  => 1,
				'alert_low'      => 1,
				'alert_soldout'  => 1,
				'alert_gateway'  => 1,
				'stall_days'     => 3,
				'low_pct'        => 10,
				'report_weekly'  => 0,
				'report_day'     => 1,
				'recipients'     => '',
			);
		}

		/** All settings. */
		public static function all() {
			if ( null === self::$cache ) {
				$saved       = get_option( self::OPTION, array() );
				self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
			}
			return self::$cache;
		}

		/** One setting. */
		public static function get( $key ) {
			$all = self::all();
			return isset( $all[ $key ] ) ? $all[ $key ] : null;
		}

		/** E-mail addresses for alerts and reports (the site admin when none is set). */
		public static function recipients() {
			$list = array();
			foreach ( preg_split( '/[\s,;]+/', (string) self::get( 'recipients' ) ) as $e ) {
				$e = sanitize_email( $e );
				if ( is_email( $e ) ) {
					$list[] = $e;
				}
			}
			return $list ? array_values( array_unique( $list ) ) : array( get_option( 'admin_email' ) );
		}

		public static function init() {
			add_action( 'admin_post_tc_analytics_settings', array( __CLASS__, 'save' ) );
		}

		/** Save the form. */
		public static function save() {
			check_admin_referer( 'tc_analytics_settings' );
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'tickera-event-ticketing-system' ), 403 );
			}
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
			$in  = wp_unslash( $_POST );
			$out = array();
			foreach ( array( 'track_views', 'track_source', 'alerts', 'alert_stalled', 'alert_low', 'alert_soldout', 'alert_gateway', 'report_weekly' ) as $k ) {
				$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
			}
			$out['stall_days'] = isset( $in['stall_days'] ) ? max( 1, min( 60, absint( $in['stall_days'] ) ) ) : 3;
			$out['low_pct']    = isset( $in['low_pct'] ) ? max( 1, min( 90, absint( $in['low_pct'] ) ) ) : 10;
			$out['report_day'] = isset( $in['report_day'] ) ? max( 0, min( 6, absint( $in['report_day'] ) ) ) : 1;
			$emails            = array();
			foreach ( preg_split( '/[\s,;]+/', isset( $in['recipients'] ) ? (string) $in['recipients'] : '' ) as $e ) {
				$e = sanitize_email( $e );
				if ( is_email( $e ) ) {
					$emails[] = $e;
				}
			}
			$out['recipients'] = implode( ', ', array_unique( $emails ) );
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			update_option( self::OPTION, $out, false );
			self::$cache = null;
			TC_Analytics_Alerts::schedule();
			$back = add_query_arg( array( 'post_type' => 'tc_events', 'page' => TC_Analytics_Page::SLUG, 'tab' => 'settings', 'saved' => 1 ), admin_url( 'edit.php' ) );
			wp_safe_redirect( $back );
			exit;
		}
	}
}
