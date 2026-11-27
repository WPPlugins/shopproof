<?php
/**
 * Remove everything Shopproof stored.
 *
 * @package Shopproof
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'shopproof_rules' );
delete_option( 'shopproof_rule_updates' );
delete_option( 'shopproof_settings' );
delete_option( 'shopproof_safety_defaults' );
delete_option( 'shopproof_safety_display' );
delete_option( 'shopproof_registrations' );
delete_option( 'shopproof_proof_log_db' );
delete_option( 'shopproof_proof_retention_days' );
delete_option( 'shopproof_returns' );
delete_option( 'shopproof_placement_result' );
delete_option( 'shopproof_unit_price_scan' );
delete_option( 'shopproof_notes' );
delete_option( 'shopproof_cancel' );
delete_option( 'shopproof_prior_price' );
delete_option( 'shopproof_review_ask' );
delete_option( 'shopproof_quiet_email' );
delete_option( 'shopproof_rules_checked' );
delete_option( 'shopproof_rules_attempt' );
delete_option( 'shopproof_exclusion_hints_hidden' );
delete_option( 'shopproof_recommended_undo' );
wp_clear_scheduled_hook( 'shopproof_quiet_email' );
delete_option( 'shopproof_link_check' );
wp_clear_scheduled_hook( 'shopproof_link_check' );
// AI assistant: the connection keys it created, its switches and its change list.
$shopproof_assistant = get_option( 'shopproof_assistant', array() );
if ( is_array( $shopproof_assistant ) && isset( $shopproof_assistant['keys'] ) && is_array( $shopproof_assistant['keys'] ) && class_exists( 'WP_Application_Passwords' ) ) {
	foreach ( $shopproof_assistant['keys'] as $shopproof_uuid => $shopproof_key ) {
		if ( is_array( $shopproof_key ) && isset( $shopproof_key['user'] ) && is_numeric( $shopproof_key['user'] ) ) {
			WP_Application_Passwords::delete_application_password( (int) $shopproof_key['user'], (string) $shopproof_uuid );
		}
	}
}
// Keys with our name made on any site of a network: application passwords hold for every site.
require_once __DIR__ . '/includes/class-shopproof-assistant.php';
Shopproof_Assistant::delete_named_keys();
delete_option( 'shopproof_assistant' );
delete_option( 'shopproof_assistant_changes' );
delete_option( 'shopproof_assistant_change_lock' );
delete_metadata( 'user', 0, 'shopproof_setup_notice_hidden', '', true );
delete_metadata( 'user', 0, 'shopproof_pro_line_hidden', '', true );
// The settings of the four withdrawal emails, which WooCommerce keeps under each email's id.
foreach ( array( 'withdrawal_received', 'new_withdrawal', 'return_arrived', 'refund_sent' ) as $shopproof_email ) {
	delete_option( 'woocommerce_shopproof_' . $shopproof_email . '_settings' );
}

// Withdrawal and cancellation records are evidence a shop may have to keep, so they stay unless the site owner
// asks for a full clean-up by defining SHOPPROOF_REMOVE_ALL_DATA as true in wp-config.php.
if ( defined( 'SHOPPROOF_REMOVE_ALL_DATA' ) && true === SHOPPROOF_REMOVE_ALL_DATA ) {
	$shopproof_ids = get_posts(
		array(
			'post_type'      => array( 'shopproof_withdrawal', 'shopproof_cancel' ),
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => -1,
		)
	);
	foreach ( $shopproof_ids as $shopproof_id ) {
		wp_delete_post( (int) $shopproof_id, true );
	}
	// The proof log (decision 0013) is evidence too, so it is only removed on a full clean-up.
	global $wpdb;
	if ( $wpdb instanceof wpdb ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'shopproof_proof_log' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- uninstall clean-up of our own table.
		// The price history (decision 0040) is sealed into the proof log, so it goes with it.
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'shopproof_price_history' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- uninstall clean-up of our own table.
	}
	delete_option( 'shopproof_price_history_db' );
	delete_option( 'shopproof_price_history_sealed' );
	// The chain check's anchors go with the log, never without it.
	delete_option( 'shopproof_proof_log_head' );
	delete_option( 'shopproof_proof_log_pruned' );
	// Product safety, durability label, energy label, food, deposit, price note and cart details entered per
	// product. The checkbox ticks saved on orders (_shopproof_checks) stay with the orders.
	foreach ( array( 'safety_manufacturer_name', 'safety_manufacturer_address', 'safety_manufacturer_email', 'safety_manufacturer_url', 'safety_responsible_name', 'safety_responsible_address', 'safety_responsible_email', 'safety_responsible_url', 'safety_identifiers', 'safety_warnings', 'safety_hazard_pictograms', 'safety_hazard_signal', 'safety_hazard_statements', 'safety_precautionary_statements', 'durability_years', 'durability_brand', 'durability_model', 'durability_display', 'durability_free', 'durability_whole', 'durability_source', 'durability_checked', 'energy_class', 'energy_range', 'energy_eprel', 'energy_label', 'energy_sheet', 'energy_fr_type', 'energy_fr_score', 'energy_fr_logo', 'energy_fr_detail', 'takeback_weee', 'takeback_batteries', 'delivery_time', 'margin_scheme', 'defects', 'cart_description', 'deposit_type', 'deposit_crate', 'deposit_units', 'unit_amount', 'unit', 'prior_price', 'food_name', 'food_ingredients', 'food_traces', 'food_net', 'food_drained', 'food_storage', 'food_origin', 'food_business', 'food_allergens', 'food_alcohol', 'food_nutriscore', 'food_basis', 'food_energy_kj', 'food_energy_kcal', 'food_fat', 'food_saturates', 'food_carbs', 'food_sugars', 'food_fibre', 'food_protein', 'food_salt' ) as $shopproof_field ) {
		delete_post_meta_by_key( '_shopproof_' . $shopproof_field );
	}
	// Product safety details entered per brand.
	foreach ( array( 'manufacturer_name', 'manufacturer_address', 'manufacturer_email', 'manufacturer_url', 'responsible_name', 'responsible_address', 'responsible_email', 'responsible_url', 'warnings' ) as $shopproof_field ) {
		delete_metadata( 'term', 0, '_shopproof_safety_' . $shopproof_field, '', true );
	}
	// Durability guarantees entered per brand.
	foreach ( array( 'years', 'free', 'whole', 'source', 'checked' ) as $shopproof_field ) {
		delete_metadata( 'term', 0, '_shopproof_durability_' . $shopproof_field, '', true );
	}
}//end if
wp_clear_scheduled_hook( 'shopproof_refresh_rules' );
wp_clear_scheduled_hook( 'shopproof_refresh_rules_once' );
wp_clear_scheduled_hook( 'shopproof_proof_snapshot' );
wp_clear_scheduled_hook( 'shopproof_price_sweep' );
wp_unschedule_hook( 'shopproof_send_webhook' );
