<?php

namespace Propeller\Includes\Controller;

if ( ! defined( 'ABSPATH' ) ) exit;

use stdClass;

class ValuesetController extends BaseController {
    const VALUESET_HIDE_EXTRA = 'HIDE';

    protected $model;

    public function __construct() {
        parent::__construct();

        $this->model = $this->load_model('valueset');
    }

    public function get_valuesets($args) {
        $type = "valuesets";

        $gql = $this->model->get_valuesets($args);

        return $this->query($gql, $type);
    }

    public function get_valueset($args) {
        $type = "valuesets";

        $gql = $this->model->get_valuesets($args);

        $response = $this->query($gql, $type);

        if (is_object($response) && $response->itemsFound > 0)
            return $this->parse_valueset($response->items[0]);

        // return null;
        return $response;
    }

    private function parse_valueset($result) {
        $valueset = new stdClass();

        if (!defined('PROPELLER_LANG'))
            set_propel_locale();

        $valueset->description = $this->resolve_description($result->descriptions);

        $valueset->items = [];

        foreach ($result->valuesetItems->items as $v_item) {
            // if ($v_item->extra == self::VALUESET_HIDE_EXTRA)
            //     continue;

            $valset_item = new stdClass();

            $valset_item->value = $v_item->value;
            $valset_item->hide = $v_item->extra == self::VALUESET_HIDE_EXTRA;

            $valset_item->description = $this->resolve_description($v_item->descriptions);

            $valueset->items[] = $valset_item;
        }

        return $valueset;
    }

    /**
     * Resolve a multi-language description: the site language, then
     * PROPELLER_FALLBACK_LANG, then whatever the API did send.
     *
     * This used to fall back to PROPELLER_ICP_COUNTRY - a country code standing
     * in for a language code - behind an inverted test that discarded the
     * correct match whenever one was found. Where the site language and the
     * home country happened to agree ('NL' and 'NL') the two cancelled out;
     * anywhere else array_filter() returned nothing, current() returned false,
     * and every description resolved to null. That is what left
     * propel_get_countries() handing back 249 country codes with blank names.
     */
    private function resolve_description($descriptions) {
        if (!is_array($descriptions) || !count($descriptions))
            return '';

        if (!defined('PROPELLER_LANG'))
            set_propel_locale();

        foreach ([PROPELLER_LANG, PROPELLER_FALLBACK_LANG] as $lang) {
            $found = array_filter($descriptions, function($d) use ($lang) {
                return isset($d->language) && strtolower($d->language) == strtolower($lang) && !empty($d->value);
            });

            if (count($found))
                return current($found)->value;
        }

        // Neither language is present, but the API sent something - use it
        // rather than rendering a blank label.
        $any = array_filter($descriptions, function($d) { return !empty($d->value); });

        return count($any) ? current($any)->value : '';
    }
}