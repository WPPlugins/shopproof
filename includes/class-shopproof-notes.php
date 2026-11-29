<?php
/**
 * Settings and shopper texts shared by the shop notes that came over from the Shopify app (owner
 * decision, 8 Nov 2026, "a feature is done only when it is on all free versions"): food
 * information, bottle deposit, price and delivery notes, checkout checkboxes, the dispute
 * statement and the review check notice.
 *
 * The shopper texts in assets/notes/texts.json are copied from the Shopify theme extension's
 * reviewed locale files by bin/bundle-notes-texts.mjs, so both platforms use the same words.
 * Settings are stored in one option and hold no personal data.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shop note settings and texts.
 */
class Shopproof_Notes {

	const OPTION = 'shopproof_notes';

	/**
	 * VAT note: "Incl. VAT", the small business notice, or nothing.
	 */
	const TAX = array( 'incl', 'small', 'none' );

	/**
	 * Shipping note: "plus shipping" (linked to the shipping page when set), "free shipping", or
	 * nothing.
	 */
	const SHIPPING = array( 'plus', 'free', 'none' );

	/**
	 * Dispute resolution statement: not picked yet, not willing, willing, obliged.
	 */
	const DISPUTE = array( '', 'no', 'willing', 'obliged' );

	/**
	 * Review check notice: not picked yet (off), only buyers can review, reviews marked as
	 * verified are checked, not checked, or only the shop's own words.
	 */
	const REVIEWS = array( '', 'orders', 'marked', 'none', 'own' );

	/**
	 * Checkout checkboxes: the withdrawal policy, the privacy notice and up to three of the shop's
	 * own. The terms box is WooCommerce's own (Settings, Advanced, Terms and conditions).
	 */
	const POLICY_BOXES = array( 'withdrawal', 'privacy' );
	const CUSTOM_BOXES = array( 'custom1', 'custom2', 'custom3' );

	/**
	 * Deposit kinds and the most types a shop can set.
	 */
	const DEPOSIT_KINDS = array( 'single', 'reusable', 'crate' );
	const MAX_DEPOSIT   = 50;

	/**
	 * Countries a delivery time or deposit type can be set for: the EU and EEA plus CH and GB,
	 * as in the Shopify app.
	 */
	const COUNTRIES = array( 'AT', 'BE', 'BG', 'CH', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GB', 'GR', 'HR', 'HU', 'IE', 'IS', 'IT', 'LI', 'LT', 'LU', 'LV', 'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK' );

	/**
	 * Parsed assets/notes/texts.json, once per request.
	 *
	 * @var array<mixed>|null
	 */
	private static $texts = null;

	/**
	 * Handle of the notes' few layout rules. Colours and fonts come from the theme.
	 */
	const STYLE = 'shopproof-notes';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_style' ) );
	}

	/**
	 * Register the layout rules. Links get an underline, as some themes drop it near prices and
	 * WCAG 1.4.1 needs more than colour.
	 *
	 * @return void
	 */
	public static function register_style() {
		wp_register_style( self::STYLE, false, array(), SHOPPROOF_VERSION );
		wp_add_inline_style(
			self::STYLE,
			'.shopproof-notes a,.shopproof-checks a,.shopproof-dispute a{text-decoration:underline}'
			. '.shopproof-notes .shopproof-note{margin:0 0 .25em;font-size:.9em}'
			. '.shopproof-review-notice{font-size:.9em}'
			. '.shopproof-deposit,.shopproof-unit-price,.shopproof-prior-price,.shopproof-cart-description{display:block;font-size:.85em;font-weight:400}'
			. '.shopproof-sr{position:absolute;inline-size:1px;block-size:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}'
			. '.shopproof-food dt{font-weight:600}.shopproof-food dd{margin:0 0 .5em}'
			. '.shopproof-food__n{border-collapse:collapse;inline-size:100%;max-inline-size:32rem}'
			. '.shopproof-food__n caption{text-align:start;font-weight:600}'
			. '.shopproof-food__n th,.shopproof-food__n td{padding:.25em .5em;text-align:start;border-block-end:1px solid color-mix(in srgb,currentColor 20%,transparent)}'
			. '.shopproof-food__n .shopproof-food__sub{padding-inline-start:1.5em;font-weight:400}'
		);
	}

