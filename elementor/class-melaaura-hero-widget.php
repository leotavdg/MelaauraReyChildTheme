<?php
/**
 * Melaaura Hero — native Elementor widget.
 *
 * Renders a single <section class="mela-hero"> with the slide data passed in
 * as a JSON `data-slides` attribute. All animation + behaviour lives in the
 * vanilla-JS file registered under the handle `melaaura-hero` (see
 * rey-child/assets/hero/melaaura-hero.js).
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;

class Melaaura_Hero_Widget extends Widget_Base {

	public function get_name() { return 'melaaura_hero'; }

	public function get_title() { return __( 'Melaaura Hero', 'rey-child' ); }

	public function get_icon() { return 'eicon-slider-full-screen'; }

	public function get_categories() { return [ 'melaaura' ]; }

	public function get_keywords() {
		return [ 'hero', 'slider', 'cinematic', 'blob', 'melaaura' ];
	}

	public function get_style_depends() {
		return [ 'melaaura-hero-fonts', 'melaaura-hero' ];
	}

	public function get_script_depends() {
		return [ 'melaaura-hero' ];
	}

	protected function register_controls() {

		// ── Slides repeater ────────────────────────────────────────────────
		$this->start_controls_section( 'section_slides', [
			'label' => __( 'Slides', 'rey-child' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'image', [
			'label'   => __( 'Image', 'rey-child' ),
			'type'    => Controls_Manager::MEDIA,
			'default' => [ 'url' => '' ],
		] );

		$repeater->add_control( 'eyebrow', [
			'label'   => __( 'Eyebrow', 'rey-child' ),
			'type'    => Controls_Manager::TEXT,
			'default' => 'Collection',
		] );

		$repeater->add_control( 'word1', [
			'label'       => __( 'Headline — line 1', 'rey-child' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => 'Your room,',
			'description' => __( 'The huge centred two-word headline. Comma stays here.', 'rey-child' ),
		] );

		$repeater->add_control( 'word2', [
			'label'   => __( 'Headline — line 2', 'rey-child' ),
			'type'    => Controls_Manager::TEXT,
			'default' => 'your light.',
		] );

		$repeater->add_control( 'creator_name', [
			'label'   => __( 'Creator / Collection name', 'rey-child' ),
			'type'    => Controls_Manager::TEXT,
			'default' => 'Yuna 203',
		] );

		$repeater->add_control( 'creator_line', [
			'label'       => __( 'Creator caption', 'rey-child' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => 'is the bedroom suite, lit by morning.',
			'description' => __( 'Reads: “<strong>{Creator}</strong> {caption}”.', 'rey-child' ),
		] );

		$repeater->add_control( 'thumb', [
			'label'       => __( 'Card thumbnail (optional)', 'rey-child' ),
			'type'        => Controls_Manager::MEDIA,
			'default'     => [ 'url' => '' ],
			'description' => __( 'Falls back to the slide image if left empty.', 'rey-child' ),
		] );

		$base = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/hero/';

		$this->add_control( 'slides', [
			'label'       => __( 'Slides', 'rey-child' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ word1 }}} {{{ word2 }}}',
			'default'     => [
				[ 'image' => [ 'url' => $base . 'hero-1.jpg' ],         'eyebrow' => 'Bedroom Suite',      'word1' => 'Your room,',     'word2' => 'your light.',          'creator_name' => 'Yuna 203',       'creator_line' => 'is the bedroom suite, lit by morning.' ],
				[ 'image' => [ 'url' => $base . 'hero-3.jpg' ],         'eyebrow' => 'George Collection',  'word1' => 'Speak',          'word2' => 'volumes.',             'creator_name' => 'George',         'creator_line' => 'is the upholstery for long, low-voltage evenings.' ],
				[ 'image' => [ 'url' => $base . 'hero-2.jpg' ],         'eyebrow' => 'Outdoor Living',     'word1' => 'Outside,',       'word2' => 'at ease.',             'creator_name' => 'Talenti',        'creator_line' => 'is composing outdoor rooms for the western light.' ],
				[ 'image' => [ 'url' => $base . 'hero-4.jpg' ],         'eyebrow' => 'Atelier · Java',     'word1' => 'Hand-woven.',    'word2' => 'Place-specific.',      'creator_name' => 'Itaca Atelier',  'creator_line' => 'is hand-finishing weaves, sun-resistant by design.' ],
				[ 'image' => [ 'url' => $base . 'custom-furniture.jpg' ],'eyebrow' => 'Bespoke Programme', 'word1' => 'Made just',      'word2' => 'for you.',             'creator_name' => 'The Atelier',    'creator_line' => 'is producing custom teak and rattan, signed and numbered.' ],
				[ 'image' => [ 'url' => $base . 'hospitality.jpg' ],    'eyebrow' => 'Hospitality',        'word1' => 'Hotels,',        'word2' => 'considered.',          'creator_name' => 'Trade Studio',   'creator_line' => 'is specifying for flagships, restaurants, and lobbies.' ],
			],
		] );

		$this->end_controls_section();

		// ── Detail strings ─────────────────────────────────────────────────
		$this->start_controls_section( 'section_details', [
			'label' => __( 'Details', 'rey-child' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		] );

		$this->add_control( 'duration', [
			'label'       => __( 'Auto-advance (ms)', 'rey-child' ),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 6000,
			'min'         => 1500,
			'max'         => 20000,
			'step'        => 250,
			'description' => __( 'Time each slide stays on screen before the blob commits to the next one.', 'rey-child' ),
		] );

		$this->add_control( 'edge_text', [
			'label'   => __( 'Right-edge label', 'rey-child' ),
			'type'    => Controls_Manager::TEXT,
			'default' => 'Melaaura · Established Los Angeles · Est. 2014',
		] );

		$this->add_control( 'foot_text', [
			'label'   => __( 'Bottom-centre line', 'rey-child' ),
			'type'    => Controls_Manager::TEXT,
			'default' => 'Los Angeles · 72°F · Clear  —  Scroll to enter',
		] );

		$this->add_control( 'card_href', [
			'label'   => __( 'Creator card link', 'rey-child' ),
			'type'    => Controls_Manager::URL,
			'default' => [ 'url' => '#' ],
			'placeholder' => __( 'https://your-link.com', 'rey-child' ),
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		// Build slide payload for the JS — same shape the data-slides reader expects.
		$slides = [];
		foreach ( (array) ( $s['slides'] ?? [] ) as $row ) {
			$img   = isset( $row['image']['url'] ) ? trim( (string) $row['image']['url'] ) : '';
			$thumb = isset( $row['thumb']['url'] ) ? trim( (string) $row['thumb']['url'] ) : '';
			if ( $img === '' ) { continue; } // skip slides with no image
			$word1 = (string) ( $row['word1'] ?? '' );
			$word2 = (string) ( $row['word2'] ?? '' );

			$slides[] = [
				'img'     => $img,
				'thumb'   => $thumb !== '' ? $thumb : $img,
				'eyebrow' => (string) ( $row['eyebrow'] ?? '' ),
				'words'   => array_values( array_filter( [ $word1, $word2 ], function ( $v ) { return $v !== ''; } ) ),
				'creator' => [
					'name' => (string) ( $row['creator_name'] ?? '' ),
					'line' => (string) ( $row['creator_line'] ?? '' ),
				],
			];
		}

		if ( empty( $slides ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div style="padding:40px;text-align:center;color:#888;border:1px dashed #ccc;border-radius:12px;font-family:sans-serif">';
				echo esc_html__( 'Melaaura Hero — add at least one slide with an image to preview.', 'rey-child' );
				echo '</div>';
			}
			return;
		}

		$href = isset( $s['card_href']['url'] ) && $s['card_href']['url'] !== ''
			? $s['card_href']['url']
			: '#';

		$duration  = max( 1500, (int) ( $s['duration'] ?? 6000 ) );
		$edge_text = (string) ( $s['edge_text'] ?? '' );
		$foot_text = (string) ( $s['foot_text'] ?? '' );

		$json = wp_json_encode( $slides, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		// First slide → SSR scaffold (visible without JS, and visible inside
		// the Elementor editor preview where our dynamic boot sometimes
		// doesn't fire). The JS clears this scaffold before building its
		// own cinematic DOM, so there's no duplication when JS does run.
		$first        = $slides[0];
		$first_img    = $first['img'];
		$first_w1     = isset( $first['words'][0] ) ? $first['words'][0] : '';
		$first_w2     = isset( $first['words'][1] ) ? $first['words'][1] : '';
		$first_eye    = $first['eyebrow'];
		$total        = count( $slides );
		$creator_name = $first['creator']['name'] ?? '';
		$creator_line = $first['creator']['line'] ?? '';

		printf(
			'<section class="mela-hero" data-duration="%d" data-edge="%s" data-foot="%s" data-card-href="%s" data-slides="%s">',
			$duration,
			esc_attr( $edge_text ),
			esc_attr( $foot_text ),
			esc_url( $href ),
			esc_attr( $json )
		);

		// Background — first slide visible immediately.
		printf(
			'<div class="mela-hero__bg is-active" style="background-image:url(%s)"></div>',
			esc_url( $first_img )
		);

		// Veils
		echo '<div class="mela-hero__veil mela-hero__veil--grad"></div>';
		echo '<div class="mela-hero__veil mela-hero__veil--radial"></div>';
		echo '<div class="mela-hero__veil mela-hero__veil--side"></div>';

		// Foreground UI scaffold — eyebrow, headline, foot, edge mark.
		echo '<div class="mela-hero__fg">';

		// Corner brackets (same offsets as JS port)
		$br = function ( $style ) { echo '<span class="mela-hero__br" style="' . esc_attr( $style ) . '"></span>'; };
		$br( 'left:60px;top:130px;width:22px;height:1px' );
		$br( 'left:60px;top:130px;width:1px;height:22px' );
		$br( 'right:60px;top:130px;width:22px;height:1px' );
		$br( 'right:60px;top:130px;width:1px;height:22px' );
		$br( 'left:60px;bottom:80px;width:22px;height:1px' );
		$br( 'left:60px;bottom:80px;width:1px;height:22px;transform:translateY(-21px)' );
		$br( 'right:60px;bottom:80px;width:22px;height:1px' );
		$br( 'right:60px;bottom:80px;width:1px;height:22px;transform:translateY(-21px)' );

		// Right-edge rotated mark
		printf( '<div class="mela-hero__edge">%s</div>', esc_html( $edge_text ) );

		// Centre headline
		echo '<div class="mela-hero__center"><h1 class="mela-hero__h1">';
		if ( $first_w1 !== '' ) {
			printf( '<span class="mela-hero__word"><span style="transform:none">%s</span></span>', esc_html( $first_w1 ) );
		}
		if ( $first_w2 !== '' ) {
			printf( '<span class="mela-hero__word"><span style="transform:none">%s</span></span>', esc_html( $first_w2 ) );
		}
		echo '</h1></div>';

		// Eyebrow
		printf(
			'<div class="mela-hero__eyebrow"><div class="mela-hero__eyebrow-rule"></div><div class="mela-hero__eyebrow-text">%s   ·   %s</div></div>',
			esc_html( sprintf( '%02d / %02d', 1, $total ) ),
			esc_html( $first_eye )
		);

		// Creator card
		printf(
			'<a class="mela-hero__card" href="%s">'
				. '<span class="mela-hero__card-thumb" style="background-image:url(%s)"></span>'
				. '<div class="mela-hero__card-body">'
					. '<div class="mela-hero__card-kicker">Now showing</div>'
					. '<h3 class="mela-hero__card-title">'
						. '<span class="mela-hero__card-name">%s</span>'
						. '<span class="mela-hero__card-line">%s</span>'
					. '</h3>'
				. '</div>'
			. '</a>',
			esc_url( $href ),
			esc_url( $first['thumb'] ?? $first_img ),
			esc_html( $creator_name ),
			esc_html( $creator_line )
		);

		// Ticker
		echo '<div class="mela-hero__ticker">';
		for ( $k = 0; $k < $total; $k++ ) {
			printf(
				'<button type="button" class="mela-hero__tick%s" aria-label="Slide %d">'
					. '<span class="mela-hero__tick-bar"><span class="mela-hero__tick-fill"></span></span>'
					. '<span class="mela-hero__tick-num">%02d</span>'
				. '</button>',
				$k === 0 ? ' is-active' : '',
				$k + 1,
				$k + 1
			);
		}
		echo '</div>';

		// Bottom foot
		printf( '<div class="mela-hero__foot"><span>%s</span></div>', esc_html( $foot_text ) );

		echo '</div>'; // .mela-hero__fg
		echo '</section>';
	}
}
