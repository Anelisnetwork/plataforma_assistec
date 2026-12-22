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
	return trailingslashit( get_stylesheet_directory_uri() ) . 'images/club-landing/' . ltrim( $archivo, '/' );
}

function assistec_club_landing_markup() {
	$url_cta   = assistec_club_landing_url_suscripcion();
	$precio    = assistec_club_landing_precio();
	$img_port  = assistec_club_landing_img( 'laptop-cuadro-mando.png' );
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
					<span class="acl-hero-arc" aria-hidden="true"></span>
					<img src="<?php echo esc_url( $img_port ); ?>" alt="Cuadro de mando del taller en un portátil" width="624" height="480">
				</div>
			</div>
		</section>

		<section class="acl-features" aria-label="Herramientas del Club">
			<div class="acl-wrap acl-features-grid">
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 48 48" fill="none"><rect x="8" y="10" width="32" height="22" rx="2" stroke="currentColor" stroke-width="2.2"/><path d="M16 38h16M24 32v6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><path d="M16 26v-6M24 26V16M32 26v-9" stroke="#f15a22" stroke-width="2.4" stroke-linecap="round"/></svg>
					</span>
					<h2>Cuadro de mando</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 48 48" fill="none"><rect x="14" y="16" width="20" height="16" rx="3" stroke="currentColor" stroke-width="2.2"/><circle cx="20" cy="24" r="1.6" fill="#f15a22"/><circle cx="28" cy="24" r="1.6" fill="#f15a22"/><path d="M24 10v6M24 32v6M10 24h4M34 24h4M13 13l3 3M32 32l3 3M35 13l-3 3M16 32l-3 3" stroke="#f15a22" stroke-width="2.2" stroke-linecap="round"/></svg>
					</span>
					<h2>Asesores IA especializados</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 48 48" fill="none"><rect x="12" y="8" width="24" height="32" rx="3" stroke="currentColor" stroke-width="2.2"/><rect x="17" y="13" width="14" height="8" rx="1.5" stroke="#f15a22" stroke-width="2"/><path d="M18 27h4M26 27h4M18 33h4M26 33h4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
					</span>
					<h2>Calculadora de coste hora</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 48 48" fill="none"><rect x="8" y="12" width="32" height="24" rx="3" stroke="currentColor" stroke-width="2.2"/><path d="M21 19.5v9l8-4.5-8-4.5z" fill="#f15a22"/></svg>
					</span>
					<h2>Formación práctica en vídeo</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 48 48" fill="none"><path d="M16 10h12l8 8v20a2 2 0 0 1-2 2H16a2 2 0 0 1-2-2V12a2 2 0 0 1 2-2z" stroke="currentColor" stroke-width="2.2"/><path d="M28 10v8h8" stroke="currentColor" stroke-width="2.2"/><path d="M19 24h12M19 29h12M19 34h8" stroke="#f15a22" stroke-width="2.2" stroke-linecap="round"/></svg>
					</span>
					<h2>Procedimientos y documentación</h2>
				</article>
				<article class="acl-feature">
					<span class="acl-feature-icon" aria-hidden="true">
						<svg viewBox="0 0 48 48" fill="none"><path d="M10 34V22M18 34V16M26 34V20M34 34V12" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path d="M12 18l10-6 8 4 8-8" stroke="#f15a22" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M32 8h6v6" stroke="#f15a22" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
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
							<svg viewBox="0 0 48 48" fill="none"><circle cx="24" cy="24" r="14" stroke="#f15a22" stroke-width="2.2"/><circle cx="24" cy="24" r="7" stroke="#f15a22" stroke-width="2.2"/><circle cx="24" cy="24" r="2.2" fill="#f15a22"/><path d="M24 10v4M35 16l-3 2" stroke="#f15a22" stroke-width="2.2" stroke-linecap="round"/></svg>
						</span>
						<h2>Control total de tu taller</h2>
						<p>Un cuadro de mando claro y práctico para seguir de un vistazo la facturación, la productividad y los márgenes de tu negocio.</p>
					</article>
					<article class="acl-card">
						<span class="acl-card-icon" aria-hidden="true">
							<svg viewBox="0 0 48 48" fill="none"><path d="M12 34V24M20 34V18M28 34V22M36 34V12" stroke="#f15a22" stroke-width="2.6" stroke-linecap="round"/></svg>
						</span>
						<h2>Más rentabilidad y eficiencia</h2>
						<p>Herramientas como la calculadora de coste hora, la planificación financiera y asesores IA especializados para detectar oportunidades y mejorar resultados.</p>
					</article>
					<article class="acl-card">
						<span class="acl-card-icon" aria-hidden="true">
							<svg viewBox="0 0 48 48" fill="none"><path d="M8 20l16-8 16 8-16 8-16-8z" stroke="#f15a22" stroke-width="2.2" stroke-linejoin="round"/><path d="M14 23v8c0 2 4.5 5 10 5s10-3 10-5v-8" stroke="#f15a22" stroke-width="2.2"/><path d="M40 20v10" stroke="#f15a22" stroke-width="2.2" stroke-linecap="round"/></svg>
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
