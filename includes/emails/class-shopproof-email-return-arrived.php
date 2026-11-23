<?php
/**
 * Return arrived: tells the customer when the shop marks the return as arrived.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Status email for "return arrived".
 */
class Shopproof_Email_Return_Arrived extends Shopproof_Email {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'shopproof_return_arrived';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal: return arrived (Shopproof)', 'shopproof' );
		$this->description    = __( 'Sent to the customer when you set a withdrawal\'s status to "Return arrived".', 'shopproof' );
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return $this->shopper_text( '{site_title}: your return arrived ({reference})', __( '{site_title}: your return arrived ({reference})', 'shopproof' ) );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return $this->shopper_text( 'Your return arrived', __( 'Your return arrived', 'shopproof' ) );
	}

	/**
	 * Default intro.
	 *
	 * @return string
	 */
	public function get_default_intro() {
		return $this->shopper_text( 'Hello {customer_name}, your return for withdrawal {reference} has arrived at {site_title}. Your refund comes next.', __( 'Hello {customer_name}, your return for withdrawal {reference} has arrived at {site_title}. Your refund comes next.', 'shopproof' ) );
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
