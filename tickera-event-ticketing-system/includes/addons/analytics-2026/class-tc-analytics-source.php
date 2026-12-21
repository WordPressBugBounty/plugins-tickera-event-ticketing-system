<?php
/**
 * Analytics: where buyers come from, and how often event pages are seen.
 *
 * - Bridge for WooCommerce: WooCommerce's own order attribution is read as it is.
 * - Standalone (or Bridge with attribution turned off): a small script keeps the
 *   last source of the visit (utm, referring site, or direct) in a session cookie
 *   with no personal data, and it is saved on the order when it is placed.
 * - Event page views: one count per event, day and browser tab session, sent
 *   after the page is shown (works with page caching). No cookie, no IP, no user.
 *
 * Both can be turned off in Analytics > Settings. Nothing here can stop a page,
 * a checkout or an order: every step is wrapped and skipped on any error.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Tickera\TC_Analytics_Source' ) ) {

	class TC_Analytics_Source {

		/** Order meta (standalone orders, or WooCommerce orders without attribution). */
		const META = '_tc_analytics_source';

		/** Session cookie with the source of the visit. */
		const COOKIE = 'tc_src';

		public static function init() {
			add_action( 'wp_footer', array( __CLASS__, 'footer' ), 99 );
			add_action( 'wp_ajax_tc_analytics_view', array( __CLASS__, 'ajax_view' ) );
			add_action( 'wp_ajax_nopriv_tc_analytics_view', array( __CLASS__, 'ajax_view' ) );
			add_action( 'tickera_order_created', array( __CLASS__, 'tc_order_created' ), 5, 1 );
			add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'wc_order_created' ), 20 );
			add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'wc_order_created' ), 20 );
			add_action( 'plugins_loaded', array( __CLASS__, 'consent_api' ), 20 );
		}

		/** Tell the WP Consent API (when present) about the cookie and that Tickera follows it. */
		public static function consent_api() {
			if ( ! class_exists( 'WP_CONSENT_API' ) ) {
				return;
			}
			$main = plugin_basename( dirname( __DIR__, 3 ) . '/tickera.php' );
			add_filter( "wp_consent_api_registered_{$main}", '__return_true' );
			if ( function_exists( 'wp_add_cookie_info' ) ) {
				wp_add_cookie_info( self::COOKIE, 'Tickera', 'marketing', __( 'Session', 'tickera-event-ticketing-system' ), __( 'Remembers which campaign or website brought the visitor, to show ticket sales per source in Tickera Analytics.', 'tickera-event-ticketing-system' ), false, false, false );
			}
		}

		/** A source with nothing known. */
		public static function empty_source() {
			return array(
				'channel'  => '',
				'source'   => '',
				'medium'   => '',
				'campaign' => '',
				'device'   => '',
			);
		}

		/* ------------------------------------------------------------------ */
		/* Channels                                                           */
		/* ------------------------------------------------------------------ */

		/**
		 * Channel keys and their labels, in the order the screen lists them.
		 *
		 * @return array
		 */
		public static function channels() {
			return array(
				'direct'   => __( 'Direct', 'tickera-event-ticketing-system' ),
				'search'   => __( 'Search engines', 'tickera-event-ticketing-system' ),
				'social'   => __( 'Social media', 'tickera-event-ticketing-system' ),
				'email'    => __( 'E-mail', 'tickera-event-ticketing-system' ),
				'paid'     => __( 'Paid ads', 'tickera-event-ticketing-system' ),
				'ai'       => __( 'AI assistants', 'tickera-event-ticketing-system' ),
				'campaign' => __( 'Other campaigns', 'tickera-event-ticketing-system' ),
				'referral' => __( 'Other websites', 'tickera-event-ticketing-system' ),
				'app'      => __( 'Mobile app', 'tickera-event-ticketing-system' ),
				'admin'    => __( 'Added by staff', 'tickera-event-ticketing-system' ),
				''         => __( 'Not known', 'tickera-event-ticketing-system' ),
			);
		}

		/** Host without "www." and "m.", lower case. */
		protected static function host( $url_or_host ) {
			$h = (string) $url_or_host;
			if ( false !== strpos( $h, '/' ) ) {
				$h = (string) wp_parse_url( $h, PHP_URL_HOST );
			}
			$h = strtolower( trim( $h ) );
			return preg_replace( '/^(www\d*|m|l|lm)\./', '', $h );
		}

		/** Whether a host (or source name) is one of a list of names. */
		protected static function is_one_of( $host, $names ) {
			$host = strtolower( (string) $host );
			foreach ( $names as $n ) {
				if ( $host === $n || 0 === strpos( $host, $n . '.' ) || false !== strpos( $host, '.' . $n . '.' ) || substr( $host, -strlen( '.' . $n ) ) === '.' . $n ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Channel of a visit.
		 *
		 * @param string $type   utm|organic|referral|typein|admin|mobile_app|''.
		 * @param string $source utm_source, search engine or referring host.
		 * @param string $medium utm_medium.
		 * @return string Channel key.
		 */
		public static function channel( $type, $source, $medium ) {
			$type   = strtolower( (string) $type );
			$source = self::host( $source );
			$medium = strtolower( (string) $medium );
			$ai     = array( 'chatgpt.com', 'chat.openai.com', 'openai.com', 'perplexity.ai', 'claude.ai', 'gemini.google.com', 'copilot.microsoft.com', 'chatgpt', 'perplexity', 'claude', 'gemini', 'copilot', 'you.com', 'phind.com', 'deepseek.com', 'chat.deepseek.com', 'grok.com', 'meta.ai' );
			$social = array( 'facebook', 'fb', 'instagram', 't.co', 'twitter', 'x.com', 'linkedin', 'lnkd.in', 'tiktok', 'youtube', 'youtu.be', 'pinterest', 'reddit', 'threads.net', 'bsky.app', 'snapchat', 'whatsapp', 'telegram', 't.me', 'vk.com', 'tumblr', 'mastodon.social', 'discord', 'quora' );
			$search = array( 'google', 'bing', 'duckduckgo', 'yahoo', 'yandex', 'baidu', 'ecosia', 'search.brave.com', 'qwant', 'startpage', 'naver', 'seznam', 'ask.com', 'aol' );
			$mail   = array( 'mail.google.com', 'outlook.live.com', 'outlook.office.com', 'outlook.office365.com', 'mail.yahoo.com', 'mail.proton.me', 'mail.aol.com', 'webmail', 'mail.zoho.com', 'icloud.com' );

			switch ( $type ) {
				case 'admin':
					return 'admin';
				case 'mobile_app':
					return 'app';
				case 'typein':
					return 'direct';
				case 'utm':
					if ( preg_match( '/^(cpc|ppc|paid|paidsearch|paid[_-]?search|paid[_-]?social|display|banner|cpm|cpv|retargeting|ads?)$/', $medium ) ) {
						return 'paid';
					}
					if ( preg_match( '/^(e-?mail|newsletter|mailchimp|klaviyo|sendinblue|brevo)$/', $medium ) || self::is_one_of( $source, array( 'newsletter', 'mailchimp', 'klaviyo' ) ) ) {
						return 'email';
					}
					if ( self::is_one_of( $source, $ai ) ) {
						return 'ai';
					}
					if ( preg_match( '/^(social|social[_-]?network|social[_-]?media|sm|organic[_-]?social)$/', $medium ) || self::is_one_of( $source, $social ) ) {
						return 'social';
					}
					if ( 'organic' === $medium ) {
						return 'search';
					}
					return 'campaign';
				case 'organic':
					return self::is_one_of( $source, $ai ) ? 'ai' : 'search';
				case 'referral':
					if ( self::is_one_of( $source, $ai ) ) {
						return 'ai';
					}
					if ( self::is_one_of( $source, $mail ) ) {
						return 'email';
					}
					if ( self::is_one_of( $source, $search ) ) {
						return 'search';
					}
					if ( self::is_one_of( $source, $social ) ) {
						return 'social';
					}
					return 'referral';
			}
			return '';
		}

		/**
		 * Source of a WooCommerce order: its own attribution, or ours when that is off.
		 *
		 * @param \WC_Order $order Order.
		 * @return array
		 */
		public static function of_wc_order( $order ) {
			$out = self::empty_source();
			try {
				$prefix = '_' . trim( (string) apply_filters( 'wc_order_attribution_tracking_field_prefix', 'wc_order_attribution' ), '_' ) . '_';
				$type   = (string) $order->get_meta( $prefix . 'source_type' );
				if ( '' === $type ) {
					return self::of_meta( $order->get_meta( self::META ) );
				}
				$source = (string) $order->get_meta( $prefix . 'utm_source' );
				if ( '' === $source || '(direct)' === $source ) {
					$source = self::host( (string) $order->get_meta( $prefix . 'referrer' ) );
				}
				$out['medium']   = (string) $order->get_meta( $prefix . 'utm_medium' );
				$out['campaign'] = (string) $order->get_meta( $prefix . 'utm_campaign' );
				$out['source']   = 'typein' === $type ? '' : self::host( $source );
				$out['channel']  = self::channel( $type, $source, $out['medium'] );
				$device          = strtolower( (string) $order->get_meta( $prefix . 'device_type' ) );
				if ( '' === $device ) {
					$device = self::device_of_agent( (string) $order->get_meta( $prefix . 'user_agent' ) );
				}
				$out['device'] = in_array( $device, array( 'mobile', 'tablet', 'desktop' ), true ) ? $device : '';
				foreach ( array( 'medium', 'campaign' ) as $k ) {
					if ( '(none)' === $out[ $k ] ) {
						$out[ $k ] = '';
					}
				}
			} catch ( \Throwable $e ) {
				return self::empty_source();
			}
			return $out;
		}

		/** Device class from a user agent. */
		protected static function device_of_agent( $ua ) {
			if ( '' === $ua ) {
				return '';
			}
			if ( preg_match( '/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i', $ua ) ) {
				return 'tablet';
			}
			return preg_match( '/Mobi|iPhone|Android|Windows Phone/i', $ua ) ? 'mobile' : 'desktop';
		}

		/**
		 * Source from our order meta.
		 *
		 * @param mixed $meta Stored array.
		 * @return array
		 */
		public static function of_meta( $meta ) {
			$out = self::empty_source();
			if ( ! is_array( $meta ) ) {
				return $out;
			}
			$type            = isset( $meta['type'] ) ? (string) $meta['type'] : '';
			$out['source']   = isset( $meta['source'] ) ? (string) $meta['source'] : '';
			if ( 'referral' === $type ) {
				$out['source'] = self::host( $out['source'] );
			}
			$out['medium']   = isset( $meta['medium'] ) ? (string) $meta['medium'] : '';
			$out['campaign'] = isset( $meta['campaign'] ) ? (string) $meta['campaign'] : '';
			$out['device']   = isset( $meta['device'] ) && in_array( $meta['device'], array( 'mobile', 'tablet', 'desktop' ), true ) ? $meta['device'] : '';
			$out['channel']  = self::channel( $type, $out['source'], $out['medium'] );
			return $out;
		}

		/* ------------------------------------------------------------------ */
		/* Saving the source on new orders                                    */
		/* ------------------------------------------------------------------ */

		/**
		 * Source of this visit from the cookie (or "added by staff" in the admin).
		 *
		 * @return array|null Meta to save, null when nothing is known.
		 */
		protected static function from_request() {
			if ( is_admin() && ! wp_doing_ajax() ) {
				return array( 'type' => 'admin' );
			}
			if ( empty( $_COOKIE[ self::COOKIE ] ) ) {
				return null;
			}
			$raw = json_decode( wp_unslash( $_COOKIE[ self::COOKIE ] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized key by key below.
			if ( ! is_array( $raw ) ) {
				$raw = json_decode( rawurldecode( wp_unslash( $_COOKIE[ self::COOKIE ] ) ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized key by key below.
			}
			if ( ! is_array( $raw ) ) {
				return null;
			}
			$type = isset( $raw['t'] ) ? sanitize_key( $raw['t'] ) : '';
			if ( ! in_array( $type, array( 'utm', 'referral', 'typein' ), true ) ) {
				return null;
			}
			$clean = function ( $k, $len ) use ( $raw ) {
				return isset( $raw[ $k ] ) ? substr( sanitize_text_field( (string) $raw[ $k ] ), 0, $len ) : '';
			};
			return array(
				'type'     => $type,
				'source'   => strtolower( $clean( 's', 100 ) ),
				'medium'   => strtolower( $clean( 'm', 60 ) ),
				'campaign' => $clean( 'c', 100 ),
				'device'   => in_array( $clean( 'd', 10 ), array( 'mobile', 'tablet', 'desktop' ), true ) ? $clean( 'd', 10 ) : '',
			);
		}

		/** Standalone order placed. */
		public static function tc_order_created( $order_id ) {
			try {
				if ( ! TC_Analytics_Settings::get( 'track_source' ) || ! $order_id || 'tc_orders' !== get_post_type( $order_id ) ) {
					return;
				}
				$src = self::from_request();
				if ( $src && ! get_post_meta( $order_id, self::META, true ) ) {
					update_post_meta( $order_id, self::META, $src );
				}
			} catch ( \Throwable $e ) {
				return;
			}
		}

		/** WooCommerce order placed: only when WooCommerce's own attribution did not record it. */
		public static function wc_order_created( $order ) {
			try {
				if ( ! TC_Analytics_Settings::get( 'track_source' ) || ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
					return;
				}
				$prefix = '_' . trim( (string) apply_filters( 'wc_order_attribution_tracking_field_prefix', 'wc_order_attribution' ), '_' ) . '_';
				if ( '' !== (string) $order->get_meta( $prefix . 'source_type' ) || $order->get_meta( self::META ) ) {
					return;
				}
				$src = self::from_request();
				if ( $src ) {
					$order->update_meta_data( self::META, $src );
					$order->save_meta_data();
				}
			} catch ( \Throwable $e ) {
				return;
			}
		}

		/* ------------------------------------------------------------------ */
		/* Front end                                                          */
		/* ------------------------------------------------------------------ */

		/**
		 * Event whose page this is (event page, or a WooCommerce ticket product).
		 *
		 * @return int
		 */
		public static function current_event() {
			$id = 0;
			if ( is_singular( 'tc_events' ) ) {
				$id = (int) get_queried_object_id();
			} elseif ( is_singular( 'product' ) ) {
				$product = (int) get_queried_object_id();
				$event   = (int) get_post_meta( $product, '_event_name', true );
				if ( $event && 'tc_events' === get_post_type( $event ) ) {
					$id = $event;
				}
			}
			/**
			 * Event whose page is shown, for the page view count of Analytics (0 = not an event page).
			 *
			 * @param int $id Event ID.
			 */
			return (int) apply_filters( 'tickera_analytics_view_event_id', $id );
		}

		/** The two small scripts, printed inline so page caching does not matter. */
		public static function footer() {
			if ( is_admin() || is_feed() || ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) ) {
				return;
			}
			try {
				$source = TC_Analytics_Settings::get( 'track_source' );
				$event  = TC_Analytics_Settings::get( 'track_views' ) ? self::current_event() : 0;
			} catch ( \Throwable $e ) {
				return;
			}
			if ( ! $source && ! $event ) {
				return;
			}
			// WP Consent API (Complianz, CookieYes, ... ): like WooCommerce, the source cookie waits for
			// "marketing" consent; the visit counter keeps no tab memory without "statistics" consent.
			$js = '(function(){try{var hc=typeof window.wp_has_consent==="function",ok=function(c){return !hc||window.wp_has_consent(c)};';
			if ( $source ) {
				// Last non-direct source of the visit, like most analytics tools. Session cookie, no personal data.
				$js .= 'var C=' . wp_json_encode( self::COOKIE ) . ',q=new URLSearchParams(location.search),r=document.referrer,o=null,has=document.cookie.indexOf(C+"=")>-1,g=function(k){return(q.get(k)||"").slice(0,100)};'
					. 'if(g("utm_source")||g("utm_medium")||g("utm_campaign")){o={t:"utm",s:g("utm_source"),m:g("utm_medium"),c:g("utm_campaign")}}'
					. 'else if(g("gclid")||g("gbraid")||g("wbraid")){o={t:"utm",s:"google",m:"cpc",c:""}}'
					. 'else if(g("fbclid")&&!r){o={t:"referral",s:"facebook.com",m:"",c:""}}'
					. 'else if(r){var h=new URL(r).hostname;if(h&&h!==location.hostname){o={t:"referral",s:h,m:"",c:""}}}'
					. 'if(!o&&!has){o={t:"typein",s:"",m:"",c:""}}'
					. 'var put=function(){if(o&&ok("marketing")){var w=window.innerWidth||1024;o.d=w<768?"mobile":(w<1025?"tablet":"desktop");document.cookie=C+"="+encodeURIComponent(JSON.stringify(o))+"; path=/; SameSite=Lax"+(location.protocol==="https:"?"; Secure":"");o=null}};put();'
					. 'document.addEventListener("wp_listen_for_consent_change",function(e){if(e.detail&&e.detail.marketing==="allow"){put()}});';
			}
			if ( $event ) {
				$js .= 'var k="tc_v_' . (int) $event . '",mem=ok("statistics")||ok("statistics-anonymous");if(navigator.sendBeacon&&!(mem&&sessionStorage.getItem(k))){if(mem){sessionStorage.setItem(k,"1")}var f=new FormData();f.append("action","tc_analytics_view");f.append("e","' . (int) $event . '");navigator.sendBeacon(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',f)}';
			}
			$js .= '}catch(e){}})();';
			echo "<script id=\"tc-analytics\">{$js}</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from integers and JSON above.
		}

		/** One page view. */
		public static function ajax_view() {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Anonymous counter, no state changes besides +1; a nonce would break with page caching.
			$event = isset( $_POST['e'] ) ? absint( $_POST['e'] ) : 0;
			$ua    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
			if ( ! $event || '' === $ua || preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse|pingdom|monitor/i', $ua ) ) {
				wp_die( '', '', array( 'response' => 204 ) );
			}
			if ( current_user_can( 'edit_post', $event ) || ! TC_Analytics_Settings::get( 'track_views' ) || 'tc_events' !== get_post_type( $event ) ) {
				wp_die( '', '', array( 'response' => 204 ) );
			}
			self::add_view( $event );
			wp_die( '', '', array( 'response' => 204 ) );
		}

		/** +1 view of an event today (site time). */
		public static function add_view( $event, $day = '' ) {
			global $wpdb;
			if ( TC_Analytics_Index::DB_VERSION !== get_option( 'tc_analytics_db' ) ) {
				return;
			}
			$day = '' !== $day ? $day : wp_date( 'Y-m-d' );
			$t   = TC_Analytics_Index::views_table();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Counter row.
			$wpdb->query( $wpdb->prepare( "INSERT INTO {$t} (event_id, day, views) VALUES (%d, %s, 1) ON DUPLICATE KEY UPDATE views = views + 1", (int) $event, $day ) );
		}
	}
}
