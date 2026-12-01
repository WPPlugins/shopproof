<?php
/**
 * Product safety information (GPSR, Regulation (EU) 2023/988 Art. 19): shop-wide defaults for the
 * manufacturer and the EU responsible person, per-product values in a "Product safety" panel, and
 * the block on the product page: by default one line near the Add to cart button that opens to the
 * details, or a "Product safety" tab. Hazardous chemicals also get their hazard label elements (CLP
 * Art. 48a, see Shopproof_Hazards), which stay visible. Many products at once: bulk edit in the
 * products list, and columns in WooCommerce's own product CSV export and import.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product safety data and its display.
 */
class Shopproof_Safety {

	const OPTION      = 'shopproof_safety_defaults';
	const DISPLAY     = 'shopproof_safety_display';
	const META_PREFIX = '_shopproof_safety_';

	/**
	 * Prefix of our columns in WooCommerce's product CSV export and import.
	 */
	const COLUMN_PREFIX = 'shopproof_safety_';

	/**
	 * Fields that can have a shop-wide default, with their type.
	 */
	const PARTY_FIELDS = array(
		'manufacturer_name'    => 'text',
		'manufacturer_address' => 'textarea',
		'manufacturer_email'   => 'email',
		'manufacturer_url'     => 'url',
		'responsible_name'     => 'text',
		'responsible_address'  => 'textarea',
		'responsible_email'    => 'email',
		'responsible_url'      => 'url',
	);

	/**
	 * Fields only set per product.
	 */
	const PRODUCT_FIELDS = array(
		'identifiers'              => 'textarea',
		'warnings'                 => 'textarea',
		'hazard_pictograms'        => 'pictograms',
		'hazard_signal'            => 'signal',
		'hazard_statements'        => 'textarea',
		'precautionary_statements' => 'textarea',
		'data_info'                => 'textarea',
		'data_info_url'            => 'url',
	);

	/**
	 * Hazard label fields: per product only, not in bulk edit (the CSV columns cover many products).
	 */
	const HAZARD_FIELDS = array( 'hazard_pictograms', 'hazard_signal', 'hazard_statements', 'precautionary_statements' );

	/**
	 * Data Act notice fields for connected products (Regulation (EU) 2023/2854 Art. 3(2), rule
	 * EU-DA-01), shown in their own group of the product editor.
	 */
	const DATA_FIELDS = array( 'data_info', 'data_info_url' );

