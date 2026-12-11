<?php
/**
 * Email: Balance payment received.
 *
 * @package Payahead
 */

namespace Payahead\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Balance payment received.
 */
class Email_Payment_Received extends Email_Base {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'customer_payahead_payment_received';
		$this->customer_email = true;
		$this->title          = __( 'Balance payment received', 'payahead' );
		$this->description    = __( 'Sent to the customer when they pay a balance or instalment.', 'payahead' );
		$this->template_html  = 'emails/customer-payahead-payment-received.php';
		$this->template_plain = 'emails/plain/customer-payahead-payment-received.php';
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Payment received for your {site_title} order #{parent_number}', 'payahead' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Thanks for your payment', 'payahead' );
	}

	/**
	 * Default closing text.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( 'Questions? Reply to this email.', 'payahead' );
	}
}
