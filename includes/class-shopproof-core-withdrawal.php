<?php
/**
 * Working alongside WooCommerce's own withdrawal form ("Order withdrawal", WooCommerce 11.1 and
 * later, WooCommerce > Settings > Advanced > Features). When the shop turns it on, Shopproof adds
 * no second form: its links lead to WooCommerce's page, and every request sent there becomes a
 * Shopproof withdrawal with order matching, the deadline clock, the status page, the status
 * emails and the proof log.
 *
 * WooCommerce's form has no hooks of its own, so Shopproof listens to standard WooCommerce hooks
 * only: the acknowledgement email's additional content, woocommerce_email_sent and the form
 * template's before and after hooks. Nothing on WooCommerce's form is changed or covered.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce's own withdrawal form.
 */
class Shopproof_Core_Withdrawal {

	/**
	 * WooCommerce's feature id and names, from WooCommerce 11.1 to 11.3.
	 */
	const FEATURE         = 'order_withdrawal';
	const CONTROLLER      = 'Automattic\\WooCommerce\\Internal\\OrderWithdrawal\\OrderWithdrawalController';
	const ENDPOINT_KEY    = 'order-withdrawal';
	const ENDPOINT_OPTION = 'woocommerce_myaccount_order_withdrawal_endpoint';
	const ENDPOINT_SLUG   = 'withdraw-order';
	const TEMPLATE        = 'myaccount/form-order-withdrawal.php';
	const CUSTOMER_EMAIL  = 'customer_order_withdrawal_requested';
	const SHOP_EMAIL      = 'order_withdrawal_requested';
	const NONCE_FIELD     = 'woocommerce-order-withdrawal-nonce';
	const NONCE_ACTION    = 'woocommerce_order_withdrawal';
	const ACTION_FIELD    = 'order_withdrawal_action';
	const TYPE_SPECIFIC   = 'specific_items_only';

	/**
	 * WooCommerce's flag that blocks a second request for the same order.
	 */
	const CORE_FLAG = '_order_withdrawal_requested';

	/**
	 * Where a Shopproof record came from: 'woocommerce' for WooCommerce's form.
	 */
	const META_SOURCE = '_shopproof_source';
	const SOURCE      = 'woocommerce';

	/**
	 * Which form customers use while WooCommerce's is on: WooCommerce's (the default, since the
	 * shop turned it on) or Shopproof's.
	 */
	const FORMS = array( 'woocommerce', 'shopproof' );

	/**
	 * The record made in this request, so the emails and the confirmation screen share it.
	 *
	 * @var int
	 */
	private static $current = 0;

