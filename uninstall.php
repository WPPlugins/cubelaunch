<?php
// uninstall.php

// if uninstall.php is not called by WordPress, die
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    die;
}

// Delete the main settings option
delete_option( 'cubelaunch_settings' );
delete_option( 'cubelaunch_coming_soon_title_suffix' );

// Delete the license status
delete_option( 'cubelaunch_pro_license_status' );
delete_option( 'cubelaunch_pro_license_data' );

// Delete all cubelaunch_shape posts and their meta
// We prefix the variable to satisfy NamingConventions.PrefixAllGlobals
$cubelaunch_all_shapes = get_posts( array(
    'post_type'   => 'cubelaunch_shape',
    'numberposts' => -1,
    'post_status' => 'any', // Get all statuses including trash
    'fields'      => 'ids', // Optimization: fetch IDs only
) );

if ( ! empty( $cubelaunch_all_shapes ) ) {
    foreach ( $cubelaunch_all_shapes as $cubelaunch_shape_id ) {
        wp_delete_post( $cubelaunch_shape_id, true ); // true = bypass trash and force delete
    }
}