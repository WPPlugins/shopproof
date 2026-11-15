<?php
/**
 * The EU model withdrawal form (Directive 2011/83/EU, Annex I(B)), which shops must give their
 * customers with the withdrawal information (Article 6(1)(h)). The [shopproof_model_form]
 * shortcode shows the official text in the page language, with the shop's name, address and
 * email address already filled in where the Annex asks the trader to insert them. Shops add it to
 * their withdrawal policy page. It is never added to pages by itself.
 *
 * The texts in assets/notes/model-form.json are the official EUR-Lex wording in each EU language
 * (consolidated text of 28 May 2022), unchanged.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Model withdrawal form.
 */
class Shopproof_Model_Form {

	const SHORTCODE = 'shopproof_model_form';

	/**
	 * Loaded texts.
	 *
	 * @var array<mixed>|null
	 */
	private static $data = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The official texts, by language.
	 *
	 * @return array{countries:array<string,string>,forms:array<string,array{title:string,note:string,to:string,lines:list<string>,footnote:string}>}
	 */
	public static function data() {
		if ( null === self::$data ) {
			$decoded    = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/model-form.json', array( 'associative' => true ) );
			self::$data = is_array( $decoded ) ? $decoded : array();
		}
		$data      = self::$data;
		$countries = array();
		foreach ( isset( $data['countries'] ) && is_array( $data['countries'] ) ? $data['countries'] : array() as $code => $lang ) {
			if ( is_string( $code ) && is_string( $lang ) ) {
				$countries[ $code ] = $lang;
			}
		}
		$forms = array();
		foreach ( isset( $data['forms'] ) && is_array( $data['forms'] ) ? $data['forms'] : array() as $lang => $form ) {
			if ( ! is_string( $lang ) || ! is_array( $form ) || ! isset( $form['lines'] ) || ! is_array( $form['lines'] ) ) {
				continue;
			}
			$text = array();
			foreach ( array( 'title', 'note', 'to', 'footnote' ) as $key ) {
				$text[ $key ] = isset( $form[ $key ] ) && is_string( $form[ $key ] ) ? $form[ $key ] : '';
			}
			$lines = array();
			foreach ( $form['lines'] as $line ) {
				if ( is_string( $line ) ) {
					$lines[] = $line;
				}
			}
			$forms[ $lang ] = array(
				'title'    => $text['title'],
				'note'     => $text['note'],
				'to'       => $text['to'],
				'lines'    => $lines,
				'footnote' => $text['footnote'],
			);
		}//end foreach
		return array(
			'countries' => $countries,
			'forms'     => $forms,
		);
	}

	/**
	 * The language to show: the one asked for, else the page language, else the shop country's
	 * language, else English. Irish has no official version and uses English.
	 *
	 * @param string $wanted Language code, or '' for automatic.
	 * @return string
	 */
	public static function language( $wanted = '' ) {
		$data = self::data();
		foreach ( array( strtolower( $wanted ), strtolower( substr( determine_locale(), 0, 2 ) ) ) as $try ) {
			if ( '' !== $try && isset( $data['forms'][ $try ] ) ) {
				return $try;
			}
		}
		$country = Shopproof_Settings::all()['country'];
		$lang    = isset( $data['countries'][ $country ] ) ? $data['countries'][ $country ] : 'en';
		return isset( $data['forms'][ $lang ] ) ? $lang : 'en';
	}

	/**
	 * The shop's name, postal address and email address, as the Annex asks. Taken from the site
	 * title, WooCommerce's store address (WooCommerce, Settings, General) and the withdrawal
	 * contact email; each can be given in the shortcode instead.
	 *
	 * @param array<string,string> $given Values from the shortcode: name, address, email.
	 * @return list<string> Non-empty parts, in order.
	 */
	public static function trader( array $given = array() ) {
		$name = isset( $given['name'] ) && '' !== trim( $given['name'] ) ? trim( $given['name'] ) : wp_specialchars_decode( Shopproof_Settings::text_option( 'blogname' ), ENT_QUOTES );
		if ( isset( $given['address'] ) && '' !== trim( $given['address'] ) ) {
			$address = trim( $given['address'] );
		} else {
			$street  = trim( Shopproof_Settings::text_option( 'woocommerce_store_address' ) . ' ' . Shopproof_Settings::text_option( 'woocommerce_store_address_2' ) );
			$city    = trim( Shopproof_Settings::text_option( 'woocommerce_store_postcode' ) . ' ' . Shopproof_Settings::text_option( 'woocommerce_store_city' ) );
			$country = self::country_name( Shopproof_Settings::text_option( 'woocommerce_default_country' ) );
			$address = implode( ', ', array_filter( array( $street, $city, $country ), array( __CLASS__, 'filled' ) ) );
		}
		$email = isset( $given['email'] ) && is_email( trim( $given['email'] ) ) ? trim( $given['email'] ) : Shopproof_Settings::contact_email();
		return array_values( array_filter( array( $name, $address, $email ), array( __CLASS__, 'filled' ) ) );
	}

