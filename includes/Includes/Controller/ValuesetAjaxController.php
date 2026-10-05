<?php

namespace Propeller\Includes\Controller;

if ( ! defined( 'ABSPATH' ) ) exit;

class ValuesetAjaxController extends BaseController {

    protected $model;

    public function __construct() {
        parent::__construct();

        $this->model = $this->load_model('valueset');
    }

    /**
     * AJAX: return a { code => localized description } map for one valueset.
     * Params: valueset_id (int, required), lang (string, optional).
     */
    public function do_enum_valueset() {
        $valueset_id = isset($_REQUEST['valueset_id']) ? (int) $_REQUEST['valueset_id'] : 0;

        if ($valueset_id <= 0) {
            wp_send_json_error('invalid valueset_id');
        }

        if (!defined('PROPELLER_LANG'))
            set_propel_locale();

        $lang = isset($_REQUEST['lang']) && $_REQUEST['lang'] !== ''
            ? sanitize_text_field(wp_unslash($_REQUEST['lang']))
            : PROPELLER_LANG;

        // Must start "propeller" to match the admin cache purge, which deletes
        // option_name LIKE '_transient_propeller%'. Under the old 'propel_'
        // prefix this transient was never cleared and survived until its 12h TTL.
        $cache_key = 'propeller_enum_valueset_' . $valueset_id . '_' . $lang;

        if (CacheController::has($cache_key)) {
            wp_send_json_success(['map' => CacheController::get($cache_key)]);
        }

        $map = $this->build_map($valueset_id, $lang);

        // Cache even an empty map to avoid re-hitting the API for valuesets
        // with no items; TTL is short enough (24h) and data is non-sensitive.
        CacheController::set($cache_key, $map);

        wp_send_json_success(['map' => $map]);
    }

    /**
     * Fetch the valueset and build a code => description map using the
     * current language, falling back to any other language only when the
     * current one is absent for a given item.
     */
    private function build_map($valueset_id, $lang) {
        $map = [];

        $gql = $this->model->get_valuesets(['ids' => [$valueset_id]]);

        $response = $this->query($gql, 'valuesets');

        if (!is_object($response) || empty($response->items) || !is_array($response->items))
            return $map;

        $valueset = $response->items[0];

        if (empty($valueset->valuesetItems->items) || !is_array($valueset->valuesetItems->items))
            return $map;

        foreach ($valueset->valuesetItems->items as $item) {
            if (!isset($item->value) || $item->value === '')
                continue;

            $code = (string) $item->value;

            $descriptions = isset($item->descriptions) && is_array($item->descriptions)
                ? $item->descriptions
                : [];

            $label = $this->pick_description($descriptions, $lang);

            // Only add an entry when we actually resolved a description;
            // missing entries let the frontend keep the raw code.
            if ($label !== null && $label !== '')
                $map[$code] = $label;
        }

        return $map;
    }

    /**
     * Correct language selection: prefer the requested language; only fall
     * back to the first available description when the requested one is absent.
     */
    private function pick_description($descriptions, $lang) {
        $exact = array_filter($descriptions, function ($d) use ($lang) {
            return isset($d->language) && $d->language === $lang && isset($d->value) && $d->value !== '';
        });

        if (count($exact))
            return current($exact)->value;

        foreach ($descriptions as $d) {
            if (isset($d->value) && $d->value !== '')
                return $d->value;
        }

        return null;
    }
}
