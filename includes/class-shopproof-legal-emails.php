<?php
/**
 * A line with links to the shop's legal pages in customer order emails (feature parity with the
 * Shopify app's "Legal pages in order emails", decision 0032). After an order, the shopper must
 * get the terms and the withdrawal information in a form they can keep, at the latest with the
 * goods (Directive 2011/83/EU, Article 8(7)); the order confirmation email is the usual place.
 *
 * Off until the shop ticks an email, so an update never changes a live shop's emails by itself.
 * The line goes at the end of the email, after the shop's own closing words and just before the
 * withdrawal link, and links the pages under their own titles: the terms page chosen in
 * WooCommerce, the withdrawal policy page chosen on the Shopproof page, and the privacy policy
 * page chosen in WordPress. Pages that are not set or not published are left out.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Legal pages line in order emails.
 */
class Shopproof_Legal_Emails {

	/**
	 * The emails a shop can choose, by setting key: WooCommerce's email IDs.
	 */
	const EMAILS = array(
		'confirmation' => array( 'customer_processing_order', 'customer_on_hold_order' ),
		'completed'    => array( 'customer_completed_order' ),
	);

	/**
	 * Hook in. The withdrawal link prints at priority 5 of the footer hook and stays the very last
	 * line (owner rule, 7 Nov 2026), so this line comes just before it, as in the Shopware plugin;
	 * plain text emails get it after the customer details, before the withdrawal link (30).
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_email_footer', array( __CLASS__, 'footer' ), 4 );
		add_action( 'woocommerce_email_customer_details', array( __CLASS__, 'plain_text' ), 29, 4 );
		add_action( 'woocommerce_email_header', array( __CLASS__, 'email_start' ), 1 );
		// After the withdrawal link's own fallback (priority 10), so the line can go before it.
		add_filter( 'woocommerce_mail_content', array( __CLASS__, 'email_fallback' ), 11 );
	}

	/**
	 * The order of an HTML customer email whose line is still to come, set at the customer
	 * details and cleared once the line is printed.
	 *
	 * @var WC_Order|null
	 */
	private static $pending = null;

	/**
	 * A new email starts: forget any order left from one that was not sent.
	 *
	 * @return void
	 */
	public static function email_start() {
		self::$pending = null;
	}

	/**
	 * Email layouts that never run the footer hook (some email customizer plugins, WooCommerce's
	 * block email editor) still get the line, just before the withdrawal link or at the end.
	 *
	 * @param mixed $message The finished email body.
	 * @return mixed
	 */
	public static function email_fallback( $message ) {
		$order         = self::$pending;
		self::$pending = null;
		if ( null === $order || ! is_string( $message ) || false !== strpos( $message, 'shopproof-email-legal' ) ) {
			return $message;
		}
		// Only into the email about that order.
		if ( false === strpos( $message, (string) $order->get_order_number() ) ) {
			return $message;
		}
		$html = self::html();
		if ( '' === $html ) {
			return $message;
		}
		$link = strpos( $message, '<p class="shopproof-email-link"' );
		if ( false !== $link ) {
			return substr( $message, 0, $link ) . $html . substr( $message, $link );
		}
		$end = strripos( $message, '</body>' );
		return false === $end ? $message . $html : substr( $message, 0, $end ) . $html . substr( $message, $end );
	}

	/**
	 * The pages to link, in order: terms, withdrawal policy, privacy notice.
	 *
	 * @return list<array{key:string,title:string,url:string}>
	 */
	public static function pages() {
		$privacy  = get_option( 'wp_page_for_privacy_policy', 0 );
		$ids      = array(
			'terms'      => function_exists( 'wc_terms_and_conditions_page_id' ) ? (int) wc_terms_and_conditions_page_id() : 0,
			'withdrawal' => Shopproof_Notes::all()['checkout']['withdrawal_page'],
			'privacy'    => is_numeric( $privacy ) ? (int) $privacy : 0,
		);
		$fallback = array(
			'terms'      => __( 'Terms and conditions', 'shopproof' ),
			'withdrawal' => __( 'Withdrawal policy', 'shopproof' ),
			'privacy'    => __( 'Privacy notice', 'shopproof' ),
		);
		$out      = array();
		$seen     = array();
		foreach ( $ids as $key => $id ) {
			if ( $id <= 0 || isset( $seen[ $id ] ) || 'publish' !== get_post_status( $id ) ) {
				continue;
			}
			$url = get_permalink( $id );
			if ( ! is_string( $url ) || '' === $url ) {
				continue;
			}
			$seen[ $id ] = true;
			$title       = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ) );
			$out[]       = array(
				'key'   => $key,
				'title' => '' !== $title ? $title : $fallback[ $key ],
				'url'   => $url,
			);
		}
		return $out;
	}

	/**
	 * Whether the shop chose this email for the line.
	 *
	 * @param mixed $email The email object.
	 * @return bool
	 */
	public static function wanted( $email ) {
		if ( ! $email instanceof WC_Email || ! $email->is_customer_email() || ! $email->object instanceof WC_Order ) {
			return false;
		}
		foreach ( Shopproof_Notes::all()['checkout']['legal_emails'] as $choice ) {
			if ( isset( self::EMAILS[ $choice ] ) && in_array( $email->id, self::EMAILS[ $choice ], true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The line as HTML, '' when no page is set.
	 *
	 * @return string
	 */
	public static function html() {
		$links = array();
		foreach ( self::pages() as $page ) {
			$links[] = '<a href="' . esc_url( $page['url'] ) . '">' . esc_html( $page['title'] ) . '</a>';
		}
		return array() === $links ? '' : '<p class="shopproof-email-legal" style="margin-top:2em;">' . implode( ' | ', $links ) . '</p>';
	}

	/**
	 * HTML emails: the line at the end, just before the withdrawal link.
	 *
	 * @param mixed $email The email object.
	 * @return void
	 */
	public static function footer( $email = null ) {
		if ( ! $email instanceof WC_Email || ! self::wanted( $email ) || 'plain' === $email->get_email_type() ) {
			return;
		}
		self::$pending = null;
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html().
	}

	/**
	 * Plain text emails: one page per line, title then address. HTML emails remember the order
	 * here for email_fallback().
	 *
	 * @param mixed $order         The order.
	 * @param mixed $sent_to_admin Whether the email goes to the shop.
	 * @param mixed $plain_text    Whether the email is plain text.
	 * @param mixed $email         The email object.
	 * @return void
	 */
	public static function plain_text( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		if ( $sent_to_admin || ! self::wanted( $email ) ) {
			return;
		}
		if ( ! $plain_text ) {
			// HTML: the line comes at the footer; remember the order in case this layout has none.
			self::$pending = $order instanceof WC_Order ? $order : null;
			return;
		}
		$lines = array();
		foreach ( self::pages() as $page ) {
			$lines[] = $page['title'] . ': ' . esc_url_raw( $page['url'] );
		}
		if ( array() !== $lines ) {
			echo "\n" . implode( "\n", $lines ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text email: titles have tags stripped, addresses are cleaned.
		}
	}
}
