<?php
/**
 * Unit prices (Germany PAngV § 4, EU Directive 98/6/EC): goods sold by weight, volume, length or
 * area show their price per kg, l, m, m² or m³ next to the price. Shopify works this out from the
 * variant's unit price fields; WooCommerce has no such fields, so Shopproof adds them (Contents
 * in the product editor), shows "€14.90 / kg" right below the price wherever the price shows,
 * and, like the Shopify app, checks which products look sold by weight or volume but have no
 * contents filled in.
 *
 * Off while Germanized or German Market show their own unit prices, until the shop chooses
 * Shopproof's notes (same switch as the price notes).
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Unit prices.
 */
class Shopproof_Unit_Prices {

	const META_AMOUNT = '_shopproof_unit_amount';
	const META_UNIT   = '_shopproof_unit';

	/**
	 * Units the shop can pick, with the reference unit the price is given per and how many of
	 * that reference unit one of them is.
	 */
	const UNITS = array(
		'mg' => array( 'kg', 0.000001 ),
		'g'  => array( 'kg', 0.001 ),
		'kg' => array( 'kg', 1.0 ),
		'ml' => array( 'l', 0.001 ),
		'cl' => array( 'l', 0.01 ),
		'l'  => array( 'l', 1.0 ),
		'mm' => array( 'm', 0.001 ),
		'cm' => array( 'm', 0.01 ),
		'm'  => array( 'm', 1.0 ),
		'm2' => array( 'm2', 1.0 ),
		'm3' => array( 'm3', 1.0 ),
	);

	/**
	 * How units are written.
	 */
	const SYMBOLS = array(
		'm2' => "m\u{00B2}",
		'm3' => "m\u{00B3}",
	);

	/**
	 * Words for screen readers before the unit price.
	 */
	const LABEL = array(
		'en' => 'Unit price',
		'de' => 'Grundpreis',
		'fr' => 'Prix unitaire',
		'it' => 'Prezzo unitario',
		'nl' => 'Eenheidsprijs',
	);

