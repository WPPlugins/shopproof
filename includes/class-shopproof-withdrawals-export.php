<?php
/**
 * CSV export of the withdrawals list (WooCommerce, Withdrawals), for the shop's records,
 * accountant or a spreadsheet. Only shop managers can export, through a button above the list;
 * the file is built on the fly and never stored on the server.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Withdrawals CSV export.
 */
class Shopproof_Withdrawals_Export {

	const ACTION = 'shopproof_export_withdrawals';
	const BATCH  = 200;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'manage_posts_extra_tablenav', array( __CLASS__, 'button' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/**
	 * The export link above the withdrawals list.
	 *
	 * @param mixed $which 'top' or 'bottom'.
	 * @return void
	 */
	public static function button( $which ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( 'top' !== $which || ! $screen || Shopproof_Withdrawals::POST_TYPE !== $screen->post_type || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		echo '<div class="alignleft actions"><a class="button" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Export all as CSV', 'shopproof' ) . '</a></div>';
	}

	/**
	 * The export link with its nonce.
	 *
	 * @return string
	 */
	public static function url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION ), self::ACTION );
	}

	/**
	 * The column headings.
	 *
	 * @return list<string>
	 */
	public static function headings() {
		return array(
			__( 'Reference', 'shopproof' ),
			__( 'Received (UTC)', 'shopproof' ),
			__( 'Name', 'shopproof' ),
			__( 'Email address', 'shopproof' ),
			__( 'Order number', 'shopproof' ),
			__( 'Order date', 'shopproof' ),
			__( 'Items', 'shopproof' ),
			__( 'Additional information', 'shopproof' ),
			__( 'Country', 'shopproof' ),
			__( 'Language', 'shopproof' ),
			__( 'Matched order ID', 'shopproof' ),
			__( 'Acknowledgement sent', 'shopproof' ),
			__( 'Goods received on', 'shopproof' ),
			__( 'Refunded on', 'shopproof' ),
		);
	}

	/**
	 * One withdrawal as a CSV row.
	 *
	 * @param int $id Withdrawal record.
	 * @return list<string>
	 */
	public static function row( $id ) {
		$data    = Shopproof_Withdrawals::data( $id );
		$receipt = Shopproof_Withdrawals::receipt_state( $id );
		$meta    = static function ( string $key ) use ( $id ) {
			$value = get_post_meta( $id, $key, true );
			return is_string( $value ) ? $value : '';
		};
		return array_map(
			array( __CLASS__, 'cell' ),
			array(
				$data['reference'],
				$data['received_at'],
				$data['name'],
				$data['email'],
				$data['order'],
				$data['order_date'],
				$data['items'],
				$data['details'],
				$data['country'],
				$data['lang'],
				$data['order_id'],
				'yes' === $receipt ? __( 'yes', 'shopproof' ) : ( 'no' === $receipt ? __( 'no', 'shopproof' ) : '' ),
				$meta( Shopproof_Withdrawal_Clock::DELIVERED ),
				$meta( Shopproof_Withdrawal_Clock::REFUNDED ),
			)
		);
	}

	/**
	 * A cell that spreadsheet apps will not run as a formula: text starting with = + - @ or a
	 * tab or return gets a leading apostrophe.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function cell( $value ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * Send the CSV file.
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="withdrawals-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			exit;
		}
		self::write( $out );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output stream.
		exit;
	}

	/**
	 * Write the whole list, newest first, in batches.
	 *
	 * @param resource $out Stream.
	 * @return int Rows written, without the heading row.
	 */
	public static function write( $out ) {
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- byte order mark so spreadsheet apps read UTF-8.
		fputcsv( $out, self::headings(), ',', '"', '\\' );
		$count = 0;
		$page  = 1;
		do {
			$ids = get_posts(
				array(
					'post_type'              => Shopproof_Withdrawals::POST_TYPE,
					'post_status'            => 'any',
					'posts_per_page'         => self::BATCH,
					'paged'                  => $page,
					'orderby'                => 'date',
					'order'                  => 'DESC',
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
				)
			);
			$got = count( $ids );
			foreach ( $ids as $id ) {
				fputcsv( $out, self::row( (int) ( is_numeric( $id ) ? $id : 0 ) ), ',', '"', '\\' );
				++$count;
			}
			++$page;
		} while ( self::BATCH === $got );
		return $count;
	}
}
