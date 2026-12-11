<?php
/**
 * Email: new pre-order.
 *
 * @package Payahead
 */

namespace Payahead\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * New pre-order.
 */
class Email_Preorder_Admin extends Email_Base {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'admin_payahead_preorder';
		$this->customer_email = false;
		$this->title          = __( 'New pre-order', 'payahead' );
		$this->description    = __( 'Sent to the store when a pre-order is placed.', 'payahead' );
		$this->template_html  = 'emails/admin_payahead_preorder.php';
		$this->template_plain = 'emails/plain/admin_payahead_preorder.php';
		parent::__construct();
		$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( '[{site_title}]: New pre-order #{order_number}', 'payahead' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'New pre-order: #{order_number}', 'payahead' );
	}

	/**
	 * Default closing text.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( '', 'payahead' );
	}

	/**
	 * Settings, with a recipient field.
	 */
	public function init_form_fields() {
		parent::init_form_fields();
		$this->form_fields = array_merge(
			array(
				'recipient' => array(
					'title'       => __( 'Recipient(s)', 'payahead' ),
					'type'        => 'text',
					/* translators: %s: admin email. */
					'description' => sprintf( __( 'Comma-separated. Defaults to %s.', 'payahead' ), '<code>' . esc_html( get_option( 'admin_email' ) ) . '</code>' ),
					'placeholder' => '',
					'default'     => '',
					'desc_tip'    => false,
				),
			),
			$this->form_fields
		);
	}
}
