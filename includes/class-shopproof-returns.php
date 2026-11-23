<?php
/**
 * Returns tools: a link to the shop's returns portal in the customer's acknowledgement, and a
 * signed webhook that passes each withdrawal on to a URL the shop chooses (decision 0017).
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hands withdrawals over to the shop's returns tool.
 */
class Shopproof_Returns {

	const OPTION       = 'shopproof_returns';
	const CRON_HOOK    = 'shopproof_send_webhook';
	const EVENT        = 'withdrawal.received';
	const TEST_EVENT   = 'withdrawal.test';
	const HEADER_SIG   = 'X-Shopproof-Signature';
	const HEADER_EVENT = 'X-Shopproof-Event';
	const HEADER_ID    = 'X-Shopproof-Delivery';
	const TIMEOUT      = 10;
	const META         = '_shopproof_webhook';

	/**
	 * Seconds to wait before each retry after a failed delivery.
	 */
	const RETRY_DELAYS = array( 300, 3600, 21600 );

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'shopproof_withdrawal_received', array( __CLASS__, 'queue' ), 10, 1 );
		add_action( self::CRON_HOOK, array( __CLASS__, 'deliver' ), 10, 2 );
	}

	/**
	 * Settings, with defaults filled in.
	 *
	 * @return array{portal_url:string,webhook_url:string,webhook_secret:string}
	 */
	public static function settings() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$out    = array(
			'portal_url'     => '',
			'webhook_url'    => '',
			'webhook_secret' => '',
		);
		foreach ( array_keys( $out ) as $key ) {
			if ( isset( $stored[ $key ] ) && is_string( $stored[ $key ] ) ) {
				$out[ $key ] = $stored[ $key ];
			}
		}
		return $out;
	}

	/**
	 * An https URL, or an empty string when the value is not one.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function https_url( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$url  = esc_url_raw( trim( $value ), array( 'https' ) );
		$host = '' === $url ? '' : wp_parse_url( $url, PHP_URL_HOST );
		// Local and private network addresses are refused again at send time by wp_safe_remote_post.
		if ( 0 !== strpos( $url, 'https://' ) || ! is_string( $host ) || false === strpos( $host, '.' ) ) {
			return '';
		}
		return $url;
	}

	/**
	 * Save settings. Returns false when a URL was given but is not a valid https address.
	 *
	 * @param array<string,mixed> $values New values: portal_url, webhook_url, new_secret.
	 * @return bool
	 */
	public static function save( array $values ) {
		$current = self::settings();
		$valid   = true;
		foreach ( array( 'portal_url', 'webhook_url' ) as $key ) {
			if ( ! array_key_exists( $key, $values ) ) {
				continue;
			}
			$raw = is_string( $values[ $key ] ) ? trim( $values[ $key ] ) : '';
			$url = self::https_url( $raw );
			if ( '' !== $raw && '' === $url ) {
				$valid = false;
				continue;
			}
			$current[ $key ] = $url;
		}
		if ( '' !== $current['webhook_url'] && ( '' === $current['webhook_secret'] || ! empty( $values['new_secret'] ) ) ) {
			$current['webhook_secret'] = self::new_secret();
		}
		update_option( self::OPTION, $current, false );
		return $valid;
	}

	/**
	 * A random signing secret.
	 *
	 * @return string
	 */
	private static function new_secret() {
		return 'whsec_' . bin2hex( random_bytes( 24 ) );
	}

	/**
	 * The line for the customer's acknowledgement email, or an empty string without a portal.
	 *
	 * @param string $lang Customer's language (Shopproof_Shopper_Text), '' for the site's.
	 * @return string
	 */
	public static function customer_email_line( $lang = '' ) {
		$url = self::settings()['portal_url'];
		if ( '' === $url ) {
			return '';
		}
		/* translators: %s: link to the shop's returns portal */
		return sprintf( Shopproof_Shopper_Text::get( 'To send the items back, start your return here: %s', __( 'To send the items back, start your return here: %s', 'shopproof' ), $lang ), $url );
	}

	/**
	 * Queue the webhook for a new withdrawal, so the customer does not wait for the returns tool.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return void
	 */
	public static function queue( $post_id ) {
		if ( '' === self::settings()['webhook_url'] ) {
			return;
		}
		update_post_meta( $post_id, self::META . '_status', 'queued' );
		wp_schedule_single_event( time(), self::CRON_HOOK, array( (int) $post_id, 1 ) );
	}

	/**
	 * The JSON body for a withdrawal.
	 *
	 * @param array<string,string> $data  Stored withdrawal data, with its reference.
	 * @param string               $event Event name.
	 * @return array<string,mixed>
	 */
	public static function payload( array $data, $event = self::EVENT ) {
		$items   = $data['items'];
		$payload = array(
			'event'          => $event,
			'version'        => 1,
			'reference'      => $data['reference'],
			'received_at'    => $data['received_at'],
			'customer'       => array(
				'name'  => $data['name'],
				'email' => $data['email'],
			),
			'order'          => array(
				'number'      => $data['order'],
				'id'          => $data['order_id'],
				'date'        => $data['order_date'],
				'items'       => $items,
				'whole_order' => '' === $items,
			),
			'country'        => $data['country'],
			'language'       => $data['lang'],
			'shop'           => array(
				'name' => wp_specialchars_decode( Shopproof_Settings::text_option( 'blogname' ), ENT_QUOTES ),
				'url'  => home_url( '/' ),
			),
			'platform'       => 'woocommerce',
			'plugin_version' => defined( 'SHOPPROOF_VERSION' ) ? SHOPPROOF_VERSION : '',
		);
		// The extra information field, when the shop shows it and the customer filled it in.
		if ( isset( $data['details'] ) && '' !== $data['details'] ) {
			$payload['details'] = $data['details'];
		}
		return $payload;
	}

	/**
	 * Signature header value: t=<unix time>,v1=<hex HMAC-SHA256 of "<t>.<body>">.
	 *
	 * @param string $body      Raw JSON body.
	 * @param string $secret    Signing secret.
	 * @param int    $timestamp Unix time.
	 * @return string
	 */
	public static function signature( $body, $secret, $timestamp ) {
		return 't=' . $timestamp . ',v1=' . hash_hmac( 'sha256', $timestamp . '.' . $body, $secret );
	}

	/**
	 * Post a payload to the configured URL.
	 *
	 * @param array<string,mixed> $payload Body.
	 * @return array{ok:bool,code:int,error:string}
	 */
	public static function send( array $payload ) {
		$settings = self::settings();
		if ( '' === $settings['webhook_url'] ) {
			return array(
				'ok'    => false,
				'code'  => 0,
				'error' => 'no_url',
			);
		}
		$body = (string) wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$now  = time();
		// wp_safe_remote_post refuses local and private network addresses.
		$response = wp_safe_remote_post(
			$settings['webhook_url'],
			array(
				'timeout'     => self::TIMEOUT,
				'redirection' => 0,
				'user-agent'  => 'Shopproof/' . ( defined( 'SHOPPROOF_VERSION' ) ? SHOPPROOF_VERSION : '0' ) . '; ' . home_url( '/' ),
				'headers'     => array(
					'Content-Type'     => 'application/json; charset=utf-8',
					self::HEADER_EVENT => is_string( $payload['event'] ) ? $payload['event'] : self::EVENT,
					self::HEADER_ID    => is_string( $payload['reference'] ) ? $payload['reference'] : '',
					self::HEADER_SIG   => self::signature( $body, $settings['webhook_secret'], $now ),
				),
				'body'        => $body,
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'    => false,
				'code'  => 0,
				'error' => $response->get_error_message(),
			);
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		return array(
			'ok'    => $code >= 200 && $code < 300,
			'code'  => $code,
			'error' => '',
		);
	}

	/**
	 * Deliver the webhook for a withdrawal, and retry later when the returns tool does not accept it.
	 *
	 * @param int $post_id Withdrawal record.
	 * @param int $attempt Attempt number, from 1.
	 * @return void
	 */
	public static function deliver( $post_id, $attempt = 1 ) {
		$post_id = (int) $post_id;
		$attempt = max( 1, (int) $attempt );
		if ( get_post_type( $post_id ) !== Shopproof_Withdrawals::POST_TYPE || '' === self::settings()['webhook_url'] ) {
			return;
		}
		$data   = Shopproof_Withdrawals::data( $post_id );
		$result = self::send( self::payload( $data ) );

		update_post_meta( $post_id, self::META . '_attempts', (string) $attempt );
		update_post_meta( $post_id, self::META . '_code', (string) $result['code'] );
		update_post_meta( $post_id, self::META . '_at', gmdate( 'c' ) );
		if ( $result['ok'] ) {
			update_post_meta( $post_id, self::META . '_status', 'sent' );
			return;
		}
		if ( $attempt <= count( self::RETRY_DELAYS ) ) {
			update_post_meta( $post_id, self::META . '_status', 'retrying' );
			wp_schedule_single_event( time() + self::RETRY_DELAYS[ $attempt - 1 ], self::CRON_HOOK, array( $post_id, $attempt + 1 ) );
			return;
		}
		update_post_meta( $post_id, self::META . '_status', 'failed' );
		$receipt = get_post_meta( $post_id, Shopproof_Withdrawals::META_RECEIPT, true );
		self::notify_failure( $data['reference'], $result, is_string( $receipt ) ? $receipt : '' );
	}

	/**
	 * Tell the shop once that a withdrawal did not reach its returns tool.
	 *
	 * The email says the customer has their acknowledgement only when the receipt was sent.
	 *
	 * @param string                               $reference Withdrawal reference.
	 * @param array{ok:bool,code:int,error:string} $result    Last result.
	 * @param string                               $receipt   Receipt state: 'yes', 'no' or '' (not known).
	 * @return void
	 */
	private static function notify_failure( $reference, array $result, $receipt = '' ) {
		$shop_mail = Shopproof_Settings::contact_email();
		if ( ! is_email( $shop_mail ) ) {
			return;
		}
		$reason = $result['code'] > 0
			/* translators: %d: HTTP status code */
			? sprintf( __( 'Your returns tool answered with status %d.', 'shopproof' ), $result['code'] )
			: __( 'Your returns tool could not be reached.', 'shopproof' );
		wp_mail(
			$shop_mail,
			/* translators: %s: withdrawal reference */
			sprintf( __( 'Withdrawal %s did not reach your returns tool', 'shopproof' ), $reference ),
			sprintf(
				/* translators: 1: withdrawal reference, 2: reason, 3: what happened to the withdrawal and what to do */
				__( "Shopproof tried four times to send withdrawal %1\$s to your returns tool and gave up. %2\$s\n\n%3\$s", 'shopproof' ),
				$reference,
				$reason,
				self::failure_next_steps( $receipt )
			)
		);
	}

	/**
	 * What the give-up email says about the withdrawal and the next steps.
	 *
	 * @param string $receipt Receipt state: 'yes', 'no' or '' (not known).
	 * @return string
	 */
	private static function failure_next_steps( $receipt ) {
		if ( 'no' === $receipt ) {
			return __( 'The withdrawal itself is saved, but the acknowledgement email to the customer could not be sent either. Please send the customer an acknowledgement yourself, create the return by hand, and check the webhook address under WooCommerce > Shopproof > Returns.', 'shopproof' );
		}
		if ( 'yes' === $receipt ) {
			return __( 'The withdrawal itself is saved and the customer has their acknowledgement. Please create the return by hand, and check the webhook address under WooCommerce > Shopproof > Returns.', 'shopproof' );
		}
		return __( 'The withdrawal itself is saved. Please create the return by hand, and check the webhook address under WooCommerce > Shopproof > Returns.', 'shopproof' );
	}

	/**
	 * Send a test withdrawal with made-up data.
	 *
	 * @return array{ok:bool,code:int,error:string}
	 */
	public static function send_test() {
		$data = array(
			'reference'   => 'W-TEST0000',
			'received_at' => gmdate( 'c' ),
			'name'        => 'Test Customer',
			'email'       => 'customer@example.com',
			'order'       => '1001',
			'order_id'    => '',
			'order_date'  => gmdate( 'Y-m-d' ),
			'items'       => 'Test item',
			'country'     => Shopproof_Settings::all()['country'],
			'lang'        => 'en',
		);
		return self::send( self::payload( $data, self::TEST_EVENT ) );
	}

	/**
	 * Delivery state for the withdrawal screen, or an empty string when no webhook was tried.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return string
	 */
	public static function status_text( $post_id ) {
		$status = get_post_meta( $post_id, self::META . '_status', true );
		$code   = get_post_meta( $post_id, self::META . '_code', true );
		$at     = get_post_meta( $post_id, self::META . '_at', true );
		$code   = is_string( $code ) ? $code : '';
		$at     = is_string( $at ) ? $at : '';
		switch ( $status ) {
			case 'queued':
				return __( 'Returns tool: waiting to send.', 'shopproof' );
			case 'sent':
				/* translators: 1: date and time in UTC, 2: HTTP status code */
				return sprintf( __( 'Returns tool: sent %1$s (UTC), status %2$s.', 'shopproof' ), $at, $code );
			case 'retrying':
				/* translators: 1: date and time in UTC, 2: HTTP status code, 0 when not reached */
				return sprintf( __( 'Returns tool: not accepted on %1$s (UTC), status %2$s. Shopproof will try again.', 'shopproof' ), $at, $code );
			case 'failed':
				/* translators: 1: date and time in UTC, 2: HTTP status code, 0 when not reached */
				return sprintf( __( 'Returns tool: gave up on %1$s (UTC), status %2$s. Please create the return by hand.', 'shopproof' ), $at, $code );
			default:
				return '';
		}
	}
}
