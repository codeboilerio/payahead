<?php
/**
 * Email: balance payment request.
 *
 * @package Payahead
 */

namespace Payahead\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Balance payment request.
 */
class Email_Payment_Request extends Email_Base {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'customer_payahead_payment_request';
		$this->customer_email = true;
		$this->title          = __( 'Balance payment request', 'payahead' );
		$this->description    = __( 'Sent to the customer with a link to pay a balance or instalment.', 'payahead' );
		$this->template_html  = 'emails/customer-payahead-payment-request.php';
		$this->template_plain = 'emails/plain/customer-payahead-payment-request.php';
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Payment due for your {site_title} order #{parent_number}', 'payahead' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your balance is ready to pay', 'payahead' );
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
