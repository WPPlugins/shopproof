<?php
/**
 * The "Product pages" and "Cart and checkout" tabs of the Shopproof page: settings for the
 * price and delivery notes, food information, bottle deposit, cart notes, checkout checkboxes
 * and the dispute statement.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin forms for the shop notes.
 */
class Shopproof_Notes_Admin {

	/**
	 * Settings groups and the tab each form is on.
	 */
	const GROUPS = array(
		'price'    => 'product_pages',
		'food'     => 'product_pages',
		'deposit'  => 'product_pages',
		'checkout' => 'checkout',
		'dispute'  => 'checkout',
		'reviews'  => 'product_pages',
	);

	/**
	 * Empty deposit rows shown under the saved ones.
	 */
	const EMPTY_ROWS = 2;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_post_shopproof_notes', array( __CLASS__, 'handle_save' ) );
		}
	}

	/**
	 * A posted text, unslashed, or ''.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private static function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked in handle_save(); Shopproof_Notes::clean() sanitizes.
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
	}

	/**
	 * A posted array, unslashed, or an empty one.
	 *
	 * @param string $key Field name.
	 * @return array<mixed>
	 */
	private static function posted_array( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked in handle_save(); Shopproof_Notes::clean() sanitizes.
		return isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : array();
	}

	/**
	 * The raw values of one settings group from the form.
	 *
	 * @param string $group Group key.
	 * @return array<mixed>
	 */
	public static function from_form( $group ) {
		switch ( $group ) {
			case 'price':
				return array(
					'on'            => '' !== self::posted( 'shopproof_price_on' ),
					'tax'           => self::posted( 'shopproof_price_tax' ),
					'small_text'    => self::posted( 'shopproof_price_small_text' ),
					'shipping'      => self::posted( 'shopproof_price_shipping' ),
					'shipping_page' => self::posted( 'shopproof_price_shipping_page' ),
					'delivery'      => self::posted_array( 'shopproof_delivery' ),
					'import'        => self::posted( 'shopproof_price_import' ),
				);
			case 'food':
				return array( 'business' => self::posted( 'shopproof_food_business' ) );
			case 'deposit':
				return array(
					'types'    => array_values( array_filter( self::posted_array( 'shopproof_deposit' ), 'is_array' ) ),
					'in_price' => 'in_price' === self::posted( 'shopproof_deposit_mode' ),
					'tax'      => self::posted( 'shopproof_deposit_tax' ),
				);
			case 'checkout':
				return array(
					'descriptions'    => '' !== self::posted( 'shopproof_descriptions' ),
					'digital'         => '' !== self::posted( 'shopproof_digital_consent' ),
					'order_button'    => '' !== self::posted( 'shopproof_order_button' ),
					'delivery_line'   => '' !== self::posted( 'shopproof_delivery_line' ),
					'delivery_note'   => self::posted( 'shopproof_delivery_note' ),
					'services'        => self::posted( 'shopproof_service_consent' ),
					'boxes'           => array_values( array_filter( self::posted_array( 'shopproof_boxes' ), 'is_string' ) ),
					'withdrawal_page' => self::posted( 'shopproof_withdrawal_policy_page' ),
					'custom'          => self::posted_array( 'shopproof_custom' ),
					'scope'           => self::posted_array( 'shopproof_custom_scope' ),
					'tags'            => self::posted_array( 'shopproof_custom_tag' ),
					'legal_emails'    => array_values( array_filter( self::posted_array( 'shopproof_legal_emails' ), 'is_string' ) ),
				);
			case 'reviews':
				return array(
					'choice' => self::posted( 'shopproof_reviews_choice' ),
					'how'    => self::posted( 'shopproof_reviews_how' ),
				);
			default:
				return array(
					'choice' => self::posted( 'shopproof_dispute_choice' ),
					'board'  => self::posted( 'shopproof_dispute_board' ),
					'url'    => self::posted( 'shopproof_dispute_url' ),
					'pasted' => '' !== self::posted( 'shopproof_dispute_pasted' ),
				);
		}//end switch
	}

	/**
	 * A text from form values, or ''.
	 *
	 * @param array<mixed> $from Values.
	 * @param string       $key  Key.
	 * @return string
	 */
	private static function str( array $from, $key ) {
		return isset( $from[ $key ] ) && ( is_string( $from[ $key ] ) || is_int( $from[ $key ] ) || is_float( $from[ $key ] ) ) ? (string) $from[ $key ] : '';
	}

	/**
	 * A list from form values, or an empty one.
	 *
	 * @param array<mixed> $from Values.
	 * @param string       $key  Key.
	 * @return array<mixed>
	 */
	private static function arr( array $from, $key ) {
		return isset( $from[ $key ] ) && is_array( $from[ $key ] ) ? $from[ $key ] : array();
	}

	/**
	 * A country's name in the admin language.
	 *
	 * @param string $code Two letter code.
	 * @return string
	 */
	private static function country_name( $code ) {
		$names = function_exists( 'WC' ) ? WC()->countries->get_countries() : array();
		return isset( $names[ $code ] ) && is_string( $names[ $code ] ) ? html_entity_decode( $names[ $code ], ENT_QUOTES, 'UTF-8' ) : $code;
	}

	/**
	 * Save one form.
	 *
	 * @return void
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( 'shopproof_notes' );
		$group = sanitize_key( self::posted( 'shopproof_group' ) );
		if ( ! isset( self::GROUPS[ $group ] ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		$pasted = Shopproof_Notes::all()['dispute']['pasted'];
		$errors = Shopproof_Notes::save( $group, self::from_form( $group ) );
		if ( 'price' === $group && '' !== self::posted( 'shopproof_prefer_price_notes_shown' ) ) {
			Shopproof_Settings::save( array( 'prefer_price_notes' => '' !== self::posted( 'shopproof_prefer_price_notes' ) ) );
		}
		$args = array( 'shopproof_notice' => array() === $errors ? $group . '_saved' : 'notes_invalid' );
		if ( 'dispute' === $group && array() === $errors && $pasted && ! Shopproof_Notes::all()['dispute']['pasted'] && '' !== self::posted( 'shopproof_dispute_pasted' ) ) {
			$args['shopproof_notice'] = 'dispute_retick';
		}
		if ( array() !== $errors ) {
			$args['shopproof_errors'] = implode( ',', $errors );
			// Keep what the shop typed for one round trip, so a typo does not wipe the form.
			set_transient( 'shopproof_notes_draft_' . get_current_user_id(), array( $group => self::from_form( $group ) ), 300 );
		}
		wp_safe_redirect( Shopproof_Admin::url( self::GROUPS[ $group ], $args ) . '#shopproof-' . $group );
		exit;
	}

	/**
	 * The settings to fill the forms with: the saved ones, or after a failed save what was typed.
	 *
	 * @return array<string,array<mixed>>
	 */
	private static function values() {
		$saved = Shopproof_Notes::all();
		$draft = get_transient( 'shopproof_notes_draft_' . get_current_user_id() );
		if ( is_array( $draft ) ) {
			delete_transient( 'shopproof_notes_draft_' . get_current_user_id() );
			foreach ( $draft as $group => $values ) {
				if ( isset( $saved[ $group ] ) && is_array( $values ) ) {
					$saved[ $group ] = array_merge( $saved[ $group ], $values );
				}
			}
		}
		return $saved;
	}

	/**
	 * Messages for the fields a save refused.
	 *
	 * @return list<string>
	 */
	private static function error_messages() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$raw  = isset( $_GET['shopproof_errors'] ) && is_string( $_GET['shopproof_errors'] ) ? sanitize_text_field( wp_unslash( $_GET['shopproof_errors'] ) ) : '';
		$list = array();
		foreach ( array_filter( explode( ',', $raw ) ) as $code ) {
			$parts = explode( '.', $code );
			$row   = isset( $parts[1] ) && is_numeric( $parts[1] ) ? (int) $parts[1] : 0;
			$field = end( $parts );
			if ( 'deposit' === $parts[0] && 'max' === $field ) {
				/* translators: %d: the most deposit types */
				$list[] = sprintf( __( 'You can set up to %d deposit types.', 'shopproof' ), Shopproof_Notes::MAX_DEPOSIT );
			} elseif ( 'deposit' === $parts[0] ) {
				$what = array(
					'code'    => __( 'a code that no other row uses, for example de-single', 'shopproof' ),
					'amount'  => __( 'an amount between 0.01 and 100', 'shopproof' ),
					'country' => __( 'the country where the deposit applies', 'shopproof' ),
				);
				/* translators: 1: row number, 2: what is missing */
				$list[] = sprintf( __( 'Deposit row %1$d needs %2$s.', 'shopproof' ), $row, isset( $what[ $field ] ) ? $what[ $field ] : $field );
			} elseif ( 'reviews' === $parts[0] && 'how' === $field ) {
				$list[] = __( 'Describe how you check reviews in your own words, or choose one of the other answers.', 'shopproof' );
			} elseif ( 'tag' === $field ) {
				$list[] = __( 'An own checkbox is set to show only with tagged products, but has no tag. Enter the tag, or choose "every order".', 'shopproof' );
			} elseif ( 'url' === $field ) {
				$list[] = __( 'The board\'s website must be a full address starting with https://.', 'shopproof' );
			} elseif ( 'board' === $field ) {
				$list[] = __( 'Enter the name of the arbitration board.', 'shopproof' );
			}
		}//end foreach
		return $list;
	}

	/**
	 * The notice after a save.
	 *
	 * @param string $notice Notice key.
	 * @param string $group  The form's group.
	 * @return void
	 */
	private static function notice( $notice, $group ) {
		if ( $group . '_saved' === $notice ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved.', 'shopproof' ) . '</p></div>';
		} elseif ( 'dispute' === $group && 'dispute_retick' === $notice ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Saved. Your statement changed, so the text you pasted before is out of date. Copy the new text below into your terms and legal notice, then tick the box again.', 'shopproof' ) . '</p></div>';
		}
	}

	/**
	 * The opening of one settings form.
	 *
	 * @param string $group Group key.
	 * @return void
	 */
	private static function form_start( $group ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="shopproof_notes" /><input type="hidden" name="shopproof_group" value="' . esc_attr( $group ) . '" />';
		wp_nonce_field( 'shopproof_notes' );
	}

	/**
	 * A page picker.
	 *
	 * @param string $name     Field name and id.
	 * @param int    $selected Selected page.
	 * @return void
	 */
	private static function page_select( $name, $selected ) {
		wp_dropdown_pages(
			array(
				'name'              => esc_attr( $name ),
				'id'                => esc_attr( str_replace( '_', '-', $name ) ),
				'selected'          => absint( $selected ),
				'show_option_none'  => esc_html__( 'None', 'shopproof' ),
				'option_none_value' => '0',
			)
		);
	}

	/**
	 * Errors of a refused save, above the forms.
	 *
	 * @param string $notice Notice key.
	 * @return void
	 */
	private static function errors( $notice ) {
		if ( 'notes_invalid' !== $notice ) {
			return;
		}
		echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Nothing was saved. Please check:', 'shopproof' ) . '</p><ul>';
		foreach ( self::error_messages() as $message ) {
			echo '<li>' . esc_html( $message ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * The Product pages tab.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	public static function render_product_pages( $notice ) {
		$v = self::values();
		self::errors( $notice );
		self::render_price( $v['price'], $notice );
		self::render_unit_prices();
		Shopproof_Prior_Price::render_admin( $notice );
		self::render_green_claims();
		self::render_sales_tactics();
		self::render_food( $v['food'], $notice );
		self::render_deposit( $v['deposit'], $notice );
		self::render_reviews( $v['reviews'], $notice );
	}

	/**
	 * Price and delivery notes.
	 *
	 * @param array<mixed> $p      Values.
	 * @param string       $notice Notice key.
	 * @return void
	 */
	private static function render_price( array $p, $notice ) {
		$others = Shopproof_Compat::price_note_providers();
		?>
		<h2 id="shopproof-price"><?php esc_html_e( 'Price and delivery notes', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'German price rules (and many shops elsewhere) show "Incl. VAT, plus shipping" and the delivery time right below the price. Shopproof puts these notes there on every product page, in the language of the page.', 'shopproof' ); ?></p>
		<?php self::notice( $notice, 'price' ); ?>
		<?php self::form_start( 'price' ); ?>
		<table class="form-table" role="presentation">
			<?php if ( array() !== $others ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Other price notes', 'shopproof' ); ?></th>
				<td>
					<input type="hidden" name="shopproof_prefer_price_notes_shown" value="1" />
					<label><input type="checkbox" name="shopproof_prefer_price_notes" value="1" <?php checked( Shopproof_Settings::all()['prefer_price_notes'] ); ?> /> <?php esc_html_e( 'Show the Shopproof notes as well', 'shopproof' ); ?></label>
					<p class="description">
						<?php
						/* translators: %s: plugin names, for example "Germanized" */
						echo esc_html( sprintf( __( '%s already shows notes at the price. To avoid showing them twice, Shopproof hides its own while this box is not ticked.', 'shopproof' ), implode( ', ', $others ) ) );
						?>
					</p>
				</td>
			</tr>
			<?php endif; ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'VAT and shipping', 'shopproof' ); ?></th>
				<td>
					<label><input type="checkbox" name="shopproof_price_on" value="1" <?php checked( ! empty( $p['on'] ) ); ?> /> <?php esc_html_e( 'Show a VAT and shipping note below the price', 'shopproof' ); ?></label>
					<?php if ( Shopproof_Price_Notes::suffix_has_tax() ) : ?>
						<p class="description"><?php esc_html_e( 'Your WooCommerce price suffix already mentions tax, so Shopproof leaves out its own VAT words and shows only the shipping part.', 'shopproof' ); ?></p>
					<?php endif; ?>
					<fieldset style="margin-top:.5em">
						<legend class="screen-reader-text"><?php esc_html_e( 'VAT', 'shopproof' ); ?></legend>
						<label><input type="radio" name="shopproof_price_tax" value="incl" <?php checked( 'incl', $p['tax'] ); ?> /> <?php esc_html_e( 'Incl. VAT', 'shopproof' ); ?></label><br />
						<label><input type="radio" name="shopproof_price_tax" value="small" <?php checked( 'small', $p['tax'] ); ?> /> <?php esc_html_e( 'Small business: no VAT shown', 'shopproof' ); ?></label><br />
						<label for="shopproof-price-small-text" style="margin-inline-start:1.7em"><?php esc_html_e( 'Your own small business text (optional):', 'shopproof' ); ?></label>
						<input type="text" id="shopproof-price-small-text" name="shopproof_price_small_text" value="<?php echo esc_attr( self::str( $p, 'small_text' ) ); ?>" class="regular-text" placeholder="<?php echo esc_attr( Shopproof_Notes::t( 'notices.smallBusiness' ) ); ?>" /><br />
						<label><input type="radio" name="shopproof_price_tax" value="none" <?php checked( 'none', $p['tax'] ); ?> /> <?php esc_html_e( 'No VAT note', 'shopproof' ); ?></label>
					</fieldset>
					<fieldset style="margin-top:.5em">
						<legend class="screen-reader-text"><?php esc_html_e( 'Shipping', 'shopproof' ); ?></legend>
						<label><input type="radio" name="shopproof_price_shipping" value="plus" <?php checked( 'plus', $p['shipping'] ); ?> /> <?php esc_html_e( 'Plus shipping', 'shopproof' ); ?></label><br />
						<label><input type="radio" name="shopproof_price_shipping" value="free" <?php checked( 'free', $p['shipping'] ); ?> /> <?php esc_html_e( 'Free shipping', 'shopproof' ); ?></label><br />
						<label><input type="radio" name="shopproof_price_shipping" value="none" <?php checked( 'none', $p['shipping'] ); ?> /> <?php esc_html_e( 'No shipping note', 'shopproof' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="shopproof-price-shipping-page"><?php esc_html_e( 'Shipping costs page', 'shopproof' ); ?></label></th>
				<td>
					<?php self::page_select( 'shopproof_price_shipping_page', (int) self::str( $p, 'shipping_page' ) ); ?>
					<p class="description"><?php esc_html_e( '"Plus shipping" links to this page, so shoppers can see the costs before they buy.', 'shopproof' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="shopproof-delivery-default"><?php esc_html_e( 'Delivery time', 'shopproof' ); ?></label></th>
				<td>
					<input type="text" id="shopproof-delivery-default" name="shopproof_delivery[default]" value="<?php echo esc_attr( self::str( self::arr( $p, 'delivery' ), 'default' ) ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'For example: 2 to 4 working days', 'shopproof' ); ?>" />
					<p class="description"><?php esc_html_e( 'Shown below the price on every product, unless the product has its own delivery time (product editor, Shipping). Leave empty to show none.', 'shopproof' ); ?></p>
					<details style="margin-top:.5em">
						<summary><?php esc_html_e( 'Different delivery times by country', 'shopproof' ); ?></summary>
						<p class="description"><?php esc_html_e( 'Used for shoppers whose shipping country is known, for example once they entered it in the cart.', 'shopproof' ); ?></p>
						<?php
						foreach ( self::selling_countries() as $code ) :
							$id = 'shopproof-delivery-' . strtolower( $code );
							?>
							<p><label for="<?php echo esc_attr( $id ); ?>" style="display:inline-block;min-width:10em"><?php echo esc_html( self::country_name( $code ) ); ?></label>
							<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( 'shopproof_delivery[' . $code . ']' ); ?>" value="<?php echo esc_attr( self::str( self::arr( $p, 'delivery' ), $code ) ); ?>" class="regular-text" /></p>
						<?php endforeach; ?>
					</details>
				</td>
			</tr>
			<tr id="shopproof-import">
				<th scope="row"><?php esc_html_e( 'Shipping from outside the EU', 'shopproof' ); ?></th>
				<td>
					<fieldset aria-describedby="shopproof-import-help">
						<legend class="screen-reader-text"><?php esc_html_e( 'Import charges', 'shopproof' ); ?></legend>
						<?php
						$import  = self::str( $p, 'import' );
						$choices = array(
							''         => __( 'My goods ship from inside the EU, show nothing', 'shopproof' ),
							'checkout' => __( 'Import VAT and customs are paid at checkout (IOSS or delivered duty paid)', 'shopproof' ),
							'delivery' => __( 'Import VAT, customs or carrier fees may be due on delivery', 'shopproof' ),
						);
						foreach ( $choices as $value => $label ) :
							?>
							<label style="display:block;margin-bottom:.3em"><input type="radio" name="shopproof_price_import" value="<?php echo esc_attr( $value ); ?>" <?php checked( $import, $value ); ?> /> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</fieldset>
					<p class="description" id="shopproof-import-help"><?php esc_html_e( 'If your goods ship from outside the EU, for example from a dropshipping supplier, shoppers in the EU must know before they buy whether import VAT or customs charges are due on delivery. One line in the shopper\'s language shows below the price, in the cart and at the top of the checkout. Shoppers known to be outside the EU and EEA do not see it.', 'shopproof' ); ?></p>
					<?php if ( '' !== $import && '' === trim( self::str( self::arr( $p, 'delivery' ), 'default' ) ) ) : ?>
						<p class="description shopproof-warning"><?php esc_html_e( 'Goods from outside the EU often take longer. Set a default delivery time above so shoppers see it before they buy.', 'shopproof' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<p class="description"><?php esc_html_e( 'For used goods, tick "Margin scheme" or fill "Known defects" in the product editor, General panel. Both show below the price. Advanced: to place the notes yourself, use the shortcode [shopproof_price_notes].', 'shopproof' ); ?></p>
		<?php submit_button( __( 'Save price and delivery notes', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * Unit prices: what Shopproof shows, and products that look sold by weight or volume but
	 * have no contents (same check as the Shopify app).
	 *
	 * @return void
	 */
	private static function render_unit_prices() {
		?>
		<h2 id="shopproof-unit-prices"><?php esc_html_e( 'Unit prices', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Goods sold by weight, volume, length or area need a price per unit, such as per kg or per litre (Grundpreis). Fill in "Contents (unit price)" in the product editor, below the price, or on each variation. Shopproof then shows the price per kg, l, m, m² or m³ right below the price.', 'shopproof' ); ?></p>
		<?php
		if ( ! Shopproof_Price_Notes::active() ) {
			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s: plugin names, for example "Germanized" */
					__( '%s shows its own unit prices, so Shopproof does not show or check them. Fill them in there, or tick "Show the Shopproof notes as well" above.', 'shopproof' ),
					implode( ', ', Shopproof_Compat::price_note_providers() )
				)
			) . '</p>';
			return;
		}
		$check = Shopproof_Unit_Prices::gaps();
		if ( '' !== $check['error'] ) {
			echo '<div class="notice notice-error inline"><p><strong>' . esc_html__( 'Not checked', 'shopproof' ) . '</strong> ' . esc_html(
				sprintf(
					/* translators: %s: the database error */
					__( 'Shopproof could not read your products from the database, so it does not know which ones still need a unit price. Reason: %s. Open the page again later; if this stays, ask your host to check the database.', 'shopproof' ),
					$check['error']
				)
			) . '</p></div>';
			return;
		}
		$scope = ! $check['complete']
			/* translators: 1: number of products checked so far, 2: number of published products */
			? sprintf( __( 'Checked %1$d of %2$d products so far; the check pauses after a few seconds so this page stays quick. Open the page again to check the next products.', 'shopproof' ), $check['checked'], $check['total'] )
			/* translators: %d: number of products */
			: sprintf( _n( 'Checked %d product.', 'Checked all %d products.', $check['checked'], 'shopproof' ), $check['checked'] );
		if ( array() === $check['gaps'] ) {
			echo '<p>' . esc_html( $scope . ' ' . __( 'None looks sold by weight or volume without a unit price.', 'shopproof' ) ) . '</p>';
			return;
		}
		$count = count( $check['gaps'] );
		echo '<div class="notice notice-warning inline"><p><strong>' . esc_html(
			/* translators: %d: number of products or variations */
			sprintf( _n( '%d without a unit price', '%d without a unit price', $count, 'shopproof' ), $count )
		) . '</strong> ' . esc_html( __( 'These names include a weight or volume, but the contents are empty.', 'shopproof' ) . ' ' . $scope ) . '</p><ul style="list-style:disc;margin-inline-start:1.5em">';
		foreach ( array_slice( $check['gaps'], 0, 20 ) as $gap ) {
			$link = get_edit_post_link( $gap['id'] );
			echo '<li>' . ( is_string( $link ) && '' !== $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $gap['name'] ) . '</a>' : esc_html( $gap['name'] ) ) . '</li>';
		}
		echo '</ul>';
		if ( $count > 20 ) {
			/* translators: %d: number of further products or variations */
			echo '<p>' . esc_html( sprintf( __( 'And %d more.', 'shopproof' ), $count - 20 ) ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Sales tactics check (decision 0055, rules EU-UC-01 and EU-UC-02): active plugins whose main
	 * job is a countdown, a stock claim, a recent sales pop up or imported reviews, listed as worth
	 * checking. Same check as the Shopify app and the Shopware plugin.
	 *
	 * @return void
	 */
	private static function render_sales_tactics() {
		?>
		<h2 id="shopproof-sales-tactics"><?php esc_html_e( 'Sales apps', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'EU law bans countdowns and "only today" offers that are not true, made-up stock or sales numbers, and reviews passed off as buyers\' reviews when they are not. Shopproof looks among your active plugins for known countdown, recent sales pop up and review import plugins. Using one is fine: the question is only whether what it shows is true.', 'shopproof' ); ?></p>
		<?php
		$check = Shopproof_Sales_Tactics::check();
		if ( null === $check ) {
			echo '<p>' . esc_html__( 'Not checked: the plugin lists that come with Shopproof could not be read. Reinstall the plugin, or contact us through the Help tab.', 'shopproof' ) . '</p>';
			return;
		}
		if ( array() === $check['found'] ) {
			echo '<p>' . esc_html__( 'No known countdown, recent sales or review import plugin is active.', 'shopproof' ) . '</p>';
			echo '<p class="description">' . esc_html__( 'Shopproof knows only some plugins, and a theme or a page builder can show timers too. If your shop shows a countdown, stock numbers, sales pop ups or imported reviews, the same questions apply. Technical help, not legal advice.', 'shopproof' ) . '</p>';
			return;
		}
		$kinds     = array(
			'urgency'      => __( 'countdown or stock plugin', 'shopproof' ),
			'social_proof' => __( 'recent sales pop up', 'shopproof' ),
			'reviews'      => __( 'review import plugin', 'shopproof' ),
		);
		$questions = array(
			'urgency'      => __( 'Does every timer end when the offer really ends, and does every "only a few left" match your stock? A timer that starts again for each visitor, or an offer that goes on after the timer runs out, is banned in the EU (rule EU-UC-01).', 'shopproof' ),
			'social_proof' => __( 'Do the pop ups show only real orders from your shop, with real times? Made-up sales or visitor numbers mislead shoppers (rule EU-UC-01).', 'shopproof' ),
			'reviews'      => __( 'Reviews copied from a supplier or another site must not look like reviews from your own buyers, and the shop must say whether and how it checks reviews (rule EU-UC-02).', 'shopproof' ),
		);
		echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Worth checking', 'shopproof' ) . '</strong> ' . esc_html__( 'Shopproof does not decide whether what these plugins show is true: please check each one. Technical help, not legal advice.', 'shopproof' ) . '</p>';
		echo '<ul style="list-style:disc;margin-inline-start:1.5em">';
		foreach ( $check['found'] as $f ) {
			echo '<li><strong>' . esc_html(
				sprintf(
					/* translators: 1: plugin name, 2: kind of plugin */
					__( '%1$s (%2$s)', 'shopproof' ),
					$f['name'],
					$kinds[ $f['kind'] ] ?? $f['kind']
				)
			) . '</strong> ' . esc_html( $questions[ $f['kind'] ] ?? '' );
			if ( 'reviews' === $f['kind'] ) {
				echo ' <a href="#shopproof-reviews">' . esc_html__( 'Set up the review check notice', 'shopproof' ) . '</a>';
			}
			echo '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Green claims check (Directive (EU) 2024/825): product titles and descriptions with the
	 * Directive's own example words, listed as worth checking. Same check as the Shopify app and
	 * the Shopware plugin.
	 *
	 * @return void
	 */
	private static function render_green_claims() {
		?>
		<h2 id="shopproof-green-claims"><?php esc_html_e( 'Green claims', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Since 27 September 2026, EU law bans generic environmental claims such as "eco-friendly", "climate friendly" or "sustainable" unless the product has recognised excellent environmental performance (for example the EU Ecolabel) or the same page says exactly what the claim means. Claims that a product is climate neutral or has a reduced climate impact because of offsetting are banned outright (Directive (EU) 2024/825). Shopproof looks for the Directive\'s own example words in your product titles and descriptions, in all 24 EU languages.', 'shopproof' ); ?></p>
		<?php
		$check = Shopproof_Green_Claims::check();
		if ( null === $check ) {
			echo '<p>' . esc_html__( 'Not checked: the word lists that come with Shopproof could not be read. Reinstall the plugin, or contact us through the Help tab.', 'shopproof' ) . '</p>';
			return;
		}
		if ( 0 === $check['checked'] ) {
			echo '<p>' . esc_html__( 'Not checked yet: the shop has no published products.', 'shopproof' ) . '</p>';
			return;
		}
		$scope = $check['total'] > $check['checked']
			/* translators: 1: number of products checked, 2: number of published products */
			? sprintf( __( 'Checked your %1$d most recently changed products of %2$d.', 'shopproof' ), $check['checked'], $check['total'] )
			/* translators: %d: number of products */
			: sprintf( _n( 'Checked %d product.', 'Checked all %d products.', $check['checked'], 'shopproof' ), $check['checked'] );
		$aside = array_sum( $check['aside'] );
		$note  = $aside > 0
			? ' ' . sprintf(
				/* translators: %d: number of mentions */
				_n( '%d mention was left out because the sentence says the opposite, is about disposal, or gives the details (a percentage or an ecolabel).', '%d mentions were left out because the sentence says the opposite, is about disposal, or gives the details (a percentage or an ecolabel).', $aside, 'shopproof' ),
				$aside
			)
			: '';
		if ( array() === $check['products'] ) {
			echo '<p>' . esc_html( $scope . ' ' . __( 'None uses the example words from the Directive.', 'shopproof' ) . $note ) . '</p>';
			echo '<p class="description">' . esc_html__( 'Shopproof only finds the Directive\'s example words and close forms of them. Other green claims, pictures and colours can still count as claims. Technical help, not legal advice.', 'shopproof' ) . '</p>';
			return;
		}
		$kinds  = array(
			'generic'    => __( 'generic claim', 'shopproof' ),
			'broad'      => __( 'broad sustainability claim', 'shopproof' ),
			'offsetting' => __( 'climate claim', 'shopproof' ),
		);
		$fields = array(
			'title'       => __( 'in the title', 'shopproof' ),
			'description' => __( 'in the description', 'shopproof' ),
		);
		$count  = count( $check['products'] );
		echo '<div class="notice notice-warning inline"><p><strong>' . esc_html(
			/* translators: %d: number of products */
			sprintf( _n( '%d product worth checking', '%d products worth checking', $count, 'shopproof' ), $count )
		) . '</strong> ' . esc_html( $scope . $note ) . '</p>';
		echo '<p>' . esc_html__( 'These words can be fine, for example with an EU Ecolabel for that claim, or when the same page says exactly what is meant ("100% of the cotton is organic"). Shopproof does not decide whether a claim is allowed: please check each one. Technical help, not legal advice.', 'shopproof' ) . '</p>';
		echo '<ul style="list-style:disc;margin-inline-start:1.5em">';
		foreach ( array_slice( $check['products'], 0, 50 ) as $product ) {
			$link  = get_edit_post_link( (int) $product['id'] );
			$title = '' !== $product['title'] ? $product['title'] : __( '(no title)', 'shopproof' );
			echo '<li>' . ( is_string( $link ) && '' !== $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '<ul style="list-style:circle;margin-inline-start:1.5em">';
			foreach ( $product['found'] as $f ) {
				echo '<li>' . esc_html(
					sprintf(
						/* translators: 1: the word found, 2: kind of claim, 3: where, 4: text around the word */
						__( '"%1$s" (%2$s) %3$s: %4$s', 'shopproof' ),
						$f['term'],
						$kinds[ $f['kind'] ] ?? $f['kind'],
						$fields[ $f['field'] ] ?? '',
						$f['excerpt']
					)
				) . '</li>';
			}
			echo '</ul></li>';
		}
		echo '</ul>';
		if ( $count > 50 ) {
			/* translators: %d: number of products not shown */
			echo '<p>' . esc_html( sprintf( _n( 'And %d more product.', 'And %d more products.', $count - 50, 'shopproof' ), $count - 50 ) ) . '</p>';
		}
		echo '</div>';
		?>
		<details>
			<summary><?php esc_html_e( 'What the three kinds mean', 'shopproof' ); ?></summary>
			<p><strong><?php esc_html_e( 'Generic claim', 'shopproof' ); ?>:</strong> <?php esc_html_e( 'words such as "eco-friendly", "umweltfreundlich" or "biodegradable". Allowed only with recognised excellent environmental performance for that claim (the EU Ecolabel, an officially recognised EN ISO 14024 label, or top performance under EU law, such as energy class A for "energy efficient"), or when the same page says exactly what is meant (UCPD Annex I point 4a).', 'shopproof' ); ?></p>
			<p><strong><?php esc_html_e( 'Broad sustainability claim', 'shopproof' ); ?>:</strong> <?php esc_html_e( 'words such as "sustainable" or "nachhaltig". They also cover social qualities, so even an ecolabel is not enough on its own (recital 10). Say exactly what is meant on the same page, or leave the word out.', 'shopproof' ); ?></p>
			<p><strong><?php esc_html_e( 'Climate claim', 'shopproof' ); ?>:</strong> <?php esc_html_e( 'words such as "climate neutral", "CO2 neutral" or "reduced climate impact". Banned when they rest on offsetting emissions, for example with carbon credits; allowed only when they rest on the product\'s own lifecycle (UCPD Annex I point 4c). Telling shoppers that you support climate projects stays allowed when it is not misleading.', 'shopproof' ); ?></p>
		</details>
		<?php
	}

	/**
	 * The EU and EEA countries (plus CH and GB) the shop sells to.
	 *
	 * @return list<string>
	 */
	private static function selling_countries() {
		$allowed = function_exists( 'WC' ) ? array_keys( WC()->countries->get_allowed_countries() ) : array();
		$list    = array_values( array_intersect( Shopproof_Notes::COUNTRIES, $allowed ) );
		return array() !== $list ? $list : Shopproof_Notes::COUNTRIES;
	}

	/**
	 * Food information.
	 *
	 * @param array<mixed> $f      Values.
	 * @param string       $notice Notice key.
	 * @return void
	 */
	private static function render_food( array $f, $notice ) {
		?>
		<h2 id="shopproof-food"><?php esc_html_e( 'Food information', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'When you sell food or drinks online, shoppers must see the food details before they buy (EU food information rules, Regulation 1169/2011): ingredients with allergens in bold, allergens, the nutrition table, net quantity, storage, the food business and more. Fill them in on each food product, in the product editor\'s "Food" panel. They show in a "Food information" tab next to the description, in the language of the page. Products with nothing filled in show no tab. Advanced: to place the details yourself, use the shortcode [shopproof_food_information].', 'shopproof' ); ?></p>
		<?php self::notice( $notice, 'food' ); ?>
		<?php self::form_start( 'food' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="shopproof-food-business"><?php esc_html_e( 'Food business name and address', 'shopproof' ); ?></label></th>
				<td>
					<textarea id="shopproof-food-business" name="shopproof_food_business" rows="3" class="large-text"><?php echo esc_textarea( self::str( $f, 'business' ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Shown on every food product, unless a product has its own. Usually your company, or the producer who sells under its name.', 'shopproof' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'Save food information', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * Bottle deposit types.
	 *
	 * @param array<mixed> $d      Values.
	 * @param string       $notice Notice key.
	 * @return void
	 */
	private static function render_deposit( array $d, $notice ) {
		$rows = array();
		foreach ( self::arr( $d, 'types' ) as $code => $type ) {
			if ( is_array( $type ) ) {
				$rows[] = $type + array( 'code' => is_string( $code ) ? $code : '' );
			}
		}
		for ( $i = 0; $i < self::EMPTY_ROWS; $i++ ) {
			$rows[] = array();
		}
		$kinds = array(
			'single'   => __( 'Single-use', 'shopproof' ),
			'reusable' => __( 'Reusable', 'shopproof' ),
			'crate'    => __( 'Crate', 'shopproof' ),
		);
		?>
		<h2 id="shopproof-deposit"><?php esc_html_e( 'Bottle deposit', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'If you sell drinks with a deposit, the deposit must be shown next to the price, not added into it (in Germany PAngV § 7). Set your deposit types here, then pick them in the product editor\'s General panel. Shoppers in a type\'s country see "plus EUR 0.25 deposit" below the price, and the cart adds the deposit. Shoppers in other countries see nothing.', 'shopproof' ); ?></p>
		<?php self::notice( $notice, 'deposit' ); ?>
		<?php self::form_start( 'deposit' ); ?>
		<table class="widefat striped" style="max-width:60rem">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Code', 'shopproof' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Name', 'shopproof' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Amount', 'shopproof' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Kind', 'shopproof' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Country', 'shopproof' ); ?></th>
			</tr></thead>
			<tbody>
			<?php
			foreach ( $rows as $i => $row ) :
				$n   = $i + 1;
				$get = static function ( string $key ) use ( $row ) {
					return isset( $row[ $key ] ) && ( is_string( $row[ $key ] ) || is_numeric( $row[ $key ] ) ) ? (string) $row[ $key ] : '';
				};
				/* translators: %d: row number */
				$row_label = sprintf( __( 'Deposit row %d', 'shopproof' ), $n );
				?>
				<tr>
					<td><input type="text" name="<?php echo esc_attr( "shopproof_deposit[$i][code]" ); ?>" value="<?php echo esc_attr( $get( 'code' ) ); ?>" placeholder="de-single" size="12" aria-label="<?php echo esc_attr( $row_label . ': ' . __( 'Code', 'shopproof' ) ); ?>" /></td>
					<td><input type="text" name="<?php echo esc_attr( "shopproof_deposit[$i][name]" ); ?>" value="<?php echo esc_attr( $get( 'name' ) ); ?>" placeholder="<?php esc_attr_e( 'Single-use bottle', 'shopproof' ); ?>" aria-label="<?php echo esc_attr( $row_label . ': ' . __( 'Name', 'shopproof' ) ); ?>" /></td>
					<td><input type="text" inputmode="decimal" name="<?php echo esc_attr( "shopproof_deposit[$i][amount]" ); ?>" value="<?php echo esc_attr( $get( 'amount' ) ); ?>" placeholder="0.25" size="6" aria-label="<?php echo esc_attr( $row_label . ': ' . __( 'Amount', 'shopproof' ) ); ?>" /></td>
					<td><select name="<?php echo esc_attr( "shopproof_deposit[$i][kind]" ); ?>" aria-label="<?php echo esc_attr( $row_label . ': ' . __( 'Kind', 'shopproof' ) ); ?>">
						<?php foreach ( $kinds as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $get( 'kind' ) ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></td>
					<td><select name="<?php echo esc_attr( "shopproof_deposit[$i][country]" ); ?>" aria-label="<?php echo esc_attr( $row_label . ': ' . __( 'Country', 'shopproof' ) ); ?>">
						<option value=""><?php esc_html_e( 'Choose', 'shopproof' ); ?></option>
						<?php foreach ( Shopproof_Notes::COUNTRIES as $code ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $get( 'country' ) ); ?>><?php echo esc_html( self::country_name( $code ) ); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'To remove a type, clear its row. Save to get more empty rows. Amounts are in your shop currency; check the current official amounts for each country.', 'shopproof' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'In the cart', 'shopproof' ); ?></th>
				<td><fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'In the cart', 'shopproof' ); ?></legend>
					<label><input type="radio" name="shopproof_deposit_mode" value="fee" <?php checked( empty( $d['in_price'] ) ); ?> /> <?php esc_html_e( 'Add the deposit to the cart as its own line (recommended)', 'shopproof' ); ?></label><br />
					<label><input type="radio" name="shopproof_deposit_mode" value="in_price" <?php checked( ! empty( $d['in_price'] ) ); ?> /> <?php esc_html_e( 'My prices already include the deposit: say "Included deposit" below the price, and in the classic cart and checkout', 'shopproof' ); ?></label>
				</fieldset></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Tax on the deposit', 'shopproof' ); ?></th>
				<td><fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Tax on the deposit', 'shopproof' ); ?></legend>
					<label><input type="radio" name="shopproof_deposit_tax" value="product" <?php checked( 'none' !== $d['tax'] ); ?> /> <?php esc_html_e( 'The same tax as the drink', 'shopproof' ); ?></label><br />
					<label><input type="radio" name="shopproof_deposit_tax" value="none" <?php checked( 'none', $d['tax'] ); ?> /> <?php esc_html_e( 'No tax on the deposit', 'shopproof' ); ?></label>
					<p class="description"><?php esc_html_e( 'This differs between countries and deposit systems. Ask your tax adviser which applies to you.', 'shopproof' ); ?></p>
				</fieldset></td>
			</tr>
		</table>
		<?php submit_button( __( 'Save deposit types', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * The Cart and checkout tab.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	public static function render_checkout( $notice ) {
		$v = self::values();
		self::errors( $notice );
		self::render_boxes( $v['checkout'], $notice );
		self::render_dispute( $v['dispute'], $notice );
	}

	/**
	 * Cart descriptions and checkout checkboxes.
	 *
	 * @param array<mixed> $c      Values.
	 * @param string       $notice Notice key.
	 * @return void
	 */
	private static function render_boxes( array $c, $notice ) {
		$boxes   = self::arr( $c, 'boxes' );
		$terms   = function_exists( 'wc_terms_and_conditions_page_id' ) ? wc_terms_and_conditions_page_id() : 0;
		$privacy = get_privacy_policy_url();
		?>
		<h2 id="shopproof-checkout"><?php esc_html_e( 'Cart notes and checkout checkboxes', 'shopproof' ); ?></h2>
		<?php self::notice( $notice, 'checkout' ); ?>
		<?php self::form_start( 'checkout' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Item descriptions', 'shopproof' ); ?></th>
				<td>
					<label><input type="checkbox" name="shopproof_descriptions" value="1" <?php checked( ! empty( $c['descriptions'] ) ); ?> /> <?php esc_html_e( 'Show each item\'s short description under its name in the cart and at checkout', 'shopproof' ); ?></label>
					<p class="description"><?php esc_html_e( 'Write the description in the product editor, General panel, "Description in the cart". Products without one show nothing extra.', 'shopproof' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Digital content', 'shopproof' ); ?></th>
				<td>
					<label><input type="checkbox" name="shopproof_digital_consent" value="1" <?php checked( ! empty( $c['digital'] ) ); ?> /> <?php esc_html_e( 'Ask for consent at checkout when the cart has a downloadable product', 'shopproof' ); ?></label>
					<p class="description"><?php esc_html_e( 'For downloads such as e-books, software or music. Shoppers tick two boxes: that you may start the download before the 14 days end, and that they then lose their right of withdrawal (EU Directive 2011/83/EU, Article 16(m)). Both are saved on the order and repeated in the order emails, as Article 8(7) asks. Carts without a downloadable product show nothing. Technical help, not legal advice: check that this fits what you sell.', 'shopproof' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="shopproof-service-consent"><?php esc_html_e( 'Services', 'shopproof' ); ?></label></th>
				<td>
					<?php $services = isset( $c['services'] ) && is_string( $c['services'] ) ? $c['services'] : ''; ?>
					<select id="shopproof-service-consent" name="shopproof_service_consent" aria-describedby="shopproof-service-consent-help">
						<option value="" <?php selected( $services, '' ); ?>><?php esc_html_e( 'Do not ask', 'shopproof' ); ?></option>
						<option value="optional" <?php selected( $services, 'optional' ); ?>><?php esc_html_e( 'Ask, the shopper decides', 'shopproof' ); ?></option>
						<option value="required" <?php selected( $services, 'required' ); ?>><?php esc_html_e( 'Ask, required to order', 'shopproof' ); ?></option>
					</select>
					<p class="description" id="shopproof-service-consent-help"><?php esc_html_e( 'For services such as courses, memberships, repairs or appointments, when the cart has a product whose right of withdrawal is "Service" (product editor, General panel; virtual products count as services). Shoppers tick two boxes: that you start before the 14 days end and they pay for the part already provided if they withdraw, and that the right ends once the service is fully provided (EU Directive 2011/83/EU, Articles 8(8), 14(3) and 16(a)). Without both, a customer who withdraws owes nothing for the service so far. Choose "required" only if you always start straight away. Both are saved on the order and repeated in the order emails. Technical help, not legal advice.', 'shopproof' ); ?></p>
				</td>
			</tr>
			<?php self::render_order_button( $c ); ?>
			<?php self::render_delivery_line( $c ); ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Terms and conditions', 'shopproof' ); ?></th>
				<td><p class="description">
					<?php
					if ( $terms > 0 ) {
						esc_html_e( 'WooCommerce already shows its own terms checkbox at checkout, because you chose a terms page. Shopproof adds no second one.', 'shopproof' );
					} else {
						esc_html_e( 'WooCommerce shows its own terms checkbox once you choose a terms page under WooCommerce, Settings, Advanced, Terms and conditions.', 'shopproof' );
					}
					?>
				</p></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Checkboxes before ordering', 'shopproof' ); ?></th>
				<td><fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Checkboxes before ordering', 'shopproof' ); ?></legend>
					<p class="description" style="margin-bottom:.5em"><?php esc_html_e( 'Shoppers must tick each chosen box before they can place the order. The boxes show right below the terms checkbox, in the language of the page. Which boxes were ticked, and when, is saved on the order.', 'shopproof' ); ?></p>
					<label><input type="checkbox" name="shopproof_boxes[]" value="withdrawal" <?php checked( in_array( 'withdrawal', $boxes, true ) ); ?> /> <?php echo esc_html( wp_strip_all_tags( Shopproof_Notes::t( 'notices.withdrawal', array( 'link' => '#' ) ) ) ); ?></label>
					<p style="margin:.3em 0 .6em 1.7em"><label for="shopproof-withdrawal-policy-page"><?php esc_html_e( 'Withdrawal policy page:', 'shopproof' ); ?></label> <?php self::page_select( 'shopproof_withdrawal_policy_page', (int) self::str( $c, 'withdrawal_page' ) ); ?></p>
					<?php if ( in_array( 'withdrawal', $boxes, true ) && '' === Shopproof_Checkout_Notes::policy_url( 'withdrawal' ) ) : ?>
						<p class="description" style="margin:0 0 .6em 1.7em"><strong><?php esc_html_e( 'This box stays hidden until you choose a published withdrawal policy page.', 'shopproof' ); ?></strong></p>
					<?php endif; ?>
					<label><input type="checkbox" name="shopproof_boxes[]" value="privacy" <?php checked( in_array( 'privacy', $boxes, true ) ); ?> /> <?php echo esc_html( wp_strip_all_tags( Shopproof_Notes::t( 'notices.privacy', array( 'link' => '#' ) ) ) ); ?></label>
					<p class="description" style="margin:.3em 0 .6em 1.7em">
						<?php
						if ( '' === $privacy ) {
							esc_html_e( 'Your site has no privacy policy page yet (Settings, Privacy), so this box stays hidden.', 'shopproof' );
						} else {
							esc_html_e( 'Links to your privacy policy page (Settings, Privacy).', 'shopproof' );
						}
						?>
					</p>
					<?php
					foreach ( Shopproof_Notes::CUSTOM_BOXES as $i => $key ) :
						$text   = self::str( self::arr( $c, 'custom' ), $key );
						$tag    = self::str( self::arr( $c, 'tags' ), $key );
						$scope  = self::str( self::arr( $c, 'scope' ), $key );
						$tagged = '' !== $scope ? 'tagged' === $scope : '' !== $tag;
						/* translators: %d: 1, 2 or 3 */
						$label = sprintf( __( 'Own checkbox %d', 'shopproof' ), $i + 1 );
						?>
						<div style="margin:.6em 0">
							<label><input type="checkbox" name="shopproof_boxes[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $boxes, true ) ); ?> /> <?php echo esc_html( $label ); ?></label>
							<div style="margin-inline-start:1.7em">
								<input type="text" name="<?php echo esc_attr( "shopproof_custom[$key]" ); ?>" value="<?php echo esc_attr( $text ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'For example: I am 18 or older.', 'shopproof' ); ?>" aria-label="<?php echo esc_attr( $label . ': ' . __( 'text', 'shopproof' ) ); ?>" />
								<label><input type="radio" name="<?php echo esc_attr( "shopproof_custom_scope[$key]" ); ?>" value="all" <?php checked( ! $tagged ); ?> /> <?php esc_html_e( 'Every order', 'shopproof' ); ?></label>
								<label style="margin-inline-start:1em"><input type="radio" name="<?php echo esc_attr( "shopproof_custom_scope[$key]" ); ?>" value="tagged" <?php checked( $tagged ); ?> /> <?php esc_html_e( 'Only when the cart has a product with this tag:', 'shopproof' ); ?></label>
								<input type="text" name="<?php echo esc_attr( "shopproof_custom_tag[$key]" ); ?>" value="<?php echo esc_attr( $tag ); ?>" size="16" aria-label="<?php echo esc_attr( $label . ': ' . __( 'product tag', 'shopproof' ) ); ?>" />
							</div>
						</div>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'On the block checkout (the Checkout block), the boxes show under "Add a note to your order", and their words have no links; boxes limited to a tag show only on the classic checkout. Payment buttons such as Apple Pay or Google Pay on product and cart pages skip the checkout, and with it the boxes.', 'shopproof' ); ?></p>
				</fieldset></td>
			</tr>
			<?php self::render_legal_emails( $c ); ?>
		</table>
		<?php submit_button( __( 'Save cart and checkout notes', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * The delivery and payment line row.
	 *
	 * @param array<mixed> $c Values of the checkout group.
	 * @return void
	 */
	private static function render_delivery_line( array $c ) {
		$status = Shopproof_Delivery_Line::status();
		?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Delivery and payment line', 'shopproof' ); ?></th>
				<td>
					<label><input type="checkbox" name="shopproof_delivery_line" value="1" aria-describedby="shopproof-delivery-line-help" <?php checked( ! empty( $c['delivery_line'] ) ); ?> /> <?php esc_html_e( 'Say where you deliver and which payment methods you take', 'shopproof' ); ?></label>
					<p class="description" id="shopproof-delivery-line-help"><?php esc_html_e( 'Shoppers must see both at the latest when they start to order (EU Directive 2011/83/EU, Article 8(3)). One short line in the shopper\'s language, at the top of the cart (on the classic cart right above the Proceed to checkout button) and at the top of the checkout. Countries come from your shipping settings, payment methods from the ones you switched on. Leave it off if your cart already says this.', 'shopproof' ); ?></p>
					<p>
						<label for="shopproof-delivery-note"><?php esc_html_e( 'Delivery restrictions (optional)', 'shopproof' ); ?></label><br />
						<input type="text" class="regular-text" id="shopproof-delivery-note" name="shopproof_delivery_note" maxlength="200" value="<?php echo esc_attr( isset( $c['delivery_note'] ) && is_string( $c['delivery_note'] ) ? $c['delivery_note'] : '' ); ?>" aria-describedby="shopproof-delivery-note-help" />
					</p>
					<p class="description" id="shopproof-delivery-note-help"><?php esc_html_e( 'For example: No delivery to islands or to PO boxes. Shown as you write it, in every language.', 'shopproof' ); ?></p>
					<p class="description"><strong><?php esc_html_e( 'Now:', 'shopproof' ); ?></strong> <?php echo esc_html( $status['text'] ); ?> <?php esc_html_e( 'Technical help, not legal advice.', 'shopproof' ); ?></p>
				</td>
			</tr>
		<?php
	}

	/**
	 * The row for the order button wording.
	 *
	 * @param array<mixed> $c Values of the checkout group.
	 * @return void
	 */
	private static function render_order_button( array $c ) {
		$other  = Shopproof_Order_Button::providers();
		$words  = Shopproof_Order_Button::words();
		$status = Shopproof_Order_Button::status();
		$names  = array(
			'de' => __( 'German', 'shopproof' ),
			'en' => __( 'English', 'shopproof' ),
			'fr' => __( 'French', 'shopproof' ),
			'it' => __( 'Italian', 'shopproof' ),
			'nl' => __( 'Dutch', 'shopproof' ),
		);
		$list   = array();
		foreach ( $words as $lang => $label ) {
			$list[] = ( isset( $names[ $lang ] ) ? $names[ $lang ] : $lang ) . ': "' . $label . '"';
		}
		?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Order button', 'shopproof' ); ?></th>
				<td>
					<?php if ( array() !== $other ) : ?>
						<p class="description">
							<?php
							/* translators: %s: plugin names, for example "Germanized" */
							echo esc_html( sprintf( __( '%s sets the text of the order button, so Shopproof leaves it alone. Check its setting for the button text.', 'shopproof' ), implode( ', ', $other ) ) );
							?>
						</p>
					<?php else : ?>
						<label><input type="checkbox" name="shopproof_order_button" value="1" aria-describedby="shopproof-order-button-help" <?php checked( ! empty( $c['order_button'] ) ); ?> /> <?php esc_html_e( 'Use the words the law names on the button that places the order', 'shopproof' ); ?></label>
						<p class="description" id="shopproof-order-button-help">
							<?php
							/* translators: %s: list of languages with their words */
							echo esc_html( sprintf( __( 'The button must make clear that the order costs money (EU Directive 2011/83/EU, Article 8(2)). If it does not, the shopper may not be bound by the order. The words in the language of the page: %s. Pages in other languages keep WooCommerce\'s text. Works on the classic checkout, for every payment method, and on the Checkout block.', 'shopproof' ), implode( '; ', $list ) ) );
							?>
						</p>
						<p class="description"><strong><?php esc_html_e( 'Now:', 'shopproof' ); ?></strong> <?php echo esc_html( $status['text'] ); ?> <?php esc_html_e( 'Technical help, not legal advice.', 'shopproof' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		<?php
	}

	/**
	 * The row for the legal pages line in order emails.
	 *
	 * @param array<mixed> $c Values of the checkout group.
	 * @return void
	 */
	private static function render_legal_emails( array $c ) {
		$chosen = self::arr( $c, 'legal_emails' );
		$pages  = Shopproof_Legal_Emails::pages();
		$titles = array();
		foreach ( $pages as $page ) {
			$titles[] = $page['title'];
		}
		$others = array_values( array_unique( array_merge( Shopproof_Compat::withdrawal_providers(), Shopproof_Compat::price_note_providers() ) ) );
		$emails = array(
			'confirmation' => array( __( 'Order confirmation (processing and on hold)', 'shopproof' ), __( 'Recommended.', 'shopproof' ) ),
			'completed'    => array( __( 'Completed order (sent when the order ships)', 'shopproof' ), __( 'Optional.', 'shopproof' ) ),
		);
		?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Legal pages in order emails', 'shopproof' ); ?></th>
				<td><fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Legal pages in order emails', 'shopproof' ); ?></legend>
					<p class="description" style="margin-bottom:.5em"><?php esc_html_e( 'After an order, the shopper must get your terms and the withdrawal information in a form they can keep, at the latest with the goods. Shopproof can add one line with links to these pages at the end of the email, after your closing words and just before the withdrawal link.', 'shopproof' ); ?></p>
					<?php foreach ( $emails as $key => $words ) : ?>
						<label><input type="checkbox" name="shopproof_legal_emails[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $chosen, true ) ); ?> /> <?php echo esc_html( $words[0] ); ?></label> <span class="description"><?php echo esc_html( $words[1] ); ?></span><br />
					<?php endforeach; ?>
					<p class="description" style="margin-top:.5em">
						<?php
						if ( array() === $titles ) {
							esc_html_e( 'No page is set yet, so the line stays out of the emails. Choose your terms page under WooCommerce, Settings, Advanced, your withdrawal policy page above, and your privacy policy page under Settings, Privacy.', 'shopproof' );
						} else {
							/* translators: %s: page titles, for example "Terms | Withdrawal policy | Privacy" */
							echo esc_html( sprintf( __( 'The line: %s. It uses the titles of your pages. Choose the pages under WooCommerce, Settings, Advanced (terms), above (withdrawal policy) and Settings, Privacy.', 'shopproof' ), implode( ' | ', $titles ) ) );
						}
						?>
					</p>
					<?php if ( array() !== $others ) : ?>
						<p class="description">
							<?php
							/* translators: %s: plugin names, for example "Germanized" */
							echo esc_html( sprintf( __( '%s can also add legal pages to emails. Turn it on in one plugin only, so shoppers do not get the links twice.', 'shopproof' ), implode( ', ', $others ) ) );
							?>
						</p>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'A link is the simplest way. To be safe, you can also send the full text of your terms and withdrawal policy with the parcel. Technical help, not legal advice.', 'shopproof' ); ?></p>
				</fieldset></td>
			</tr>
		<?php
	}

	/**
	 * The dispute resolution statement.
	 *
	 * @param array<mixed> $d      Values.
	 * @param string       $notice Notice key.
	 * @return void
	 */
	private static function render_dispute( array $d, $notice ) {
		$text  = Shopproof_Dispute::text( false, Shopproof_Notes::shop_language() );
		$pages = Shopproof_Dispute::pages_with_shortcode();
		?>
		<h2 id="shopproof-dispute"><?php esc_html_e( 'Dispute resolution statement', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Shops in Germany must say on their site and in their terms whether they take part in dispute resolution before a consumer arbitration board (§ 36 VSBG), unless they had 10 or fewer employees on 31 December of last year. The EU online dispute resolution platform has closed, so do not link to it any more.', 'shopproof' ); ?></p>
		<?php if ( 'FR' === Shopproof_Settings::all()['country'] ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Shops in France must join a consumer mediator and name it on their site. Choose "We are obliged to take part" and enter your mediator.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<?php self::notice( $notice, 'dispute' ); ?>
		<?php self::form_start( 'dispute' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Your statement', 'shopproof' ); ?></th>
				<td><fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Your statement', 'shopproof' ); ?></legend>
					<label><input type="radio" name="shopproof_dispute_choice" value="" <?php checked( '', $d['choice'] ); ?> /> <?php esc_html_e( 'Not chosen yet', 'shopproof' ); ?></label><br />
					<label><input type="radio" name="shopproof_dispute_choice" value="no" <?php checked( 'no', $d['choice'] ); ?> /> <?php esc_html_e( 'We do not take part (most small shops)', 'shopproof' ); ?></label><br />
					<label><input type="radio" name="shopproof_dispute_choice" value="willing" <?php checked( 'willing', $d['choice'] ); ?> /> <?php esc_html_e( 'We are willing to take part', 'shopproof' ); ?></label><br />
					<label><input type="radio" name="shopproof_dispute_choice" value="obliged" <?php checked( 'obliged', $d['choice'] ); ?> /> <?php esc_html_e( 'We are obliged to take part', 'shopproof' ); ?></label>
				</fieldset></td>
			</tr>
			<tr>
				<th scope="row"><label for="shopproof-dispute-board"><?php esc_html_e( 'Arbitration board', 'shopproof' ); ?></label></th>
				<td>
					<input type="text" id="shopproof-dispute-board" name="shopproof_dispute_board" value="<?php echo esc_attr( self::str( $d, 'board' ) ); ?>" class="regular-text" />
					<p class="description"><?php esc_html_e( 'Only when you take part: the board\'s name and address.', 'shopproof' ); ?></p>
					<label for="shopproof-dispute-url"><?php esc_html_e( 'Its website (optional):', 'shopproof' ); ?></label>
					<input type="url" id="shopproof-dispute-url" name="shopproof_dispute_url" value="<?php echo esc_attr( self::str( $d, 'url' ) ); ?>" class="regular-text" placeholder="https://" />
				</td>
			</tr>
			<?php if ( '' !== $text ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Add it to your shop', 'shopproof' ); ?></th>
				<td>
					<p><?php esc_html_e( 'Put the statement on your terms page and your legal notice (Impressum) page, near the end. Either add the shortcode, which shows it in the language of the page:', 'shopproof' ); ?></p>
					<p><code>[<?php echo esc_html( Shopproof_Dispute::SHORTCODE ); ?>]</code></p>
					<p><?php esc_html_e( 'Or copy this text in:', 'shopproof' ); ?></p>
					<textarea readonly="readonly" rows="3" class="large-text" aria-label="<?php esc_attr_e( 'Statement to copy', 'shopproof' ); ?>"><?php echo esc_textarea( $text ); ?></textarea>
					<?php if ( array() !== $pages ) : ?>
						<p><strong><?php esc_html_e( 'Done:', 'shopproof' ); ?></strong>
						<?php
						$links = array();
						foreach ( $pages as $page_id ) {
							$links[] = '<a href="' . esc_url( (string) get_permalink( $page_id ) ) . '">' . esc_html( get_the_title( $page_id ) ) . '</a>';
						}
						/* translators: %s: page titles with links */
						echo wp_kses_post( sprintf( __( 'the shortcode is on %s.', 'shopproof' ), implode( ', ', $links ) ) );
						?>
						</p>
					<?php endif; ?>
					<label><input type="checkbox" name="shopproof_dispute_pasted" value="1" <?php checked( ! empty( $d['pasted'] ) ); ?> /> <?php esc_html_e( 'I added the text to my terms and legal notice', 'shopproof' ); ?></label>
					<p class="description"><?php esc_html_e( 'Shopproof cannot read pasted text, so this tick tells the Overview it is done.', 'shopproof' ); ?></p>
				</td>
			</tr>
			<?php endif; ?>
		</table>
		<?php submit_button( __( 'Save dispute statement', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * The review check notice.
	 *
	 * @param array<mixed> $r      Values.
	 * @param string       $notice Notice key.
	 * @return void
	 */
	private static function render_reviews( array $r, $notice ) {
		$wc      = Shopproof_Review_Notice::woocommerce_settings();
		$choice  = self::str( $r, 'choice' );
		$labels  = array(
			'orders' => __( 'Only customers who bought this product can review it. We check each review against our orders.', 'shopproof' ),
			'marked' => __( 'Reviews marked as verified come from customers who bought this product. We check those against our orders. We do not check other reviews.', 'shopproof' ),
			'none'   => __( 'We do not check whether reviews come from customers who bought or used this product.', 'shopproof' ),
			'own'    => __( 'We check them another way (only your words below show)', 'shopproof' ),
		);
		$suggest = Shopproof_Review_Notice::suggested();
		$preview = Shopproof_Review_Notice::text( Shopproof_Notes::shop_language() );
		?>
		<h2 id="shopproof-reviews"><?php esc_html_e( 'Review check notice', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'A shop that shows customer reviews must say whether and how it checks that they come from customers who bought or used the product (EU Unfair Commercial Practices Directive, Art. 7(6)). Saying reviews are checked when they are not is banned outright. Shopproof shows one short line right below the "Reviews" heading on product pages.', 'shopproof' ); ?></p>
		<?php if ( ! $wc['enabled'] ) : ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Product reviews are switched off in WooCommerce (Settings, Products), so there is nothing to show. If another plugin shows your reviews, add the shortcode below next to them.', 'shopproof' ); ?></p></div>
		<?php elseif ( Shopproof_Review_Notice::mismatch() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Your answer says more than WooCommerce checks: anyone can review your products now. Turn on "Reviews can only be left by verified owners" in WooCommerce (Settings, Products), or choose another answer. If another review plugin checks your reviews, describe it below.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<?php self::notice( $notice, 'reviews' ); ?>
		<?php self::form_start( 'reviews' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'How you check reviews', 'shopproof' ); ?></th>
				<td><fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'How you check reviews', 'shopproof' ); ?></legend>
					<label><input type="radio" name="shopproof_reviews_choice" value="" <?php checked( '', $choice ); ?> /> <?php esc_html_e( 'Not chosen yet (nothing shows)', 'shopproof' ); ?></label><br />
					<?php foreach ( $labels as $value => $label ) : ?>
						<label><input type="radio" name="shopproof_reviews_choice" value="<?php echo esc_attr( $value ); ?>" <?php checked( $value, $choice ); ?> /> <?php echo esc_html( $label ); ?>
						<?php if ( $wc['enabled'] && $value === $suggest ) : ?>
							<em><?php esc_html_e( '(matches your WooCommerce review settings)', 'shopproof' ); ?></em>
						<?php endif; ?>
						</label><br />
					<?php endforeach; ?>
				</fieldset></td>
			</tr>
			<tr>
				<th scope="row"><label for="shopproof-reviews-how"><?php esc_html_e( 'More about how you check (optional)', 'shopproof' ); ?></label></th>
				<td>
					<textarea id="shopproof-reviews-how" name="shopproof_reviews_how" rows="2" class="large-text" maxlength="300"><?php echo esc_textarea( self::str( $r, 'how' ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Shown after the line, in your words. For example: "We publish all reviews, also negative ones." Needed when you check another way, for example through a review service.', 'shopproof' ); ?></p>
				</td>
			</tr>
			<?php if ( '' !== $preview ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Shoppers see', 'shopproof' ); ?></th>
				<td>
					<p><em><?php echo esc_html( $preview ); ?></em></p>
					<p class="description">
					<?php
					/* translators: %s: shortcode */
					echo esc_html( sprintf( __( 'In the language of the page. If a review plugin shows your reviews somewhere else, put %s next to them.', 'shopproof' ), '[' . Shopproof_Review_Notice::SHORTCODE . ']' ) );
					?>
					</p>
				</td>
			</tr>
			<?php endif; ?>
		</table>
		<?php submit_button( __( 'Save review notice', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}
}