	/**
	 * Whether WooCommerce's customer email was handed to the mail system in this request.
	 *
	 * @var bool|null
	 */
	private static $receipt = null;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_email_additional_content_' . self::CUSTOMER_EMAIL, array( __CLASS__, 'customer_email_lines' ), 20, 3 );
		add_action( 'woocommerce_email_sent', array( __CLASS__, 'email_sent' ), 10, 3 );
		add_action( 'woocommerce_before_template_part', array( __CLASS__, 'before_form' ), 10, 4 );
		add_action( 'woocommerce_after_template_part', array( __CLASS__, 'after_form' ), 10, 4 );
		add_filter( 'wc_get_template', array( __CLASS__, 'status_template' ), 10, 2 );
	}

	/**
	 * Whether WooCommerce's own withdrawal form is turned on in this shop.
	 *
	 * @return bool
	 */
	public static function available() {
		if ( ! class_exists( self::CONTROLLER ) || ! class_exists( 'Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			return false;
		}
		/**
		 * Whether WooCommerce's own withdrawal form is on. For tests and for shops that rename it.
		 *
		 * @param bool $on WooCommerce's answer.
		 */
		return (bool) apply_filters( 'shopproof_core_withdrawal_available', Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled( self::FEATURE ) );
	}

	/**
	 * Whether customers use WooCommerce's form: it is on and the shop did not pick Shopproof's.
	 *
	 * @return bool
	 */
	public static function in_use() {
		return self::available() && 'woocommerce' === Shopproof_Settings::all()['withdrawal_form'];
	}

	/**
	 * The address of WooCommerce's withdrawal page, or '' when there is no account page.
	 *
	 * @return string
	 */
	public static function url() {
		if ( ! function_exists( 'wc_get_page_permalink' ) || ! function_exists( 'wc_get_endpoint_url' ) ) {
			return '';
		}
		$account = wc_get_page_permalink( 'myaccount' );
		if ( ! is_string( $account ) || '' === $account || ! wc_get_page_id( 'myaccount' ) || 0 >= wc_get_page_id( 'myaccount' ) ) {
			return '';
		}
		$slug     = get_option( self::ENDPOINT_OPTION, self::ENDPOINT_SLUG );
		$slug     = is_string( $slug ) && '' !== trim( $slug ) ? trim( $slug ) : self::ENDPOINT_SLUG;
		$vars     = function_exists( 'WC' ) && WC()->query ? WC()->query->get_query_vars() : array();
		$endpoint = ! empty( $vars[ self::ENDPOINT_KEY ] ) ? self::ENDPOINT_KEY : $slug;
		return (string) wc_get_endpoint_url( $endpoint, '', $account );
	}

	/**
	 * Whether this request is a confirmed submission of WooCommerce's form (the customer pressed
	 * "Confirm withdrawal" and the form's nonce is valid). Email previews and other emails never
	 * make records.
	 *
	 * @return bool
	 */
	private static function confirming() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- the nonce is checked here.
		if ( ! isset( $_POST[ self::NONCE_FIELD ], $_POST[ self::ACTION_FIELD ] ) || ! is_string( $_POST[ self::NONCE_FIELD ] ) ) {
			return false;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) );
		return 'confirm' === $_POST[ self::ACTION_FIELD ] && false !== wp_verify_nonce( $nonce, self::NONCE_ACTION );
		// phpcs:enable
	}

	/**
	 * WooCommerce's form fields as a Shopproof withdrawal.
	 *
	 * @param array<mixed> $form         Form data with WooCommerce's keys.
	 * @param int          $submitted_at Unix time of the submission.
	 * @return array<string,string>|null Null when the form data is not usable.
	 */
	public static function to_data( array $form, $submitted_at ) {
		$text  = static function ( string $key, int $max ) use ( $form ) {
			$value = isset( $form[ $key ] ) && is_scalar( $form[ $key ] ) ? trim( (string) $form[ $key ] ) : '';
			return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
		};
		$email = sanitize_email( $text( 'email', 200 ) );
		$name  = trim( $text( 'first_name', 100 ) . ' ' . $text( 'last_name', 100 ) );
		if ( '' === $name || ! is_email( $email ) ) {
			return null;
		}
		$details  = sanitize_textarea_field( $text( 'additional_details', 2000 ) );
		$specific = self::TYPE_SPECIFIC === $text( 'withdrawal_type', 40 );
		$locale   = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		return array(
			'name'        => sanitize_text_field( $name ),
			'email'       => $email,
			'order'       => sanitize_text_field( $text( 'order_number', 100 ) ),
			'order_date'  => '',
			// WooCommerce asks for the items in the details field when only some are withdrawn.
			'items'       => $specific ? $details : '',
			'details'     => $specific ? '' : $details,
			'country'     => Shopproof_Settings::all()['country'],
			'lang'        => str_replace( '_', '-', $locale ),
			'received_at' => gmdate( 'c', $submitted_at > 0 ? $submitted_at : time() ),
		);
	}

	/**
	 * Make the Shopproof record for the request being confirmed, once per request.
	 *
	 * @param array<mixed>  $form         WooCommerce's form data.
	 * @param int           $submitted_at Unix time of the submission.
	 * @param WC_Order|null $matched      The order WooCommerce matched, if any.
	 * @return int Record, or 0.
	 */
	public static function record( array $form, $submitted_at, $matched = null ) {
		if ( self::$current > 0 ) {
			return self::$current;
		}
		$data = self::to_data( $form, $submitted_at );
		if ( null === $data ) {
			return 0;
		}
		if ( $matched instanceof WC_Order ) {
			list( $order, $match ) = array( $matched, 'number' );
		} else {
			list( $order, $match ) = Shopproof_Withdrawals::match_order( $data['order'], $data['email'], null );
		}
		$data['order_match'] = $match;
		$data['order_id']    = $order instanceof WC_Order ? (string) $order->get_id() : '';
		if ( $order instanceof WC_Order ) {
			if ( '' === $data['order'] ) {
				$data['order'] = (string) $order->get_order_number();
			}
			$country = $order->get_billing_country();
			if ( is_string( $country ) && 2 === strlen( $country ) ) {
				$data['country'] = strtoupper( $country );
			}
		}

		$reference = 'W-' . strtoupper( wp_generate_password( 8, false, false ) );
		$meta      = array();
		foreach ( $data + array( 'reference' => $reference ) as $key => $value ) {
			$meta[ Shopproof_Withdrawals::META_PREFIX . $key ] = $value;
		}
		$meta[ self::META_SOURCE ] = self::SOURCE;
		$post_id                   = wp_insert_post(
			array(
				'post_type'   => Shopproof_Withdrawals::POST_TYPE,
				'post_status' => 'private',
				'post_title'  => '' === $data['order']
					/* translators: %s: withdrawal reference */
					? sprintf( __( '%s: no order number', 'shopproof' ), $reference )
					/* translators: 1: withdrawal reference, 2: order number as the customer typed it */
					: sprintf( __( '%1$s: order %2$s', 'shopproof' ), $reference, $data['order'] ),
				'meta_input'  => $meta,
			),
			true
		);
		if ( is_wp_error( $post_id ) || 0 >= (int) $post_id ) {
			return 0;
		}
		$post_id = (int) $post_id;
		update_post_meta( $post_id, Shopproof_Withdrawal_Clock::PERIOD, Shopproof_Settings::all()['withdrawal_days'] );
		Shopproof_Status::start( $post_id, $reference, $data['received_at'] );
		self::$current = $post_id;
		return $post_id;
	}

	/**
	 * The customer's acknowledgement from WooCommerce: make the record before it goes out, and add
	 * the status link, the return instructions and the opt-in credit line under WooCommerce's own
	 * text.
	 *
	 * @param mixed $content Additional content.
	 * @param mixed $item    The email's object.
	 * @param mixed $email   The email.
	 * @return mixed
	 */
	public static function customer_email_lines( $content, $item = null, $email = null ) {
		if ( ! self::confirming() || ! is_object( $email ) || ! isset( $email->withdrawal_data ) || ! is_array( $email->withdrawal_data ) ) {
			return $content;
		}
		$submitted = isset( $email->submitted_at ) && is_int( $email->submitted_at ) ? $email->submitted_at : time();
		$id        = self::record( $email->withdrawal_data, $submitted );
		if ( 0 === $id ) {
			return $content;
		}
		$lines = array();
		$ref   = get_post_meta( $id, Shopproof_Withdrawals::META_PREFIX . 'reference', true );
		if ( is_string( $ref ) && '' !== $ref ) {
			/* translators: %s: withdrawal reference */
			$lines[] = sprintf( __( 'Your withdrawal reference: %s', 'shopproof' ), $ref );
		}
		$status = Shopproof_Status::url_for( $id );
		if ( '' !== $status ) {
			/* translators: %s: link to the customer's status page */
			$lines[] = sprintf( __( 'Follow your withdrawal (received, return arrived, refund sent): %s', 'shopproof' ), $status );
		}
		$return = Shopproof_Returns::customer_email_line();
		if ( '' !== $return ) {
			$lines[] = $return;
		}
		// The opt-in credit line, last.
		$credit = Shopproof_Credit_Line::plain();
		if ( '' !== $credit ) {
			$lines[] = $credit;
		}
		$content = is_string( $content ) ? $content : '';
		return trim( $content . "\n\n" . implode( "\n\n", $lines ) );
	}

	/**
	 * After each of WooCommerce's two withdrawal emails: note whether the customer's went out,
	 * and make the record from the shop's email when the customer's is turned off.
	 *
	 * @param mixed $sent  Whether the mail system took it.
	 * @param mixed $id    Email id.
	 * @param mixed $email The email.
	 * @return void
	 */
	public static function email_sent( $sent, $id, $email ) {
		if ( ! is_string( $id ) || ! in_array( $id, array( self::CUSTOMER_EMAIL, self::SHOP_EMAIL ), true ) || ! self::confirming() ) {
			return;
		}
		if ( self::CUSTOMER_EMAIL === $id ) {
			self::$receipt = (bool) $sent;
			return;
		}
		if ( ! $sent || ! is_object( $email ) || ! isset( $email->withdrawal_data ) || ! is_array( $email->withdrawal_data ) ) {
			return;
		}
		$matched   = isset( $email->matched_order ) && $email->matched_order instanceof WC_Order ? $email->matched_order : null;
		$submitted = isset( $email->submitted_at ) && is_int( $email->submitted_at ) ? $email->submitted_at : time();
		$record    = self::record( $email->withdrawal_data, $submitted, $matched );
		// WooCommerce matched an order Shopproof did not find: WooCommerce's match counts.
		if ( $record > 0 && $matched ) {
			$stored = get_post_meta( $record, Shopproof_Withdrawals::META_PREFIX . 'order_id', true );
			if ( '' === $stored ) {
				update_post_meta( $record, Shopproof_Withdrawals::META_PREFIX . 'order_id', (string) $matched->get_id() );
				update_post_meta( $record, Shopproof_Withdrawals::META_PREFIX . 'order_match', 'number' );
			}
		}
	}

	/**
	 * Before WooCommerce's form is shown, after it handled the request: finish the record of a
	 * confirmed withdrawal, or drop it when WooCommerce refused the request (for example when an
	 * email could not be sent and the customer is asked to try again).
	 *
	 * @param mixed $template_name Template.
	 * @param mixed $template_path Template path.
	 * @param mixed $located       File.
	 * @param mixed $args          Template arguments.
	 * @return void
	 */
	public static function before_form( $template_name, $template_path = '', $located = '', $args = array() ) {
		if ( self::TEMPLATE !== $template_name ) {
			return;
		}
		$args   = is_array( $args ) ? $args : array();
		$screen = isset( $args['screen'] ) && is_string( $args['screen'] ) ? $args['screen'] : '';
		if ( 'form' === $screen ) {
			self::enqueue();
		}
		if ( ! self::confirming() ) {
			return;
		}
		if ( 'confirmation' !== $screen ) {
			if ( self::$current > 0 ) {
				wp_delete_post( self::$current, true );
				self::$current = 0;
			}
			return;
		}
		$form = isset( $args['data'] ) && is_array( $args['data'] ) ? $args['data'] : array();
		$id   = self::record( $form, time() );
		if ( 0 === $id || '' !== get_post_meta( $id, Shopproof_Withdrawals::META_RECEIPT, true ) ) {
			return;
		}
		self::finish( $id, $form );
	}

	/**
	 * Handle of the script that adds one-tap filling and the item picker to WooCommerce's form.
	 */
	const SCRIPT = 'shopproof-core-withdrawal';

	/**
	 * Load the helper script for WooCommerce's form: one-tap filling from the signed order email
	 * link, and the item picker for "Specific items only". The form works without it.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$src = plugins_url( 'assets/js/shopproof-core-withdrawal.js', SHOPPROOF_FILE );
		if ( '' === $src || wp_script_is( self::SCRIPT, 'enqueued' ) ) {
			return;
		}
		wp_register_script(
			self::SCRIPT,
			$src,
			array(),
			SHOPPROOF_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		$config = array(
			'prefillUrl' => rest_url( Shopproof_Withdrawals::REST_NAMESPACE . Shopproof_Order_Link::PREFILL_ROUTE ),
			'itemsUrl'   => Shopproof_Items::url(),
			'paramOrder' => Shopproof_Order_Link::PARAM_ORDER,
			'paramKey'   => Shopproof_Order_Link::PARAM_KEY,
			'text'       => array(
				'legend'    => __( 'Which items do you want to withdraw from?', 'shopproof' ),
				'quantity'  => __( 'Quantity', 'shopproof' ),
				'excluded'  => __( 'Cannot be withdrawn', 'shopproof' ),
				'needOrder' => __( 'Enter your email address and order number above to choose items.', 'shopproof' ),
				'loading'   => __( 'Loading your items...', 'shopproof' ),
				'notFound'  => __( 'We could not list the items of this order. Please name them in the field below.', 'shopproof' ),
			),
		);
		wp_add_inline_script( self::SCRIPT, 'window.shopproofCoreWithdrawal = ' . wp_json_encode( $config ) . ';', 'before' );
		wp_enqueue_script( self::SCRIPT );
		wp_register_style( self::SCRIPT, false, array(), SHOPPROOF_VERSION );
		wp_add_inline_style( self::SCRIPT, '.shopproof-core-picker{margin:0 0 1em;padding:0;border:0}.shopproof-core-picker legend{font-weight:600;margin-bottom:.5em}.shopproof-core-picker__item{display:flex;flex-wrap:wrap;align-items:center;gap:.5em .75em;margin:.5em 0}.shopproof-core-picker__item label{display:inline-flex;align-items:center;gap:.5em}.shopproof-core-picker__item img{width:48px;height:48px;object-fit:cover}.shopproof-core-picker__item input[type=checkbox]{width:24px;height:24px;margin:0}.shopproof-core-picker__item select{min-height:24px}' );
		wp_enqueue_style( self::SCRIPT );
	}

	/**
	 * Receipt state, order note and the hook other features listen to (proof log, Pro).
	 *
	 * @param int          $id   Record.
	 * @param array<mixed> $form WooCommerce's form data.
	 * @return void
	 */
	private static function finish( $id, array $form ) {
		update_post_meta( $id, Shopproof_Withdrawals::META_RECEIPT, true === self::$receipt ? 'yes' : 'no' );
		$data  = Shopproof_Withdrawals::data( $id );
		$order = '' !== $data['order_id'] && function_exists( 'wc_get_order' ) ? wc_get_order( (int) $data['order_id'] ) : null;
		if ( $order instanceof WC_Order ) {
			$order->add_order_note(
				/* translators: %s: withdrawal reference */
				sprintf( __( 'Shopproof recorded this withdrawal from WooCommerce\'s withdrawal form (reference %s). Deadline and status: WooCommerce > Withdrawals.', 'shopproof' ), $data['reference'] )
			);
			// A partial withdrawal leaves the other items open, so the customer can still withdraw
			// from those later. WooCommerce would refuse a second request for the order.
			$type = isset( $form['withdrawal_type'] ) && is_string( $form['withdrawal_type'] ) ? $form['withdrawal_type'] : '';
			if ( self::TYPE_SPECIFIC === $type && 'yes' === $order->get_meta( self::CORE_FLAG, true, 'edit' ) ) {
				$order->delete_meta_data( self::CORE_FLAG );
				$order->save_meta_data();
			}
		}
		/** This action is documented in includes/class-shopproof-withdrawals.php */
		do_action( 'shopproof_withdrawal_received', $id, $data );
	}

	/**
	 * After WooCommerce's confirmation: the link to the status page, so the customer can follow
	 * the withdrawal without waiting for the email.
	 *
	 * @param mixed $template_name Template.
	 * @param mixed $template_path Template path.
	 * @param mixed $located       File.
	 * @param mixed $args          Template arguments.
	 * @return void
	 */
	public static function after_form( $template_name, $template_path = '', $located = '', $args = array() ) {
		if ( self::TEMPLATE !== $template_name || 0 === self::$current || ! is_array( $args ) || ! isset( $args['screen'] ) || 'confirmation' !== $args['screen'] ) {
			return;
		}
		$url = Shopproof_Status::url_for( self::$current );
		if ( '' === $url ) {
			return;
		}
		$ref = get_post_meta( self::$current, Shopproof_Withdrawals::META_PREFIX . 'reference', true );
		printf(
			'<p class="shopproof-core-status">%1$s <a href="%2$s">%3$s</a></p>',
			/* translators: %s: withdrawal reference */
			esc_html( sprintf( __( 'Your reference is %s.', 'shopproof' ), is_string( $ref ) ? $ref : '' ) ),
			esc_url( $url ),
			esc_html__( 'Follow your withdrawal', 'shopproof' )
		);
	}

	/**
	 * A status link from the acknowledgement opens on WooCommerce's withdrawal page: show the
	 * status there instead of a new, empty form.
	 *
	 * @param mixed $located       File WooCommerce found.
	 * @param mixed $template_name Template.
	 * @return mixed
	 */
	public static function status_template( $located, $template_name = '' ) {
		if ( self::TEMPLATE !== $template_name || self::confirming() || null === Shopproof_Status::shortcode_html() ) {
			return $located;
		}
		return SHOPPROOF_DIR . 'templates/core-withdrawal-status.php';
	}

	/**
	 * Clear the state kept for one request (tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$current = 0;
		self::$receipt = null;
	}

	/**
	 * Whether WooCommerce's acknowledgement email to the customer is turned off, which leaves
	 * customers without the confirmation the law asks for.
	 *
	 * @return bool
	 */
	public static function receipt_off() {
		if ( ! self::available() || ! function_exists( 'WC' ) ) {
			return false;
		}
		$emails = WC()->mailer()->get_emails();
		$email  = isset( $emails['WC_Email_Customer_Order_Withdrawal_Requested'] ) ? $emails['WC_Email_Customer_Order_Withdrawal_Requested'] : null;
		return $email instanceof WC_Email && ! $email->is_enabled();
	}
}
