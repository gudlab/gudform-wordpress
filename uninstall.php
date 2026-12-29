<?php
/**
 * Removes plugin options and transients on uninstall.
 *
 * @package GudForm
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes GudForm data for the current site.
 *
 * @return void
 */
function gudform_uninstall_site() {
	delete_option( 'gudform_api_key' );
	delete_transient( 'gudform_forms' );
}

gudform_uninstall_site();

if ( is_multisite() ) {
	$gudform_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $gudform_site_ids as $gudform_site_id ) {
		switch_to_blog( (int) $gudform_site_id );
		gudform_uninstall_site();
		restore_current_blog();
	}
}
