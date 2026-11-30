<?php
/**
 * Redsys Tokens Management Class
 *
 * Handles the management of Redsys tokens for WooCommerce.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 25.3.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redsys_Tokens_Management class.
 *
 * Handles adding a submenu and rendering the Redsys tokens page.
 */
class Redsys_Tokens_Management {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_tokens_management_submenu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_redsys_tokens_search', array( $this, 'process_search_tokens' ) );
		add_action( 'wp_ajax_redsys_delete_token', array( $this, 'delete_token_ajax_handler' ) );
		add_action( 'wp_ajax_redsys_delete_selected_tokens', array( $this, 'delete_selected_tokens_ajax_handler' ) );
	}

	/**
	 * Add the "Redsys Tokens" page as a submenu under WooCommerce.
	 */
	public function add_tokens_management_submenu() {
		add_submenu_page(
			'woocommerce',
			__( 'Redsys Tokens', 'woocommerce-redsys' ),
			__( 'Redsys Tokens', 'woocommerce-redsys' ),
			'manage_woocommerce', // phpcs:ignore WordPress.WP.Capabilities.Unknown
			'redsys-tokens',
			array( $this, 'render_tokens_management_page' )
		);
	}

	/**
	 * Enqueue assets for the "Redsys Tokens" page.
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'woocommerce_page_redsys-tokens' === $hook_suffix ) {
			wp_enqueue_style(
				'redsys-tokens-styles',
				REDSYS_PLUGIN_URL_P . 'assets/css/redsys-tokens.css',
				array(),
				REDSYS_VERSION
			);

			wp_enqueue_script(
				'redsys-tokens-scripts',
				REDSYS_PLUGIN_URL_P . 'assets/js/redsys-tokens.min.js',
				array( 'jquery' ),
				REDSYS_VERSION,
				true
			);

			wp_localize_script(
				'redsys-tokens-scripts',
				'redsysTokens',
				array(
					'ajaxNonce'          => wp_create_nonce( 'redsys_manage_tokens' ),
					'deleteConfirmation' => __( 'Are you sure you want to delete the selected tokens?', 'woocommerce-redsys' ),
					'tokensDeleted'      => __( 'Selected tokens deleted successfully.', 'woocommerce-redsys' ),
					'noTokensSelected'   => __( 'No tokens selected.', 'woocommerce-redsys' ),
					'errorOccurred'      => __( 'An error occurred while processing your request.', 'woocommerce-redsys' ),
				)
			);
		}
	}

	/**
	 * Render the "Redsys Tokens" management page.
	 */
	public function render_tokens_management_page() {
		global $wpdb;

		// Handle token deletion.
		if ( isset( $_POST['delete_tokens'] ) ) {
			if ( ! isset( $_POST['redsys_tokens_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['redsys_tokens_nonce'] ) ), 'redsys_manage_tokens' ) ) {
				wp_die( esc_html__( 'Invalid request. Nonce verification failed.', 'woocommerce-redsys' ) );
			}
			$this->process_delete_tokens();
		}

		// Setup search parameters.
		$search_query = isset( $_GET['search_query'] ) ? sanitize_text_field( wp_unslash( $_GET['search_query'] ) ) : '';

		// Setup pagination parameters.
		$tokens_per_page = 25;
		$current_page    = isset( $_GET['page_num'] ) && intval( $_GET['page_num'] ) > 0 ? intval( $_GET['page_num'] ) : 1;
		$offset          = ( $current_page - 1 ) * $tokens_per_page;

		// Setup sorting parameters.
		$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'username';
		$order   = isset( $_GET['order'] ) && in_array( $_GET['order'], array( 'asc', 'desc' ), true ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : 'asc';

		// Get tokens and filter by search query if applicable.
		$tokens = $this->get_all_tokens( $tokens_per_page, $offset, $orderby, $order, $search_query );

		// Calculate total tokens for pagination.
		$total_tokens = $this->get_filtered_total_tokens( $search_query );
		$total_pages  = ceil( $total_tokens / $tokens_per_page );

		// Build the base URL for pagination and ordering.
		$pagination_base_url = add_query_arg(
			array(
				'page'         => 'redsys-tokens',
				'orderby'      => $orderby,
				'order'        => $order,
				'search_query' => $search_query,
			),
			admin_url( 'admin.php' )
		);

		// Render the tokens management page.
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Redsys Tokens Management', 'woocommerce-redsys' ) . '</h1>';

		// Render search and bulk action form.
		$this->render_search_and_actions( $search_query );

		// Render the tokens table.
		$this->render_tokens_table( $tokens, $current_page, $total_pages, $orderby, $order, $pagination_base_url );

		echo '</div>';
	}
	/**
	 * Render the search bar and bulk actions.
	 *
	 * @param string $search_query Current search query.
	 */
	private function render_search_and_actions( $search_query ) {
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '">';
		echo '<input type="hidden" name="page" value="redsys-tokens">';
		echo '<div class="actions-container" style="display: flex; justify-content: space-between; align-items: center;">';

		// Bulk action button for deleting selected tokens.
		echo '<button type="button" id="delete-selected-tokens" class="button button-primary">' . esc_html__( 'Delete Selected', 'woocommerce-redsys' ) . '</button>';

		// Search bar for filtering tokens by username or email.
		echo '<div class="search-container" style="text-align: right;">';
		echo '<input type="text" name="search_query" value="' . esc_attr( $search_query ) . '" placeholder="' . esc_attr__( 'Search by Email or Username', 'woocommerce-redsys' ) . '">';
		echo '<button type="submit" class="button button-secondary">' . esc_html__( 'Search', 'woocommerce-redsys' ) . '</button>';
		echo '</div>';

		echo '</div>';
		echo '</form>';
	}
	/**
	 * Get the total number of tokens matching the search query.
	 *
	 * @param string $search_query Search query.
	 * @return int Total number of matching tokens.
	 */
	private function get_filtered_total_tokens( $search_query ) {
		$tokens = $this->get_all_tokens( PHP_INT_MAX, 0, 'username', 'asc', $search_query );
		return count( $tokens );
	}
	/**
	 * Get all Redsys tokens from WooCommerce.
	 *
	 * @param int    $limit Number of tokens per page.
	 * @param int    $offset Offset for the query.
	 * @param string $orderby Order by field.
	 * @param string $order Order direction.
	 * @param string $search_query Search query.
	 *
	 * @return array Array of tokens with details.
	 */
	public function get_all_tokens( $limit = 25, $offset = 0, $orderby = 'username', $order = 'asc', $search_query = '' ) {
		global $wpdb;

		$query = $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}woocommerce_payment_tokens WHERE gateway_id = %s LIMIT %d OFFSET %d",
			'redsys',
			$limit,
			$offset
		);

		$raw_tokens = $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		$tokens = array();
		foreach ( $raw_tokens as $raw_token ) {
			$token_id = intval( $raw_token['token_id'] );
			$token    = WC_Payment_Tokens::get( $token_id );

			if ( ! $token ) {
				continue;
			}

			$last4      = $token->get_last4();
			$month      = $token->get_expiry_month();
			$year       = substr( $token->get_expiry_year(), -2 );
			$token_type = WCRed()->get_token_type( $token_id );
			$txnid      = WCRed()->get_txnid( $token_id );

			$user_id  = intval( $raw_token['user_id'] );
			$username = '--';
			$name     = '--';
			$email    = '--';

			if ( $user_id > 0 ) {
				$user_data = get_userdata( $user_id );
				if ( $user_data ) {
					$username = $user_data->user_login;
					$email    = $user_data->user_email;
					$name     = trim( get_user_meta( $user_id, 'billing_first_name', true ) . ' ' . get_user_meta( $user_id, 'billing_last_name', true ) );
					$name     = $name ? $name : $username;
				}
			}

			// Aplicar búsqueda por username o email.
			if ( ! empty( $search_query ) ) {
				if ( false === stripos( $username, $search_query ) && false === stripos( $email, $search_query ) ) {
					continue;
				}
			}

			$tokens[] = array(
				'token_id'        => $token_id,
				'user_id'         => $user_id, // Asegúrate de incluir el user_id.
				'username'        => $username,
				'name'            => $name,
				'email'           => $email,
				'token'           => $raw_token['token'],
				'txnid'           => $txnid,
				'last4'           => $last4,
				'token_type'      => ( 'R' === $token_type ) ? __( 'Subscription', 'woocommerce-redsys' ) : __( 'One-click Payment', 'woocommerce-redsys' ),
				'expiration_date' => "{$month}/{$year}",
			);
		}

		// Ordenar tokens.
		usort(
			$tokens,
			function ( $a, $b ) use ( $orderby, $order ) {
				$value_a = $a[ $orderby ] ?? '';
				$value_b = $b[ $orderby ] ?? '';
				return ( 'asc' === $order ) ? strcmp( $value_a, $value_b ) : strcmp( $value_b, $value_a );
			}
		);

		return $tokens;
	}

	/**
	 * Render the tokens table.
	 *
	 * @param array  $tokens Array of tokens.
	 * @param int    $current_page Current page number.
	 * @param int    $total_pages Total number of pages.
	 * @param string $orderby Order by field.
	 * @param string $order Order direction.
	 * @param string $base_url Base URL for pagination and ordering.
	 */
	private function render_tokens_table( $tokens, $current_page, $total_pages, $orderby, $order, $base_url ) {
		echo '<table class="widefat fixed striped">';
		echo '<thead>';
		$this->render_table_headers( $orderby, $order, $base_url );
		echo '</thead>';
		echo '<tbody>';

		foreach ( $tokens as $token ) {
			$row_class = $this->get_row_class( $token['expiration_date'], $token['user_id'] ?? 0 );
			echo '<tr class="' . esc_attr( $row_class ) . '">';
			echo '<td class="check-column"><input type="checkbox" class="token-checkbox" name="selected_tokens[]" value="' . esc_attr( $token['token_id'] ) . '"></td>';

			// Username cell with action links.
			echo '<td>';
			echo '<span>' . esc_html( $token['username'] ) . '</span>';
			echo '<div class="action-links">';
			echo '<a href="#" class="delete-token-link" style="color: #b32d2e;" data-token-id="' . esc_attr( $token['token_id'] ) . '">' . esc_html__( 'Delete', 'woocommerce-redsys' ) . '</a>';
			if ( ! empty( $token['user_id'] ) && $token['user_id'] > 0 ) {
				echo ' | <a href="' . esc_url( get_edit_user_link( $token['user_id'] ) ) . '" style="color: #2271b1;">' . esc_html__( 'View Profile', 'woocommerce-redsys' ) . '</a>';
			}
			echo '</div>';
			echo '</td>';

			echo '<td>' . esc_html( $token['name'] ) . '</td>';
			echo '<td>' . esc_html( $token['email'] ) . '</td>';
			echo '<td>' . esc_html( $token['token'] ) . '</td>';
			echo '<td>' . esc_html( $token['txnid'] ) . '</td>';
			echo '<td>' . esc_html( $token['last4'] ) . '</td>';
			echo '<td>' . esc_html( $token['token_type'] ) . '</td>';
			echo '<td>' . esc_html( $token['expiration_date'] ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody>';
		echo '<tfoot>';
		$this->render_table_headers( $orderby, $order, $base_url );
		echo '</tfoot>';
		echo '</table>';

		$this->render_pagination( $current_page, $total_pages, $base_url );
	}

	/**
	 * Get the CSS class for a row based on the token's expiration date and user association.
	 *
	 * @param string $expiration_date The expiration date of the token in 'MM/YY' format.
	 * @param int    $user_id The user ID associated with the token.
	 *
	 * @return string The CSS class for the row.
	 */
	private function get_row_class( $expiration_date, $user_id ) {
		// Si no hay usuario asociado o el user_id es 0, marcar en rojo.
		if ( empty( $user_id ) || 0 === $user_id || ! get_userdata( $user_id ) ) {
			return 'log-error-row'; // Clase para tokens sin usuario.
		}

		// Verificar la fecha de expiración.
		if ( empty( $expiration_date ) || '/' === $expiration_date ) {
			return 'log-error-row'; // Clase para tokens con expiración inválida.
		}

		$parts = explode( '/', $expiration_date );
		if ( count( $parts ) !== 2 ) {
			return 'log-error-row'; // Clase para formato inválido de fecha.
		}

		$month = intval( $parts[0] );
		$year  = intval( $parts[1] );

		if ( $month < 1 || $month > 12 || $year < 0 ) {
			return 'log-error-row'; // Clase para fecha inválida.
		}

		$year            += 2000; // Convertir a formato completo.
		$expiration_time  = strtotime( "{$year}-{$month}-01" );
		$current_time     = time();
		$two_months_ahead = strtotime( '+2 months', $current_time );

		if ( $expiration_time < $current_time ) {
			return 'log-error-row'; // Clase para tokens expirados.
		} elseif ( $expiration_time < $two_months_ahead ) {
			return 'log-warning-row'; // Clase para tokens a punto de expirar.
		}

		return ''; // Clase vacía para tokens válidos.
	}

	/**
	 * Render the table headers.
	 *
	 * @param string $orderby Order by field.
	 * @param string $order Order direction.
	 * @param string $base_url Base URL for sorting.
	 */
	private function render_table_headers( $orderby, $order, $base_url ) {
		$columns = array(
			'select'          => '', // Título vacío para el checkbox.
			'username'        => __( 'Username', 'woocommerce-redsys' ),
			'name'            => __( 'Name', 'woocommerce-redsys' ),
			'email'           => __( 'Email', 'woocommerce-redsys' ),
			'token'           => __( 'Token', 'woocommerce-redsys' ),
			'txnid'           => __( 'TxnID', 'woocommerce-redsys' ),
			'last4'           => __( 'Last 4', 'woocommerce-redsys' ),
			'token_type'      => __( 'Token Type', 'woocommerce-redsys' ),
			'expiration_date' => __( 'Expiration Date', 'woocommerce-redsys' ),
		);

		echo '<tr>';
		foreach ( $columns as $key => $label ) {
			if ( 'select' === $key ) {
				echo '<th class="check-column"><input type="checkbox" onclick="jQuery(\'.token-checkbox\').prop(\'checked\', this.checked);" /></th>';
			} else {
				$new_order = ( $orderby === $key && 'asc' === $order ) ? 'desc' : 'asc';
				echo '<th>';
				echo '<a href="' . esc_url(
					add_query_arg(
						array(
							'orderby' => $key,
							'order'   => $new_order,
						),
						$base_url
					)
				) . '">';
				echo esc_html( $label );
				if ( $orderby === $key ) {
					echo ' ' . ( 'asc' === $order ? '▲' : '▼' );
				}
				echo '</a>';
				echo '</th>';
			}
		}
		echo '</tr>';
	}
	/**
	 * Render the pagination for the tokens table.
	 *
	 * @param int    $current_page Current page number.
	 * @param int    $total_pages Total number of pages.
	 * @param string $base_url Base URL for the pagination links.
	 */
	private function render_pagination( $current_page, $total_pages, $base_url ) {
		if ( $total_pages <= 1 ) {
			return; // No mostrar paginación si solo hay una página.
		}

		echo '<div class="pagination">';

		// Botón "Anterior".
		if ( $current_page > 1 ) {
			echo '<a class="prev-page button" href="' . esc_url( add_query_arg( 'page_num', $current_page - 1, $base_url ) ) . '">' . esc_html__( 'Previous', 'woocommerce-redsys' ) . '</a>';
		}

		// Mostrar número de página actual y total.
		echo '<span class="current-page-display">' . sprintf( // translators: %1$d: Número de página actual, %2$d: Número total de páginas.
			esc_html__( 'Page %1$d of %2$d', 'woocommerce-redsys' ),
			esc_html( $current_page ),
			esc_html( $total_pages )
		) . '</span>';

		// Botón "Siguiente".
		if ( $current_page < $total_pages ) {
			echo '<a class="next-page button" href="' . esc_url( add_query_arg( 'page_num', $current_page + 1, $base_url ) ) . '">' . esc_html__( 'Next', 'woocommerce-redsys' ) . '</a>';
		}

		echo '</div>';
	}

	/**
	 * Handle Ajax request to delete a token.
	 */
	public function delete_token_ajax_handler() {
		// Verificar permisos.
		if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'woocommerce-redsys' ) ), 403 );
		}

		// Verificar nonce.
		check_ajax_referer( 'redsys_manage_tokens' );

		$token_id = isset( $_POST['token_id'] ) ? intval( $_POST['token_id'] ) : 0;

		if ( ! $token_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid token ID.', 'woocommerce-redsys' ) ) );
		}

		$token = WC_Payment_Tokens::get( $token_id );

		if ( ! $token ) {
			wp_send_json_error( array( 'message' => __( 'Token not found.', 'woocommerce-redsys' ) ) );
		}

		if ( $token->delete() ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to delete token.', 'woocommerce-redsys' ) ) );
		}
	}

	/**
	 * Handle Ajax request to delete selected tokens.
	 */
	public function delete_selected_tokens_ajax_handler() {
		// Verificar permisos.
		if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'woocommerce-redsys' ) ), 403 );
		}

		// Verificar nonce.
		check_ajax_referer( 'redsys_manage_tokens' );

		// Capturar los tokens enviados.
		$tokens = isset( $_POST['tokens'] ) ? array_map( 'intval', (array) $_POST['tokens'] ) : array();

		// Validar que se hayan enviado tokens.
		if ( empty( $tokens ) ) {
			wp_send_json_error( array( 'message' => __( 'No tokens selected.', 'woocommerce-redsys' ) ) );
		}

		$errors = array();
		foreach ( $tokens as $token_id ) {
			$token = WC_Payment_Tokens::get( $token_id );
			if ( ! $token || ! $token->delete() ) {
				$errors[] = $token_id;
			}
		}

		if ( ! empty( $errors ) ) {
			wp_send_json_error(
				array(
					'message' => sprintf( // translators: %d: Número de tokens que no pudieron ser eliminados.
						__( '%d tokens could not be deleted.', 'woocommerce-redsys' ),
						count( $errors )
					),
				)
			);
		}

		wp_send_json_success();
	}
}
