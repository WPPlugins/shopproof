<?php
/**
 * Product safety details for eBay and Amazon (decision 0046), on the Product safety tab.
 *
 * For eBay, the merchant downloads eBay's own "Edit price and quantity" file from Seller Hub, chooses
 * it here, and gets the same file back with the product safety columns filled in from the shop,
 * matched by SKU (eBay's "Custom label"). Amazon: two files, the contacts to enter once in Seller
 * Central and the SKU columns for Amazon's inventory file. Nothing is sent anywhere: the files are
 * built on the site and downloaded by the merchant. The result waits for one hour for the user who
 * made it, then WordPress removes it.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Marketplace files screen.
 */
class Shopproof_Marketplace_Admin {

	const EBAY     = 'shopproof_marketplace_ebay';
	const AMAZON   = 'shopproof_marketplace_amazon';
	const DOWNLOAD = 'shopproof_marketplace_download';
	const RESULT   = 'shopproof_marketplace_';
	const MAX_SIZE = 8388608;
	const SHOWN    = 200;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_' . self::EBAY, array( __CLASS__, 'handle_ebay' ) );
		add_action( 'admin_post_' . self::AMAZON, array( __CLASS__, 'handle_amazon' ) );
		add_action( 'admin_post_' . self::DOWNLOAD, array( __CLASS__, 'handle_download' ) );
	}

	/**
	 * Stop unless the user may manage WooCommerce and the nonce is valid.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private static function check( $action ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Back to the section on the Product safety tab.
	 *
	 * @return void
	 */
	private static function back() {
		wp_safe_redirect( Shopproof_Admin::url( 'safety' ) . '#shopproof-marketplaces' );
		exit;
	}

	/**
	 * Keep a result for the current user for one hour. A result the site could not store (for
	 * example a large eBay file on an object cache with a size limit per item) is replaced by an
	 * error, so the page never shows nothing or an older result instead.
	 *
	 * @param array<string,mixed> $result Result.
	 * @return bool Whether the result itself was stored.
	 */
	public static function keep( array $result ) {
		$key = self::RESULT . get_current_user_id();
		set_transient( $key, $result, HOUR_IN_SECONDS );
		if ( get_transient( $key ) == $result ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- arrays read back from the cache compare by value.
			return true;
		}
		delete_transient( $key );
		set_transient(
			$key,
			array(
				'kind'  => isset( $result['kind'] ) && is_string( $result['kind'] ) ? $result['kind'] : 'ebay',
				'error' => 'not-stored',
			),
			HOUR_IN_SECONDS
		);
		return false;
	}

	/**
	 * The current user's last result, or null.
	 *
	 * @return array<string,mixed>|null
	 */
	private static function result() {
		$result = get_transient( self::RESULT . get_current_user_id() );
		if ( ! is_array( $result ) ) {
			return null;
		}
		$out = array();
		foreach ( $result as $key => $value ) {
			$out[ (string) $key ] = $value;
		}
		return $out;
	}

	/**
	 * A product's safety details as the export reads them: manufacturer and responsible person.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array{manufacturer:array<string,string>,responsible:array<string,string>|null}
	 */
	public static function parties( $product ) {
		$data  = Shopproof_Safety::for_product( $product );
		$party = static function ( string $prefix ) use ( $data ) {
			return array(
				'name'    => $data[ $prefix . '_name' ],
				'address' => $data[ $prefix . '_address' ],
				'email'   => $data[ $prefix . '_email' ],
				'url'     => $data[ $prefix . '_url' ],
			);
		};
		return array(
			'manufacturer' => $party( 'manufacturer' ),
			'responsible'  => '' !== $data['responsible_name'] ? $party( 'responsible' ) : null,
		);
	}

	/**
	 * The safety details of the product or variation with this SKU, or null.
	 *
	 * @param string $sku SKU.
	 * @return array<string,mixed>|null
	 */
	public static function lookup( $sku ) {
		$id      = wc_get_product_id_by_sku( $sku );
		$product = $id ? wc_get_product( $id ) : null;
		return $product instanceof WC_Product ? self::parties( $product ) : null;
	}

	/**
	 * Fill the uploaded eBay file.
	 *
	 * @return void
	 */
	public static function handle_ebay() {
		self::check( self::EBAY );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked in check(); only the temporary path and error code are read, and the file is parsed as data.
		$file  = isset( $_FILES['shopproof_ebay_file'] ) && is_array( $_FILES['shopproof_ebay_file'] ) ? $_FILES['shopproof_ebay_file'] : array();
		$path  = isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] ) ? $file['tmp_name'] : '';
		$error = isset( $file['error'] ) && is_int( $file['error'] ) ? $file['error'] : UPLOAD_ERR_NO_FILE;
		if ( '' === $path || UPLOAD_ERR_OK !== $error || ! is_uploaded_file( $path ) ) {
			self::keep(
				array(
					'kind'  => 'ebay',
					'error' => 'no-file',
				)
			);
			self::back();
		}
		if ( filesize( $path ) > self::MAX_SIZE ) {
			self::keep(
				array(
					'kind'  => 'ebay',
					'error' => 'too-big',
				)
			);
			self::back();
		}
		$text   = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the uploaded file, read once.
		$merged = Shopproof_Marketplace_Export::ebay_merge( $text, array( __CLASS__, 'lookup' ) );
		self::keep( array( 'kind' => 'ebay' ) + $merged );
		self::back();
	}

	/**
	 * Make the Amazon files from every product and variation with a SKU.
	 *
	 * @return void
	 */
	public static function handle_amazon() {
		self::check( self::AMAZON );
		$types    = array_merge( array_keys( wc_get_product_types() ), array( 'variation' ) );
		$ids      = wc_get_products(
			array(
				'limit'   => -1,
				'return'  => 'ids',
				'status'  => array( 'publish', 'private' ),
				'type'    => $types,
				'orderby' => 'ID',
				'order'   => 'ASC',
			)
		);
		$products = array();
		$no_sku   = 0;
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			$product = is_numeric( $id ) ? wc_get_product( (int) $id ) : null;
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$sku = $product->get_sku( 'edit' );
			if ( '' === $sku ) {
				// A variation without its own SKU uses its parent's, which has its own row.
				++$no_sku;
				continue;
			}
			$products[] = array( 'sku' => $sku ) + self::parties( $product );
		}
		$files = Shopproof_Marketplace_Export::amazon_files( $products );
		self::keep(
			array(
				'kind'   => 'amazon',
				'error'  => '',
				'no_sku' => $no_sku,
			) + $files
		);
		self::back();
	}

	/**
	 * Send one file of the last result.
	 *
	 * @return void
	 */
	public static function handle_download() {
		self::check( self::DOWNLOAD );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked in check().
		$which  = isset( $_GET['file'] ) && is_string( $_GET['file'] ) ? sanitize_key( wp_unslash( $_GET['file'] ) ) : '';
		$result = self::result();
		$files  = array(
			'ebay'     => array( 'csv', 'ebay-product-safety' ),
			'contacts' => array( 'contacts', 'amazon-contacts' ),
			'listings' => array( 'listings', 'amazon-listings' ),
		);
		$key    = isset( $files[ $which ] ) ? $files[ $which ][0] : '';
		$csv    = null !== $result && '' !== $key && isset( $result[ $key ] ) && is_string( $result[ $key ] ) ? $result[ $key ] : null;
		if ( null === $csv ) {
			wp_die( esc_html__( 'This file is no longer here. Make it again.', 'shopproof' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $files[ $which ][1] . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a CSV download, not HTML.
		exit;
	}

	/**
	 * Why a listing or product was left out, or what to check, in words.
	 *
	 * @param string $code Problem or warning code.
	 * @return string
	 */
	public static function message( $code ) {
		$parts = explode( '.', $code, 2 );
		if ( 2 === count( $parts ) && in_array( $parts[0], array( 'manufacturer', 'responsible' ), true ) && 'missing' !== $parts[1] && 'cleared' !== $parts[1] ) {
			$who    = 'manufacturer' === $parts[0] ? __( 'Manufacturer', 'shopproof' ) : __( 'EU responsible person', 'shopproof' );
			$reason = array(
				'address'      => __( 'the postal address is empty or could not be read.', 'shopproof' ),
				'street'       => __( 'the address has no street.', 'shopproof' ),
				'postcode'     => __( 'the postcode could not be read. Write the address as street, then postcode and town, then country, each on its own line.', 'shopproof' ),
				'country'      => __( 'the country could not be read. Put the country on the last line of the address.', 'shopproof' ),
				'email'        => __( 'an email address is needed.', 'shopproof' ),
				'too-long'     => __( 'a detail is longer than eBay allows.', 'shopproof' ),
				'email-shared' => __( 'the same email address is used with other details. Amazon finds contacts by email address, so each needs its own.', 'shopproof' ),
			);
			/* translators: 1: Manufacturer or EU responsible person, 2: what is wrong. */
			return sprintf( __( '%1$s: %2$s', 'shopproof' ), $who, isset( $reason[ $parts[1] ] ) ? $reason[ $parts[1] ] : $parts[1] );
		}
		$messages = array(
			'not-ebay-file'        => __( 'This is not an eBay Seller Hub file. Download the "Edit price and quantity" file from eBay and choose it here without changing it.', 'shopproof' ),
			'item-number-format'   => __( 'A spreadsheet changed the item numbers in this file (for example to 1.23E+11). Download the file from eBay again and choose it here without opening it.', 'shopproof' ),
			'no-file'              => __( 'Choose the file from eBay first.', 'shopproof' ),
			'not-stored'           => __( 'The result is too large for this site to keep, so there is nothing to download. For eBay, download fewer listings at a time. Your host can also raise the size limit of the object cache.', 'shopproof' ),
			'too-big'              => __( 'This file is larger than 8 MB. Download fewer listings from eBay at a time.', 'shopproof' ),
			'not-revise'           => __( 'Not a listing to edit (the action is not Revise).', 'shopproof' ),
			'no-sku'               => __( 'No SKU (eBay: Custom label) to find the product in your shop.', 'shopproof' ),
			'not-in-shop'          => __( 'No product with this SKU in your shop.', 'shopproof' ),
			'variations-differ'    => __( 'Its variations have different safety details. eBay takes one set per listing.', 'shopproof' ),
			'manufacturer.missing' => __( 'No manufacturer is set.', 'shopproof' ),
			'responsible.missing'  => __( 'The manufacturer is outside the EU and no EU responsible person is set.', 'shopproof' ),
			'responsible.cleared'  => __( 'No EU responsible person is set, so eBay removes one this listing has.', 'shopproof' ),
		);
		return isset( $messages[ $code ] ) ? $messages[ $code ] : $code;
	}

	/**
	 * A download link for one file of the last result.
	 *
	 * @param string $which ebay, contacts or listings.
	 * @param string $label Link text.
	 * @return string
	 */
	private static function download_link( $which, $label ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DOWNLOAD . '&file=' . $which ), self::DOWNLOAD );
		return '<a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}

	/**
	 * The section on the Product safety tab.
	 *
	 * @return void
	 */
	public static function render() {
		$result = self::result();
		?>
		<h2 id="shopproof-marketplaces"><?php esc_html_e( 'Sell on eBay or Amazon', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'eBay and Amazon ask for the same product safety details as your product pages. Shopproof fills them in from the details on this tab, matched by SKU. Nothing is sent: you download the files and upload them yourself. Technical help, not legal advice.', 'shopproof' ); ?></p>

		<h3><?php esc_html_e( 'eBay', 'shopproof' ); ?></h3>
		<ol>
			<li><?php esc_html_e( 'In eBay Seller Hub, open Reports, then Uploads. Choose "Get template", then Listings and "Edit price and quantity", and download the file.', 'shopproof' ); ?></li>
			<li><?php esc_html_e( 'Choose that file here and click "Fill in safety details".', 'shopproof' ); ?></li>
			<li><?php esc_html_e( 'Upload the file you get back on the same eBay page, then check eBay\'s results report.', 'shopproof' ); ?></li>
		</ol>
		<p class="description"><?php esc_html_e( 'eBay removes details that are sent blank, so listings Shopproof cannot fill completely are left out of the file. The file also holds your prices and stock as eBay had them, so upload it soon after downloading it.', 'shopproof' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::EBAY ); ?>" />
			<?php wp_nonce_field( self::EBAY ); ?>
			<p>
				<label for="shopproof-ebay-file"><?php esc_html_e( 'File from eBay (CSV)', 'shopproof' ); ?></label><br />
				<input type="file" id="shopproof-ebay-file" name="shopproof_ebay_file" accept=".csv,text/csv" required />
			</p>
			<?php submit_button( __( 'Fill in safety details', 'shopproof' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
		if ( $result && isset( $result['kind'] ) && 'ebay' === $result['kind'] ) {
			self::render_result( $result );
		}
		?>

		<h3><?php esc_html_e( 'Amazon', 'shopproof' ); ?></h3>
		<ol>
			<li><?php esc_html_e( 'Click "Make Amazon files".', 'shopproof' ); ?></li>
			<li><?php esc_html_e( 'In Seller Central, enter each manufacturer and EU responsible person from the contacts file once. Amazon links listings to them by email address.', 'shopproof' ); ?></li>
			<li><?php esc_html_e( 'Copy the columns of the listings file into Amazon\'s inventory file for your products and upload it as a partial update.', 'shopproof' ); ?></li>
		</ol>
		<p class="description"><?php esc_html_e( 'Amazon takes warnings and safety information as documents or pictures, not as text. Add them in Seller Central.', 'shopproof' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::AMAZON ); ?>" />
			<?php wp_nonce_field( self::AMAZON ); ?>
			<?php submit_button( __( 'Make Amazon files', 'shopproof' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
		if ( $result && isset( $result['kind'] ) && 'amazon' === $result['kind'] ) {
			self::render_result( $result );
		}
	}

	/**
	 * The listings or products of a result, each with its status, problems and warnings.
	 *
	 * @param array<string,mixed> $result Result.
	 * @return list<array{item:string,sku:string,status:string,problems:list<string>,warnings:list<string>}>
	 */
	private static function rows( array $result ) {
		$text  = static function ( $row, string $key ) {
			return is_array( $row ) && isset( $row[ $key ] ) && is_string( $row[ $key ] ) ? $row[ $key ] : '';
		};
		$codes = static function ( $row, string $key ) {
			$out = array();
			foreach ( is_array( $row ) && isset( $row[ $key ] ) && is_array( $row[ $key ] ) ? $row[ $key ] : array() as $code ) {
				if ( is_string( $code ) ) {
					$out[] = $code;
				}
			}
			return $out;
		};
		$rows  = array();
		foreach ( isset( $result['rows'] ) && is_array( $result['rows'] ) ? $result['rows'] : array() as $row ) {
			$rows[] = array(
				'item'     => $text( $row, 'item' ),
				'sku'      => $text( $row, 'sku' ),
				'status'   => $text( $row, 'status' ),
				'problems' => $codes( $row, 'problems' ),
				'warnings' => $codes( $row, 'warnings' ),
			);
		}
		return $rows;
	}

	/**
	 * The last result: counts, downloads and what was left out.
	 *
	 * @param array<string,mixed> $result Result.
	 * @return void
	 */
	private static function render_result( array $result ) {
		$error = isset( $result['error'] ) && is_string( $result['error'] ) ? $result['error'] : '';
		if ( '' !== $error ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( self::message( $error ) ) . '</p></div>';
			return;
		}
		$rows   = self::rows( $result );
		$filled = isset( $result['filled'] ) && is_int( $result['filled'] ) ? $result['filled'] : 0;
		$no_sku = isset( $result['no_sku'] ) && is_int( $result['no_sku'] ) ? $result['no_sku'] : 0;
		$ebay   = isset( $result['kind'] ) && 'ebay' === $result['kind'];
		echo '<div class="notice ' . ( $filled ? 'notice-success' : 'notice-warning' ) . ' inline"><p>';
		echo esc_html(
			$ebay
				/* translators: 1: listings filled in, 2: listings in the file. */
				? sprintf( _n( '%1$d of %2$d listing filled in.', '%1$d of %2$d listings filled in.', count( $rows ), 'shopproof' ), $filled, count( $rows ) )
				/* translators: 1: products in the files, 2: products with a SKU. */
				: sprintf( _n( '%1$d of %2$d product with a SKU is in the files.', '%1$d of %2$d products with a SKU are in the files.', count( $rows ), 'shopproof' ), $filled, count( $rows ) )
		);
		if ( ! $ebay && $no_sku > 0 ) {
			echo ' ' . esc_html(
				/* translators: %d: products and variations without a SKU. */
				sprintf( _n( '%d product or variation has no SKU and is left out.', '%d products or variations have no SKU and are left out.', $no_sku, 'shopproof' ), $no_sku )
			);
		}
		echo '</p></div>';
		if ( $filled ) {
			echo '<p>';
			if ( $ebay ) {
				echo self::download_link( 'ebay', __( 'Download the filled eBay file', 'shopproof' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			} else {
				echo self::download_link( 'contacts', __( 'Download contacts', 'shopproof' ) ) . ' ' . self::download_link( 'listings', __( 'Download listings', 'shopproof' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			}
			echo '</p>';
		}
		$notes = array_values(
			array_filter(
				$rows,
				static function ( $row ) {
					return 'filled' !== $row['status'] || array() !== $row['warnings'];
				}
			)
		);
		if ( ! $notes ) {
			return;
		}
		echo '<table class="widefat striped" style="max-width:60em"><thead><tr>';
		if ( $ebay ) {
			echo '<th scope="col">' . esc_html__( 'eBay item number', 'shopproof' ) . '</th>';
		}
		echo '<th scope="col">' . esc_html__( 'SKU', 'shopproof' ) . '</th><th scope="col">' . esc_html__( 'In the file', 'shopproof' ) . '</th><th scope="col">' . esc_html__( 'What to check', 'shopproof' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( $notes, 0, self::SHOWN ) as $row ) {
			$lines = array_map( array( __CLASS__, 'message' ), array_merge( $row['problems'], $row['warnings'] ) );
			echo '<tr>';
			if ( $ebay ) {
				echo '<td>' . esc_html( $row['item'] ) . '</td>';
			}
			echo '<td>' . esc_html( $row['sku'] ) . '</td><td>' . ( 'filled' === $row['status'] ? esc_html__( 'Yes', 'shopproof' ) : esc_html__( 'No', 'shopproof' ) ) . '</td><td>' . implode( '<br />', array_map( 'esc_html', $lines ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( count( $notes ) > self::SHOWN ) {
			/* translators: %d: rows not shown. */
			echo '<p>' . esc_html( sprintf( __( 'And %d more.', 'shopproof' ), count( $notes ) - self::SHOWN ) ) . '</p>';
		}
	}
}
