<?php
/**
 * "Business order?" hint on a withdrawal. The right of withdrawal is for consumers, so an order
 * from a business may have none. But a company name or VAT ID never proves it: the purchase may
 * not be for the business, and Polish sole traders keep the right for purchases outside their
 * trade (rule PL-LI-02). So this is a hint to check, never a verdict: the deadline clock, the
 * emails and the status stay as they are. The Shopify app and the Shopware plugin show the same
 * text with their own signs. Reads the order only; nothing is stored or sent.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Business order hint.
 */
class Shopproof_Business_Hint {

	/**
	 * Order meta keys where common plugins keep the customer's VAT ID (Germanized, EU VAT Number,
	 * EU VAT Assistant, WooCommerce EU VAT and others).
	 */
	const VAT_KEYS = array( '_billing_vat_id', 'billing_vat_id', '_billing_vat', 'billing_vat', '_vat_number', 'vat_number', '_billing_eu_vat_number', 'billing_eu_vat_number', 'VAT Number', '_billing_vat_number' );

	/**
	 * The signs on an order: "company" for a billing company name, "vat" for a VAT ID.
	 *
	 * @param WC_Order $order Order.
	 * @return list<string>
	 */
	public static function signs( $order ) {
		$signs = array();
		if ( '' !== trim( (string) $order->get_billing_company() ) ) {
			$signs[] = 'company';
		}
		foreach ( self::VAT_KEYS as $key ) {
			$value = $order->get_meta( $key, true );
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$signs[] = 'vat';
				break;
			}
		}
		return $signs;
	}

	/**
	 * The hint for the signs, or '' when there are none.
	 *
	 * @param array<int,string> $signs Signs from signs().
	 * @return string
	 */
	public static function text( array $signs ) {
		$company = in_array( 'company', $signs, true );
		$vat     = in_array( 'vat', $signs, true );
		if ( $company && $vat ) {
			$what = __( 'This order has a company name and a VAT ID.', 'shopproof' );
		} elseif ( $company ) {
			$what = __( 'This order has a company name.', 'shopproof' );
		} elseif ( $vat ) {
			$what = __( 'This order has a VAT ID.', 'shopproof' );
		} else {
			return '';
		}
		return $what . ' ' . __( 'The right of withdrawal is for consumers, so a business customer may not have one. But that does not prove the purchase was for the business, and in some countries, such as Poland, sole traders keep the right for purchases outside their trade. Check before you refuse. Technical help, not legal advice.', 'shopproof' );
	}

	/**
	 * The hint box on the withdrawal screen.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function render( $order ) {
		$text = self::text( self::signs( $order ) );
		if ( '' === $text ) {
			return;
		}
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Business order?', 'shopproof' ) . '</strong> ' . esc_html( $text ) . '</p></div>';
	}
}