	/**
	 * Where the block goes on product pages: one line near the Add to cart button, or a tab.
	 */
	const DISPLAYS = array( 'compact', 'tab' );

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
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'summary_block' ), 35 );
		foreach ( Shopproof_Compat::ADD_TO_CART_BLOCKS as $name ) {
			add_filter( 'render_block_' . $name, array( __CLASS__, 'after_add_to_cart_block' ), 10, 3 );
		}
		add_shortcode( 'shopproof_product_safety', array( __CLASS__, 'shortcode' ) );
		add_action( 'woocommerce_product_bulk_edit_end', array( __CLASS__, 'bulk_edit_fields' ) );
		add_action( 'woocommerce_product_bulk_edit_save', array( __CLASS__, 'bulk_edit_save' ) );
		add_filter( 'woocommerce_product_export_column_names', array( __CLASS__, 'export_columns' ) );
		add_filter( 'woocommerce_product_export_product_default_columns', array( __CLASS__, 'export_columns' ) );
		foreach ( array_keys( self::PARTY_FIELDS + self::PRODUCT_FIELDS ) as $field ) {
			add_filter( 'woocommerce_product_export_product_column_' . self::COLUMN_PREFIX . $field, array( __CLASS__, 'export_value' ), 10, 3 );
		}
		add_filter( 'woocommerce_csv_product_import_mapping_options', array( __CLASS__, 'import_options' ) );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( __CLASS__, 'import_default_columns' ) );
		add_filter( 'woocommerce_product_importer_formatting_callbacks', array( __CLASS__, 'import_callbacks' ), 10, 2 );
		add_action( 'woocommerce_product_import_pre_insert_product_object', array( __CLASS__, 'import_values' ), 10, 2 );
	}

	/**
	 * Labels for the admin fields.
	 *
	 * @return array<string,string>
	 */
	public static function labels() {
		return array(
			'manufacturer_name'        => __( 'Manufacturer name', 'shopproof' ),
			'manufacturer_address'     => __( 'Manufacturer postal address', 'shopproof' ),
			'manufacturer_email'       => __( 'Manufacturer email', 'shopproof' ),
			'manufacturer_url'         => __( 'Manufacturer website', 'shopproof' ),
			'responsible_name'         => __( 'EU responsible person name', 'shopproof' ),
			'responsible_address'      => __( 'EU responsible person postal address', 'shopproof' ),
			'responsible_email'        => __( 'EU responsible person email', 'shopproof' ),
			'responsible_url'          => __( 'EU responsible person website', 'shopproof' ),
			'identifiers'              => __( 'Product identifiers', 'shopproof' ),
			'warnings'                 => __( 'Warnings and safety information', 'shopproof' ),
			'hazard_pictograms'        => __( 'Hazard pictograms', 'shopproof' ),
			'hazard_signal'            => __( 'Signal word', 'shopproof' ),
			'hazard_statements'        => __( 'Hazard statements', 'shopproof' ),
			'precautionary_statements' => __( 'Precautionary statements', 'shopproof' ),
			'data_info'                => __( 'Data this product collects', 'shopproof' ),
			'data_info_url'            => __( 'Link to the manufacturer\'s data information', 'shopproof' ),
		);
	}

	/**
	 * Clean one value for its field type.
	 *
	 * @param string $type  Field type.
	 * @param mixed  $value Raw value.
	 * @return string
	 */
	public static function clean( $type, $value ) {
		if ( 'pictograms' === $type ) {
			return Shopproof_Hazards::clean_pictograms( $value );
		}
		if ( ! is_string( $value ) ) {
			return '';
		}
		switch ( $type ) {
			case 'email':
				return sanitize_email( $value );
			case 'url':
				$url = esc_url_raw( trim( $value ), array( 'https', 'http' ) );
				return substr( $url, 0, 500 );
			case 'textarea':
				return substr( sanitize_textarea_field( $value ), 0, 2000 );
			case 'signal':
				return Shopproof_Hazards::clean_signal( $value );
			default:
				return substr( sanitize_text_field( $value ), 0, 200 );
		}
	}

	/**
	 * Shop-wide defaults.
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$values = array();
		foreach ( array_keys( self::PARTY_FIELDS ) as $field ) {
			$values[ $field ] = isset( $stored[ $field ] ) && is_string( $stored[ $field ] ) ? $stored[ $field ] : '';
		}
		return $values;
	}

	/**
	 * Save shop-wide defaults.
	 *
	 * @param array<string,mixed> $values Raw values.
	 * @return void
	 */
	public static function save_defaults( array $values ) {
		$clean = array();
		foreach ( self::PARTY_FIELDS as $field => $type ) {
			$clean[ $field ] = self::clean( $type, isset( $values[ $field ] ) ? $values[ $field ] : '' );
		}
		update_option( self::OPTION, $clean, false );
	}

	/**
	 * The safety data for a product: its own values, else its brand's (Shopproof_Safety_Brands),
	 * else the shop defaults. Variations use their parent product.
	 *
	 * @param WC_Product $product Product.
	 * @return array<string,string>
	 */
	public static function for_product( $product ) {
		$parent_id = $product->get_parent_id();
		if ( $parent_id > 0 ) {
			$parent = wc_get_product( $parent_id );
			if ( $parent instanceof WC_Product ) {
				$product = $parent;
			}
		}
		$own_maker = $product->get_meta( self::META_PREFIX . 'manufacturer_name', true );
		$fallback  = Shopproof_Safety_Brands::fallback( $product, is_string( $own_maker ) && '' !== $own_maker );
		$data      = array();
		foreach ( array_keys( self::PARTY_FIELDS + self::PRODUCT_FIELDS ) as $field ) {
			$own            = $product->get_meta( self::META_PREFIX . $field, true );
			$own            = is_string( $own ) ? $own : '';
			$data[ $field ] = '' !== $own ? $own : ( isset( $fallback[ $field ] ) ? $fallback[ $field ] : '' );
		}
		return $data;
	}

	/**
	 * The JSON the storefront widget reads.
	 *
	 * @param array<string,string> $data Safety data.
	 * @return array<string,mixed>
	 */
	public static function widget_data( array $data ) {
		$identifiers = array();
		$lines       = preg_split( '/\r\n|\r|\n/', $data['identifiers'] );
		foreach ( false === $lines ? array() : $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts         = explode( ':', $line, 2 );
			$identifiers[] = 2 === count( $parts )
				? array(
					'label' => trim( $parts[0] ),
					'value' => trim( $parts[1] ),
				)
				: array(
					'label' => '',
					'value' => $line,
				);
		}
		$party  = static function ( string $prefix ) use ( $data ) {
			return array(
				'name'    => $data[ $prefix . '_name' ],
				'address' => $data[ $prefix . '_address' ],
				'email'   => $data[ $prefix . '_email' ],
				'url'     => $data[ $prefix . '_url' ],
			);
		};
		$out    = array(
			'manufacturer'      => $party( 'manufacturer' ),
			'responsiblePerson' => $party( 'responsible' ),
			'identifiers'       => $identifiers,
			'warnings'          => $data['warnings'],
		);
		$hazard = Shopproof_Hazards::for_widget( $data, Shopproof_Hazards::label_language() );
		if ( null !== $hazard ) {
			$out['hazard'] = $hazard;
		}
		if ( '' !== $data['data_info'] || '' !== $data['data_info_url'] ) {
			$out['dataInfo'] = array(
				'text' => $data['data_info'],
				'url'  => $data['data_info_url'],
			);
		}
		return $out;
	}

	/**
	 * Where the block goes on product pages: 'compact' (default) or 'tab'.
	 *
	 * @return string
	 */
	public static function display() {
		$value = get_option( self::DISPLAY, 'compact' );
		return is_string( $value ) && in_array( $value, self::DISPLAYS, true ) ? $value : 'compact';
	}

	/**
	 * Save where the block goes.
	 *
	 * @param mixed $value 'compact' or 'tab'.
	 * @return void
	 */
	public static function save_display( $value ) {
		if ( is_string( $value ) && in_array( $value, self::DISPLAYS, true ) ) {
			update_option( self::DISPLAY, $value, false );
		}
	}

	/**
	 * Whether a product has anything to show: a manufacturer or hazard label elements.
	 *
	 * @param array<string,string> $data Safety data.
	 * @return bool
	 */
	public static function has_content( array $data ) {
		return '' !== $data['manufacturer_name'] || null !== Shopproof_Hazards::for_widget( $data, 'en' );
	}

	/**
	 * The storefront element with its data, or nothing when the product has neither a manufacturer
	 * nor hazard label elements, so an empty block is never shown.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $layout  'compact' (one line that opens) or 'full' (heading and details).
	 * @return string
	 */
	public static function render( $product, $layout = 'full' ) {
		$data = self::for_product( $product );
		if ( ! self::has_content( $data ) ) {
			return '';
		}
		Shopproof_Storefront::enqueue_script();
		$json  = wp_json_encode( self::widget_data( $data ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$attrs = 'compact' === $layout ? ' layout="compact"' : ' heading-level="2"';
		return '<shopproof-safety-info lang="' . esc_attr( Shopproof_Hazards::language() ) . '"' . $attrs . '>' . wp_get_inline_script_tag( false === $json ? '{}' : $json, array( 'type' => 'application/json' ) ) . '</shopproof-safety-info>';
	}

	/**
	 * Print the compact block near the Add to cart button, when the shop chose that place.
	 *
	 * @return void
	 */
	public static function summary_block() {
		global $product;
		if ( 'compact' !== self::display() || ! Shopproof_Compat::safety_tab() || ! $product instanceof WC_Product || Shopproof_Compat::in_block_template() || Shopproof_Blocks::placed( 'product-safety' ) ) {
			return;
		}
		echo self::render( $product, 'compact' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- data is JSON with HTML characters escaped.
	}

	/**
	 * Block product pages: the one line goes right under the Add to cart block, as on classic
	 * themes.
	 *
	 * @param mixed $content  Rendered block.
	 * @param mixed $block    Parsed block.
	 * @param mixed $instance Block instance.
	 * @return mixed
	 */
	public static function after_add_to_cart_block( $content, $block = null, $instance = null ) {
		unset( $block );
		$product = Shopproof_Compat::block_product( $instance );
		if ( ! is_string( $content ) || null === $product || 'compact' !== self::display() || ! Shopproof_Compat::safety_tab() || Shopproof_Blocks::placed( 'product-safety' ) ) {
			return $content;
		}
		return $content . self::render( $product, 'compact' );
	}

	/**
	 * Add the "Product safety" tab on product pages that have safety data.
	 *
	 * @param array<string,array<string,mixed>> $tabs Product tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function product_tab( $tabs ) {
		global $product;
		if ( 'tab' !== self::display() || ! Shopproof_Compat::safety_tab() || ! $product instanceof WC_Product || Shopproof_Blocks::placed( 'product-safety' ) || ! self::has_content( self::for_product( $product ) ) ) {
			return $tabs;
		}
		$tabs['shopproof_safety'] = array(
			'title'    => __( 'Product safety', 'shopproof' ),
			'priority' => 35,
			'callback' => array( __CLASS__, 'tab_content' ),
		);
		return $tabs;
	}

	/**
	 * Print the tab content.
	 *
	 * @return void
	 */
	public static function tab_content() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::render( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- data is JSON with HTML characters escaped.
		}
	}

	/**
	 * [shopproof_product_safety id="123" layout="compact"]: the block for a product, by default the
	 * current one, with a heading (default) or as one line that opens.
	 *
	 * @param array<string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts(
			array(
				'id'     => '',
				'layout' => 'full',
			),
			is_array( $atts ) ? $atts : array()
		);
		$product = '' !== $atts['id'] ? wc_get_product( absint( $atts['id'] ) ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		return $product instanceof WC_Product ? self::render( $product, 'compact' === $atts['layout'] ? 'compact' : 'full' ) : '';
	}

	/**
	 * Add the "Product safety" panel to the product editor.
	 *
	 * @param array<string,array<string,mixed>> $tabs Product data tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function product_data_tab( $tabs ) {
		$tabs['shopproof_safety'] = array(
			'label'    => __( 'Product safety', 'shopproof' ),
			'target'   => 'shopproof_safety_data',
			'class'    => array(),
			'priority' => 75,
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
		$labels   = self::labels();
		$defaults = $product_object instanceof WC_Product ? Shopproof_Safety_Brands::fallback( $product_object ) : self::defaults();
		echo '<div id="shopproof_safety_data" class="panel woocommerce_options_panel hidden">';
		if ( array() !== Shopproof_Safety_Brands::taxonomies() ) {
			echo '<p class="form-field">' . esc_html__( 'Shoppers see this on the product page (EU product safety law). Empty fields use the details of the product\'s brand, else the details for the whole shop from WooCommerce > Shopproof.', 'shopproof' ) . '</p>';
		} else {
			echo '<p class="form-field">' . esc_html__( 'Shoppers see this on the product page (EU product safety law). Empty fields use the details for the whole shop from WooCommerce > Shopproof.', 'shopproof' ) . '</p>';
		}
		foreach ( self::PARTY_FIELDS + self::PRODUCT_FIELDS as $field => $type ) {
			if ( in_array( $field, self::HAZARD_FIELDS, true ) || in_array( $field, self::DATA_FIELDS, true ) ) {
				continue;
			}
			$value = $product_object instanceof WC_Product ? $product_object->get_meta( self::META_PREFIX . $field, true ) : '';
			$args  = array(
				'id'          => 'shopproof_safety_' . $field,
				'label'       => $labels[ $field ],
				'value'       => is_string( $value ) ? $value : '',
				'placeholder' => isset( $defaults[ $field ] ) ? $defaults[ $field ] : '',
			);
			if ( 'identifiers' === $field ) {
				$args['description'] = __( 'One per line, for example "Model: X1", "Batch: 2026-10", "GTIN: 0123456789012".', 'shopproof' );
				$args['desc_tip']    = true;
			}
			if ( 'textarea' === $type ) {
				woocommerce_wp_textarea_input( $args );
			} else {
				$args['type'] = 'email' === $type ? 'email' : ( 'url' === $type ? 'url' : 'text' );
				woocommerce_wp_text_input( $args );
			}
		}//end foreach
		self::hazard_fields( $product_object instanceof WC_Product ? $product_object : null );
		self::data_fields( $product_object instanceof WC_Product ? $product_object : null );
		echo '</div>';
	}

	/**
	 * The Data Act fields of the product editor's panel: only for connected products.
	 *
	 * @param WC_Product|null $product Product being edited.
	 * @return void
	 */
	private static function data_fields( $product ) {
		$labels = self::labels();
		echo '<div class="options_group shopproof-data-info">';
		echo '<h4 style="padding-left:12px">' . esc_html__( 'Smart devices (EU Data Act)', 'shopproof' ) . '</h4>';
		echo '<p class="form-field">' . esc_html__( 'Only for products that collect data and can send or share it, such as smart home devices, wearables, connected appliances or e-bikes with an app. Before the sale, the shopper must learn what data the product collects, whether it does so continuously, where it is stored and for how long, and how they can get or delete it. Paste a short summary from the manufacturer, a link to the manufacturer\'s data information, or both. Leave empty for all other products.', 'shopproof' ) . '</p>';
		foreach ( self::DATA_FIELDS as $field ) {
			$own  = null !== $product ? $product->get_meta( self::META_PREFIX . $field, true ) : '';
			$args = array(
				'id'    => 'shopproof_safety_' . $field,
				'label' => $labels[ $field ],
				'value' => is_string( $own ) ? $own : '',
			);
			if ( 'data_info' === $field ) {
				woocommerce_wp_textarea_input( $args );
			} else {
				$args['type'] = 'url';
				woocommerce_wp_text_input( $args );
			}
		}
		echo '</div>';
	}

	/**
	 * The hazard label fields of the product editor's panel.
	 *
	 * @param WC_Product|null $product Product being edited.
	 * @return void
	 */
	private static function hazard_fields( $product ) {
		$labels = self::labels();
		$value  = static function ( string $field ) use ( $product ) {
			$own = null !== $product ? $product->get_meta( self::META_PREFIX . $field, true ) : '';
			return is_string( $own ) ? $own : '';
		};
		echo '<div class="options_group shopproof-hazards">';
		echo '<h4 style="padding-left:12px">' . esc_html__( 'Hazard labels for chemicals (CLP)', 'shopproof' ) . '</h4>';
		echo '<p class="form-field">' . esc_html__( 'Only for chemical products with hazard symbols on the label, such as some cleaning products, paints or glues. Copy the details from the label or the safety data sheet. The product page shows them in the shopper\'s language. Leave empty for all other products.', 'shopproof' ) . '</p>';
		$chosen = array_map( 'trim', explode( ',', $value( 'hazard_pictograms' ) ) );
		echo '<fieldset class="form-field"><legend>' . esc_html( $labels['hazard_pictograms'] ) . '</legend>';
		foreach ( Shopproof_Hazards::pictogram_names() as $code => $name ) {
			echo '<label style="display:inline-block;margin:0 12px 6px 0;float:none;width:auto"><input type="checkbox" name="shopproof_safety_hazard_pictograms[]" value="' . esc_attr( $code ) . '" ' . checked( in_array( $code, $chosen, true ), true, false ) . ' /> <img src="' . esc_url( plugins_url( 'assets/hazards/' . strtolower( $code ) . '.svg', SHOPPROOF_FILE ) ) . '" alt="" width="28" height="28" style="vertical-align:middle" /> ' . esc_html( $code . ' ' . $name ) . '</label>';
		}
		echo '</fieldset>';
		woocommerce_wp_select(
			array(
				'id'      => 'shopproof_safety_hazard_signal',
				'label'   => $labels['hazard_signal'],
				'value'   => $value( 'hazard_signal' ),
				'options' => array(
					''        => __( 'None', 'shopproof' ),
					'danger'  => __( 'Danger', 'shopproof' ),
					'warning' => __( 'Warning', 'shopproof' ),
				),
			)
		);
		$help = array(
			'hazard_statements'        => __( 'One code per line, as on the label, for example "H225" or "EUH066". We show the official text in the shopper\'s language. If the label adds details, write them after a colon: "EUH208: Contains linalool. May produce an allergic reaction."', 'shopproof' ),
			'precautionary_statements' => __( 'One code per line, for example "P102" or "P305+P351+P338". Some codes (such as P280 or P501) need your own words after a colon: "P280: Wear protective gloves."', 'shopproof' ),
		);
		foreach ( $help as $field => $description ) {
			woocommerce_wp_textarea_input(
				array(
					'id'          => 'shopproof_safety_' . $field,
					'label'       => $labels[ $field ],
					'value'       => $value( $field ),
					'description' => $description,
				)
			);
			foreach ( Shopproof_Hazards::problems( $value( $field ), $field ) as $problem ) {
				echo '<p class="form-field" style="color:#b32d2e">' . esc_html( $problem ) . '</p>';
			}
		}
		echo '</div>';
	}

	/**
	 * Save the panel fields. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		foreach ( self::PARTY_FIELDS + self::PRODUCT_FIELDS as $field => $type ) {
			$key = 'shopproof_safety_' . $field;
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce verified the nonce; clean() sanitizes by field type.
			$raw   = isset( $_POST[ $key ] ) && ( is_string( $_POST[ $key ] ) || ( 'pictograms' === $type && is_array( $_POST[ $key ] ) ) ) ? wp_unslash( $_POST[ $key ] ) : '';
			$value = self::clean( $type, $raw );
			if ( '' === $value ) {
				$product->delete_meta_data( self::META_PREFIX . $field );
			} else {
				$product->update_meta_data( self::META_PREFIX . $field, $value );
			}
		}
	}

	/**
	 * Store one field on a product, or remove it when empty so the shop default applies.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $field   Field key.
	 * @param mixed      $raw     Raw value.
	 * @return void
	 */
	private static function set_field( $product, $field, $raw ) {
		$fields = self::PARTY_FIELDS + self::PRODUCT_FIELDS;
		$value  = self::clean( $fields[ $field ], $raw );
		if ( '' === $value ) {
			$product->delete_meta_data( self::META_PREFIX . $field );
		} else {
			$product->update_meta_data( self::META_PREFIX . $field, $value );
		}
	}

	/**
	 * Fields in the products list's bulk edit box. Empty fields leave products as they are.
	 *
	 * @return void
	 */
	public static function bulk_edit_fields() {
		$labels = self::labels();
		echo '<div class="inline-edit-group shopproof-safety-bulk">';
		echo '<p><strong>' . esc_html__( 'Product safety (Shopproof)', 'shopproof' ) . '</strong><br>';
		echo esc_html__( 'Filled fields replace the details of the selected products. Empty fields change nothing.', 'shopproof' ) . '</p>';
		foreach ( self::PARTY_FIELDS + self::PRODUCT_FIELDS as $field => $type ) {
			if ( 'identifiers' === $field || in_array( $field, self::HAZARD_FIELDS, true ) ) {
				continue;
			}
			echo '<label class="alignleft"><span class="title">' . esc_html( $labels[ $field ] ) . '</span><span class="input-text-wrap">';
			if ( 'textarea' === $type ) {
				echo '<textarea name="shopproof_safety_bulk[' . esc_attr( $field ) . ']" rows="2" cols="22"></textarea>';
			} else {
				$input = 'email' === $type ? 'email' : ( 'url' === $type ? 'url' : 'text' );
				echo '<input type="' . esc_attr( $input ) . '" name="shopproof_safety_bulk[' . esc_attr( $field ) . ']" value="">';
			}
			echo '</span></label>';
		}
		echo '<label class="alignleft"><input type="checkbox" name="shopproof_safety_bulk_reset" value="1"> ';
		echo esc_html__( 'Remove the products\' own manufacturer and EU responsible person, so the details for the whole shop apply', 'shopproof' ) . '</label>';
		echo '</div>';
	}

	/**
	 * Save the bulk edit fields for one product. WooCommerce checks the nonce and capability
	 * before this runs, and saves the product before it, so this saves again when it changes
	 * anything.
	 *
	 * @param WC_Product $product Product.
	 * @return void
	 */
	public static function bulk_edit_save( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- WooCommerce verified the bulk edit nonce.
		$changed = false;
		if ( isset( $_REQUEST['shopproof_safety_bulk_reset'] ) ) {
			foreach ( array_keys( self::PARTY_FIELDS ) as $field ) {
				$product->delete_meta_data( self::META_PREFIX . $field );
			}
			$changed = true;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is cleaned by field type in set_field().
		$raw = isset( $_REQUEST['shopproof_safety_bulk'] ) && is_array( $_REQUEST['shopproof_safety_bulk'] ) ? wp_unslash( $_REQUEST['shopproof_safety_bulk'] ) : array();
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$fields = self::PARTY_FIELDS + self::PRODUCT_FIELDS;
		foreach ( $raw as $field => $value ) {
			if ( ! is_string( $field ) || 'identifiers' === $field || in_array( $field, self::HAZARD_FIELDS, true ) || ! isset( $fields[ $field ] ) || ! is_string( $value ) || '' === trim( $value ) ) {
				continue;
			}
			self::set_field( $product, $field, $value );
			$changed = true;
		}
		if ( $changed ) {
			$product->save();
		}
	}

	/**
	 * Our columns, by column ID, with their names in the CSV file.
	 *
	 * @return array<string,string>
	 */
	public static function columns() {
		$columns = array();
		foreach ( self::labels() as $field => $label ) {
			/* translators: %s: field name, for example "Manufacturer name" */
			$columns[ self::COLUMN_PREFIX . $field ] = sprintf( __( 'Product safety: %s', 'shopproof' ), $label );
		}
		return $columns;
	}

	/**
	 * Add our columns to the product CSV export.
	 *
	 * @param mixed $columns Columns by ID.
	 * @return mixed
	 */
	public static function export_columns( $columns ) {
		return is_array( $columns ) ? array_merge( $columns, self::columns() ) : $columns;
	}

	/**
	 * A product's own value for one of our export columns (not the shop default, so an import of
	 * the same file does not copy defaults onto every product).
	 *
	 * @param mixed      $value     Value so far.
	 * @param WC_Product $product   Product.
	 * @param string     $column_id Column ID.
	 * @return string
	 */
	public static function export_value( $value, $product, $column_id ) {
		$field = substr( (string) $column_id, strlen( self::COLUMN_PREFIX ) );
		$own   = $product->get_meta( self::META_PREFIX . $field, true );
		return is_string( $own ) ? $own : '';
	}

	/**
	 * Offer our fields in the importer's column mapping.
	 *
	 * @param mixed $options Mapping options.
	 * @return mixed
	 */
	public static function import_options( $options ) {
		return is_array( $options ) ? array_merge( $options, self::columns() ) : $options;
	}

	/**
	 * Map our own column names (as exported) to our fields automatically.
	 *
	 * @param mixed $columns Column name to field.
	 * @return mixed
	 */
	public static function import_default_columns( $columns ) {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}
		foreach ( self::columns() as $id => $name ) {
			$columns[ $name ] = $id;
		}
		return $columns;
	}

	/**
	 * Read our columns as they are: the importer's default cleaning would join the lines of a
	 * postal address. import_values() cleans each value by field type.
	 *
	 * @param mixed $callbacks Formatting callbacks by column position.
	 * @param mixed $keys      Mapped field per column position.
	 * @return mixed
	 */
	public static function import_callbacks( $callbacks, $keys ) {
		if ( ! is_array( $callbacks ) || ! is_array( $keys ) ) {
			return $callbacks;
		}
		foreach ( $keys as $index => $key ) {
			if ( is_string( $key ) && 0 === strpos( $key, self::COLUMN_PREFIX ) ) {
				$callbacks[ $index ] = array( __CLASS__, 'import_text' );
			}
		}
		return $callbacks;
	}

	/**
	 * An imported cell as text.
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	public static function import_text( $value ) {
		return is_string( $value ) ? $value : '';
	}

	/**
	 * Take our columns from an imported row. Only columns in the file change the product; an
	 * empty cell removes the product's own value, so the shop default applies.
	 *
	 * @param WC_Product          $product Product about to be saved.
	 * @param array<string,mixed> $data    Imported row, by field.
	 * @return void
	 */
	public static function import_values( $product, $data ) {
		foreach ( array_keys( self::PARTY_FIELDS + self::PRODUCT_FIELDS ) as $field ) {
			$key = self::COLUMN_PREFIX . $field;
			if ( array_key_exists( $key, $data ) ) {
				self::set_field( $product, $field, $data[ $key ] );
			}
		}
	}
}
