<?php
/**
 * The opt-in credit line: "Withdrawal form by Shopproof", in small print at the very bottom
 * of the customer's withdrawal receipt email and status page. Off until the shop owner ticks it
 * (WordPress.org guideline 10: no credit on the shop's pages without the owner's permission).
 * The word Shopproof links to https://shopproof.app/ with no tracking parameters, and the status
 * page link sends no referrer, so the private status address never leaves the shop. Nothing is
 * sent to Shopproof. Texts in assets/notes/credit-line.json, shared with the Shopify app and the
 * Shopware plugin.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the credit line.
 */
class Shopproof_Credit_Line {

	/**
	 * Parsed file, once per request.
	 *
	 * @var array{brand:string,url:string,languages:array<string,string>}|null
	 */
	private static $data = null;

	/**
	 * The texts file.
	 *
	 * @return array{brand:string,url:string,languages:array<string,string>}
	 */
	public static function data() {
		if ( null === self::$data ) {
			$decoded   = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/credit-line.json', array( 'associative' => true ) );
			$decoded   = is_array( $decoded ) ? $decoded : array();
			$languages = array();
			$brand     = isset( $decoded['brand'] ) && is_string( $decoded['brand'] ) ? $decoded['brand'] : 'Shopproof';
			$url       = isset( $decoded['url'] ) && is_string( $decoded['url'] ) ? $decoded['url'] : 'https://shopproof.app/';
			$given     = isset( $decoded['languages'] ) && is_array( $decoded['languages'] ) ? $decoded['languages'] : array();
			foreach ( $given as $lang => $text ) {
				// A sentence without the brand word could not carry the link: leave it out.
				if ( is_string( $lang ) && is_string( $text ) && false !== strpos( $text, $brand ) ) {
					$languages[ $lang ] = $text;
				}
			}
			self::$data = array(
				'brand'     => $brand,
				'url'       => $url,
				'languages' => $languages,
			);
		}
		return self::$data;
	}

	/**
	 * Whether the shop owner turned the line on.
	 *
	 * @return bool
	 */
	public static function on() {
		return Shopproof_Settings::all()['credit_line'];
	}

	/**
	 * The sentence in a language: the given one, else the page or site language, else English.
	 *
	 * @param string $lang Language code from Shopproof_Shopper_Text::lang_for(), or ''.
	 * @return string
	 */
	public static function text( $lang = '' ) {
		$languages = self::data()['languages'];
		$lang      = '' !== $lang ? $lang : Shopproof_Shopper_Text::base( function_exists( 'determine_locale' ) ? determine_locale() : get_locale() );
		if ( isset( $languages[ $lang ] ) ) {
			return $languages[ $lang ];
		}
		return isset( $languages['en'] ) ? $languages['en'] : '';
	}

	/**
	 * The line as plain text with the address, for plain text emails, or '' while it is off.
	 *
	 * @param string $lang Language code, or ''.
	 * @return string
	 */
	public static function plain( $lang = '' ) {
		return self::on() ? self::build_plain( self::text( $lang ) ) : '';
	}

	/**
	 * The line as escaped HTML with the brand word linked, or '' while it is off.
	 *
	 * @param string $lang  Language code, or ''.
	 * @param string $style Inline style for emails, '' on pages (the theme styles it).
	 * @return string
	 */
	public static function html( $lang = '', $style = '' ) {
		return self::on() ? self::build_html( self::text( $lang ), $style ) : '';
	}

	/**
	 * A sentence as plain text with the address after it.
	 *
	 * @param string $text Sentence.
	 * @return string
	 */
	public static function build_plain( $text ) {
		return '' === $text ? '' : $text . ' (' . self::data()['url'] . ')';
	}

	/**
	 * A sentence as escaped HTML in small print, with the brand word as the only link. The link
	 * sends no referrer, so the private status page address never reaches shopproof.app.
	 *
	 * @param string $text  Sentence with the brand word in it.
	 * @param string $style Inline style, or ''.
	 * @return string
	 */
	public static function build_html( $text, $style = '' ) {
		$data = self::data();
		$at   = '' === $data['brand'] ? false : strpos( $text, $data['brand'] );
		if ( false === $at ) {
			return '';
		}
		$link = '<a href="' . esc_url( $data['url'] ) . '" rel="noreferrer">' . esc_html( $data['brand'] ) . '</a>';
		return sprintf(
			'<p class="shopproof-credit"%1$s><small>%2$s%3$s%4$s</small></p>',
			'' !== $style ? ' style="' . esc_attr( $style ) . '"' : '',
			esc_html( substr( $text, 0, $at ) ),
			$link,
			esc_html( substr( $text, $at + strlen( $data['brand'] ) ) )
		);
	}

	/**
	 * Forget the parsed file (tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$data = null;
	}
}
