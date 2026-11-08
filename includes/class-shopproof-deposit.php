<?php
/**
 * Bottle deposit (in Germany PAngV § 7: the deposit is stated next to the price, not added into
 * it). The shop sets its deposit types once on the Shopproof page (code, name, amount, kind and
 * the country where it applies); a product picks its types and the number of containers next to
 * its price in the product editor. Shoppers in a type's country see "plus EUR 0.25 deposit" right
 * below every price of the product, and the cart adds the deposit as its own line, so the
 * deposit is charged, shown in the totals, the order and its emails. Shops whose prices already
 * hold the deposit get an "Included deposit" line instead. Shoppers in other countries see
 * nothing. Same types, wording and country rule as the Shopify app's deposit blocks.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Deposit note and cart line.
 */
class Shopproof_Deposit {

	const META_TYPE  = '_shopproof_deposit_type';
	const META_CRATE = '_shopproof_deposit_crate';
	const META_UNITS = '_shopproof_deposit_units';

	/**
	 * The name of the cart line in the shopper's language. The same word as in the Shopify app's
	 * "plus EUR 0.25 deposit" text for each language.
	 */
	const LINE_NAME = array(
		'en' => 'Deposit',
		'de' => 'Pfand',
		'fr' => 'Consigne',
		'it' => 'Cauzione',
		'nl' => 'Statiegeld',
	);

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		// In the General panel, not inside WooCommerce's price group, which is hidden for variable
		// products: drinks are often variable (a bottle or a six-pack) and need their type too.
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_fields' ), 5 );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_variation_options_pricing', array( __CLASS__, 'variation_field' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 20, 2 );
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'cart_fees' ) );
		add_action( 'woocommerce_cart_totals_before_order_total', array( __CLASS__, 'included_row' ) );
		add_action( 'woocommerce_review_order_before_order_total', array( __CLASS__, 'included_row' ) );
	}

	/**
	 * The shop's deposit types.
	 *
	 * @return array<string,array{name:string,amount:float,kind:string,country:string}>
	 */
	public static function types() {
		return Shopproof_Notes::all()['deposit']['types'];
	}

	/**
	 * Of a product's comma separated type codes, the one for this country, if any.
	 *
	 * @param string $codes   Codes, for example "de-single, at-single".
	 * @param string $country Two letter code.
	 * @return array{name:string,amount:float,kind:string,country:string}|null
	 */
	private static function pick( $codes, $country ) {
		$types = self::types();
		foreach ( explode( ',', $codes ) as $code ) {
			$code = Shopproof_Notes::type_code( $code );
			if ( isset( $types[ $code ] ) && $types[ $code ]['country'] === $country ) {
				return $types[ $code ];
			}
		}
		return null;
	}

	/**
	 * The deposit of one item for shoppers in a country.
	 *
	 * @param WC_Product $product Product or variation.
	 * @param string     $country Two letter code; '' for the shopper's.
	 * @return array{total:float,each:float,units:int,kind:string,crate:float}
	 */
	public static function for_product( $product, $country = '' ) {
		$country = '' !== $country ? $country : Shopproof_Notes::shopper_country();
		$parent  = Shopproof_Notes::parent( $product );
		$type    = self::pick( Shopproof_Notes::meta( $parent, self::META_TYPE ), $country );
		$crate   = self::pick( Shopproof_Notes::meta( $parent, self::META_CRATE ), $country );
		$units   = absint( Shopproof_Notes::meta( $product, self::META_UNITS ) );
		if ( $units < 1 && $product !== $parent ) {
			$units = absint( Shopproof_Notes::meta( $parent, self::META_UNITS ) );
		}
		$units = max( 1, $units );
		$each  = null !== $type ? $type['amount'] : 0.0;
		$box   = null !== $crate ? $crate['amount'] : 0.0;
		return array(
			'total' => round( $each * $units + $box, 2 ),
			'each'  => $each,
			'units' => $units,
			'kind'  => null !== $type ? $type['kind'] : '',
			'crate' => $box,
		);
	}

	/**
	 * "plus EUR 1.50 deposit (6 x EUR 0.25 single-use)", or '' without a deposit.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return string HTML.
	 */
	public static function note( $product ) {
		$d = self::for_product( $product );
		if ( $d['total'] <= 0 ) {
			return '';
		}
		$detail = array();
		if ( $d['each'] > 0 ) {
			$detail[] = ( $d['units'] > 1 ? $d['units'] . " \u{00D7} " : '' ) . wp_strip_all_tags( wc_price( $d['each'] ) ) . ' ' . Shopproof_Notes::t( 'deposit.' . $d['kind'] );
		}
		if ( $d['crate'] > 0 ) {
			$detail[] = Shopproof_Notes::t( 'deposit.crate' ) . ' ' . wp_strip_all_tags( wc_price( $d['crate'] ) );
		}
		// Prices that already hold the deposit must not read "plus", or shoppers expect to pay more.
		$key  = Shopproof_Notes::all()['deposit']['in_price'] ? 'deposit.cart_in' : 'deposit.plus';
		$text = Shopproof_Notes::t( $key, array( 'amount' => wp_strip_all_tags( wc_price( $d['total'] ) ) ) ) . ' (' . implode( ', ', $detail ) . ')';
		Shopproof_Notes::enqueue_style();
		return '<small class="shopproof-deposit">' . esc_html( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) . '</small>';
	}

	/**
	 * The note on its own line right below every price of the product: product page, shop and
	 * category lists and product blocks. Not in the admin.
	 *
	 * @param mixed $html    Price HTML.
	 * @param mixed $product Product.
	 * @return mixed
	 */
	public static function price_html( $html, $product = null ) {
		if ( ! is_string( $html ) || '' === $html || ! $product instanceof WC_Product || ( is_admin() && ! wp_doing_ajax() ) || array() === self::types() ) {
			return $html;
		}
		return $html . self::note( $product );
	}


	/**
	 * The deposit in the cart, by tax class.
	 *
	 * @param WC_Cart $cart Cart.
	 * @return array<string,float> Tax class slug ('' is standard) => amount as shoppers see it.
	 */
	public static function cart_amounts( $cart ) {
		$sums    = array();
		$country = Shopproof_Notes::shopper_country();
		foreach ( $cart->get_cart() as $item ) {
			$product = is_array( $item ) && isset( $item['data'] ) ? $item['data'] : null;
			if ( ! is_array( $item ) || ! $product instanceof WC_Product ) {
				continue;
			}
			$d = self::for_product( $product, $country );
			if ( $d['total'] <= 0 ) {
				continue;
			}
			$class          = $product->is_taxable() ? $product->get_tax_class() : 'none';
			$sums[ $class ] = ( isset( $sums[ $class ] ) ? $sums[ $class ] : 0.0 ) + $d['total'] * ( isset( $item['quantity'] ) && is_numeric( $item['quantity'] ) ? (int) $item['quantity'] : 1 );
		}
		return $sums;
	}

	/**
	 * Add the deposit to the cart as its own line, unless the shop's prices already hold it.
	 * One line per tax class, so the deposit carries the tax of its drinks; or untaxed, if the
	 * shop chose so on the Shopproof page.
	 *
	 * @param mixed $cart Cart.
	 * @return void
	 */
	public static function cart_fees( $cart ) {
		$settings = Shopproof_Notes::all()['deposit'];
		if ( ! $cart instanceof WC_Cart || $settings['in_price'] || array() === $settings['types'] ) {
			return;
		}
		$lang  = Shopproof_Hazards::language();
		$base  = isset( self::LINE_NAME[ $lang ] ) ? self::LINE_NAME[ $lang ] : self::LINE_NAME['en'];
		$sums  = self::cart_amounts( $cart );
		$count = 0;
		foreach ( $sums as $class => $gross ) {
			++$count;
			$taxable = 'none' !== $class && 'product' === $settings['tax'] && wc_tax_enabled();
			$amount  = $gross;
			if ( $taxable && wc_prices_include_tax() ) {
				// Fees are added without tax; the amount the shop typed is what shoppers pay.
				$rates  = WC_Tax::get_rates( $class, WC()->customer );
				$amount = $gross - array_sum( WC_Tax::calc_inclusive_tax( $gross, $rates ) );
			}
			$name = 1 === count( $sums ) ? $base : $base . ' (' . $count . ')';
			$cart->add_fee( $name, round( $amount, wc_get_price_decimals() + 2 ), $taxable, 'none' === $class ? '' : $class );
		}
	}

	/**
	 * Shops whose prices already hold the deposit: an "Included deposit" line above the total of
	 * the classic cart and checkout.
	 *
	 * @return void
	 */
	public static function included_row() {
		$settings = Shopproof_Notes::all()['deposit'];
		if ( ! $settings['in_price'] || ! function_exists( 'WC' ) || ! WC()->cart instanceof WC_Cart ) {
			return;
		}
		$sum = array_sum( self::cart_amounts( WC()->cart ) );
		if ( $sum <= 0 ) {
			return;
		}
		$text = Shopproof_Notes::t( 'deposit.cart_in', array( 'amount' => wp_strip_all_tags( wc_price( $sum ) ) ) );
		echo '<tr class="shopproof-deposit-included"><td colspan="2">' . esc_html( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) . '</td></tr>';
	}

	/**
	 * Type choices for a select: code => "Name, country, amount".
	 *
	 * @param bool $crates Crate types (true) or bottle types (false).
	 * @return array<string,string>
	 */
	private static function choices( $crates ) {
		$out = array();
		foreach ( self::types() as $code => $type ) {
			if ( ( 'crate' === $type['kind'] ) === $crates ) {
				$out[ $code ] = sprintf( '%1$s (%2$s, %3$s)', $type['name'], $type['country'], html_entity_decode( wp_strip_all_tags( wc_price( $type['amount'] ) ), ENT_QUOTES, 'UTF-8' ) );
			}
		}
		return $out;
	}

	/**
	 * The deposit fields in the product editor's General panel, once the shop has types. Shown for
	 * simple, variable and external products.
	 *
	 * @return void
	 */
	public static function product_fields() {
		global $product_object;
		$types = self::types();
		if ( array() === $types ) {
			return;
		}
		$product = $product_object instanceof WC_Product ? $product_object : null;
		$codes   = static function ( string $key ) use ( $product ) {
			return null === $product ? array() : array_map( array( 'Shopproof_Notes', 'type_code' ), explode( ',', Shopproof_Notes::meta( $product, $key ) ) );
		};
		echo '<div class="options_group shopproof-deposit-fields show_if_simple show_if_variable show_if_external">';
		foreach ( array(
			self::META_TYPE  => array( false, __( 'Deposit', 'shopproof' ), __( 'The deposit per bottle or can. Pick one type per country you sell drinks to; shoppers see only the one for their country.', 'shopproof' ) ),
			self::META_CRATE => array( true, __( 'Crate deposit', 'shopproof' ), __( 'Optional. Charged once per item, on top of the bottles.', 'shopproof' ) ),
		) as $key => $spec ) {
			$choices = self::choices( $spec[0] );
			if ( array() === $choices ) {
				continue;
			}
			$id = 'shopproof' . str_replace( '_shopproof', '', $key );
			echo '<p class="form-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $spec[1] ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '[]" multiple="multiple" size="3" style="width:50%">';
			foreach ( $choices as $code => $label ) {
				echo '<option value="' . esc_attr( $code ) . '" ' . selected( in_array( $code, $codes( $key ), true ), true, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select> ' . wc_help_tip( $spec[2] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_help_tip() escapes.
		}
		woocommerce_wp_text_input(
			array(
				'id'                => 'shopproof_deposit_units',
				'label'             => __( 'Bottles or cans', 'shopproof' ),
				'value'             => null === $product ? '' : Shopproof_Notes::meta( $product, self::META_UNITS ),
				'type'              => 'number',
				'placeholder'       => '1',
				'description'       => __( 'How many containers carry the deposit, for example 6 for a six-pack. Empty means 1.', 'shopproof' ),
				'desc_tip'          => true,
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '999',
					'step' => '1',
				),
			)
		);
		echo '</div>';
	}

	/**
	 * Save the deposit fields. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the nonce.
		if ( ! isset( $_POST['shopproof_deposit_units'] ) ) {
			return;
			// The fields were not on the form: the shop has no types yet.
		}
		$types = self::types();
		foreach ( array(
			'shopproof_deposit_type'  => self::META_TYPE,
			'shopproof_deposit_crate' => self::META_CRATE,
		) as $field => $key ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- type_code() keeps only letters, digits and dashes.
			$posted = isset( $_POST[ $field ] ) && is_array( $_POST[ $field ] ) ? array_map( array( 'Shopproof_Notes', 'type_code' ), array_filter( wp_unslash( $_POST[ $field ] ), 'is_string' ) ) : array();
			$codes  = array_values( array_intersect( $posted, array_keys( $types ) ) );
			if ( array() === $codes ) {
				$product->delete_meta_data( $key );
			} else {
				$product->update_meta_data( $key, implode( ',', $codes ) );
			}
		}
		$units = is_string( $_POST['shopproof_deposit_units'] ) ? absint( wp_unslash( $_POST['shopproof_deposit_units'] ) ) : 0;
		// phpcs:enable
		if ( $units > 1 ) {
			$product->update_meta_data( self::META_UNITS, (string) min( 999, $units ) );
		} else {
			$product->delete_meta_data( self::META_UNITS );
		}
	}

	/**
	 * Containers per variation (a single bottle or a six-pack), under the variation price.
	 *
	 * @param int     $loop      Variation index.
	 * @param mixed   $data      Variation data.
	 * @param WP_Post $variation Variation post.
	 * @return void
	 */
	public static function variation_field( $loop, $data, $variation ) {
		unset( $data );
		if ( array() === self::types() || ! $variation instanceof WP_Post ) {
			return;
		}
		$product = wc_get_product( $variation->ID );
		woocommerce_wp_text_input(
			array(
				'id'                => 'shopproof_deposit_var_units_' . $loop,
				'name'              => 'shopproof_deposit_var_units[' . $loop . ']',
				'label'             => __( 'Bottles or cans (deposit)', 'shopproof' ),
				'value'             => $product instanceof WC_Product ? Shopproof_Notes::meta( $product, self::META_UNITS ) : '',
				'type'              => 'number',
				'placeholder'       => __( 'Same as the product', 'shopproof' ),
				'wrapper_class'     => 'form-row form-row-first',
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '999',
					'step' => '1',
				),
			)
		);
	}

	/**
	 * Save the containers of one variation. WooCommerce checks the nonce and capability first.
	 *
	 * @param int $variation_id Variation ID.
	 * @param int $loop         Variation index.
	 * @return void
	 */
	public static function save_variation( $variation_id, $loop ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce verified the nonce; absint() below.
		$posted = isset( $_POST['shopproof_deposit_var_units'] ) && is_array( $_POST['shopproof_deposit_var_units'] ) ? wp_unslash( $_POST['shopproof_deposit_var_units'] ) : null;
		if ( ! is_array( $posted ) || ! isset( $posted[ $loop ] ) ) {
			return;
		}
		$product = wc_get_product( $variation_id );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$units = is_string( $posted[ $loop ] ) ? absint( $posted[ $loop ] ) : 0;
		if ( $units >= 1 ) {
			$product->update_meta_data( self::META_UNITS, (string) min( 999, $units ) );
		} else {
			$product->delete_meta_data( self::META_UNITS );
		}
		$product->save_meta_data();
	}
}
