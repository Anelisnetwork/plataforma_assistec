<?php
/**
 * Redsys admin payment error email.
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
 * Email sent to admin when a Redsys payment fails.
 */
class Redsys_Admin_Payment_Error_Email extends WC_Email {

	/**
	 * Order instance.
	 *
	 * @var WC_Order
	 */
	protected $order;

	/**
	 * Error codes.
	 *
	 * @var array
	 */
	public $errors = array();

	/**
	 * Setup email defaults.
	 */
	public function __construct() {
		$this->id             = 'redsys_admin_payment_error';
		$this->title          = __( 'Redys - Redsys payment error (admin)', 'woocommerce-redsys' );
		$this->description    = __( 'Notifies the admin when a Redsys payment fails.', 'woocommerce-redsys' );
		$this->heading        = __( 'A customer had payment errors', 'woocommerce-redsys' );
		$this->subject        = __( 'Payment error via Redsys', 'woocommerce-redsys' );
		$this->template_html  = 'html/redsys-html-admin-payment-error.php';
		$this->template_plain = 'plain/redsys-plain-admin-payment-error.php';
		$this->template_base  = REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/';

		add_action( 'redsys_admin_payment_error_notification', array( $this, 'trigger' ), 10, 3 );

		parent::__construct();
	}

	/**
	 * Trigger the email.
	 *
	 * @param WC_Order $order     Order object.
	 * @param string   $response  Redsys response code text.
	 * @param string   $error     Redsys error code text.
	 * @param string   $recipient Optional recipient override.
	 */
	public function trigger( $order, $response = '', $error = '', $recipient = '' ) {
		if ( $order instanceof WC_Order ) {
			$this->object = $order;
		} else {
			$this->object = wc_get_order( $order );
		}

		$this->errors = array_filter(
			array(
				'response' => $response,
				'error'    => $error,
			)
		);

		$default_recipient = get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) );
		$this->recipient   = $recipient ? $recipient : $this->get_option( 'recipient', $default_recipient );

		if ( ! $this->is_enabled() || ! $this->get_recipient() || ! $this->object ) {
			return;
		}

		$this->setup_locale();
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
				'order'         => $this->object,
				'email_heading' => $this->get_heading(),
				'errors'        => $this->errors,
				'email'         => $this,
				'plain_text'    => false,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Plain content.
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'         => $this->object,
				'email_heading' => $this->get_heading(),
				'errors'        => $this->errors,
				'email'         => $this,
				'plain_text'    => true,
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
			'recipient'          => array(
				'title'       => __( 'Recipient(s)', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Email address to send this notification to.', 'woocommerce-redsys' ),
				'placeholder' => get_option( 'admin_email' ),
				'default'     => '',
				'desc_tip'    => true,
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
