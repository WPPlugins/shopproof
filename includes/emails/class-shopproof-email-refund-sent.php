<?php
/**
 * Refund sent: tells the customer when the refund is on its way.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Status email for "refund sent".
 */
class Shopproof_Email_Refund_Sent extends Shopproof_Email {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'shopproof_refund_sent';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal: refund sent (Shopproof)', 'shopproof' );
		$this->description    = __( 'Sent to the customer when a withdrawal\'s status becomes "Refund sent": when you set it, or when you refund the whole order in WooCommerce.', 'shopproof' );
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return $this->shopper_text( '{site_title}: your refund is on its way ({reference})', __( '{site_title}: your refund is on its way ({reference})', 'shopproof' ) );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return $this->shopper_text( 'Your refund was sent', __( 'Your refund was sent', 'shopproof' ) );
	}

	/**
	 * Default intro.
	 *
	 * @return string
	 */
	public function get_default_intro() {
		return $this->shopper_text( 'Hello {customer_name}, {site_title} has sent the refund for your withdrawal {reference}. Depending on your payment method, it can take a few days to reach your account.', __( 'Hello {customer_name}, {site_title} has sent the refund for your withdrawal {reference}. Depending on your payment method, it can take a few days to reach your account.', 'shopproof' ) );
	}

	/**
	 * Default closing text.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return '';
	}
}
