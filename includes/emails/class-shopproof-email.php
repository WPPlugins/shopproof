<?php
/**
 * Base for the Shopproof withdrawal emails. Only loaded when WooCommerce registers its emails, so
 * WC_Email exists.
 *
 * Each email has an editable subject, heading, intro text and closing text (WooCommerce's
 * "Additional content"). Between intro and closing come fixed lines with the withdrawal's
 * details, which the shop cannot remove.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * A withdrawal email.
 */
abstract class Shopproof_Email extends WC_Email {

	/**
	 * Fixed lines for the email being sent.
	 *
	 * @var array<int,string>
	 */
	public $lines = array();

	/**
	 * Language of the customer this email is being sent to ('' for the site language).
	 *
	 * @var string
	 */
	public $shopper_lang = '';

	/**
	 * A default text in the customer's language (customer emails only).
	 *
	 * @param string $english    English text.
	 * @param string $translated Its WordPress translation.
	 * @return string
	 */
	protected function shopper_text( $english, $translated ) {
		return Shopproof_Shopper_Text::get( $english, $translated, $this->shopper_lang );
	}

	/**
	 * Set up the shared parts. Children set id, title, description and customer_email first.
	 */
	public function __construct() {
		$this->template_html  = 'emails/shopproof-withdrawal.php';
		$this->template_plain = 'emails/plain/shopproof-withdrawal.php';
		$this->template_base  = SHOPPROOF_DIR . 'templates/';
		$this->placeholders   = array_fill_keys( array_keys( Shopproof_Emails::placeholders( array() ) ), '' );
		parent::__construct();
	}

	/**
	 * Default intro text, shown after the heading.
	 *
	 * @return string
	 */
	abstract public function get_default_intro();

	/**
	 * The intro text with placeholders filled in.
	 *
	 * @return string
	 */
	public function get_intro() {
		$intro = $this->get_option( 'intro', '' );
		return $this->format_string( is_string( $intro ) && '' !== trim( $intro ) ? $intro : $this->get_default_intro() );
	}

	/**
	 * The closing text. WooCommerce stores its default text with the settings, in the site
	 * language, so for a customer in another language Shopproof's own text in that language is
	 * used unless the shop wrote its own.
	 *
	 * @return string
	 */
	public function get_additional_content() {
		if ( '' === $this->shopper_lang ) {
			return parent::get_additional_content();
		}
		$saved = get_option( $this->get_option_key(), array() );
		$own   = is_array( $saved ) && isset( $saved['additional_content'] ) && is_string( $saved['additional_content'] ) ? $saved['additional_content'] : '';
		$lang  = $this->shopper_lang;
		// The default as WooCommerce would have stored it: in the site language.
		$this->shopper_lang = '';
		$site_default       = $this->get_default_additional_content();
		$this->shopper_lang = $lang;
		$text               = '' === trim( $own ) || trim( $own ) === trim( $site_default ) ? $this->get_default_additional_content() : $own;
		$filtered           = apply_filters( 'woocommerce_email_additional_content_' . $this->id, $this->format_string( $text ), $this->object, $this );
		return is_string( $filtered ) ? $filtered : '';
	}

	/**
	 * WooCommerce's fields plus the intro text.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		parent::init_form_fields();
		$help   = Shopproof_Emails::placeholder_help();
		$fields = array();
		foreach ( $this->form_fields as $key => $field ) {
			$fields[ $key ] = $field;
			if ( 'heading' === $key ) {
				$fields['intro'] = array(
					'title'       => __( 'Intro text', 'shopproof' ),
					'description' => __( 'Text at the start of the email, before the withdrawal details. The details themselves are always included.', 'shopproof' ) . ' ' . $help,
					'css'         => 'width:400px; height: 75px;',
					'placeholder' => $this->get_default_intro(),
					'type'        => 'textarea',
					'default'     => '',
					'desc_tip'    => true,
				);
			}
		}
		$this->form_fields = $fields;
	}

	/**
	 * Fill in the placeholders and send to the recipient.
	 *
	 * @param array<string,string> $data  Withdrawal data, with reference.
	 * @param array<int,string>    $lines Fixed lines with the withdrawal's details.
	 * @return bool Whether wp_mail() accepted it.
	 */
	public function send_for( array $data, array $lines ) {
		$this->setup_locale();
		$this->shopper_lang = $this->is_customer_email() ? Shopproof_Shopper_Text::lang_for( $data ) : '';
		$this->lines        = $lines;
		$this->placeholders = array_merge( $this->placeholders, Shopproof_Emails::placeholders( $data ) );
		$this->recipient    = $this->recipient_for( $data );
		$this->reply_to     = $this->reply_to_for( $data );
		$sent               = false;
		if ( '' !== $this->get_recipient() ) {
			$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
		$this->shopper_lang = '';
		return $sent;
	}

	/**
	 * Address the email goes to.
	 *
	 * @param array<string,string> $data Withdrawal data.
	 * @return string
	 */
	protected function recipient_for( array $data ) {
		return $data['email'];
	}

	/**
	 * Reply-To address, or ''.
	 *
	 * @var string
	 */
	public $reply_to = '';

	/**
	 * Reply-To address for this email: customers reply to the shop's withdrawal contact.
	 *
	 * @param array<string,string> $data Withdrawal data.
	 * @return string
	 */
	protected function reply_to_for( array $data ) {
		unset( $data );
		return Shopproof_Settings::contact_email();
	}

	/**
	 * Headers with our Reply-To in place of WooCommerce's.
	 *
	 * @return string
	 */
	public function get_headers() {
		$header = 'Content-Type: ' . $this->get_content_type() . "\r\n";
		if ( is_email( $this->reply_to ) ) {
			$header .= 'Reply-to: ' . $this->reply_to . "\r\n";
		}
		$filtered = apply_filters( 'woocommerce_email_headers', $header, $this->id, $this->object, $this );
		return is_string( $filtered ) ? $filtered : $header;
	}

	/**
	 * Values for the templates.
	 *
	 * @param bool $plain_text Plain text email.
	 * @return array<string,mixed>
	 */
	protected function template_args( $plain_text ) {
		return array(
			'email_heading'      => $this->get_heading(),
			'intro'              => $this->get_intro(),
			'lines'              => $this->lines,
			'additional_content' => $this->get_additional_content(),
			'credit'             => $this->credit_line( $plain_text ),
			'sent_to_admin'      => ! $this->is_customer_email(),
			'plain_text'         => $plain_text,
			'email'              => $this,
		);
	}

	/**
	 * The opt-in "Withdrawal form by Shopproof" line for the end of the email: only on the
	 * customer's acknowledgement, only when the shop turned it on, in the customer's language.
	 *
	 * @param bool $plain_text Plain text email.
	 * @return string Escaped HTML, plain text, or ''.
	 */
	protected function credit_line( $plain_text ) {
		if ( ! $this instanceof Shopproof_Email_Withdrawal_Received ) {
			return '';
		}
		return $plain_text ? Shopproof_Credit_Line::plain( $this->shopper_lang ) : Shopproof_Credit_Line::html( $this->shopper_lang, 'margin-top:2em;' );
	}

	/**
	 * HTML body.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args( false ), '', $this->template_base );
	}

	/**
	 * Plain text body.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args( true ), '', $this->template_base );
	}
}
