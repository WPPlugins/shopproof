<?php
/**
 * Plugin Name:          Shopproof
 * Plugin URI:           https://shopproof.app
 * Description:          EU withdrawal button for WooCommerce, plus an overview of the EU and country consumer rules for AT, DE, FR, IT and NL. Technical help, not legal advice.
 * Version:              0.37.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * Author:               Apex Point Consulting GmbH
 * Author URI:           https://apexpointconsulting.at
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          shopproof
 * Domain Path:          /languages
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

define( 'SHOPPROOF_VERSION', '0.37.0' );
define( 'SHOPPROOF_FILE', __FILE__ );
define( 'SHOPPROOF_DIR', plugin_dir_path( __FILE__ ) );

require_once SHOPPROOF_DIR . 'includes/class-shopproof-i18n.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-rules.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-admin.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-settings.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-shopper-text.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-compat.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-withdrawals.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-core-withdrawal.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-emails.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-exclusions.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-withdrawal-options.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-withdrawal-clock.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-delivery-sources.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-order-link.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-items.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-status.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-credit-line.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-returns.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-storefront.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-hazards.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-placement.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-safety.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-safety-brands.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-guarantee.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-durability.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-energy.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-registrations.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-accessibility-info.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-notes.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-food.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-deposit.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-price-notes.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-unit-prices.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-prior-price.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-checkout-notes.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-legal-emails.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-dispute.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-review-notice.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-model-form.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-legal-text-source.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-policy-match.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-business-hint.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-green-claims.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-sales-tactics.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-digital-consent.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-order-button.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-delivery-line.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-import-line.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-services.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-service-consent.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-withdrawals-export.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-marketplace-export.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-marketplace-admin.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-notes-admin.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-proof-log.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-pro-info.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-non-eu.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-verdict.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-recommended.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-answers.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-exclusion-hints.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-overview.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-quiet-email.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-keep-current.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-link-check.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-contact.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-review-ask.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-switch.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-switch-sources.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-cancel.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-assistant.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-assistant-tools.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-blocks.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-elementor.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-builders.php';
require_once SHOPPROOF_DIR . 'includes/class-shopproof-wpbakery.php';

// Declare compatibility with WooCommerce order storage (HPOS) and the block cart and checkout.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SHOPPROOF_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SHOPPROOF_FILE, true );
		}
	}
);

Shopproof_I18n::init();
add_action( 'plugins_loaded', array( 'Shopproof_Admin', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Quiet_Email', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Keep_Current', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Link_Check', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Withdrawals', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Core_Withdrawal', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Emails', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Withdrawal_Options', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Withdrawal_Clock', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Order_Link', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Items', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Status', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Returns', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Storefront', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Placement', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Safety', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Safety_Brands', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Guarantee', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Durability', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Energy', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Registrations', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Accessibility_Info', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Notes', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Food', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Deposit', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Price_Notes', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Unit_Prices', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Prior_Price', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Checkout_Notes', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Legal_Emails', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Dispute', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Review_Notice', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Model_Form', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Digital_Consent', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Order_Button', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Delivery_Line', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Import_Line', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Services', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Service_Consent', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Withdrawals_Export', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Marketplace_Admin', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Notes_Admin', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Proof_Log', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Pro_Info', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Recommended', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Answers', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Exclusion_Hints', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Overview', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Review_Ask', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Contact', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Switch', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Cancel', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Assistant', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Blocks', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Elementor', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_Builders', 'init' ) );
add_action( 'plugins_loaded', array( 'Shopproof_WPBakery', 'init' ) );
add_action( Shopproof_Rules::CRON_HOOK, array( 'Shopproof_Rules', 'scheduled_refresh' ) );
add_action( Shopproof_Rules::ONCE_HOOK, array( 'Shopproof_Rules', 'scheduled_refresh' ) );
add_action( 'admin_init', array( 'Shopproof_Rules', 'catch_up' ) );

register_activation_hook( __FILE__, array( 'Shopproof_Rules', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Shopproof_Rules', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'Shopproof_Proof_Log', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'Shopproof_Assistant', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'Shopproof_Quiet_Email', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'Shopproof_Link_Check', 'deactivate' ) );
