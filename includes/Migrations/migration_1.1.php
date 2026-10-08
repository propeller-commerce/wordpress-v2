<?php
    defined( 'ABSPATH' ) || exit;

    // PageController::get_page() matches page_type with ==, so a difference in case
    // or stray quotes makes get_slug() return '' and every lookup fail open.
    $constants = \Propeller\Includes\Enum\PageType::getConstants();

    // Row by row, keyed on id. The table collation is case insensitive, so DISTINCT
    // would fold a mis-cased value into the correct one and WHERE page_type = would
    // match either - neither can see the difference that PHP does.
    $rows = $wpdb->get_results($wpdb->prepare("SELECT id, page_type FROM %i", $tbl_pages));

    if (!is_array($rows))
        return true;

    foreach ($rows as $row) {
        if (in_array($row->page_type, $constants, true))
            continue;

        // Older seeds wrote the value wrapped in literal quotes.
        $candidate = trim((string) $row->page_type, " '\"");

        foreach ($constants as $name) {
            if (0 !== strcasecmp($candidate, $name))
                continue;

            // Case and quoting only. A value matching no constant at all is left
            // alone: 'Home page' is valid, so a wrong one cannot be told apart
            // from a deliberate choice.
            if (false === $wpdb->update($tbl_pages, ['page_type' => $name], ['id' => $row->id]))
                return false;

            break;
        }
    }

    return true;
