<?php
/**
 * Email: pre-order confirmed.
 *
 * @package Payahead
 */

namespace Payahead\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Pre-order confirmed.
 */
class Email_Preorder extends Email_Base {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'customer_payahead_preorder';
		$this->customer_email = true;
		$this->title          = __( 'Pre-order confirmed', 'payahead' );
		$this->description    = __( 'Sent to the customer when their pre-order is placed and paid (or reserved).', 'payahead' );
		$this->template_html  = 'emails/customer-payahead-preorder.php';
		$this->template_plain = 'emails/plain/customer-payahead-preorder.php';
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Your {site_title} pre-order #{order_number} is confirmed', 'payahead' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Thanks for your pre-order', 'payahead' );
	}

	/**
	 * Default closing text.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( 'We will email you again when it is ready to ship.', 'payahead' );
	}
}
