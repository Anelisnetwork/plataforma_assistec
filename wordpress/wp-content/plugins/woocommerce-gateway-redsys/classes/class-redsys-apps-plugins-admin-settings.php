<?php
/**
 * Admin settings UI for the "Apps and Plugins" section.
 *
 * Renders an informational landing page inside the Redsys advanced settings
 * tab (WooCommerce -> Settings -> Redsys Advanced Settings). It showcases the
 * native macOS management app and the rest of the plugins, websites, skills
 * and profiles published by José Conti, grouped by type.
 *
 * The layout follows the "Apps y Plugins" design handoff: an editorial header,
 * a featured-app hero, and category sections built from a single card component
 * with squircle SVG icons, category badges and platform tags. The section is
 * read-only (it has no options to store) and is delegated from
 * Redsys_Advanced_Settings the same way the Agentic Commerce and the
 * "Behaviors towards the APP" sections delegate to their own classes.
 *
 * Typography uses Schibsted Grotesk, self-hosted under assets/fonts/ and loaded
 * only on this screen via an inline @font-face block (no external requests).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Apps_Plugins_Admin_Settings' ) ) :

	/**
	 * Class Redsys_Apps_Plugins_Admin_Settings
	 */
	final class Redsys_Apps_Plugins_Admin_Settings {

		const SECTION_SLUG = 'apps_plugins';

		/**
		 * Render the "Apps and Plugins" section.
		 *
		 * @return void
		 */
		public static function render() {
			$mac      = self::get_mac_app();
			$free     = self::get_free_plugins();
			$premium  = self::get_premium_plugins();
			$webs     = self::get_webs();
			$skills   = self::get_skills();
			$profiles = self::get_profiles();

			self::print_styles();
			?>
			<div class="redsys-apps">

				<p class="aap__kicker"><?php echo esc_html( 'José Conti · Software' ); ?></p>
				<h2 class="aap__title"><?php esc_html_e( 'All the apps, plugins and skills', 'woocommerce-redsys' ); ?></h2>
				<p class="aap__lede"><?php esc_html_e( 'Extensions for WooCommerce, WordPress and PrestaShop, the desktop app and AI skills.', 'woocommerce-redsys' ); ?></p>

				<?php self::render_hero( $mac ); ?>

				<?php
				self::render_section(
					__( 'Free plugins', 'woocommerce-redsys' ),
					__( 'Download them for free from WordPress.org or GitHub.', 'woocommerce-redsys' ),
					count( $free ),
					$free,
					'free',
					__( 'Free', 'woocommerce-redsys' )
				);

				self::render_section(
					__( 'Premium plugins', 'woocommerce-redsys' ),
					__( 'Advanced solutions with support and updates.', 'woocommerce-redsys' ),
					count( $premium ),
					$premium,
					'premium',
					__( 'Premium', 'woocommerce-redsys' )
				);

				self::render_section(
					__( 'Websites and portals', 'woocommerce-redsys' ),
					__( 'Official sites and related programs.', 'woocommerce-redsys' ),
					count( $webs ),
					$webs,
					'web',
					__( 'Web', 'woocommerce-redsys' )
				);

				self::render_section(
					__( 'Skills', 'woocommerce-redsys' ),
					__( 'Abilities for AI assistants · Marketplace for Claude.', 'woocommerce-redsys' ),
					count( $skills ),
					$skills,
					'skill',
					__( 'Skill', 'woocommerce-redsys' )
				);

				self::render_section(
					__( 'Profiles', 'woocommerce-redsys' ),
					__( 'Follow me and check out the code.', 'woocommerce-redsys' ),
					count( $profiles ),
					$profiles,
					'profile',
					__( 'Profile', 'woocommerce-redsys' )
				);
				?>

			</div>
			<?php
		}

		/**
		 * Print the scoped styles and the self-hosted Schibsted Grotesk @font-face
		 * rules. Output in HTML mode so only the dynamic font URLs are escaped.
		 *
		 * @return void
		 */
		private static function print_styles() {
			$fonts = REDSYS_PLUGIN_URL_P . 'assets/fonts/';
			?>
			<style>
				@font-face{font-family:'Schibsted Grotesk';font-style:normal;font-weight:700;font-display:swap;src:url(<?php echo esc_url( $fonts . 'schibsted-grotesk-latin-700.woff2' ); ?>) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;}
				@font-face{font-family:'Schibsted Grotesk';font-style:normal;font-weight:700;font-display:swap;src:url(<?php echo esc_url( $fonts . 'schibsted-grotesk-latin-ext-700.woff2' ); ?>) format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF;}
				@font-face{font-family:'Schibsted Grotesk';font-style:normal;font-weight:800;font-display:swap;src:url(<?php echo esc_url( $fonts . 'schibsted-grotesk-latin-800.woff2' ); ?>) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;}
				@font-face{font-family:'Schibsted Grotesk';font-style:normal;font-weight:800;font-display:swap;src:url(<?php echo esc_url( $fonts . 'schibsted-grotesk-latin-ext-800.woff2' ); ?>) format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF;}

				#mainform p.submit { display:none; }

				.redsys-apps{ font-family:-apple-system,BlinkMacSystemFont,'SF Pro Display','Segoe UI',system-ui,sans-serif; color:#1d1d1f; max-width:1200px; -webkit-font-smoothing:antialiased; }
				.redsys-apps *,.redsys-apps *::before,.redsys-apps *::after{ box-sizing:border-box; }

				.redsys-apps .aap__kicker{ font-family:'Schibsted Grotesk',sans-serif; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; color:#0E8074; margin:6px 0 12px; }
				.redsys-apps .aap__title{ font-family:'Schibsted Grotesk',-apple-system,sans-serif; font-size:34px; font-weight:800; line-height:1.07; letter-spacing:-1.2px; margin:0 0 13px; max-width:800px; color:#1d1d1f; }
				.redsys-apps .aap__lede{ font-size:15px; line-height:1.6; color:#6e6e73; max-width:640px; margin:0 0 30px; }

				.redsys-apps .aap-hero{ position:relative; overflow:hidden; background:linear-gradient(120deg,#E6F4F1,#F3FAF8); border:1px solid #cfe9e3; border-radius:18px; padding:26px 28px; margin-bottom:44px; }
				.redsys-apps .aap-hero::before{ content:''; position:absolute; inset:0; pointer-events:none; background:radial-gradient(120% 150% at 100% 0%,rgba(23,169,155,.10),transparent 55%); }
				.redsys-apps .aap-hero__inner{ position:relative; }
				.redsys-apps .aap-eyebrow{ font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#0E8074; margin:0 0 12px; }
				.redsys-apps .aap-hero__head{ display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:4px; }
				.redsys-apps .aap-hero__logo{ display:block; height:50px; width:auto; }
				.redsys-apps .aap-hero__name{ font-family:'Schibsted Grotesk',sans-serif; font-size:28px; font-weight:800; letter-spacing:-.8px; color:#1d1d1f; }
				.redsys-apps .aap-soon{ font-size:10.5px; font-weight:600; color:#0E6B61; background:#d3ece6; border:1px solid #b9e0d7; padding:4px 11px; border-radius:20px; text-transform:uppercase; letter-spacing:.5px; }
				.redsys-apps .aap-hero__desc{ font-size:14px; line-height:1.6; color:#3f5b56; margin:10px 0 16px; max-width:640px; }
				.redsys-apps .aap-specs{ display:flex; gap:16px; flex-wrap:wrap; font-size:12.5px; color:#4a6661; margin-bottom:18px; }
				.redsys-apps .aap-specs b{ color:#21413b; font-weight:600; }
				.redsys-apps .aap-dot{ color:#a9cfc8; }
				.redsys-apps .aap-hero__actions{ display:flex; gap:14px; align-items:center; flex-wrap:wrap; }
				.redsys-apps .aap-cta{ display:inline-flex; align-items:center; gap:8px; background:#0E8074; color:#fff; text-decoration:none; font-size:14px; font-weight:600; padding:9px 18px; border-radius:10px; box-shadow:0 3px 10px rgba(14,128,116,.28); transition:opacity .15s ease; }
				.redsys-apps .aap-cta:hover{ opacity:.9; color:#fff; }
				.redsys-apps .aap-platnote{ font-size:12.5px; color:#6b8a84; }

				.redsys-apps .aap-section{ margin-bottom:42px; }
				.redsys-apps .aap-section__head{ display:flex; align-items:flex-end; justify-content:space-between; gap:14px; margin-bottom:20px; border-bottom:1px solid #e6e6eb; padding-bottom:14px; }
				.redsys-apps .aap-section__title{ font-family:'Schibsted Grotesk',sans-serif; font-size:22px; font-weight:700; letter-spacing:-.5px; margin:0 0 4px; color:#1d1d1f; }
				.redsys-apps .aap-section__sub{ font-size:13px; color:#8a8a90; margin:0; }
				.redsys-apps .aap-count{ font-size:12px; font-weight:600; color:#6e6e73; background:#ececf0; padding:3px 11px; border-radius:20px; white-space:nowrap; }

				.redsys-apps .aap-grid{ display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:16px; }
				.redsys-apps .aap-card{ text-decoration:none; background:#fff; border:1px solid #e6e6eb; border-radius:14px; padding:17px; display:flex; flex-direction:column; box-shadow:0 1px 2px rgba(20,20,30,.04); transition:box-shadow .17s ease,transform .17s ease,border-color .17s ease; }
				.redsys-apps .aap-card:hover{ box-shadow:0 12px 30px rgba(20,20,30,.13); transform:translateY(-3px); border-color:#d7d7de; }
				.redsys-apps .aap-card__top{ display:flex; gap:13px; align-items:flex-start; }
				.redsys-apps .aap-card__id{ flex:1; min-width:0; }
				.redsys-apps .aap-card__name{ font-weight:600; font-size:14.5px; line-height:1.3; color:#1d1d1f; margin:0; }
				.redsys-apps .aap-card__name--mono{ font-family:ui-monospace,SFMono-Regular,Menlo,monospace; letter-spacing:-.3px; font-size:13.5px; }
				.redsys-apps .aap-meta{ display:flex; align-items:center; gap:7px; margin-top:8px; flex-wrap:wrap; }
				.redsys-apps .aap-badge{ font-weight:600; font-size:10.5px; line-height:1; padding:3px 8px; border-radius:7px; letter-spacing:.2px; white-space:nowrap; border:1px solid; }
				.redsys-apps .aap-plat{ font-weight:500; font-size:11px; line-height:1; color:#6e6e73; background:#f2f2f5; border:1px solid #e7e7ec; padding:3px 8px; border-radius:7px; white-space:nowrap; }
				.redsys-apps .aap-card__desc{ font-size:13px; line-height:1.55; color:#50575e; margin:13px 0 14px; flex:1; }
				.redsys-apps .aap-card__foot{ display:flex; align-items:center; justify-content:space-between; gap:8px; }
				.redsys-apps .aap-origin{ font-size:11.5px; color:#a8a8af; }
				.redsys-apps .aap-link{ display:inline-flex; align-items:center; gap:5px; font-weight:600; font-size:13px; text-decoration:none; }
				.redsys-apps .aap-arrow{ display:inline-block; transition:transform .17s ease; }
				.redsys-apps .aap-card:hover .aap-arrow{ transform:translateX(4px); }

				.redsys-apps .aap-icon{ position:relative; display:inline-flex; flex:none; border-radius:23%; box-shadow:0 4px 11px rgba(20,20,30,.13),0 1px 2px rgba(20,20,30,.12); }
				.redsys-apps .aap-icon::after{ content:''; position:absolute; inset:0; border-radius:23%; box-shadow:inset 0 0 0 1px rgba(255,255,255,.22); pointer-events:none; }
				.redsys-apps .aap-icon svg{ display:block; width:100%; height:100%; position:relative; }
			</style>
			<?php
		}

		/**
		 * Render the featured app hero (PackDesk).
		 *
		 * @param array $mac Mac app data.
		 * @return void
		 */
		private static function render_hero( $mac ) {
			$available = ! empty( $mac['available'] );
			$platforms = ( ! empty( $mac['coming_soon'] ) && is_array( $mac['coming_soon'] ) ) ? $mac['coming_soon'] : array();
			?>
			<section class="aap-hero">
				<div class="aap-hero__inner">
					<p class="aap-eyebrow"><?php esc_html_e( 'Featured app', 'woocommerce-redsys' ); ?></p>

					<div class="aap-hero__head">
						<?php if ( ! empty( $mac['logo'] ) ) : ?>
							<img class="aap-hero__logo" src="<?php echo esc_url( $mac['logo'] ); ?>" alt="<?php echo esc_attr( $mac['name'] ); ?>" />
						<?php else : ?>
							<span class="aap-hero__name"><?php echo esc_html( $mac['name'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $mac['badge'] ) ) : ?>
							<span class="aap-soon"><?php echo esc_html( $mac['badge'] ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( ! empty( $mac['desc'] ) ) : ?>
						<p class="aap-hero__desc"><?php echo esc_html( $mac['desc'] ); ?></p>
					<?php endif; ?>

					<?php if ( ! empty( $mac['version'] ) ) : ?>
						<div class="aap-specs">
							<span><b><?php esc_html_e( 'Version', 'woocommerce-redsys' ); ?></b> <?php echo esc_html( $mac['version'] ); ?></span>
							<span class="aap-dot">&middot;</span>
							<span><b><?php esc_html_e( 'Requirements', 'woocommerce-redsys' ); ?></b> <?php echo esc_html( $mac['requirements'] ); ?></span>
							<span class="aap-dot">&middot;</span>
							<span><b><?php esc_html_e( 'Size', 'woocommerce-redsys' ); ?></b> <?php echo esc_html( $mac['size'] ); ?></span>
						</div>
					<?php endif; ?>

					<div class="aap-hero__actions">
						<?php if ( ! empty( $mac['download_url'] ) ) : ?>
							<a class="aap-cta" href="<?php echo esc_url( $mac['download_url'] ); ?>" target="_blank" rel="noopener"><?php echo $available ? esc_html__( 'Download for macOS', 'woocommerce-redsys' ) : esc_html__( 'Visit website', 'woocommerce-redsys' ); ?> <span aria-hidden="true">&rarr;</span></a>
						<?php endif; ?>

						<?php if ( $available && ! empty( $mac['notes_url'] ) ) : ?>
							<a class="aap-platnote" href="<?php echo esc_url( $mac['notes_url'] ); ?>" target="_blank" rel="noopener" style="text-decoration:underline;"><?php esc_html_e( 'Release notes', 'woocommerce-redsys' ); ?></a>
						<?php elseif ( ! empty( $platforms ) ) : ?>
							<span class="aap-platnote">
								<?php
								/* translators: %s: list of platforms separated by a middle dot. */
								printf( esc_html__( 'Coming soon on %s', 'woocommerce-redsys' ), esc_html( implode( ' · ', $platforms ) ) );
								?>
							</span>
						<?php endif; ?>
					</div>
				</div>
			</section>
			<?php
		}

		/**
		 * Render a category section: heading (title + sub + count) and a grid of cards.
		 *
		 * @param string $title         Section title.
		 * @param string $sub           Section subtitle.
		 * @param int    $count         Number of items.
		 * @param array  $items         List of card items.
		 * @param string $cat           Category key (free|premium|web|skill|profile).
		 * @param string $default_badge Default badge label for the category.
		 * @return void
		 */
		private static function render_section( $title, $sub, $count, $items, $cat, $default_badge ) {
			?>
			<section class="aap-section">
				<div class="aap-section__head">
					<div>
						<h3 class="aap-section__title"><?php echo esc_html( $title ); ?></h3>
						<p class="aap-section__sub"><?php echo esc_html( $sub ); ?></p>
					</div>
					<span class="aap-count"><?php echo esc_html( number_format_i18n( (int) $count ) ); ?></span>
				</div>
				<div class="aap-grid">
					<?php
					foreach ( (array) $items as $item ) {
						self::render_card( $item, $cat, $default_badge );
					}
					?>
				</div>
			</section>
			<?php
		}

		/**
		 * Render a single card (the whole card is a link).
		 *
		 * @param array  $item          Card data (glyph, name, desc, url, host, plat, badge, mono).
		 * @param string $cat           Category key (free|premium|web|skill|profile).
		 * @param string $default_badge Default badge label for the category.
		 * @return void
		 */
		private static function render_card( $item, $cat, $default_badge ) {
			$pal        = self::cat_palette( $cat );
			$badge      = ( isset( $item['badge'] ) && '' !== $item['badge'] ) ? $item['badge'] : $default_badge;
			$plat       = isset( $item['plat'] ) ? $item['plat'] : '';
			$mono       = ! empty( $item['mono'] );
			$name_class = 'aap-card__name' . ( $mono ? ' aap-card__name--mono' : '' );

			$icon_style  = 'width:46px;height:46px;background:' . $pal['grad'] . ';';
			$badge_style = 'color:' . $pal['b_fg'] . ';background:' . $pal['b_bg'] . ';border-color:' . $pal['b_bd'] . ';';
			$link_style  = 'color:' . $pal['link'] . ';';
			?>
			<a class="aap-card" href="<?php echo esc_url( $item['url'] ); ?>" target="_blank" rel="noopener">
				<div class="aap-card__top">
					<span class="aap-icon" style="<?php echo esc_attr( $icon_style ); ?>"><?php echo wp_kses( self::glyph( $item['glyph'] ), self::svg_allowed() ); ?></span>
					<div class="aap-card__id">
						<h4 class="<?php echo esc_attr( $name_class ); ?>"><?php echo esc_html( $item['name'] ); ?></h4>
						<div class="aap-meta">
							<span class="aap-badge" style="<?php echo esc_attr( $badge_style ); ?>"><?php echo esc_html( $badge ); ?></span>
							<?php if ( '' !== $plat ) : ?>
								<span class="aap-plat"><?php echo esc_html( $plat ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<p class="aap-card__desc"><?php echo esc_html( $item['desc'] ); ?></p>
				<div class="aap-card__foot">
					<span class="aap-origin"><?php echo esc_html( $item['host'] ); ?></span>
					<span class="aap-link" style="<?php echo esc_attr( $link_style ); ?>"><?php esc_html_e( 'View', 'woocommerce-redsys' ); ?> <span class="aap-arrow">&rarr;</span></span>
				</div>
			</a>
			<?php
		}

		/**
		 * Color palette per category: icon gradient, badge colors and link color.
		 *
		 * @param string $cat Category key.
		 * @return array
		 */
		private static function cat_palette( $cat ) {
			$map = array(
				'free'    => array(
					'grad' => 'linear-gradient(180deg,#37A86E,#1E7A4C)',
					'b_fg' => '#1E7A4C',
					'b_bg' => '#E7F4EC',
					'b_bd' => '#CDE9D6',
					'link' => '#1E7A4C',
				),
				'premium' => array(
					'grad' => 'linear-gradient(180deg,#E3A63C,#AE6810)',
					'b_fg' => '#97600D',
					'b_bg' => '#FBF1DC',
					'b_bd' => '#F0DFB4',
					'link' => '#A8670F',
				),
				'web'     => array(
					'grad' => 'linear-gradient(180deg,#3F95DD,#1F5C97)',
					'b_fg' => '#1F5C97',
					'b_bg' => '#E8F1FB',
					'b_bd' => '#CFE2F5',
					'link' => '#1F5C97',
				),
				'skill'   => array(
					'grad' => 'linear-gradient(180deg,#7E5BD6,#5733A6)',
					'b_fg' => '#5733A6',
					'b_bg' => '#EFE9FB',
					'b_bd' => '#DDD0F5',
					'link' => '#5733A6',
				),
				'profile' => array(
					'grad' => 'linear-gradient(180deg,#586273,#2C333F)',
					'b_fg' => '#3A4250',
					'b_bg' => '#ECEEF1',
					'b_bd' => '#DCDFE4',
					'link' => '#3A4250',
				),
			);
			return isset( $map[ $cat ] ) ? $map[ $cat ] : $map['free'];
		}

		/**
		 * Return the inline SVG glyph markup for a card icon.
		 *
		 * Glyphs are white on a transparent background so they sit on the category
		 * gradient of the squircle icon. The markup is static and passed through
		 * wp_kses() on output.
		 *
		 * @param string $key Glyph key.
		 * @return string
		 */
		private static function glyph( $key ) {
			$open  = '<svg viewBox="0 0 48 48"><g fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">';
			$close = '</g></svg>';

			$glyphs = array(
				'grid'      => '<rect x="14.5" y="14.5" width="8" height="8" rx="1.8" fill="#fff" stroke="none"/><rect x="25.5" y="14.5" width="8" height="8" rx="1.8" fill="#fff" stroke="none"/><rect x="14.5" y="25.5" width="8" height="8" rx="1.8" fill="#fff" stroke="none"/><rect x="25.5" y="25.5" width="8" height="8" rx="1.8" fill="#fff" stroke="none"/>',
				'card'      => '<rect x="13" y="16.5" width="22" height="15" rx="2.6"/><path d="M13 21.4 h22"/><path d="M17 27 h6"/>',
				'nodes'     => '<circle cx="17.5" cy="17.5" r="3.3" fill="#fff" stroke="none"/><circle cx="30.5" cy="30.5" r="3.3" fill="#fff" stroke="none"/><circle cx="30.5" cy="17.5" r="2.2" fill="#fff" stroke="none"/><path d="M20 20 L28 28"/><path d="M19.6 17.5 h8.5"/>',
				'doc'       => '<rect x="15" y="13" width="18" height="22" rx="2.6"/><path d="M19 20 h10 M19 24.5 h10 M19 29 h6"/>',
				'key'       => '<circle cx="19.6" cy="19.6" r="4.7"/><path d="M22.9 22.9 L32.6 32.6"/><path d="M27.8 30.2 l2.5 -2.5 M30.4 32.8 l2.5 -2.5"/>',
				'recurring' => '<path d="M30.6 19.4 A8 8 0 1 0 32 24.6" fill="none"/><path d="M31.2 14.6 l0 5 l-5 -0.4" fill="none"/>',
				'sync'      => '<path d="M15.5 20.5 h13.5"/><path d="M25.5 16.5 l4 4 l-4 4" fill="none"/><path d="M32.5 27.5 h-13.5"/><path d="M22.5 23.5 l-4 4 l4 4" fill="none"/>',
				'lock'      => '<rect x="14.5" y="22.5" width="19" height="12.5" rx="2.6"/><path d="M18.5 22.5 v-3.2 a5.5 5.5 0 0 1 11 0 v3.2" fill="none"/><circle cx="24" cy="28.7" r="1.7" fill="#fff" stroke="none"/>',
				'globe'     => '<circle cx="24" cy="24" r="9"/><ellipse cx="24" cy="24" rx="3.7" ry="9"/><path d="M15 24 h18"/>',
				'stack'     => '<rect x="14.5" y="14.5" width="13" height="13" rx="2.6"/><rect x="20.5" y="20.5" width="13" height="13" rx="2.6" fill="#fff" stroke="none"/>',
				'browser'   => '<rect x="13" y="15" width="22" height="18" rx="2.6"/><path d="M13 21 h22"/><circle cx="17" cy="18" r="1.1" fill="#fff" stroke="none"/><circle cx="20.6" cy="18" r="1.1" fill="#fff" stroke="none"/>',
				'heart'     => '<path d="M24 32.6 l-8.4 -8.2 a5.3 5.3 0 0 1 8.4 -6.2 a5.3 5.3 0 0 1 8.4 6.2 z" fill="#fff" stroke="none"/>',
				'star'      => '<path d="M24 13.5 l2.5 6.9 l6.9 2.5 l-6.9 2.5 l-2.5 6.9 l-2.5 -6.9 l-6.9 -2.5 l6.9 -2.5 z" fill="#fff" stroke="none"/>',
				'bag'       => '<path d="M16.5 20.5 h15 l-1.4 13.5 h-12.2 z" fill="none"/><path d="M20 20.5 v-1.2 a4 4 0 0 1 8 0 v1.2" fill="none"/>',
				'keel'      => '<circle cx="24" cy="15.5" r="2.6"/><path d="M24 18.1 v15.4"/><path d="M19 22.6 h10"/><path d="M16 28 a8 8 0 0 0 16 0" fill="none"/>',
				'github'    => '<circle cx="18" cy="16" r="2.7"/><circle cx="18" cy="32" r="2.7"/><circle cx="30" cy="16" r="2.7"/><path d="M18 18.7 v10.6"/><path d="M30 18.7 v2.3 a6 6 0 0 1 -6 6 h-3 a3 3 0 0 0 -3 3" fill="none"/>',
				'code'      => '<path d="M21 18.5 l-5.5 5.5 l5.5 5.5" fill="none"/><path d="M27 18.5 l5.5 5.5 l-5.5 5.5" fill="none"/>',
				'x'         => '<path d="M17 16.5 L31 31.5 M31 16.5 L17 31.5" stroke-width="2.9"/>',
				'braces'    => '<text x="24" y="30.6" text-anchor="middle" font-family="ui-monospace,Menlo,monospace" font-weight="700" font-size="18" fill="#fff" stroke="none">{ }</text>',
				'euro'      => '<text x="24" y="32" text-anchor="middle" font-family="-apple-system,Helvetica,Arial,sans-serif" font-weight="700" font-size="22" fill="#fff" stroke="none">€</text>',
			);

			$inner = isset( $glyphs[ $key ] ) ? $glyphs[ $key ] : $glyphs['card'];
			return $open . $inner . $close;
		}

		/**
		 * Allowed SVG tags/attributes for wp_kses() when printing icon glyphs.
		 *
		 * @return array
		 */
		private static function svg_allowed() {
			return array(
				'svg'     => array(
					'viewbox'     => true,
					'xmlns'       => true,
					'width'       => true,
					'height'      => true,
					'fill'        => true,
					'class'       => true,
					'aria-hidden' => true,
					'focusable'   => true,
					'role'        => true,
				),
				'g'       => array(
					'fill'            => true,
					'stroke'          => true,
					'stroke-width'    => true,
					'stroke-linecap'  => true,
					'stroke-linejoin' => true,
					'transform'       => true,
				),
				'path'    => array(
					'd'               => true,
					'fill'            => true,
					'stroke'          => true,
					'stroke-width'    => true,
					'stroke-linecap'  => true,
					'stroke-linejoin' => true,
				),
				'rect'    => array(
					'x'            => true,
					'y'            => true,
					'width'        => true,
					'height'       => true,
					'rx'           => true,
					'ry'           => true,
					'fill'         => true,
					'stroke'       => true,
					'stroke-width' => true,
					'transform'    => true,
				),
				'circle'  => array(
					'cx'           => true,
					'cy'           => true,
					'r'            => true,
					'fill'         => true,
					'stroke'       => true,
					'stroke-width' => true,
				),
				'ellipse' => array(
					'cx'     => true,
					'cy'     => true,
					'rx'     => true,
					'ry'     => true,
					'fill'   => true,
					'stroke' => true,
				),
				'line'    => array(
					'x1'             => true,
					'y1'             => true,
					'x2'             => true,
					'y2'             => true,
					'stroke'         => true,
					'stroke-width'   => true,
					'stroke-linecap' => true,
				),
				'text'    => array(
					'x'           => true,
					'y'           => true,
					'text-anchor' => true,
					'font-family' => true,
					'font-weight' => true,
					'font-size'   => true,
					'fill'        => true,
					'stroke'      => true,
				),
				'tspan'   => array(
					'fill' => true,
				),
			);
		}

		/**
		 * Extract a clean host (without leading "www.") from a URL.
		 *
		 * @param string $url URL.
		 * @return string
		 */
		private static function host( $url ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( empty( $host ) ) {
				return '';
			}
			return preg_replace( '/^www\./', '', $host );
		}

		/**
		 * Add the computed host to every item in a list.
		 *
		 * @param array $items List of cards.
		 * @return array
		 */
		private static function with_host( $items ) {
			foreach ( $items as $key => $item ) {
				$items[ $key ]['host'] = isset( $item['url'] ) ? self::host( $item['url'] ) : '';
			}
			return $items;
		}

		/**
		 * Featured macOS app data.
		 *
		 * @return array
		 */
		private static function get_mac_app() {
			$defaults = array(
				'name'         => 'PackDesk',
				'logo'         => REDSYS_PLUGIN_URL_P . 'assets/images/packdesk-lockup.svg',
				'badge'        => __( 'Coming soon', 'woocommerce-redsys' ),
				'available'    => false,
				'desc'         => __( 'Manage your store orders, refunds and notifications from a native macOS app. Connect it to this store by enabling the API in "Behaviors towards the APP".', 'woocommerce-redsys' ),
				'version'      => '0.12.0-beta',
				'requirements' => __( 'macOS 15 Sequoia or later', 'woocommerce-redsys' ),
				'size'         => '24 MB',
				'download_url' => 'https://packdesk.app/',
				'notes_url'    => '',
				'coming_soon'  => array(
					__( 'macOS', 'woocommerce-redsys' ),
					__( 'Windows', 'woocommerce-redsys' ),
					__( 'iOS / iPadOS', 'woocommerce-redsys' ),
					__( 'Android', 'woocommerce-redsys' ),
				),
			);

			/**
			 * Filter the featured macOS app data shown in the Apps and Plugins section.
			 *
			 * @since 31.1.0
			 *
			 * @param array $defaults Mac app data.
			 */
			return (array) apply_filters( 'redsys_apps_plugins_mac_app', $defaults );
		}

		/**
		 * Free plugins data.
		 *
		 * @return array
		 */
		private static function get_free_plugins() {
			$items = array(
				array(
					'glyph' => 'grid',
					'name'  => 'Enable Block Editor For WC Products',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Enables the block editor (Gutenberg) to edit WooCommerce product pages.', 'woocommerce-redsys' ),
					'url'   => 'https://github.com/joseconti/gutenberg-for-wc-products',
				),
				array(
					'glyph' => 'card',
					'name'  => 'WooCommerce Redsys Gateway (Light)',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Free version of the Redsys payment gateway to accept card payments in WooCommerce.', 'woocommerce-redsys' ),
					'url'   => 'https://wordpress.org/plugins/woo-redsys-gateway-light/',
				),
				array(
					'glyph' => 'nodes',
					'name'  => 'MCP Content Manager Lite',
					'plat'  => 'WordPress',
					'desc'  => __( 'Connects WordPress with AI assistants via Model Context Protocol to create and edit content.', 'woocommerce-redsys' ),
					'url'   => 'https://wordpress.org/plugins/mcp-content-manager-lite/',
				),
				array(
					'glyph' => 'doc',
					'name'  => 'WooCommerce Autónomos',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Adapts WooCommerce to freelancer (autónomos) invoicing in Spain: IRPF withholding and tax fields.', 'woocommerce-redsys' ),
					'url'   => 'https://wordpress.org/plugins/autonomos/',
				),
			);

			/**
			 * Filter the free plugins listed in the Apps and Plugins section.
			 *
			 * @since 31.1.0
			 *
			 * @param array $items Free plugins.
			 */
			return self::with_host( (array) apply_filters( 'redsys_apps_plugins_free', $items ) );
		}

		/**
		 * Premium plugins data.
		 *
		 * @return array
		 */
		private static function get_premium_plugins() {
			$items = array(
				array(
					'glyph' => 'key',
					'name'  => 'Easy License Manager for WooCommerce',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Generate and control software licenses with activations and updates for your products.', 'woocommerce-redsys' ),
					'url'   => 'https://easylicensemanager.joseconti.com/',
				),
				array(
					'glyph' => 'recurring',
					'name'  => 'Advanced Subscriptions for WooCommerce',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Advanced subscriptions and recurring payments, with flexible renewal and billing rules.', 'woocommerce-redsys' ),
					'url'   => 'https://advancedsubscriptionswc.com/',
				),
				array(
					'glyph' => 'nodes',
					'name'  => 'MCP Content Manager Premium',
					'plat'  => 'WordPress',
					'desc'  => __( 'AI content management through MCP: professional version with all the tools.', 'woocommerce-redsys' ),
					'url'   => 'https://mcmwp.com/',
				),
				array(
					'glyph' => 'card',
					'name'  => 'WooCommerce Redsys Gateway',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Complete Redsys gateway: Bizum, tokenization, subscriptions, Apple Pay, Google Pay and more.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/',
				),
				array(
					'glyph' => 'doc',
					'name'  => 'WooCommerce Autónomos Premium',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Complete tax invoicing for freelancers and SMEs: invoice series, IRPF, equivalence surcharge.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/product/woocommerce-autonomos-premium/',
				),
				array(
					'glyph' => 'sync',
					'name'  => 'FacturaScripts Sync para WooCommerce',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Automatically sync orders, products and stock between WooCommerce and FacturaScripts.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/product/facturascripts-sync-para-woocommerce/',
				),
				array(
					'glyph' => 'lock',
					'name'  => 'Private Products para WooCommerce',
					'plat'  => 'WooCommerce',
					'desc'  => __( 'Create private products and catalogs, visible only to authorized customers or roles.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/product/private-products-para-woocommerce/',
				),
				array(
					'glyph' => 'globe',
					'name'  => 'Smart AI Translate for WP',
					'plat'  => 'WordPress',
					'desc'  => __( 'Automatically translate your WordPress into several languages with artificial intelligence.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/product/smart-ai-translate-para-wp-traduce-wordpress-con-inteligencia-artificial/',
				),
				array(
					'glyph' => 'stack',
					'name'  => 'DemoWP',
					'plat'  => 'WordPress',
					'desc'  => __( 'Create temporary WordPress demos and sandboxes so your customers can try your products.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/product/demowp-crea-demos-sandbox-temporales-en-wordpress-para-tus-productos/',
				),
				array(
					'glyph' => 'card',
					'name'  => 'Redsys for PrestaShop Premium',
					'plat'  => 'PrestaShop',
					'desc'  => __( 'Advanced Redsys payment gateway for PrestaShop stores, with all the POS options.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/product/redsys-for-prestashop-premium/',
				),
			);

			/**
			 * Filter the premium plugins listed in the Apps and Plugins section.
			 *
			 * @since 31.1.0
			 *
			 * @param array $items Premium plugins.
			 */
			return self::with_host( (array) apply_filters( 'redsys_apps_plugins_premium', $items ) );
		}

		/**
		 * Websites and portals data.
		 *
		 * @return array
		 */
		private static function get_webs() {
			$items = array(
				array(
					'glyph' => 'browser',
					'name'  => __( 'Plugins (main site)', 'woocommerce-redsys' ),
					'plat'  => '',
					'desc'  => __( 'Main site with the full plugin catalog and documentation.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/',
				),
				array(
					'glyph' => 'card',
					'name'  => __( 'Redsys gateways', 'woocommerce-redsys' ),
					'plat'  => 'Redsys',
					'desc'  => __( 'Dedicated portal for the Redsys gateways for WooCommerce, PrestaShop and Cafetito.', 'woocommerce-redsys' ),
					'url'   => 'https://gateways.joseconti.com/',
				),
				array(
					'glyph' => 'heart',
					'name'  => __( 'Nonprofit program', 'woocommerce-redsys' ),
					'plat'  => '',
					'desc'  => __( 'Premium plugins free for registered nonprofits.', 'woocommerce-redsys' ),
					'url'   => 'https://nonprofits.joseconti.com/',
				),
				array(
					'glyph' => 'star',
					'name'  => __( 'Skills marketplace', 'woocommerce-redsys' ),
					'plat'  => '',
					'desc'  => __( 'Marketplace of skills to use with Claude.', 'woocommerce-redsys' ),
					'url'   => 'https://skills.joseconti.com/',
				),
				array(
					'glyph' => 'bag',
					'name'  => __( 'Full premium plugin catalog', 'woocommerce-redsys' ),
					'plat'  => __( 'Store', 'woocommerce-redsys' ),
					'desc'  => __( 'Online store with all available premium plugins.', 'woocommerce-redsys' ),
					'url'   => 'https://plugins.joseconti.com/tienda/',
				),
			);

			/**
			 * Filter the websites and portals listed in the Apps and Plugins section.
			 *
			 * @since 31.1.0
			 *
			 * @param array $items Websites.
			 */
			return self::with_host( (array) apply_filters( 'redsys_apps_plugins_webs', $items ) );
		}

		/**
		 * Skills data.
		 *
		 * @return array
		 */
		private static function get_skills() {
			$items = array(
				array(
					'glyph' => 'braces',
					'name'  => 'refactor',
					'mono'  => true,
					'plat'  => 'Claude',
					'desc'  => __( 'Skill to refactor and reorganize code with Claude.', 'woocommerce-redsys' ),
					'badge' => '',
					'url'   => 'https://skills.joseconti.com/plugin/refactor.html',
				),
				array(
					'glyph' => 'keel',
					'name'  => 'keel',
					'mono'  => true,
					'plat'  => 'Claude',
					'desc'  => __( 'keel skill for Claude-assisted workflows.', 'woocommerce-redsys' ),
					'badge' => '',
					'url'   => 'https://skills.joseconti.com/plugin/keel.html',
				),
				array(
					'glyph' => 'grid',
					'name'  => 'wp-woo-gutenberg-blocks',
					'mono'  => true,
					'plat'  => 'Claude',
					'desc'  => __( 'Skills bundle to build Gutenberg blocks for WordPress and WooCommerce.', 'woocommerce-redsys' ),
					'badge' => __( '18 skills', 'woocommerce-redsys' ),
					'url'   => 'https://skills.joseconti.com/plugin/wp-woo-gutenberg-blocks.html',
				),
				array(
					'glyph' => 'sync',
					'name'  => 'facturascripts',
					'mono'  => true,
					'plat'  => 'Claude',
					'desc'  => __( 'Integration and automation skill for FacturaScripts.', 'woocommerce-redsys' ),
					'badge' => '',
					'url'   => 'https://skills.joseconti.com/plugin/facturascripts.html',
				),
				array(
					'glyph' => 'euro',
					'name'  => 'Declaración de la Renta España',
					'mono'  => false,
					'plat'  => 'Claude',
					'desc'  => __( 'Assistant to prepare the income tax return in Spain.', 'woocommerce-redsys' ),
					'badge' => '',
					'url'   => 'https://skillrenta.com/',
				),
			);

			/**
			 * Filter the skills listed in the Apps and Plugins section.
			 *
			 * @since 31.1.0
			 *
			 * @param array $items Skills.
			 */
			return self::with_host( (array) apply_filters( 'redsys_apps_plugins_skills', $items ) );
		}

		/**
		 * Profiles data.
		 *
		 * @return array
		 */
		private static function get_profiles() {
			$items = array(
				array(
					'glyph' => 'github',
					'name'  => 'GitHub',
					'plat'  => '',
					'desc'  => __( 'Open source and public repositories.', 'woocommerce-redsys' ),
					'url'   => 'https://github.com/joseconti',
				),
				array(
					'glyph' => 'code',
					'name'  => 'Gists',
					'plat'  => '',
					'desc'  => __( 'Loose code snippets and examples.', 'woocommerce-redsys' ),
					'url'   => 'https://gist.github.com/joseconti',
				),
				array(
					'glyph' => 'x',
					'name'  => 'X / Twitter',
					'plat'  => '',
					'desc'  => __( 'News, releases and announcements.', 'woocommerce-redsys' ),
					'url'   => 'https://twitter.com/josecontic',
				),
			);

			/**
			 * Filter the profiles listed in the Apps and Plugins section.
			 *
			 * @since 31.1.0
			 *
			 * @param array $items Profiles.
			 */
			return self::with_host( (array) apply_filters( 'redsys_apps_plugins_profiles', $items ) );
		}
	}

endif;
