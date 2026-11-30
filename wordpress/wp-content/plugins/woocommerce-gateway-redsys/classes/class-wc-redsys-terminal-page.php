<?php
/**
 * Redsys terminal admin helper page.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redsys Terminal Page
 */
class WC_Redsys_Terminal_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_footer', array( $this, 'add_popup_script' ) );
	}

	/**
	 * Agrega el submenú en WooCommerce.
	 */
	public function add_menu_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Terminales Redsys', 'woocommerce-redsys' ),
			__( 'Terminales Redsys', 'woocommerce-redsys' ),
			'manage_woocommerce', // phpcs:ignore WordPress.WP.Capabilities.Unknown
			'redsys-terminals',
			array( $this, 'render_terminal_page' )
		);
	}

	/**
	 * Renderiza la página de administración con el botón para abrir Redsys.
	 */
	public function render_terminal_page() {
		$tab        = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'real'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab        = 'test' === $tab ? 'test' : 'real';
		$redsys_url = ( 'test' === $tab ) ? 'https://sis-t.redsys.es:25443/canales/' : 'https://canales.redsys.es/';
		$base_url   = admin_url( 'admin.php' );
		$real_url   = add_query_arg(
			array(
				'page' => 'redsys-terminals',
				'tab'  => 'real',
			),
			$base_url
		);
		$test_url   = add_query_arg(
			array(
				'page' => 'redsys-terminals',
				'tab'  => 'test',
			),
			$base_url
		);
		?>

		<div class="wrap">
			<h1><?php esc_html_e( 'Terminales Redsys', 'woocommerce-redsys' ); ?></h1>

			<h2 class="nav-tab-wrapper">
				<a href="<?php echo esc_url( $real_url ); ?>" class="nav-tab <?php echo ( 'real' === $tab ) ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Terminal Real', 'woocommerce-redsys' ); ?>
				</a>
				<a href="<?php echo esc_url( $test_url ); ?>" class="nav-tab <?php echo ( 'test' === $tab ) ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Terminal de Pruebas', 'woocommerce-redsys' ); ?>
				</a>
			</h2>

			<div style="margin-top: 20px;">
				<button id="open-redsys-popup" class="button button-primary" data-url="<?php echo esc_url( $redsys_url ); ?>">
					<?php esc_html_e( 'Abrir Terminal', 'woocommerce-redsys' ); ?>
				</button>
			</div>
		</div>

		<?php
	}

	/**
	 * Agrega el script para abrir la ventana emergente correctamente con la URL de la terminal de Redsys.
	 */
	public function add_popup_script() {
		?>
		<script>
			document.addEventListener("DOMContentLoaded", function() {
				var openPopupBtn = document.getElementById('open-redsys-popup');

				if (openPopupBtn) {
					openPopupBtn.addEventListener('click', function(event) {
						event.preventDefault();

						var url = this.getAttribute('data-url');
						var width = 800;
						var height = 600;
						var left = (screen.width - width) / 2;
						var top = (screen.height - height) / 2;

						// Abrir una ventana emergente con la URL de Redsys directamente
						var popup = window.open(url, 'PagoRedsys', 'width=' + width + ',height=' + height + ',top=' + top + ',left=' + left + ',resizable=yes,scrollbars=yes,toolbar=no,menubar=no,location=no,directories=no,status=no');

						// Si la ventana emergente es bloqueada
						if (!popup || popup.closed || typeof popup.closed === 'undefined') {
							alert("El bloqueador de ventanas emergentes puede estar activo. Permite pop-ups para Redsys.");
						}
					});
				}
			});
		</script>
		<?php
	}
}

new WC_Redsys_Terminal_Page();
