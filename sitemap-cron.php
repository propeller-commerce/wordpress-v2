<?php
/**
 * Sitemap rebuild, run from the propel_sitemap_cron WP-Cron event.
 *
 * This file is require_once'd by propeller-cron.php from inside a WordPress
 * request, so WordPress and the Composer autoloader are already loaded. It must
 * never bootstrap either itself - loading wp-load.php or wp-config.php directly
 * is both fragile across installs and prohibited by the plugin directory rules.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

propel_log('Starting sitemap cron...');

$sitemap = new \Propeller\PropellerSitemap();

$sitemap->clear_sitemap();

$sitemap->build_sitemap();

propel_log('Sitemap cron done...');
