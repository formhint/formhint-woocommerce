<?php
/**
 * Wires formhint into WooCommerce: settings, the checkout and account scripts, privacy text.
 *
 * @package FormHint
 */

defined( 'ABSPATH' ) || exit;

/**
 * The plugin's hooks. Every method is static: the plugin keeps no state between requests other than
 * its settings, which WooCommerce stores in the option woocommerce_formhint_settings.
 */
final class FormHint_Plugin {

	/**
	 * Where the formhint service answers. The widget script itself comes with the plugin.
	 */
	const DEFAULT_API_ORIGIN = 'https://api.formhint.com';

	/**
	 * Hooks into WooCommerce once every plugin is loaded.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once __DIR__ . '/class-formhint-integration.php';

		add_filter( 'woocommerce_integrations', array( __CLASS__, 'add_integration' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FORMHINT_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_notices', array( __CLASS__, 'missing_key_notice' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
	}

	/**
	 * Tells WooCommerce that the plugin works with the block checkout and with order tables (HPOS):
	 * it reads no orders and only adds a script to the address forms.
	 *
	 * @return void
	 */
	public static function declare_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', FORMHINT_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', FORMHINT_FILE, true );
		}
	}

	/**
	 * Adds the settings page under WooCommerce → Settings → Integration.
	 *
	 * @param string[] $integrations Class names of WooCommerce's integrations.
	 * @return string[]
	 */
	public static function add_integration( $integrations ) {
		$integrations[] = 'FormHint_Integration';
		return $integrations;
	}

	/**
	 * The saved settings, with the defaults for the ones never saved.
	 *
	 * @return array<string, string>
	 */
	public static function settings() {
		$saved = get_option( 'woocommerce_formhint_settings', array() );
		return array_merge( FormHint_Integration::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * The origin of the formhint API. The filter points the plugin at a self-hosted formhint server.
	 *
	 * @return string The origin without a trailing slash, such as https://api.formhint.com.
	 */
	public static function api_origin() {
		/**
		 * Filters the origin of the formhint API that the widget sends its requests to.
		 *
		 * @param string $origin The origin, https://api.formhint.com unless changed.
		 */
		$origin = (string) apply_filters( 'formhint_api_origin', self::DEFAULT_API_ORIGIN );
		$origin = untrailingslashit( esc_url_raw( $origin, array( 'https', 'http' ) ) );
		return '' === $origin ? self::DEFAULT_API_ORIGIN : $origin;
	}

	/**
	 * Whether the widget can answer: formhint.com needs a key; a self-hosted server may allow the shop
	 * without one.
	 *
	 * @return bool
	 */
	public static function is_ready() {
		$settings = self::settings();
		return '' !== $settings['key'] || self::DEFAULT_API_ORIGIN !== self::api_origin();
	}

	/**
	 * Whether this page has an address form the plugin is turned on for.
	 *
	 * @return bool
	 */
	private static function page_has_form() {
		$settings = self::settings();
		$checkout = 'yes' === $settings['checkout']
			&& ( is_checkout() || ( is_singular() && has_block( 'woocommerce/checkout' ) ) )
			&& ! is_wc_endpoint_url( 'order-received' )
			&& ! is_wc_endpoint_url( 'order-pay' );
		$account  = 'yes' === $settings['account'] && is_account_page() && is_wc_endpoint_url( 'edit-address' );

		/**
		 * Filters whether formhint's scripts are added to the current page.
		 *
		 * @param bool $enqueue True on the checkout and on My account's address forms, where turned on.
		 */
		return (bool) apply_filters( 'formhint_enqueue', $checkout || $account );
	}

	/**
	 * Adds the widget and the script that attaches it to WooCommerce's address forms. Both come with the
	 * plugin: the widget as a minified copy, or as the readable one (formhint-widget.js) when SCRIPT_DEBUG
	 * is on. Only the widget's requests go to the formhint API.
	 *
	 * @return void
	 */
	public static function enqueue_scripts() {
		if ( ! self::is_ready() || ! self::page_has_form() ) {
			return;
		}
		$settings = self::settings();
		$suffix   = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		wp_enqueue_script(
			'formhint-widget',
			plugins_url( 'assets/js/formhint-widget' . $suffix . '.js', FORMHINT_FILE ),
			array(),
			FORMHINT_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_enqueue_script(
			'formhint-woocommerce',
			plugins_url( 'assets/js/formhint-woocommerce.js', FORMHINT_FILE ),
			array( 'formhint-widget' ),
			FORMHINT_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		$config = array(
			'api'      => self::api_origin(),
			'key'      => $settings['key'],
			'country'  => strtolower( WC()->countries->get_base_country() ),
			// The link to formhint.com under the suggestions: only when the shop turned it on.
			'credit'   => 'yes' === $settings['credit'],
			'messages' => self::messages( $settings ),
			/**
			 * Filters the address forms formhint attaches to.
			 *
			 * Each form is an array of CSS selectors: street (the field the suggestions open under),
			 * number, zip, city, state and country, and the fields checked when left: name, firstName,
			 * lastName, company, email and phone. "id" names the form; "store" ("billing" or "shipping")
			 * reads the block checkout's country from its data store. Add a number selector for a
			 * separate house number field, or a form of your own.
			 *
			 * @param array[] $forms The classic checkout's, the block checkout's and the account's forms.
			 */
			'forms'    => array_values( (array) apply_filters( 'formhint_woocommerce_forms', self::forms( $settings ) ) ),
		);
		wp_add_inline_script(
			'formhint-woocommerce',
			'window.formhintWooCommerce = ' . wp_json_encode( $config ) . ';',
			'before'
		);
	}

	/**
	 * The address forms of WooCommerce's classic checkout and account pages (#billing_address_1) and of
	 * its block checkout (#shipping-address_1), with the fields each one checks.
	 *
	 * @param array<string, string> $settings The plugin's settings.
	 * @return array[]
	 */
	private static function forms( $settings ) {
		$names = 'yes' === $settings['check_names'];
		$email = 'yes' === $settings['check_email'];
		$phone = 'yes' === $settings['check_phone'];
		$forms = array();

		foreach ( array( 'billing', 'shipping' ) as $type ) {
			// The classic checkout and My account: one form, the billing and the shipping fields in it.
			$classic = array(
				'id'      => 'classic-' . $type,
				'street'  => '#' . $type . '_address_1',
				'zip'     => '#' . $type . '_postcode',
				'city'    => '#' . $type . '_city',
				// A list of states only: a free-text or hidden state field is left as the customer has it.
				'state'   => 'select#' . $type . '_state',
				'country' => '#' . $type . '_country',
			);
			// The block checkout.
			$block = array(
				'id'      => 'block-' . $type,
				'street'  => '#' . $type . '-address_1',
				'zip'     => '#' . $type . '-postcode',
				'city'    => '#' . $type . '-city',
				'state'   => 'select#' . $type . '-state',
				'country' => '#' . $type . '-country',
				'store'   => $type,
			);
			if ( $names ) {
				$classic += array(
					'firstName' => '#' . $type . '_first_name',
					'lastName'  => '#' . $type . '_last_name',
					'company'   => '#' . $type . '_company',
				);
				$block   += array(
					'firstName' => '#' . $type . '-first_name',
					'lastName'  => '#' . $type . '-last_name',
					'company'   => '#' . $type . '-company',
				);
			}
			if ( $phone ) {
				$classic['phone'] = '#' . $type . '_phone';
				$block['phone']   = '#' . $type . '-phone';
			}
			if ( $email && 'billing' === $type ) {
				$classic['email'] = '#billing_email';
			}
			$forms[] = $classic;
			$forms[] = $block;
		}

		if ( $email ) {
			// The block checkout asks for the email address once, above both addresses.
			$forms[] = array(
				'id'    => 'block-contact',
				'email' => '.wc-block-checkout__contact-fields input#email',
			);
		}
		return $forms;
	}

	/**
	 * The notes under the fields, in the site's language. An empty note is never shown.
	 *
	 * @param array<string, string> $settings The plugin's settings.
	 * @return array<string, string>
	 */
	private static function messages( $settings ) {
		$warnings = 'yes' === $settings['address_warnings'];
		return array(
			'city'            => $warnings ? __( 'We couldn’t find this city.', 'formhint' ) : '',
			'street'          => $warnings ? __( 'We couldn’t find this street in this city.', 'formhint' ) : '',
			'number'          => $warnings ? __( 'We don’t know this house number on this street.', 'formhint' ) : '',
			'zip'             => $warnings ? __( 'This postcode doesn’t match the address.', 'formhint' ) : '',
			/* translators: {city} becomes the city most likely meant, as a button that puts it in. Keep {city} as it is. */
			'cityTypo'        => $warnings ? __( 'Did you mean {city}?', 'formhint' ) : '',
			/* translators: {street} becomes the street most likely meant, as a button that puts it in. Keep {street} as it is. */
			'streetTypo'      => $warnings ? __( 'Did you mean {street}?', 'formhint' ) : '',
			/* translators: {zip} becomes the address's postcode, as a button that puts it in. Keep {zip} as it is. */
			'zipTypo'         => $warnings ? __( 'This postcode doesn’t match the address. Did you mean {zip}?', 'formhint' ) : '',
			'email'           => __( 'Check this email address.', 'formhint' ),
			/* translators: {email} becomes the address most likely meant, as a button that puts it in. Keep {email} as it is. */
			'emailTypo'       => __( 'Did you mean {email}?', 'formhint' ),
			'emailDisposable' => 'yes' === $settings['check_disposable']
				? __( 'This looks like a throwaway email address. Order updates may not reach you.', 'formhint' )
				: '',
			'phone'           => __( 'Check this phone number.', 'formhint' ),
			'name'            => __( 'Check this name.', 'formhint' ),
			/* translators: {name} becomes the name most likely meant, as a button that puts it in. Keep {name} as it is. */
			'nameTypo'        => __( 'Did you mean {name}?', 'formhint' ),
			'company'         => __( 'Check the company name.', 'formhint' ),
		);
	}

	/**
	 * Adds a Settings link to the plugin's row on the Plugins screen.
	 *
	 * @param string[] $links The row's links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( self::settings_url() ),
				esc_html__( 'Settings', 'formhint' )
			)
		);
		return $links;
	}

	/**
	 * The plugin's settings page.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=integration&section=formhint' );
	}

	/**
	 * On the Plugins screen, asks for the API key until one is saved. Goes away by itself once it is.
	 *
	 * @return void
	 */
	public static function missing_key_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'manage_woocommerce' ) || self::is_ready() ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'formhint shows no address suggestions until you add your free API key.', 'formhint' ),
			esc_url( self::settings_url() ),
			esc_html__( 'Add the key', 'formhint' )
		);
	}

	/**
	 * Suggests a paragraph for the site's privacy policy (Settings → Privacy).
	 *
	 * @return void
	 */
	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = sprintf(
			'<p class="privacy-policy-tutorial">%s</p><p>%s</p>',
			esc_html__( 'formhint sends what a customer types into the address form to the formhint service, to suggest and check addresses. Suggested text:', 'formhint' ),
			sprintf(
				/* translators: 1: link to formhint's privacy policy. */
				esc_html__( 'When you enter an address, email address, phone number or name in our checkout, what you type is sent to formhint (formhint.com) as you type, to suggest addresses and point out typing mistakes. formhint does not store it. See %1$s.', 'formhint' ),
				'<a href="https://formhint.com/privacy/">' . esc_html__( 'formhint’s privacy policy', 'formhint' ) . '</a>'
			)
		);
		wp_add_privacy_policy_content( 'formhint', wp_kses_post( $content ) );
	}
}
