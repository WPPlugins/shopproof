<?php
/**
 * Shopproof withdrawal email (HTML). Themes can copy it to
 * yourtheme/woocommerce/emails/shopproof-withdrawal.php to change the layout. Keep the details
 * lines: the acknowledgement must include them.
 *
 * @package Shopproof
 *
 * @var string       $email_heading      Heading.
 * @var string       $intro              Intro text.
 * @var list<string> $lines              Withdrawal details.
 * @var string       $additional_content Closing text.
 * @var string       $credit             Opt-in credit line (escaped HTML), or ''.
 * @var WC_Email     $email              Email.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

if ( '' !== trim( $intro ) ) {
	echo wp_kses_post( wpautop( wptexturize( $intro ) ) );
}

foreach ( $lines as $shopproof_line ) {
	echo '<p>' . wp_kses_post( make_clickable( nl2br( esc_html( $shopproof_line ) ) ) ) . '</p>';
}

if ( '' !== trim( $additional_content ) ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// The opt-in credit line, last, after the shop's own closing words.
if ( isset( $credit ) && '' !== $credit ) {
	echo wp_kses_post( $credit );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
