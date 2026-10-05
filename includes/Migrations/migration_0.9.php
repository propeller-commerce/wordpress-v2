<?php
    defined( 'ABSPATH' ) || exit;

    $res = [];

    // Check if show_legal_guarantee column exists before adding
    $show_legal_guarantee_exists = $wpdb->get_results($wpdb->prepare(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'show_legal_guarantee'",
        DB_NAME, $tbl_behavior
    ));

    if (empty($show_legal_guarantee_exists)) {
        $res[] = @$wpdb->query($wpdb->prepare("ALTER TABLE %i
            ADD COLUMN `show_legal_guarantee` TINYINT(1) NOT NULL DEFAULT 0 AFTER `semiclosed_portal`", $tbl_behavior));
    }

    foreach ($res as $r) {
        if ($r === false)
            return false;
    }

    return true;
