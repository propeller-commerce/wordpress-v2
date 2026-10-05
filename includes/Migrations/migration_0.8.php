<?php
    defined( 'ABSPATH' ) || exit;

    $res = [];

    // Check if purge_logs column exists before adding
    $purge_logs_exists = $wpdb->get_results($wpdb->prepare(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'purge_logs'",
        DB_NAME, $tbl_behavior
    ));

    // 0 keeps every archive; 1-6 is the number of months to keep them for.
    if (empty($purge_logs_exists)) {
        $res[] = @$wpdb->query($wpdb->prepare("ALTER TABLE %i
            ADD COLUMN `purge_logs` TINYINT(1) UNSIGNED NULL DEFAULT 3 AFTER `cxml_contact_id`", $tbl_behavior));
    }

    foreach ($res as $r) {
        if ($r === false)
            return false;
    }

    return true;
