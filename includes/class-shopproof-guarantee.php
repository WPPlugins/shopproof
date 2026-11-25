<?php
/**
 * The EU harmonised notice on the legal guarantee of conformity (Directive 2011/83/EU Art. 22a,
 * Implementing Regulation (EU) 2025/1960, Annex I): the official artwork, unedited, with a text
 * version, on product pages and through the [shopproof_guarantee_notice] shortcode.
 *
 * The artwork and texts ship with the plugin (assets/guarantee, built from the reviewed rules
 * data), so shoppers' browsers load them from the shop itself.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Guarantee notice display.
 */
class Shopproof_Guarantee {

	/**
	 * Parsed assets/guarantee/notice.json, once per request.
	 *
	 * @var array{countries:array<string,string>,notices:array<string,array{file:string,alt:string,text_version:string,width:int,height:int,text:list<string>}>}|null
	 */
	private static $data = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'shopproof_guarantee_notice', array( __CLASS__, 'shortcode' ) );
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'product_page' ), 5 );
	}

	/**
	 * The notice data shipped with the plugin, with every value checked.
	 *
	 * @return array{countries:array<string,string>,notices:array<string,array{file:string,alt:string,text_version:string,width:int,height:int,text:list<string>}>}
	 */
	public static function data() {
		if ( null !== self::$data ) {
			return self::$data;
		}
		$data    = array(
			'countries' => array(),
			'notices'   => array(),
		);
		$decoded = wp_json_file_decode( SHOPPROOF_DIR . 'assets/guarantee/notice.json', array( 'associative' => true ) );
		if ( is_array( $decoded ) && isset( $decoded['countries'] ) && is_array( $decoded['countries'] ) ) {
			foreach ( $decoded['countries'] as $country => $lang ) {
				if ( is_string( $country ) && is_string( $lang ) ) {
					$data['countries'][ $country ] = $lang;
				}
			}
		}
		if ( is_array( $decoded ) && isset( $decoded['notices'] ) && is_array( $decoded['notices'] ) ) {
			foreach ( $decoded['notices'] as $lang => $notice ) {
				if ( is_string( $lang ) && is_array( $notice ) ) {
					$data['notices'][ $lang ] = self::notice( $notice );
				}
			}
		}
		self::$data = $data;
		return $data;
	}

	/**
	 * One notice from notice.json, with missing or wrongly typed values made empty.
	 *
	 * @param array<mixed> $raw Decoded notice.
	 * @return array{file:string,alt:string,text_version:string,width:int,height:int,text:list<string>}
	 */
	private static function notice( array $raw ) {
		$notice = array(
			'file'         => '',
			'alt'          => '',
			'text_version' => '',
			'width'        => 0,
			'height'       => 0,
			'text'         => array(),
		);
		foreach ( array( 'file', 'alt', 'text_version' ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ) {
				$notice[ $key ] = $raw[ $key ];
			}
		}
		foreach ( array( 'width', 'height' ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_int( $raw[ $key ] ) ) {
				$notice[ $key ] = $raw[ $key ];
			}
		}
		if ( isset( $raw['text'] ) && is_array( $raw['text'] ) ) {
			foreach ( $raw['text'] as $line ) {
				if ( is_string( $line ) ) {
					$notice['text'][] = $line;
				}
			}
		}
		return $notice;
	}

	/**
	 * The notice language: the page language when the notice exists in it, else the language of
	 * the shop's country, else English.
	 *
	 * @param string $wanted A language code to use when available, or '' for automatic.
	 * @return string
	 */
	public static function language( $wanted = '' ) {
		$data   = self::data();
		$wanted = strtolower( $wanted );
		if ( '' !== $wanted && isset( $data['notices'][ $wanted ] ) ) {
			return $wanted;
		}
		$page = strtolower( substr( determine_locale(), 0, 2 ) );
		if ( isset( $data['notices'][ $page ] ) ) {
			return $page;
		}
		$country = Shopproof_Settings::all()['country'];
		$lang    = isset( $data['countries'][ $country ] ) ? $data['countries'][ $country ] : 'en';
		return isset( $data['notices'][ $lang ] ) ? $lang : 'en';
	}

	/**
	 * HTML for the notice.
	 *
	 * @param string $wanted A language code, or '' for automatic.
	 * @return string
	 */
	public static function render( $wanted = '' ) {
		$data = self::data();
		$lang = self::language( $wanted );
		if ( ! isset( $data['notices'][ $lang ] ) || '' === $data['notices'][ $lang ]['file'] ) {
			return '';
		}
		$notice    = $data['notices'][ $lang ];
		$page_lang = strtolower( substr( determine_locale(), 0, 2 ) );
		$html      = '<figure class="shopproof shopproof-guarantee"' . ( $page_lang !== $lang ? ' lang="' . esc_attr( $lang ) . '"' : '' ) . '>';
		$html     .= sprintf(
			'<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" loading="lazy" decoding="async" style="max-inline-size: 100%%; block-size: auto;" />',
			esc_url( plugins_url( 'assets/guarantee/' . $notice['file'], SHOPPROOF_FILE ) ),
			esc_attr( $notice['alt'] ),
			$notice['width'],
			$notice['height']
		);

		$html .= '<details class="shopproof-guarantee-text"><summary>' . esc_html( $notice['text_version'] ) . '</summary>';
		foreach ( $notice['text'] as $line ) {
			$html .= '<p>' . esc_html( $line ) . '</p>';
		}
		$html .= '</details></figure>';
		return $html;
	}

	/**
	 * [shopproof_guarantee_notice lang="de"]; lang is optional.
	 *
	 * @param array<string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'lang' => '' ), is_array( $atts ) ? $atts : array(), 'shopproof_guarantee_notice' );
		return '<div class="shopproof-block">' . self::render( is_string( $atts['lang'] ) ? $atts['lang'] : '' ) . '</div>';
	}

	/**
	 * Below the product summary, when the setting is on.
	 *
	 * @return void
	 */
	public static function product_page() {
		if ( ! Shopproof_Settings::all()['guarantee_notice'] || Shopproof_Blocks::placed( 'guarantee-notice' ) ) {
			return;
		}
		echo '<div class="shopproof-block" style="max-inline-size: 600px;">' . self::render() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() escapes every value.
	}
}
