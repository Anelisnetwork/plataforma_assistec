<?php
/**
 * Redsys Inespay transfer review email.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 28.1.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Email sent to the admin to review Inespay renewals paid by transfer.
 */
class Redsys_Inespay_Review_Email extends WC_Email {

	/**
	 * Transfer subject for the current email.
	 *
	 * @var string
	 */
	protected $transfer_subject = '';

	/**
	 * Create an instance of the class.
	 */
	public function __construct() {
		$this->id             = 'redsys_inespay_review';
		$this->title          = __( 'Redys - Inespay transfer review', 'woocommerce-redsys' );
		$this->description    = __( 'Notifies an admin that an Inespay renewal needs manual transfer verification.', 'woocommerce-redsys' );
		$this->heading        = __( 'Inespay renewal needs review: {transfer_subject}', 'woocommerce-redsys' );
		$this->subject        = __( 'Inespay renewal pending verification: {transfer_subject}', 'woocommerce-redsys' );
		$this->template_html  = 'html/redsys-html-inespay-review.php';
		$this->template_plain = 'plain/redsys-plain-inespay-review.php';
		$this->template_base  = REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/';

		add_action( 'redsys_inespay_review_email_notification', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();

		$this->recipient = $this->get_option( 'recipient', get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ) );

		$this->placeholders = array(
			'{order_date}'        => '',
			'{order_number}'      => '',
			'{transfer_subject}'  => '',
		);
	}

	/**
	 * Trigger the email.
	 *
	 * @param int    $order_id         Order ID.
	 * @param string $transfer_subject Transfer subject (optional).
	 */
	public function trigger( $order_id, $transfer_subject = '' ) {
		if ( $order_id ) {
			$this->object = wc_get_order( $order_id );

			if ( $this->object ) {
				$this->placeholders['{order_date}']       = wc_format_datetime( $this->object->get_date_created() );
				$this->placeholders['{order_number}']     = $this->object->get_order_number();
				$subject_meta                             = $this->object->get_meta( '_inespay_transfer_subject', true );
				$this->transfer_subject                   = sanitize_text_field( $transfer_subject ? $transfer_subject : $subject_meta );
				$this->placeholders['{transfer_subject}'] = $this->transfer_subject;
			}
		}

		if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
			return;
		}

		$this->setup_locale();
		$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		$this->restore_locale();
	}

	/**
	 * Get HTML content.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'            => $this->object,
				'email_heading'    => $this->get_heading(),
				'sent_to_admin'    => true,
				'plain_text'       => false,
				'email'            => $this,
				'transfer_subject' => $this->transfer_subject,
				'review_url'       => admin_url( 'admin.php?page=redsys-inespay-subscriptions&tab=review' ),
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Get plain text content.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'            => $this->object,
				'email_heading'    => $this->get_heading(),
				'sent_to_admin'    => true,
				'plain_text'       => true,
				'email'            => $this,
				'transfer_subject' => $this->transfer_subject,
				'review_url'       => admin_url( 'admin.php?page=redsys-inespay-subscriptions&tab=review' ),
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Initialise settings form fields.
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
				'description' => __( 'Email address to send this notification to. Defaults to the WooCommerce email sender address.', 'woocommerce-redsys' ),
				'placeholder' => $this->get_recipient(),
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
