<?php
/**
 * Redsys expired card removed email.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 28.1.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Email sent to a customer when a saved card has been removed after expiration.
 */
class Redsys_Expired_Card_Removed_Email extends WC_Email {

	/**
	 * User payment methods URL.
	 *
	 * @var string
	 */
	protected $payment_methods_url = '';

	/**
	 * Customer first name.
	 *
	 * @var string
	 */
	protected $first_name = '';

	/**
	 * Customer last name.
	 *
	 * @var string
	 */
	protected $last_name = '';

	/**
	 * Setup email defaults.
	 */
	public function __construct() {
		$this->id             = 'redsys_expired_card_removed';
		$this->customer_email = true;
		$this->title          = __( 'Redys - Saved card removed after expiration', 'woocommerce-redsys' );
		$this->description    = __( 'Sent to customers when a saved Redsys card has been deleted after expiring.', 'woocommerce-redsys' );
		$this->heading        = __( 'Your saved card has expired', 'woocommerce-redsys' );
		$this->subject        = __( 'Your saved card has expired and was removed', 'woocommerce-redsys' );
		$this->template_html  = 'html/redsys-html-expired-card-removed.php';
		$this->template_plain = 'plain/redsys-plain-expired-card-removed.php';
		$this->template_base  = REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/';

		add_action( 'redsys_expired_card_removed_notification', array( $this, 'trigger' ), 10, 4 );

		parent::__construct();
	}

	/**
	 * Trigger the email.
	 *
	 * @param int    $user_id            User ID.
	 * @param string $user_email         Email address.
	 * @param string $payment_methods_url Payment methods URL.
	 * @param array  $names              Names array with first_name/last_name keys.
	 */
	public function trigger( $user_id, $user_email, $payment_methods_url, $names = array() ) {
		$this->setup_locale();

		$this->recipient           = $user_email;
		$this->payment_methods_url = $payment_methods_url;
		$this->first_name          = isset( $names['first_name'] ) ? $names['first_name'] : '';
		$this->last_name           = isset( $names['last_name'] ) ? $names['last_name'] : '';

		if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
			$this->restore_locale();
			return;
		}

		$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		$this->restore_locale();
	}

	/**
	 * HTML content.
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'email_heading'       => $this->get_heading(),
				'email'               => $this,
				'payment_methods_url' => $this->payment_methods_url,
				'first_name'          => $this->first_name,
				'last_name'           => $this->last_name,
				'plain_text'          => false,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Plain text content.
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'email_heading'       => $this->get_heading(),
				'email'               => $this,
				'payment_methods_url' => $this->payment_methods_url,
				'first_name'          => $this->first_name,
				'last_name'           => $this->last_name,
				'plain_text'          => true,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Settings fields.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'            => array(
				'title'   => __( 'Enable/Disable', 'woocommerce-redsys' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable this email notification', 'woocommerce-redsys' ),
				'default' => 'yes',
			),
			'subject'            => array(
				'title'       => __( 'Subject', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Leave blank to use the default subject.', 'woocommerce-redsys' ),
				'placeholder' => $this->subject,
				'default'     => '',
				'desc_tip'    => true,
			),
			'heading'            => array(
				'title'       => __( 'Email heading', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Leave blank to use the default heading.', 'woocommerce-redsys' ),
				'placeholder' => $this->heading,
				'default'     => '',
				'desc_tip'    => true,
			),
			'additional_content' => array(
				'title'       => __( 'Additional content', 'woocommerce-redsys' ),
				'description' => __( 'Text to appear below the main email content.', 'woocommerce-redsys' ),
				'css'         => 'width:400px; height: 75px;',
				'placeholder' => __( 'N/A', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'default'     => $this->get_default_additional_content(),
				'desc_tip'    => true,
			),
			'email_type'         => array(
				'title'       => __( 'Email type', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Choose which format of email to send.', 'woocommerce-redsys' ),
				'default'     => 'html',
				'class'       => 'email_type wc-enhanced-select',
				'options'     => $this->get_email_type_options(),
				'desc_tip'    => true,
			),
		);
	}
}
