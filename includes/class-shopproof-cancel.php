<?php
/**
 * Cancel button for contracts that run over time (subscriptions, memberships): rules DE-WD-04
 * (§ 312k BGB, "Verträge hier kündigen" and "jetzt kündigen") and FR-WD-03 (résiliation en
 * trois clics, Code de la consommation L. 215-1-1 and D. 215-1 to D. 215-3).
 *
 * When the shop turns it on: a page with a two-step form (details, then a summary with the final
 * button), linked in the footer next to the withdrawal link and on the account page; a record
 * of each cancellation under WooCommerce > Cancellations with "Mark as done"; a confirmation
 * email to the customer straight away (content, date and time of receipt, end date) and a copy
 * to the shop. The same texts, record fields and steps as the Shopify app and the Shopware
 * plugin (assets/notes/cancel-button.json). Technical help, not legal advice.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cancel button, form, records and emails.
 */
class Shopproof_Cancel {

	const OPTION          = 'shopproof_cancel';
	const POST_TYPE       = 'shopproof_cancel';
	const SHORTCODE       = 'shopproof_cancel_form';
	const META            = '_shopproof_cancel_';
	const RATE_LIMIT      = 5;
	const SITE_LIMIT      = 100;
	const SITE_COUNTER    = 'shopproof_cancel_hour';
	const DONE_ACTION     = 'shopproof_cancel_done';
	const SETTINGS_ACTION = 'shopproof_cancel_settings';
	const STEP            = 'shopproof_cancel_step';
	const HONEYPOT        = 'website';
	const LIMITS          = array(
		'name'     => 200,
		'email'    => 200,
		'contract' => 200,
		'reason'   => 2000,
	);

	/**
	 * Record fields kept as post meta, the same names as on the other platforms.
	 */
	const FIELDS = array( 'receivedAt', 'reference', 'name', 'email', 'contract', 'cancelType', 'reason', 'endMode', 'endDate', 'lang', 'receiptSent', 'shopCopySent', 'doneAt' );

