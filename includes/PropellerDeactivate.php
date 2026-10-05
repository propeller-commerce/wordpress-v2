<?php

namespace Propeller;

if ( ! defined( 'ABSPATH' ) ) exit;

class PropellerDeactivate {
    public static function deactivate() {
        
    }

    public static function uninstall() {
        global $table_prefix, $wpdb;

        // %i (identifier) not %s - %s quotes the table name as a string literal, which
        // makes every one of these a syntax error, so uninstall silently left all four
        // tables behind. Requires WP 6.2+, which readme.txt already declares.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table_prefix . PROPELLER_SETTINGS_TABLE));
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table_prefix . PROPELLER_PAGES_TABLE));
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table_prefix . PROPELLER_BEHAVIOR_TABLE));
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table_prefix . PROPELLER_SLUGS_TABLE));
    }
}