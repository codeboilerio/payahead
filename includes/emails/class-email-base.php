<?php
/**
 * Shared base for Payahead emails: templates from the plugin, overridable in the theme under
 * woocommerce/emails/.
 *
 * @package Payahead
 */

namespace Payahead\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Base email.
 */
abstract class Email_Base extends \WC_Email {

	/**
	 * Set up paths and placeholders.
	 */
	public function __construct() {
		$this->template_base = PAYAHEAD_DIR . 'templates/';
		$this->placeholders  = array_merge(
			array(
				'{order_date}'    => '',
				'{order_number}'  => '',
				'{parent_number}' => '',
			),
			$this->placeholders
		);
		parent::__construct();
	}

	/**
	 * Load the order and send.
	 *
	 * @param int            $order_id Order id.
	 * @param \WC_Order|null $order    Order.
	 */
	public function trigger( $order_id, $order = null ) {
		$this->setup_locale();
		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order_id );
		if ( $order ) {
			$this->object                         = $order;
			$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
			$this->placeholders['{order_number}'] = $order->get_order_number();
			// For a balance payment, the number of the order it pays toward.
			$parent                                = \Payahead\Orders::parent_of( $order );
			$this->placeholders['{parent_number}'] = $parent ? $parent->get_order_number() : $order->get_order_number();
			if ( $this->customer_email ) {
				$this->recipient = $order->get_billing_email();
			}
		}
		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
	}

	/**
	 * Template arguments.
	 *
	 * @param bool $plain Plain text.
	 * @return array
	 */
	protected function args( $plain ) {
		return array(
			'order'              => $this->object,
			'parent_order'       => \Payahead\Orders::parent_of( $this->object ),
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'sent_to_admin'      => ! $this->customer_email,
			'plain_text'         => $plain,
			'email'              => $this,
		);
	}

	/**
	 * HTML body.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->args( false ), '', $this->template_base );
	}

	/**
	 * Plain body.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->args( true ), '', $this->template_base );
	}
}
