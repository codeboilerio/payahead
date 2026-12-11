<?php
/**
 * Email: deposit received.
 *
 * @package Payahead
 */

namespace Payahead\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Deposit received.
 */
class Email_Deposit extends Email_Base {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'customer_payahead_deposit';
		$this->customer_email = true;
		$this->title          = __( 'Deposit received', 'payahead' );
		$this->description    = __( 'Sent to the customer when their deposit is paid and a balance is left.', 'payahead' );
		$this->template_html  = 'emails/customer-payahead-deposit.php';
		$this->template_plain = 'emails/plain/customer-payahead-deposit.php';
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'We have your deposit for {site_title} order #{order_number}', 'payahead' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Deposit received', 'payahead' );
	}

	/**
	 * Default closing text.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( 'We will send you a link when the balance is due.', 'payahead' );
	}
}
