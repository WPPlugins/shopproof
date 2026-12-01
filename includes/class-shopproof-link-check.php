<?php
/**
 * Weekly link check (zero-thought plan item 8): once a week the shop's own site opens its home
 * page and newest product page as a visitor would and looks for the withdrawal link, so a theme
 * update that removed it is noticed. Only the shop's own pages are opened, from the shop's own
 * server; nothing goes to another server. A page that does not open (an error, a maintenance or
 * password page, a block on loopback requests) counts as not checked, never as missing. A link
 * that is gone turns the withdrawal card to "Needs action", which the quiet email then sends.
 * The browser check on the Withdrawal button tab stays the full check; this one only looks for the
 * link. Nothing is scheduled on activation: the weekly check starts with an admin visit once the
 * withdrawal page works.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Weekly link check.
 */
class Shopproof_Link_Check {

	/**
	 * Weekly cron hook.
	 */
	const CRON_HOOK = 'shopproof_link_check';

	/**
	 * Option: { time: int, found: int, missing: int, unchecked: int }.
	 */
	const OPTION = 'shopproof_link_check';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'cron' ) );
		if ( is_admin() ) {
			add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
		}
	}

	/**
	 * Start the weekly check on an admin visit once the withdrawal page works, at a random time in
	 * the coming week so shops on one host do not all check at once.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( false !== wp_next_scheduled( self::CRON_HOOK ) || ! Shopproof_Settings::withdrawal_page_ready() ) {
			return;
		}
		wp_schedule_event( time() + wp_rand( HOUR_IN_SECONDS, WEEK_IN_SECONDS ), 'weekly', self::CRON_HOOK );
	}

	/**
	 * Stop the weekly check when the plugin is deactivated.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * The weekly cron event.
	 *
	 * @return void
	 */
	public static function cron() {
		self::run();
	}

	/**
	 * The last weekly check, or null when it never ran.
	 *
	 * @return array{time:int,found:int,missing:int,unchecked:int}|null
	 */
	public static function last() {
		$stored = get_option( self::OPTION, null );
		if ( ! is_array( $stored ) || ! isset( $stored['time'] ) || ! is_numeric( $stored['time'] ) ) {
			return null;
		}
		$out = array( 'time' => (int) $stored['time'] );
		foreach ( array( 'found', 'missing', 'unchecked' ) as $key ) {
			$out[ $key ] = isset( $stored[ $key ] ) && is_numeric( $stored[ $key ] ) ? max( 0, (int) $stored[ $key ] ) : 0;
		}
		return $out;
	}

	/**
	 * Pages where the link is missing in the weekly check, when that check is newer than the last
	 * browser check (which then wins). Zero otherwise.
	 *
	 * @param array{time:int}|null $placement Last browser check.
	 * @return int
	 */
	public static function missing_since( $placement ) {
		$last = self::last();
		if ( null === $last || $last['missing'] < 1 ) {
			return 0;
		}
		if ( null !== $placement && $placement['time'] >= $last['time'] ) {
			return 0;
		}
		return $last['missing'];
	}

	/**
	 * Whether the home page shows the footer link, so the weekly check may count it. With the link
	 * on shop pages only, a home page that is not a shop page leaves it off by the shop's choice.
	 * Pure.
	 *
	 * @param string $scope      The footer_scope setting: "all" or "shop".
	 * @param int    $front      The page shown as the home page, 0 for the latest posts.
	 * @param int[]  $shop_pages Shop, cart, checkout, account and withdrawal page ids.
	 * @return bool
	 */
	public static function home_counts( $scope, $front, array $shop_pages ) {
		if ( 'shop' !== $scope ) {
			return true;
		}
		return $front > 0 && in_array( $front, $shop_pages, true );
	}

	/**
	 * The pages the weekly check opens: the home page (or, when the footer link shows on shop pages
	 * only and the home page is not one, the Shop page) and the newest product page.
	 *
	 * @return list<string>
	 */
	public static function urls() {
		$settings   = Shopproof_Settings::all();
		$on_front   = get_option( 'page_on_front' );
		$front      = 'page' === get_option( 'show_on_front' ) && is_numeric( $on_front ) ? (int) $on_front : 0;
		$shop_pages = array( $settings['withdrawal_page'] );
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $one ) {
				$shop_pages[] = (int) wc_get_page_id( $one );
			}
		}
		$shop_pages = array_values( array_filter( $shop_pages ) );
		$urls       = array();
		if ( self::home_counts( $settings['footer_scope'], $front, $shop_pages ) ) {
			$urls[] = home_url( '/' );
		} else {
			$shop = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
			$link = $shop > 0 && 'publish' === get_post_status( $shop ) ? get_permalink( $shop ) : false;
			if ( is_string( $link ) && '' !== $link ) {
				$urls[] = $link;
			}
		}
		if ( function_exists( 'wc_get_products' ) ) {
			$products = wc_get_products(
				array(
					'status'     => 'publish',
					'visibility' => 'visible',
					'limit'      => 1,
					'orderby'    => 'date',
					'order'      => 'DESC',
					'return'     => 'ids',
				)
			);
			$first    = is_array( $products ) && isset( $products[0] ) && is_numeric( $products[0] ) ? (int) $products[0] : 0;
			$link     = $first > 0 ? get_permalink( $first ) : false;
			if ( is_string( $link ) && '' !== $link ) {
				$urls[] = $link;
			}
		}
		return $urls;
	}

	/** Words other plugins use on withdrawal buttons, the same as the browser check (placement.mjs). */
	const WITHDRAW_WORDS = '/\\b(widerruf|widerrufen|withdraw|withdrawal|renoncer|rétractation|retractation|recedere|recesso|herroep|herroepen|ontbinden)\\b/iu';

	/**
	 * Whether a page holds the withdrawal link, by the rules of the browser check: found means
	 * Shopproof's own link or a link to the withdrawal page (its address, also behind one language
	 * segment such as "/de" from a translation plugin). A link or button that only has withdrawal
	 * words (a footer link to the withdrawal policy, another plugin's button) cannot tell whether the
	 * button is still there, so the page counts as not checked (null), never as missing. A link to
	 * the same path on another host is not the shop's withdrawal page. An empty page, or one that
	 * cannot be read, is not checked. Pure.
	 *
	 * @param string   $html     Page HTML.
	 * @param string[] $targets  Addresses of the withdrawal page.
	 * @param string   $page_url Address of the page, so links to other hosts are told apart.
	 * @return bool|null True found, false missing, null not checked.
	 */
	public static function has_link( $html, array $targets, $page_url = '' ) {
		if ( '' === trim( $html ) ) {
			return null;
		}
		$host  = self::host( $page_url );
		$paths = array();
		foreach ( $targets as $target ) {
			$path = self::path( $target );
			if ( '' !== $path && '/' !== $path ) {
				$paths[] = $path;
			}
		}
		$doc      = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( ! $loaded ) {
			return null;
		}
		$look_alike = false;
		$xpath      = new DOMXPath( $doc );
		$nodes      = $xpath->query( '//a[@href] | //button | //*[@role="button"] | //*[@role="link"]' );
		foreach ( false === $nodes ? array() : $nodes as $el ) {
			if ( ! $el instanceof DOMElement ) {
				continue;
			}
			$class = ' ' . $el->getAttribute( 'class' ) . ' ';
			if ( false !== strpos( $class, ' shopproof-withdraw-link ' ) ) {
				return true;
			}
			$tag = $el->tagName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
			if ( 'a' === $tag && self::to_page( $el->getAttribute( 'href' ), $paths, $host ) ) {
				return true;
			}
			$text = trim( (string) preg_replace( '/\s+/u', ' ', $el->textContent ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
			if ( '' === $text ) {
				$text = trim( $el->getAttribute( 'aria-label' ) . ' ' . $el->getAttribute( 'title' ) );
			}
			if ( '' !== $text && mb_strlen( $text ) <= 60 && 1 === preg_match( self::WITHDRAW_WORDS, $text ) ) {
				$look_alike = true;
			}
		}
		return $look_alike ? null : false;
	}

	/**
	 * Whether a link goes to the withdrawal page: its path, or that path behind one language
	 * segment ("/de", "/en-gb"), never behind any longer prefix. Pure.
	 *
	 * @param string   $href  Link address.
	 * @param string[] $paths From path().
	 * @param string   $host  Host of the page from host(), empty when unknown.
	 * @return bool
	 */
	private static function to_page( $href, array $paths, $host = '' ) {
		$link_host = self::host( $href );
		if ( '' !== $host && '' !== $link_host && $link_host !== $host ) {
			return false;
		}
		$path = self::path( $href );
		if ( '' === $path || '/' === $path ) {
			return false;
		}
		foreach ( $paths as $p ) {
			if ( $path === $p ) {
				return true;
			}
			$len = strlen( $p );
			if ( strlen( $path ) > $len && substr( $path, -$len ) === $p && 1 === preg_match( '#^/[a-z]{2}(-[a-z]{2})?$#', substr( $path, 0, -$len ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A storefront page as a visitor gets it. Redirects are followed by hand, at most 3, and only on
	 * the shop's own host: the same scheme and port, or the step from http on port 80 to https on
	 * port 443. The host may gain or lose a leading "www.", which is the same shop. Anything else
	 * counts as not opened, so the check never opens another server.
	 *
	 * @param string $url Address on this site.
	 * @return string|null Page HTML, null when it did not open as a shop page.
	 */
	public static function fetch( $url ) {
		for ( $hop = 0; $hop <= 3; $hop++ ) {
			$response = wp_remote_get(
				$url,
				array(
					'timeout'     => 15,
					'redirection' => 0,
					'headers'     => array( 'Cache-Control' => 'no-cache' ),
				)
			);
			if ( is_wp_error( $response ) ) {
				return null;
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( $code >= 300 && $code < 400 ) {
				$location = wp_remote_retrieve_header( $response, 'location' );
				$location = is_array( $location ) ? end( $location ) : $location;
				$next     = self::resolve( $url, is_string( $location ) ? $location : '' );
				if ( null === $next || ! self::same_shop( $url, $next ) ) {
					return null;
				}
				$url = $next;
				continue;
			}
			$type = wp_remote_retrieve_header( $response, 'content-type' );
			$type = is_array( $type ) ? end( $type ) : $type;
			$type = is_string( $type ) ? $type : '';
			if ( 200 !== $code || false === stripos( $type, 'html' ) ) {
				return null;
			}
			return (string) wp_remote_retrieve_body( $response );
		}//end for
		return null;
	}

	/**
	 * Scheme, host and port of an absolute http(s) address, null for anything else. Pure.
	 *
	 * @param string $url Address.
	 * @return string|null
	 */
	public static function origin( $url ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return null;
		}
		$scheme = isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : '';
		$host   = isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '';
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host ) {
			return null;
		}
		$port = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
		return $scheme . '://' . $host . ':' . $port;
	}

	/**
	 * Whether a redirect stays on the shop: the same origin, or http:80 to https:443, on the same
	 * host or the same host with or without a leading "www.". Pure.
	 *
	 * @param string $from Address that redirected.
	 * @param string $to   Target.
	 * @return bool
	 */
	public static function same_shop( $from, $to ) {
		$a = self::origin( self::bare( $from ) );
		$b = self::origin( self::bare( $to ) );
		if ( null === $a || null === $b ) {
			return false;
		}
		if ( $a === $b ) {
			return true;
		}
		$host = (string) wp_parse_url( $a, PHP_URL_HOST );
		return 'http://' . $host . ':80' === $a && 'https://' . $host . ':443' === $b;
	}

	/**
	 * The address with its host lowercased and without a leading "www.", for comparing origins. Pure.
	 *
	 * @param string $url Address.
	 * @return string
	 */
	private static function bare( $url ) {
		return (string) preg_replace_callback(
			'#^([a-z][a-z0-9+.-]*://)([^/?\#:]+)#i',
			static function ( $m ) {
				return $m[1] . preg_replace( '/^www\./', '', strtolower( $m[2] ) );
			},
			(string) $url
		);
	}

	/**
	 * Host of an address without a leading "www.", lowercase; empty for a relative address. Pure.
	 *
	 * @param string $url Address.
	 * @return string
	 */
	public static function host( $url ) {
		$url = html_entity_decode( (string) $url );
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		return is_string( $host ) ? (string) preg_replace( '/^www\./', '', strtolower( $host ) ) : '';
	}

	/**
	 * A redirect target as an absolute address, relative to the page that sent it. Pure.
	 *
	 * @param string $base     Page address.
	 * @param string $location Location header.
	 * @return string|null
	 */
	public static function resolve( $base, $location ) {
		$location = trim( $location );
		$parts    = wp_parse_url( $base );
		if ( '' === $location || ! is_array( $parts ) || null === self::origin( $base ) ) {
			return null;
		}
		if ( 1 === preg_match( '#^[a-z][a-z0-9+.-]*:#i', $location ) ) {
			return $location;
		}
		$scheme = strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' );
		$prefix = $scheme . '://' . ( isset( $parts['host'] ) ? $parts['host'] : '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
		$path   = isset( $parts['path'] ) ? $parts['path'] : '/';
		if ( 0 === strpos( $location, '//' ) ) {
			return $scheme . ':' . $location;
		}
		if ( 0 === strpos( $location, '/' ) ) {
			return $prefix . $location;
		}
		if ( 0 === strpos( $location, '?' ) ) {
			return $prefix . $path . $location;
		}
		$dir = (string) preg_replace( '#/[^/]*$#', '/', $path );
		return $prefix . ( '' === $dir ? '/' : $dir ) . $location;
	}

	/**
	 * The path of an address, without a trailing slash, for comparing links. Pure.
	 *
	 * @param string $url Address.
	 * @return string
	 */
	private static function path( $url ) {
		$url  = html_entity_decode( (string) $url );
		$path = wp_parse_url( $url, PHP_URL_PATH );
		$path = is_string( $path ) ? '/' . trim( $path, '/' ) : '';
		// Plain permalinks: the page is named in the query (?page_id=12), not the path.
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		if ( is_string( $query ) ) {
			parse_str( $query, $args );
			foreach ( array( 'page_id', 'p' ) as $key ) {
				if ( isset( $args[ $key ] ) && is_string( $args[ $key ] ) && ctype_digit( $args[ $key ] ) ) {
					return ( '' === $path ? '/' : $path ) . '?' . $key . '=' . (int) $args[ $key ];
				}
			}
		}
		return $path;
	}

	/**
	 * The weekly check.
	 *
	 * @return array{time:int,found:int,missing:int,unchecked:int}|null Null when the withdrawal page does not work yet or the shop is not public.
	 */
	public static function run() {
		// While WooCommerce shows visitors its "Coming soon" page, the shop pages are not public.
		if ( ! Shopproof_Settings::withdrawal_page_ready() || 'yes' === get_option( 'woocommerce_coming_soon' ) ) {
			return null;
		}
		$targets = array_values( array_filter( array( Shopproof_Settings::withdrawal_url(), Shopproof_Core_Withdrawal::in_use() ? Shopproof_Core_Withdrawal::url() : '' ) ) );
		$result  = array(
			'time'      => time(),
			'found'     => 0,
			'missing'   => 0,
			'unchecked' => 0,
		);
		foreach ( self::urls() as $url ) {
			// A query value of its own so a page cache serves the page as it is now.
			$body = self::fetch( add_query_arg( 'shopproof_link_check', (string) $result['time'], $url ) );
			// A login, password or maintenance page is not the shop page: not checked.
			if ( null === $body || '' === trim( $body ) || false !== stripos( $body, 'post_password' ) || false !== stripos( $body, 'id="loginform"' ) ) {
				++$result['unchecked'];
				continue;
			}
			$found = self::has_link( $body, $targets, $url );
			if ( null === $found ) {
				++$result['unchecked'];
			} elseif ( $found ) {
				++$result['found'];
			} else {
				++$result['missing'];
			}
		}//end foreach
		update_option( self::OPTION, $result, false );
		return $result;
	}
}
