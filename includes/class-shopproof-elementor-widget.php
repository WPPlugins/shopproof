<?php
/**
 * One Elementor widget class for all Shopproof pieces: Elementor registers one instance per
 * block, with the block's slug as its default argument (as Elementor does for WordPress widgets).
 * Loaded only after Elementor has loaded.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * A Shopproof piece as an Elementor widget.
 */
class Shopproof_Elementor_Widget extends \Elementor\Widget_Base {

	const ARG = 'shopproof_block';

	/**
	 * Icons in Elementor's own set, by block slug.
	 */
	const ICONS = array(
		'withdrawal-form'   => 'eicon-form-horizontal',
		'withdrawal-link'   => 'eicon-link',
		'model-form'        => 'eicon-document-file',
		'cancel-form'       => 'eicon-close-circle',
		'dispute-statement' => 'eicon-info-circle-o',
		'guarantee-notice'  => 'eicon-check-circle-o',
		'registrations'     => 'eicon-bullet-list',
		'review-notice'     => 'eicon-rating',
		'product-safety'    => 'eicon-warning',
		'durability-label'  => 'eicon-time-line',
		'energy-label'      => 'eicon-flash',
		'food-information'  => 'eicon-info-box',
		'price-notes'       => 'eicon-product-price',
	);

	/**
	 * The block slug, kept from the arguments: Elementor gives them to every instance it builds
	 * from page data, but keeps them as default arguments only on the registered widget type.
	 *
	 * @var string
	 */
	private $shopproof_slug = '';

	/**
	 * Widget.
	 *
	 * @param array<string,mixed>      $data Element data.
	 * @param array<string,mixed>|null $args Arguments, with the block slug.
	 */
	public function __construct( $data = array(), $args = null ) {
		if ( is_array( $args ) && isset( $args[ self::ARG ] ) && is_string( $args[ self::ARG ] ) ) {
			$this->shopproof_slug = $args[ self::ARG ];
		}
		parent::__construct( $data, $args );
	}

	/**
	 * The block this widget shows.
	 *
	 * @return string
	 */
	public function block() {
		$slug = '' !== $this->shopproof_slug ? $this->shopproof_slug : $this->get_default_args( self::ARG );
		return is_string( $slug ) && isset( Shopproof_Blocks::blocks()[ $slug ] ) ? $slug : '';
	}

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return Shopproof_Elementor::widget_name( $this->block() );
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return Shopproof_Elementor::meta( $this->block() )['title'];
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		$icons = self::ICONS;
		return isset( $icons[ $this->block() ] ) ? $icons[ $this->block() ] : 'eicon-lock-user';
	}

	/**
	 * Widget group.
	 *
	 * @return list<string>
	 */
	public function get_categories() {
		return array( Shopproof_Elementor::CATEGORY );
	}

	/**
	 * Search words, the same as the block's.
	 *
	 * @return list<string>
	 */
	public function get_keywords() {
		return Shopproof_Elementor::meta( $this->block() )['keywords'];
	}

	/**
	 * The widget's options: the same as the block's.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$slug = $this->block();
		$meta = Shopproof_Elementor::meta( $slug );
		$tab  = isset( Shopproof_Blocks::blocks()[ $slug ] ) ? Shopproof_Blocks::blocks()[ $slug ]['tab'] : 'overview';
		$this->start_controls_section(
			'shopproof_content',
			array(
				'label' => $meta['title'],
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'shopproof_about',
			array(
				'type' => \Elementor\Controls_Manager::RAW_HTML,
				'raw'  => esc_html( $meta['description'] ) . ' <a href="' . esc_url( Shopproof_Admin::url( $tab ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open the Shopproof page', 'shopproof' ) . '</a>',
			)
		);
		if ( 'product-safety' === $slug ) {
			$this->add_control(
				'layout',
				array(
					'label'   => __( 'Layout', 'shopproof' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'full',
					'options' => array(
						'full'    => __( 'With heading', 'shopproof' ),
						'compact' => __( 'One line that opens', 'shopproof' ),
					),
				)
			);
		}
		if ( 'durability-label' === $slug ) {
			$this->add_control(
				'display',
				array(
					'label'   => __( 'Label', 'shopproof' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => '',
					'options' => array(
						''       => __( 'As set for the product', 'shopproof' ),
						'nested' => __( 'Small strip that opens', 'shopproof' ),
						'full'   => __( 'Full label', 'shopproof' ),
					),
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Draw the piece, or in Elementor's editor a note when it has nothing to show yet.
	 *
	 * @return void
	 */
	protected function render() {
		$slug = $this->block();
		if ( '' === $slug ) {
			return;
		}
		$settings = $this->get_settings_for_display();
		$html     = Shopproof_Blocks::render( $slug, is_array( $settings ) ? $settings : array() );
		if ( '' === $html && Shopproof_Elementor::editing() ) {
			$html = '<p class="shopproof-block-note" style="padding:12px 16px;border:1px dashed currentColor;">' . esc_html( Shopproof_Blocks::empty_text( $slug ) ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the shortcodes escape their own output.
	}
}
