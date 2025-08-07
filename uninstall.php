<?php
// uninstall.php

// if uninstall.php is not called by WordPress, die
if (!defined('WP_UNINSTALL_PLUGIN')) {
    die;
}

// Delete the main settings option
delete_option('cubelaunch_settings');

// Delete the license status
delete_option('cubelaunch_pro_license_status');
delete_option('cubelaunch_pro_license_data');

// Delete all cubelaunch_shape posts and their meta
$all_shapes = get_posts(array(
    'post_type' => 'cubelaunch_shape',
    'numberposts' => -1,
    'post_status' => 'any', // Get all statuses including trash
));

if (!empty($all_shapes)) {
    foreach ($all_shapes as $shape) {
        wp_delete_post($shape->ID, true); // true = bypass trash and force delete
    }
}