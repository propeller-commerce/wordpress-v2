<?php
    defined( 'ABSPATH' ) || exit;

    $res = [];

    // Which sitemaps the shop wants generated, as a comma separated list of the
    // enabled ones. No AFTER clause: column order is cosmetic, and naming a
    // column that an earlier migration may not have added would fail the whole
    // migration and leave it retrying on every init.
    $sitemaps_exists = $wpdb->get_results($wpdb->prepare(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'sitemaps'",
        DB_NAME, $tbl_behavior
    ));

    if (empty($sitemaps_exists)) {
        $res[] = @$wpdb->query($wpdb->prepare("ALTER TABLE %i
            ADD COLUMN `sitemaps` VARCHAR(100) NOT NULL DEFAULT 'products,categories,brands'", $tbl_behavior));
    }

    foreach ($res as $r) {
        if ($r === false)
            return false;
    }

    return true;
