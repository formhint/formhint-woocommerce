<?php
/**
 * Removes the plugin's settings when the plugin is deleted.
 *
 * @package FormHint
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	$formhint_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $formhint_sites as $formhint_site_id ) {
		switch_to_blog( $formhint_site_id );
		delete_option( 'woocommerce_formhint_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'woocommerce_formhint_settings' );
}
