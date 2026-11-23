<?php
/**
 * Withdrawal received: the acknowledgement to the customer.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * The acknowledgement email. Always on: the law asks for it without delay.
 */
class Shopproof_Email_Withdrawal_Received extends Shopproof_Email {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'shopproof_withdrawal_received';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal received (Shopproof)', 'shopproof' );
		$this->description    = __( 'Sent to the customer right after they withdraw. The law asks you to confirm each withdrawal straight away, in a form the customer can keep (durable medium). So you cannot turn this email off. It always includes the withdrawal details, date, time and reference.', 'shopproof' );
		parent::__construct();
	}

	/**
	 * Always sent.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return true;
	}

	/**
	 * No on/off switch.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		parent::init_form_fields();
		unset( $this->form_fields['enabled'] );
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return $this->shopper_text( '{site_title}: we received your withdrawal ({reference})', __( '{site_title}: we received your withdrawal ({reference})', 'shopproof' ) );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return $this->shopper_text( 'We received your withdrawal', __( 'We received your withdrawal', 'shopproof' ) );
	}

	/**
	 * Default intro.
	 *
	 * @return string
	 */
	public function get_default_intro() {
		return $this->shopper_text( 'Hello {customer_name}, {site_title} received your withdrawal. Here are the details.', __( 'Hello {customer_name}, {site_title} received your withdrawal. Here are the details.', 'shopproof' ) );
	}

	/**
	 * Default closing text.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return $this->shopper_text( 'This email confirms that your withdrawal was received. {site_title} will check it and contact you about the next steps.', __( 'This email confirms that your withdrawal was received. {site_title} will check it and contact you about the next steps.', 'shopproof' ) );
	}
}
