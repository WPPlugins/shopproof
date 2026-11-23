<?php
/**
 * Accessibility information (gap audit 22 Nov 2026, item 10). Most shops that sell to consumers
 * in the EU need an accessibility statement since 28 June 2025 (European Accessibility Act);
 * very small businesses selling services are exempt. This tab writes a draft statement from the
 * shop's details, in English, German, French, Italian or Dutch, as text to copy or as a draft
 * page the shop reads, changes and publishes itself. It never claims compliance. The placement
 * check on the Withdrawal button tab also looks for a link to it on each page.
 *
 * The texts come from packages/widgets/src/a11y-statement.mjs (built to
 * assets/notes/accessibility-statement.json), the same draft as the Shopify app and the Shopware
 * plugin. When Shopproof Accessibility is active, its own statement helper adds what its scan
 * found, so this tab points there. Technical help, not legal advice.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Accessibility statement draft.
 */
class Shopproof_Accessibility_Info {

	const ACTION    = 'shopproof_a11y_statement';
	const MAX_ITEMS = 12;
	const MAX_ITEM  = 300;

	/**
	 * Unicode white space, as JavaScript's \s sees it, so the draft matches the other platforms.
	 */
	const SPACE = '[\s\x{00a0}\x{1680}\x{2000}-\x{200a}\x{2028}\x{2029}\x{202f}\x{205f}\x{3000}\x{feff}]';

