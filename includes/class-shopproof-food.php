<?php
/**
 * Food information (Regulation (EU) No 1169/2011, Art. 9 and 14): the food details shoppers must
 * see before they buy, in a "Food information" tab next to the product description, as food shops
 * usually show them. Per-product values sit in a "Food" panel of the product editor; the food
 * business defaults to the one set on the Shopproof page. Nothing shows on a product without food
 * values, and no value is ever made up. Same fields, wording and EU rounding as the Shopify app's
 * Food information block.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Food information on product pages.
 */
class Shopproof_Food {

	const META_PREFIX = '_shopproof_food_';

	/**
	 * Text fields: key => [ most characters, multi line ].
	 */
	const TEXT_FIELDS = array(
		'name'        => array( 200, false ),
		'ingredients' => array( 3000, true ),
		'traces'      => array( 300, false ),
		'net'         => array( 60, false ),
		'drained'     => array( 60, false ),
		'storage'     => array( 1000, true ),
		'origin'      => array( 200, false ),
		'business'    => array( 500, true ),
	);

	/**
	 * Nutrients in the order of Annex XV, in grams per 100 g or 100 ml.
	 */
	const NUTRIENTS = array( 'fat', 'saturates', 'carbs', 'sugars', 'fibre', 'protein', 'salt' );

	/**
	 * The 14 allergens of Annex II.
	 */
	const ALLERGENS = array( 'gluten', 'crustaceans', 'eggs', 'fish', 'peanuts', 'soybeans', 'milk', 'nuts', 'celery', 'mustard', 'sesame', 'sulphites', 'lupin', 'molluscs' );

