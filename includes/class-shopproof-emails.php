<?php
/**
 * Withdrawal emails as WooCommerce emails, so shops edit their subject, heading and text in
 * WooCommerce > Settings > Emails like their other emails:
 * - Withdrawal received: the acknowledgement to the customer. The law asks for it on a durable
 *   medium without delay, so it cannot be turned off, and the withdrawal's details, date and time
 *   are always included whatever the shop writes around them.
 * - New withdrawal: the copy for the shop.
 * - Return arrived and Refund sent: to the customer when the shop moves the withdrawal's status.
 *
 * When WooCommerce's mailer is not there, the plain fallback emails in Shopproof_Withdrawals are
 * sent instead.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and sends the withdrawal emails.
 */
class Shopproof_Emails {

	/**
	 * Email class for each kind, as registered with WooCommerce.
	 */
	const CLASSES = array(
		'received'       => 'Shopproof_Email_Withdrawal_Received',
		'new'            => 'Shopproof_Email_New_Withdrawal',
		'return_arrived' => 'Shopproof_Email_Return_Arrived',
		'refund_sent'    => 'Shopproof_Email_Refund_Sent',
	);

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register' ) );
		add_action( 'shopproof_withdrawal_status_changed', array( __CLASS__, 'status_changed' ), 10, 2 );
	}

	/**
	 * Add the emails to WooCommerce's list. WC_Email exists by the time this filter runs.
	 *
	 * @param mixed $emails Email objects by class name.
	 * @return mixed
	 */
	public static function register( $emails ) {
		if ( ! is_array( $emails ) || ! class_exists( 'WC_Email' ) ) {
			return $emails;
		}
		require_once __DIR__ . '/emails/class-shopproof-email.php';
		require_once __DIR__ . '/emails/class-shopproof-email-withdrawal-received.php';
		require_once __DIR__ . '/emails/class-shopproof-email-new-withdrawal.php';
		require_once __DIR__ . '/emails/class-shopproof-email-return-arrived.php';
		require_once __DIR__ . '/emails/class-shopproof-email-refund-sent.php';
		foreach ( self::CLASSES as $class ) {
			$emails[ $class ] = new $class();
		}
		return $emails;
	}

	/**
	 * The registered email of a kind, or null when WooCommerce's mailer is not available.
	 *
	 * @param string $kind Key of CLASSES.
	 * @return Shopproof_Email|null
	 */
	public static function get( $kind ) {
		if ( ! isset( self::CLASSES[ $kind ] ) || ! function_exists( 'WC' ) ) {
			return null;
		}
		$mailer = WC()->mailer();
		$emails = is_object( $mailer ) && method_exists( $mailer, 'get_emails' ) ? $mailer->get_emails() : array();
		$email  = isset( $emails[ self::CLASSES[ $kind ] ] ) ? $emails[ self::CLASSES[ $kind ] ] : null;
		return $email instanceof Shopproof_Email ? $email : null;
	}

	/**
	 * Values for the placeholders shops can use in subjects, headings and texts.
	 *
	 * @param array<string,string> $data Withdrawal data, with reference.
	 * @return array<string,string>
	 */
	public static function placeholders( array $data ) {
		$when = isset( $data['received_at'] ) ? strtotime( $data['received_at'] ) : false;
		$time = false === $when ? null : $when;
		return array(
			'{reference}'       => isset( $data['reference'] ) ? $data['reference'] : '',
			'{customer_name}'   => isset( $data['name'] ) ? $data['name'] : '',
			'{order_number}'    => isset( $data['order'] ) ? $data['order'] : '',
			'{withdrawal_date}' => (string) wp_date( Shopproof_Settings::text_option( 'date_format', 'Y-m-d' ), $time ),
			'{withdrawal_time}' => (string) wp_date( Shopproof_Settings::text_option( 'time_format', 'H:i' ), $time ),
			'{withdrawal_days}' => (string) Shopproof_Settings::all()['withdrawal_days'],
		);
	}

	/**
	 * Placeholders shown under the text fields of each email.
	 *
	 * @return string
	 */
	public static function placeholder_help() {
		return sprintf(
			/* translators: %s: list of placeholders */
			__( 'Available placeholders: %s', 'shopproof' ),
			'{site_title}, {reference}, {customer_name}, {order_number}, {withdrawal_date}, {withdrawal_time}, {withdrawal_days}'
		);
	}

	/**
	 * Send the acknowledgement to the customer.
	 *
	 * @param array<string,string> $data       Withdrawal data, with reference.
	 * @param string               $status_url Customer's status page, or ''.
	 * @return bool|null Whether it was handed to the mail system; null when WooCommerce's mailer is not available.
	 */
	public static function send_receipt( array $data, $status_url ) {
		$email = self::get( 'received' );
		if ( null === $email ) {
			return null;
		}
		$lang  = Shopproof_Shopper_Text::lang_for( $data );
		$lines = array( Shopproof_Withdrawals::received_line( $data, $lang ), Shopproof_Withdrawals::summary( $data, $lang ), Shopproof_Shopper_Text::get( 'Reference', __( 'Reference', 'shopproof' ), $lang ) . ': ' . $data['reference'] );
		$match = Shopproof_Withdrawals::match_line( $data, false, $lang );
		if ( '' !== $match ) {
			$lines[] = $match;
		}
		if ( '' !== $status_url ) {
			/* translators: %s: link to the customer's status page */
			$lines[] = sprintf( Shopproof_Shopper_Text::get( 'Follow your withdrawal (received, return arrived, refund sent): %s', __( 'Follow your withdrawal (received, return arrived, refund sent): %s', 'shopproof' ), $lang ), $status_url );
		}
		$return_line = Shopproof_Returns::customer_email_line( $lang );
		if ( '' !== $return_line ) {
			$lines[] = $return_line;
		}
		return $email->send_for( $data, $lines );
	}

	/**
	 * Send the shop's copy.
	 *
	 * @param array<string,string> $data Withdrawal data, with reference.
	 * @param bool                 $sent Whether the customer's acknowledgement went out.
	 * @return bool|null Whether it was handed to the mail system; null when WooCommerce's mailer is not available.
	 */
	public static function send_shop_copy( array $data, $sent ) {
		$email = self::get( 'new' );
		if ( ! $email instanceof Shopproof_Email_New_Withdrawal ) {
			return null;
		}
		$lines = array( Shopproof_Withdrawals::received_line( $data ), Shopproof_Withdrawals::summary( $data ), __( 'Reference', 'shopproof' ) . ': ' . $data['reference'] );
		$match = Shopproof_Withdrawals::match_line( $data, true );
		if ( '' !== $match ) {
			$lines[] = $match;
		}
		$others = Shopproof_Withdrawals::others_for_order( isset( $data['order_id'] ) ? (string) $data['order_id'] : '', $data['reference'] );
		if ( array() !== $others ) {
			/* translators: %s: references of the earlier withdrawals, such as W-AB12CD34 */
			$lines[] = sprintf( __( 'This order already has a withdrawal: %s. The customer may have sent the form twice; refund the order only once.', 'shopproof' ), implode( ', ', $others ) );
		}
		$excluded = Shopproof_Exclusions::order_line( isset( $data['order_id'] ) ? (int) $data['order_id'] : 0 );
		if ( '' !== $excluded ) {
			$lines[] = $excluded;
		}
		$lines[]               = $sent
			? __( 'The customer has been sent an acknowledgement. See WooCommerce > Withdrawals.', 'shopproof' )
			: __( 'Important: the acknowledgement email to the customer could not be sent. Please send it yourself, or use "Send the acknowledgement again" on the withdrawal under WooCommerce > Withdrawals. The customer should get it without delay.', 'shopproof' );
		$email->receipt_failed = ! $sent;
		return $email->send_for( $data, $lines );
	}

	/**
	 * Tell the customer when the shop moves the withdrawal to "return arrived" or "refund sent".
	 *
	 * @param mixed $post_id Withdrawal record.
	 * @param mixed $state   New state.
	 * @return void
	 */
	public static function status_changed( $post_id, $state ) {
		if ( ! is_string( $state ) || ! in_array( $state, array( 'return_arrived', 'refund_sent' ), true ) || ! is_numeric( $post_id ) ) {
			return;
		}
		$email = self::get( $state );
		if ( null === $email || ! $email->is_enabled() ) {
			return;
		}
		// Each status email goes out once per withdrawal: moving the status back and forward again
		// to correct a mistake must not send the customer the same news twice.
		$sent_key = '_shopproof_status_email_' . $state;
		$already  = get_post_meta( (int) $post_id, $sent_key, true );
		if ( is_string( $already ) && '' !== $already ) {
			return;
		}
		$data = Shopproof_Withdrawals::data( (int) $post_id );
		if ( ! is_email( $data['email'] ) ) {
			return;
		}
		$lang  = Shopproof_Shopper_Text::lang_for( $data );
		$lines = array( Shopproof_Shopper_Text::get( 'Reference', __( 'Reference', 'shopproof' ), $lang ) . ': ' . $data['reference'] );
		if ( '' !== $data['order'] ) {
			$lines[] = Shopproof_Shopper_Text::get( 'Order number', __( 'Order number', 'shopproof' ), $lang ) . ': ' . $data['order'];
		}
		$url = Shopproof_Status::url_for( (int) $post_id );
		if ( '' !== $url ) {
			/* translators: %s: link to the customer's status page */
			$lines[] = sprintf( Shopproof_Shopper_Text::get( 'Follow your withdrawal: %s', __( 'Follow your withdrawal: %s', 'shopproof' ), $lang ), $url );
		}
		if ( $email->send_for( $data, $lines ) ) {
			update_post_meta( (int) $post_id, $sent_key, gmdate( 'Y-m-d\TH:i:s\Z' ) );
		}
	}
}