	/**
	 * Parsed texts, once per request.
	 *
	 * @var array{languages: array<string, array<string,string>>, countries: array<string,string>, authorities: array<string, array{name: string, url: string, rule: string}>}|null
	 */
	private static $texts = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_create' ) );
		}
	}

	/**
	 * The texts: languages, the language per country and the authorities.
	 *
	 * @return array{languages: array<string, array<string,string>>, countries: array<string,string>, authorities: array<string, array{name: string, url: string, rule: string}>}
	 */
	public static function texts() {
		if ( null !== self::$texts ) {
			return self::$texts;
		}
		$decoded = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/accessibility-statement.json', array( 'associative' => true ) );
		$decoded = is_array( $decoded ) ? $decoded : array();
		$texts   = array(
			'languages'   => array(),
			'countries'   => array(),
			'authorities' => array(),
		);
		foreach ( isset( $decoded['languages'] ) && is_array( $decoded['languages'] ) ? $decoded['languages'] : array() as $lang => $strings ) {
			if ( ! is_string( $lang ) || ! is_array( $strings ) ) {
				continue;
			}
			foreach ( $strings as $key => $value ) {
				if ( is_string( $key ) && is_string( $value ) ) {
					$texts['languages'][ $lang ][ $key ] = $value;
				}
			}
		}
		foreach ( isset( $decoded['countries'] ) && is_array( $decoded['countries'] ) ? $decoded['countries'] : array() as $country => $lang ) {
			if ( is_string( $country ) && is_string( $lang ) ) {
				$texts['countries'][ $country ] = $lang;
			}
		}
		foreach ( isset( $decoded['authorities'] ) && is_array( $decoded['authorities'] ) ? $decoded['authorities'] : array() as $country => $authority ) {
			if ( is_string( $country ) && is_array( $authority ) && isset( $authority['name'], $authority['url'], $authority['rule'] ) && is_string( $authority['name'] ) && is_string( $authority['url'] ) && is_string( $authority['rule'] ) ) {
				$texts['authorities'][ $country ] = array(
					'name' => $authority['name'],
					'url'  => $authority['url'],
					'rule' => $authority['rule'],
				);
			}
		}
		self::$texts = $texts;
		return $texts;
	}

	/**
	 * A text option, or the default when it is not text.
	 *
	 * @param string $name     Option name.
	 * @param string $fallback Used when the option is not text.
	 * @return string
	 */
	private static function option_text( $name, $fallback ) {
		$value = get_option( $name, $fallback );
		return is_string( $value ) && '' !== $value ? $value : $fallback;
	}

	/**
	 * Today's date in the site's date format.
	 *
	 * @return string
	 */
	private static function today() {
		return (string) wp_date( self::option_text( 'date_format', 'Y-m-d' ) );
	}

	/**
	 * Lines typed into a box, one item per line, cleaned: no markup, trimmed, empty lines left out.
	 *
	 * @param mixed $value Text or list of lines.
	 * @return list<string>
	 */
	public static function lines( $value ) {
		if ( is_array( $value ) ) {
			$list = $value;
		} else {
			$list = preg_split( '/\r?\n/', is_scalar( $value ) ? (string) $value : '' );
		}
		$out = array();
		foreach ( (array) $list as $line ) {
			$line = is_scalar( $line ) ? (string) $line : '';
			$line = (string) preg_replace( '/<[^>]*>/u', '', $line );
			$line = (string) preg_replace( '/[\x00-\x1f\x7f]/u', ' ', $line );
			$line = (string) preg_replace( '/' . self::SPACE . '+/u', ' ', $line );
			$line = (string) preg_replace( '/^' . self::SPACE . '+|' . self::SPACE . '+$/u', '', $line );
			$line = mb_substr( $line, 0, self::MAX_ITEM );
			if ( '' !== $line ) {
				$out[] = $line;
			}
			if ( count( $out ) >= self::MAX_ITEMS ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * The language to start with: the one asked for, else the shop country's, else English.
	 *
	 * @param string $wanted  Language code or ''.
	 * @param string $country Country code or ''.
	 * @return string
	 */
	public static function language( $wanted, $country ) {
		$texts = self::texts();
		$lang  = strtolower( (string) $wanted );
		if ( isset( $texts['languages'][ $lang ] ) ) {
			return $lang;
		}
		$country = strtoupper( (string) $country );
		return isset( $texts['countries'][ $country ] ) ? $texts['countries'][ $country ] : 'en';
	}

	/**
	 * Fill {placeholders}; unknown ones stay as they are.
	 *
	 * @param string               $template Text.
	 * @param array<string,string> $vars     Values.
	 * @return string
	 */
	private static function fill( $template, array $vars ) {
		$pairs = array();
		foreach ( $vars as $key => $value ) {
			$pairs[ '{' . $key . '}' ] = $value;
		}
		return strtr( $template, $pairs );
	}

	/**
	 * The draft as blocks (headings, paragraphs, lists) and as plain text to paste into a page.
	 * Same result as buildStatement() in packages/widgets.
	 *
	 * @param array<string,mixed> $values lang, country, shop, url, email, date, about, measures, barriers.
	 * @return array{lang: string, title: string, authority: bool, blocks: list<array{type: string, text?: string, items?: list<string>}>, text: string}
	 */
	public static function statement( array $values ) {
		$get       = static function ( string $key ) use ( $values ): string {
			return isset( $values[ $key ] ) && is_scalar( $values[ $key ] ) ? (string) $values[ $key ] : '';
		};
		$country   = strtoupper( $get( 'country' ) );
		$lang      = self::language( $get( 'lang' ), $country );
		$texts     = self::texts();
		$t         = array_merge( isset( $texts['languages']['en'] ) ? $texts['languages']['en'] : array(), isset( $texts['languages'][ $lang ] ) ? $texts['languages'][ $lang ] : array() );
		$clean     = static function ( string $value, int $max ): string {
			$lines = self::lines( array( $value ) );
			return isset( $lines[0] ) ? mb_substr( $lines[0], 0, $max ) : '';
		};
		$shop      = $clean( $get( 'shop' ), 120 );
		$url       = $clean( $get( 'url' ), 200 );
		$email     = $clean( $get( 'email' ), 200 );
		$date      = $clean( $get( 'date' ), 40 );
		$about     = $clean( $get( 'about' ), self::MAX_ITEM );
		$measures  = self::lines( isset( $values['measures'] ) ? $values['measures'] : '' );
		$barriers  = self::lines( isset( $values['barriers'] ) ? $values['barriers'] : '' );
		$authority = isset( $texts['authorities'][ $country ] ) ? $texts['authorities'][ $country ] : null;
		$tx        = static function ( string $key ) use ( $t ): string {
			return isset( $t[ $key ] ) ? $t[ $key ] : '';
		};

		$blocks = array();
		if ( '' !== $date ) {
			$blocks[] = array(
				'type' => 'p',
				'text' => self::fill( $tx( 'updated' ), array( 'date' => $date ) ),
			);
		}
		$blocks[] = array(
			'type' => 'h',
			'text' => $tx( 'h_shop' ),
		);
		$intro    = ( '' !== $shop || '' !== $url )
			? self::fill(
				$tx( 'shop' ),
				array(
					'shop' => '' !== $shop ? $shop : $url,
					'url'  => '' !== $url ? $url : $shop,
				)
			) . ' '
			: '';
		$blocks[] = array(
			'type' => 'p',
			'text' => $intro . ( '' !== $about ? $about : $tx( 'shop_default' ) ),
		);
		$blocks[] = array(
			'type' => 'h',
			'text' => $tx( 'h_target' ),
		);
		$blocks[] = array(
			'type' => 'p',
			'text' => $tx( 'target' ),
		);
		if ( array() !== $measures ) {
			$blocks[] = array(
				'type' => 'h',
				'text' => $tx( 'h_measures' ),
			);
			$blocks[] = array(
				'type' => 'p',
				'text' => $tx( 'measures_intro' ),
			);
			$blocks[] = array(
				'type'  => 'ul',
				'items' => $measures,
			);
		}
		$blocks[] = array(
			'type' => 'h',
			'text' => $tx( 'h_known' ),
		);
		if ( array() !== $barriers ) {
			$blocks[] = array(
				'type' => 'p',
				'text' => $tx( 'known_intro' ),
			);
			$blocks[] = array(
				'type'  => 'ul',
				'items' => $barriers,
			);
		}
		$blocks[] = array(
			'type' => 'p',
			'text' => $tx( 'known_unknown' ),
		);
		$blocks[] = array(
			'type' => 'h',
			'text' => $tx( 'h_contact' ),
		);
		$blocks[] = array(
			'type' => 'p',
			'text' => self::fill( $tx( 'contact' ), array( 'email' => '' !== $email ? $email : $tx( 'email_missing' ) ) ),
		);
		$blocks[] = array(
			'type' => 'h',
			'text' => $tx( 'h_authority' ),
		);
		$blocks[] = array(
			'type' => 'p',
			'text' => is_array( $authority )
				? self::fill(
					$tx( 'authority' ),
					array(
						'authority'     => $authority['name'],
						'authority_url' => $authority['url'],
					)
				)
				: $tx( 'authority_missing' ),
		);

		$parts = array( $tx( 'title' ) );
		foreach ( $blocks as $block ) {
			if ( 'ul' === $block['type'] ) {
				$parts[] = implode(
					"\n",
					array_map(
						static function ( $item ) {
							return '- ' . $item;
						},
						isset( $block['items'] ) ? $block['items'] : array()
					)
				);
			} else {
				$parts[] = isset( $block['text'] ) ? $block['text'] : '';
			}
		}
		return array(
			'lang'      => $lang,
			'title'     => $tx( 'title' ),
			'authority' => is_array( $authority ),
			'blocks'    => $blocks,
			'text'      => implode( "\n\n", $parts ),
		);
	}

	/**
	 * The draft as block editor content, every text escaped.
	 *
	 * @param list<array{type: string, text?: string, items?: list<string>}> $blocks Blocks.
	 * @return string
	 */
	public static function page_content( array $blocks ) {
		$out = array();
		foreach ( $blocks as $block ) {
			if ( 'h' === $block['type'] ) {
				$out[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( isset( $block['text'] ) ? $block['text'] : '' ) . "</h2>\n<!-- /wp:heading -->";
			} elseif ( 'ul' === $block['type'] ) {
				$items = '';
				foreach ( isset( $block['items'] ) ? $block['items'] : array() as $item ) {
					$items .= "<!-- wp:list-item -->\n<li>" . esc_html( $item ) . "</li>\n<!-- /wp:list-item -->";
				}
				$out[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $items . "</ul>\n<!-- /wp:list -->";
			} else {
				$out[] = "<!-- wp:paragraph -->\n<p>" . esc_html( isset( $block['text'] ) ? $block['text'] : '' ) . "</p>\n<!-- /wp:paragraph -->";
			}
		}
		return implode( "\n\n", $out );
	}

	/**
	 * The shop's own details to start the draft with: name, address, the store's sender email
	 * (WooCommerce, Settings, Emails), today's date, the shop language and country.
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		$email = self::option_text( 'woocommerce_email_from_address', '' );
		return array(
			'lang'    => Shopproof_Notes::shop_language(),
			'country' => Shopproof_Settings::all()['country'],
			'shop'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'url'     => home_url( '/' ),
			'email'   => is_email( $email ) ? $email : self::option_text( 'admin_email', '' ),
			'date'    => self::today(),
		);
	}

	/**
	 * True when Shopproof Accessibility is active; its statement helper adds what its scan found.
	 *
	 * @return bool
	 */
	public static function accessibility_plugin_active() {
		return defined( 'SHOPPROOF_A11Y_VERSION' );
	}

	/**
	 * Published pages that look like an accessibility statement, by their title.
	 *
	 * @return list<int> Page IDs.
	 */
	public static function statement_pages() {
		$texts  = self::texts();
		$titles = array();
		foreach ( $texts['languages'] as $t ) {
			if ( isset( $t['title'] ) ) {
				$titles[] = $t['title'];
			}
		}
		$found = array();
		foreach ( array_merge( $titles, array( 'Barrierefreiheit', 'Accessibility', 'Accessibilité', 'Accessibilità', 'Toegankelijkheid' ) ) as $title ) {
			$query = new WP_Query(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					's'              => $title,
					'search_columns' => array( 'post_title' ),
					'fields'         => 'ids',
					'posts_per_page' => 5,
					'no_found_rows'  => true,
				)
			);
			foreach ( (array) $query->posts as $post ) {
				$id = $post instanceof WP_Post ? $post->ID : $post;
				if ( is_int( $id ) ) {
					$found[ $id ] = true;
				}
			}
			if ( count( $found ) >= 5 ) {
				break;
			}
		}//end foreach
		return array_keys( $found );
	}

	/**
	 * Values from the form, cleaned.
	 *
	 * @return array<string,string>
	 */
	private static function posted() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
		$text   = static function ( string $key ): string {
			return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		};
		$area   = static function ( string $key ): string {
			return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
		};
		$values = array(
			'lang'     => sanitize_key( $text( 'shopproof_a11y_lang' ) ),
			'country'  => Shopproof_Settings::all()['country'],
			'shop'     => $text( 'shopproof_a11y_shop' ),
			'url'      => esc_url_raw( $text( 'shopproof_a11y_url' ) ),
			'email'    => sanitize_email( $text( 'shopproof_a11y_email' ) ),
			'date'     => self::today(),
			'about'    => $text( 'shopproof_a11y_about' ),
			'measures' => $area( 'shopproof_a11y_measures' ),
			'barriers' => $area( 'shopproof_a11y_barriers' ),
		);
		// phpcs:enable
		return $values;
	}

	/**
	 * Create the draft page and open it in the editor. Nothing is published.
	 *
	 * @return void
	 */
	public static function handle_create() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::ACTION );
		$draft   = self::statement( self::posted() );
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $draft['title'],
				'post_content' => self::page_content( $draft['blocks'] ),
			),
			true
		);
		if ( is_wp_error( $page_id ) || ! $page_id ) {
			wp_safe_redirect( Shopproof_Admin::url( 'accessibility', array( 'shopproof_notice' => 'a11y_failed' ) ) );
			exit;
		}
		wp_safe_redirect(
			Shopproof_Admin::url(
				'accessibility',
				array(
					'shopproof_notice' => 'a11y_created',
					'shopproof_page'   => (string) $page_id,
				)
			)
		);
		exit;
	}

	/**
	 * The tab on the Shopproof page.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	public static function render( $notice ) {
		$values = self::defaults();
		$draft  = self::statement( $values );
		$pages  = self::statement_pages();
		$langs  = array(
			'en' => __( 'English', 'shopproof' ),
			'de' => __( 'German', 'shopproof' ),
			'fr' => __( 'French', 'shopproof' ),
			'it' => __( 'Italian', 'shopproof' ),
			'nl' => __( 'Dutch', 'shopproof' ),
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$created = isset( $_GET['shopproof_page'] ) && is_string( $_GET['shopproof_page'] ) ? absint( $_GET['shopproof_page'] ) : 0;
		?>
		<h2 id="shopproof-a11y"><?php esc_html_e( 'Accessibility statement', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Since 28 June 2025, most shops that sell to consumers in the EU must make their shop accessible and publish an accessibility statement: what the shop does for accessibility, the barriers it knows of, how to report one and which authority to contact. Very small businesses (fewer than 10 people and no more than 2 million euros a year) are exempt for their services. Most shops link the statement in the footer, next to the legal notice and privacy policy.', 'shopproof' ); ?></p>
		<?php if ( 'a11y_created' === $notice && $created > 0 ) : ?>
			<div class="notice notice-success inline"><p>
				<?php esc_html_e( 'The draft page is saved. It is not published yet.', 'shopproof' ); ?>
				<a href="<?php echo esc_url( (string) get_edit_post_link( $created, 'url' ) ); ?>"><?php esc_html_e( 'Open it in the editor', 'shopproof' ); ?></a>
			</p></div>
		<?php elseif ( 'a11y_failed' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'The draft page could not be saved. Try again, or copy the text below.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<?php if ( self::accessibility_plugin_active() ) : ?>
			<div class="notice notice-info inline"><p>
				<?php esc_html_e( 'Shopproof Accessibility is active. Its statement helper writes the same draft and adds what its check found and fixed, so use that one.', 'shopproof' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=shopproof-accessibility' ) ); ?>"><?php esc_html_e( 'Open Shopproof Accessibility', 'shopproof' ); ?></a>
			</p></div>
		<?php else : ?>
			<p><?php esc_html_e( 'To find and fix barriers in your shop\'s pages, you can add the free Shopproof Accessibility plugin. It changes the page code, with no overlay, and its statement helper adds what it found and fixed.', 'shopproof' ); ?>
			<a href="https://wordpress.org/plugins/shopproof-accessibility/" target="_blank" rel="noopener"><?php esc_html_e( 'Shopproof Accessibility on WordPress.org', 'shopproof' ); ?></a></p>
		<?php endif; ?>
		<h3><?php esc_html_e( 'Is it linked?', 'shopproof' ); ?></h3>
		<?php if ( array() !== $pages ) : ?>
			<p>
			<?php
			$links = array();
			foreach ( $pages as $page_id ) {
				$links[] = '<a href="' . esc_url( (string) get_permalink( $page_id ) ) . '">' . esc_html( get_the_title( $page_id ) ) . '</a>';
			}
			/* translators: %s: page titles with links */
			echo wp_kses_post( sprintf( __( 'Published page that looks like a statement: %s. Make sure your footer links to it.', 'shopproof' ), implode( ', ', $links ) ) );
			?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'We found no published page titled like an accessibility statement.', 'shopproof' ); ?></p>
		<?php endif; ?>
		<p>
			<?php esc_html_e( 'The placement check on the Withdrawal button tab also shows, for each page, whether it links to accessibility information.', 'shopproof' ); ?>
			<a href="<?php echo esc_url( Shopproof_Admin::url( 'withdrawal' ) . '#shopproof-placement-heading' ); ?>"><?php esc_html_e( 'Open the placement check', 'shopproof' ); ?></a>
		</p>
		<h3><?php esc_html_e( 'Write a draft', 'shopproof' ); ?></h3>
		<p><?php esc_html_e( 'Fill in what you know. Shopproof saves a draft page for you to read, change and publish; nothing is published by itself and nothing is stored apart from the draft page. The draft never says your shop is fully accessible. It says what you work towards and what you did.', 'shopproof' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<?php wp_nonce_field( self::ACTION ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="shopproof-a11y-lang"><?php esc_html_e( 'Language', 'shopproof' ); ?></label></th>
					<td><select id="shopproof-a11y-lang" name="shopproof_a11y_lang">
						<?php foreach ( $langs as $code => $name ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $draft['lang'], $code ); ?>><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-a11y-shop"><?php esc_html_e( 'Shop name', 'shopproof' ); ?></label></th>
					<td><input type="text" id="shopproof-a11y-shop" name="shopproof_a11y_shop" value="<?php echo esc_attr( $values['shop'] ); ?>" class="regular-text" maxlength="120" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-a11y-url"><?php esc_html_e( 'Shop address', 'shopproof' ); ?></label></th>
					<td><input type="url" id="shopproof-a11y-url" name="shopproof_a11y_url" value="<?php echo esc_attr( $values['url'] ); ?>" class="regular-text" maxlength="200" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-a11y-email"><?php esc_html_e( 'Email for reports', 'shopproof' ); ?></label></th>
					<td><input type="email" id="shopproof-a11y-email" name="shopproof_a11y_email" value="<?php echo esc_attr( $values['email'] ); ?>" class="regular-text" maxlength="200" />
					<p class="description"><?php esc_html_e( 'Where shoppers tell you about a barrier. It goes on the page.', 'shopproof' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-a11y-about"><?php esc_html_e( 'What shoppers can do (optional)', 'shopproof' ); ?></label></th>
					<td><input type="text" id="shopproof-a11y-about" name="shopproof_a11y_about" value="" class="large-text" maxlength="300" />
					<p class="description"><?php esc_html_e( 'One sentence. Leave it empty for: browse products, choose options, put them in the cart and order.', 'shopproof' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-a11y-measures"><?php esc_html_e( 'What you have done (optional)', 'shopproof' ); ?></label></th>
					<td><textarea id="shopproof-a11y-measures" name="shopproof_a11y_measures" rows="4" class="large-text"></textarea>
					<p class="description"><?php esc_html_e( 'One item per line, for example: All product photos have a text description.', 'shopproof' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-a11y-barriers"><?php esc_html_e( 'Barriers you know of (optional)', 'shopproof' ); ?></label></th>
					<td><textarea id="shopproof-a11y-barriers" name="shopproof_a11y_barriers" rows="4" class="large-text"></textarea>
					<p class="description"><?php esc_html_e( 'One item per line, for example: The size guide is hard to use with a keyboard.', 'shopproof' ); ?></p></td>
				</tr>
			</table>
			<?php if ( ! $draft['authority'] ) : ?>
				<p class="description"><?php esc_html_e( 'Shopproof knows the authority for Austria, Germany, France, Italy and the Netherlands. For your country the draft leaves a marked gap for you to fill in.', 'shopproof' ); ?></p>
			<?php endif; ?>
			<?php submit_button( __( 'Save as a draft page', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<h3><?php esc_html_e( 'Or copy the text', 'shopproof' ); ?></h3>
		<p><?php esc_html_e( 'The draft with your shop\'s details, to paste into a page yourself:', 'shopproof' ); ?></p>
		<textarea readonly="readonly" rows="14" class="large-text" aria-label="<?php esc_attr_e( 'Statement to copy', 'shopproof' ); ?>"><?php echo esc_textarea( $draft['text'] ); ?></textarea>
		<p class="description"><?php esc_html_e( 'Technical help, not legal advice. Read the draft and change anything that does not fit your shop before you publish it.', 'shopproof' ); ?></p>
		<?php
	}
}
