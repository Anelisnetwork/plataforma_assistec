<?php
/**
 * Add extra profile fields for users in admin
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 13.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redsys_WP_Dashboard Class.
 */
class Redsys_WP_Dashboard {

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( 'yes' === get_option( 'redsys_dashboard_widget', 'no' ) ) {
			add_action( 'wp_dashboard_setup', array( $this, 'redsys_news_dashboard_widgets' ) );
			add_action( 'wp_dashboard_setup', array( $this, 'redsys_posts_dashboard_widgets' ) );
		}
	}
	/**
	 * Add the dashboard widgets.
	 */
	public function redsys_news_dashboard_widgets() {
		global $wp_meta_boxes;

		wp_add_dashboard_widget( 'redsys_link_widget', __( 'Redsys Guides', 'woocommerce-redsys' ), array( $this, 'redsys_reder_links' ) );
	}
	/**
	 * Render render links.
	 */
	/**
	 * Render render links.
	 *
	 * Fetches the Guides feed and caches it for 12 hours.
	 */
	public function redsys_reder_links() {
		$feed_items = WCRed()->get_redsys_transient( 'redsys_guides_feed_items' );

		if ( false === $feed_items ) {
			$rss = fetch_feed( 'https://plugins.joseconti.com/tutoriales/feed/' );

			if ( ! is_wp_error( $rss ) ) {
				$maxitems   = $rss->get_item_quantity( 5 );
				$feed_items = array();

				foreach ( $rss->get_items( 0, $maxitems ) as $item ) {
					$feed_items[] = array(
						'title' => $item->get_title(),
						'link'  => $item->get_permalink(),
						'date'  => $item->get_date( 'j F Y | g:i a' ),
					);
				}
			} else {
				$feed_items = array();
			}

			WCRed()->set_redsys_transient( 'redsys_guides_feed_items', $feed_items, 12 * HOUR_IN_SECONDS );
		}

		?>
	<ul>
		<?php if ( empty( $feed_items ) ) : ?>
		<li><?php esc_html_e( 'No items', 'woocommerce-redsys' ); ?></li>
	<?php else : ?>
		<?php foreach ( $feed_items as $item ) : ?>
			<li>
				<?php // translators: %s: formatted date for the guide entry. ?>
				<a href="<?php echo esc_url( $item['link'] ); ?>" title="<?php printf( esc_html__( 'Posted %s', 'woocommerce-redsys' ), esc_html( $item['date'] ) ); ?>">
					<?php echo esc_html( $item['title'] ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	<?php endif; ?>
	</ul>
	<p class="community-events-footer">
		<a href="https://plugins.joseconti.com/tutoriales/" target="_blank"><?php esc_html_e( 'Visit Guides ', 'woocommerce-redsys' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'woocommerce-redsys' ); ?></span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>
		|
		<a href="https://plugins.joseconti.com/api-woocommerce-redsys-gateway/" target="_blank"><?php esc_html_e( 'Plugin API ', 'woocommerce-redsys' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'woocommerce-redsys' ); ?></span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>
		|
		<a href="https://plugins.joseconti.com/tutoriales/como-abrir-un-ticket-en-woocommerce-com/" target="_blank"><?php esc_html_e( 'Get Help ', 'woocommerce-redsys' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'woocommerce-redsys' ); ?></span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>
	</p>
		<?php
	}
	/**
	 * Add the dashboard widgets.
	 */
	public function redsys_posts_dashboard_widgets() {
		global $wp_meta_boxes;

		wp_add_dashboard_widget( 'redsys_link_posts_widget', __( 'Redsys Blog', 'woocommerce-redsys' ), array( $this, 'redsys_reder_posts_links' ) );
	}
	/**
	 * Render render post links.
	 *
	 * Fetches the Blog feed and caches it for 12 hours.
	 */
	public function redsys_reder_posts_links() {
		$feed_items = WCRed()->get_redsys_transient( 'redsys_blog_feed_items' );

		if ( false === $feed_items ) {
			$rss = fetch_feed( 'https://plugins.joseconti.com/feed/' );

			if ( ! is_wp_error( $rss ) ) {
				$maxitems   = $rss->get_item_quantity( 5 );
				$feed_items = array();

				foreach ( $rss->get_items( 0, $maxitems ) as $item ) {
					$feed_items[] = array(
						'title' => $item->get_title(),
						'link'  => $item->get_permalink(),
						'date'  => $item->get_date( 'j F Y | g:i a' ),
					);
				}
			} else {
				$feed_items = array();
			}

			WCRed()->set_redsys_transient( 'redsys_blog_feed_items', $feed_items, 12 * HOUR_IN_SECONDS );
		}

		?>
	<ul>
		<?php if ( empty( $feed_items ) ) : ?>
		<li><?php esc_html_e( 'No items', 'woocommerce-redsys' ); ?></li>
	<?php else : ?>
		<?php foreach ( $feed_items as $item ) : ?>
			<li>
				<?php // translators: %s: formatted date for the blog entry. ?>
				<a href="<?php echo esc_url( $item['link'] ); ?>" title="<?php printf( esc_html__( 'Posted %s', 'woocommerce-redsys' ), esc_html( $item['date'] ) ); ?>">
					<?php echo esc_html( $item['title'] ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	<?php endif; ?>
	</ul>
	<p class="community-events-footer">
		<a href="https://plugins.joseconti.com/noticias/" target="_blank"><?php esc_html_e( 'Visit blogs ', 'woocommerce-redsys' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'woocommerce-redsys' ); ?></span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>
		|
		<a href="https://plugins.joseconti.com/redsys-for-woocommerce/" target="_blank"><?php esc_html_e( 'FAQ ', 'woocommerce-redsys' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'woocommerce-redsys' ); ?></span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>
	</p>
		<?php
	}
}
return new Redsys_WP_Dashboard();
