<?php
/**
 * Product safety details set once per brand (feature parity with the Shopify app's vendor
 * profiles and Shopware's manufacturers, decision 0032). The manufacturer, the EU responsible
 * person and warnings are fields on each brand: WooCommerce's own Brands (Products, Brands, since
 * WooCommerce 9.6) or a popular brands plugin. A product without its own details uses its brand's,
 * then the details for the whole shop.
 *
 * As in the Shopify app: a brand with a manufacturer but no responsible person means the maker is
 * in the EU, so the shop's default responsible person is not borrowed for it. Warnings come from
 * the product, else from the brand.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Safety profiles on brand terms.
 */
class Shopproof_Safety_Brands {

	/**
	 * Term meta prefix, the same as on products.
	 */
	const META_PREFIX = '_shopproof_safety_';

	/**
	 * Brand taxonomies Shopproof knows: WooCommerce Brands, Perfect Brands for WooCommerce and
	 * YITH WooCommerce Brands. Filter shopproof_safety_brand_taxonomies to add another.
	 */
	const TAXONOMIES = array( 'product_brand', 'pwb-brand', 'yith_product_brand' );

	/**
	 * Most brands listed on the Product safety tab.
	 */
	const LIST_MAX = 300;

	/**
	 * Nonce action of the brand fields.
	 */
	const NONCE = 'shopproof_brand_safety';

	/**
	 * Profiles read in this request, by term ID.
	 *
	 * @var array<int,array<string,string>>
	 */
	private static $cache = array();