	const NUTRI_SCORES = array( 'A', 'B', 'C', 'D', 'E' );
	const BASES        = array( '100 g', '100 ml' );

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'product_data_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'product_tab' ) );
		add_shortcode( 'shopproof_food_information', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The food values of a product. Variations use their parent product.
	 *
	 * @param WC_Product $product Product.
	 * @return array<string,string> Every field, '' when empty; allergens as a comma list.
	 */
	public static function for_product( $product ) {
		$product = Shopproof_Notes::parent( $product );
		$keys    = array_merge( array_keys( self::TEXT_FIELDS ), array( 'allergens', 'alcohol', 'nutriscore', 'basis', 'energy_kj', 'energy_kcal' ), self::NUTRIENTS );
		$values  = array();
		foreach ( $keys as $key ) {
			$values[ $key ] = Shopproof_Notes::meta( $product, self::META_PREFIX . $key );
		}
		return $values;
	}

	/**
	 * Whether a product has any food value. The shop's default food business alone does not
	 * count, or every product of a shop would show a food tab.
	 *
	 * @param array<string,string> $values Values from for_product().
	 * @return bool
	 */
	public static function has_content( array $values ) {
		unset( $values['basis'] );
		return array() !== array_filter(
			$values,
			static function ( $v ) {
				return '' !== $v;
			}
		);
	}

	/**
	 * A nutrient in grams, rounded as the EU rounding guidance (2012) asks.
	 *
	 * @param string $value   Value as entered.
	 * @param string $nutrient Nutrient key.
	 * @return string
	 */
	public static function round_nutrient( $value, $nutrient ) {
		$x      = (float) str_replace( ',', '.', $value );
		$low    = 0.5;
		$less   = '<0.5';
		$high   = 10.0;
		$places = 1;
		if ( 'saturates' === $nutrient ) {
			$low  = 0.1;
			$less = '<0.1';
		} elseif ( 'salt' === $nutrient ) {
			$low    = 0.0125;
			$less   = '<0.01';
			$high   = 1.0;
			$places = 2;
		}
		if ( $x <= 0 ) {
			$out = '0';
		} elseif ( $x <= $low ) {
			$out = $less;
		} else {
			$rounded = round( $x, $places );
			if ( $rounded >= $high ) {
				$rounded = 'salt' === $nutrient ? round( $x, 1 ) : round( $x );
			}
			$out = self::number( $rounded );
		}
		return str_replace( '.', Shopproof_Notes::decimal_sign(), $out );
	}

	/**
	 * A number without trailing zeros.
	 *
	 * @param float $value Value.
	 * @return string
	 */
	private static function number( $value ) {
		$text = rtrim( rtrim( number_format( $value, 2, '.', '' ), '0' ), '.' );
		return '' === $text ? '0' : $text;
	}

	/**
	 * A text with *stars* around allergens, escaped, with the allergens in bold.
	 *
	 * @param string $text Ingredients.
	 * @return string HTML.
	 */
	public static function ingredients_html( $text ) {
		$parts = explode( '*', esc_html( $text ) );
		$html  = '';
		foreach ( $parts as $i => $part ) {
			$html .= 1 === $i % 2 ? '<strong>' . $part . '</strong>' : $part;
		}
		return $html;
	}

	/**
	 * The food information block, or '' when the product has no food values.
	 *
	 * @param WC_Product $product Product.
	 * @param bool       $heading Show a heading.
	 * @return string HTML.
	 */
	public static function render( $product, $heading = true ) {
		$v = self::for_product( $product );
		if ( ! self::has_content( $v ) ) {
			return '';
		}
		$business = '' !== $v['business'] ? $v['business'] : Shopproof_Notes::all()['food']['business'];
		$rows     = '';
		$row      = static function ( string $label, string $html ) {
			return '<dt>' . esc_html( $label ) . '</dt><dd>' . $html . '</dd>';
		};
		if ( '' !== $v['name'] ) {
			$rows .= $row( Shopproof_Notes::t( 'food.name' ), esc_html( $v['name'] ) );
		}
		if ( '' !== $v['ingredients'] ) {
			$rows .= $row( Shopproof_Notes::t( 'food.ingredients' ), self::ingredients_html( $v['ingredients'] ) );
		}
		$allergens = array();
		foreach ( explode( ',', $v['allergens'] ) as $code ) {
			$code = trim( $code );
			if ( in_array( $code, self::ALLERGENS, true ) ) {
				$allergens[] = Shopproof_Notes::t( 'food.a.' . $code );
			}
		}
		if ( array() !== $allergens ) {
			$rows .= $row( Shopproof_Notes::t( 'food.contains' ), esc_html( implode( ', ', $allergens ) ) );
		}
		foreach ( array( 'traces', 'net', 'drained', 'storage', 'origin' ) as $key ) {
			if ( '' !== $v[ $key ] ) {
				$rows .= $row( Shopproof_Notes::t( 'food.' . $key ), nl2br( esc_html( $v[ $key ] ) ) );
			}
		}
		if ( '' !== $v['alcohol'] ) {
			$rows .= $row( Shopproof_Notes::t( 'food.alcohol' ), esc_html( str_replace( '.', Shopproof_Notes::decimal_sign(), $v['alcohol'] ) . ' % vol' ) );
		}
		if ( '' !== $business ) {
			$rows .= $row( Shopproof_Notes::t( 'food.business' ), nl2br( esc_html( $business ) ) );
		}
		if ( '' !== $v['nutriscore'] ) {
			$rows .= $row( 'Nutri-Score', esc_html( $v['nutriscore'] ) );
		}
		$html = '';
		if ( $heading ) {
			$html .= '<h2>' . esc_html( Shopproof_Notes::t( 'food.heading' ) ) . '</h2>';
		}
		if ( '' !== $rows ) {
			$html .= '<dl>' . $rows . '</dl>';
		}
		$html .= self::nutrition_table( $v );
		Shopproof_Notes::enqueue_style();
		return '<div class="shopproof shopproof-food">' . $html . '</div>';
	}

	/**
	 * The nutrition declaration table, or '' when no nutrient is filled in.
	 *
	 * @param array<string,string> $v Values from for_product().
	 * @return string HTML.
	 */
	private static function nutrition_table( array $v ) {
		$any = '' !== $v['energy_kj'] || '' !== $v['energy_kcal'];
		foreach ( self::NUTRIENTS as $key ) {
			$any = $any || '' !== $v[ $key ];
		}
		if ( ! $any ) {
			return '';
		}
		$basis = in_array( $v['basis'], self::BASES, true ) ? $v['basis'] : '100 g';
		$kj    = '' !== $v['energy_kj'] ? (float) str_replace( ',', '.', $v['energy_kj'] ) : null;
		$kcal  = '' !== $v['energy_kcal'] ? (float) str_replace( ',', '.', $v['energy_kcal'] ) : ( null !== $kj ? $kj / 4.184 : null );
		$body  = '';
		if ( null !== $kcal ) {
			$energy = ( null !== $kj ? round( $kj ) . ' kJ / ' : '' ) . round( $kcal ) . ' kcal';
			$body  .= '<tr><th scope="row">' . esc_html( Shopproof_Notes::t( 'food.n.energy' ) ) . '</th><td>' . esc_html( $energy ) . '</td></tr>';
		}
		foreach ( self::NUTRIENTS as $key ) {
			if ( '' === $v[ $key ] ) {
				continue;
			}
			$sub   = 'saturates' === $key || 'sugars' === $key ? ' class="shopproof-food__sub"' : '';
			$body .= '<tr><th scope="row"' . $sub . '>' . esc_html( Shopproof_Notes::t( 'food.n.' . $key ) ) . '</th><td>' . esc_html( self::round_nutrient( $v[ $key ], $key ) . ' g' ) . '</td></tr>';
		}
		return '<table class="shopproof-food__n"><caption>' . esc_html( Shopproof_Notes::t( 'food.nutrition', array( 'basis' => $basis ) ) ) . '</caption>'
			. '<thead><tr><th scope="col">' . esc_html( Shopproof_Notes::t( 'food.average' ) ) . '</th><th scope="col">' . esc_html( $basis ) . '</th></tr></thead>'
			. '<tbody>' . $body . '</tbody></table>';
	}


	/**
	 * Add the "Food information" tab right after the description on products with food values.
	 *
	 * @param array<string,array<string,mixed>> $tabs Product tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function product_tab( $tabs ) {
		global $product;
		if ( ! is_array( $tabs ) || ! $product instanceof WC_Product || Shopproof_Blocks::placed( 'food-information' ) || ! self::has_content( self::for_product( $product ) ) ) {
			return $tabs;
		}
		$tabs['shopproof_food'] = array(
			'title'    => Shopproof_Notes::t( 'food.heading' ),
			'priority' => 15,
			'callback' => array( __CLASS__, 'tab_content' ),
		);
		return $tabs;
	}

	/**
	 * Print the tab content, with a heading as WooCommerce's own Description tab has.
	 *
	 * @return void
	 */
	public static function tab_content() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::render( $product, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() escapes every value.
		}
	}