	/**
	 * Load the layout rules on this page. Before the head is printed they go in the head, later
	 * WordPress prints them with the late styles.
	 *
	 * @return void
	 */
	public static function enqueue_style() {
		if ( ! wp_style_is( self::STYLE, 'registered' ) ) {
			self::register_style();
		}
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * What a shop that saved nothing gets: every note off, so an update never changes a live shop
	 * by itself. Food information and deposits show only on products that have values.
	 *
	 * @return array{price:array{on:bool,tax:string,small_text:string,shipping:string,shipping_page:int,delivery:array<string,string>,import:string},food:array{business:string},deposit:array{types:array<string,array{name:string,amount:float,kind:string,country:string}>,in_price:bool,tax:string},checkout:array{boxes:list<string>,withdrawal_page:int,custom:array<string,string>,tags:array<string,string>,descriptions:bool,digital:bool,order_button:bool,delivery_line:bool,delivery_note:string,services:string,legal_emails:list<string>},dispute:array{choice:string,board:string,url:string,pasted:bool},reviews:array{choice:string,how:string}}
	 */
	public static function defaults() {
		return array(
			'price'    => array(
				'on'            => false,
				'tax'           => 'incl',
				'small_text'    => '',
				'shipping'      => 'plus',
				'shipping_page' => 0,
				'delivery'      => array(),
				'import'        => '',
			),
			'food'     => array( 'business' => '' ),
			'deposit'  => array(
				'types'    => array(),
				'in_price' => false,
				'tax'      => 'product',
			),
			'checkout' => array(
				'boxes'           => array(),
				'withdrawal_page' => 0,
				'custom'          => array(),
				'tags'            => array(),
				'descriptions'    => true,
				'digital'         => false,
				'order_button'    => false,
				'delivery_line'   => false,
				'delivery_note'   => '',
				'services'        => '',
				'legal_emails'    => array(),
			),
			'dispute'  => array(
				'choice' => '',
				'board'  => '',
				'url'    => '',
				'pasted' => false,
			),
			'reviews'  => array(
				'choice' => '',
				'how'    => '',
			),
		);
	}

	/**
	 * All settings, checked, with defaults filled in.
	 *
	 * @return array{price:array{on:bool,tax:string,small_text:string,shipping:string,shipping_page:int,delivery:array<string,string>,import:string},food:array{business:string},deposit:array{types:array<string,array{name:string,amount:float,kind:string,country:string}>,in_price:bool,tax:string},checkout:array{boxes:list<string>,withdrawal_page:int,custom:array<string,string>,tags:array<string,string>,descriptions:bool,digital:bool,order_button:bool,delivery_line:bool,delivery_note:string,services:string,legal_emails:list<string>},dispute:array{choice:string,board:string,url:string,pasted:bool},reviews:array{choice:string,how:string}}
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		return self::clean( is_array( $stored ) ? $stored : array() )['data'];
	}

	/**
	 * Text only: no markup or control characters, trimmed and capped.
	 *
	 * @param mixed $value     Raw value.
	 * @param int   $max       Most characters.
	 * @param bool  $multiline Keep new lines.
	 * @return string
	 */
	public static function plain( $value, $max, $multiline = false ) {
		if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
			return '';
		}
		$text = $multiline ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
		$text = trim( $text );
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * An https address, or '' (anything else could run script in a link).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function https( $value ) {
		$text = self::plain( $value, 500 );
		return 1 === preg_match( '#^https://[^\s<>"\']+$#i', $text ) ? esc_url_raw( $text ) : '';
	}

	/**
	 * A deposit type code: lower case letters, digits and dashes.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function type_code( $value ) {
		$code = strtolower( trim( is_string( $value ) ? $value : '' ) );
		$code = (string) preg_replace( '/[^a-z0-9-]+/', '-', $code );
		return (string) substr( trim( $code, '-' ), 0, 40 );
	}

	/**
	 * "0,25", "0.25" or "€ 0.25" to 0.25; 0.0 when it is not an amount.
	 *
	 * @param mixed $value Raw value.
	 * @return float
	 */
	public static function amount( $value ) {
		if ( is_int( $value ) || is_float( $value ) ) {
			return round( (float) $value, 2 );
		}
		$text = str_replace( ',', '.', (string) preg_replace( '/[^\d.,]/', '', is_string( $value ) ? $value : '' ) );
		return 1 === preg_match( '/^\d+(\.\d{1,2})?$/', $text ) ? round( (float) $text, 2 ) : 0.0;
	}

	/**
	 * Check and clean settings. Unknown keys are dropped. Errors name the fields that were wrong;
	 * a wrong value is left out, never saved.
	 *
	 * @param array<mixed> $input Raw settings, in the stored shape.
	 * @return array{data:array{price:array{on:bool,tax:string,small_text:string,shipping:string,shipping_page:int,delivery:array<string,string>,import:string},food:array{business:string},deposit:array{types:array<string,array{name:string,amount:float,kind:string,country:string}>,in_price:bool,tax:string},checkout:array{boxes:list<string>,withdrawal_page:int,custom:array<string,string>,tags:array<string,string>,descriptions:bool,digital:bool,order_button:bool,delivery_line:bool,delivery_note:string,services:string,legal_emails:list<string>},dispute:array{choice:string,board:string,url:string,pasted:bool},reviews:array{choice:string,how:string}},errors:list<string>}
	 */
	public static function clean( array $input ) {
		$out    = self::defaults();
		$errors = array();
		$group  = static function ( string $key ) use ( $input ) {
			return isset( $input[ $key ] ) && is_array( $input[ $key ] ) ? $input[ $key ] : array();
		};

		$price                         = $group( 'price' );
		$out['price']['on']            = ! empty( $price['on'] );
		$out['price']['tax']           = isset( $price['tax'] ) && in_array( $price['tax'], self::TAX, true ) ? (string) $price['tax'] : 'incl';
		$out['price']['small_text']    = self::plain( isset( $price['small_text'] ) ? $price['small_text'] : '', 200 );
		$out['price']['shipping']      = isset( $price['shipping'] ) && in_array( $price['shipping'], self::SHIPPING, true ) ? (string) $price['shipping'] : 'plus';
		$out['price']['shipping_page'] = isset( $price['shipping_page'] ) && is_numeric( $price['shipping_page'] ) ? max( 0, (int) $price['shipping_page'] ) : 0;
		$out['price']['import']        = isset( $price['import'] ) && in_array( $price['import'], array( 'checkout', 'delivery' ), true ) ? (string) $price['import'] : '';
		$delivery                      = isset( $price['delivery'] ) && is_array( $price['delivery'] ) ? $price['delivery'] : array();
		foreach ( $delivery as $code => $value ) {
			$key  = 'default' === $code ? 'default' : strtoupper( (string) $code );
			$text = self::plain( $value, 100 );
			if ( '' !== $text && ( 'default' === $key || in_array( $key, self::COUNTRIES, true ) ) ) {
				$out['price']['delivery'][ $key ] = $text;
			}
		}

		$food                       = $group( 'food' );
		$out['food']['business']    = self::plain( isset( $food['business'] ) ? $food['business'] : '', 500, true );
		$deposit                    = $group( 'deposit' );
		$out['deposit']['in_price'] = ! empty( $deposit['in_price'] );
		$out['deposit']['tax']      = isset( $deposit['tax'] ) && 'none' === $deposit['tax'] ? 'none' : 'product';
		$types                      = isset( $deposit['types'] ) && is_array( $deposit['types'] ) ? $deposit['types'] : array();
		$index                      = 0;
		foreach ( $types as $code => $raw ) {
			$raw = is_array( $raw ) ? $raw : array();
			// Stored types are keyed by code; form rows carry the code as a field.
			$code    = self::type_code( isset( $raw['code'] ) ? $raw['code'] : ( is_string( $code ) ? $code : '' ) );
			$name    = self::plain( isset( $raw['name'] ) ? $raw['name'] : '', 80 );
			$typed   = isset( $raw['amount'] ) && ( is_string( $raw['amount'] ) || is_int( $raw['amount'] ) || is_float( $raw['amount'] ) ) ? trim( (string) $raw['amount'] ) : '';
			$amount  = self::amount( isset( $raw['amount'] ) ? $raw['amount'] : '' );
			$country = isset( $raw['country'] ) && is_string( $raw['country'] ) && in_array( strtoupper( $raw['country'] ), self::COUNTRIES, true ) ? strtoupper( $raw['country'] ) : '';
			++$index;
			if ( '' === $code && '' === $name && '' === $typed ) {
				continue;
				// An empty row.
			}
			if ( count( $out['deposit']['types'] ) >= self::MAX_DEPOSIT ) {
				$errors[] = 'deposit.max';
				break;
			}
			$ok = true;
			if ( '' === $code || isset( $out['deposit']['types'][ $code ] ) ) {
				$errors[] = 'deposit.' . $index . '.code';
				$ok       = false;
			}
			if ( ! ( $amount > 0 && $amount <= 100 ) ) {
				$errors[] = 'deposit.' . $index . '.amount';
				$ok       = false;
			}
			if ( '' === $country ) {
				$errors[] = 'deposit.' . $index . '.country';
				$ok       = false;
			}
			if ( $ok ) {
				$out['deposit']['types'][ $code ] = array(
					'name'    => '' !== $name ? $name : $code,
					'amount'  => $amount,
					'kind'    => isset( $raw['kind'] ) && in_array( $raw['kind'], self::DEPOSIT_KINDS, true ) ? (string) $raw['kind'] : 'single',
					'country' => $country,
				);
			}
		}//end foreach

		$checkout                           = $group( 'checkout' );
		$out['checkout']['descriptions']    = ! isset( $checkout['descriptions'] ) || ! empty( $checkout['descriptions'] );
		$out['checkout']['digital']         = ! empty( $checkout['digital'] );
		$out['checkout']['order_button']    = ! empty( $checkout['order_button'] );
		$out['checkout']['delivery_line']   = ! empty( $checkout['delivery_line'] );
		$out['checkout']['delivery_note']   = self::plain( isset( $checkout['delivery_note'] ) ? $checkout['delivery_note'] : '', 200 );
		$out['checkout']['services']        = isset( $checkout['services'] ) && in_array( $checkout['services'], Shopproof_Service_Consent::MODES, true ) ? (string) $checkout['services'] : '';
		$out['checkout']['withdrawal_page'] = isset( $checkout['withdrawal_page'] ) && is_numeric( $checkout['withdrawal_page'] ) ? max( 0, (int) $checkout['withdrawal_page'] ) : 0;
		$custom                             = isset( $checkout['custom'] ) && is_array( $checkout['custom'] ) ? $checkout['custom'] : array();
		$tags                               = isset( $checkout['tags'] ) && is_array( $checkout['tags'] ) ? $checkout['tags'] : array();
		$scope                              = isset( $checkout['scope'] ) && is_array( $checkout['scope'] ) ? $checkout['scope'] : array();
		foreach ( self::CUSTOM_BOXES as $key ) {
			$text = self::plain( isset( $custom[ $key ] ) ? $custom[ $key ] : '', 300 );
			if ( '' === $text ) {
				continue;
			}
			$out['checkout']['custom'][ $key ] = $text;
			// A box limited to carts with a tagged product. A tag asked for but left empty is an
			// error, so the box never turns shop wide by accident.
			$tag    = self::plain( isset( $tags[ $key ] ) ? $tags[ $key ] : '', 60 );
			$tagged = isset( $scope[ $key ] ) ? 'tagged' === $scope[ $key ] : '' !== $tag;
			if ( $tagged && '' === $tag ) {
				$errors[] = 'checkout.' . $key . '.tag';
			} elseif ( $tagged ) {
				$out['checkout']['tags'][ $key ] = $tag;
			}
		}
		$legal = isset( $checkout['legal_emails'] ) && is_array( $checkout['legal_emails'] ) ? $checkout['legal_emails'] : array();
		foreach ( array_keys( Shopproof_Legal_Emails::EMAILS ) as $key ) {
			if ( in_array( $key, $legal, true ) ) {
				$out['checkout']['legal_emails'][] = $key;
			}
		}
		$wanted = isset( $checkout['boxes'] ) && is_array( $checkout['boxes'] ) ? $checkout['boxes'] : array();
		foreach ( array_merge( self::POLICY_BOXES, self::CUSTOM_BOXES ) as $key ) {
			if ( in_array( $key, $wanted, true ) && ( in_array( $key, self::POLICY_BOXES, true ) || isset( $out['checkout']['custom'][ $key ] ) ) ) {
				$out['checkout']['boxes'][] = $key;
			}
		}

		$dispute                  = $group( 'dispute' );
		$out['dispute']['choice'] = isset( $dispute['choice'] ) && in_array( $dispute['choice'], self::DISPUTE, true ) ? (string) $dispute['choice'] : '';
		$out['dispute']['board']  = self::plain( isset( $dispute['board'] ) ? $dispute['board'] : '', 200 );
		$out['dispute']['url']    = self::https( isset( $dispute['url'] ) ? $dispute['url'] : '' );
		$out['dispute']['pasted'] = '' !== $out['dispute']['choice'] && ! empty( $dispute['pasted'] );
		if ( '' !== self::plain( isset( $dispute['url'] ) ? $dispute['url'] : '', 500 ) && '' === $out['dispute']['url'] ) {
			$errors[] = 'dispute.url';
		}
		if ( in_array( $out['dispute']['choice'], array( 'willing', 'obliged' ), true ) && '' === $out['dispute']['board'] ) {
			$errors[] = 'dispute.board';
		}

		$reviews                  = $group( 'reviews' );
		$out['reviews']['choice'] = isset( $reviews['choice'] ) && in_array( $reviews['choice'], self::REVIEWS, true ) ? (string) $reviews['choice'] : '';
		$out['reviews']['how']    = self::plain( isset( $reviews['how'] ) ? $reviews['how'] : '', 300 );
		if ( 'own' === $out['reviews']['choice'] && '' === $out['reviews']['how'] ) {
			$errors[] = 'reviews.how';
		}
		return array(
			'data'   => $out,
			'errors' => $errors,
		);
	}

	/**
	 * Save one group of settings, keeping the others. Nothing is saved when a value is wrong.
	 *
	 * @param string       $group Group key (price, food, deposit, checkout, dispute).
	 * @param array<mixed> $values Raw values of that group.
	 * @return list<string> Errors, empty when saved.
	 */
	public static function save( $group, array $values ) {
		$current = self::all();
		if ( ! array_key_exists( $group, $current ) ) {
			return array( 'group' );
		}
		$before            = $current;
		$current[ $group ] = $values;
		$cleaned           = self::clean( $current );
		if ( array() !== $cleaned['errors'] ) {
			return $cleaned['errors'];
		}
		// A statement the shop pasted by hand is out of date once its words change, so the tick
		// that says "pasted" goes too, and the Overview says "To do" again until the shop ticks it
		// after pasting the new text. The shortcode always shows the current words.
		$was = $before['dispute'];
		$now = $cleaned['data']['dispute'];
		if ( 'dispute' === $group && $was['pasted'] && ( $was['choice'] !== $now['choice'] || $was['board'] !== $now['board'] || $was['url'] !== $now['url'] ) ) {
			$cleaned['data']['dispute']['pasted'] = false;
		}
		update_option( self::OPTION, $cleaned['data'] );
		return array();
	}

	/**
	 * The shopper texts shipped with the plugin.
	 *
	 * @return array<mixed>
	 */
	public static function texts() {
		if ( null === self::$texts ) {
			$decoded     = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/texts.json', array( 'associative' => true ) );
			self::$texts = is_array( $decoded ) ? $decoded : array();
		}
		return self::$texts;
	}

	/**
	 * One shopper text in the page language (else the shop country's language, else English),
	 * with {placeholders} filled in. Values are not escaped here.
	 *
	 * @param string               $path Dotted key, for example "food.n.salt".
	 * @param array<string,string> $vars Placeholder values.
	 * @param string               $lang Language code, or '' for the page language.
	 * @return string
	 */
	public static function t( $path, array $vars = array(), $lang = '' ) {
		$texts = self::texts();
		$lang  = '' !== $lang ? $lang : Shopproof_Hazards::language();
		foreach ( array_unique( array( $lang, 'en' ) ) as $try ) {
			$node = isset( $texts[ $try ] ) ? $texts[ $try ] : null;
			foreach ( explode( '.', $path ) as $part ) {
				$node = is_array( $node ) && isset( $node[ $part ] ) ? $node[ $part ] : null;
			}
			if ( is_string( $node ) ) {
				$pairs = array();
				foreach ( $vars as $name => $value ) {
					$pairs[ '{' . $name . '}' ] = $value;
				}
				return strtr( $node, $pairs );
			}
		}
		return '';
	}

	/**
	 * The shop's own language for texts the shop copies into its pages: the site language when
	 * Shopproof has the texts in it, else the language of the shop's country, else English.
	 *
	 * @return string
	 */
	public static function shop_language() {
		$site = strtolower( substr( get_locale(), 0, 2 ) );
		if ( isset( Shopproof_Settings::LANGUAGE_COUNTRY[ $site ] ) ) {
			return $site;
		}
		$lang = (string) array_search( Shopproof_Settings::all()['country'], Shopproof_Settings::LANGUAGE_COUNTRY, true );
		return '' !== $lang ? $lang : 'en';
	}

	/**
	 * The decimal sign for the page language: a point in English, else a comma.
	 *
	 * @return string
	 */
	public static function decimal_sign() {
		return 'en' === Shopproof_Hazards::language() ? '.' : ',';
	}

	/**
	 * The country the shopper buys from: the shipping country WooCommerce knows for them (from
	 * the cart, their account or the shop's default customer location), else the shop's country.
	 *
	 * @return string Two letter code.
	 */
	public static function shopper_country() {
		$country = '';
		if ( function_exists( 'WC' ) && WC()->customer instanceof WC_Customer ) {
			$country = WC()->customer->get_shipping_country();
			if ( '' === $country ) {
				$country = WC()->customer->get_billing_country();
			}
		}
		if ( '' === $country && function_exists( 'wc_get_base_location' ) ) {
			$base    = wc_get_base_location();
			$country = isset( $base['country'] ) && is_string( $base['country'] ) ? $base['country'] : '';
		}
		return strtoupper( $country );
	}

	/**
	 * The product whose values count: variations use their parent product.
	 *
	 * @param WC_Product $product Product.
	 * @return WC_Product
	 */
	public static function parent( $product ) {
		$parent_id = $product->get_parent_id();
		if ( $parent_id > 0 ) {
			$parent = wc_get_product( $parent_id );
			if ( $parent instanceof WC_Product ) {
				return $parent;
			}
		}
		return $product;
	}

	/**
	 * A product's text meta, trimmed, or ''.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $key     Meta key.
	 * @return string
	 */
	public static function meta( $product, $key ) {
		$value = $product->get_meta( $key, true );
		return is_string( $value ) ? trim( $value ) : ( is_numeric( $value ) ? (string) $value : '' );
	}

	/**
	 * Save a product text field from the product editor, or delete it when empty. WooCommerce
	 * checks the nonce and capability before its save hook runs.
	 *
	 * @param WC_Product $product   Product.
	 * @param string     $field     Posted field name.
	 * @param string     $key       Meta key.
	 * @param int        $max       Most characters.
	 * @param bool       $multiline Keep new lines.
	 * @return void
	 */
	public static function save_meta( $product, $field, $key, $max, $multiline = false ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce verified the nonce; plain() sanitizes.
		$raw   = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
		$value = self::plain( $raw, $max, $multiline );
		if ( '' === $value ) {
			$product->delete_meta_data( $key );
		} else {
			$product->update_meta_data( $key, $value );
		}
	}
}