	/**
	 * Hook in. Brand taxonomies are registered on init, so the screens hook in on admin_init.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'admin_hooks' ) );
		add_action( 'edited_term', array( __CLASS__, 'forget' ) );
		add_action( 'delete_term', array( __CLASS__, 'forget' ) );
	}

	/**
	 * Fields on the brand add and edit screens.
	 *
	 * @return void
	 */
	public static function admin_hooks() {
		foreach ( self::taxonomies() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'add_fields' ) );
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'edit_fields' ) );
			add_action( 'created_' . $taxonomy, array( __CLASS__, 'save_term' ) );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save_term' ) );
		}
	}

	/**
	 * Slugs of product attributes that name the brand or maker (zero-thought plan item 6): many
	 * shops keep brands as an attribute such as "Brand" or "Marke" instead of a brands taxonomy.
	 */
	const ATTRIBUTE_SLUGS = array( 'brand', 'brands', 'marke', 'marken', 'hersteller', 'manufacturer', 'maker', 'marque', 'marca', 'merk', 'producent', 'fabricant', 'produttore', 'fabricante' );

	/**
	 * Global product attributes that name the brand, as taxonomies (pa_brand). Pure apart from
	 * reading WooCommerce's attribute list.
	 *
	 * @return list<string>
	 */
	public static function attribute_taxonomies() {
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) || ! function_exists( 'wc_attribute_taxonomy_name' ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) wc_get_attribute_taxonomies() as $attribute ) {
			$slug = is_object( $attribute ) && isset( $attribute->attribute_name ) && is_string( $attribute->attribute_name ) ? $attribute->attribute_name : '';
			if ( self::brand_slug( $slug ) ) {
				$out[] = wc_attribute_taxonomy_name( $slug );
			}
		}
		return $out;
	}

	/**
	 * Whether an attribute slug names the brand or maker. Pure.
	 *
	 * @param string $slug Attribute slug, without pa_.
	 * @return bool
	 */
	public static function brand_slug( $slug ) {
		$slug = strtolower( trim( (string) $slug ) );
		return '' !== $slug && in_array( str_replace( '_', '-', $slug ), self::ATTRIBUTE_SLUGS, true );
	}

	/**
	 * The brand taxonomies active on this site.
	 *
	 * @return list<string>
	 */
	public static function taxonomies() {
		$wanted = apply_filters( 'shopproof_safety_brand_taxonomies', array_merge( self::TAXONOMIES, self::attribute_taxonomies() ) );
		$out    = array();
		foreach ( is_array( $wanted ) ? $wanted : array() as $taxonomy ) {
			if ( is_string( $taxonomy ) && taxonomy_exists( $taxonomy ) && ! in_array( $taxonomy, $out, true ) ) {
				$out[] = $taxonomy;
			}
		}
		return $out;
	}

	/**
	 * Fields a brand profile holds: the manufacturer, the responsible person and warnings.
	 *
	 * @return array<string,string> Field to type.
	 */
	public static function fields() {
		return Shopproof_Safety::PARTY_FIELDS + array( 'warnings' => 'textarea' );
	}

	/**
	 * A brand's saved profile, every field present ('' when empty).
	 *
	 * @param int $term_id Brand term ID.
	 * @return array<string,string>
	 */
	public static function profile( $term_id ) {
		$term_id = (int) $term_id;
		if ( ! isset( self::$cache[ $term_id ] ) ) {
			$out = array();
			foreach ( array_keys( self::fields() ) as $field ) {
				$value         = $term_id > 0 ? get_term_meta( $term_id, self::META_PREFIX . $field, true ) : '';
				$out[ $field ] = is_string( $value ) ? $value : '';
			}
			self::$cache[ $term_id ] = $out;
		}
		return self::$cache[ $term_id ];
	}

	/**
	 * Whether a profile has anything a product page would use.
	 *
	 * @param array<string,string> $profile Profile.
	 * @return bool
	 */
	public static function has_profile( array $profile ) {
		return '' !== $profile['manufacturer_name'] || '' !== $profile['responsible_name'] || '' !== $profile['warnings'];
	}

	/**
	 * Save a brand's profile. Empty fields are removed.
	 *
	 * @param int                 $term_id Brand term ID.
	 * @param array<string,mixed> $values  Raw values by field.
	 * @return void
	 */
	public static function save_profile( $term_id, array $values ) {
		foreach ( self::fields() as $field => $type ) {
			$value = Shopproof_Safety::clean( $type, isset( $values[ $field ] ) ? $values[ $field ] : '' );
			if ( '' === $value ) {
				delete_term_meta( (int) $term_id, self::META_PREFIX . $field );
			} else {
				update_term_meta( (int) $term_id, self::META_PREFIX . $field, $value );
			}
		}
		self::forget( (int) $term_id );
	}

	/**
	 * Drop a term from this request's cache.
	 *
	 * @param mixed $term_id Term ID.
	 * @return void
	 */
	public static function forget( $term_id ) {
		if ( is_numeric( $term_id ) ) {
			unset( self::$cache[ (int) $term_id ] );
		}
	}

	/**
	 * The profile of a product's brand: the first of its brands, in name order, that names a
	 * manufacturer, else the first that has any details (a responsible person or warnings only).
	 * The Overview counts a product as done by the same rule. Null when no brand has a profile.
	 *
	 * @param WC_Product $product Product (not a variation; the caller passes the parent).
	 * @return array<string,string>|null
	 */
	public static function for_product( $product ) {
		$first = null;
		foreach ( self::taxonomies() as $taxonomy ) {
			$terms = get_the_terms( $product->get_id(), $taxonomy );
			if ( ! is_array( $terms ) ) {
				continue;
			}
			usort(
				$terms,
				static function ( $a, $b ) {
					return strcasecmp( $a->name, $b->name );
				}
			);
			foreach ( $terms as $term ) {
				$profile = self::profile( $term->term_id );
				if ( '' !== $profile['manufacturer_name'] ) {
					return $profile;
				}
				if ( null === $first && self::has_profile( $profile ) ) {
					$first = $profile;
				}
			}
		}//end foreach
		return $first;
	}

	/**
	 * What a product falls back to for each field: its brand's profile, else the shop defaults.
	 * Each party (manufacturer, responsible person) comes whole from one place.
	 *
	 * @param WC_Product $product   Product (not a variation).
	 * @param bool       $own_maker Whether the product names its own manufacturer. Then the
	 *                              brand's maker is not used, and a brand without a responsible
	 *                              person does not mean the product's maker is in the EU.
	 * @return array<string,string> Party fields and warnings.
	 */
	public static function fallback( $product, $own_maker = false ) {
		$defaults = Shopproof_Safety::defaults();
		$brand    = self::for_product( $product );
		$out      = $defaults + array( 'warnings' => '' );
		if ( null === $brand ) {
			return $out;
		}
		$parts    = array( 'name', 'address', 'email', 'url' );
		$by_brand = ! $own_maker && '' !== $brand['manufacturer_name'];
		if ( $by_brand ) {
			foreach ( $parts as $part ) {
				$out[ 'manufacturer_' . $part ] = $brand[ 'manufacturer_' . $part ];
			}
		}
		foreach ( $parts as $part ) {
			if ( '' !== $brand['responsible_name'] ) {
				$out[ 'responsible_' . $part ] = $brand[ 'responsible_' . $part ];
			} elseif ( $by_brand ) {
				// The brand's maker is in the EU: no responsible person, not the shop's default one.
				$out[ 'responsible_' . $part ] = '';
			}
		}
		$out['warnings'] = $brand['warnings'];
		return $out;
	}

	/**
	 * Labels of the brand fields.
	 *
	 * @return array<string,string>
	 */
	private static function labels() {
		$labels             = Shopproof_Safety::labels();
		$labels['warnings'] = __( 'Warnings and safety information', 'shopproof' );
		return $labels;
	}

	/**
	 * One field's input.
	 *
	 * @param string $field Field.
	 * @param string $type  Type.
	 * @param string $value Value.
	 * @return string HTML.
	 */
	private static function input( $field, $type, $value ) {
		$id   = 'shopproof-brand-safety-' . str_replace( '_', '-', $field );
		$name = 'shopproof_brand_safety[' . $field . ']';
		if ( 'textarea' === $type ) {
			return '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3" class="large-text">' . esc_textarea( $value ) . '</textarea>';
		}
		$input = 'email' === $type ? 'email' : ( 'url' === $type ? 'url' : 'text' );
		return '<input type="' . esc_attr( $input ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text" />';
	}

	/**
	 * The words above the fields.
	 *
	 * @return string
	 */
	private static function intro() {
		return __( 'Product safety (Shopproof): shoppers see these details on the product pages of this brand, unless a product has its own. Leave the responsible person empty when the maker is in the EU. Empty fields use the details for the whole shop from WooCommerce > Shopproof.', 'shopproof' );
	}

	/**
	 * Fields on the "Add new brand" form.
	 *
	 * @return void
	 */
	public static function add_fields() {
		wp_nonce_field( self::NONCE, 'shopproof_brand_safety_nonce' );
		echo '<div class="form-field"><p><strong>' . esc_html__( 'Product safety', 'shopproof' ) . '</strong><br>' . esc_html( self::intro() ) . '</p></div>';
		$labels = self::labels();
		foreach ( self::fields() as $field => $type ) {
			echo '<div class="form-field"><label for="' . esc_attr( 'shopproof-brand-safety-' . str_replace( '_', '-', $field ) ) . '">' . esc_html( $labels[ $field ] ) . '</label>';
			echo self::input( $field, $type, '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in input().
			echo '</div>';
		}
	}

	/**
	 * Fields on the brand edit screen. Opened from the Product safety tab's "Add details" link,
	 * an empty manufacturer name starts with the brand's name; nothing is saved until the shop
	 * presses Update.
	 *
	 * @param WP_Term $term Brand.
	 * @return void
	 */
	public static function edit_fields( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return;
		}
		$profile = self::profile( $term->term_id );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only: fills a field the shop still has to save.
		if ( isset( $_GET['shopproof_prefill'] ) && ! isset( $_GET['message'] ) && '' === $profile['manufacturer_name'] ) {
			$profile['manufacturer_name'] = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
		}
		$labels = self::labels();
		echo '<tr class="form-field"><th scope="row" colspan="2" style="padding-bottom:0"><h2 id="shopproof-brand-safety" style="margin:1em 0 0">' . esc_html__( 'Product safety', 'shopproof' ) . '</h2>';
		wp_nonce_field( self::NONCE, 'shopproof_brand_safety_nonce' );
		echo '<p class="description" style="font-weight:400">' . esc_html( self::intro() ) . '</p></th></tr>';
		foreach ( self::fields() as $field => $type ) {
			echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( 'shopproof-brand-safety-' . str_replace( '_', '-', $field ) ) . '">' . esc_html( $labels[ $field ] ) . '</label></th><td>';
			echo self::input( $field, $type, $profile[ $field ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in input().
			if ( 'warnings' === $field ) {
				echo '<p class="description">' . esc_html__( 'Shown on products of this brand that have no warnings of their own.', 'shopproof' ) . '</p>';
			}
			echo '</td></tr>';
		}
	}

	/**
	 * Save the fields when a brand is added or updated.
	 *
	 * @param int $term_id Brand term ID.
	 * @return void
	 */
	public static function save_term( $term_id ) {
		if ( ! isset( $_POST['shopproof_brand_safety_nonce'], $_POST['shopproof_brand_safety'] ) || ! is_string( $_POST['shopproof_brand_safety_nonce'] ) || ! is_array( $_POST['shopproof_brand_safety'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shopproof_brand_safety_nonce'] ) ), self::NONCE ) || ! current_user_can( 'edit_term', (int) $term_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- save_profile() cleans each value by field type.
		$raw    = wp_unslash( $_POST['shopproof_brand_safety'] );
		$raw    = is_array( $raw ) ? $raw : array();
		$values = array();
		foreach ( array_keys( self::fields() ) as $field ) {
			$values[ $field ] = isset( $raw[ $field ] ) && is_string( $raw[ $field ] ) ? $raw[ $field ] : '';
		}
		self::save_profile( (int) $term_id, $values );
	}

	/**
	 * The brands for the Product safety tab, in name order, with their profile state.
	 *
	 * @return list<array{id:int,name:string,taxonomy:string,count:int,set:bool,url:string}>
	 */
	public static function overview() {
		$out = array();
		foreach ( self::taxonomies() as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => self::LIST_MAX,
					'orderby'    => 'name',
				)
			);
			if ( ! is_array( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				if ( ! $term instanceof WP_Term || count( $out ) >= self::LIST_MAX ) {
					continue;
				}
				$set   = '' !== self::profile( $term->term_id )['manufacturer_name'];
				$url   = get_edit_term_link( $term, $taxonomy, 'product' );
				$url   = is_string( $url ) ? $url : '';
				$out[] = array(
					'id'       => (int) $term->term_id,
					'name'     => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
					'taxonomy' => $taxonomy,
					'count'    => (int) $term->count,
					'set'      => $set,
					'url'      => '' === $url || $set ? $url : add_query_arg( 'shopproof_prefill', '1', $url ) . '#shopproof-brand-safety',
				);
			}
		}//end foreach
		return $out;
	}

	/**
	 * The shop's own details as a manufacturer, for shops that make their own goods: the store
	 * name and address from WooCommerce's settings, the shop's email and its web address.
	 *
	 * @return array{manufacturer_name:string,manufacturer_address:string,manufacturer_email:string,manufacturer_url:string}
	 */
	public static function shop_details() {
		$get     = static function ( string $option ) {
			$value = get_option( $option, '' );
			return is_string( $value ) ? trim( $value ) : '';
		};
		$street  = implode( ', ', array_filter( array( $get( 'woocommerce_store_address' ), $get( 'woocommerce_store_address_2' ) ) ) );
		$town    = implode( ' ', array_filter( array( $get( 'woocommerce_store_postcode' ), $get( 'woocommerce_store_city' ) ) ) );
		$country = '';
		$code    = strtok( $get( 'woocommerce_default_country' ), ':' );
		if ( is_string( $code ) && function_exists( 'WC' ) ) {
			$names   = WC()->countries->get_countries();
			$country = isset( $names[ $code ] ) && is_string( $names[ $code ] ) ? html_entity_decode( $names[ $code ], ENT_QUOTES, 'UTF-8' ) : $code;
		}
		$email = $get( 'woocommerce_email_from_address' );
		$url   = home_url( '/' );
		return array(
			'manufacturer_name'    => html_entity_decode( $get( 'blogname' ), ENT_QUOTES, 'UTF-8' ),
			'manufacturer_address' => implode( "\n", array_filter( array( $street, $town, $country ) ) ),
			'manufacturer_email'   => is_email( $email ) ? $email : '',
			'manufacturer_url'     => 0 === strpos( $url, 'https://' ) ? $url : '',
		);
	}
}
