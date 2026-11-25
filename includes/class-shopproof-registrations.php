<?php
/**
 * Registration numbers and take-back information: the shop's own EPR, WEEE, battery and packaging
 * registration numbers (rules DE-WE-01, FR-EP-01, IT-BT-01) and how customers return old batteries
 * and electrical devices (EU-BT-01, EU-BT-02, DE-BT-01, DE-WE-02, DE-WE-03, IT-WE-01, NL-WE-01).
 *
 * Shown on product pages (every product, or only products marked as containing electrical
 * equipment or batteries), as a line of numbers in the footer, and through the
 * [shopproof_registrations] shortcode, for example on the legal notice or terms page. The
 * take-back text ships with the plugin (assets/registrations, built from the reviewed rules data).
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registration numbers and take-back block.
 */
class Shopproof_Registrations {

	const OPTION      = 'shopproof_registrations';
	const META_PREFIX = '_shopproof_takeback_';

	/**
	 * Most registration numbers a shop can enter.
	 */
	const MAX_NUMBERS = 12;

	/**
	 * Kinds of registration number. 'other' takes the merchant's own label.
	 */
	const KINDS = array( 'weee', 'batteries', 'packaging', 'epr', 'textiles', 'other' );

	/**
	 * Take-back sections, also the product flags.
	 */
	const SECTIONS = array( 'weee', 'batteries' );