	/**
	 * [shopproof_food_information id="123"]: the block for a product, by default the current one.
	 *
	 * @param array<string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => '' ), is_array( $atts ) ? $atts : array(), 'shopproof_food_information' );
		$id      = is_string( $atts['id'] ) ? $atts['id'] : '';
		$product = '' !== $id ? wc_get_product( absint( $id ) ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		return $product instanceof WC_Product ? self::render( $product ) : '';
	}

	/**
	 * Labels for the product editor fields.
	 *
	 * @return array<string,string>
	 */
	public static function labels() {
		return array(
			'name'        => __( 'Name of the food', 'shopproof' ),
			'ingredients' => __( 'Ingredients', 'shopproof' ),
			'allergens'   => __( 'Allergens it contains', 'shopproof' ),
			'traces'      => __( 'May contain', 'shopproof' ),
			'net'         => __( 'Net quantity', 'shopproof' ),
			'drained'     => __( 'Drained net weight', 'shopproof' ),
			'storage'     => __( 'Storage and use', 'shopproof' ),
			'origin'      => __( 'Country of origin', 'shopproof' ),
			'alcohol'     => __( 'Alcohol (% vol)', 'shopproof' ),
			'business'    => __( 'Food business name and address', 'shopproof' ),
			'nutriscore'  => __( 'Nutri-Score', 'shopproof' ),
			'basis'       => __( 'Nutrition values per', 'shopproof' ),
			'energy_kj'   => __( 'Energy (kJ)', 'shopproof' ),
			'energy_kcal' => __( 'Energy (kcal)', 'shopproof' ),
			'fat'         => __( 'Fat (g)', 'shopproof' ),
			'saturates'   => __( 'of which saturates (g)', 'shopproof' ),
			'carbs'       => __( 'Carbohydrate (g)', 'shopproof' ),
			'sugars'      => __( 'of which sugars (g)', 'shopproof' ),
			'fibre'       => __( 'Fibre (g)', 'shopproof' ),
			'protein'     => __( 'Protein (g)', 'shopproof' ),
			'salt'        => __( 'Salt (g)', 'shopproof' ),
		);
	}

