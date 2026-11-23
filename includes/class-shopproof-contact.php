<?php
/**
 * The "Help and contact" box: how people who use Shopproof reach us.
 *
 * The box offers the guides, the WordPress.org support forum, our email address and a short
 * message form. Nothing is sent until the merchant presses Send: then this site sends the name,
 * email address and message they typed, the version numbers and (if they leave the tick on) the
 * shop address to shopproof.app, which emails it to support@shopproof.app and keeps no copy.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Help and contact box on the Overview tab, in the Help panel and on the Plugins screen.
 */
final class Shopproof_Contact {

	/**
	 * Where people write to us. The same address in every Shopproof app and plugin.
	 */
	const EMAIL = 'support@shopproof.app';

	/**
	 * Step-by-step guides.
	 */
	const HELP_URL = 'https://shopproof.app/help/';

	/**
	 * The plugin's public support forum on WordPress.org.
	 */
	const FORUM_URL = 'https://wordpress.org/support/plugin/shopproof/';

	/**
	 * Our privacy notice, section on messages from the plugins.
	 */
	const PRIVACY_URL = 'https://shopproof.app/privacy/#contact';

	/**
	 * Our contact service. It emails each message to support@shopproof.app and stores nothing.
	 */
	const ENDPOINT = 'https://shopproof.app/api/contact';

	/**
	 * Form action.
	 */
	const ACTION = 'shopproof_contact_send';

	/**
	 * Result of the last send for this user, kept for a few minutes (user transient name prefix).
	 */
	const RESULT = 'shopproof_contact_result_';

