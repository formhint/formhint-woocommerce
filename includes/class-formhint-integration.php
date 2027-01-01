<?php
/**
 * The settings page: WooCommerce → Settings → Integration → formhint.
 *
 * @package FormHint
 */

defined( 'ABSPATH' ) || exit;

/**
 * The plugin's settings, kept by WooCommerce's settings API in the option woocommerce_formhint_settings.
 */
class FormHint_Integration extends WC_Integration {

	/**
	 * Sets up the settings page.
	 */
	public function __construct() {
		$this->id                 = 'formhint';
		$this->method_title       = __( 'formhint', 'formhint' );
		$this->method_description = __( 'Address suggestions and field checks for the checkout and for the address forms in My account.', 'formhint' );

		$this->init_form_fields();
		$this->init_settings();

		add_action( 'woocommerce_update_options_integration_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * The value of every setting before it is first saved.
	 *
	 * @return array<string, string>
	 */
	public static function defaults() {
		return array(
			'key'              => '',
			'checkout'         => 'yes',
			'account'          => 'yes',
			'address_warnings' => 'yes',
			'check_email'      => 'yes',
			'check_disposable' => 'no',
			'check_phone'      => 'yes',
			'check_names'      => 'yes',
			'credit'           => 'no',
		);
	}

	/**
	 * The settings' fields.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		$defaults = self::defaults();

		$this->form_fields = array(
			'key'              => array(
				'title'       => __( 'API key', 'formhint' ),
				'type'        => 'text',
				'placeholder' => 'pk_…',
				'description' => sprintf(
					/* translators: 1: link to formhint's sign-up page, 2: this site's domain. */
					__( 'Create a free account at %1$s, add a key for %2$s and paste it here. The key is public: it works only on the domains you add to it.', 'formhint' ),
					'<a href="https://formhint.com/register/" target="_blank" rel="noopener">formhint.com</a>',
					'<code>' . esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</code>'
				),
				'default'     => $defaults['key'],
			),
			'checkout'         => array(
				'title'   => __( 'Where', 'formhint' ),
				'type'    => 'checkbox',
				'label'   => __( 'Checkout (the classic and the block checkout)', 'formhint' ),
				'default' => $defaults['checkout'],
			),
			'account'          => array(
				'type'    => 'checkbox',
				'label'   => __( 'My account → Addresses', 'formhint' ),
				'default' => $defaults['account'],
			),
			'address_warnings' => array(
				'title'       => __( 'Address', 'formhint' ),
				'type'        => 'checkbox',
				'label'       => __( 'Show a note when the street, house number, postcode and city don’t fit together, with the fix for a typing slip one click away', 'formhint' ),
				'description' => __( 'Suggestions are always on. A note never changes what the customer typed and never stops the order.', 'formhint' ),
				'default'     => $defaults['address_warnings'],
			),
			'check_email'      => array(
				'title'   => __( 'Checks', 'formhint' ),
				'type'    => 'checkbox',
				'label'   => __( 'Suggestions for the email’s domain, addresses that can’t receive mail, and mistyped domains (gmial.com) with the fix one click away', 'formhint' ),
				'default' => $defaults['check_email'],
			),
			'check_disposable' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Also throwaway email addresses', 'formhint' ),
				'default' => $defaults['check_disposable'],
			),
			'check_phone'      => array(
				'type'    => 'checkbox',
				'label'   => __( 'Phone numbers that the country’s numbering plan doesn’t have', 'formhint' ),
				'default' => $defaults['check_phone'],
			),
			'check_names'      => array(
				'type'    => 'checkbox',
				'label'   => __( 'Typing slips in names with the fix one click away, and names and company names that look like keyboard mash, a test or a placeholder', 'formhint' ),
				'default' => $defaults['check_names'],
			),
			'credit'           => array(
				'title'       => __( 'Link', 'formhint' ),
				'type'        => 'checkbox',
				'label'       => __( 'End the suggestion list with a small link to formhint.com', 'formhint' ),
				'description' => __( 'Off unless you turn it on. It helps other shops find the free service.', 'formhint' ),
				'default'     => $defaults['credit'],
			),
		);
	}

	/**
	 * Keeps the key as it was when the new value can't be a formhint key, and says why.
	 *
	 * @param string $key   The setting's name.
	 * @param mixed  $value The value sent.
	 * @return string
	 */
	public function validate_key_field( $key, $value ) {
		$value = trim( sanitize_text_field( wp_unslash( (string) $value ) ) );
		if ( '' === $value || preg_match( '/^pk_[A-Za-z0-9_-]{8,61}$/', $value ) ) {
			return $value;
		}
		WC_Admin_Settings::add_error( __( 'This is not a formhint API key: a key starts with pk_. The previous key was kept.', 'formhint' ) );
		return (string) $this->get_option( $key );
	}
}
