<?php
/**
 * Email: pre-order available.
 *
 * @package Payahead
 */

namespace Payahead\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Pre-order available.
 */
class Email_Released extends Email_Base {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'customer_payahead_released';
		$this->customer_email = true;
		$this->title          = __( 'Pre-order available', 'payahead' );
		$this->description    = __( 'Sent to the customer when the product they pre-ordered is released.', 'payahead' );
		$this->template_html  = 'emails/customer-payahead-released.php';
		$this->template_plain = 'emails/plain/customer-payahead-released.php';
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Your {site_title} pre-order #{order_number} is now available', 'payahead' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your pre-order is available', 'payahead' );
	}

	/**
	 * Default closing text.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( 'Thanks for waiting.', 'payahead' );
	}
}