	/**
	 * Message length limits, the same as the contact service.
	 */
	const MIN_LENGTH = 10;
	const MAX_LENGTH = 4000;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_send' ) );
	}

	/**
	 * Which product is asking. Pro customers get an answer within one working day.
	 *
	 * @return string
	 */
	public static function product() {
		return Shopproof_Pro_Info::pro_active() ? 'woocommerce-pro' : 'woocommerce';
	}

	/**
	 * Versions that help us answer. Never shop, customer or order data.
	 *
	 * @return array<int, string>
	 */
	public static function details() {
		global $wp_version;
		$lines = array( 'Shopproof ' . SHOPPROOF_VERSION );
		if ( defined( 'SHOPPROOF_PRO_VERSION' ) ) {
			$lines[] = 'Shopproof Pro ' . SHOPPROOF_PRO_VERSION;
		}
		$lines[] = 'WordPress ' . ( is_string( $wp_version ) ? $wp_version : '' );
		if ( defined( 'WC_VERSION' ) ) {
			$lines[] = 'WooCommerce ' . WC_VERSION;
		}
		$lines[] = 'PHP ' . PHP_VERSION;
		$theme   = wp_get_theme();
		if ( $theme->exists() ) {
			$lines[] = 'Theme ' . $theme->get( 'Name' );
		}
		return $lines;
	}

	/**
	 * The shop address shown next to the tick, without the scheme.
	 *
	 * @return string
	 */
	public static function shop() {
		return untrailingslashit( (string) preg_replace( '#^https?://#i', '', home_url( '/' ) ) );
	}

	/**
	 * A mailto link with a subject and the version numbers, for when the form cannot send.
	 *
	 * @param string $message Text to start the email with.
	 * @return string
	 */
	public static function mailto( $message = '' ) {
		$subject = Shopproof_Pro_Info::pro_active() ? 'Shopproof Pro for WooCommerce: question' : 'Shopproof for WooCommerce: question';
		$body    = ( '' !== $message ? $message : __( 'Hello Shopproof team,', 'shopproof' ) . "\n\n" ) . "\n\n" . implode( "\n", self::details() ) . "\n";
		return 'mailto:' . self::EMAIL . '?subject=' . rawurlencode( $subject ) . '&body=' . rawurlencode( $body );
	}

	/**
	 * A link that opens in a new tab, with a note for screen readers.
	 *
	 * @param string $url  Address.
	 * @param string $text Link text.
	 * @return string HTML.
	 */
	private static function external( $url, $text ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text )
			. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'shopproof' ) . '</span></a>';
	}

	/**
	 * Where the box is.
	 *
	 * @param array<string, string> $args Extra query arguments.
	 * @return string
	 */
	private static function box_url( array $args = array() ) {
		return Shopproof_Admin::url( 'overview', $args ) . '#shopproof-contact';
	}

	/**
	 * A "Get help" link under the description of Shopproof (to the support forum) and of
	 * Shopproof Pro (to the Help and contact box) on the Plugins screen.
	 *
	 * @param array<int|string, string> $meta Existing row meta links.
	 * @param string                    $file Plugin file of the row.
	 * @return array<int|string, string>
	 */
	public static function row_meta( $meta, $file ) {
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		if ( plugin_basename( SHOPPROOF_FILE ) === $file ) {
			$meta['shopproof_help'] = self::external( self::FORUM_URL, __( 'Get help', 'shopproof' ) );
		} elseif ( defined( 'SHOPPROOF_PRO_FILE' ) && plugin_basename( SHOPPROOF_PRO_FILE ) === $file && current_user_can( 'manage_woocommerce' ) ) {
			$meta['shopproof_help'] = '<a href="' . esc_url( self::box_url() ) . '">' . esc_html__( 'Get help', 'shopproof' ) . '</a>';
		}
		return $meta;
	}

	/**
	 * The copy button script on the Overview tab only. Without JavaScript the button stays
	 * hidden and the address can be selected by hand.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( 'woocommerce_page_' . Shopproof_Admin::SLUG !== $hook || 'overview' !== Shopproof_Admin::current_tab() ) {
			return;
		}
		wp_register_script( 'shopproof-contact', false, array(), SHOPPROOF_VERSION, true );
		wp_enqueue_script( 'shopproof-contact' );
		wp_add_inline_script( 'shopproof-contact', self::script() );
	}

	/**
	 * The copy button: copies the address and says so in a live region.
	 *
	 * @return string
	 */
	public static function script() {
		return '(function(){var b=document.querySelector(".shopproof-contact__copy");if(!b||!navigator.clipboard){return;}'
			. 'var s=document.querySelector(".shopproof-contact__copied");b.hidden=false;'
			. 'b.addEventListener("click",function(){navigator.clipboard.writeText(b.getAttribute("data-copy")).then(function(){s.textContent=b.getAttribute("data-done");},function(){s.textContent="";});});})();';
	}

	/**
	 * Check what the merchant typed. Returns the message to send, or the field and the reason.
	 *
	 * @param array<mixed> $input Raw form fields (already unslashed).
	 * @return array{ok: false, field: string, error: string}|array{ok: true, name: string, email: string, message: string, include_shop: bool}
	 */
	public static function validate( array $input ) {
		$name    = isset( $input['name'] ) && is_string( $input['name'] ) ? sanitize_text_field( $input['name'] ) : '';
		$email   = isset( $input['email'] ) && is_string( $input['email'] ) ? sanitize_email( $input['email'] ) : '';
		$message = isset( $input['message'] ) && is_string( $input['message'] ) ? trim( sanitize_textarea_field( $input['message'] ) ) : '';
		if ( '' === $email || ! is_email( $email ) ) {
			return array(
				'ok'    => false,
				'field' => 'email',
				'error' => __( 'Enter a full email address, like you@yourshop.com, so we can answer you.', 'shopproof' ),
			);
		}
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $message ) : strlen( $message );
		if ( $length < self::MIN_LENGTH ) {
			return array(
				'ok'    => false,
				'field' => 'message',
				'error' => __( 'Write a few words so we know how to help.', 'shopproof' ),
			);
		}
		if ( $length > self::MAX_LENGTH ) {
			return array(
				'ok'    => false,
				'field' => 'message',
				'error' => __( 'Your message is too long. Please keep it under 4,000 characters.', 'shopproof' ),
			);
		}
		return array(
			'ok'           => true,
			'name'         => mb_substr( $name, 0, 100 ),
			'email'        => $email,
			'message'      => $message,
			'include_shop' => ! empty( $input['include_shop'] ),
		);
	}

	/**
	 * The JSON the contact service receives.
	 *
	 * @param array{name: string, email: string, message: string, include_shop: bool} $valid Result of validate().
	 * @return array<string, mixed>
	 */
	public static function payload( array $valid ) {
		return array(
			'topic'   => 'support',
			'name'    => $valid['name'],
			'email'   => $valid['email'],
			'message' => $valid['message'],
			'app'     => array(
				'product'  => self::product(),
				'versions' => implode( ', ', self::details() ),
				'shop'     => $valid['include_shop'] ? home_url( '/' ) : '',
			),
		);
	}

	/**
	 * Send the message to the contact service. Returns true, or the reason it did not go.
	 *
	 * @param array<string, mixed> $payload What payload() returned.
	 * @return true|string
	 */
	public static function send( array $payload ) {
		// Letters stay UTF-8 instead of \u escapes, so a message in Greek or Bulgarian stays under the
		// service's body limit.
		$body     = (string) wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 15,
				'headers' => array(
					'Content-Type'         => 'application/json',
					// The contact service sits behind CloudFront, which needs the body's hash to sign the request.
					'x-amz-content-sha256' => hash( 'sha256', $body ),
				),
				'body'    => $body,
			)
		);
		if ( is_wp_error( $response ) ) {
			return __( 'Your site could not reach shopproof.app.', 'shopproof' );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			return true;
		}
		$answer = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( is_array( $answer ) && isset( $answer['message'] ) && is_string( $answer['message'] ) && '' !== $answer['message'] ) {
			return sanitize_text_field( $answer['message'] );
		}
		return __( 'That did not go through.', 'shopproof' );
	}

	/**
	 * Form handler: check, send, and go back to the box with the result.
	 *
	 * @return void
	 */
	public static function handle_send() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( self::ACTION ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ), 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validate() sanitizes each field.
		$input  = wp_unslash( $_POST );
		$input  = is_array( $input ) ? $input : array();
		$valid  = self::validate( $input );
		$result = array(
			'status'       => 'error',
			'name'         => isset( $input['name'] ) && is_string( $input['name'] ) ? sanitize_text_field( $input['name'] ) : '',
			'email'        => isset( $input['email'] ) && is_string( $input['email'] ) ? sanitize_email( $input['email'] ) : '',
			'message'      => isset( $input['message'] ) && is_string( $input['message'] ) ? sanitize_textarea_field( $input['message'] ) : '',
			'include_shop' => ! empty( $input['include_shop'] ),
		);
		if ( ! $valid['ok'] ) {
			$result['field'] = $valid['field'];
			$result['error'] = $valid['error'];
		} else {
			$sent = self::send( self::payload( $valid ) );
			if ( true === $sent ) {
				// Keep no copy of the message once it has gone.
				$result = array(
					'status' => 'sent',
					'email'  => $valid['email'],
				);
			} else {
				$result['field'] = '';
				$result['error'] = $sent;
			}
		}
		// The typed text is kept only so it is not lost after a failed send, for 10 minutes.
		set_transient( self::RESULT . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::box_url() );
		exit;
	}

	/**
	 * The result of the last send for this user, read once.
	 *
	 * @return array<mixed>
	 */
	private static function take_result() {
		$key    = self::RESULT . get_current_user_id();
		$result = get_transient( $key );
		if ( false !== $result ) {
			delete_transient( $key );
		}
		return is_array( $result ) ? $result : array();
	}

	/**
	 * One text field of a stored result, or ''.
	 *
	 * @param array<mixed> $result Stored result.
	 * @param string       $key    Field.
	 * @return string
	 */
	private static function text( array $result, $key ) {
		return isset( $result[ $key ] ) && is_string( $result[ $key ] ) ? $result[ $key ] : '';
	}

	/**
	 * The box at the end of the Overview tab.
	 *
	 * @return void
	 */
	public static function render() {
		$result = self::take_result();
		$user   = wp_get_current_user();
		$status = self::text( $result, 'status' );
		$field  = self::text( $result, 'field' );
		$error  = self::text( $result, 'error' );
		$sentto = self::text( $result, 'email' );
		$name   = isset( $result['name'] ) ? self::text( $result, 'name' ) : $user->display_name;
		$email  = isset( $result['email'] ) && 'sent' !== $status ? $sentto : $user->user_email;
		$text   = 'sent' !== $status ? self::text( $result, 'message' ) : '';
		$shop   = isset( $result['include_shop'] ) ? (bool) $result['include_shop'] : true;
		$pro    = Shopproof_Pro_Info::pro_active();
		?>
		<div class="shopproof-card shopproof-contact" id="shopproof-contact">
			<h2><?php esc_html_e( 'Help and contact', 'shopproof' ); ?></h2>
			<p>
				<?php esc_html_e( 'Step-by-step guides:', 'shopproof' ); ?>
				<?php echo wp_kses_post( self::external( self::HELP_URL, 'shopproof.app/help' ) ); ?>
				|
				<?php echo wp_kses_post( self::external( self::FORUM_URL, __( 'Support forum on WordPress.org', 'shopproof' ) ) ); ?>
			</p>
			<?php if ( 'sent' === $status ) : ?>
				<div class="notice notice-success inline" role="status"><p>
					<?php
					/* translators: %s: the merchant's email address */
					echo esc_html( sprintf( $pro ? __( 'Thank you, your message is on its way. We answer within 1 working day, to %s.', 'shopproof' ) : __( 'Thank you, your message is on its way. We answer within 2 working days, to %s.', 'shopproof' ), $sentto ) );
					?>
				</p></div>
			<?php elseif ( 'error' === $status && '' === $field ) : ?>
				<div class="notice notice-error inline" role="alert"><p>
					<?php echo esc_html( $error ); ?>
					<?php esc_html_e( 'Your message is still in the form below. You can try again, or send it by email instead:', 'shopproof' ); ?>
					<a href="<?php echo esc_url( self::mailto( $text ), array( 'mailto' ) ); ?>"><?php esc_html_e( 'Open it in an email', 'shopproof' ); ?></a>
				</p></div>
			<?php endif; ?>
			<h3><?php esc_html_e( 'Send us a message', 'shopproof' ); ?></h3>
			<p>
				<?php
				if ( $pro ) {
					esc_html_e( 'Questions, a problem or an idea? Write to us here. As a Shopproof Pro customer you get an answer within 1 working day.', 'shopproof' );
				} else {
					esc_html_e( 'Questions, a problem or an idea? Write to us here. We read every message ourselves.', 'shopproof' );
				}
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="shopproof-contact__form" novalidate>
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
				<?php wp_nonce_field( self::ACTION ); ?>
				<p>
					<label for="shopproof-contact-name"><?php esc_html_e( 'Your name (optional)', 'shopproof' ); ?></label><br />
					<input type="text" class="regular-text" id="shopproof-contact-name" name="name" maxlength="100" autocomplete="name" value="<?php echo esc_attr( $name ); ?>" />
				</p>
				<p>
					<label for="shopproof-contact-email"><?php esc_html_e( 'Your email address, for our answer', 'shopproof' ); ?></label><br />
					<input type="email" class="regular-text" id="shopproof-contact-email" name="email" required maxlength="254" autocomplete="email" value="<?php echo esc_attr( $email ); ?>"<?php echo 'email' === $field ? ' aria-invalid="true" aria-describedby="shopproof-contact-email-error"' : ''; ?> />
					<?php if ( 'email' === $field ) : ?>
						<br /><span class="shopproof-contact__error" id="shopproof-contact-email-error"><?php echo esc_html( $error ); ?></span>
					<?php endif; ?>
				</p>
				<p>
					<label for="shopproof-contact-message"><?php esc_html_e( 'Your message', 'shopproof' ); ?></label><br />
					<textarea class="large-text" id="shopproof-contact-message" name="message" rows="6" required maxlength="<?php echo esc_attr( (string) self::MAX_LENGTH ); ?>"<?php echo 'message' === $field ? ' aria-invalid="true" aria-describedby="shopproof-contact-message-error"' : ''; ?>><?php echo esc_textarea( $text ); ?></textarea>
					<?php if ( 'message' === $field ) : ?>
						<span class="shopproof-contact__error" id="shopproof-contact-message-error"><?php echo esc_html( $error ); ?></span>
					<?php endif; ?>
				</p>
				<p>
					<label>
						<input type="checkbox" name="include_shop" value="1"<?php checked( $shop ); ?> />
						<?php
						/* translators: %s: the shop's web address, for example "myshop.com" */
						echo esc_html( sprintf( __( 'Include my shop address (%s), so you can look at the problem', 'shopproof' ), self::shop() ) );
						?>
					</label>
				</p>
				<p class="description">
					<?php esc_html_e( 'When you press Send, your site sends your name, email address and message, the shop address if ticked, and the version numbers below to shopproof.app. It reaches us as an email to support@shopproof.app and we use it only to answer you. Please leave out customer details.', 'shopproof' ); ?>
					<?php echo wp_kses_post( self::external( self::PRIVACY_URL, __( 'Privacy notice', 'shopproof' ) ) ); ?>
				</p>
				<p class="description"><?php echo esc_html( implode( ', ', self::details() ) ); ?></p>
				<?php submit_button( __( 'Send message', 'shopproof' ), 'primary', 'submit', false ); ?>
			</form>
			<p>
				<?php esc_html_e( 'Rather use your own email?', 'shopproof' ); ?>
				<a href="<?php echo esc_url( self::mailto(), array( 'mailto' ) ); ?>"><code><?php echo esc_html( self::EMAIL ); ?></code></a>
				<button type="button" class="button button-small shopproof-contact__copy" hidden data-copy="<?php echo esc_attr( self::EMAIL ); ?>" data-done="<?php esc_attr_e( 'Address copied.', 'shopproof' ); ?>"><?php esc_html_e( 'Copy address', 'shopproof' ); ?></button>
				<span class="shopproof-contact__copied" role="status"></span>
			</p>
			<p class="description"><?php esc_html_e( 'Shopproof gives technical help. It is not legal advice.', 'shopproof' ); ?></p>
		</div>
		<?php
	}

	/**
	 * The sidebar of the WordPress Help panel at the top right of the Shopproof page.
	 *
	 * @return string HTML.
	 */
	public static function help_sidebar() {
		return '<p><strong>' . esc_html__( 'Help and contact', 'shopproof' ) . '</strong></p>'
			. '<p><a href="' . esc_url( self::box_url() ) . '">' . esc_html__( 'Send us a message', 'shopproof' ) . '</a></p>'
			. '<p>' . self::external( self::HELP_URL, __( 'Guides', 'shopproof' ) ) . '</p>'
			. '<p>' . self::external( self::FORUM_URL, __( 'Support forum', 'shopproof' ) ) . '</p>'
			. '<p>' . esc_html__( 'Shopproof gives technical help. It is not legal advice.', 'shopproof' ) . '</p>';
	}
}
