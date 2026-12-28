<?php
/**
 * Fired when Kanxey Reaction is uninstalled from WordPress.
 * Cleans up plugin settings while keeping post reaction counts safe in post meta.
 *
 * @package Kanxey_Reaction
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'kanxey_reaction_settings' );
