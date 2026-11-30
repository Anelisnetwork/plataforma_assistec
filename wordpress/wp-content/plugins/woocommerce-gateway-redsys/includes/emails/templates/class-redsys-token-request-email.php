<?php
/**
 * Redsys token request email.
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
 * Email sent to a customer requesting they add a card/token.
 */
class Redsys_Token_Request_Email extends WC_Email {

	/**
	 * Request link.
	 *
	 * @var string
	 */
	protected $request_link = '';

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
		$this->id             = 'redsys_token_request';
		$this->customer_email = true;
		$this->title          = __( 'Redys - Request payment method', 'woocommerce-redsys' );
		$this->description    = __( 'Sent to customers to request a saved card for Redsys (1-click or subscriptions).', 'woocommerce-redsys' );
		$this->heading        = __( 'Please add your payment method', 'woocommerce-redsys' );
		$this->subject        = __( 'Add your payment method for %s', 'woocommerce-redsys' );
		$this->template_html  = 'html/redsys-html-token-request.php';
		$this->template_plain = 'plain/redsys-plain-token-request.php';
		$this->template_base  = REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/';

		add_action( 'redsys_token_request_notification', array( $this, 'trigger' ), 10, 4 );

		parent::__construct();
	}

	/**
	 * Trigger the email.
	 *
	 * @param string $email       Recipient email.
	 * @param string $request_link Request link.
	 * @param array  $names       First/last name array.
	 * @param string $site_title  Site title.
	 */
	public function trigger( $email, $request_link, $names = array(), $site_title = '' ) {
		$this->recipient    = $email;
		$this->request_link = $request_link;
		$this->first_name   = isset( $names['first_name'] ) ? $names['first_name'] : '';
		$this->last_name    = isset( $names['last_name'] ) ? $names['last_name'] : '';

		$default_subject = sprintf( __( 'Add your payment method for %s', 'woocommerce-redsys' ), $site_title ? $site_title : get_bloginfo( 'name' ) );
		$this->placeholders = array(
			'{site_title}' => $site_title ? $site_title : get_bloginfo( 'name' ),
		);

		if ( ! $this->is_enabled() || ! $this->get_recipient() || empty( $this->request_link ) ) {
			return;
		}

		$this->setup_locale();
		$this->send(
			$this->get_recipient(),
			$this->get_subject() ? $this->get_subject() : $default_subject,
			$this->get_content(),
			$this->get_headers(),
			$this->get_attachments()
		);
		$this->restore_locale();
	}

	/**
	 * HTML content.
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'email_heading' => $this->get_heading(),
				'email'         => $this,
				'request_link'  => $this->request_link,
				'first_name'    => $this->first_name,
				'last_name'     => $this->last_name,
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
				'email_heading' => $this->get_heading(),
				'email'         => $this,
				'request_link'  => $this->request_link,
				'first_name'    => $this->first_name,
				'last_name'     => $this->last_name,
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
