<?php

/**
 * Removes the saved catalogs (their shared links stop working). Products are never touched.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('hdcat_catalogs');
