<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function assistec_club_landing_producto_id() {
	return 71378;
}

function assistec_club_landing_url_suscripcion() {
	$producto_id = assistec_club_landing_producto_id();
	if ( function_exists( 'wc_get_checkout_url' ) ) {
		return add_query_arg( 'add-to-cart', $producto_id, wc_get_checkout_url() );
	}
	return home_url( '/producto/suscripcion-club-re-evolution/' );
}

function assistec_club_landing_precio() {
	$producto_id = assistec_club_landing_producto_id();
	if ( function_exists( 'wc_get_product' ) ) {
		$producto = wc_get_product( $producto_id );
		if ( $producto ) {
			$precio = $producto->get_price();
			if ( $precio !== '' && $precio !== null ) {
				return wc_format_decimal( $precio, 0 );
			}
		}
	}
	return '19';
}

function assistec_club_landing_img( $archivo ) {
	$archivo = ltrim( $archivo, '/' );
	$ruta    = trailingslashit( get_stylesheet_directory() ) . 'images/club-landing/' . $archivo;
	$url     = trailingslashit( get_stylesheet_directory_uri() ) . 'images/club-landing/' . $archivo;
	if ( file_exists( $ruta ) ) {
		$url = add_query_arg( 'v', (string) filemtime( $ruta ), $url );
	}
	return $url;
}

