<?php
/**
 * Plugin Name:       AZUL CIMA Convenios
 * Description:       Cuadrícula ligera de convenios (logo + nombre + categoría) con buscador por nombre y filtro por categoría. Se administra desde Convenios. Shortcode: [cima_convenios]
 * Version:           1.1.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Andreina Web Developer
 * License:           GPL-2.0-or-later
 * Text Domain:       cima-conv
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CIMA_CONV_VERSION', '1.1.1' );
define( 'CIMA_CONV_URL', plugin_dir_url( __FILE__ ) );

final class CIMA_Convenios {
	const CPT = 'cima_convenio';
	const TAX = 'cima_conv_cat';
	const OPT = 'cima_conv_opts';
	const SEARCH = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'after_setup_theme', function () {
			add_theme_support( 'post-thumbnails', array( self::CPT ) );
		}, 20 );
		add_action( 'admin_menu', array( __CLASS__, 'menus' ) );
		add_action( 'admin_init', array( __CLASS__, 'settings' ) );
		add_action( 'admin_post_cima_conv_bulk', array( __CLASS__, 'bulk_create' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'cols' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'col' ), 10, 2 );
		add_shortcode( 'cima_convenios', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	public static function register() {
		register_post_type( self::CPT, array(
			'labels' => array(
				'name' => 'Convenios', 'singular_name' => 'Convenio', 'menu_name' => 'Convenios',
				'add_new' => 'Añadir convenio', 'add_new_item' => 'Añadir convenio', 'edit_item' => 'Editar convenio',
				'all_items' => 'Todos los convenios', 'search_items' => 'Buscar convenios', 'not_found' => 'Aún no hay convenios.',
				'featured_image' => 'Logo del convenio', 'set_featured_image' => 'Elegir logo', 'remove_featured_image' => 'Quitar logo', 'use_featured_image' => 'Usar como logo',
			),
			'public' => false, 'show_ui' => true, 'show_in_rest' => false,
			'menu_icon' => 'dashicons-heart', 'menu_position' => 27,
			'supports' => array( 'title', 'thumbnail', 'page-attributes' ),
			'rewrite' => false, 'has_archive' => false,
		) );
		register_taxonomy( self::TAX, array( self::CPT ), array(
			'labels' => array(
				'name' => 'Categorías de convenio', 'singular_name' => 'Categoría de convenio', 'menu_name' => 'Categorías',
				'all_items' => 'Todas las categorías', 'edit_item' => 'Editar categoría', 'add_new_item' => 'Añadir categoría',
				'new_item_name' => 'Nombre de la categoría', 'search_items' => 'Buscar categorías', 'not_found' => 'Aún no hay categorías.',
			),
			'hierarchical' => true, 'public' => false, 'show_ui' => true, 'show_admin_column' => true,
			'show_in_rest' => false, 'rewrite' => false,
		) );
	}

	/* ---------- Ajustes ---------- */
	private static function opts() {
		$o = get_option( self::OPT, array() );
		return array(
			'size'  => isset( $o['size'] ) ? (int) $o['size'] : 14,
			'color' => ! empty( $o['color'] ) ? $o['color'] : '#4f5b6b',
			'logo'  => isset( $o['logo'] ) ? (int) $o['logo'] : 56,
		);
	}

	public static function menus() {
		add_submenu_page( 'edit.php?post_type=' . self::CPT, 'Carga rápida', 'Carga rápida', 'edit_others_posts', 'cima-conv-bulk', array( __CLASS__, 'bulk_page' ) );
		add_submenu_page( 'edit.php?post_type=' . self::CPT, 'Ajustes de convenios', 'Ajustes', 'manage_options', 'cima-conv-settings', array( __CLASS__, 'settings_page' ) );
	}

	public static function settings() {
		register_setting( 'cima_conv', self::OPT, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ), 'default' => array() ) );
	}

	public static function sanitize( $in ) {
		$c = isset( $in['color'] ) ? sanitize_hex_color( $in['color'] ) : '';
		return array(
			'size'  => min( 32, max( 10, isset( $in['size'] ) ? (int) $in['size'] : 14 ) ),
			'color' => $c ? $c : '#4f5b6b',
			'logo'  => min( 160, max( 24, isset( $in['logo'] ) ? (int) $in['logo'] : 56 ) ),
		);
	}

	public static function settings_page() {
		$o = self::opts();
		echo '<div class="wrap"><h1>Ajustes de convenios</h1><form method="post" action="options.php">';
		settings_fields( 'cima_conv' );
		echo '<table class="form-table" role="presentation">';
		printf( '<tr><th><label for="cv_size">Tamaño del título (px)</label></th><td><input type="number" id="cv_size" name="%s[size]" min="10" max="32" value="%d" class="small-text"></td></tr>', esc_attr( self::OPT ), (int) $o['size'] );
		printf( '<tr><th><label for="cv_color">Color del título</label></th><td><input type="text" id="cv_color" class="cima-conv-color" name="%s[color]" value="%s" data-default-color="#4f5b6b"></td></tr>', esc_attr( self::OPT ), esc_attr( $o['color'] ) );
		printf( '<tr><th><label for="cv_logo">Alto máximo del logo (px)</label></th><td><input type="number" id="cv_logo" name="%s[logo]" min="24" max="160" value="%d" class="small-text"></td></tr>', esc_attr( self::OPT ), (int) $o['logo'] );
		echo '</table>';
		submit_button();
		echo '</form></div>';
	}

	/* ---------- Carga rápida: varias imágenes = varios convenios ---------- */
	public static function bulk_page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>Carga rápida de convenios</h1>';
		if ( isset( $_GET['hechos'] ) ) {
			printf( '<div class="notice notice-success"><p>Listo: %d convenio(s) creado(s), %d omitido(s) por ya existir. Revisa los nombres en <a href="%s">Todos los convenios</a>.</p></div>', (int) $_GET['hechos'], (int) ( $_GET['omitidos'] ?? 0 ), esc_url( admin_url( 'edit.php?post_type=' . self::CPT ) ) );
		}
		echo '<p>Elige varios logos de una vez (puedes subirlos aquí mismo). Se crea un convenio por cada imagen, con el nombre del archivo como título; luego puedes corregir los nombres.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="cima-conv-bulk">';
		echo '<input type="hidden" name="action" value="cima_conv_bulk">';
		wp_nonce_field( 'cima_conv_bulk' );
		echo '<input type="hidden" name="ids" id="cima-conv-ids"><p><button type="button" class="button button-primary" id="cima-conv-pick">Elegir logos</button> <span id="cima-conv-n"></span></p>';
		echo '<p><button type="submit" class="button" id="cima-conv-go" disabled>Crear convenios</button></p></form></div>';
	}

	public static function bulk_create() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( 'Sin permiso.' );
		}
		check_admin_referer( 'cima_conv_bulk' );
		$ids = array_filter( array_map( 'absint', explode( ',', isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '' ) ) );
		$ok = 0; $skip = 0;
		foreach ( $ids as $att ) {
			if ( ! wp_attachment_is_image( $att ) ) { continue; }
			$used = get_posts( array( 'post_type' => self::CPT, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_thumbnail_id', 'meta_value' => $att ) );
			if ( $used ) { $skip++; continue; }
			$t = trim( preg_replace( '/[\s_\-]+/', ' ', get_the_title( $att ) ) );
			$t = $t ? mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 ) : 'Convenio';
			$id = wp_insert_post( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'post_title' => $t ) );
			if ( $id && ! is_wp_error( $id ) ) { set_post_thumbnail( $id, $att ); $ok++; }
		}
		wp_safe_redirect( add_query_arg( array( 'post_type' => self::CPT, 'page' => 'cima-conv-bulk', 'hechos' => $ok, 'omitidos' => $skip ), admin_url( 'edit.php' ) ) );
		exit;
	}

	public static function admin_assets( $hook ) {
		if ( false !== strpos( $hook, 'cima-conv-bulk' ) ) {
			wp_enqueue_media();
			wp_add_inline_script( 'media-editor', <<<'JS'
jQuery(function($){var f;$('#cima-conv-pick').on('click',function(){if(!f){f=wp.media({title:'Elegir logos',button:{text:'Usar estos logos'},library:{type:'image'},multiple:'add'});f.on('open',function(){f.content.mode('browse');});f.on('select',function(){var ids=f.state().get('selection').map(function(m){return m.id;});$('#cima-conv-ids').val(ids.join(','));$('#cima-conv-n').text(ids.length+' imagen(es) elegida(s)');$('#cima-conv-go').prop('disabled',!ids.length);});}f.open();});});
JS
			);
		}
		if ( false !== strpos( $hook, 'cima-conv-settings' ) ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			wp_add_inline_script( 'wp-color-picker', <<<'JS'
jQuery(function($){$('.cima-conv-color').wpColorPicker();});
JS
			);
		}
	}

	public static function cols( $c ) {
		$out = array( 'cb' => isset( $c['cb'] ) ? $c['cb'] : '', 'cv_logo' => 'Logo' );
		foreach ( $c as $k => $v ) { if ( 'cb' !== $k && 'date' !== $k ) { $out[ $k ] = $v; } }
		return $out;
	}
	public static function col( $col, $id ) {
		if ( 'cv_logo' === $col ) {
			echo get_the_post_thumbnail( $id, array( 60, 40 ), array( 'style' => 'max-width:60px;height:auto' ) ) ?: '—'; // phpcs:ignore
		}
	}

	/* ---------- Front ---------- */
	private static function enqueue() {
		wp_enqueue_style( 'cima-conv', CIMA_CONV_URL . 'assets/css/convenios.css', array(), CIMA_CONV_VERSION );
		wp_enqueue_script( 'cima-conv', CIMA_CONV_URL . 'assets/js/convenios.js', array(), CIMA_CONV_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
	public static function maybe_enqueue() {
		if ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'cima_convenios' ) ) {
			self::enqueue();
		}
	}

	public static function shortcode( $atts ) {
		$o = self::opts();
		$a = shortcode_atts( array(
			'placeholder'   => 'Busca tu entidad…',
			'boton'         => 'Buscar',
			'filtros'       => 'si',      // si | no: chips de categorías bajo el buscador
			'todos'         => 'Todos',
			'categoria'     => '',        // slug(s) separados por coma, opcional: limita convenios y chips
			'tamano_titulo' => '',
			'color_titulo'  => '',
			'alto_logo'     => '',
		), $atts, 'cima_convenios' );
		self::enqueue();

		$size  = $a['tamano_titulo'] !== '' ? max( 10, min( 32, (int) $a['tamano_titulo'] ) ) : $o['size'];
		$color = sanitize_hex_color( $a['color_titulo'] ) ?: $o['color'];
		$logo  = $a['alto_logo'] !== '' ? max( 24, min( 160, (int) $a['alto_logo'] ) ) : $o['logo'];

		$qa = array(
			'post_type' => self::CPT, 'post_status' => 'publish', 'posts_per_page' => -1,
			'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'no_found_rows' => true,
		);
		$limit = array();
		if ( $a['categoria'] ) {
			$limit = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', $a['categoria'] ) ) ) );
			$qa['tax_query'] = array( array( 'taxonomy' => self::TAX, 'field' => 'slug', 'terms' => $limit ) );
		}
		$q = new WP_Query( $qa );

		// Chips: las categorías que tienen convenios (en el orden en que fueron creadas)
		$terms = array();
		if ( 'no' !== $a['filtros'] ) {
			$ta = array( 'taxonomy' => self::TAX, 'hide_empty' => true, 'orderby' => 'term_id', 'order' => 'ASC' );
			if ( $limit ) {
				$ta['slug'] = $limit;
			}
			$terms = get_terms( $ta );
			$terms = is_wp_error( $terms ) ? array() : $terms;
		}

		ob_start();
		?>
<div class="cima-cv" data-cv style="--cv-title-size:<?php echo (int) $size; ?>px;--cv-title-color:<?php echo esc_attr( $color ); ?>;--cv-logo-h:<?php echo (int) $logo; ?>px">
	<form class="cv-bar" role="search" novalidate>
		<div class="cv-search">
			<span class="cv-ico"><?php echo self::SEARCH; // phpcs:ignore ?></span>
			<input type="search" class="cv-input" autocomplete="off" placeholder="<?php echo esc_attr( $a['placeholder'] ); ?>" aria-label="Buscar convenio por nombre">
		</div>
		<button type="submit" class="cv-go"><?php echo esc_html( $a['boton'] ); ?></button>
	</form>
	<?php if ( count( $terms ) > 1 ) : ?>
	<div class="cv-filters" role="group" aria-label="Filtrar por categoría">
		<button type="button" class="cv-chip is-active" data-cat="" aria-pressed="true"><?php echo esc_html( $a['todos'] ); ?></button>
		<?php foreach ( $terms as $t ) : ?>
		<button type="button" class="cv-chip" data-cat="<?php echo esc_attr( $t->slug ); ?>" aria-pressed="false"><?php echo esc_html( $t->name ); ?></button>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<div class="cv-grid" role="list">
		<?php
		while ( $q->have_posts() ) {
			$q->the_post();
			$img = get_the_post_thumbnail( get_the_ID(), 'medium', array( 'class' => 'cv-img', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) );
			$ts    = get_the_terms( get_the_ID(), self::TAX );
			$ts    = ( $ts && ! is_wp_error( $ts ) ) ? $ts : array();
			$slugs = implode( ' ', wp_list_pluck( $ts, 'slug' ) );
			$names = implode( ', ', wp_list_pluck( $ts, 'name' ) );
			printf(
				'<div class="cv-card" role="listitem" data-n="%s" data-cats="%s">%s<div class="cv-name">%s</div>%s</div>',
				esc_attr( get_the_title() ),
				esc_attr( $slugs ),
				$img ? '<div class="cv-logo">' . $img . '</div>' : '', // phpcs:ignore
				esc_html( get_the_title() ),
				$names ? '<div class="cv-cat">' . esc_html( $names ) . '</div>' : '' // phpcs:ignore
			);
		}
		wp_reset_postdata();
		?>
	</div>
	<p class="cv-empty" hidden>No encontramos convenios con ese nombre en esta categoría.</p>
	<p class="cv-sr" role="status" aria-live="polite"></p>
</div>
		<?php
		return ob_get_clean();
	}
}
CIMA_Convenios::init();
