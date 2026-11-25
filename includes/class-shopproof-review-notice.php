<?php
/**
 * The review check notice (Directive 2005/29/EC, Art. 7(6), added by Directive (EU) 2019/2161):
 * a shop that shows customer reviews says whether and how it checks that they come from
 * customers who bought or used the product. One short line right below the "Reviews" heading,
 * as large shops show it. Off until the shop picks its answer, so an update never changes a live
 * shop. Same choices and wording as the Shopify app's Review check notice block and the Shopware
 * plugin.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review check notice.
 */
class Shopproof_Review_Notice {

	const SHORTCODE = 'shopproof_review_notice';

	/**
	 * Text keys per choice. "own" shows only the shop's own words.
	 */
	const KEYS = array(
		'orders' => 'notices.reviewsOrders',
		'marked' => 'notices.reviewsMarked',
		'none'   => 'notices.reviewsNone',
	);

	/**
	 * Whether the notice was printed on this page, so it shows once even when a theme prints the
	 * Reviews tab and a Reviews block.
	 *
	 * @var bool
	 */
	private static $printed = false;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'wrap_tab' ), 98 );
		add_filter( 'render_block_woocommerce/product-reviews-title', array( __CLASS__, 'after_title_block' ), 10, 1 );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The notice as plain text in a language, or '' until the shop picks an answer.
	 *
	 * @param string $lang Language code, or '' for the page language.
	 * @return string
	 */
	public static function text( $lang = '' ) {
		$r = Shopproof_Notes::all()['reviews'];
		if ( '' === $r['choice'] ) {
			return '';
		}
		$parts = array();
		if ( isset( self::KEYS[ $r['choice'] ] ) ) {
			$parts[] = Shopproof_Notes::t( self::KEYS[ $r['choice'] ], array(), $lang );
		}
		if ( '' !== $r['how'] ) {
			$parts[] = $r['how'];
		}
		return trim( implode( ' ', array_filter( $parts ) ) );
	}

	/**
	 * The notice as a paragraph, or ''.
	 *
	 * @return string HTML.
	 */
	public static function render() {
		$text = self::text();
		if ( '' === $text ) {
			return '';
		}
		Shopproof_Notes::enqueue_style();
		return '<p class="shopproof shopproof-review-notice">' . esc_html( $text ) . '</p>';
	}

	/**
	 * Put the notice into the HTML of a Reviews section: right after WooCommerce's "Reviews"
	 * heading, else at the top when a theme changed the heading.
	 *
	 * @param string $html Reviews section.
	 * @return string
	 */
	public static function insert( $html ) {
		$notice = self::render();
		if ( '' === $notice || false !== strpos( $html, 'shopproof-review-notice' ) ) {
			return $html;
		}
		self::$printed = true;
		if ( 1 === preg_match( '#<h2[^>]*woocommerce-Reviews-title[^>]*>.*?</h2>#is', $html, $match, PREG_OFFSET_CAPTURE ) ) {
			$end = $match[0][1] + strlen( $match[0][0] );
			return substr( $html, 0, $end ) . $notice . substr( $html, $end );
		}
		return $notice . $html;
	}

	/**
	 * Classic product pages and the Product details block: the Reviews tab prints the notice
	 * below its heading.
	 *
	 * @param mixed $tabs Product tabs.
	 * @return mixed
	 */
	public static function wrap_tab( $tabs ) {
		if ( ! is_array( $tabs ) || ! isset( $tabs['reviews'] ) || ! is_array( $tabs['reviews'] ) || '' === Shopproof_Notes::all()['reviews']['choice'] || Shopproof_Blocks::placed( 'review-notice' ) ) {
			return $tabs;
		}
		$original = isset( $tabs['reviews']['callback'] ) ? $tabs['reviews']['callback'] : 'comments_template';
		if ( ! is_callable( $original ) ) {
			return $tabs;
		}
		$tabs['reviews']['callback'] = static function ( $key = '', $tab = array() ) use ( $original ) {
			ob_start();
			call_user_func( $original, $key, $tab );
			$html = (string) ob_get_clean();
			echo self::insert( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own output plus render(), which escapes.
		};
		return $tabs;
	}

	/**
	 * Block product pages with the Product reviews block: right after its title.
	 *
	 * @param mixed $content Rendered block.
	 * @return mixed
	 */
	public static function after_title_block( $content ) {
		if ( ! is_string( $content ) || '' === $content || self::$printed || Shopproof_Blocks::placed( 'review-notice' ) ) {
			return $content;
		}
		$notice = self::render();
		if ( '' !== $notice ) {
			self::$printed = true;
		}
		return $content . $notice;
	}

	/**
	 * [shopproof_review_notice]: for review plugins and page builders that print reviews
	 * elsewhere.
	 *
	 * @return string
	 */
	public static function shortcode() {
		$notice = self::render();
		if ( '' !== $notice ) {
			self::$printed = true;
		}
		return $notice;
	}

	/**
	 * What WooCommerce's own review settings say (Settings, Products), so the Shopproof page can
	 * warn when the chosen answer does not match them.
	 *
	 * @return array{enabled:bool,verified_only:bool,label:bool}
	 */
	public static function woocommerce_settings() {
		return array(
			'enabled'       => 'yes' === get_option( 'woocommerce_enable_reviews', 'yes' ),
			'verified_only' => 'yes' === get_option( 'woocommerce_review_rating_verification_required', 'no' ),
			'label'         => 'yes' === get_option( 'woocommerce_review_rating_verification_label', 'yes' ),
		);
	}

	/**
	 * The answer that fits WooCommerce's own review settings.
	 *
	 * @return string orders, marked or none.
	 */
	public static function suggested() {
		$wc = self::woocommerce_settings();
		if ( $wc['verified_only'] ) {
			return 'orders';
		}
		return $wc['label'] ? 'marked' : 'none';
	}

	/**
	 * Whether the chosen answer says more than WooCommerce's own settings do: "only buyers" while
	 * anyone may review, or "marked as verified" while no label shows. A shop that uses another
	 * review plugin can ignore it.
	 *
	 * @return bool
	 */
	public static function mismatch() {
		$choice = Shopproof_Notes::all()['reviews']['choice'];
		$wc     = self::woocommerce_settings();
		return ( 'orders' === $choice && ! $wc['verified_only'] ) || ( 'marked' === $choice && ! $wc['verified_only'] && ! $wc['label'] );
	}

	/**
	 * Forget that the notice was printed (tests render several pages in one request).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$printed = false;
	}
}
