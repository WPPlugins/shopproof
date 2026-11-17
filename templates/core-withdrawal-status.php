<?php
/**
 * A withdrawal's status on WooCommerce's withdrawal page, opened from the status link in the
 * acknowledgement email.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

$shopproof_status = Shopproof_Status::shortcode_html();
if ( null !== $shopproof_status ) {
	echo $shopproof_status; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Shopproof_Status::render().
}