	/**
	 * Names of the allergens for the product editor.
	 *
	 * @return array<string,string>
	 */
	public static function allergen_names() {
		return array(
			'gluten'      => __( 'Cereals containing gluten', 'shopproof' ),
			'crustaceans' => __( 'Crustaceans', 'shopproof' ),
			'eggs'        => __( 'Eggs', 'shopproof' ),
			'fish'        => __( 'Fish', 'shopproof' ),
			'peanuts'     => __( 'Peanuts', 'shopproof' ),
			'soybeans'    => __( 'Soybeans', 'shopproof' ),
			'milk'        => __( 'Milk', 'shopproof' ),
			'nuts'        => __( 'Nuts', 'shopproof' ),
			'celery'      => __( 'Celery', 'shopproof' ),
			'mustard'     => __( 'Mustard', 'shopproof' ),
			'sesame'      => __( 'Sesame seeds', 'shopproof' ),
			'sulphites'   => __( 'Sulphur dioxide and sulphites', 'shopproof' ),
			'lupin'       => __( 'Lupin', 'shopproof' ),
			'molluscs'    => __( 'Molluscs', 'shopproof' ),
		);
	}

	/**
	 * Add the "Food" panel to the product editor.
	 *
	 * @param array<string,array<string,mixed>> $tabs Product data tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function product_data_tab( $tabs ) {
		$tabs['shopproof_food'] = array(
			'label'    => __( 'Food', 'shopproof' ),
			'target'   => 'shopproof_food_data',
			'class'    => array(),
			'priority' => 77,
		);
		return $tabs;
	}

	/**
	 * Print the panel fields.
	 *
	 * @return void
	 */
	public static function product_data_panel() {
		global $product_object;
		$values = $product_object instanceof WC_Product ? self::for_product( $product_object ) : array();
		$value  = static function ( string $key ) use ( $values ) {
			return isset( $values[ $key ] ) ? $values[ $key ] : '';
		};
		$labels = self::labels();
		echo '<div id="shopproof_food_data" class="panel woocommerce_options_panel hidden">';
		echo '<p class="form-field">' . esc_html__( 'For food and drinks only. Shoppers must see these details before they buy (EU food information rules, Regulation 1169/2011). They show in a "Food information" tab next to the description, in the language of the page. Products with nothing filled in here show no tab. Enter the texts in the language of the country you sell in.', 'shopproof' ) . '</p>';
		foreach ( array( 'name', 'ingredients' ) as $key ) {
			self::text_field( $key, $labels[ $key ], $value( $key ) );
		}
		echo '<p class="form-field"><em>' . esc_html__( 'Mark allergens in the ingredients with stars, for example: sugar, *milk* powder. They show in bold, as the rules ask.', 'shopproof' ) . '</em></p>';
		$chosen = array_map( 'trim', explode( ',', $value( 'allergens' ) ) );
		echo '<fieldset class="form-field"><legend>' . esc_html( $labels['allergens'] ) . '</legend><span class="wrap">';
		foreach ( self::allergen_names() as $code => $name ) {
			echo '<label style="display:inline-block;margin:0 1em .3em 0;float:none;width:auto"><input type="checkbox" name="shopproof_food_allergens[]" value="' . esc_attr( $code ) . '" ' . checked( in_array( $code, $chosen, true ), true, false ) . ' /> ' . esc_html( $name ) . '</label>';
		}
		echo '</span></fieldset>';
		foreach ( array( 'traces', 'net', 'drained', 'storage', 'origin' ) as $key ) {
			self::text_field( $key, $labels[ $key ], $value( $key ) );
		}
		self::number_field( 'alcohol', $labels['alcohol'], $value( 'alcohol' ), __( 'Only for drinks with more than 1.2 % alcohol.', 'shopproof' ) );
		self::text_field( 'business', $labels['business'], $value( 'business' ), __( 'Leave empty to use the one set on the Shopproof page, under Product pages.', 'shopproof' ) );
		woocommerce_wp_select(
			array(
				'id'      => 'shopproof_food_nutriscore',
				'label'   => $labels['nutriscore'],
				'value'   => $value( 'nutriscore' ),
				'options' => array( '' => __( 'None', 'shopproof' ) ) + array_combine( self::NUTRI_SCORES, self::NUTRI_SCORES ),
			)
		);
		echo '<p class="form-field"><strong>' . esc_html__( 'Nutrition declaration', 'shopproof' ) . '</strong><br />' . esc_html__( 'Enter the values from your lab sheet. They are rounded the EU way. The EU expects energy, fat, saturates, carbohydrate, sugars, protein and salt; only filled values show.', 'shopproof' ) . '</p>';
		woocommerce_wp_select(
			array(
				'id'      => 'shopproof_food_basis',
				'label'   => $labels['basis'],
				'value'   => $value( 'basis' ),
				'options' => array_combine( self::BASES, self::BASES ),
			)
		);
		foreach ( array_merge( array( 'energy_kj', 'energy_kcal' ), self::NUTRIENTS ) as $key ) {
			self::number_field( $key, $labels[ $key ], $value( $key ), 'energy_kcal' === $key ? __( 'Leave empty to work it out from kJ.', 'shopproof' ) : '' );
		}
		echo '<p class="form-field"><em>' . esc_html__( 'Shopproof gives technical help, not legal advice. Check the details with your producer.', 'shopproof' ) . '</em></p>';
		echo '</div>';
	}