	/**
	 * Texts per language.
	 *
	 * @var array<string,array<string,string>>|null
	 */
	private static $texts = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'account_link' ), 11 );
		add_action( 'admin_post_' . self::DONE_ACTION, array( __CLASS__, 'handle_done' ) );
		add_action( 'admin_post_' . self::SETTINGS_ACTION, array( __CLASS__, 'handle_settings' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	/**
	 * The shop's choice: on or off, and the page with the form.
	 *
	 * @return array{on:bool,page:int}
	 */
	public static function settings() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array(
			'on'   => ! empty( $stored['on'] ),
			'page' => isset( $stored['page'] ) && is_numeric( $stored['page'] ) ? max( 0, (int) $stored['page'] ) : 0,
		);
	}

	/**
	 * Address of the cancel page, '' when the button is off or the page is not published.
	 *
	 * @return string
	 */
	public static function url() {
		$settings = self::settings();
		if ( ! $settings['on'] || 0 === $settings['page'] || 'publish' !== get_post_status( $settings['page'] ) ) {
			return '';
		}
		$url = get_permalink( $settings['page'] );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * What stops the cancel button from working while it is on: 'no_page' when the page is
	 * missing or not published, 'no_form' when the page has no cancel form, else ''.
	 *
	 * @return string
	 */
	public static function page_problem() {
		$settings = self::settings();
		if ( ! $settings['on'] ) {
			return '';
		}
		if ( '' === self::url() ) {
			return 'no_page';
		}
		$post  = get_post( $settings['page'] );
		$found = $post instanceof WP_Post && has_shortcode( $post->post_content, self::SHORTCODE );
		/**
		 * Whether the cancel page holds the form, for themes and builders that place the
		 * shortcode outside the page content.
		 *
		 * @param bool $found   Whether the form was found.
		 * @param int  $page_id Page.
		 */
		$found = (bool) apply_filters( 'shopproof_cancel_page_has_form', $found, $settings['page'] );
		return $found ? '' : 'no_form';
	}

	/**
	 * All texts, by language.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function texts() {
		if ( null === self::$texts ) {
			self::$texts = array();
			$decoded     = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/cancel-button.json', array( 'associative' => true ) );
			foreach ( is_array( $decoded ) ? $decoded : array() as $lang => $table ) {
				if ( ! is_string( $lang ) || ! is_array( $table ) ) {
					continue;
				}
				foreach ( $table as $key => $text ) {
					if ( is_string( $key ) && is_string( $text ) ) {
						self::$texts[ $lang ][ $key ] = $text;
					}
				}
			}
		}
		return self::$texts;
	}

	/**
	 * The language for the page: the site language when there are texts for it, else English.
	 *
	 * @return string
	 */
	public static function lang() {
		$lang = strtolower( substr( determine_locale(), 0, 2 ) );
		return isset( self::texts()[ $lang ] ) ? $lang : 'en';
	}

	/**
	 * One text with its placeholders filled in.
	 *
	 * @param string               $key    Text key.
	 * @param string               $lang   Language.
	 * @param array<string,string> $values Placeholder values, without braces.
	 * @return string
	 */
	public static function text( $key, $lang, array $values = array() ) {
		$texts = self::texts();
		$text  = $texts[ $lang ][ $key ] ?? $texts['en'][ $key ] ?? '';
		foreach ( $values as $name => $value ) {
			$text = str_replace( '{' . $name . '}', $value, $text );
		}
		return $text;
	}

	/**
	 * The link, or '' when the button is off.
	 *
	 * @return string
	 */
	public static function link_html() {
		$url = self::url();
		if ( '' === $url ) {
			return '';
		}
		return sprintf( '<a class="shopproof-cancel-link" href="%1$s">%2$s</a>', esc_url( $url ), esc_html( self::text( 'link', self::lang() ) ) );
	}

	/**
	 * The link on the account dashboard, below the withdrawal link.
	 *
	 * @return void
	 */
	public static function account_link() {
		$link = self::link_html();
		if ( '' !== $link ) {
			echo '<p class="shopproof-account-cancel">' . $link . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link_html().
		}
	}

	/**
	 * Private records, readable by shop managers, never created by hand.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Cancellations', 'shopproof' ),
					'singular_name' => __( 'Cancellation', 'shopproof' ),
					'menu_name'     => __( 'Cancellations', 'shopproof' ),
					'all_items'     => __( 'Cancellations', 'shopproof' ),
					'edit_item'     => __( 'Cancellation', 'shopproof' ),
					'search_items'  => __( 'Search cancellations', 'shopproof' ),
					'not_found'     => __( 'No cancellations yet.', 'shopproof' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => self::settings()['on'] || self::has_records() ? 'woocommerce' : false,
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'map_meta_cap'    => false,
				'capabilities'    => array(
					'create_posts'           => 'do_not_allow',
					'edit_post'              => 'manage_woocommerce',
					'read_post'              => 'manage_woocommerce',
					'delete_post'            => 'manage_woocommerce',
					'edit_posts'             => 'manage_woocommerce',
					'edit_others_posts'      => 'manage_woocommerce',
					'delete_posts'           => 'manage_woocommerce',
					'delete_others_posts'    => 'manage_woocommerce',
					'publish_posts'          => 'do_not_allow',
					'read_private_posts'     => 'manage_woocommerce',
					'delete_private_posts'   => 'manage_woocommerce',
					'delete_published_posts' => 'manage_woocommerce',
					'edit_published_posts'   => 'manage_woocommerce',
					'edit_private_posts'     => 'manage_woocommerce',
				),
				'rewrite'         => false,
				'query_var'       => false,
				'capability_type' => 'post',
			)
		);
	}

	/**
	 * Whether any cancellation is stored (so the list stays reachable after the button is off).
	 *
	 * @return bool
	 */
	private static function has_records() {
		$counts = wp_count_posts( self::POST_TYPE );
		return isset( $counts->private ) && is_numeric( $counts->private ) && $counts->private > 0;
	}

	/**
	 * A posted text field, trimmed and cut to its length.
	 *
	 * @param string $key Field.
	 * @return string
	 */
	private static function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- public form without login, a nonce would break on cached pages (rate limited); sanitized on the next line.
		$value = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		$value = 'reason' === $key ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		$max   = self::LIMITS[ $key ] ?? 20;
		return trim( mb_substr( $value, 0, $max ) );
	}

	/**
	 * The form data from the request.
	 *
	 * @return array{name:string,email:string,contract:string,cancelType:string,reason:string,endMode:string,endDate:string}
	 */
	public static function input() {
		$type = self::posted( 'cancelType' );
		$end  = self::posted( 'endMode' );
		$data = array(
			'name'       => self::posted( 'name' ),
			'email'      => self::posted( 'email' ),
			'contract'   => self::posted( 'contract' ),
			'cancelType' => 'extraordinary' === $type ? 'extraordinary' : 'ordinary',
			'reason'     => self::posted( 'reason' ),
			'endMode'    => 'date' === $end ? 'date' : 'earliest',
			'endDate'    => self::posted( 'endDate' ),
		);
		if ( 'extraordinary' !== $data['cancelType'] ) {
			$data['reason'] = '';
		}
		if ( 'date' !== $data['endMode'] ) {
			$data['endDate'] = '';
		}
		return $data;
	}

	/**
	 * What is wrong with the data, by field, as text keys ('' when fine).
	 *
	 * @param array{name:string,email:string,contract:string,cancelType:string,reason:string,endMode:string,endDate:string} $data  Form data.
	 * @param string                                                                                                        $today Today in the shop's time zone (Y-m-d).
	 * @return array<string,string>
	 */
	public static function errors( array $data, $today ) {
		$errors = array();
		foreach ( array( 'name', 'email', 'contract' ) as $field ) {
			if ( '' === $data[ $field ] ) {
				$errors[ $field ] = 'required';
			}
		}
		if ( ! isset( $errors['email'] ) && ! is_email( $data['email'] ) ) {
			$errors['email'] = 'invalidEmail';
		}
		if ( 'extraordinary' === $data['cancelType'] && '' === $data['reason'] ) {
			$errors['reason'] = 'reasonRequired';
		}
		if ( 'date' === $data['endMode'] ) {
			$valid = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $data['endDate'], $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
			if ( ! $valid || $data['endDate'] < $today ) {
				$errors['endDate'] = 'invalidDate';
			}
		}
		return $errors;
	}

	/**
	 * A short reference the customer can quote: C- and 8 letters or digits that cannot be mixed up.
	 *
	 * @return string
	 */
	public static function reference() {
		$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$out   = 'C-';
		for ( $i = 0; $i < 8; $i++ ) {
			$out .= $chars[ wp_rand( 0, strlen( $chars ) - 1 ) ];
		}
		return $out;
	}

	/**
	 * The shortcode: the form, the summary, or the confirmation.
	 *
	 * @return string
	 */
	public static function shortcode() {
		$lang = self::lang();
		// While the shop has not turned the button on, the page takes nothing: it says whom to ask.
		if ( ! self::settings()['on'] ) {
			$mail = Shopproof_Settings::contact_email();
			$html = '<p>' . esc_html( self::text( 'closedBody', $lang ) ) . '</p>';
			if ( is_email( $mail ) ) {
				$html .= '<p><a href="' . esc_url( 'mailto:' . $mail ) . '">' . esc_html( $mail ) . '</a></p>';
			}
			return self::wrap( $html );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see posted().
		$step = isset( $_POST[ self::STEP ] ) && is_string( $_POST[ self::STEP ] ) ? sanitize_key( wp_unslash( $_POST[ self::STEP ] ) ) : '';
		if ( '' === $step ) {
			return self::form_html( $lang, null, array() );
		}
		$data   = self::input();
		$today  = wp_date( 'Y-m-d' );
		$errors = self::errors( $data, is_string( $today ) ? $today : gmdate( 'Y-m-d' ) );
		if ( 'change' === $step || array() !== $errors ) {
			return self::form_html( $lang, $data, 'change' === $step ? array() : $errors );
		}
		if ( 'review' === $step ) {
			return self::summary_html( $lang, $data );
		}
		if ( 'send' !== $step ) {
			return self::form_html( $lang, null, array() );
		}
		// A filled-in hidden field means a bot: pretend success, keep nothing.
		if ( '' !== self::posted( self::HONEYPOT ) ) {
			return self::wrap( '<h2>' . esc_html( self::text( 'successHeading', $lang ) ) . '</h2>' );
		}
		$record = self::record( $data, $lang );
		if ( null === $record ) {
			return self::form_html( $lang, $data, array( '_form' => 'failed' ) );
		}
		return self::success_html( $lang, $record );
	}

	/**
	 * Keep the cancellation and send both emails, or null when the limits are reached. The same
	 * cancellation sent twice within ten minutes (a page reload) gives back the first record.
	 *
	 * @param array{name:string,email:string,contract:string,cancelType:string,reason:string,endMode:string,endDate:string} $data Form data.
	 * @param string                                                                                                        $lang Language.
	 * @return array<string,string>|null
	 */
	public static function record( array $data, $lang ) {
		$again = 'shopproof_cancel_' . substr( hash( 'sha256', strtolower( implode( "\n", $data ) ) ), 0, 32 );
		$first = get_transient( $again );
		if ( is_numeric( $first ) && get_post_type( (int) $first ) === self::POST_TYPE ) {
			return self::data( (int) $first );
		}
		if ( ! self::within_limits() ) {
			return null;
		}
		$record  = $data + array(
			'receivedAt'   => gmdate( 'c' ),
			'reference'    => self::reference(),
			'lang'         => $lang,
			'receiptSent'  => '',
			'shopCopySent' => '',
			'doneAt'       => '',
		);
		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'private',
				'post_title'  => $record['reference'] . ': ' . $record['contract'],
			),
			true
		);
		if ( is_wp_error( $post_id ) || 0 === $post_id ) {
			return null;
		}
		$record['receiptSent']  = self::send_receipt( $record ) ? '1' : '0';
		$record['shopCopySent'] = self::send_shop_copy( $record ) ? '1' : '0';
		foreach ( self::FIELDS as $field ) {
			update_post_meta( $post_id, self::META . $field, $record[ $field ] ?? '' );
		}
		set_transient( $again, $post_id, 10 * MINUTE_IN_SECONDS );
		return $record;
	}

	/**
	 * Five cancellations per connection and a hundred per shop in an hour. The IP address is
	 * kept only as a keyed hash in a transient that expires after an hour.
	 *
	 * @return bool
	 */
	private static function within_limits() {
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key    = 'shopproof_cn_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
		$count  = get_transient( $key );
		$count  = is_numeric( $count ) ? (int) $count : 0;
		$window = get_transient( self::SITE_COUNTER );
		$start  = time();
		$seen   = 0;
		if ( is_array( $window ) && isset( $window['start'], $window['count'] ) && is_int( $window['start'] ) && is_int( $window['count'] ) && time() - $window['start'] < HOUR_IN_SECONDS ) {
			$start = $window['start'];
			$seen  = $window['count'];
		}
		if ( $count >= self::RATE_LIMIT || $seen >= self::SITE_LIMIT ) {
			return false;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		set_transient(
			self::SITE_COUNTER,
			array(
				'start' => $start,
				'count' => $seen + 1,
			),
			HOUR_IN_SECONDS
		);
		return true;
	}

	/**
	 * Date and time of receipt in the shop's time zone and format.
	 *
	 * @param array<string,string> $record Record.
	 * @return array{0:string,1:string}
	 */
	private static function when( array $record ) {
		$time = strtotime( $record['receivedAt'] ?? '' );
		$time = false === $time ? time() : $time;
		$date = wp_date( Shopproof_Settings::text_option( 'date_format', 'Y-m-d' ), $time );
		$hour = wp_date( Shopproof_Settings::text_option( 'time_format', 'H:i' ), $time );
		return array( is_string( $date ) ? $date : '', is_string( $hour ) ? $hour : '' );
	}

	/**
	 * The end of the contract as a sentence.
	 *
	 * @param array<string,string> $record Record.
	 * @param string               $lang   Language.
	 * @return string
	 */
	private static function end_line( array $record, $lang ) {
		if ( 'date' !== ( $record['endMode'] ?? '' ) ) {
			return self::text( 'endsEarliest', $lang );
		}
		$time = strtotime( ( $record['endDate'] ?? '' ) . ' 12:00:00' );
		$day  = false === $time ? '' : wp_date( Shopproof_Settings::text_option( 'date_format', 'Y-m-d' ), $time );
		return self::text( 'endsOn', $lang, array( 'end' => is_string( $day ) ? $day : (string) $record['endDate'] ) );
	}

	/**
	 * The details as label and value pairs, in the order the form asks them.
	 *
	 * @param array<string,string> $record Record or form data.
	 * @param string               $lang   Language.
	 * @return array<int,array{0:string,1:string}>
	 */
	public static function details( array $record, $lang ) {
		$rows = array(
			array( self::text( 'name', $lang ), $record['name'] ?? '' ),
			array( self::text( 'email', $lang ), $record['email'] ?? '' ),
			array( self::text( 'contract', $lang ), $record['contract'] ?? '' ),
			array( self::text( 'type', $lang ), self::text( 'extraordinary' === ( $record['cancelType'] ?? '' ) ? 'extraordinary' : 'ordinary', $lang ) ),
		);
		if ( 'extraordinary' === ( $record['cancelType'] ?? '' ) ) {
			$rows[] = array( self::text( 'reason', $lang ), $record['reason'] ?? '' );
		}
		$rows[] = array( self::text( 'end', $lang ), self::end_line( $record, $lang ) );
		if ( isset( $record['reference'] ) && '' !== $record['reference'] ) {
			$rows[] = array( self::text( 'reference', $lang ), $record['reference'] );
		}
		return $rows;
	}

	/**
	 * The details as plain text lines for the emails.
	 *
	 * @param array<string,string> $record Record.
	 * @param string               $lang   Language.
	 * @return string
	 */
	private static function details_text( array $record, $lang ) {
		$lines = array();
		foreach ( self::details( $record, $lang ) as $row ) {
			$lines[] = $row[0] . ': ' . $row[1];
		}
		return implode( "\n", $lines );
	}

	/**
	 * The confirmation to the customer, in the language of the page they used.
	 *
	 * @param array<string,string> $record Record.
	 * @return bool Whether the mail system accepted it.
	 */
	private static function send_receipt( array $record ) {
		$lang          = $record['lang'];
		list( $d, $t ) = self::when( $record );
		$shop          = wp_specialchars_decode( Shopproof_Settings::text_option( 'blogname' ), ENT_QUOTES );
		$shop_mail     = Shopproof_Settings::contact_email();
		$body          = self::text( 'hello', $lang, array( 'name' => $record['name'] ) ) . "\n\n"
			. self::text(
				'received',
				$lang,
				array(
					'date' => $d,
					'time' => $t,
				)
			) . "\n\n"
			. self::details_text( $record, $lang ) . "\n\n"
			. self::text( 'keep', $lang ) . "\n\n"
			. self::text( 'sentBy', $lang, array( 'shop' => $shop ) );
		return (bool) wp_mail(
			$record['email'],
			self::text( 'subject', $lang, array( 'contract' => $record['contract'] ) ),
			$body,
			is_email( $shop_mail ) ? array( 'Reply-To: ' . $shop_mail ) : array()
		);
	}

	/**
	 * The copy to the shop, in the shop's language, with what to do next.
	 *
	 * @param array<string,string> $record Record, with receiptSent set.
	 * @return bool
	 */
	private static function send_shop_copy( array $record ) {
		$shop_mail = Shopproof_Settings::contact_email();
		if ( ! is_email( $shop_mail ) ) {
			return false;
		}
		$lang          = self::lang();
		list( $d, $t ) = self::when( $record );
		$body          = self::text(
			'shopIntro',
			$lang,
			array(
				'date' => $d,
				'time' => $t,
			)
		) . "\n\n" . self::details_text( $record, $lang ) . "\n\n" . self::text( 'shopNext', $lang );
		if ( '1' !== $record['receiptSent'] ) {
			$body .= "\n\n" . self::text( 'shopNoReceipt', $lang );
		}
		$body .= "\n\n" . self::text( 'disclaimer', $lang );
		return (bool) wp_mail(
			$shop_mail,
			self::text(
				'shopSubject',
				$lang,
				array(
					'reference' => $record['reference'],
					'contract'  => $record['contract'],
				)
			),
			$body,
			array( 'Reply-To: ' . $record['email'] )
		);
	}

	/**
	 * The form block around the content, in the theme's content width.
	 *
	 * @param string $inner Inner HTML.
	 * @return string
	 */
	private static function wrap( $inner ) {
		return '<div class="shopproof-cancel">' . $inner . '</div>';
	}

	/**
	 * A text input with its label, hint and error.
	 *
	 * @param string               $field  Field name.
	 * @param string               $type   Input type.
	 * @param string               $value  Value.
	 * @param string               $lang   Language.
	 * @param array<string,string> $errors Errors by field.
	 * @param string               $hint   Hint text key, or ''.
	 * @param string               $label  Label text key.
	 * @param bool                 $needed Required in the browser.
	 * @return string
	 */
	private static function field( $field, $type, $value, $lang, array $errors, $hint, $label, $needed = true ) {
		$id       = 'shopproof-cancel-' . strtolower( $field );
		$describe = array();
		$html     = '<p class="shopproof-cancel-field"><label for="' . esc_attr( $id ) . '">' . esc_html( self::text( $label, $lang ) ) . '</label><br />';
		if ( '' !== $hint ) {
			$describe[] = $id . '-hint';
		}
		if ( isset( $errors[ $field ] ) ) {
			$describe[] = $id . '-error';
		}
		$attrs = $needed ? ' required' : '';
		if ( array() !== $describe ) {
			$attrs .= ' aria-describedby="' . esc_attr( implode( ' ', $describe ) ) . '"';
		}
		if ( isset( $errors[ $field ] ) ) {
			$attrs .= ' aria-invalid="true"';
		}
		if ( 'textarea' === $type ) {
			$html .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $field ) . '" rows="3" maxlength="' . esc_attr( (string) self::LIMITS[ $field ] ) . '"' . $attrs . '>' . esc_textarea( $value ) . '</textarea>';
		} else {
			$auto   = array(
				'name'  => 'name',
				'email' => 'email',
			);
			$extra  = isset( $auto[ $field ] ) ? ' autocomplete="' . $auto[ $field ] . '"' : '';
			$extra .= 'date' === $type ? ' min="' . esc_attr( (string) wp_date( 'Y-m-d' ) ) . '"' : ' maxlength="' . esc_attr( (string) ( self::LIMITS[ $field ] ?? 20 ) ) . '"';
			$html  .= '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $field ) . '" value="' . esc_attr( $value ) . '"' . $extra . $attrs . ' />';
		}
		if ( '' !== $hint ) {
			$html .= '<br /><small id="' . esc_attr( $id ) . '-hint">' . esc_html( self::text( $hint, $lang ) ) . '</small>';
		}
		if ( isset( $errors[ $field ] ) ) {
			$html .= '<br /><strong class="shopproof-cancel-error" id="' . esc_attr( $id ) . '-error">' . esc_html( self::text( $errors[ $field ], $lang ) ) . '</strong>';
		}
		return $html . '</p>';
	}

	/**
	 * Two choices as radio buttons in a fieldset.
	 *
	 * @param string               $name    Field name.
	 * @param string               $legend  Legend text key.
	 * @param array<string,string> $choices Value => text key.
	 * @param string               $current Chosen value.
	 * @param string               $lang    Language.
	 * @return string
	 */
	private static function choices( $name, $legend, array $choices, $current, $lang ) {
		$html = '<fieldset class="shopproof-cancel-field"><legend>' . esc_html( self::text( $legend, $lang ) ) . '</legend>';
		foreach ( $choices as $value => $key ) {
			$id    = 'shopproof-cancel-' . strtolower( $name ) . '-' . $value;
			$html .= '<label for="' . esc_attr( $id ) . '"><input type="radio" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( $current, $value, false ) . ' /> ' . esc_html( self::text( $key, $lang ) ) . '</label><br />';
		}
		return $html . '</fieldset>';
	}

	/**
	 * Step one: the details.
	 *
	 * @param string                                                                                                             $lang   Language.
	 * @param array{name:string,email:string,contract:string,cancelType:string,reason:string,endMode:string,endDate:string}|null $data   Values to show again, or null.
	 * @param array<string,string>                                                                                               $errors Errors by field; '_form' for the whole form.
	 * @return string
	 */
	private static function form_html( $lang, $data, array $errors ) {
		$data  = $data ?? array(
			'name'       => '',
			'email'      => '',
			'contract'   => '',
			'cancelType' => 'ordinary',
			'reason'     => '',
			'endMode'    => 'earliest',
			'endDate'    => '',
		);
		$html  = '<h2>' . esc_html( self::text( 'heading', $lang ) ) . '</h2><p>' . esc_html( self::text( 'intro', $lang ) ) . '</p>';
		$html .= isset( $errors['_form'] ) ? '<p class="shopproof-cancel-error" role="alert"><strong>' . esc_html( self::text( $errors['_form'], $lang ) ) . '</strong></p>' : '';
		$html .= '<form method="post" class="shopproof-cancel-form" novalidate>';
		$html .= '<input type="hidden" name="' . esc_attr( self::STEP ) . '" value="review" />';
		$html .= self::field( 'name', 'text', $data['name'], $lang, $errors, '', 'name' );
		$html .= self::field( 'email', 'email', $data['email'], $lang, $errors, 'emailHint', 'email' );
		$html .= self::field( 'contract', 'text', $data['contract'], $lang, $errors, 'contractHint', 'contract' );
		$html .= self::choices(
			'cancelType',
			'type',
			array(
				'ordinary'      => 'ordinary',
				'extraordinary' => 'extraordinary',
			),
			$data['cancelType'],
			$lang
		);
		$html .= self::field( 'reason', 'textarea', $data['reason'], $lang, $errors, 'reasonHint', 'reason', false );
		$html .= self::choices(
			'endMode',
			'end',
			array(
				'earliest' => 'endEarliest',
				'date'     => 'endDate',
			),
			$data['endMode'],
			$lang
		);
		$html .= self::field( 'endDate', 'date', $data['endDate'], $lang, $errors, 'endDateHint', 'endDateLabel', false );
		// Hidden from people and screen readers; bots fill it in.
		$html .= '<p class="shopproof-cancel-hp" aria-hidden="true" style="position:absolute;left:-9999px;"><label>' . esc_html( self::HONEYPOT ) . ' <input type="text" name="' . esc_attr( self::HONEYPOT ) . '" value="" tabindex="-1" autocomplete="off" /></label></p>';
		$html .= '<p><button type="submit" class="button wp-element-button">' . esc_html( self::text( 'review', $lang ) ) . '</button></p>';
		$html .= '<p><small>' . esc_html( self::text( 'privacy', $lang ) ) . self::privacy_link() . '</small></p>';
		return self::wrap( $html . '</form>' );
	}

	/**
	 * A link to the site's privacy notice, when it has one.
	 *
	 * @return string
	 */
	private static function privacy_link() {
		$url = get_privacy_policy_url();
		if ( '' === $url ) {
			return '';
		}
		$page  = get_option( 'wp_page_for_privacy_policy' );
		$title = get_the_title( is_numeric( $page ) ? (int) $page : 0 );
		return ' <a href="' . esc_url( $url ) . '">' . esc_html( '' !== $title ? $title : __( 'Privacy Policy', 'shopproof' ) ) . '</a>';
	}

	/**
	 * Hidden fields that carry the details to the next step.
	 *
	 * @param array<string,string> $data Form data.
	 * @return string
	 */
	private static function carried( array $data ) {
		$html = '';
		foreach ( $data as $key => $value ) {
			$html .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
		}
		return $html;
	}

	/**
	 * Step two: the summary, with "Change" and the final button.
	 *
	 * @param string                                                                                                        $lang Language.
	 * @param array{name:string,email:string,contract:string,cancelType:string,reason:string,endMode:string,endDate:string} $data Form data.
	 * @return string
	 */
	private static function summary_html( $lang, array $data ) {
		$html = '<h2>' . esc_html( self::text( 'summaryHeading', $lang ) ) . '</h2><p>' . esc_html( self::text( 'summaryIntro', $lang ) ) . '</p><dl class="shopproof-cancel-summary">';
		foreach ( self::details( $data, $lang ) as $row ) {
			$html .= '<dt>' . esc_html( $row[0] ) . '</dt><dd>' . nl2br( esc_html( $row[1] ) ) . '</dd>';
		}
		$html .= '</dl>';
		$html .= '<form method="post" class="shopproof-cancel-change">' . self::carried( $data ) . '<input type="hidden" name="' . esc_attr( self::STEP ) . '" value="change" /><p><button type="submit" class="button">' . esc_html( self::text( 'change', $lang ) ) . '</button></p></form>';
		$html .= '<form method="post" class="shopproof-cancel-send">' . self::carried( $data ) . '<input type="hidden" name="' . esc_attr( self::STEP ) . '" value="send" />';
		$html .= '<p class="shopproof-cancel-hp" aria-hidden="true" style="position:absolute;left:-9999px;"><label>' . esc_html( self::HONEYPOT ) . ' <input type="text" name="' . esc_attr( self::HONEYPOT ) . '" value="" tabindex="-1" autocomplete="off" /></label></p>';
		$html .= '<p><button type="submit" class="button alt wp-element-button">' . esc_html( self::text( 'submit', $lang ) ) . '</button></p></form>';
		return self::wrap( $html );
	}

	/**
	 * The confirmation page: the date and time of receipt, the details, the reference.
	 *
	 * @param string               $lang   Language.
	 * @param array<string,string> $record Record.
	 * @return string
	 */
	private static function success_html( $lang, array $record ) {
		list( $d, $t ) = self::when( $record );
		$values        = array(
			'date'  => $d,
			'time'  => $t,
			'email' => $record['email'],
		);
		$body          = '1' === $record['receiptSent'] ? self::text( 'successBody', $lang, $values ) : self::text( 'successNoReceipt', $lang, $values );
		$html          = '<h2>' . esc_html( self::text( 'successHeading', $lang ) ) . '</h2><p role="status">' . esc_html( $body ) . '</p><dl class="shopproof-cancel-summary">';
		foreach ( self::details( $record, $lang ) as $row ) {
			$html .= '<dt>' . esc_html( $row[0] ) . '</dt><dd>' . nl2br( esc_html( $row[1] ) ) . '</dd>';
		}
		return self::wrap( $html . '</dl>' );
	}

	/**
	 * A stored cancellation.
	 *
	 * @param int $post_id Record.
	 * @return array<string,string>
	 */
	public static function data( $post_id ) {
		$out = array();
		foreach ( self::FIELDS as $field ) {
			$value         = get_post_meta( $post_id, self::META . $field, true );
			$out[ $field ] = is_scalar( $value ) ? (string) $value : '';
		}
		return $out;
	}

	/**
	 * List columns.
	 *
	 * @param array<string,string> $columns Columns.
	 * @return array<string,string>
	 */
	public static function columns( $columns ) {
		return array(
			'cb'                 => $columns['cb'] ?? '',
			'title'              => __( 'Cancellation', 'shopproof' ),
			'shopproof_received' => __( 'Received', 'shopproof' ),
			'shopproof_customer' => __( 'Customer', 'shopproof' ),
			'shopproof_end'      => __( 'Ends', 'shopproof' ),
			'shopproof_status'   => __( 'Status', 'shopproof' ),
		);
	}

	/**
	 * One list cell.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Record.
	 * @return void
	 */
	public static function render_column( $column, $post_id ) {
		$record = self::data( (int) $post_id );
		$lang   = self::lang();
		if ( 'shopproof_received' === $column ) {
			list( $d, $t ) = self::when( $record );
			echo esc_html( $d . ' ' . $t );
		} elseif ( 'shopproof_customer' === $column ) {
			echo esc_html( $record['name'] ) . '<br />' . esc_html( $record['email'] );
		} elseif ( 'shopproof_end' === $column ) {
			echo esc_html( 'date' === $record['endMode'] ? $record['endDate'] : self::text( 'endEarliest', $lang ) );
		} elseif ( 'shopproof_status' === $column ) {
			echo esc_html( self::status( $record ) );
		}
	}

	/**
	 * Done (with the day) or open, and whether the confirmation went out.
	 *
	 * @param array<string,string> $record Record.
	 * @return string
	 */
	private static function status( array $record ) {
		if ( '' !== $record['doneAt'] ) {
			$time = strtotime( $record['doneAt'] );
			/* translators: %s: date */
			return sprintf( __( 'Done on %s', 'shopproof' ), false === $time ? $record['doneAt'] : (string) wp_date( Shopproof_Settings::text_option( 'date_format', 'Y-m-d' ), $time ) );
		}
		return '1' === $record['receiptSent'] ? __( 'Open', 'shopproof' ) : __( 'Open: the customer did not get the confirmation email', 'shopproof' );
	}

	/**
	 * The details box with "Mark as done".
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box(
			'shopproof-cancellation',
			__( 'Cancellation', 'shopproof' ),
			static function ( $post ) {
				if ( ! $post instanceof WP_Post ) {
					return;
				}
				$record        = self::data( $post->ID );
				$lang          = self::lang();
				list( $d, $t ) = self::when( $record );
				echo '<p>';
				/* translators: 1: date, 2: time */
				echo esc_html( sprintf( __( 'Received on %1$s at %2$s.', 'shopproof' ), $d, $t ) );
				echo '</p><table class="widefat striped"><tbody>';
				foreach ( self::details( $record, $lang ) as $row ) {
					echo '<tr><th scope="row">' . esc_html( $row[0] ) . '</th><td>' . nl2br( esc_html( $row[1] ) ) . '</td></tr>';
				}
				echo '</tbody></table>';
				echo '<p><strong>' . esc_html( self::status( $record ) ) . '</strong></p>';
				if ( '' === $record['doneAt'] ) {
					echo '<p>' . esc_html( self::text( 'shopNext', $lang ) ) . '</p>';
					$url = wp_nonce_url(
						add_query_arg(
							array(
								'action' => self::DONE_ACTION,
								'post'   => $post->ID,
							),
							admin_url( 'admin-post.php' )
						),
						self::DONE_ACTION . '_' . $post->ID
					);
					echo '<p><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Mark as done', 'shopproof' ) . '</a></p>';
				}
				echo '<p class="description">' . esc_html( self::text( 'disclaimer', $lang ) ) . '</p>';
			},
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Mark a cancellation as done.
	 *
	 * @return void
	 */
	public static function handle_done() {
		$post_id = isset( $_GET['post'] ) && is_numeric( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::DONE_ACTION . '_' . $post_id );
		if ( get_post_type( $post_id ) === self::POST_TYPE && '' === self::data( $post_id )['doneAt'] ) {
			update_post_meta( $post_id, self::META . 'doneAt', gmdate( 'c' ) );
		}
		wp_safe_redirect( (string) get_edit_post_link( $post_id, 'raw' ) );
		exit;
	}

	/**
	 * Save the settings; turning the button on creates the page when there is none.
	 *
	 * @return void
	 */
	public static function handle_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::SETTINGS_ACTION );
		$on   = ! empty( $_POST['shopproof_cancel_on'] );
		$page = isset( $_POST['shopproof_cancel_page'] ) && is_numeric( $_POST['shopproof_cancel_page'] ) ? max( 0, (int) $_POST['shopproof_cancel_page'] ) : 0;
		$note = 'cancel_saved';
		if ( $on && ( 0 === $page || 'publish' !== get_post_status( $page ) ) ) {
			$page = self::create_page();
			$note = 0 === $page ? 'cancel_page_failed' : 'cancel_page_created';
		}
		update_option(
			self::OPTION,
			array(
				'on'   => $on,
				'page' => $page,
			)
		);
		wp_safe_redirect( Shopproof_Admin::url( 'withdrawal', array( 'shopproof_notice' => $note ) ) . '#shopproof-cancel' );
		exit;
	}

	/**
	 * Publish the cancel page, named like the link. 0 when it fails.
	 *
	 * @return int
	 */
	public static function create_page() {
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => self::text( 'link', self::lang() ),
				'post_content' => '<!-- wp:shortcode -->[' . self::SHORTCODE . ']<!-- /wp:shortcode -->',
			),
			true
		);
		return is_wp_error( $page_id ) ? 0 : (int) $page_id;
	}

	/**
	 * The settings section on the Withdrawal button tab.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	public static function render_settings( $notice ) {
		$settings = self::settings();
		$url      = self::url();
		$lang     = self::lang();
		?>
		<h2 id="shopproof-cancel"><?php esc_html_e( 'Cancel button for subscriptions and memberships', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'If customers can sign up online for a contract that runs over time (a subscription, a membership), Germany and France require a button to cancel it online: a page linked on every page, a short form, a final button, and a confirmation by email straight away. Shopproof adds the page, the link in the footer and the account page, the emails and a list of cancellations to work through.', 'shopproof' ); ?></p>
		<?php echo Shopproof_Admin::why( 'DE-WD-04' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?>
		<?php echo Shopproof_Admin::why( 'FR-WD-03' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?>
		<?php if ( 'cancel_saved' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Settings saved.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'cancel_page_created' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Cancel page created and published. The link is now in your footer.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'cancel_page_failed' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'The cancel page could not be created.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<?php $problem = self::page_problem(); ?>
		<?php if ( 'no_page' === $problem ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'The cancel button is on, but its page is missing or not published, so no link shows and customers cannot cancel online. Choose "Create one for me" and save.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'no_form' === $problem ) : ?>
			<div class="notice notice-error inline"><p>
			<?php
			/* translators: %s: shortcode */
			echo esc_html( sprintf( __( 'The cancel button is on, but the chosen page has no cancel form, so customers who follow the link cannot cancel. Add %s to that page, or choose "Create one for me" and save.', 'shopproof' ), '[' . self::SHORTCODE . ']' ) );
			?>
			</p></div>
		<?php endif; ?>
		<?php if ( ! $settings['on'] && ( class_exists( 'WC_Subscriptions' ) || function_exists( 'wcs_get_subscriptions' ) ) ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'WooCommerce Subscriptions is active, so you probably need this button if you sell to customers in Germany or France.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::SETTINGS_ACTION ); ?>" />
			<?php wp_nonce_field( self::SETTINGS_ACTION ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Cancel button', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_cancel_on" value="1" <?php checked( $settings['on'] ); ?> />
						<?php
						/* translators: %s: link text, for example "Cancel contracts here" */
						echo esc_html( sprintf( __( 'Show "%s" in the footer and on the account page', 'shopproof' ), self::text( 'link', $lang ) ) );
						?>
						</label>
						<p class="description"><?php esc_html_e( 'Off by default. Turning it on creates and publishes the page if you have none.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-cancel-page"><?php esc_html_e( 'Cancel page', 'shopproof' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_pages(
							array(
								'name'              => 'shopproof_cancel_page',
								'id'                => 'shopproof-cancel-page',
								'selected'          => absint( $settings['page'] ),
								'show_option_none'  => esc_html__( 'Create one for me', 'shopproof' ),
								'option_none_value' => '0',
							)
						);
						?>
						<?php if ( '' !== $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'View', 'shopproof' ); ?></a>
						<?php endif; ?>
						<p class="description">
							<?php
							/* translators: %s: shortcode */
							echo esc_html( sprintf( __( 'Your own page needs the form: %s.', 'shopproof' ), '[' . self::SHORTCODE . ']' ) );
							?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save cancel button settings', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<p><?php esc_html_e( 'You find the cancellations under WooCommerce > Cancellations. End the contract (for WooCommerce Subscriptions, on the subscription), tell the customer the end date if they chose the earliest possible date, and mark it as done. Technical help, not legal advice.', 'shopproof' ); ?></p>
		<?php
	}

	/**
	 * Register the personal data exporter.
	 *
	 * @param array<string,mixed> $exporters Exporters.
	 * @return array<string,mixed>
	 */
	public static function register_exporter( $exporters ) {
		$exporters['shopproof-cancellations'] = array(
			'exporter_friendly_name' => __( 'Shopproof cancellations', 'shopproof' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Register the personal data eraser.
	 *
	 * @param array<string,mixed> $erasers Erasers.
	 * @return array<string,mixed>
	 */
	public static function register_eraser( $erasers ) {
		$erasers['shopproof-cancellations'] = array(
			'eraser_friendly_name' => __( 'Shopproof cancellations', 'shopproof' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Records for an email address, a page at a time.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page, from 1.
	 * @return array<int,int>
	 */
	private static function ids_for_email( $email, $page ) {
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 50,
				'paged'          => max( 1, (int) $page ),
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- privacy requests only.
				'meta_query'     => array(
					array(
						'key'   => self::META . 'email',
						'value' => $email,
					),
				),
			)
		);
		return array_map( 'intval', $ids );
	}

	/**
	 * Personal data export.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page.
	 * @return array{data:array<int,array<string,mixed>>,done:bool}
	 */
	public static function export( $email, $page = 1 ) {
		$ids  = self::ids_for_email( $email, $page );
		$data = array();
		foreach ( $ids as $id ) {
			$record = self::data( $id );
			$items  = array();
			foreach ( array( 'reference', 'receivedAt', 'name', 'email', 'contract', 'cancelType', 'reason', 'endMode', 'endDate', 'doneAt' ) as $field ) {
				if ( '' !== $record[ $field ] ) {
					$items[] = array(
						'name'  => $field,
						'value' => $record[ $field ],
					);
				}
			}
			$data[] = array(
				'group_id'    => 'shopproof-cancellations',
				'group_label' => __( 'Cancellations', 'shopproof' ),
				'item_id'     => 'shopproof-cancellation-' . $id,
				'data'        => $items,
			);
		}
		return array(
			'data' => $data,
			'done' => count( $ids ) < 50,
		);
	}

	/**
	 * Personal data erasure: the records are deleted.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page.
	 * @return array{items_removed:bool,items_retained:bool,messages:array<int,string>,done:bool}
	 */
	public static function erase( $email, $page = 1 ) {
		unset( $page );
		// Always page 1: deleting shifts the remaining records forward.
		$ids = self::ids_for_email( $email, 1 );
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		return array(
			'items_removed'  => array() !== $ids,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $ids ) < 50,
		);
	}
}
