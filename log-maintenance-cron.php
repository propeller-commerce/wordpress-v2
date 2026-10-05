<?php
/**
 * Log rotation, compression and purging, run from the
 * propel_log_maintenance_cron WP-Cron event.
 *
 * This file is require_once'd by propeller-cron.php from inside a WordPress
 * request, so WordPress and the Composer autoloader are already loaded. It must
 * never bootstrap either itself - loading wp-load.php or wp-config.php directly
 * is both fragile across installs and prohibited by the plugin directory rules.
 *
 * Three steps, in order:
 *   1. rotate   - a safety net for sites that log rarely but already hold a large
 *                 file; propel_log() rotates on its own once per request.
 *   2. compress - archives are plain text and compress by roughly an order of
 *                 magnitude, which is what actually reclaims the disk.
 *   3. purge    - drop archives older than the shop's retention setting.
 *
 * Every path comes from propel_log_files(), which normalises separators and
 * excludes the live log - never glob() directly here.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'PROPELLER_ERROR_LOG' ) ) return;

propel_log('Starting log maintenance cron...');

// Re-assert the directory guards: a site restored from a backup, or one whose
// uploads folder was recreated, can lose them without losing the logs.
$propel_log_filesys = \Propeller\PropellerHelper::wp_filesys();

if ($propel_log_filesys)
    propel_protect_log_dir(dirname(PROPELLER_ERROR_LOG), $propel_log_filesys);

// 1. Rotate.
$propel_log_rotated = propel_rotate_log();

if ($propel_log_rotated)
    propel_log('Rotated the active log to ' . basename($propel_log_rotated));

// 2. Compress.
foreach (propel_log_files('propel-errors-*.log') as $propel_log_archive) {
    if (propel_compress_log($propel_log_archive))
        propel_log('Compressed ' . basename($propel_log_archive));
}

// 3. Purge.
$propel_log_months = propel_log_retention_months();

if ($propel_log_months > 0) {
    $propel_log_cutoff = strtotime('-' . $propel_log_months . ' months');
    $propel_log_deleted = 0;

    // Archived logs, plus the cXML punchout payloads that share the directory and
    // are otherwise never cleaned up - one file per punchout request, forever.
    $propel_log_prunable = array_merge(
        propel_log_files('propel-errors-*.log.gz'),
        propel_log_files('propel-errors-*.log'),
        propel_log_files('punchout/*.xml')
    );

    foreach ($propel_log_prunable as $propel_log_file) {
        $propel_log_mtime = @filemtime($propel_log_file);

        if ($propel_log_mtime && $propel_log_mtime < $propel_log_cutoff) {
            @wp_delete_file($propel_log_file);

            $propel_log_deleted++;
        }
    }

    if ($propel_log_deleted)
        propel_log('Purged ' . $propel_log_deleted . ' log file(s) older than ' . $propel_log_months . ' month(s)');
}

propel_log('Log maintenance cron done...');
