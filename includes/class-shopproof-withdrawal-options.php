<?php
/**
 * Withdrawal options on the Shopproof page: the period, the contact email, where the link shows,
 * which form fields are required, the extra information field and products excluded from
 * withdrawal, and the wording of the withdrawal link and confirm button. The email texts
 * themselves are edited in WooCommerce > Settings > Emails.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin form and save handler for the withdrawal options.
 */
class Shopproof_Withdrawal_Options {

	const ACTION = 'shopproof_withdrawal_options';
	const ANCHOR = 'shopproof-withdrawal-options';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		}
	}

	/**
	 * Where to go back to after saving. Filtered so the page layout can send it to the right tab.
	 *
	 * @param string $notice Notice key.
	 * @return string
	 */
	public static function back_url( $notice ) {
		$url = Shopproof_Admin::url( 'withdrawal', array( 'shopproof_notice' => $notice ) ) . '#' . self::ANCHOR;
		/**
		 * Address the withdrawal options form returns to after saving.
		 *
		 * @param string $url    Address.
		 * @param string $notice Notice key.
		 */
		return (string) apply_filters( 'shopproof_withdrawal_options_back_url', $url, $notice );
	}

	/**
	 * Save the options.
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::ACTION );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
		$text  = static function ( string $key ) {
			return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		};
		$list  = static function ( string $key ) {
			$raw = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value goes through sanitize_key() below.
			return array_values( array_map( 'sanitize_key', array_filter( $raw, 'is_string' ) ) );
		};
		$types = $list( 'shopproof_excluded_types' );
		$cats  = array_map( 'absint', $list( 'shopproof_excluded_cats' ) );
		$email = $text( 'shopproof_contact_email' );
		$words = $text( 'shopproof_button_wording' );
		// Own text needs both texts and the "I understand" tick; without them the wording stays.
		$own_problem = '';
		if ( Shopproof_Settings::WORDING_CUSTOM === $words ) {
			if ( '' === trim( $text( 'shopproof_custom_withdraw' ) ) || '' === trim( $text( 'shopproof_custom_confirm' ) ) ) {
				$own_problem = 'options_custom_empty';
			} elseif ( empty( $_POST['shopproof_custom_ack'] ) ) {
				$own_problem = 'options_custom_ack';
			}
		}
		$stored   = Shopproof_Settings::all();
		$live_own = Shopproof_Settings::WORDING_CUSTOM === $stored['button_wording'];
		Shopproof_Settings::save(
			array(
				'withdrawal_days' => $text( 'shopproof_withdrawal_days' ),
				'contact_email'   => $email,
				'footer_scope'    => $text( 'shopproof_footer_scope' ),
				'account_link'    => ! empty( $_POST['shopproof_account_link'] ),
				'float_button'    => $text( 'shopproof_float_button' ),
				'require_order'   => ! empty( $_POST['shopproof_require_order'] ),
				'require_date'    => ! empty( $_POST['shopproof_require_date'] ),
				'details_field'   => $text( 'shopproof_details_field' ),
				'excluded_types'  => $types,
				'excluded_cats'   => $cats,
				'exclusion_note'  => $text( 'shopproof_exclusion_note' ),
				// While the shop's own wording is live, a saved text goes live at once, so changed
				// texts need the tick; otherwise they are kept as a draft and not used.
				'custom_withdraw' => '' !== $own_problem && $live_own ? $stored['custom_withdraw'] : $text( 'shopproof_custom_withdraw' ),
				'custom_confirm'  => '' !== $own_problem && $live_own ? $stored['custom_confirm'] : $text( 'shopproof_custom_confirm' ),
				'button_wording'  => '' === $own_problem ? $words : '',
				'credit_line'     => ! empty( $_POST['shopproof_credit_line'] ),
			)
		);
		// phpcs:enable
		$notice = '' !== $email && ! is_email( $email ) ? 'options_bad_email' : 'options_saved';
		$notice = '' !== $own_problem ? $own_problem : $notice;
		wp_safe_redirect( self::back_url( $notice ) );
		exit;
	}

	/**
	 * Link to the withdrawal emails in WooCommerce's email settings.
	 *
	 * @param string $email_class Email class.
	 * @return string
	 */
	public static function email_settings_url( $email_class = 'Shopproof_Email_Withdrawal_Received' ) {
		return admin_url( 'admin.php?page=wc-settings&tab=email&section=' . strtolower( $email_class ) );
	}

	/**
	 * The form.
	 *
	 * @param string $notice Notice key from the address.
	 * @return void
	 */
	public static function render( $notice = '' ) {
		$settings = Shopproof_Settings::all();
		$cats     = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		$cats     = is_array( $cats ) ? $cats : array();
		?>
		<h2 id="<?php echo esc_attr( self::ANCHOR ); ?>"><?php esc_html_e( 'Withdrawal options', 'shopproof' ); ?></h2>
		<?php if ( 'options_saved' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Withdrawal options saved.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'options_bad_email' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'Saved, but the contact email is not valid. Check it and save again. Until then, withdrawals go to your WooCommerce sender address.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'options_custom_ack' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'Your own button text is not in use yet. Tick "I understand" under the warning and save again. Your other options are saved.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'options_custom_empty' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'Your own button text is not in use yet. Fill in both texts and save again. Your other options are saved.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<p>
			<?php esc_html_e( 'Change these to fit how your shop works. The defaults suit most shops.', 'shopproof' ); ?>
			<?php
			printf(
				/* translators: %s: link to WooCommerce email settings */
				esc_html__( 'To change the text of the withdrawal emails, go to %s.', 'shopproof' ),
				'<a href="' . esc_url( self::email_settings_url() ) . '">' . esc_html__( 'WooCommerce > Settings > Emails', 'shopproof' ) . '</a>'
			);
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<?php wp_nonce_field( self::ACTION ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Button wording', 'shopproof' ); ?></th>
					<td>
						<?php self::render_wording(); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-withdrawal-days"><?php esc_html_e( 'Withdrawal period', 'shopproof' ); ?></label></th>
					<td>
						<input type="number" id="shopproof-withdrawal-days" name="shopproof_withdrawal_days" value="<?php echo esc_attr( (string) $settings['withdrawal_days'] ); ?>" min="<?php echo esc_attr( (string) Shopproof_Settings::MIN_DAYS ); ?>" max="<?php echo esc_attr( (string) Shopproof_Settings::MAX_DAYS ); ?>" step="1" class="small-text" aria-describedby="shopproof-withdrawal-days-help" /> <?php esc_html_e( 'days', 'shopproof' ); ?>
						<p class="description" id="shopproof-withdrawal-days-help"><?php esc_html_e( 'Enter how many days customers have to withdraw. The law asks for at least 14 days after delivery. If you give more days, the form and the deadline clock show them. Refunds are still due within 14 days.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-contact-email"><?php esc_html_e( 'Contact email', 'shopproof' ); ?></label></th>
					<td>
						<input type="email" id="shopproof-contact-email" name="shopproof_contact_email" value="<?php echo esc_attr( $settings['contact_email'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( Shopproof_Settings::shop_email() ); ?>" aria-describedby="shopproof-contact-email-help" />
						<p class="description" id="shopproof-contact-email-help"><?php esc_html_e( 'Enter the address that should get each withdrawal. Customer replies also go here. Leave it empty to use your WooCommerce sender address.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Your withdrawal policy', 'shopproof' ); ?></th>
					<td>
						<?php Shopproof_Policy_Match::render(); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Footer link shows', 'shopproof' ); ?></th>
					<td>
						<fieldset aria-describedby="shopproof-footer-scope-help">
							<legend class="screen-reader-text"><?php esc_html_e( 'Footer link shows', 'shopproof' ); ?></legend>
							<label><input type="radio" name="shopproof_footer_scope" value="all" <?php checked( 'all', $settings['footer_scope'] ); ?> /> <?php esc_html_e( 'On every page (recommended)', 'shopproof' ); ?></label><br />
							<label><input type="radio" name="shopproof_footer_scope" value="shop" <?php checked( 'shop', $settings['footer_scope'] ); ?> /> <?php esc_html_e( 'Only on shop pages: shop, products, cart, checkout and account', 'shopproof' ); ?></label>
							<p class="description" id="shopproof-footer-scope-help"><?php esc_html_e( 'Choose every page if you are unsure. The law asks that customers can always find the withdrawal link. This only applies when the footer link is on.', 'shopproof' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Floating button', 'shopproof' ); ?></th>
					<td>
						<fieldset aria-describedby="shopproof-float-button-help">
							<legend class="screen-reader-text"><?php esc_html_e( 'Floating button', 'shopproof' ); ?></legend>
							<label><input type="radio" name="shopproof_float_button" value="off" <?php checked( 'off', $settings['float_button'] ); ?> /> <?php esc_html_e( 'Off (recommended)', 'shopproof' ); ?></label><br />
							<label><input type="radio" name="shopproof_float_button" value="right" <?php checked( 'right', $settings['float_button'] ); ?> /> <?php esc_html_e( 'Bottom right corner', 'shopproof' ); ?></label><br />
							<label><input type="radio" name="shopproof_float_button" value="left" <?php checked( 'left', $settings['float_button'] ); ?> /> <?php esc_html_e( 'Bottom left corner', 'shopproof' ); ?></label>
							<p class="description" id="shopproof-float-button-help"><?php esc_html_e( 'Optional: a small withdrawal button in a corner of every page, in your theme\'s button style, in addition to the footer link. It steps aside while the footer link is on screen, never shows on the checkout or the withdrawal page and leaves room at the bottom of the page, so it never hides your content for good.', 'shopproof' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Account link', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_account_link" value="1" <?php checked( $settings['account_link'] ); ?> /> <?php esc_html_e( 'Show the withdrawal link in My Account and on order pages', 'shopproof' ); ?></label>
						<p class="description"><?php esc_html_e( 'Logged-in customers see the link next to each order. The form then opens with that order filled in.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Required fields', 'shopproof' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Required fields', 'shopproof' ); ?></legend>
							<p><?php esc_html_e( 'Name and email address are always required. The customer needs them to get the confirmation email.', 'shopproof' ); ?></p>
							<label><input type="checkbox" name="shopproof_require_order" value="1" <?php checked( $settings['require_order'] ); ?> aria-describedby="shopproof-require-order-help" /> <?php esc_html_e( 'Order number', 'shopproof' ); ?></label>
							<p class="description" id="shopproof-require-order-help"><strong><?php esc_html_e( 'Not recommended.', 'shopproof' ); ?></strong> <?php esc_html_e( 'Leave this off. A customer without the order number could not withdraw, and the law does not allow extra hurdles. Shopproof finds the order from the email address instead.', 'shopproof' ); ?></p>
							<label><input type="checkbox" name="shopproof_require_date" value="1" <?php checked( $settings['require_date'] ); ?> /> <?php esc_html_e( 'Order date', 'shopproof' ); ?></label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Additional information field', 'shopproof' ); ?></th>
					<td>
						<fieldset aria-describedby="shopproof-details-help">
							<legend class="screen-reader-text"><?php esc_html_e( 'Additional information field', 'shopproof' ); ?></legend>
							<label><input type="radio" name="shopproof_details_field" value="off" <?php checked( 'off', $settings['details_field'] ); ?> /> <?php esc_html_e( 'Off', 'shopproof' ); ?></label><br />
							<label><input type="radio" name="shopproof_details_field" value="optional" <?php checked( 'optional', $settings['details_field'] ); ?> /> <?php esc_html_e( 'Optional', 'shopproof' ); ?></label><br />
							<label><input type="radio" name="shopproof_details_field" value="required" <?php checked( 'required', $settings['details_field'] ); ?> /> <?php esc_html_e( 'Required', 'shopproof' ); ?></label>
							<p class="description" id="shopproof-details-help"><?php esc_html_e( 'Adds a text box where customers can tell you more. The form says that a reason is not needed.', 'shopproof' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Excluded products', 'shopproof' ); ?></th>
					<td>
						<fieldset aria-describedby="shopproof-excluded-help">
							<legend class="screen-reader-text"><?php esc_html_e( 'Product types excluded from withdrawal', 'shopproof' ); ?></legend>
							<?php foreach ( Shopproof_Settings::excluded_type_names() as $type => $label ) : ?>
								<label><input type="checkbox" name="shopproof_excluded_types[]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, $settings['excluded_types'], true ) ); ?> /> <?php echo esc_html( $label ); ?></label><br />
							<?php endforeach; ?>
						</fieldset>
						<?php if ( array() !== $cats ) : ?>
							<fieldset style="margin-top:1em;max-height:12em;overflow:auto" aria-describedby="shopproof-excluded-help">
								<legend><?php esc_html_e( 'Categories', 'shopproof' ); ?></legend>
								<?php foreach ( $cats as $cat ) : ?>
									<?php
									if ( ! $cat instanceof WP_Term ) {
										continue;
									}
									?>
									<label><input type="checkbox" name="shopproof_excluded_cats[]" value="<?php echo esc_attr( (string) $cat->term_id ); ?>" <?php checked( in_array( (int) $cat->term_id, $settings['excluded_cats'], true ) ); ?> /> <?php echo esc_html( $cat->name ); ?></label><br />
								<?php endforeach; ?>
							</fieldset>
						<?php endif; ?>
						<p class="description" id="shopproof-excluded-help"><?php esc_html_e( 'Tick only goods the law allows you to exclude, for example made-to-order goods, goods that spoil fast or opened hygiene goods. Customers still see these items on the form, with your explanation. Your copy of each withdrawal lists them, so you can check each case. Sub-categories are excluded too.', 'shopproof' ); ?></p>
						<p>
							<label for="shopproof-exclusion-note"><?php esc_html_e( 'Explanation shown to customers', 'shopproof' ); ?></label><br />
							<input type="text" id="shopproof-exclusion-note" name="shopproof_exclusion_note" value="<?php echo esc_attr( $settings['exclusion_note'] ); ?>" class="large-text" maxlength="300" placeholder="<?php echo esc_attr( Shopproof_Exclusions::default_note() ); ?>" />
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Shopproof credit', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_credit_line" value="1" <?php checked( $settings['credit_line'] ); ?> aria-describedby="shopproof-credit-line-help" /> <?php esc_html_e( 'Add a small "Withdrawal form by Shopproof" line at the very bottom of the confirmation email and the status page', 'shopproof' ); ?></label>
						<p class="description" id="shopproof-credit-line-help"><?php esc_html_e( 'Off unless you turn it on. Customers see it in their language, with a link to shopproof.app. The link has no tracking, and nothing is sent to Shopproof unless a customer clicks it.', 'shopproof' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save withdrawal options', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * Name of a language, for the wording choices.
	 *
	 * @param string $code Two-letter code.
	 * @return string
	 */
	private static function language_name( $code ) {
		$names = array(
			'de' => __( 'German', 'shopproof' ),
			'en' => __( 'English', 'shopproof' ),
			'fr' => __( 'French', 'shopproof' ),
			'it' => __( 'Italian', 'shopproof' ),
			'nl' => __( 'Dutch', 'shopproof' ),
		);
		return isset( $names[ $code ] ) ? $names[ $code ] : strtoupper( $code );
	}

	/**
	 * The wording picker: automatic, the reviewed wordings, or the shop's own text with a warning.
	 *
	 * @return void
	 */
	private static function render_wording() {
		$settings = Shopproof_Settings::all();
		$words    = $settings['button_wording'];
		$auto     = Shopproof_Settings::law_labels();
		$law      = Shopproof_Settings::country_labels();
		$pair     = static function ( string $withdraw, string $confirm ) {
			/* translators: 1: withdrawal link text, 2: confirm button text */
			return sprintf( __( 'Link: "%1$s". Button: "%2$s".', 'shopproof' ), $withdraw, $confirm );
		};
		?>
		<fieldset aria-describedby="shopproof-wording-help">
			<legend class="screen-reader-text"><?php esc_html_e( 'Button wording', 'shopproof' ); ?></legend>
			<p class="description" id="shopproof-wording-help"><?php esc_html_e( 'Choose the words on the withdrawal link and on the confirm button. The law sets these words for each country. Keep the automatic choice if you are unsure.', 'shopproof' ); ?></p>
			<label><input type="radio" name="shopproof_button_wording" value="<?php echo esc_attr( Shopproof_Settings::WORDING_AUTO ); ?>" <?php checked( Shopproof_Settings::WORDING_AUTO, $words ); ?> /> <?php esc_html_e( 'Automatic (recommended): the words for your country, in your shop\'s language.', 'shopproof' ); ?> <span lang="<?php echo esc_attr( $auto['language'] ); ?>"><?php echo esc_html( $pair( $auto['withdraw_button'], $auto['confirm_button'] ) ); ?></span></label><br />
			<?php foreach ( Shopproof_Settings::wording_choices() as $key => $choice ) : ?>
				<label><input type="radio" name="shopproof_button_wording" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $words ); ?> /> <?php echo esc_html( self::language_name( $choice['language'] ) . ': ' ); ?><span lang="<?php echo esc_attr( $choice['language'] ); ?>"><?php echo esc_html( $pair( $choice['withdraw_button'], $choice['confirm_button'] ) ); ?></span></label><br />
			<?php endforeach; ?>
			<label><input type="radio" name="shopproof_button_wording" value="<?php echo esc_attr( Shopproof_Settings::WORDING_CUSTOM ); ?>" <?php checked( Shopproof_Settings::WORDING_CUSTOM, $words ); ?> /> <?php esc_html_e( 'My own text', 'shopproof' ); ?></label>
			<div style="margin:0.5em 0 0 1.5em">
				<p>
					<label for="shopproof-custom-withdraw"><?php esc_html_e( 'Withdrawal link text', 'shopproof' ); ?></label><br />
					<input type="text" id="shopproof-custom-withdraw" name="shopproof_custom_withdraw" value="<?php echo esc_attr( $settings['custom_withdraw'] ); ?>" class="regular-text" maxlength="<?php echo esc_attr( (string) Shopproof_Settings::CUSTOM_MAX ); ?>" />
				</p>
				<p>
					<label for="shopproof-custom-confirm"><?php esc_html_e( 'Confirm button text', 'shopproof' ); ?></label><br />
					<input type="text" id="shopproof-custom-confirm" name="shopproof_custom_confirm" value="<?php echo esc_attr( $settings['custom_confirm'] ); ?>" class="regular-text" maxlength="<?php echo esc_attr( (string) Shopproof_Settings::CUSTOM_MAX ); ?>" />
				</p>
				<div class="notice notice-warning inline" id="shopproof-custom-warning">
					<p>
						<?php
						printf(
							/* translators: 1: legal withdrawal link text, 2: legal confirm button text */
							esc_html__( 'You are responsible for your own text. The law asks for the words "%1$s" and "%2$s", or words that are just as clear. A less clear text can lead to warning letters or fines. Shopproof cannot check your text. This is technical help, not legal advice.', 'shopproof' ),
							'<span lang="' . esc_attr( $law['language'] ) . '">' . esc_html( $law['withdraw_button'] ) . '</span>',
							'<span lang="' . esc_attr( $law['language'] ) . '">' . esc_html( $law['confirm_button'] ) . '</span>'
						);
						?>
					</p>
					<p><label><input type="checkbox" name="shopproof_custom_ack" value="1" aria-describedby="shopproof-custom-warning" <?php checked( Shopproof_Settings::WORDING_CUSTOM === $words ); ?> /> <?php esc_html_e( 'I understand', 'shopproof' ); ?></label></p>
				</div>
			</div>
		</fieldset>
		<?php
	}
}