	/**
	 * Whether a text is not empty.
	 *
	 * @param string $value Text.
	 * @return bool
	 */
	public static function filled( $value ) {
		return '' !== $value;
	}

	/**
	 * Country name for WooCommerce's "DE:BY" style store country, or ''.
	 *
	 * @param string $code Stored value.
	 * @return string
	 */
	private static function country_name( $code ) {
		$code = strtoupper( (string) strtok( $code, ':' ) );
		if ( '' === $code ) {
			return '';
		}
		if ( function_exists( 'WC' ) && WC()->countries instanceof WC_Countries ) {
			$names = WC()->countries->get_countries();
			if ( isset( $names[ $code ] ) && is_string( $names[ $code ] ) ) {
				return $names[ $code ];
			}
		}
		return $code;
	}

	/**
	 * HTML for the form.
	 *
	 * @param string               $wanted Language code, or '' for automatic.
	 * @param array<string,string> $given  Trader details from the shortcode.
	 * @return string
	 */
	public static function render( $wanted = '', array $given = array() ) {
		$data = self::data();
		$lang = self::language( $wanted );
		if ( ! isset( $data['forms'][ $lang ] ) ) {
			return '';
		}
		$form      = $data['forms'][ $lang ];
		$page_lang = strtolower( substr( determine_locale(), 0, 2 ) );
		$trader    = self::trader( $given );
		$to        = str_replace( esc_html( '{trader}' ), implode( ', ', array_map( 'esc_html', $trader ) ), esc_html( $form['to'] ) );

		$html  = '<section class="shopproof shopproof-model-form"' . ( $page_lang !== $lang ? ' lang="' . esc_attr( $lang ) . '"' : '' ) . '>';
		$html .= '<h2>' . esc_html( $form['title'] ) . '</h2>';
		$html .= '<p>' . esc_html( $form['note'] ) . '</p>';
		$html .= '<ul><li>' . $to . '</li>';
		foreach ( $form['lines'] as $line ) {
			$html .= '<li>' . esc_html( $line ) . '</li>';
		}
		$html .= '</ul>';
		$html .= '<p><small>(*) ' . esc_html( $form['footnote'] ) . '</small></p>';
		$html .= '</section>';
		return $html;
	}

	/**
	 * [shopproof_model_form lang="de" name="" address="" email=""]; every attribute is optional.
	 *
	 * @param mixed $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'lang'    => '',
				'name'    => '',
				'address' => '',
				'email'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		$atts = array_map( 'strval', $atts );
		Shopproof_Notes::enqueue_style();
		return self::render(
			$atts['lang'],
			array(
				'name'    => sanitize_text_field( $atts['name'] ),
				'address' => sanitize_text_field( $atts['address'] ),
				'email'   => sanitize_email( $atts['email'] ),
			)
		);
	}

	/**
	 * Plain text version, for emails and copying into a policy page.
	 *
	 * @param string $wanted Language code, or '' for automatic.
	 * @return string
	 */
	public static function text( $wanted = '' ) {
		$data = self::data();
		$lang = self::language( $wanted );
		if ( ! isset( $data['forms'][ $lang ] ) ) {
			return '';
		}
		$form  = $data['forms'][ $lang ];
		$lines = array( $form['title'], $form['note'], '', '- ' . str_replace( '{trader}', implode( ', ', self::trader() ), $form['to'] ) );
		foreach ( $form['lines'] as $line ) {
			$lines[] = '- ' . $line;
		}
		$lines[] = '';
		$lines[] = '(*) ' . $form['footnote'];
		return implode( "\n", $lines );
	}
}