function assistec_club_landing_markup() {
	$url_cta   = assistec_club_landing_url_suscripcion();
	$precio    = assistec_club_landing_precio();
	$img_port  = assistec_club_landing_img( 'laptop-cuadro-mando.jpg' );
	$img_cta   = assistec_club_landing_img( 'cta-taller.jpg' );
	?>
	<div class="acl-landing">
		<section class="acl-hero">
			<div class="acl-wrap acl-hero-grid">
				<div class="acl-hero-copy">
					<p class="acl-kicker">Expertos en el sector del taller</p>
					<span class="acl-kicker-line" aria-hidden="true" style="display:block;width:42px;height:3px;margin:0 0 10px;background:#EB7F29;"></span>
					<h1 class="acl-title">
						<span>Club</span>
						<span class="acl-title-accent">Re-Evolution</span>
					</h1>
					<p class="acl-lead">Tu taller, bajo control</p>
					<p class="acl-text">El club de Assistec que ayuda a los talleres a mejorar el control de su negocio, aumentar la rentabilidad y tomar mejores decisiones, con herramientas prácticas, formación y el apoyo de asesores especializados.</p>
					<div class="acl-price-row">
						<p class="acl-price">
							<strong><?php echo esc_html( $precio ); ?></strong>
							<span class="acl-price-unit">
								<span>€/mes</span>
								<span>IVA incluido</span>
							</span>
						</p>
						<p class="acl-price-notes">
							<span>Sin permanencia ·</span>
							<span>Acceso inmediato</span>
						</p>
					</div>
					<a class="acl-btn" href="<?php echo esc_url( $url_cta ); ?>">Suscribirme ahora <span aria-hidden="true">›</span></a>
				</div>
				<div class="acl-hero-media">
					<img src="<?php echo esc_url( $img_port ); ?>" alt="Cuadro de mando del taller en un portátil" width="1024" height="682">
				</div>
			</div>
		</section>

		<section class="acl-features" aria-label="Herramientas del Club">
			<div class="acl-wrap acl-features-grid">
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 64 64" fill="none"><rect x="10" y="12" width="44" height="30" rx="3" stroke="currentColor" stroke-width="2.6"/><path d="M22 50h20M32 42v8" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/><path d="M20 34v-8M32 34V20M44 34v-12" stroke="#f15a22" stroke-width="3.2" stroke-linecap="round"/></svg>
					</span>
					<h2>Cuadro de mando</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 64 64" fill="none"><rect x="20" y="20" width="24" height="24" rx="4" stroke="currentColor" stroke-width="2.6"/><text x="32" y="36.5" text-anchor="middle" fill="currentColor" font-size="11" font-weight="700" font-family="Montserrat, Arial, sans-serif">AI</text><path d="M32 12v8M32 44v8M12 32h8M44 32h8M17 17l6 6M41 41l6 6M47 17l-6 6M23 41l-6 6" stroke="#f15a22" stroke-width="2.4" stroke-linecap="round"/><circle cx="32" cy="10" r="2.4" fill="#f15a22"/><circle cx="32" cy="54" r="2.4" fill="#f15a22"/><circle cx="10" cy="32" r="2.4" fill="#f15a22"/><circle cx="54" cy="32" r="2.4" fill="#f15a22"/><circle cx="15" cy="15" r="2.4" fill="#f15a22"/><circle cx="49" cy="49" r="2.4" fill="#f15a22"/><circle cx="49" cy="15" r="2.4" fill="#f15a22"/><circle cx="15" cy="49" r="2.4" fill="#f15a22"/></svg>
					</span>
					<h2>Asesores IA especializados</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 64 64" fill="none"><rect x="16" y="8" width="32" height="48" rx="4" stroke="currentColor" stroke-width="2.6"/><rect x="21" y="13" width="22" height="10" rx="2" fill="#f15a22"/><circle cx="25" cy="31" r="2.1" fill="#f15a22"/><circle cx="32" cy="31" r="2.1" fill="currentColor"/><circle cx="39" cy="31" r="2.1" fill="currentColor"/><circle cx="25" cy="39" r="2.1" fill="currentColor"/><circle cx="32" cy="39" r="2.1" fill="#f15a22"/><circle cx="39" cy="39" r="2.1" fill="currentColor"/><circle cx="25" cy="47" r="2.1" fill="currentColor"/><circle cx="32" cy="47" r="2.1" fill="currentColor"/><circle cx="39" cy="47" r="2.1" fill="#f15a22"/></svg>
					</span>
					<h2>Calculadora de coste hora</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 64 64" fill="none"><rect x="10" y="12" width="44" height="30" rx="3" stroke="currentColor" stroke-width="2.6"/><path d="M22 50h20M32 42v8" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/><path d="M28 21.5v13l12-6.5-12-6.5z" fill="#f15a22"/></svg>
					</span>
					<h2>Formación práctica en vídeo</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 64 64" fill="none"><path d="M20 10h18l12 12v30a3 3 0 0 1-3 3H20a3 3 0 0 1-3-3V13a3 3 0 0 1 3-3z" stroke="currentColor" stroke-width="2.6"/><path d="M38 10v12h12" stroke="#f15a22" stroke-width="2.6" stroke-linejoin="round"/><path d="M24 32h16M24 39h16M24 46h11" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
					</span>
					<h2>Procedimientos y documentación</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 64 64" fill="none"><path d="M14 48V34M26 48V26M38 48V30M50 48V18" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"/><path d="M16 28l12-8 10 5 14-13" stroke="#f15a22" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M44 12h10v10" stroke="#f15a22" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</span>
					<h2>Planificación financiera</h2>
				</article>
			</div>
		</section>

		<section class="acl-incluye">
			<div class="acl-wrap">
				<p class="acl-kicker">Qué incluye el Club Re-Evolution</p>
				<div class="acl-incluye-grid">
					<article class="acl-card">
						<span class="acl-card-icon" aria-hidden="true">
							<svg viewBox="0 0 48 48" fill="none"><circle cx="21" cy="27" r="13.5" stroke="#f15a22" stroke-width="2.6"/><circle cx="21" cy="27" r="7.6" stroke="#f15a22" stroke-width="2.6"/><circle cx="21" cy="27" r="3" fill="#f15a22"/><path d="M27.2 20.6L37.4 10.4" stroke="#f15a22" stroke-width="2.6" stroke-linecap="round"/><path d="M31.2 10.2h6.4v6.4" stroke="#f15a22" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</span>
						<h2>Control total de tu taller</h2>
						<p>Un cuadro de mando claro y práctico para seguir de un vistazo la facturación, la productividad y los márgenes de tu negocio.</p>
					</article>
					<article class="acl-card">
						<span class="acl-card-icon" aria-hidden="true">
							<svg viewBox="0 0 48 48" fill="none"><rect x="7" y="29" width="6.5" height="12" rx="1.2" fill="#f15a22"/><rect x="17.2" y="22" width="6.5" height="19" rx="1.2" fill="#f15a22"/><rect x="27.4" y="14" width="6.5" height="27" rx="1.2" fill="#f15a22"/><rect x="37.6" y="6" width="6.5" height="35" rx="1.2" fill="#f15a22"/></svg>
						</span>
						<h2>Más rentabilidad y eficiencia</h2>
						<p>Herramientas como la calculadora de coste hora, la planificación financiera y asesores IA especializados para detectar oportunidades y mejorar resultados.</p>
					</article>
					<article class="acl-card">
						<span class="acl-card-icon" aria-hidden="true">
							<svg viewBox="0 0 48 48" fill="none"><path d="M5.5 19.5L24 11.2l18.5 8.3L24 27.8 5.5 19.5z" stroke="#f15a22" stroke-width="2.5" stroke-linejoin="round"/><path d="M13.5 23.2v8.2c0 2.6 4.7 5.2 10.5 5.2s10.5-2.6 10.5-5.2v-8.2" stroke="#f15a22" stroke-width="2.5" stroke-linecap="round"/><path d="M40.2 19.8v12.2" stroke="#f15a22" stroke-width="2.5" stroke-linecap="round"/><circle cx="40.2" cy="34.2" r="1.7" fill="#f15a22"/></svg>
						</span>
						<h2>Formación y soporte continuo</h2>
						<p>Formación práctica en vídeo, procedimientos y documentación lista para aplicar en el día a día de tu taller, con el respaldo de un equipo experto en la gestión del taller.</p>
					</article>
				</div>
			</div>
		</section>

		<section class="acl-cierre">
			<div class="acl-cierre-foto" style="background-image:url('<?php echo esc_url( $img_cta ); ?>')" aria-hidden="true"></div>
			<div class="acl-wrap acl-cierre-copy">
				<h2>Únete al Club Re-Evolution</h2>
				<p>Más control. Mejores decisiones. Mayor rentabilidad para tu taller.</p>
				<a class="acl-btn acl-btn-light" href="<?php echo esc_url( $url_cta ); ?>">Quiero suscribirme <span aria-hidden="true">›</span></a>
			</div>
		</section>
	</div>
	<?php
}

