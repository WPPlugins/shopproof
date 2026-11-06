<?php
/**
 * New withdrawal: the shop's copy.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * The shop's copy of each withdrawal.
 */
class Shopproof_Email_New_Withdrawal extends Shopproof_Email {

	/**
	 * Whether the customer's acknowledgement could not be sent. The shop then always gets the
	 * copy, with a subject that says so, even when the email is turned off.
	 *
	 * @var bool
	 */
	public $receipt_failed = false;

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'shopproof_new_withdrawal';
		$this->customer_email = false;
		$this->title          = __( 'New withdrawal (Shopproof)', 'shopproof' );
		$this->description    = __( 'Sent to the shop when a customer withdraws. It goes to the withdrawal contact email set on the Shopproof page, unless you enter recipients here. If the customer\'s confirmation could not be sent, this email always goes out, so you can act.', 'shopproof' );
		parent::__construct();
	}

	/**
	 * WooCommerce's fields plus recipients.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		parent::init_form_fields();
		$this->form_fields = array_merge(
			array_slice( $this->form_fields, 0, 1, true ),
			array(
				'recipient' => array(
					'title'       => __( 'Recipient(s)', 'shopproof' ),
					'type'        => 'text',
					/* translators: %s: default recipient */
					'description' => sprintf( __( 'Enter one or more email addresses, separated by commas. Leave it empty to use %s.', 'shopproof' ), '<code>' . esc_html( Shopproof_Settings::contact_email() ) . '</code>' ),
					'placeholder' => '',
					'default'     => '',
					'desc_tip'    => true,
				),
			),
			array_slice( $this->form_fields, 1, null, true )
		);
	}

	/**
	 * Recipients set here, else the withdrawal contact email.
	 *
	 * @param array<string,string> $data Withdrawal data.
	 * @return string
	 */
	protected function recipient_for( array $data ) {
		unset( $data );
		$own = $this->get_option( 'recipient', '' );
		return is_string( $own ) && '' !== trim( $own ) ? $own : Shopproof_Settings::contact_email();
	}

	/**
	 * The shop replies to the customer.
	 *
	 * @param array<string,string> $data Withdrawal data.
	 * @return string
	 */
	protected function reply_to_for( array $data ) {
		return $data['email'];
	}

	/**
	 * On, or forced on when the acknowledgement failed.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return $this->receipt_failed || parent::is_enabled();
	}

	/**
	 * Send only when on (or when the acknowledgement failed).
	 *
	 * @param array<string,string> $data  Withdrawal data, with reference.
	 * @param array<int,string>    $lines Fixed lines.
	 * @return bool
	 */
	public function send_for( array $data, array $lines ) {
		$sent                 = $this->is_enabled() && parent::send_for( $data, $lines );
		$this->receipt_failed = false;
		return $sent;
	}

	/**
	 * Subject, with a warning when the acknowledgement could not be sent.
	 *
	 * @return string
	 */
	public function get_subject() {
		$subject = parent::get_subject();
		/* translators: %s: email subject */
		return $this->receipt_failed ? sprintf( __( '%s: customer confirmation not sent', 'shopproof' ), $subject ) : $subject;
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'New withdrawal {reference}', 'shopproof' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'New withdrawal', 'shopproof' );
	}

	/**
	 * Default intro.
	 *
	 * @return string
	 */
	public function get_default_intro() {
		return __( 'A customer withdrew on {withdrawal_date} at {withdrawal_time}.', 'shopproof' );
	}

	/**
	 * No closing text by default.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return '';
	}
}