	/**
	 * One text field of the panel.
	 *
	 * @param string $key         Field key.
	 * @param string $label       Label.
	 * @param string $value       Value.
	 * @param string $description Help text.
	 * @return void
	 */
	private static function text_field( $key, $label, $value, $description = '' ) {
		$args = array(
			'id'          => 'shopproof_food_' . $key,
			'label'       => $label,
			'value'       => $value,
			'description' => $description,
			'desc_tip'    => '' !== $description,
		);
		if ( self::TEXT_FIELDS[ $key ][1] ) {
			$args['rows'] = 3;
			woocommerce_wp_textarea_input( $args );
		} else {
			woocommerce_wp_text_input( $args );
		}
	}

	/**
	 * One number field of the panel.
	 *
	 * @param string $key         Field key.
	 * @param string $label       Label.
	 * @param string $value       Value.
	 * @param string $description Help text.
	 * @return void
	 */
	private static function number_field( $key, $label, $value, $description = '' ) {
		woocommerce_wp_text_input(
			array(
				'id'                => 'shopproof_food_' . $key,
				'label'             => $label,
				'value'             => $value,
				'type'              => 'number',
				'description'       => $description,
				'desc_tip'          => '' !== $description,
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
			)
		);
	}

	/**
	 * A non-negative number as typed (comma or point), or '' when it is not one.
	 *
	 * @param string $raw Raw value.
	 * @return string
	 */
	public static function clean_number( $raw ) {
		$text = str_replace( ',', '.', trim( $raw ) );
		if ( 1 !== preg_match( '/^\d{1,6}(\.\d{1,4})?$/', $text ) ) {
			return '';
		}
		return self::number( (float) $text );
	}

	/**
	 * Save the panel fields. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		foreach ( self::TEXT_FIELDS as $key => $spec ) {
			Shopproof_Notes::save_meta( $product, 'shopproof_food_' . $key, self::META_PREFIX . $key, $spec[0], $spec[1] );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the nonce.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_key() on each value.
		$posted    = isset( $_POST['shopproof_food_allergens'] ) && is_array( $_POST['shopproof_food_allergens'] ) ? array_map( 'sanitize_key', array_filter( wp_unslash( $_POST['shopproof_food_allergens'] ), 'is_string' ) ) : array();
		$allergens = array_values( array_intersect( self::ALLERGENS, $posted ) );
		$choices   = array(
			'nutriscore' => self::NUTRI_SCORES,
			'basis'      => self::BASES,
		);
		$values    = array( 'allergens' => implode( ',', $allergens ) );
		foreach ( $choices as $key => $allowed ) {
			$raw            = isset( $_POST[ 'shopproof_food_' . $key ] ) && is_string( $_POST[ 'shopproof_food_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'shopproof_food_' . $key ] ) ) : '';
			$values[ $key ] = in_array( $raw, $allowed, true ) && '100 g' !== $raw ? $raw : '';
		}
		foreach ( array_merge( array( 'alcohol', 'energy_kj', 'energy_kcal' ), self::NUTRIENTS ) as $key ) {
			$raw            = isset( $_POST[ 'shopproof_food_' . $key ] ) && is_string( $_POST[ 'shopproof_food_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'shopproof_food_' . $key ] ) ) : '';
			$values[ $key ] = self::clean_number( $raw );
		}
		// phpcs:enable
		foreach ( $values as $key => $value ) {
			if ( '' === $value ) {
				$product->delete_meta_data( self::META_PREFIX . $key );
			} else {
				$product->update_meta_data( self::META_PREFIX . $key, $value );
			}
		}
	}
}