function assistec_club_landing_shortcode() {
	ob_start();
	assistec_club_landing_markup();
	return ob_get_clean();
}
add_shortcode( 'club_re_evolution_landing', 'assistec_club_landing_shortcode' );

function assistec_club_landing_cargar_assets() {
	$cargar = is_page_template( 'page-club-re-evolution.php' );
	if ( ! $cargar && is_singular() ) {
		$post = get_post();
		if ( $post && has_shortcode( $post->post_content, 'club_re_evolution_landing' ) ) {
			$cargar = true;
		}
	}
	if ( ! $cargar ) {
		return;
	}

	wp_enqueue_style(
		'assistec-club-landing-font',
		'https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,500;0,600;0,700;0,800;1,500;1,600&family=Rubik:wght@500;700&display=swap',
		array(),
		null
	);

	$css = get_stylesheet_directory() . '/css/club-re-evolution-landing.css';
	wp_enqueue_style(
		'assistec-club-landing',
		get_stylesheet_directory_uri() . '/css/club-re-evolution-landing.css',
		array( 'assistec-club-landing-font' ),
		file_exists( $css ) ? (string) filemtime( $css ) : '1.0'
	);
}
add_action( 'wp_enqueue_scripts', 'assistec_club_landing_cargar_assets', 100 );
