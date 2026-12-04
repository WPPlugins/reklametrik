<?php
/**
 * Removes the data the plugin stored when it is deleted.
 *
 * @package Go_Ads_Audit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	// Every site of the network keeps its own application.
	$goadsaudit_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $goadsaudit_sites as $goadsaudit_site ) {
		switch_to_blog( $goadsaudit_site );
		delete_option( 'goadsaudit_application' );
		restore_current_blog();
	}
} else {
	delete_option( 'goadsaudit_application' );
}
