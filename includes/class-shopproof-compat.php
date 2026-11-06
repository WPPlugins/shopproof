<?php
/**
 * Working alongside other German and EU compliance plugins (Germanized, German Market, EU Order
 * Withdrawal Button), so customers never see two withdrawal buttons or two product safety tabs.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detects other plugins that show the same things as Shopproof.
 */
class Shopproof_Compat {

	/**
	 * Other active plugins that add their own withdrawal button.
	 *
	 * @return list<string> Plugin names.
	 */
	public static function withdrawal_providers() {
		$found = array();
		// Germanized bundles vendidero's EU Order Withdrawal Button; both expose these functions.
		$page = function_exists( 'eu_owb_get_withdrawal_page_id' ) ? eu_owb_get_withdrawal_page_id() : 0;
		if ( ( is_int( $page ) || is_string( $page ) ) && 0 < (int) $page ) {
			$found[] = class_exists( 'WooCommerce_Germanized' ) ? 'Germanized' : 'EU Order Withdrawal Button';
		}
		if ( class_exists( 'Woocommerce_German_Market' ) ) {
			$found[] = 'German Market';
		}
		/**
		 * Other plugins that show their own withdrawal button.
		 *
		 * @param list<string> $found Plugin names.
		 */
		$filtered = apply_filters( 'shopproof_other_withdrawal_providers', $found );
		return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $found;
	}

	/**
	 * Other active plugins that show product safety (GPSR) details on product pages.
	 *
	 * @return list<string> Plugin names.
	 */
	public static function safety_providers() {
		$found = array();
		if ( class_exists( 'WooCommerce_Germanized' ) ) {
			$found[] = 'Germanized';
		}
		if ( class_exists( 'Woocommerce_German_Market' ) ) {
			$found[] = 'German Market';
		}
		/**
		 * Other plugins that show product safety details.
		 *
		 * @param list<string> $found Plugin names.
		 */
		$filtered = apply_filters( 'shopproof_other_safety_providers', $found );
		return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $found;
	}

	/**
	 * Whether Shopproof adds its withdrawal link automatically (footer, account, emails). Off while
	 * another plugin shows its own button, until the shop chooses Shopproof's. The shortcodes always
	 * work.
	 *
	 * @return bool
	 */
	public static function auto_withdrawal_links() {
		return array() === self::withdrawal_providers() || Shopproof_Settings::all()['prefer_withdrawal'];
	}

	/**
	 * Whether Shopproof adds its Product safety tab. Off while another plugin shows product safety
	 * details, until the shop chooses Shopproof's. The shortcode always works.
	 *
	 * @return bool
	 */
	public static function safety_tab() {
		return array() === self::safety_providers() || Shopproof_Settings::all()['prefer_safety'];
	}
}
