<?php
/**
 * Shopproof withdrawal email (plain text). Themes can copy it to
 * yourtheme/woocommerce/emails/plain/shopproof-withdrawal.php. Keep the details lines: the
 * acknowledgement must include them.
 *
 * @package Shopproof
 *
 * @var string       $email_heading      Heading.
 * @var string       $intro              Intro text.
 * @var list<string> $lines              Withdrawal details.
 * @var string       $additional_content Closing text.
 * @var string       $credit             Opt-in credit line, or ''.
 */

defined( 'ABSPATH' ) || exit;

echo "=================\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=================\n\n";

if ( '' !== trim( $intro ) ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $intro ) ) ) . "\n\n";
}

foreach ( $lines as $shopproof_line ) {
	echo esc_html( $shopproof_line ) . "\n\n";
}

if ( '' !== trim( $additional_content ) ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

// The opt-in credit line, last, after the shop's own closing words.
if ( isset( $credit ) && '' !== $credit ) {
	echo esc_html( $credit ) . "\n\n";
}

echo "----------\n\n";
$shopproof_footer = apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
echo is_string( $shopproof_footer ) ? wp_kses_post( $shopproof_footer ) : '';
