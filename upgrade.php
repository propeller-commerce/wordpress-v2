<?php

    if ( ! defined( 'ABSPATH' ) ) exit;

    use Propeller\PropellerHelper;

    // function load_propel_textdomain() {
    //     $plugin_rel_path = dirname(plugin_basename(__FILE__)) . DIRECTORY_SEPARATOR . 'languages' . DIRECTORY_SEPARATOR;
    //     $textdomain_loaded = load_plugin_textdomain('propeller-ecommerce-v2', false, $plugin_rel_path);
    // }

    // if (!defined( 'PROPELLER_PLUGIN_EXTEND_DIR' ))
    //     add_action('plugins_loaded', 'load_propel_textdomain');

    function set_propel_locale() {
        $locale = get_locale();
        // $locale = 'nl_NL';
        if (strpos($locale, '_')) 
            $locale = explode('_', $locale)[0];
        
        define('PROPELLER_LANG', strtoupper($locale));
    }

    function get_propel_languages() {
        $plugin_langs_path = plugin_dir_path(__FILE__) . DIRECTORY_SEPARATOR . 'languages' . DIRECTORY_SEPARATOR;
        
        if ( defined( 'PROPELLER_PLUGIN_EXTEND_DIR' ) && is_dir(PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . 'languages')) {
			$plugin_langs_path = PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . 'languages' . DIRECTORY_SEPARATOR;
        }

        $langs = get_available_languages($plugin_langs_path);

        $available_langs = [ PROPELLER_DEFAULT_LOCALE ];

        foreach ($langs as $mo) {
            $chunks = explode('-', $mo);

            if (!in_array($chunks[count($chunks) - 1], $available_langs))
                $available_langs[] = $chunks[count($chunks) - 1];
        }

        return $available_langs;
    }

    /**
     * The shop's home country: the icp_country behavior setting. 'NL' only as
     * the fallback when the setting is missing or empty.
     */
    function propel_get_home_country() {
        return defined('PROPELLER_ICP_COUNTRY') && !empty(PROPELLER_ICP_COUNTRY) ? PROPELLER_ICP_COUNTRY : 'NL';
    }

    /**
     * Whether a country qualifies for intra-community supply from this shop:
     * inside the EU, and not the home country.
     */
    function propel_is_foreign_eu_country($country) {
        if (empty($country))
            return false;

        // The EU list is keyed by uppercase ISO codes and array_key_exists is
        // case sensitive, so an unnormalised code would silently read as "not
        // in the EU".
        $country = strtoupper((string) $country);

        return array_key_exists($country, propel_get_countries('EUCountries.php'))
            && $country != strtoupper(propel_get_home_country());
    }

    /**
     * The ICS/ICP rule: intra-community supply applies only when the goods
     * leave the shop's home country and both the delivery and the invoice
     * address sit in another EU member state. Anything else is a domestic sale
     * or an export.
     *
     * Shared by the cart (ShoppingCartController::ics_icp) and the address book
     * (AddressController::derive_address_icp) so the two cannot drift apart.
     */
    function propel_derive_icp($delivery_country, $invoice_country) {
        return propel_is_foreign_eu_country($delivery_country)
            && propel_is_foreign_eu_country($invoice_country)
            ? 'Y'
            : 'N';
    }

    function propel_get_countries($file_name = 'Countries.php') {
        if ($file_name != 'Countries.php') {
            $countries_file = include(plugin_dir_path(__FILE__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . $file_name);

            if ( defined( 'PROPELLER_PLUGIN_EXTEND_DIR' ) && is_file(PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . $file_name)) {
                $countries_file = include(PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . $file_name);
            }

            // Ensure we return an array
            if (!is_array($countries_file)) {
                $countries_file = [];
            }

            return $countries_file;
        }

        $countries_file = include(plugin_dir_path(__FILE__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . $file_name);

        if ( defined( 'PROPELLER_PLUGIN_EXTEND_DIR' ) && is_file(PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . $file_name)) {
			$countries_file = include(PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . $file_name);
        }

        // Ensure we have an array
        if (!is_array($countries_file)) {
            $countries_file = [];
        }

        if (class_exists('Propeller\Includes\Controller\BaseController')) {
            $baseController = new \Propeller\Includes\Controller\BaseController();

            $countries = $baseController->get_countries();

            if (isset($countries->items) && is_array($countries->items) && count($countries->items) > 0) {
                // empty the countries array from the file
                $countries_file = [];

                foreach ($countries->items as $country) {
                    if ($country->hide)
                        continue;
                    
                    $countries_file[$country->value] = $country->description;
                }
            }
        }

        return $countries_file;
    }

    /**
     * Returns the list of country codes allowed in address-submitting forms,
     * or null when no restriction is configured.
     *
     * Filter `propeller_allowed_countries` receives (null, $context) and may
     * return an array of ISO codes (e.g. ['NL','BE','LU']) to enforce a
     * whitelist. Returning null/empty keeps the default "accept any country".
     *
     * @param string $context free-form identifier (e.g. 'cart_delivery',
     *                        'cart_invoice', 'address_create', 'address_update',
     *                        'register_invoice', 'register_delivery')
     * @return array|null
     */
    function propel_allowed_country_codes($context = '') {
        $allowed = apply_filters('propeller_allowed_countries', null, $context);

        if (is_array($allowed) && count($allowed) > 0)
            return array_values(array_map('strtoupper', $allowed));

        return null;
    }

    function propel_is_country_allowed($code, $context = '') {
        $allowed = propel_allowed_country_codes($context);

        if ($allowed === null)
            return true;

        return in_array(strtoupper((string) $code), $allowed, true);
    }

    /**
     * Returns the user-facing error message shown when a submitted country
     * fails the `propel_is_country_allowed` check. Filterable per-context.
     */
    function propel_country_not_allowed_message($context = '') {
        $default = in_array($context, ['cart_delivery', 'register_delivery'], true)
            ? __('The selected delivery country is not available.', 'propeller-ecommerce-v2')
            : __('The selected country is not available.', 'propeller-ecommerce-v2');

        return apply_filters('propeller_country_not_allowed_message', $default, $context);
    }

    add_filter('trp_disable_error_manager','__return_true');

    /**
     * Print a schema.org BreadcrumbList as JSON-LD.
     *
     * Emitted through wp_print_inline_script_tag() rather than a hand-written
     * <script> tag, which is the API the plugin directory expects for inline
     * script output that cannot be enqueued (JSON-LD is data, not executable JS).
     *
     * Pass raw values: wp_json_encode() does the escaping. Running esc_url() or
     * esc_attr() over them first would encode entities *into* the JSON string,
     * which is what produced malformed markup in the hand-written versions.
     *
     * @param array $crumbs List of ['url' => string, 'name' => string], in order.
     */
    function propel_print_breadcrumb_jsonld(array $crumbs) {
        $items = [];

        foreach (array_values($crumbs) as $i => $crumb) {
            if (empty($crumb['name']))
                continue;

            $items[] = [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'item'     => [
                    '@type' => 'Thing',
                    '@id'   => (string) ($crumb['url'] ?? ''),
                    'name'  => (string) $crumb['name'],
                ],
            ];
        }

        if (!$items)
            return;

        wp_print_inline_script_tag(
            wp_json_encode([
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => $items,
            ]),
            ['type' => 'application/ld+json']
        );
    }

    function propel_log($msg) {
        static $rotate_checked = false;

        $date = '[' . gmdate('Y-m-d H:i:s') . ']';

        // The log lives under wp_upload_dir() rather than in the plugin directory, and
        // nothing else creates that folder - error_log() will not create a missing
        // parent, and the @ swallows the failure, so without this every call is a
        // silent no-op. init_propel_log_file() returns immediately once the file
        // exists, so this costs one is_file() per log line.
        init_propel_log_file();

        // Once per request, not once per line: a shop failing its API calls logs
        // hundreds of times in a single request and the size cannot meaningfully
        // change in between. The daily cron rotates too, for sites that log rarely
        // but already hold a large file.
        if (!$rotate_checked) {
            $rotate_checked = true;

            propel_rotate_log();
        }

        @error_log($date . $msg . "\r\n", 3, PROPELLER_ERROR_LOG);
    }

    /**
     * Move the live log aside once it passes PROPELLER_LOG_MAX_SIZE.
     *
     * Nothing recreates the file here on purpose: init_propel_log_file() early
     * returns on is_file(), so the next propel_log() call writes a fresh one with
     * its header.
     *
     * @return string|null Path of the archive created, or null when nothing rotated.
     */
    function propel_rotate_log() {
        if (!defined('PROPELLER_ERROR_LOG') || !is_file(PROPELLER_ERROR_LOG))
            return null;

        // filesize() rather than WP_Filesystem::size(): this runs on every request
        // that logs, and initialising WP_Filesystem for a stat would be far more
        // expensive than the stat. Only the move below needs the abstraction.
        if ((int) @filesize(PROPELLER_ERROR_LOG) < PROPELLER_LOG_MAX_SIZE)
            return null;

        $filesys = PropellerHelper::wp_filesys();

        if (!$filesys)
            return null;

        // Timestamped, so two requests that both cross the threshold cannot collide
        // on the target. The loser's move() simply fails - its source is gone - and
        // a handful of lines land in the archive rather than the new file.
        $archive = preg_replace('/\.log$/', '', PROPELLER_ERROR_LOG) . '-' . gmdate('Ymd-His') . '.log';

        // move(), never get_contents()/put_contents(): the file is at least
        // PROPELLER_LOG_MAX_SIZE, and reading it into a PHP string to copy it would
        // exhaust memory on exactly the sites that need rotating most.
        if (!@$filesys->move(PROPELLER_ERROR_LOG, $archive, true))
            return null;

        return $archive;
    }

    /**
     * Gzip a rotated archive in place, replacing `<name>.log` with `<name>.log.gz`.
     *
     * Runs from cron rather than from the request that rotates, because an archive
     * is at least PROPELLER_LOG_MAX_SIZE and compressing it is the slow half.
     *
     * @return bool Whether a new .gz was written.
     */
    function propel_compress_log($archive) {
        if (!is_file($archive) || !function_exists('gzopen'))
            return false;

        $target = $archive . '.gz';

        if (is_file($target))
            return false;

        // phpcs:disable WordPress.WP.AlternativeFunctions -- WP_Filesystem has no
        // streaming API and no compression support. get_contents() would read an
        // entire 100MB archive into a PHP string, on exactly the sites least able
        // to spare the memory; this reads and writes a megabyte at a time.
        $in = @fopen($archive, 'rb');

        if (!$in)
            return false;

        $out = @gzopen($target, 'wb9');

        if (!$out) {
            fclose($in);

            return false;
        }

        $ok = true;

        while (!feof($in)) {
            $chunk = fread($in, MB_IN_BYTES);

            if ($chunk === false || gzwrite($out, $chunk) === false) {
                $ok = false;

                break;
            }
        }

        fclose($in);

        if (!gzclose($out))
            $ok = false;
        // phpcs:enable WordPress.WP.AlternativeFunctions

        // Only drop the source once the compressed copy is known good. A failed run
        // leaves the plain archive in place, to be retried tomorrow - losing the log
        // would be a worse outcome than leaving it uncompressed.
        if (!$ok) {
            @wp_delete_file($target);

            return false;
        }

        @wp_delete_file($archive);

        return true;
    }

    function init_propel_log_file() {
        if (!defined('PROPELLER_ERROR_LOG') || is_file(PROPELLER_ERROR_LOG))
            return;

        $log_dir = dirname(PROPELLER_ERROR_LOG);

        if (!is_dir($log_dir))
            wp_mkdir_p($log_dir);

        $filesys = PropellerHelper::wp_filesys();

        if (!$filesys)
            return;

        propel_protect_log_dir($log_dir, $filesys);

        // Sites created before the log name carried a random segment keep serving the
        // old, guessable path. Move it across once rather than abandoning it there.
        $legacy = $log_dir . DIRECTORY_SEPARATOR . 'propel-errors.log';

        if (is_file($legacy) && @$filesys->move($legacy, PROPELLER_ERROR_LOG, true))
            return;

        @$filesys->put_contents(PROPELLER_ERROR_LOG, "Error log\r\n");
    }

    /**
     * Keep the log directory out of the browser.
     *
     * The directory sits under wp_upload_dir() and is therefore served. .htaccess
     * covers Apache and LiteSpeed only - it is inert on nginx - so it is a second
     * line of defence behind the unguessable segment in the file name itself.
     */
    function propel_protect_log_dir($log_dir, $filesys) {
        $log_dir = trailingslashit(wp_normalize_path($log_dir));

        // Silence directory listing. No chmod here - the previous 0777 made a file
        // that can contain request payloads world-readable and world-writable.
        if (!is_file($log_dir . 'index.php'))
            @$filesys->put_contents($log_dir . 'index.php', "<?php\r\n// Silence is golden.\r\n");

        if (!is_file($log_dir . 'index.html'))
            @$filesys->put_contents($log_dir . 'index.html', '');

        if (!is_file($log_dir . '.htaccess')) {
            $rules = "# Apache 2.4+\r\n"
                . "<IfModule mod_authz_core.c>\r\n\tRequire all denied\r\n</IfModule>\r\n"
                . "# Apache 2.2\r\n"
                . "<IfModule !mod_authz_core.c>\r\n\tOrder deny,allow\r\n\tDeny from all\r\n</IfModule>\r\n";

            @$filesys->put_contents($log_dir . '.htaccess', $rules);
        }
    }

    /**
     * Every log file in the log directory, oldest name first, as normalised paths.
     *
     * glob() hands back the platform separator while PROPELLER_ERROR_LOG is built
     * with forward slashes, so a raw === against it silently fails on Windows -
     * which is how the live log got swept up as an archive once already.
     *
     * @param string $pattern Glob pattern relative to the log directory.
     */
    function propel_log_files($pattern) {
        if (!defined('PROPELLER_ERROR_LOG'))
            return [];

        $log_dir = trailingslashit(wp_normalize_path(dirname(PROPELLER_ERROR_LOG)));
        $found   = glob($log_dir . $pattern);

        if (!is_array($found))
            return [];

        $live = wp_normalize_path(PROPELLER_ERROR_LOG);
        $files = [];

        foreach ($found as $file) {
            $file = wp_normalize_path($file);

            // Never return the file that is still being appended to.
            if ($file !== $live)
                $files[] = $file;
        }

        return $files;
    }

    /**
     * Log retention in months, 0 meaning "keep everything".
     *
     * Reads the purge_logs behavior setting, falling back to the column default so
     * a call before register_behavior() cannot purge more aggressively than the
     * shop asked for.
     */
    function propel_log_retention_months() {
        $months = defined('PROPELLER_PURGE_LOGS') ? (int) PROPELLER_PURGE_LOGS : 3;

        return ($months >= 0 && $months <= 6) ? $months : 3;
    }
