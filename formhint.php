<?php
/**
 * Plugin Name:       formhint
 * Plugin URI:        https://github.com/formhint/formhint-woocommerce
 * Description:       Suggests streets, postcodes and towns as customers type their address at checkout and fills in the rest. Offers the fix for a mistyped address, email address or name, and flags phone numbers that can't exist and junk names. Works with the classic and the block checkout.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            formhint
 * Author URI:        https://formhint.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       formhint
 * Domain Path:       /languages
 * WC requires at least: 9.0
 * WC tested up to:   11.4
 *
 * @package FormHint
 */

defined( 'ABSPATH' ) || exit;

define( 'FORMHINT_VERSION', '1.1.0' );
define( 'FORMHINT_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-formhint-plugin.php';

add_action( 'before_woocommerce_init', array( 'FormHint_Plugin', 'declare_compatibility' ) );
add_action( 'plugins_loaded', array( 'FormHint_Plugin', 'init' ) );