	/**
	 * A quantity with a unit of weight, volume, length or area in a name, for example "500 g",
	 * "0,75 l" or "2m". Same pattern as the Shopify app's check.
	 */
	const MEASURE = '/(^|[^\p{L}\d])\d+(?:[.,]\d+)?\s?(mg|g|kg|ml|cl|dl|l|mm|cm|m|m2|m²|m3|m³)(?![\p{L}\d])/iu';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 15, 2 );
		add_filter( 'woocommerce_show_variation_price', array( __CLASS__, 'show_variation_price' ), 10, 3 );
		add_action( 'woocommerce_product_options_pricing', array( __CLASS__, 'product_fields' ), 5 );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_variation_options_pricing', array( __CLASS__, 'variation_fields' ), 5, 3 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation' ), 10, 2 );
	}

	/**
	 * Whether a name says the product is sold by a measured quantity.
	 *
	 * @param string $text Product or variation name.
	 * @return bool
	 */
	public static function looks_measured( $text ) {
		return 1 === preg_match( self::MEASURE, $text );
	}

	/**
	 * A contents amount from the editor: a positive number with up to three decimals, with a
	 * point or a comma. '' when it is not one.
	 *
	 * @param mixed $value Raw value.
	 * @return string For example "0.75".
	 */
	public static function clean_amount( $value ) {
		$text = str_replace( ',', '.', trim( is_string( $value ) || is_numeric( $value ) ? (string) $value : '' ) );
		if ( 1 !== preg_match( '/^\d{1,7}(\.\d{1,3})?$/', $text ) || (float) $text <= 0 ) {
			return '';
		}
		return rtrim( rtrim( number_format( (float) $text, 3, '.', '' ), '0' ), '.' );
	}

	/**
	 * A product's or variation's contents.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array{amount:float,unit:string}|null
	 */
	public static function contents( $product ) {
		$amount = (float) self::clean_amount( Shopproof_Notes::meta( $product, self::META_AMOUNT ) );
		$unit   = Shopproof_Notes::meta( $product, self::META_UNIT );
		if ( $amount <= 0 || ! isset( self::UNITS[ $unit ] ) ) {
			return null;
		}
		return array(
			'amount' => $amount,
			'unit'   => $unit,
		);
	}

	/**
	 * The price per reference unit, or null without contents or a price.
	 *
	 * @param WC_Product $product Product or variation, not a variable parent.
	 * @return array{price:float,per:string}|null
	 */
	public static function for_product( $product ) {
		$contents = self::contents( $product );
		$price    = $product->get_price();
		if ( null === $contents || '' === $price || ! is_numeric( $price ) ) {
			return null;
		}
		list( $per, $factor ) = self::UNITS[ $contents['unit'] ];
		$quantity             = $contents['amount'] * $factor;
		if ( $quantity <= 0 ) {
			return null;
		}
		return array(
			'price' => (float) wc_get_price_to_display( $product ) / $quantity,
			'per'   => $per,
		);
	}

	/**
	 * How a unit is written.
	 *
	 * @param string $unit Unit code.
	 * @return string
	 */
	public static function symbol( $unit ) {
		return isset( self::SYMBOLS[ $unit ] ) ? self::SYMBOLS[ $unit ] : $unit;
	}

	/**
	 * "€14.90 / kg" for a product, or '' without contents.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return string HTML.
	 */
	public static function note( $product ) {
		if ( $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) ) {
			return '';
		}
		$unit = self::for_product( $product );
		if ( null === $unit ) {
			return '';
		}
		$lang  = Shopproof_Hazards::language();
		$label = isset( self::LABEL[ $lang ] ) ? self::LABEL[ $lang ] : self::LABEL['en'];
		$price = html_entity_decode( wp_strip_all_tags( wc_price( $unit['price'] ) ), ENT_QUOTES, 'UTF-8' );
		Shopproof_Notes::enqueue_style();
		return '<small class="shopproof-unit-price"><span class="shopproof-sr">' . esc_html( $label ) . ': </span>' . esc_html( $price . ' / ' . self::symbol( $unit['per'] ) ) . '</small>';
	}

	/**
	 * The unit price on its own line right below every price of the product, before a deposit
	 * note: product page, shop and category lists, product blocks and the chosen variation.
	 *
	 * @param mixed $html    Price HTML.
	 * @param mixed $product Product.
	 * @return mixed
	 */
	public static function price_html( $html, $product = null ) {
		if ( ! is_string( $html ) || '' === $html || ! $product instanceof WC_Product || ( is_admin() && ! wp_doing_ajax() ) || ! Shopproof_Price_Notes::active() ) {
			return $html;
		}
		return $html . self::note( $product );
	}

	/**
	 * WooCommerce leaves out the chosen variation's price when all variations cost the same.
	 * Show it when the variation has a unit price, which differs by size even then.
	 *
	 * @param mixed $show      Whether to show it.
	 * @param mixed $variable  Variable product.
	 * @param mixed $variation Variation.
	 * @return mixed
	 */
	public static function show_variation_price( $show, $variable = null, $variation = null ) {
		unset( $variable );
		if ( true === $show || ! $variation instanceof WC_Product || ! Shopproof_Price_Notes::active() ) {
			return $show;
		}
		return null !== self::contents( $variation ) ? true : $show;
	}

	/**
	 * Published products read per database query by gaps().
	 */
	const CHECK_BATCH = 1000;

	/**
	 * Seconds gaps() may spend looking closely at products whose names suggest a weight or volume;
	 * past this it stores where it stopped and goes on from there the next time.
	 */
	const CHECK_SECONDS = 10;

	/**
	 * Option that holds where an unfinished check stopped: the last product ID looked at, how many
	 * products were looked at and the gaps found so far. Removed when a check reaches the end.
	 */
	const SCAN_OPTION = 'shopproof_unit_price_scan';

	/**
	 * Products that look sold by weight or volume but have no contents, like the Shopify app's
	 * check, over every published product. The names come straight from the database in batches
	 * (product titles and variation attribute values); only products whose names suggest a weight
	 * or volume are then loaded and checked with all their variations. checked counts the
	 * products looked at, total the published products.
	 *
	 * A check that runs out of time stores where it stopped (complete false), and the next call
	 * goes on from there, so on a big shop each page load checks the next products until all are
	 * done. Gaps found on an earlier load are looked at again, so a product fixed since drops out.
	 * A failed database read gives error (the reason) and never a pass.
	 *
	 * @return array{checked:int,total:int,gaps:list<array{id:int,name:string}>,complete:bool,error:string}
	 */
	public static function gaps() {
		global $wpdb;
		$failed = static function ( string $reason ) {
			return array(
				'checked'  => 0,
				'total'    => 0,
				'gaps'     => array(),
				'complete' => false,
				'error'    => $reason,
			);
		};
		if ( ! $wpdb instanceof wpdb ) {
			return $failed( 'no database connection' );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one count for the check on our own admin page.
		$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE post_type = 'product' AND post_status = 'publish'", $wpdb->posts ) );
		if ( '' !== self::db_error( $wpdb ) || ! is_numeric( $count ) ) {
			return $failed( '' !== self::db_error( $wpdb ) ? self::db_error( $wpdb ) : 'the product count could not be read' );
		}
		$total   = (int) $count;
		$stored  = get_option( self::SCAN_OPTION );
		$resumed = is_array( $stored ) && is_int( $stored['after'] ?? null ) && is_int( $stored['checked'] ?? null ) && is_array( $stored['ids'] ?? null );
		$after   = $resumed ? $stored['after'] : 0;
		$checked = $resumed ? $stored['checked'] : 0;
		$found   = $resumed ? array_values( array_filter( $stored['ids'], 'is_int' ) ) : array();
		$gaps    = array();
		foreach ( array_unique( $found ) as $id ) {
			$gaps = array_merge( $gaps, self::product_gaps( $id ) );
		}
		$seconds = apply_filters( 'shopproof_unit_price_check_seconds', self::CHECK_SECONDS );
		$seconds = is_numeric( $seconds ) ? (float) $seconds : (float) self::CHECK_SECONDS;
		$start   = microtime( true );
		$now     = 0;
		for ( ;; ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reads names in batches, see above.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title FROM %i WHERE post_type = 'product' AND post_status = 'publish' AND ID > %d ORDER BY ID ASC LIMIT %d", $wpdb->posts, $after, self::CHECK_BATCH ), ARRAY_A );
			if ( '' !== self::db_error( $wpdb ) || ! is_array( $rows ) ) {
				return $failed( '' !== self::db_error( $wpdb ) ? self::db_error( $wpdb ) : 'the product names could not be read' );
			}
			if ( array() === $rows ) {
				break;
			}
			$ids = array();
			foreach ( $rows as $row ) {
				if ( is_array( $row ) && is_numeric( $row['ID'] ?? null ) ) {
					$ids[ (int) $row['ID'] ] = is_string( $row['post_title'] ?? null ) ? $row['post_title'] : '';
				}
			}
			if ( array() === $ids ) {
				break;
			}
			$from = $after;
			$last = max( array_keys( $ids ) );
			// Variation attribute values of this batch's products: custom values as typed, taxonomy
			// values as slugs with their term names.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reads names in batches, see above.
			$attributes = $wpdb->get_results( $wpdb->prepare( "SELECT v.post_parent AS parent, m.meta_value AS value, t.name AS term FROM %i v JOIN %i m ON m.post_id = v.ID AND m.meta_key LIKE %s LEFT JOIN %i t ON t.slug = m.meta_value WHERE v.post_type = 'product_variation' AND v.post_parent > %d AND v.post_parent <= %d", $wpdb->posts, $wpdb->postmeta, $wpdb->esc_like( 'attribute_' ) . '%', $wpdb->terms, $from, $last ), ARRAY_A );
			if ( '' !== self::db_error( $wpdb ) || ! is_array( $attributes ) ) {
				return $failed( '' !== self::db_error( $wpdb ) ? self::db_error( $wpdb ) : 'the variation names could not be read' );
			}
			$extra = array();
			foreach ( $attributes as $row ) {
				if ( is_array( $row ) && is_numeric( $row['parent'] ?? null ) ) {
					$extra[ (int) $row['parent'] ][] = ( is_string( $row['value'] ?? null ) ? $row['value'] : '' ) . ' ' . ( is_string( $row['term'] ?? null ) ? $row['term'] : '' );
				}
			}
			foreach ( $ids as $id => $title ) {
				// At least one product per call, so a check that runs out of time still moves on.
				if ( $now > 0 && microtime( true ) - $start > $seconds ) {
					update_option(
						self::SCAN_OPTION,
						array(
							'after'   => $after,
							'checked' => $checked,
							'ids'     => array_values( array_unique( array_column( $gaps, 'id' ) ) ),
						),
						false
					);
					return array(
						'checked'  => $checked,
						'total'    => max( $total, $checked ),
						'gaps'     => $gaps,
						'complete' => false,
						'error'    => '',
					);
				}
				++$checked;
				++$now;
				$after = $id;
				$names = $title . ' | ' . implode( ' | ', isset( $extra[ $id ] ) ? $extra[ $id ] : array() );
				if ( ! self::looks_measured( $names ) ) {
					continue;
				}
				$gaps = array_merge( $gaps, self::product_gaps( $id ) );
			}//end foreach
			if ( count( $rows ) < self::CHECK_BATCH ) {
				break;
			}
		}//end for
		if ( $resumed ) {
			delete_option( self::SCAN_OPTION );
		}
		return array(
			'checked'  => $checked,
			'total'    => max( $total, $checked ),
			'gaps'     => $gaps,
			'complete' => true,
			'error'    => '',
		);
	}

	/**
	 * The error of the last database query, or empty. Impure: each query sets it anew.
	 *
	 * @phpstan-impure
	 * @param wpdb $wpdb Database.
	 * @return string
	 */
	private static function db_error( $wpdb ) {
		return is_string( $wpdb->last_error ) ? $wpdb->last_error : '';
	}

	/**
	 * The product, or its variations, that look sold by weight or volume but have no contents.
	 *
	 * @param int $id Product ID.
	 * @return list<array{id:int,name:string}>
	 */
	private static function product_gaps( $id ) {
		$product = wc_get_product( $id );
		if ( ! $product instanceof WC_Product ) {
			return array();
		}
		$gaps  = array();
		$items = $product->is_type( 'variable' ) ? $product->get_children() : array( $product );
		foreach ( $items as $item ) {
			$item = $item instanceof WC_Product ? $item : wc_get_product( is_int( $item ) ? $item : 0 );
			if ( ! $item instanceof WC_Product ) {
				continue;
			}
			// A variation's own name has its attribute values when WooCommerce put them in the title;
			// the formatted attributes cover the rest (and skip what the title already has).
			$name = $item instanceof WC_Product_Variation ? $item->get_name() . ' ' . wc_get_formatted_variation( $item, true, false, true ) : $product->get_name();
			if ( self::looks_measured( $name ) && null === self::contents( $item ) ) {
				$gaps[] = array(
					'id'   => $product->get_id(),
					'name' => $item->get_name(),
				);
			}
		}
		return $gaps;
	}

	/**
	 * The unit choices for the editor.
	 *
	 * @return array<string,string>
	 */
	private static function unit_options() {
		$options = array( '' => __( 'Choose a unit', 'shopproof' ) );
		foreach ( array_keys( self::UNITS ) as $unit ) {
			$options[ $unit ] = self::symbol( $unit );
		}
		return $options;
	}

	/**
	 * Contents in the General panel, under the price.
	 *
	 * @return void
	 */
	public static function product_fields() {
		global $product_object;
		$product = $product_object instanceof WC_Product ? $product_object : null;
		echo '<div class="options_group shopproof-unit-fields">';
		woocommerce_wp_text_input(
			array(
				'id'          => 'shopproof_unit_amount',
				'label'       => __( 'Contents (unit price)', 'shopproof' ),
				'value'       => null !== $product ? Shopproof_Notes::meta( $product, self::META_AMOUNT ) : '',
				'placeholder' => __( 'For example: 500', 'shopproof' ),
				'description' => __( 'For goods sold by weight, volume, length or area: how much is in the pack. Shopproof then shows the price per kg, l, m, m² or m³ below the price.', 'shopproof' ),
				'desc_tip'    => true,
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => 'shopproof_unit',
				'label'   => __( 'Contents unit', 'shopproof' ),
				'value'   => null !== $product ? Shopproof_Notes::meta( $product, self::META_UNIT ) : '',
				'options' => self::unit_options(),
			)
		);
		echo '</div>';
	}

	/**
	 * Store or clear one product's contents.
	 *
	 * @param WC_Product $product Product or variation.
	 * @param mixed      $amount  Posted amount.
	 * @param mixed      $unit    Posted unit.
	 * @return void
	 */
	private static function store( $product, $amount, $unit ) {
		$amount = self::clean_amount( $amount );
		$unit   = is_string( $unit ) ? sanitize_key( $unit ) : '';
		if ( '' === $amount || ! isset( self::UNITS[ $unit ] ) ) {
			$product->delete_meta_data( self::META_AMOUNT );
			$product->delete_meta_data( self::META_UNIT );
			return;
		}
		$product->update_meta_data( self::META_AMOUNT, $amount );
		$product->update_meta_data( self::META_UNIT, $unit );
	}

	/**
	 * Save the product's contents. WooCommerce checks the nonce and capability first.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce verified the nonce; store() cleans both values.
		if ( ! isset( $_POST['shopproof_unit_amount'] ) ) {
			return;
		}
		self::store( $product, wp_unslash( $_POST['shopproof_unit_amount'] ), isset( $_POST['shopproof_unit'] ) ? wp_unslash( $_POST['shopproof_unit'] ) : '' );
		// phpcs:enable
	}

	/**
	 * Contents per variation, under the variation price.
	 *
	 * @param int     $loop      Index.
	 * @param mixed   $data      Variation data.
	 * @param WP_Post $variation Variation post.
	 * @return void
	 */
	public static function variation_fields( $loop, $data, $variation ) {
		unset( $data );
		if ( ! $variation instanceof WP_Post ) {
			return;
		}
		$product = wc_get_product( $variation->ID );
		woocommerce_wp_text_input(
			array(
				'id'            => 'shopproof_unit_var_amount_' . $loop,
				'name'          => 'shopproof_unit_var_amount[' . $loop . ']',
				'label'         => __( 'Contents (unit price)', 'shopproof' ),
				'value'         => $product instanceof WC_Product ? Shopproof_Notes::meta( $product, self::META_AMOUNT ) : '',
				'placeholder'   => __( 'For example: 500', 'shopproof' ),
				'wrapper_class' => 'form-row form-row-first',
			)
		);
		woocommerce_wp_select(
			array(
				'id'            => 'shopproof_unit_var_unit_' . $loop,
				'name'          => 'shopproof_unit_var_unit[' . $loop . ']',
				'label'         => __( 'Contents unit', 'shopproof' ),
				'value'         => $product instanceof WC_Product ? Shopproof_Notes::meta( $product, self::META_UNIT ) : '',
				'options'       => self::unit_options(),
				'wrapper_class' => 'form-row form-row-last',
			)
		);
	}

	/**
	 * Save one variation's contents. WooCommerce checks the nonce and capability first.
	 *
	 * @param int $variation_id Variation ID.
	 * @param int $loop         Index.
	 * @return void
	 */
	public static function save_variation( $variation_id, $loop ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce verified the nonce; store() cleans both values.
		$amounts = isset( $_POST['shopproof_unit_var_amount'] ) && is_array( $_POST['shopproof_unit_var_amount'] ) ? wp_unslash( $_POST['shopproof_unit_var_amount'] ) : null;
		$units   = isset( $_POST['shopproof_unit_var_unit'] ) && is_array( $_POST['shopproof_unit_var_unit'] ) ? wp_unslash( $_POST['shopproof_unit_var_unit'] ) : array();
		// phpcs:enable
		if ( ! is_array( $amounts ) || ! array_key_exists( $loop, $amounts ) ) {
			return;
		}
		$product = wc_get_product( $variation_id );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		self::store( $product, $amounts[ $loop ], is_array( $units ) && isset( $units[ $loop ] ) ? $units[ $loop ] : '' );
		$product->save_meta_data();
	}
}
