<?php
/**
 * Products the shop excludes from withdrawal, by product type or category, or by choosing the
 * fixed date service type in the product editor (Shopproof_Services) (the Art. 16
 * exceptions of Directive 2011/83/EU, for example custom-made goods or sealed goods that were
 * unsealed). The item picker still lists them, marked as excluded with the shop's explanation,
 * and the shop's copy of a withdrawal names them, so the shop decides case by case. Whether an
 * exception applies is the shop's call; Shopproof does not judge it.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Exclusion checks.
 */
class Shopproof_Exclusions {

	/**
	 * Whether the shop excludes a product from withdrawal.
	 *
	 * @param mixed $product Product or variation.
	 * @return bool
	 */
	public static function is_excluded( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return false;
		}
		// Dated leisure, travel, catering or accommodation services (Art. 16(l)).
		if ( 'dated' === Shopproof_Services::kind_of( $product ) ) {
			return true;
		}
		$settings = Shopproof_Settings::all();
		$types    = $settings['excluded_types'];
		$cats     = $settings['excluded_cats'];
		if ( array() === $types && array() === $cats ) {
			return false;
		}
		if ( in_array( 'virtual', $types, true ) && $product->is_virtual() ) {
			return true;
		}
		if ( in_array( 'downloadable', $types, true ) && $product->is_downloadable() ) {
			return true;
		}
		// A variation counts as its parent product for the type and categories.
		$parent = $product->get_parent_id() > 0 && function_exists( 'wc_get_product' ) ? wc_get_product( $product->get_parent_id() ) : null;
		$main   = $parent instanceof WC_Product ? $parent : $product;
		if ( in_array( $main->get_type(), $types, true ) ) {
			return true;
		}
		if ( array() !== $cats ) {
			// A product in a sub-category of an excluded category is excluded too.
			foreach ( $main->get_category_ids() as $id ) {
				$id     = is_numeric( $id ) ? (int) $id : 0;
				$family = array( $id );
				foreach ( get_ancestors( $id, 'product_cat', 'taxonomy' ) as $ancestor ) {
					$family[] = is_numeric( $ancestor ) ? (int) $ancestor : 0;
				}
				if ( array() !== array_intersect( $family, $cats ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * The shop's explanation shown next to excluded items, or a general one.
	 *
	 * @return string
	 */
	public static function note() {
		$note = Shopproof_Settings::all()['exclusion_note'];
		return '' !== $note ? $note : self::default_note();
	}

	/**
	 * The general explanation, used when the shop has written none.
	 *
	 * @return string
	 */
	public static function default_note() {
		return __( 'The shop has excluded this item from withdrawal. If you think this is wrong, you can still send your withdrawal, and the shop will check it.', 'shopproof' );
	}

	/**
	 * A line for the shop's copy naming the order's excluded items, or ''.
	 *
	 * @param int $order_id Matched order, or 0.
	 * @return string
	 */
	public static function order_line( $order_id ) {
		$order = $order_id > 0 && function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
		if ( ! $order instanceof WC_Order ) {
			return '';
		}
		$names = array();
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product && self::is_excluded( $item->get_product() ) ) {
				$names[] = wp_strip_all_tags( $item->get_name() );
			}
		}
		if ( array() === $names ) {
			return '';
		}
		/* translators: %s: product names */
		return sprintf( __( 'This order contains items you excluded from withdrawal: %s. Please check whether the exclusion applies before you refuse the withdrawal for them.', 'shopproof' ), implode( ', ', $names ) );
	}
}
