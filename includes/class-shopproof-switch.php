<?php
/**
 * Switch assistant: finds other compliance plugins that show the same things as Shopproof
 * (Germanized, German Market, the EU Order Withdrawal Button, GPSR for WooCommerce, Omnibus),
 * shows a short switch list in a safe order, copies product safety details from Germanized and
 * GPSR for WooCommerce and the price history from Omnibus into Shopproof's own fields and table,
 * and maps common product safety column names from other plugins' CSV files in WooCommerce's
 * own product importer.
 *
 * Shopproof never changes the other plugin's settings or data. Nothing changes in the shop until
 * the merchant presses a button, and every switch can be undone.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Switch assistant page and helpers.
 */
class Shopproof_Switch {

	const SLUG = 'shopproof-switch';

	/**
	 * Products handled per press of the copy button, so big shops never hit a time limit.
	 */
	const BATCH = 200;

	/**
	 * Germanized's own product safety tab callback, so we only ever hide that one.
	 */
	const GERMANIZED_TAB_CALLBACK = 'woocommerce_gzd_template_single_product_safety_information';

	/**
	 * Column names other plugins and spreadsheets use for product safety details, by our field.
	 * Matched without regard to capital letters in WooCommerce's product importer.
	 */
	const COLUMN_ALIASES = array(
		'manufacturer_name'    => array( 'Manufacturer', 'Manufacturer name', 'GPSR manufacturer', 'Hersteller', 'Herstellername', 'Name des Herstellers', 'Fabricant', 'Nom du fabricant', 'Produttore', 'Nome del produttore', 'Fabrikant', 'Naam fabrikant' ),
		'manufacturer_address' => array( 'Manufacturer address', 'Manufacturer postal address', 'Herstelleranschrift', 'Herstelleradresse', 'Anschrift des Herstellers', 'Adresse du fabricant', 'Indirizzo del produttore', 'Adres fabrikant' ),
		'manufacturer_email'   => array( 'Manufacturer email', 'Manufacturer e-mail', 'Hersteller E-Mail', 'Hersteller-E-Mail', 'E-mail du fabricant', 'Email del produttore', 'E-mail fabrikant' ),
		'manufacturer_url'     => array( 'Manufacturer website', 'Manufacturer URL', 'Hersteller Website', 'Hersteller-Website', 'Site du fabricant', 'Sito del produttore', 'Website fabrikant' ),
		'responsible_name'     => array( 'Responsible person', 'EU responsible person', 'Responsible person name', 'EU responsible person name', 'Verantwortliche Person', 'Verantwortliche Person in der EU', 'EU-Verantwortlicher', 'Personne responsable', 'Personne responsable dans l\'UE', 'Persona responsabile', 'Persona responsabile nell\'UE', 'Verantwoordelijke persoon', 'Verantwoordelijke persoon in de EU' ),
		'responsible_address'  => array( 'Responsible person address', 'EU responsible person address', 'Anschrift der verantwortlichen Person', 'Adresse verantwortliche Person', 'Adresse de la personne responsable', 'Indirizzo della persona responsabile', 'Adres verantwoordelijke persoon' ),
		'responsible_email'    => array( 'Responsible person email', 'EU responsible person email', 'E-Mail verantwortliche Person', 'E-mail de la personne responsable', 'Email della persona responsabile', 'E-mail verantwoordelijke persoon' ),
		'responsible_url'      => array( 'Responsible person website', 'EU responsible person website', 'Website verantwortliche Person', 'Site de la personne responsable', 'Sito della persona responsabile', 'Website verantwoordelijke persoon' ),
		'warnings'             => array( 'Safety instructions', 'Safety information', 'Warnings', 'Safety warnings', 'Sicherheitshinweise', 'Warnhinweise', 'Sicherheitsinformationen', 'Consignes de sécurité', 'Avertissements', 'Avvertenze', 'Istruzioni di sicurezza', 'Veiligheidsinformatie', 'Waarschuwingen' ),
	);

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'hide_other_safety_tab' ), 99 );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( __CLASS__, 'import_aliases' ), 20 );
		add_filter( 'woocommerce_product_importer_parsed_data', array( __CLASS__, 'keep_on_empty_alias' ), 10, 2 );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ) );
		add_action( 'admin_post_shopproof_switch_set', array( __CLASS__, 'handle_set' ) );
		add_action( 'admin_post_shopproof_switch_copy', array( __CLASS__, 'handle_copy' ) );
	}

	/**
	 * Other active plugins that do what Shopproof does, with what they show and where their
	 * settings are.
	 *
	 * @return list<array{id:string,name:string,withdrawal:bool,safety:bool,prices:bool,active:bool,can_copy:bool,settings_url:string,records_url:string}>
	 */
	public static function rivals() {
		$found       = array();
		$germanized  = class_exists( 'WooCommerce_Germanized' );
		$owb_page    = function_exists( 'eu_owb_get_withdrawal_page_id' ) ? eu_owb_get_withdrawal_page_id() : 0;
		$owb_active  = ( is_int( $owb_page ) || is_string( $owb_page ) ) && 0 < (int) $owb_page;
		$owb_records = function_exists( 'eu_owb_get_withdrawal_page_id' ) ? admin_url( 'admin.php?page=wc-owb-withdrawals' ) : '';
		$owb_url     = '';
		$owb_method  = array( '\Vendidero\OrderWithdrawalButton\Settings', 'get_settings_url' );
		if ( is_callable( $owb_method ) ) {
			$owb_url = self::str( call_user_func( $owb_method ) );
		}
		if ( $germanized ) {
			$found[] = array(
				'id'           => 'germanized',
				'name'         => 'Germanized',
				'withdrawal'   => $owb_active,
				'safety'       => true,
				'prices'       => false,
				'active'       => true,
				'can_copy'     => function_exists( 'wc_gzd_get_gzd_product' ),
				'settings_url' => '' !== $owb_url ? $owb_url : admin_url( 'admin.php?page=wc-settings&tab=germanized-general&section=withdrawal_button' ),
				'records_url'  => $owb_records,
			);
		} elseif ( $owb_active ) {
			$found[] = array(
				'id'           => 'eu_owb',
				'name'         => 'EU Order Withdrawal Button',
				'withdrawal'   => true,
				'safety'       => false,
				'prices'       => false,
				'active'       => true,
				'can_copy'     => false,
				'settings_url' => '' !== $owb_url ? $owb_url : admin_url( 'admin.php?page=wc-settings&tab=advanced&section=owb' ),
				'records_url'  => $owb_records,
			);
		}//end if
		if ( class_exists( 'Woocommerce_German_Market' ) ) {
			$found[] = array(
				'id'           => 'german_market',
				'name'         => 'German Market',
				'withdrawal'   => true,
				'safety'       => true,
				'prices'       => false,
				'active'       => true,
				'can_copy'     => false,
				// German Market is a paid plugin whose settings address we could not verify.
				'settings_url' => '',
				'records_url'  => '',
			);
		}
		// GPSR for WooCommerce and Omnibus: also listed after they were turned off while their data is
		// still in the database, so it can still be copied.
		$wpdesk_active = function_exists( 'gpsr_wc_display_fields' );
		$wpdesk_data   = Shopproof_Switch_Sources::wpdesk_has_data();
		if ( $wpdesk_active || $wpdesk_data ) {
			$found[] = array(
				'id'           => 'wpdesk_gpsr',
				'name'         => 'GPSR for WooCommerce',
				'withdrawal'   => false,
				'safety'       => true,
				'prices'       => false,
				'active'       => $wpdesk_active,
				'can_copy'     => $wpdesk_data,
				'settings_url' => admin_url( 'plugins.php' ),
				'records_url'  => '',
			);
		}
		$omnibus_active = in_array( 'Omnibus', Shopproof_Compat::prior_price_providers(), true );
		$omnibus_data   = Shopproof_Switch_Sources::omnibus_has_data();
		if ( $omnibus_active || $omnibus_data ) {
			$found[] = array(
				'id'           => 'omnibus',
				'name'         => 'Omnibus',
				'withdrawal'   => false,
				'safety'       => false,
				'prices'       => true,
				'active'       => $omnibus_active,
				'can_copy'     => $omnibus_data,
				'settings_url' => admin_url( 'plugins.php' ),
				'records_url'  => '',
			);
		}
		/**
		 * Other plugins the switch assistant lists.
		 *
		 * @param list<array<string,mixed>> $found Plugins found.
		 */
		$filtered = apply_filters( 'shopproof_switch_rivals', $found );
		if ( ! is_array( $filtered ) ) {
			return $found;
		}
		$clean = array();
		foreach ( $filtered as $rival ) {
			if ( ! is_array( $rival ) || ! isset( $rival['id'], $rival['name'] ) || ! is_string( $rival['id'] ) || ! is_string( $rival['name'] ) ) {
				continue;
			}
			$clean[] = array(
				'id'           => $rival['id'],
				'name'         => $rival['name'],
				'withdrawal'   => ! empty( $rival['withdrawal'] ),
				'safety'       => ! empty( $rival['safety'] ),
				'prices'       => ! empty( $rival['prices'] ),
				'active'       => ! isset( $rival['active'] ) || ! empty( $rival['active'] ),
				'can_copy'     => ! empty( $rival['can_copy'] ),
				'settings_url' => isset( $rival['settings_url'] ) && is_string( $rival['settings_url'] ) ? $rival['settings_url'] : '',
				'records_url'  => isset( $rival['records_url'] ) && is_string( $rival['records_url'] ) ? $rival['records_url'] : '',
			);
		}
		return $clean;
	}

	/**
	 * The other active plugins whose switch is not finished yet: Shopproof's withdrawal button is
	 * not the only one, Shopproof's product safety details are not chosen, or Shopproof's lowest
	 * price line is not chosen. The Overview offers the assistant only for these, so a shop that
	 * finished, or never started, keeps one quiet line.
	 *
	 * @return list<array{id:string,name:string,withdrawal:bool,safety:bool,prices:bool,active:bool,can_copy:bool,settings_url:string,records_url:string}>
	 */
	public static function unfinished() {
		$settings = Shopproof_Settings::all();
		$button   = $settings['prefer_withdrawal'] && array() === Shopproof_Compat::withdrawal_providers();
		$left     = array();
		$prices   = Shopproof_Prior_Price::settings();
		$line     = $prices['on'] && $prices['prefer'];
		foreach ( self::rivals() as $rival ) {
			if ( ! $rival['active'] ) {
				continue;
			}
			$safety = 'germanized' === $rival['id'] ? $settings['prefer_safety'] && $settings['hide_other_safety'] : $settings['prefer_safety'];
			if ( ( $rival['withdrawal'] && ! $button ) || ( $rival['safety'] && ! $safety ) || ( $rival['prices'] && ! $line ) ) {
				$left[] = $rival;
			}
		}
		return $left;
	}

	/**
	 * Add the page under WooCommerce, after the Shopproof page.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Switch to Shopproof', 'shopproof' ),
			__( 'Shopproof switch', 'shopproof' ),
			'manage_woocommerce',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * A few styles for the switch list, on this page only and scoped to it.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function styles( $hook_suffix ) {
		if ( ! is_string( $hook_suffix ) || false === strpos( $hook_suffix, self::SLUG ) ) {
			return;
		}
		wp_register_style( 'shopproof-switch', false, array(), SHOPPROOF_VERSION );
		wp_enqueue_style( 'shopproof-switch' );
		wp_add_inline_style(
			'shopproof-switch',
			'.shopproof-switch .shopproof-steps{max-width:48em}'
			. '.shopproof-switch .shopproof-step{margin-bottom:1.25em}'
			. '.shopproof-switch .shopproof-step-state{display:inline-block;margin-left:.5em;padding:0 .5em;border:1px solid currentColor;border-radius:3px;font-size:12px;font-weight:600}'
			. '.shopproof-switch .shopproof-step-done .shopproof-step-state{color:#00701a}'
			. '.shopproof-switch .shopproof-step-todo .shopproof-step-state{color:#8a4b00}'
			. '.shopproof-switch .shopproof-step-info .shopproof-step-state{color:#2c3338}'
			. '.shopproof-switch .shopproof-switch-form{margin:.5em 0}'
			. '.shopproof-switch .shopproof-switch-columns{max-width:60em}'
		);
	}

	/**
	 * Address of the switch page.
	 *
	 * @param array<string,string|int> $args Query arguments.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::SLUG ) );
	}

	/**
	 * Stop unless the user may manage WooCommerce and the nonce is valid.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private static function check( $action ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Turn one switch on or off: the Shopproof withdrawal button, the Shopproof safety tab, or
	 * hiding Germanized's safety tab.
	 *
	 * @return void
	 */
	public static function handle_set() {
		self::check( 'shopproof_switch_set' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check().
		$what = isset( $_POST['shopproof_what'] ) && is_string( $_POST['shopproof_what'] ) ? sanitize_key( wp_unslash( $_POST['shopproof_what'] ) ) : '';
		$on   = isset( $_POST['shopproof_on'] ) && '1' === $_POST['shopproof_on'];
		// phpcs:enable
		$values = array();
		if ( 'withdrawal' === $what ) {
			$values['prefer_withdrawal'] = $on;
		} elseif ( 'safety' === $what ) {
			// Showing only Shopproof's tab: ours on and Germanized's hidden. Undo turns both back.
			$values['prefer_safety']     = $on;
			$values['hide_other_safety'] = $on;
		} elseif ( 'safety_also' === $what ) {
			$values['prefer_safety'] = $on;
		}
		if ( array() !== $values ) {
			Shopproof_Settings::save( $values );
		}
		if ( 'prices' === $what ) {
			// Shopproof's lowest price line on and shown next to the other plugin's; undo hides it again
			// while the other plugin is active. Whether the 30-day low is crossed out stays as chosen.
			$prior = Shopproof_Prior_Price::settings();
			update_option(
				Shopproof_Prior_Price::OPTION,
				array(
					'on'     => $on ? true : $prior['on'],
					'strike' => $prior['strike'],
					'prefer' => $on,
				)
			);
			$values['prices'] = $on;
		}
		wp_safe_redirect( self::url( array( 'shopproof_notice' => array() === $values ? 'nothing' : ( $on ? 'switched' : 'undone' ) ) ) );
		exit;
	}

	/**
	 * Copy from another plugin, one batch per press: product safety details from Germanized or GPSR
	 * for WooCommerce, or the price history from Omnibus.
	 *
	 * @return void
	 */
	public static function handle_copy() {
		self::check( 'shopproof_switch_copy' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check().
		$offset   = isset( $_POST['shopproof_offset'] ) && is_string( $_POST['shopproof_offset'] ) ? absint( wp_unslash( $_POST['shopproof_offset'] ) ) : 0;
		$from     = isset( $_POST['shopproof_from'] ) && is_string( $_POST['shopproof_from'] ) ? sanitize_key( wp_unslash( $_POST['shopproof_from'] ) ) : 'germanized';
		$importer = isset( $_POST['shopproof_importer'] ) && '1' === $_POST['shopproof_importer'];
		if ( 'omnibus' === $from ) {
			$result = Shopproof_Switch_Sources::copy_from_omnibus( $offset );
		} elseif ( 'wpdesk_gpsr' === $from ) {
			$result = Shopproof_Switch_Sources::copy_from_wpdesk( $offset, $importer );
		} else {
			$from   = 'germanized';
			$result = self::copy_from_germanized( $offset );
		}
		$result += array( 'rows' => 0 );
		// The notice counts every batch so far, not only the last one.
		if ( $offset > 0 ) {
			foreach ( array( 'copied', 'kept', 'none', 'rows' ) as $key ) {
				$result[ $key ] += isset( $_POST[ 'shopproof_' . $key ] ) && is_string( $_POST[ 'shopproof_' . $key ] ) ? absint( wp_unslash( $_POST[ 'shopproof_' . $key ] ) ) : 0;
			}
		}
		// phpcs:enable
		wp_safe_redirect(
			self::url(
				array(
					'shopproof_notice'   => 'copied',
					'shopproof_from'     => $from,
					'shopproof_copied'   => $result['copied'],
					'shopproof_kept'     => $result['kept'],
					'shopproof_none'     => $result['none'],
					'shopproof_rows'     => $result['rows'],
					'shopproof_next'     => $result['next'],
					'shopproof_importer' => $importer ? 1 : 0,
				)
			) . '#' . self::copy_anchor( $from )
		);
		exit;
	}

	/**
	 * The page anchor of a plugin's copy step.
	 *
	 * @param string $from Plugin id.
	 * @return string
	 */
	public static function copy_anchor( $from ) {
		if ( 'omnibus' === $from ) {
			return 'shopproof-switch-prices';
		}
		return 'germanized' === $from ? 'shopproof-switch-copy' : 'shopproof-switch-copy-' . $from;
	}

	/**
	 * Copy Germanized's manufacturer, EU responsible person and safety instructions into
	 * Shopproof's own product fields, for up to BATCH products from $offset. A product that
	 * already has its own Shopproof manufacturer or responsible person keeps it; its warnings are
	 * filled only when empty. Germanized's data is only read.
	 *
	 * @param int $offset Products already handled.
	 * @return array{copied:int,kept:int,none:int,next:int} next is 0 when every product is done
	 */
	public static function copy_from_germanized( $offset ) {
		$result = array(
			'copied' => 0,
			'kept'   => 0,
			'none'   => 0,
			'next'   => 0,
		);
		if ( ! function_exists( 'wc_gzd_get_gzd_product' ) ) {
			return $result;
		}
		$ids = wc_get_products(
			array(
				'limit'   => self::BATCH,
				'offset'  => max( 0, (int) $offset ),
				'orderby' => 'ID',
				'order'   => 'ASC',
				'status'  => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'type'    => array_keys( wc_get_product_types() ),
				'return'  => 'ids',
			)
		);
		$ids = is_array( $ids ) ? $ids : array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$source = self::germanized_details( $product );
			if ( null === $source ) {
				++$result['none'];
				continue;
			}
			++$result[ self::apply_details( $product, $source ) ? 'copied' : 'kept' ];
		}
		$result['next'] = count( $ids ) === self::BATCH ? (int) $offset + self::BATCH : 0;
		return $result;
	}

	/**
	 * Germanized's product safety details for a product, in Shopproof's fields, or null when it
	 * has none.
	 *
	 * @param WC_Product $product Product.
	 * @return array<string,string>|null
	 */
	public static function germanized_details( $product ) {
		if ( ! function_exists( 'wc_gzd_get_gzd_product' ) ) {
			return null;
		}
		$gzd = wc_gzd_get_gzd_product( $product );
		if ( ! is_object( $gzd ) ) {
			return null;
		}
		$details      = array();
		$manufacturer = method_exists( $gzd, 'get_manufacturer' ) ? $gzd->get_manufacturer() : null;
		if ( is_object( $manufacturer ) ) {
			$name    = method_exists( $manufacturer, 'get_name' ) ? self::str( $manufacturer->get_name() ) : '';
			$address = method_exists( $manufacturer, 'get_formatted_address' ) ? self::str( $manufacturer->get_formatted_address( 'edit' ) ) : '';
			$eu      = method_exists( $manufacturer, 'get_formatted_eu_address' ) ? self::str( $manufacturer->get_formatted_eu_address( 'edit' ) ) : '';
			foreach ( self::split_contact( $address, $name ) as $field => $value ) {
				$details[ 'manufacturer_' . $field ] = $value;
			}
			if ( '' !== trim( $eu ) ) {
				foreach ( self::split_contact( $eu ) as $field => $value ) {
					$details[ 'responsible_' . $field ] = $value;
				}
			}
		}
		$instructions = method_exists( $gzd, 'get_safety_instructions' ) ? $gzd->get_safety_instructions( 'edit' ) : '';
		$instructions = is_string( $instructions ) ? self::to_text( $instructions ) : '';
		if ( '' !== $instructions ) {
			$details['warnings'] = $instructions;
		}
		$details = array_filter(
			$details,
			static function ( $value ) {
				return '' !== $value;
			}
		);
		return array() === $details ? null : $details;
	}

	/**
	 * Save copied details on a product without overwriting the shop's own Shopproof values.
	 *
	 * @param WC_Product           $product Product.
	 * @param array<string,string> $details Details by Shopproof field.
	 * @return bool Whether anything was saved.
	 */
	public static function apply_details( $product, array $details ) {
		$own     = static function ( string $field ) use ( $product ) {
			$value = $product->get_meta( Shopproof_Safety::META_PREFIX . $field, true );
			return is_string( $value ) ? $value : '';
		};
		$changed = false;
		$fields  = Shopproof_Safety::PARTY_FIELDS + Shopproof_Safety::PRODUCT_FIELDS;
		// A product with any of its own manufacturer or EU contact details keeps the whole set, so
		// one maker's address is never mixed with another's name.
		$keep_parties = false;
		foreach ( array_keys( Shopproof_Safety::PARTY_FIELDS ) as $party_field ) {
			if ( '' !== $own( $party_field ) ) {
				$keep_parties = true;
				break;
			}
		}
		foreach ( $details as $field => $value ) {
			if ( ! isset( $fields[ $field ] ) ) {
				continue;
			}
			$is_party = isset( Shopproof_Safety::PARTY_FIELDS[ $field ] );
			if ( ( $is_party && $keep_parties ) || '' !== $own( $field ) ) {
				continue;
			}
			$clean = Shopproof_Safety::clean( $fields[ $field ], $value );
			if ( '' === $clean ) {
				continue;
			}
			$product->update_meta_data( Shopproof_Safety::META_PREFIX . $field, $clean );
			$changed = true;
		}
		if ( $changed ) {
			$product->save();
		}
		return $changed;
	}

	/**
	 * A value from another plugin as text.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function str( $value ) {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * HTML or text as plain text with one line per line.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function to_text( $value ) {
		$value = (string) preg_replace( '#<br\s*/?>|</p>|</li>|</div>#i', "\n", $value );
		$value = html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES, 'UTF-8' );
		$split = preg_split( '/\r\n|\r|\n/', $value );
		$lines = array();
		foreach ( false === $split ? array() : $split as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$lines[] = $line;
			}
		}
		return implode( "\n", $lines );
	}

	/**
	 * Split a free-text contact block (as Germanized and many plugins keep it) into name, postal
	 * address, email and website. The name is the given one, or the first line.
	 *
	 * @param string $text Contact block.
	 * @param string $name Known name, if any.
	 * @return array{name:string,address:string,email:string,url:string}
	 */
	public static function split_contact( $text, $name = '' ) {
		$email = '';
		$url   = '';
		$lines = array();
		foreach ( explode( "\n", self::to_text( $text ) ) as $line ) {
			if ( '' === $email && preg_match( '/[^\s@<>:;,]+@[^\s@<>;,]+\.[a-z]{2,}/i', $line, $m ) ) {
				$email = $m[0];
				$line  = str_replace( $m[0], '', $line );
			}
			if ( '' === $url && preg_match( '#\b(?:https?://|www\.)[^\s<>"]+#i', $line, $m ) ) {
				$url  = rtrim( $m[0], '.,;' );
				$url  = 0 === stripos( $url, 'www.' ) ? 'https://' . $url : $url;
				$line = str_replace( $m[0], '', $line );
			}
			// Drop what is left of "E-Mail:" or "Web:" labels.
			$line = trim( (string) preg_replace( '/^(e-?mail|email|mail|web|website|webseite|internet|url|site)\s*:?\s*$/i', '', trim( $line, " \t,;" ) ) );
			if ( '' !== $line ) {
				$lines[] = $line;
			}
		}
		$name = trim( (string) $name );
		if ( '' === $name ) {
			$name = (string) array_shift( $lines );
		} elseif ( isset( $lines[0] ) && 0 === strcasecmp( $lines[0], $name ) ) {
			array_shift( $lines );
		}
		return array(
			'name'    => $name,
			'address' => implode( "\n", $lines ),
			'email'   => $email,
			'url'     => $url,
		);
	}

	/**
	 * Hide Germanized's Product safety tab when the shop chose to show only Shopproof's, and
	 * Shopproof's own details show on the page (tab or compact line). Other tabs are never touched.
	 *
	 * @param mixed $tabs Product tabs.
	 * @return mixed
	 */
	public static function hide_other_safety_tab( $tabs ) {
		if ( ! is_array( $tabs ) || ! isset( $tabs['product_safety'] ) || ! Shopproof_Settings::all()['hide_other_safety'] || ! self::shopproof_safety_shows( $tabs ) ) {
			return $tabs;
		}
		$callback = is_array( $tabs['product_safety'] ) && isset( $tabs['product_safety']['callback'] ) ? $tabs['product_safety']['callback'] : null;
		if ( self::GERMANIZED_TAB_CALLBACK === $callback ) {
			unset( $tabs['product_safety'] );
		}
		return $tabs;
	}

	/**
	 * Whether Shopproof shows its own safety details on this product page: its tab, or the
	 * compact line near the Add to cart button. Germanized's tab is hidden only then, so the
	 * page never loses its safety details.
	 *
	 * @param array<mixed> $tabs Product tabs.
	 * @return bool
	 */
	private static function shopproof_safety_shows( array $tabs ) {
		if ( isset( $tabs['shopproof_safety'] ) ) {
			return true;
		}
		global $product;
		return 'compact' === Shopproof_Safety::display() && Shopproof_Compat::safety_tab() && $product instanceof WC_Product && Shopproof_Safety::has_content( Shopproof_Safety::for_product( $product ) );
	}

	/**
	 * Map other plugins' product safety column names to our fields in WooCommerce's product
	 * importer. A name another plugin already maps (for example Germanized's own "Manufacturer"
	 * while Germanized is active) stays with that plugin; the shop can still pick ours in the
	 * importer's column mapping.
	 *
	 * @param mixed $columns Column name to field.
	 * @return mixed
	 */
	public static function import_aliases( $columns ) {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}
		$taken = array();
		foreach ( array_keys( $columns ) as $name ) {
			$taken[ strtolower( (string) $name ) ] = true;
		}
		foreach ( self::COLUMN_ALIASES as $field => $names ) {
			foreach ( $names as $name ) {
				if ( ! isset( $taken[ strtolower( $name ) ] ) ) {
					$columns[ $name ]             = Shopproof_Safety::COLUMN_PREFIX . $field;
					$taken[ strtolower( $name ) ] = true;
				}
			}
		}
		return $columns;
	}

	/**
	 * Where the Shopproof withdrawal link shows once it is switched on, from the shop's own
	 * settings: the footer (all pages or shop pages only) and the customer account when they are
	 * on, and the order emails always.
	 *
	 * @param array{footer_link:bool,footer_scope:string,account_link:bool} $settings Settings.
	 * @return string
	 */
	public static function link_places( array $settings ) {
		$places = array();
		if ( $settings['footer_link'] ) {
			$places[] = 'shop' === $settings['footer_scope'] ? __( 'the footer of your shop pages', 'shopproof' ) : __( 'your footer', 'shopproof' );
		}
		if ( $settings['account_link'] ) {
			$places[] = __( 'the customer account', 'shopproof' );
		}
		$places[] = __( 'the order emails', 'shopproof' );
		$last     = (string) array_pop( $places );
		if ( array() === $places ) {
			return $last;
		}
		/* translators: 1: places separated by commas, 2: the last place */
		return sprintf( __( '%1$s and %2$s', 'shopproof' ), implode( ', ', $places ), $last );
	}

	/**
	 * A short note when the shop turned off the footer or account link, so the merchant knows
	 * where to turn them back on.
	 *
	 * @param array{footer_link:bool,account_link:bool} $settings Settings.
	 * @return void
	 */
	private static function places_note( array $settings ) {
		if ( $settings['footer_link'] && $settings['account_link'] ) {
			return;
		}
		echo '<p class="description">' . esc_html__( 'The footer link or the account link is turned off on the Shopproof page, under Withdrawal button.', 'shopproof' ) . '</p>';
	}

	/**
	 * An empty cell in a column with another plugin's or a spreadsheet's name (for example
	 * "Manufacturer" or "Warnings") leaves the product's Shopproof value as it is. Only an empty
	 * cell in a column with Shopproof's own name removes it. A routine product update from a
	 * supplier file with an empty "Manufacturer" column then never wipes the shop's safety details.
	 *
	 * @param mixed $data     Parsed row, by field.
	 * @param mixed $importer WooCommerce's product importer.
	 * @return mixed
	 */
	public static function keep_on_empty_alias( $data, $importer ) {
		if ( ! is_array( $data ) || ! is_object( $importer ) || ! method_exists( $importer, 'get_raw_keys' ) || ! method_exists( $importer, 'get_mapped_keys' ) ) {
			return $data;
		}
		$raw    = $importer->get_raw_keys();
		$mapped = $importer->get_mapped_keys();
		if ( ! is_array( $raw ) || ! is_array( $mapped ) ) {
			return $data;
		}
		$aliases = array();
		foreach ( self::COLUMN_ALIASES as $names ) {
			foreach ( $names as $name ) {
				$aliases[ strtolower( $name ) ] = true;
			}
		}
		foreach ( $mapped as $index => $key ) {
			if ( ! is_string( $key ) || 0 !== strpos( $key, Shopproof_Safety::COLUMN_PREFIX ) || ! isset( $raw[ $index ] ) || ! is_string( $raw[ $index ] ) ) {
				continue;
			}
			if ( isset( $aliases[ strtolower( trim( $raw[ $index ] ) ) ] ) && array_key_exists( $key, $data ) && '' === trim( is_scalar( $data[ $key ] ) ? (string) $data[ $key ] : '' ) ) {
				unset( $data[ $key ] );
			}
		}
		return $data;
	}

	/**
	 * A small form with one button that posts to admin-post.php.
	 *
	 * @param string               $action Action and nonce name.
	 * @param array<string,string> $fields Hidden fields.
	 * @param string               $label  Button text.
	 * @param string               $style  Button class.
	 * @return void
	 */
	private static function button( $action, array $fields, $label, $style = 'button button-primary' ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="shopproof-switch-form">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>" />
			<?php foreach ( $fields as $name => $value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" />
			<?php endforeach; ?>
			<?php wp_nonce_field( $action ); ?>
			<button type="submit" class="<?php echo esc_attr( $style ); ?>"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	/**
	 * One step of a switch list: a state label (done, to do, optional) and its content.
	 *
	 * @param string   $state   done, todo or info.
	 * @param string   $title   Step title.
	 * @param callable $content Prints the step body.
	 * @return void
	 */
	private static function step( $state, $title, callable $content ) {
		$labels = array(
			'done' => __( 'Done', 'shopproof' ),
			'todo' => __( 'To do', 'shopproof' ),
			'info' => __( 'Good to know', 'shopproof' ),
		);
		?>
		<li class="shopproof-step shopproof-step-<?php echo esc_attr( $state ); ?>">
			<p><strong><?php echo esc_html( $title ); ?></strong> <span class="shopproof-step-state"><?php echo esc_html( $labels[ $state ] ); ?></span></p>
			<?php $content(); ?>
		</li>
		<?php
	}

	/**
	 * The copy step of a plugin's product safety details or price history: the button, then a
	 * button for the next batch, then done.
	 *
	 * @param array{id:string,name:string} $rival  The other plugin.
	 * @param bool                         $mine   Whether the page shows this plugin's copy result.
	 * @param array<string,int>            $counts Counts so far.
	 * @return void
	 */
	private static function copy_step( array $rival, $mine, array $counts ) {
		$title = 'omnibus' === $rival['id']
			/* translators: %s: plugin name */
			? sprintf( __( 'Copy the price history from %s', 'shopproof' ), $rival['name'] )
			/* translators: %s: plugin name */
			: sprintf( __( 'Copy the details from %s', 'shopproof' ), $rival['name'] );
		self::step(
			$mine && 0 === $counts['next'] ? 'done' : 'todo',
			$title,
			static function () use ( $rival, $mine, $counts ) {
				if ( 'omnibus' === $rival['id'] ) {
					echo '<p>' . esc_html__( 'Copies the price changes Omnibus recorded before Shopproof\'s own price history began, so the lowest price of the 30 days before a sale is known from the first day. What Shopproof recorded itself stays as it is, and the copied changes get their own seal in the proof log that names Omnibus. Omnibus\'s data is only read, never changed.', 'shopproof' ) . '</p>';
				} elseif ( 'wpdesk_gpsr' === $rival['id'] ) {
					echo '<p>' . esc_html__( 'Copies each product\'s manufacturer (or its trade mark when no name is set) and usage instructions into Shopproof\'s own fields. Products that already have their own Shopproof details keep them. Instruction files and certificates are not copied, because Shopproof has no field for them. GPSR for WooCommerce\'s data is only read, never changed.', 'shopproof' ) . '</p>';
				} else {
					echo '<p>' . esc_html__( 'Copies each product\'s manufacturer, EU responsible person and safety instructions into Shopproof\'s own fields. Products that already have their own Shopproof details keep them. Germanized\'s data is only read, never changed.', 'shopproof' ) . '</p>';
				}
				$fields = array( 'shopproof_from' => $rival['id'] );
				if ( 'wpdesk_gpsr' === $rival['id'] && $mine && $counts['importer'] > 0 ) {
					$fields['shopproof_importer'] = '1';
				}
				if ( $mine && $counts['next'] > 0 ) {
					/* translators: %d: number of products handled so far */
					echo '<p>' . esc_html( sprintf( __( '%d products checked so far. Press the button again for the next ones.', 'shopproof' ), $counts['next'] ) ) . '</p>';
					self::button(
						'shopproof_switch_copy',
						$fields + array(
							'shopproof_offset' => (string) $counts['next'],
							'shopproof_copied' => (string) $counts['copied'],
							'shopproof_kept'   => (string) $counts['kept'],
							'shopproof_none'   => (string) $counts['none'],
							'shopproof_rows'   => (string) $counts['rows'],
						),
						__( 'Copy the next products', 'shopproof' )
					);
					return;
				}
				if ( $mine ) {
					echo '<p>' . esc_html__( 'All products checked. Check a few product pages, then go on with the next step.', 'shopproof' ) . '</p>';
					return;
				}
				if ( 'wpdesk_gpsr' === $rival['id'] ) {
					self::importer_form();
					return;
				}
				self::button(
					'shopproof_switch_copy',
					$fields + array( 'shopproof_offset' => '0' ),
					'omnibus' === $rival['id'] ? __( 'Copy the price history', 'shopproof' ) : __( 'Copy product safety details', 'shopproof' )
				);
			}
		);
	}

	/**
	 * The steps after the price history copy: show Shopproof's lowest price line, then turn off the
	 * other plugin's.
	 *
	 * @param array{id:string,name:string,active:bool,settings_url:string} $rival The other plugin.
	 * @return void
	 */
	private static function prices_steps( array $rival ) {
		$prior = Shopproof_Prior_Price::settings();
		$ours  = $prior['on'] && ( $prior['prefer'] || ! $rival['active'] );
		self::step(
			$ours ? 'done' : 'todo',
			__( 'Show the Shopproof lowest price line', 'shopproof' ),
			static function () use ( $ours, $rival ) {
				if ( $ours ) {
					echo '<p>' . esc_html__( 'On: every reduced price shows the lowest price of the 30 days before the sale, from Shopproof\'s price history.', 'shopproof' ) . '</p>';
					if ( $rival['active'] ) {
						self::button(
							'shopproof_switch_set',
							array(
								'shopproof_what' => 'prices',
								'shopproof_on'   => '0',
							),
							__( 'Undo', 'shopproof' ),
							'button'
						);
					}
					return;
				}
				echo '<p>' . esc_html__( 'Shows one line right below every reduced price, on product pages and in product lists. Products whose history is too short show nothing, and the Product pages tab lists them.', 'shopproof' ) . '</p>';
				self::button(
					'shopproof_switch_set',
					array(
						'shopproof_what' => 'prices',
						'shopproof_on'   => '1',
					),
					__( 'Use the Shopproof lowest price line', 'shopproof' )
				);
			}
		);
		self::step(
			$ours && ! $rival['active'] ? 'done' : 'todo',
			/* translators: %s: plugin name */
			sprintf( __( 'Turn off %s', 'shopproof' ), $rival['name'] ),
			static function () use ( $ours, $rival ) {
				if ( ! $rival['active'] ) {
					/* translators: %s: plugin name */
					echo '<p>' . esc_html( sprintf( __( '%s is not active.', 'shopproof' ), $rival['name'] ) ) . '</p>';
					return;
				}
				if ( $ours ) {
					echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Until you do, reduced prices may show two lowest price lines.', 'shopproof' ) . '</p></div>';
				} else {
					echo '<p>' . esc_html__( 'Do this after the steps above, so reduced prices always show their lowest price.', 'shopproof' ) . '</p>';
				}
				/* translators: %s: plugin name */
				echo '<p>' . esc_html( sprintf( __( 'Deactivate %s on the Plugins page. Its data stays in your database.', 'shopproof' ), $rival['name'] ) ) . ' <a href="' . esc_url( $rival['settings_url'] ) . '">' . esc_html__( 'Open the Plugins page', 'shopproof' ) . '</a></p>';
			}
		);
	}

	/**
	 * The first copy button for GPSR for WooCommerce, with the choice to copy its importer as the
	 * EU responsible person.
	 *
	 * @return void
	 */
	private static function importer_form() {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="shopproof-switch-form">
			<input type="hidden" name="action" value="shopproof_switch_copy" />
			<input type="hidden" name="shopproof_from" value="wpdesk_gpsr" />
			<input type="hidden" name="shopproof_offset" value="0" />
			<?php wp_nonce_field( 'shopproof_switch_copy' ); ?>
			<p>
				<label><input type="checkbox" name="shopproof_importer" value="1" /> <?php esc_html_e( 'Also copy the importer as the EU responsible person', 'shopproof' ); ?></label>
			</p>
			<p class="description"><?php esc_html_e( 'For goods made outside the EU the importer is often the EU responsible person, but not always: it can also be an authorised representative or a fulfilment service. Tick this only if the importer is the one for your products. Technical help, not legal advice.', 'shopproof' ); ?></p>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Copy product safety details', 'shopproof' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		$notice = isset( $_GET['shopproof_notice'] ) && is_string( $_GET['shopproof_notice'] ) ? sanitize_key( wp_unslash( $_GET['shopproof_notice'] ) ) : '';
		$counts = array();
		foreach ( array( 'copied', 'kept', 'none', 'next', 'rows', 'importer' ) as $key ) {
			$counts[ $key ] = isset( $_GET[ 'shopproof_' . $key ] ) && is_string( $_GET[ 'shopproof_' . $key ] ) ? absint( wp_unslash( $_GET[ 'shopproof_' . $key ] ) ) : 0;
		}
		$from = isset( $_GET['shopproof_from'] ) && is_string( $_GET['shopproof_from'] ) ? sanitize_key( wp_unslash( $_GET['shopproof_from'] ) ) : 'germanized';
		// phpcs:enable
		$rivals     = self::rivals();
		$settings   = Shopproof_Settings::all();
		$page_url   = Shopproof_Settings::withdrawal_url();
		$main_url   = Shopproof_Admin::url( 'withdrawal' );
		$file       = Shopproof_Rules::get();
		$disclaimer = Shopproof_Rules::disclaimer( $file );
		$still_on   = Shopproof_Compat::withdrawal_providers();
		?>
		<div class="wrap shopproof-switch">
			<h1><?php esc_html_e( 'Switch to Shopproof', 'shopproof' ); ?></h1>

			<?php if ( 'switched' === $notice ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Done. Your shop uses Shopproof for this now.', 'shopproof' ); ?></p></div>
			<?php elseif ( 'undone' === $notice ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Undone. Your shop is back to how it was.', 'shopproof' ); ?></p></div>
			<?php elseif ( 'copied' === $notice && 'omnibus' === $from ) : ?>
				<div class="notice notice-success"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: price changes copied, 2: products and variations that got them, 3: items whose Omnibus history is not older than Shopproof's own, 4: items without an Omnibus history */
							__( 'Copied %1$d earlier price changes to %2$d products and variations. %3$d already had Shopproof\'s own history from before Omnibus\'s and kept it. %4$d have no price history in Omnibus.', 'shopproof' ),
							$counts['rows'],
							$counts['copied'],
							$counts['kept'],
							$counts['none']
						)
					);
					?>
				</p></div>
			<?php elseif ( 'copied' === $notice && 'wpdesk_gpsr' === $from ) : ?>
				<div class="notice notice-success"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: products filled in, 2: products that kept their own Shopproof details, 3: products without details in GPSR for WooCommerce */
							__( 'Copied details to %1$d products. %2$d products already had their own Shopproof details and kept them. %3$d products have no details in GPSR for WooCommerce.', 'shopproof' ),
							$counts['copied'],
							$counts['kept'],
							$counts['none']
						)
					);
					?>
				</p></div>
			<?php elseif ( 'copied' === $notice ) : ?>
				<div class="notice notice-success"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: products filled in, 2: products that kept their own Shopproof details, 3: products without details in Germanized */
							__( 'Copied details to %1$d products. %2$d products already had their own Shopproof details and kept them. %3$d products have no safety details in Germanized.', 'shopproof' ),
							$counts['copied'],
							$counts['kept'],
							$counts['none']
						)
					);
					?>
				</p></div>
			<?php endif; ?>

			<p><?php esc_html_e( 'Moving from another plugin takes a few minutes. Nothing changes in your shop until you press a button, every switch can be undone, and Shopproof never changes the other plugin\'s settings or data.', 'shopproof' ); ?></p>
			<p><em><?php echo esc_html( $disclaimer ); ?></em></p>

			<?php if ( array() === $rivals ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'No other withdrawal button or product safety plugin is active. Shopproof is already the one your customers see. You can still bring in product safety details from a spreadsheet below.', 'shopproof' ); ?></p></div>
			<?php endif; ?>

			<?php foreach ( $rivals as $rival ) : ?>
				<h2>
					<?php
					/* translators: %s: plugin name, for example "Germanized" */
					echo esc_html( sprintf( __( 'From %s', 'shopproof' ), $rival['name'] ) );
					?>
				</h2>
				<?php if ( 'germanized' === $rival['id'] || 'german_market' === $rival['id'] ) : ?>
					<p>
						<?php
						/* translators: %s: plugin name */
						echo esc_html( sprintf( __( '%s also does things Shopproof does not, such as legal texts, price notices and invoices. You can keep it for those: Shopproof takes over only the parts below, and the steps keep customers from seeing two.', 'shopproof' ), $rival['name'] ) );
						?>
					</p>
				<?php endif; ?>

				<?php if ( $rival['withdrawal'] ) : ?>
					<h3><?php esc_html_e( 'Withdrawal button', 'shopproof' ); ?></h3>
					<ol class="shopproof-steps">
						<?php
						self::step(
							'' !== $page_url ? 'done' : 'todo',
							__( 'Set up the Shopproof withdrawal page', 'shopproof' ),
							static function () use ( $page_url, $main_url ) {
								if ( '' !== $page_url ) {
									echo '<p><a href="' . esc_url( $page_url ) . '">' . esc_html( $page_url ) . '</a></p>';
									return;
								}
								echo '<p>' . esc_html__( 'Create it with one click on the Shopproof page. It is ready to use, with the wording for your shop\'s country.', 'shopproof' ) . ' <a href="' . esc_url( $main_url ) . '">' . esc_html__( 'Open the Shopproof page', 'shopproof' ) . '</a></p>';
							}
						);
						self::step(
							$settings['prefer_withdrawal'] ? 'done' : 'todo',
							__( 'Show the Shopproof button to customers', 'shopproof' ),
							static function () use ( $settings, $page_url ) {
								$where = self::link_places( $settings );
								if ( $settings['prefer_withdrawal'] ) {
									/* translators: %s: places, for example "your footer, the customer account and the order emails" */
									echo '<p>' . esc_html( sprintf( __( 'On: the withdrawal link is in %s.', 'shopproof' ), $where ) ) . '</p>';
									self::places_note( $settings );
									self::button(
										'shopproof_switch_set',
										array(
											'shopproof_what' => 'withdrawal',
											'shopproof_on' => '0',
										),
										__( 'Undo', 'shopproof' ),
										'button'
									);
									return;
								}
								/* translators: %s: places, for example "your footer, the customer account and the order emails" */
								echo '<p>' . esc_html( sprintf( __( 'Adds the Shopproof withdrawal link to %s.', 'shopproof' ), $where ) ) . '</p>';
								self::places_note( $settings );
								if ( '' === $page_url ) {
									echo '<p class="description">' . esc_html__( 'Set up the withdrawal page first.', 'shopproof' ) . '</p>';
									return;
								}
								self::button(
									'shopproof_switch_set',
									array(
										'shopproof_what' => 'withdrawal',
										'shopproof_on'   => '1',
									),
									__( 'Use the Shopproof withdrawal button', 'shopproof' )
								);
							}
						);
						self::step(
							$settings['prefer_withdrawal'] && array() === $still_on ? 'done' : 'todo',
							/* translators: %s: plugin name */
							sprintf( __( 'Turn off the %s button', 'shopproof' ), $rival['name'] ),
							static function () use ( $rival, $settings ) {
								if ( $settings['prefer_withdrawal'] ) {
									echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Until you do, customers may see two withdrawal buttons.', 'shopproof' ) . '</p></div>';
								} else {
									echo '<p>' . esc_html__( 'Do this after the step above, so your customers always have a working button.', 'shopproof' ) . '</p>';
								}
								if ( '' !== $rival['settings_url'] ) {
									/* translators: %s: plugin name */
									echo '<p><a href="' . esc_url( $rival['settings_url'] ) . '">' . esc_html( sprintf( __( 'Open the %s withdrawal settings', 'shopproof' ), $rival['name'] ) ) . '</a></p>';
								} else {
									/* translators: %s: plugin name */
									echo '<p>' . esc_html( sprintf( __( 'You find the switch in the %s settings.', 'shopproof' ), $rival['name'] ) ) . '</p>';
								}
							}
						);
						self::step(
							'info',
							__( 'Keep earlier withdrawals', 'shopproof' ),
							static function () use ( $rival ) {
								/* translators: %s: plugin name */
								echo '<p>' . esc_html( sprintf( __( 'Withdrawals customers sent before the switch stay in %s. Keep it active, or save its list first, for as long as you need to keep those records. New withdrawals arrive under WooCommerce > Withdrawals.', 'shopproof' ), $rival['name'] ) );
								if ( '' !== $rival['records_url'] ) {
									/* translators: %s: plugin name */
									echo ' <a href="' . esc_url( $rival['records_url'] ) . '">' . esc_html( sprintf( __( 'Open the %s withdrawals', 'shopproof' ), $rival['name'] ) ) . '</a>';
								}
								echo '</p>';
							}
						);
						?>
					</ol>
				<?php endif; ?>

				<?php if ( $rival['safety'] ) : ?>
					<h3 id="<?php echo esc_attr( self::copy_anchor( $rival['id'] ) ); ?>"><?php esc_html_e( 'Product safety details', 'shopproof' ); ?></h3>
					<ol class="shopproof-steps">
						<?php
						if ( $rival['can_copy'] ) {
							self::copy_step( $rival, 'copied' === $notice && $from === $rival['id'], $counts );
						} else {
							self::step(
								'todo',
								__( 'Bring in the details from a spreadsheet', 'shopproof' ),
								static function () use ( $rival ) {
									/* translators: %s: plugin name */
									echo '<p>' . esc_html( sprintf( __( 'Export your products with their safety details from %s, then import the file under Products > Import with "Update existing products" ticked. Shopproof recognises the usual column names (see below).', 'shopproof' ), $rival['name'] ) ) . '</p>';
								}
							);
						}//end if
						if ( 'germanized' === $rival['id'] ) {
							$only_ours = $settings['prefer_safety'] && $settings['hide_other_safety'];
							self::step(
								$only_ours ? 'done' : 'todo',
								__( 'Show only the Shopproof product safety details', 'shopproof' ),
								static function () use ( $only_ours ) {
									if ( $only_ours ) {
										echo '<p>' . esc_html__( 'On: product pages show the Shopproof product safety details and hide Germanized\'s Product safety tab, so details are never shown twice.', 'shopproof' ) . '</p>';
										self::button(
											'shopproof_switch_set',
											array(
												'shopproof_what' => 'safety',
												'shopproof_on'   => '0',
											),
											__( 'Undo', 'shopproof' ),
											'button'
										);
										return;
									}
									echo '<p>' . esc_html__( 'Product pages then show the Shopproof product safety details instead of Germanized\'s Product safety tab. They work with your theme\'s look, hide themselves when a product has no details and meet WCAG 2.2 AA.', 'shopproof' ) . '</p>';
									self::button(
										'shopproof_switch_set',
										array(
											'shopproof_what' => 'safety',
											'shopproof_on' => '1',
										),
										__( 'Show only the Shopproof details', 'shopproof' )
									);
								}
							);
						} elseif ( ! $rival['active'] ) {
							self::step(
								'done',
								__( 'Show the Shopproof product safety details', 'shopproof' ),
								static function () use ( $rival ) {
									/* translators: %s: plugin name */
									echo '<p>' . esc_html( sprintf( __( '%s is not active, so product pages show only the Shopproof details.', 'shopproof' ), $rival['name'] ) ) . '</p>';
								}
							);
						} else {
							self::step(
								$settings['prefer_safety'] ? 'done' : 'todo',
								__( 'Show the Shopproof product safety details', 'shopproof' ),
								static function () use ( $settings, $rival ) {
									if ( $settings['prefer_safety'] && 'wpdesk_gpsr' === $rival['id'] ) {
										/* translators: %s: plugin name */
										echo '<p>' . esc_html( sprintf( __( 'On. Now deactivate %s on the Plugins page, so details are not shown twice. Its data stays in your database.', 'shopproof' ), $rival['name'] ) ) . ' <a href="' . esc_url( $rival['settings_url'] ) . '">' . esc_html__( 'Open the Plugins page', 'shopproof' ) . '</a></p>';
									} elseif ( $settings['prefer_safety'] ) {
										/* translators: %s: plugin name */
										echo '<p>' . esc_html( sprintf( __( 'On. Now turn off the product safety display in %s, so details are not shown twice.', 'shopproof' ), $rival['name'] ) ) . '</p>';
										self::button(
											'shopproof_switch_set',
											array(
												'shopproof_what' => 'safety_also',
												'shopproof_on'   => '0',
											),
											__( 'Undo', 'shopproof' ),
											'button'
										);
										return;
									}
									self::button(
										'shopproof_switch_set',
										array(
											'shopproof_what' => 'safety_also',
											'shopproof_on' => '1',
										),
										__( 'Show the Shopproof details', 'shopproof' )
									);
								}
							);
						}//end if
						?>
					</ol>
				<?php endif; ?>

				<?php if ( $rival['prices'] ) : ?>
					<h3 id="shopproof-switch-prices"><?php esc_html_e( 'Lowest price before a sale', 'shopproof' ); ?></h3>
					<ol class="shopproof-steps">
						<?php
						if ( $rival['can_copy'] ) {
							self::copy_step( $rival, 'copied' === $notice && $from === $rival['id'], $counts );
						}
						self::prices_steps( $rival );
						?>
					</ol>
				<?php endif; ?>
			<?php endforeach; ?>

			<h2 id="shopproof-switch-csv"><?php esc_html_e( 'Product safety details from a spreadsheet', 'shopproof' ); ?></h2>
			<p><?php esc_html_e( 'Coming from another plugin, a supplier list or a spreadsheet? Import a CSV file under Products > Import and tick "Update existing products" (products are matched by ID or SKU). Shopproof picks up these column names by itself, in English, German, French, Italian and Dutch; for any other name, choose the Shopproof field in the importer\'s column list.', 'shopproof' ); ?></p>
			<table class="widefat striped shopproof-switch-columns">
				<thead><tr><th scope="col"><?php esc_html_e( 'Shopproof field', 'shopproof' ); ?></th><th scope="col"><?php esc_html_e( 'Column names recognised, for example', 'shopproof' ); ?></th></tr></thead>
				<tbody>
				<?php
				$labels = Shopproof_Safety::labels();
				foreach ( self::COLUMN_ALIASES as $field => $names ) :
					?>
					<tr><td><?php echo esc_html( $labels[ $field ] ); ?></td><td><?php echo esc_html( implode( ', ', array_slice( $names, 0, 6 ) ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=product_importer' ) ); ?>"><?php esc_html_e( 'Open the product importer', 'shopproof' ); ?></a></p>
			<p class="description"><?php esc_html_e( 'An empty cell in a column with one of the names above leaves the product as it is. An empty cell in a column with Shopproof\'s own name (as in a Shopproof export) removes the product\'s own value, so your shop default applies. Try a few products first.', 'shopproof' ); ?></p>
		</div>
		<?php
	}
}