	/**
	 * EU and EEA country codes a registration can belong to.
	 */
	const COUNTRIES = array( 'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'IS', 'LI', 'NO' );

	/**
	 * Parsed assets/registrations/takeback.json, once per request.
	 *
	 * @var array<string,array<mixed>>|null
	 */
	private static $text = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'shopproof_registrations', array( __CLASS__, 'shortcode' ) );
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'product_page' ), 6 );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		if ( is_admin() ) {
			add_action( 'admin_post_shopproof_registrations', array( __CLASS__, 'handle_save' ) );
		}
	}

	/**
	 * Settings, with defaults filled in and every value checked.
	 *
	 * @return array{numbers:list<array{kind:string,country:string,number:string,label:string}>,batteries:bool,weee:bool,one_for_one:bool,return_note:string,product_page:string,footer:bool}
	 */
	public static function settings() {
		$stored = get_option( self::OPTION, array() );
		return self::normalize( is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Settings from stored or submitted values: unknown keys dropped, every value checked.
	 *
	 * @param array<mixed> $values Raw values.
	 * @return array{numbers:list<array{kind:string,country:string,number:string,label:string}>,batteries:bool,weee:bool,one_for_one:bool,return_note:string,product_page:string,footer:bool}
	 */
	public static function normalize( array $values ) {
		$mode = isset( $values['product_page'] ) && is_string( $values['product_page'] ) ? $values['product_page'] : 'off';
		return array(
			'numbers'      => self::clean_numbers( isset( $values['numbers'] ) && is_array( $values['numbers'] ) ? $values['numbers'] : array() ),
			'batteries'    => ! empty( $values['batteries'] ),
			'weee'         => ! empty( $values['weee'] ),
			'one_for_one'  => ! empty( $values['one_for_one'] ),
			'return_note'  => isset( $values['return_note'] ) && is_string( $values['return_note'] ) ? self::clean_note( $values['return_note'] ) : '',
			'product_page' => in_array( $mode, array( 'off', 'marked', 'all' ), true ) ? $mode : 'off',
			'footer'       => ! empty( $values['footer'] ),
		);
	}

	/**
	 * Save settings.
	 *
	 * @param array<string,mixed> $values New values; anything missing is turned off or emptied.
	 * @return void
	 */
	public static function save( array $values ) {
		update_option( self::OPTION, self::normalize( $values ) );
	}

	/**
	 * Registration rows as entered, without empty rows, unknown kinds or countries, and with text
	 * cut to a sensible length.
	 *
	 * @param array<mixed> $rows Raw rows.
	 * @return list<array{kind:string,country:string,number:string,label:string}>
	 */
	public static function clean_numbers( array $rows ) {
		$clean = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || count( $clean ) >= self::MAX_NUMBERS ) {
				continue;
			}
			$text    = static function ( string $key, int $max ) use ( $row ): string {
				return isset( $row[ $key ] ) && is_string( $row[ $key ] ) ? mb_substr( trim( sanitize_text_field( $row[ $key ] ) ), 0, $max ) : '';
			};
			$kind    = $text( 'kind', 20 );
			$country = strtoupper( $text( 'country', 2 ) );
			$number  = $text( 'number', 60 );
			$label   = 'other' === $kind ? $text( 'label', 80 ) : '';
			if ( '' === $number || ! in_array( $kind, self::KINDS, true ) || ( 'other' === $kind && '' === $label ) ) {
				continue;
			}
			$clean[] = array(
				'kind'    => $kind,
				'country' => in_array( $country, self::COUNTRIES, true ) ? $country : '',
				'number'  => $number,
				'label'   => $label,
			);
		}//end foreach
		return $clean;
	}

	/**
	 * The merchant's note on returning to the shop: plain text, line breaks kept.
	 *
	 * @param string $note Raw note.
	 * @return string
	 */
	private static function clean_note( $note ) {
		return mb_substr( trim( sanitize_textarea_field( $note ) ), 0, 1000 );
	}

	/**
	 * Labels and paragraphs per language, from the plugin's assets.
	 *
	 * @return array<string,array<mixed>>
	 */
	public static function text() {
		if ( null !== self::$text ) {
			return self::$text;
		}
		self::$text = array();
		$decoded    = wp_json_file_decode( SHOPPROOF_DIR . 'assets/registrations/takeback.json', array( 'associative' => true ) );
		if ( is_array( $decoded ) && isset( $decoded['text'] ) && is_array( $decoded['text'] ) ) {
			foreach ( $decoded['text'] as $lang => $entry ) {
				if ( is_string( $lang ) && is_array( $entry ) ) {
					self::$text[ $lang ] = $entry;
				}
			}
		}
		return self::$text;
	}

	/**
	 * Text language: the wanted one when we have it, else the page language, else the language of
	 * the shop's country, else English. Same choice as the guarantee notice.
	 *
	 * @param string $wanted A language code, or '' for automatic.
	 * @return string
	 */
	public static function language( $wanted = '' ) {
		$text   = self::text();
		$wanted = strtolower( $wanted );
		if ( '' !== $wanted && isset( $text[ $wanted ] ) ) {
			return $wanted;
		}
		$page = strtolower( substr( determine_locale(), 0, 2 ) );
		if ( isset( $text[ $page ] ) ) {
			return $page;
		}
		$countries = Shopproof_Guarantee::data()['countries'];
		$country   = Shopproof_Settings::all()['country'];
		$lang      = isset( $countries[ $country ] ) ? $countries[ $country ] : 'en';
		return isset( $text[ $lang ] ) ? $lang : 'en';
	}

	/**
	 * A text value for a language, by path such as 'batteries.heading'.
	 *
	 * @param string $lang Language.
	 * @param string $path Dot separated keys.
	 * @return string
	 */
	private static function string( $lang, $path ) {
		$node = isset( self::text()[ $lang ] ) ? self::text()[ $lang ] : array();
		foreach ( explode( '.', $path ) as $key ) {
			if ( ! is_array( $node ) || ! isset( $node[ $key ] ) ) {
				return '';
			}
			$node = $node[ $key ];
		}
		return is_string( $node ) ? $node : '';
	}

	/**
	 * Paragraphs of a take-back section.
	 *
	 * @param string $lang    Language.
	 * @param string $section 'batteries' or 'weee'.
	 * @return list<string>
	 */
	private static function paragraphs( $lang, $section ) {
		$node = isset( self::text()[ $lang ][ $section ] ) ? self::text()[ $lang ][ $section ] : array();
		$out  = array();
		if ( is_array( $node ) && isset( $node['text'] ) && is_array( $node['text'] ) ) {
			foreach ( $node['text'] as $line ) {
				if ( is_string( $line ) && '' !== $line ) {
					$out[] = $line;
				}
			}
		}
		return $out;
	}

	/**
	 * The shopper-facing label of a registration row, with its country when set.
	 *
	 * @param array{kind:string,country:string,number:string,label:string} $row  Registration row.
	 * @param string                                                       $lang Language.
	 * @return string
	 */
	public static function row_label( array $row, $lang ) {
		$label = 'other' === $row['kind'] ? $row['label'] : self::string( $lang, 'kinds.' . $row['kind'] );
		if ( '' === $row['country'] ) {
			return $label;
		}
		// "Unique identifier (IDU)" becomes "Unique identifier (IDU, FR)", not "(IDU) (FR)".
		return ')' === substr( $label, -1 ) ? substr( $label, 0, -1 ) . ', ' . $row['country'] . ')' : $label . ' (' . $row['country'] . ')';
	}

	/**
	 * HTML for the block.
	 *
	 * @param array<int,string> $sections Take-back sections to show ('batteries', 'weee').
	 * @param bool              $numbers  Whether to list the registration numbers.
	 * @param string            $wanted   A language code, or '' for automatic.
	 * @return string '' when there is nothing to show.
	 */
	public static function render( array $sections, $numbers = true, $wanted = '' ) {
		$settings = self::settings();
		$lang     = self::language( $wanted );
		$rows     = $numbers ? $settings['numbers'] : array();
		$sections = array_values( array_intersect( self::SECTIONS, $sections ) );
		if ( array() === $rows && array() === $sections ) {
			return '';
		}
		$page = strtolower( substr( determine_locale(), 0, 2 ) );
		$html = '<section class="shopproof shopproof-registrations"' . ( $page !== $lang ? ' lang="' . esc_attr( $lang ) . '"' : '' ) . '>';
		if ( array() !== $rows ) {
			$html .= '<h2 class="shopproof-registrations-heading">' . esc_html( self::string( $lang, 'registrations' ) ) . '</h2><dl class="shopproof-registrations-numbers">';
			foreach ( $rows as $row ) {
				$html .= '<div><dt>' . esc_html( self::row_label( $row, $lang ) ) . '</dt><dd>' . esc_html( $row['number'] ) . '</dd></div>';
			}
			$html .= '</dl>';
		}
		foreach ( $sections as $section ) {
			$html .= '<div class="shopproof-takeback shopproof-takeback-' . esc_attr( $section ) . '">';
			$html .= '<h2 class="shopproof-takeback-heading">' . esc_html( self::string( $lang, $section . '.heading' ) ) . '</h2>';
			$html .= sprintf(
				'<img class="shopproof-takeback-symbol" src="%1$s" alt="%2$s" width="32" height="40" loading="lazy" decoding="async" />',
				esc_url( plugins_url( 'assets/registrations/crossed-out-bin.svg', SHOPPROOF_FILE ) ),
				esc_attr( self::string( $lang, 'symbol_alt' ) )
			);
			foreach ( self::paragraphs( $lang, $section ) as $line ) {
				$html .= '<p>' . esc_html( $line ) . '</p>';
			}
			if ( 'weee' === $section && $settings['one_for_one'] ) {
				$html .= '<p>' . esc_html( self::string( $lang, 'weee.one_for_one' ) ) . '</p>';
			}
			$html .= '</div>';
		}
		if ( array() !== $sections && '' !== $settings['return_note'] ) {
			// The note is the merchant's own text, so it keeps the page language.
			$note_lang = $page !== $lang ? ' lang="' . esc_attr( $page ) . '"' : '';
			$html     .= '<div class="shopproof-takeback-note"><h2 class="shopproof-takeback-heading">' . esc_html( self::string( $lang, 'return_to_us' ) ) . '</h2><div' . $note_lang . '>' . wpautop( esc_html( $settings['return_note'] ) ) . '</div></div>';
		}
		return $html . '</section>';
	}

	/**
	 * Take-back sections a product shows: those it is marked with, or in 'all' mode those the
	 * shop turned on.
	 *
	 * @param WC_Product $product Product (variations use their parent).
	 * @return list<string>
	 */
	public static function sections_for_product( $product ) {
		$settings = self::settings();
		if ( 'all' === $settings['product_page'] ) {
			return array_values( array_filter( self::SECTIONS, static fn( $s ) => $settings[ $s ] ) );
		}
		return self::product_flags( $product );
	}

	/**
	 * Take-back sections a product is marked with.
	 *
	 * @param WC_Product $product Product.
	 * @return list<string>
	 */
	public static function product_flags( $product ) {
		if ( $product->get_parent_id() > 0 ) {
			$parent  = wc_get_product( $product->get_parent_id() );
			$product = $parent instanceof WC_Product ? $parent : $product;
		}
		$flags = array();
		foreach ( self::SECTIONS as $section ) {
			if ( 'yes' === $product->get_meta( self::META_PREFIX . $section, true ) ) {
				$flags[] = $section;
			}
		}
		return $flags;
	}

	/**
	 * Below the product summary, after the guarantee notice. In 'marked' mode only on products
	 * marked as containing electrical equipment or batteries.
	 *
	 * @return void
	 */
	public static function product_page() {
		global $product;
		$mode = self::settings()['product_page'];
		if ( 'off' === $mode || ! $product instanceof WC_Product || Shopproof_Blocks::placed( 'registrations' ) ) {
			return;
		}
		$sections = self::sections_for_product( $product );
		if ( 'marked' === $mode && array() === $sections ) {
			return;
		}
		$html = self::render( $sections );
		if ( '' !== $html ) {
			echo '<div class="shopproof-block" style="max-inline-size: 700px;">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() escapes every value.
		}
	}

	/**
	 * The registration numbers as one line of text, for the footer.
	 *
	 * @param string $wanted A language code, or '' for automatic.
	 * @return string
	 */
	public static function footer_html( $wanted = '' ) {
		$rows = self::settings()['numbers'];
		if ( array() === $rows ) {
			return '';
		}
		$lang  = self::language( $wanted );
		$page  = strtolower( substr( determine_locale(), 0, 2 ) );
		$parts = array();
		foreach ( $rows as $row ) {
			$parts[] = esc_html( self::row_label( $row, $lang ) . ': ' . $row['number'] );
		}
		return '<p class="shopproof-registrations-footer"' . ( $page !== $lang ? ' lang="' . esc_attr( $lang ) . '"' : '' ) . '>' . implode( ' &middot; ', $parts ) . '</p>';
	}

	/**
	 * The numbers at the end of every page, when turned on.
	 *
	 * @return void
	 */
	public static function footer() {
		if ( ! self::settings()['footer'] ) {
			return;
		}
		echo self::footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- footer_html() escapes every value.
	}

	/**
	 * [shopproof_registrations show="numbers,batteries,weee" lang="de"]. Without show: the numbers
	 * and the take-back sections the shop turned on.
	 *
	 * @param array<string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts     = shortcode_atts(
			array(
				'show' => '',
				'lang' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'shopproof_registrations'
		);
		$settings = self::settings();
		$show     = is_string( $atts['show'] ) ? array_filter( array_map( 'trim', explode( ',', strtolower( $atts['show'] ) ) ) ) : array();
		if ( array() === $show ) {
			$numbers  = true;
			$sections = array_values( array_filter( self::SECTIONS, static fn( $s ) => $settings[ $s ] ) );
		} else {
			$numbers  = in_array( 'numbers', $show, true );
			$sections = array_values( array_intersect( self::SECTIONS, $show ) );
		}
		$html = self::render( $sections, $numbers, is_string( $atts['lang'] ) ? $atts['lang'] : '' );
		return '' === $html ? '' : '<div class="shopproof-block">' . $html . '</div>';
	}

	/**
	 * Two checkboxes on the product editor's General tab.
	 *
	 * @return void
	 */
	public static function product_fields() {
		global $product_object;
		$flags = $product_object instanceof WC_Product ? self::product_flags( $product_object ) : array();
		echo '<div class="options_group shopproof-takeback-fields">';
		woocommerce_wp_checkbox(
			array(
				'id'          => 'shopproof_takeback_weee',
				'label'       => __( 'Electrical equipment', 'shopproof' ),
				'value'       => in_array( 'weee', $flags, true ) ? 'yes' : 'no',
				'description' => __( 'Shopproof shows how to return old electrical devices on this product page.', 'shopproof' ),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => 'shopproof_takeback_batteries',
				'label'       => __( 'Contains batteries', 'shopproof' ),
				'value'       => in_array( 'batteries', $flags, true ) ? 'yes' : 'no',
				'description' => __( 'For batteries or devices with built-in batteries. Shopproof shows how to return old batteries on this product page.', 'shopproof' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Save the product checkboxes. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		foreach ( self::SECTIONS as $section ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the nonce; only presence is read.
			if ( ! empty( $_POST[ 'shopproof_takeback_' . $section ] ) ) {
				$product->update_meta_data( self::META_PREFIX . $section, 'yes' );
			} else {
				$product->delete_meta_data( self::META_PREFIX . $section );
			}
		}
	}

	/**
	 * Save the settings form on the Shopproof page.
	 *
	 * @return void
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( 'shopproof_registrations' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
		$rows = array();
		$raw  = isset( $_POST['shopproof_reg'] ) && is_array( $_POST['shopproof_reg'] ) ? wp_unslash( $_POST['shopproof_reg'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_numbers() sanitizes every value.
		foreach ( (array) $raw as $row ) {
			if ( is_array( $row ) ) {
				$rows[] = $row;
			}
		}
		$note = isset( $_POST['shopproof_return_note'] ) && is_string( $_POST['shopproof_return_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['shopproof_return_note'] ) ) : '';
		$mode = isset( $_POST['shopproof_reg_product_page'] ) && is_string( $_POST['shopproof_reg_product_page'] ) ? sanitize_key( wp_unslash( $_POST['shopproof_reg_product_page'] ) ) : 'off';
		self::save(
			array(
				'numbers'      => $rows,
				'batteries'    => ! empty( $_POST['shopproof_takeback_batteries'] ),
				'weee'         => ! empty( $_POST['shopproof_takeback_weee'] ),
				'one_for_one'  => ! empty( $_POST['shopproof_one_for_one'] ),
				'return_note'  => $note,
				'product_page' => $mode,
				'footer'       => ! empty( $_POST['shopproof_reg_footer'] ),
			)
		);
		// phpcs:enable
		wp_safe_redirect( Shopproof_Admin::url( 'registrations', array( 'shopproof_notice' => 'registrations_saved' ) ) );
		exit;
	}

	/**
	 * Names of the registration kinds, for the settings form.
	 *
	 * @return array<string,string>
	 */
	public static function kind_names() {
		return array(
			'weee'      => __( 'Electrical equipment (WEEE)', 'shopproof' ),
			'batteries' => __( 'Batteries', 'shopproof' ),
			'packaging' => __( 'Packaging', 'shopproof' ),
			'epr'       => __( 'France: unique identifier (IDU)', 'shopproof' ),
			'textiles'  => __( 'Textiles', 'shopproof' ),
			'other'     => __( 'Other (enter a label)', 'shopproof' ),
		);
	}

	/**
	 * The settings section of the Shopproof page.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	public static function render_settings( $notice ) {
		$settings = self::settings();
		$kinds    = self::kind_names();
		$rows     = $settings['numbers'];
		// Two empty rows to add more, up to the maximum.
		$empty = array(
			'kind'    => '',
			'country' => '',
			'number'  => '',
			'label'   => '',
		);
		$add   = min( self::MAX_NUMBERS - count( $rows ), 2 );
		if ( $add > 0 ) {
			$rows = array_merge( $rows, array_fill( 0, $add, $empty ) );
		}
		?>
		<h2 id="shopproof-registrations"><?php esc_html_e( 'Registration numbers and take-back', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Some countries require you to show your registration numbers, for example for electrical devices, batteries or packaging. Enter the numbers you have and choose where they appear. Shopproof shows only what you enter. Which numbers you need depends on what you sell and where. Examples: Germany needs the WEEE number in every offer of electrical devices. France needs the unique identifier (IDU) in your legal notices. Italy needs the battery register number on your website. Shops that sell batteries or electrical devices must also tell customers how to return old ones.', 'shopproof' ); ?></p>
		<?php if ( 'registrations_saved' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Registration numbers and take-back settings saved.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shopproof_registrations" />
			<?php wp_nonce_field( 'shopproof_registrations' ); ?>
			<table class="widefat striped" style="max-width:56em">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Registration', 'shopproof' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Label (for Other)', 'shopproof' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Country', 'shopproof' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Number', 'shopproof' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $i => $row ) : ?>
					<tr>
						<td>
							<label class="screen-reader-text" for="<?php echo esc_attr( 'shopproof-reg-kind-' . $i ); ?>"><?php esc_html_e( 'Registration', 'shopproof' ); ?></label>
							<select id="<?php echo esc_attr( 'shopproof-reg-kind-' . $i ); ?>" name="<?php echo esc_attr( 'shopproof_reg[' . $i . '][kind]' ); ?>">
								<option value=""><?php esc_html_e( 'Choose', 'shopproof' ); ?></option>
								<?php foreach ( $kinds as $kind => $name ) : ?>
									<option value="<?php echo esc_attr( $kind ); ?>" <?php selected( $row['kind'], $kind ); ?>><?php echo esc_html( $name ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td>
							<label class="screen-reader-text" for="<?php echo esc_attr( 'shopproof-reg-label-' . $i ); ?>"><?php esc_html_e( 'Label (for Other)', 'shopproof' ); ?></label>
							<input type="text" id="<?php echo esc_attr( 'shopproof-reg-label-' . $i ); ?>" name="<?php echo esc_attr( 'shopproof_reg[' . $i . '][label]' ); ?>" value="<?php echo esc_attr( $row['label'] ); ?>" maxlength="80" />
						</td>
						<td>
							<label class="screen-reader-text" for="<?php echo esc_attr( 'shopproof-reg-country-' . $i ); ?>"><?php esc_html_e( 'Country', 'shopproof' ); ?></label>
							<select id="<?php echo esc_attr( 'shopproof-reg-country-' . $i ); ?>" name="<?php echo esc_attr( 'shopproof_reg[' . $i . '][country]' ); ?>">
								<option value=""><?php esc_html_e( 'None', 'shopproof' ); ?></option>
								<?php foreach ( self::COUNTRIES as $code ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $row['country'], $code ); ?>><?php echo esc_html( $code ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td>
							<label class="screen-reader-text" for="<?php echo esc_attr( 'shopproof-reg-number-' . $i ); ?>"><?php esc_html_e( 'Number', 'shopproof' ); ?></label>
							<input type="text" id="<?php echo esc_attr( 'shopproof-reg-number-' . $i ); ?>" name="<?php echo esc_attr( 'shopproof_reg[' . $i . '][number]' ); ?>" value="<?php echo esc_attr( $row['number'] ); ?>" maxlength="60" class="regular-text" />
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">
				<?php
				/* translators: %d: maximum number of registration numbers */
				echo esc_html( sprintf( __( 'Save to get more empty rows (up to %d). To remove a row, empty its number and save.', 'shopproof' ), self::MAX_NUMBERS ) );
				?>
			</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Take-back information', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_takeback_batteries" value="1" <?php checked( $settings['batteries'] ); ?> /> <?php esc_html_e( 'I sell batteries or products with batteries', 'shopproof' ); ?></label><br />
						<label><input type="checkbox" name="shopproof_takeback_weee" value="1" <?php checked( $settings['weee'] ); ?> /> <?php esc_html_e( 'I sell electrical or electronic equipment', 'shopproof' ); ?></label><br />
						<label><input type="checkbox" name="shopproof_one_for_one" value="1" <?php checked( $settings['one_for_one'] ); ?> /> <?php esc_html_e( 'I take back an old device of the same type for free when a customer buys a new one', 'shopproof' ); ?></label>
						<p class="description"><?php esc_html_e( 'Shopproof shows a short explanation in the shopper\'s language (English, German, French, Italian or Dutch). It says: do not put old devices in household waste, where to return them for free, what the crossed-out bin symbol means, and to remove batteries and delete personal data first. In Italy and the Netherlands, shops must take back an old device when they sell a new one of the same type. In Germany, this applies to sellers with at least 400 square metres of sales, storage and shipping space for electrical equipment.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-return-note"><?php esc_html_e( 'How customers return to you', 'shopproof' ); ?></label></th>
					<td>
						<textarea id="shopproof-return-note" name="shopproof_return_note" rows="4" class="large-text" maxlength="1000"><?php echo esc_textarea( $settings['return_note'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Optional. Shown below the take-back information, for example your return address, opening hours or how to book a free pick-up. Plain text only.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-reg-product-page"><?php esc_html_e( 'On product pages', 'shopproof' ); ?></label></th>
					<td>
						<select id="shopproof-reg-product-page" name="shopproof_reg_product_page">
							<option value="off" <?php selected( $settings['product_page'], 'off' ); ?>><?php esc_html_e( 'Do not show', 'shopproof' ); ?></option>
							<option value="marked" <?php selected( $settings['product_page'], 'marked' ); ?>><?php esc_html_e( 'Only on products marked as electrical or with batteries', 'shopproof' ); ?></option>
							<option value="all" <?php selected( $settings['product_page'], 'all' ); ?>><?php esc_html_e( 'On every product', 'shopproof' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'To mark a product, open it and tick "Electrical equipment" or "Contains batteries" on its General tab. Marked products show the matching take-back text and your numbers.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Footer', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_reg_footer" value="1" <?php checked( $settings['footer'] ); ?> /> <?php esc_html_e( 'Show the registration numbers at the bottom of every page', 'shopproof' ); ?></label>
						<p class="description"><?php esc_html_e( 'Advanced: to show the numbers somewhere else, such as your legal notice page, use the shortcode [shopproof_registrations]. Options: show="numbers", show="batteries,weee" or lang="de".', 'shopproof' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save registration numbers and take-back', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}
}
