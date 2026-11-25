<?php

namespace Propeller\Includes\Controller;

if (! defined('ABSPATH')) exit;

use Propeller\Frontend\PropellerAssets;
use stdClass;
use Exception;
use Propeller\Includes\Enum\PageType;
use Propeller\Includes\Enum\ProductClass;
use Propeller\Includes\Extra\Ga\PropellerGa4;
use Propeller\Propeller;
use Propeller\PropellerApi;
use Propeller\PropellerUtils;

class BaseController extends PropellerApi
{
    protected $model;

    public $default_assets_url;
    public $default_assets_dir;
    public $default_templates_dir;
    public $default_partials_dir;
    public $default_emails_dir;
    public $default_errors_dir;

    public $assets_url;
    public $assets_dir;
    public $templates_dir;
    public $partials_dir;
    public $emails_dir;
    public $errorss_dir;

    public $theme_assets_url;
    public $theme_assets_dir;
    public $theme_templates_dir;
    public $theme_partials_dir;
    public $theme_emails_dir;
    public $theme_errors_dir;

    public $pagename;

    protected $assets;

    const TEXT_FILTERS_KEY = 'textFilters';
    const RANGE_FILTERS_KEY = 'rangeFilters';

    protected $array_filters = ['textFilters', 'rangeFilters'];

    protected $trp_available = false;

    public $analytics = null;

    public function __construct()
    {
        parent::__construct();

        $this->assets = new PropellerAssets();

        $this->register_directories();

        $this->is_trp_available();

        if (defined('PROPELLER_USE_GA4') && PROPELLER_USE_GA4 && defined('PROPELLER_GA4_TRACKING') && PROPELLER_GA4_TRACKING) {
            $this->analytics = PropellerGa4::instance();
        }
    }

    private function register_directories()
    {
        $ds = DIRECTORY_SEPARATOR;

        // initial template/assets paths
        $this->assets_url = PROPELLER_ASSETS_URL;
        $this->assets_dir = PROPELLER_ASSETS_DIR;
        $this->templates_dir = PROPELLER_TEMPLATES_DIR;
        $this->partials_dir = PROPELLER_PARTIALS_DIR;
        $this->emails_dir = PROPELLER_EMAILS_DIR;
        $this->errorss_dir = PROPELLER_ERROR_DIR;

        // default template/assets paths
        $this->default_assets_url = PROPELLER_ASSETS_URL;
        $this->default_assets_dir = PROPELLER_ASSETS_DIR;
        $this->default_templates_dir = PROPELLER_TEMPLATES_DIR;
        $this->default_partials_dir = PROPELLER_PARTIALS_DIR;
        $this->default_emails_dir = PROPELLER_EMAILS_DIR;
        $this->default_errors_dir = PROPELLER_ERROR_DIR;

        // theme template/assets paths
        $this->theme_assets_url = get_theme_file_uri() . '/propeller/assets';
        $this->theme_assets_dir = get_theme_file_path() . $ds . 'propeller' . $ds . 'assets';
        $this->theme_templates_dir = get_theme_file_path() . $ds . 'propeller' . $ds . 'templates';
        $this->theme_partials_dir = get_theme_file_path() . $ds . 'propeller' . $ds . 'partials';
        $this->theme_emails_dir = get_theme_file_path() . $ds . 'propeller' . $ds . 'email';
        $this->theme_errors_dir = get_theme_file_path() . $ds . 'propeller' . $ds . 'error';

        if (defined('PROPELLER_PLUGIN_EXTEND_DIR') && defined('PROPELLER_PLUGIN_EXTEND_URL')) {

            $extends_dir = PROPELLER_PLUGIN_EXTEND_DIR;
            $extends_url = PROPELLER_PLUGIN_EXTEND_URL;

            if (is_dir($extends_dir . $ds . 'public' . $ds . 'assets')) {
                $this->assets_url = $extends_url . '/public/assets';
                $this->assets_dir = $extends_dir . $ds . 'public' . $ds . 'assets';
            }

            if (is_dir($extends_dir . $ds . 'public' . $ds . 'templates')) {
                $this->templates_dir = $extends_dir . $ds . 'public' . $ds . 'templates';
            }

            if (is_dir($extends_dir . $ds . 'public' . $ds . 'partials')) {
                $this->partials_dir = $extends_dir . $ds . 'public' . $ds . 'partials';
            }

            if (is_dir($extends_dir . $ds . 'public' . $ds . 'email')) {
                $this->emails_dir = $extends_dir . $ds . 'public' . $ds . 'email';
            }

            if (is_dir($extends_dir . $ds . 'public' . $ds . 'error')) {
                $this->errorss_dir = $extends_dir . $ds . 'public' . $ds . 'error';
            }
        }
    }

    public function get_no_image()
    {
        $ds = DIRECTORY_SEPARATOR;

        if (file_exists($this->theme_assets_dir . $ds . "img" . $ds . "no-image-card.webp"))
            return $this->theme_assets_url . "/img/no-image-card.webp";
        else if ($this->assets_dir != $this->default_assets_dir && file_exists($this->assets_dir . $ds . "img" . $ds . "no-image-card.webp"))
            return $this->assets_url . "/img/no-image-card.webp";
        else
            return $this->default_assets_url . "/img/no-image-card.webp";
    }

    /**
     * Renders the Mandatory European Legal Guarantee notice.
     *
     * Shared by the product detail page and the checkout summary, so it lives
     * here rather than on either controller. Gated on the behavior setting;
     * renders nothing when the setting is off.
     */
    public function legal_guarantee()
    {
        if (!defined('PROPELLER_SHOW_LEGAL_GUARANTEE') || !PROPELLER_SHOW_LEGAL_GUARANTEE)
            return;

        require $this->load_template('partials', '/product/propeller-product-legal-guarantee.php');
    }

    public function load_template($path, $template)
    {
        $dir = $this->templates_dir;
        $default_dir = $this->default_templates_dir;
        $theme_dir = $this->theme_templates_dir;

        switch ($path) {
            case 'emails':
                $theme_dir = $this->theme_emails_dir;
                $default_dir = $this->default_emails_dir;
                $dir = $this->emails_dir;
                break;
            case 'partials':
                $theme_dir = $this->theme_partials_dir;
                $default_dir = $this->default_partials_dir;
                $dir = $this->partials_dir;
                break;
            case 'templates':
                $theme_dir = $this->theme_templates_dir;
                $default_dir = $this->default_templates_dir;
                $dir = $this->templates_dir;
                break;
            case 'error':
                $theme_dir = $this->theme_errors_dir;
                $default_dir = $this->default_errors_dir;
                $dir = $this->errorss_dir;
                break;
            case 'assets':
                $theme_dir = $this->theme_assets_dir;
                $default_dir = $this->default_assets_dir;
                $dir = $this->assets_dir;
                break;
        }

        if (file_exists($theme_dir . $template))
            return $theme_dir . $template;
        else if (file_exists($dir . $template))
            return $dir . $template;
        else
            return $default_dir . $template;
    }

    /**
     * Returns the assets instance
     * @return PropellerAssets
     */
    public function assets()
    {
        return $this->assets;
    }

    public function load_model($model)
    {
        $default_ref = "Propeller\Includes\Model\\" . ucfirst($model) . 'Model';
        $custom_ref = "Propeller\Custom\Includes\Model\\" . ucfirst($model) . 'Model';

        return class_exists($custom_ref, true) ? new $custom_ref() : new $default_ref();
    }

    public function buildUrl($realm_slug, $slug, $id = null)
    {
        if (empty($slug))
            return home_url($realm_slug . '/');
        else {
            if (!defined('PROPELLER_ID_IN_URL'))
                Propeller::register_behavior();

            if ($id && PROPELLER_ID_IN_URL)
                return home_url($realm_slug . '/' . $id . '/' . $slug . '/');
            else
                return home_url($realm_slug . '/' . $slug . '/');
        }
    }

    public function get_salutation($obj)
    {
        if (!isset($obj->gender))
            return '';

        if ($obj->gender === 'M')
            return __('Mr.', 'propeller-ecommerce-v2');
        else if ($obj->gender === 'F')
            return __('Mrs.', 'propeller-ecommerce-v2');
        else
            return '';
    }

    // Cookies

    /**
     * Cookie attributes shared by set_cookie() and remove_cookie(). Pass $httponly
     * false for a cookie JavaScript also writes - the browser rejects a script write
     * to an HttpOnly cookie. Secure follows is_ssl(), so a plain HTTP dev site keeps
     * working.
     */
    private function cookie_options($expiration, $httponly = true)
    {
        return [
            'expires'  => $expiration,
            'path'     => '/',
            'domain'   => sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'] ?? '')),
            'secure'   => is_ssl(),
            'httponly' => (bool) $httponly,
            'samesite' => 'Lax',
        ];
    }

    public function set_cookie($name, $value, $expiration = PROPELLER_COOKIE_EXPIRATION, $httponly = true)
    {
        $res = @setcookie($name, $value, $this->cookie_options($expiration, $httponly));
    }

    public function has_cookie($name)
    {
        return isset($_COOKIE[$name]);
    }

    public function get_cookie($name)
    {
        if (isset($_COOKIE[$name]))
            return sanitize_text_field(urldecode(wp_unslash($_COOKIE[$name])));

        return null;
    }

    public function remove_cookie($name)
    {
        // Same attributes as when it was set: a browser matches the cookie to delete
        // on name, path and domain, and mismatched flags leave the original in place.
        if (isset($_COOKIE[$name]))
            @setcookie($name, '', $this->cookie_options(time() - 3600));
    }

    public function ga4_event($data_type)
    {
        if ($this->analytics) {
            require $this->load_template('partials', '/other/propeller-ga4-fire-event.php');
            // return $this->analytics->toJson($data_type);
        }
    }

    public function ga4_data($data_type)
    {
        if ($this->analytics) {
            require $this->load_template('partials', '/other/propeller-ga4-print-data.php');
            // return $this->analytics->toJson($data_type);
        }
    }

    public function firebase_auth_scripts($config, $path)
    {
        $js = 'window.propellerFirebaseConfig = ' . wp_json_encode($config) . ';';
        wp_add_inline_script('propeller-firebase-auth', $js, 'before');
    }

    public function gtm_noscript($gtm_key)
    {
        require $this->load_template('partials', '/other/propeller-gtm-noscript.php');
    }

    public function gtm_init($ga4_key)
    {
        require $this->load_template('partials', '/other/propeller-gtm-init.php');
    }

    // Search params builder
    public function build_search_arguments($args)
    {
        // error_reporting() removed: it silenced warnings and notices for the rest of
        // the request - WordPress core and every other plugin included - and hid the
        // undefined-index bugs this filter parsing is prone to.

        $params = [];

        foreach ($args as $key => $value) {
            try {
                if (empty($value))
                    continue;

                switch ($key) {
                    case "term":    // String
                    case "path":
                        $params[$key] = is_array($value) ? $value[0] : $value;

                        break;
                    case "skus":     //[String!]
                    case "manufacturers":
                        $params[$key] = $value;

                        break;
                    case "supplierCodes":
                    case "suppliers":
                    case "manufacturerCodes":
                    case "EANCodes":
                        $params[$key] = $value;

                        break;
                    case "clusterIds":      //[Int!]
                    case "productIds":
                    case "ids":
                        // convert all strings to integers
                        foreach ($args[$key] as $index => $val)
                            $params[$key][$index] = (int) $val;

                        break;

                    case "class":   //ProductClass: PRODUCT/CLUSTER
                        // Convert to uppercase as GraphQL expects enum values PRODUCT or CLUSTER
                        $params[$key] = $value;

                        break;

                    case "language":    //String = "NL" = "NL"
                        $params[$key] = $value;

                        break;
                    case "page":     //Int = 1 = 1
                    case "ppage":    //Int = 1 = 1
                        if (is_numeric($value))
                            $params['page'] = (int) $value;

                        break;
                    case "userId":
                    case "offset":  //Int = 12 = 12
                        if (is_numeric($value))
                            $params[$key] = (int) $value;

                        break;

                    case "textFilters":     //[TextFilterInput!]
                        if (sizeof($value))
                            $params[$key] = $value;

                        break;

                    case "rangeFilters": // [RangeFilterInput!]
                        if (sizeof($value))
                            $params[$key] = $value;

                        break;

                    case "price":   // PriceFilterInput
                        if (sizeof($value)) {
                            $params['price'] = [
                                'from' => $value['from'] == '0' || empty($value['from']) ? 0 : (float) $value['from'],
                                'to' => (float) $value['to']
                            ];
                        }
                        // $params[$key] = $value;

                        break;

                    case "inventory":   // ProductSearchInventoryFilterInput
                        if (sizeof($value))
                            $params[$key] = $value;

                        break;

                    case "statuses":  // [ProductStatus!] = [ "A" ] = [A]
                        $params[$key] = $value;

                        break;

                    case "hidden":  // Boolean
                        $params[$key] = (bool) $value;

                        break;

                    case "sortInputs":    // [SortInput!]
                    case "sort":    // [SortInput!]
                        if ($key == "sort")
                            $key = "sortInputs";

                        if (is_array($value) && sizeof($value))
                            $params[$key] = $value;
                        else {
                            if ($value == 'default')
                                $value = PROPELLER_DEFAULT_SORT_FIELD . ',' . PROPELLER_SECONDARY_SORT_FIELD . ',' . PROPELLER_DEFAULT_SORT_DIRECTION;

                            $values = explode(',', $value);

                            if (count($values) == 2 && isset($values[0]) && isset($values[1])) {
                                $params[$key] = [
                                    'field' => $values[0],
                                    'order' => $values[1]
                                ];
                            } else if (count($values) == 3 && isset($values[0]) && isset($values[1]) && isset($values[2])) {
                                $params[$key] = [
                                    [
                                        'field' => $values[0],
                                        'order' => $values[2]
                                    ],
                                    [
                                        'field' => $values[1],
                                        'order' => $values[2]
                                    ]
                                ];
                            }
                        }

                        break;

                    case "searchFields":    //[SearchFieldsInput!]
                        // searchFields should be passed as an array structure
                        $params[$key] = $value;

                        break;
                    default:
                        break;
                }
            } catch (Exception $e) {
            }
        }

        // return $this->build_params_array($params);
        return $params;
    }

    public function process_filters($applied_filters)
    {
        // error_reporting() removed: it silenced warnings and notices for the rest of
        // the request - WordPress core and every other plugin included - and hid the
        // undefined-index bugs this filter parsing is prone to.

        $filters = [];

        foreach ($applied_filters as $key => $value) {
            try {
                $filter = [];

                if (is_array($value)) {

                    // Stock filter: stock[min]=N -> inventory totalQuantity >= N.
                    // greaterThan is inclusive; clamp to 1 so the filter can never mean "all".
                    if ($key == 'stock' && isset($value['min'])) {
                        $min = (int) $value['min'];

                        if ($min < 1)
                            $min = 1;

                        $filters['inventory'] = [
                            'totalQuantity' => [ 'greaterThan' => $min ]
                        ];

                        continue;
                    }

                    if (isset($value['from']) && isset($value['to'])) {
                        if ($key == 'price') {
                            $filters['price'] = [
                                'from' => $value['from'] == '0' || empty($value['from']) ? 0 : (float) $value['from'],
                                'to' => (float) $value['to']
                            ];
                        } else {
                            $filter['name'] = $key;
                            $filter['from'] = $value['from'] == '0' || empty($value['from']) ? 0 : (float) $value['from'];
                            $filter['to'] = (float) $value['to'];
                            $filter['exclude'] = false;
                            if (isset($value['type']) && !empty($value['type'])) {
                                $filter['type'] = is_array($value['type']) ? $value['type'][0] : $value['type'];
                            }

                            $filters['rangeFilters'][] = $filter;
                        }
                    } else {
                        if (!isset($value[sizeof($value) - 1]['type']))
                            continue;

                        $type = '';

                        $type = $value[sizeof($value) - 1]['type'];

                        $vals = [];

                        foreach ($value as $v) {
                            if (!isset($v['type'])) {
                                if (str_contains(strval($v), "\'"))
                                    $v = wp_unslash(strval($v));

                                $vals[] = strval(rawurldecode($v));
                            }
                        }

                        $filter['name'] = $key;
                        $filter['values'] = $vals;
                        $filter['exclude'] = false;
                        $filter['type'] = is_array($type) ? $type[0] : $type;

                        $filters['textFilters'][] = $filter;
                    }
                }
            } catch (Exception $e) {
            }
        }

        return $filters;
    }

    protected function get_selected_filters($all_filters)
    {
        $selected_filters = [];

        foreach ($all_filters as $filter) {
            $is_range = isset($filter->attributeDescription->name)
                && isset($_REQUEST[$filter->attributeDescription->name])
                && is_array($_REQUEST[$filter->attributeDescription->name])
                && isset($_REQUEST[$filter->attributeDescription->name]['from'])
                && isset($_REQUEST[$filter->attributeDescription->name]['to']);

            if ($is_range) {
                $applied = $_REQUEST[$filter->attributeDescription->name];

                $sel_filter = new stdClass();
                $sel_filter->filter = $filter;
                $sel_filter->values = new stdClass();
                $sel_filter->values->from = $applied['from'];
                $sel_filter->values->to = $applied['to'];
                $sel_filter->subtype = 'range';

                $selected_filters[] = $sel_filter;
            } else if (isset($filter->attributeDescription->name) && isset($_REQUEST[$filter->attributeDescription->name])) {
                $filter_vals = [];

                foreach ($_REQUEST[$filter->attributeDescription->name] as $selected_filter) {
                    if (!is_array($selected_filter))
                        $filter_vals[] = wp_unslash(rawurldecode($selected_filter));
                    else
                        $filter_vals[] = wp_unslash(rawurldecode($selected_filter[0] ?? ''));
                }

                $available_vals = $filter->textFilters;

                foreach ($available_vals as $val_obj) {
                    // Skip empty values
                    if (empty($val_obj->value)) {
                        continue;
                    }

                    if (in_array(wp_unslash($val_obj->value), $filter_vals)) {
                        $sel_filter = new stdClass();
                        $sel_filter->filter = $filter;
                        $sel_filter->value = $val_obj->value;

                        $selected_filters[] = $sel_filter;
                    }
                }
            } else if (isset($_REQUEST['price']) && $filter->type == 'price') {
                $sel_filter = new stdClass();
                $sel_filter->filter = $filter;
                $sel_filter->values = new stdClass();

                $sel_filter->values->from = $_REQUEST['price']['from'];
                $sel_filter->values->to = $_REQUEST['price']['to'];

                $selected_filters[] = $sel_filter;
            } else if (isset($_REQUEST['stock']['min']) && $filter->type == 'stock') {
                $sel_filter = new stdClass();
                $sel_filter->filter = $filter;
                $sel_filter->values = new stdClass();
                $sel_filter->values->min = max(1, (int) $_REQUEST['stock']['min']);

                $selected_filters[] = $sel_filter;
            }
        }

        return $selected_filters;
    }

    private function is_trp_available()
    {
        include_once(ABSPATH . 'wp-admin/includes/plugin.php');

        $this->trp_available = is_plugin_active('translatepress-multilingual/index.php') && class_exists('TRP_Translate_Press');
    }

    public function get_languages()
    {
        $this->is_trp_available();

        if ($this->trp_available)
            return $this->get_trp_languages();

        return get_propel_languages();
    }

    public function get_default_lang()
    {
        $this->is_trp_available();

        if ($this->trp_available) {
            $trp_options = get_option('trp_settings');

            return $trp_options['default-language'];
        }

        return PROPELLER_DEFAULT_LOCALE;
    }

    public function get_trp_languages()
    {
        $this->is_trp_available();

        if ($this->trp_available) {
            $trp_options = get_option('trp_settings');

            return $trp_options['translation-languages'];
        } else {
            return get_propel_languages();
        }
    }

    public function get_slugs()
    {
        $this->is_trp_available();

        if ($this->trp_available) {
            $trp_options = get_option('trp_settings');

            return $trp_options['url-slugs'];
        }

        return [];
    }

    public function clear_menu()
    {
        global $table_prefix, $wpdb;

        try {
            $wpdb->query($wpdb->prepare("DELETE FROM %i  
                                         WHERE option_name LIKE %s  
                                            OR option_name LIKE %s", $table_prefix . "options", '_transient_propeller%', '_transient_timeout_propeller%'));

            do_action('propel_cache_destroyed');

            $message = __('Caches cleared', 'propeller-ecommerce-v2');
        } catch (Exception $ex) {
            $success = false;
            $message = $ex->getMessage();
        }
    }

    public function get_locale()
    {
        $locale = PROPELLER_DEFAULT_LOCALE;
        $language = PROPELLER_LANG;

        $this->is_trp_available();

        if ($this->trp_available) {
            $trp_options = get_option('trp_settings');

            $found = array_filter($trp_options['url-slugs'], function ($item) use ($language) {
                return strtolower($item) == strtolower($language);
            });

            if ($found)
                $locale = key($found);
        }

        return $locale;
    }

    public function build_breadcrumbs($object)
    {
        $breadcrumb_paths = [];

        $index = 0;

        // categoryPath follows the default category, which may belong to another
        // catalog. Use it only when it is this catalog's trail.
        if (!$this->category_path_in_catalog($object)) {
            $catalog_path = $this->resolve_catalog_category_path($object);

            if (count($catalog_path))
                $object->categoryPath = $catalog_path;
        }

        if (isset($object->categoryPath)) {
            foreach ($object->categoryPath as $path) {
                if ($index > 0) {
                    if (isset($path->slug) && count($path->slug)) {
                        $breadcrumb_paths[] = [
                            $this->buildUrl(PageController::get_slug(PageType::CATEGORY_PAGE), $path->slug[0]->value, $path->urlId),
                            $path->name[0]->value
                        ];
                    }
                }

                $index++;
            }
        }

        if (isset($object->class)) {
            $breadcrumb_paths[] = [
                $this->buildUrl(PageController::get_slug($object->class == ProductClass::Product ? PageType::PRODUCT_PAGE : PageType::CLUSTER_PAGE), $object->slug[0]->value, $object->urlId),
                $object->name[0]->value
            ];
        } else {
            $breadcrumb_paths[] = [
                $this->buildUrl(PageController::get_slug(PageType::CATEGORY_PAGE), $object->slug[0]->value, $object->urlId),
                $object->name[0]->value
            ];
        }

        return $breadcrumb_paths;
    }

    public function get_countries()
    {
        if (false === ($result = CacheController::get('propeller_SYSTEM_ADDRESS_COUNTRIES'))) {
            $valsets = new ValuesetController();

            $result = $valsets->get_valueset(['names' => ['SYSTEM_ADDRESS_COUNTRIES']]);

            CacheController::set('propeller_SYSTEM_ADDRESS_COUNTRIES', $result, WEEK_IN_SECONDS);
        }

        return is_object($result) ? $result : null;
    }


    /**
     * Check the front-end request
     *
     * @param $nonce_data_key
     * @param string $nonce_action_key
     *
     * @return false|int
     */
    protected function validate_form_request($nonce_data_key, $nonce_action_key = PROPELLER_NONCE_KEY_FRONTEND)
    {
        $nonce = isset($_REQUEST[$nonce_data_key]) ? sanitize_text_field($_REQUEST[$nonce_data_key]) : false;

        if (false === $nonce) {
            return false;
        }

        return wp_verify_nonce($nonce, $nonce_action_key);
    }

    /**
     * Validates the ajax request
     * @param string $nonce_data_key
     * @param string $nonce_action_key
     *
     * @return bool
     */
    protected function validate_ajax_request($nonce_data_key, $nonce_action_key = PROPELLER_NONCE_KEY_FRONTEND)
    {
        return (bool) check_ajax_referer($nonce_action_key, $nonce_data_key, false);
    }

    /**
     * Check if request is post
     * @return bool
     */
    protected function is_post_request()
    {
        return isset($_SERVER['REQUEST_METHOD']) && sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) === 'POST';
    }

    /**
     * Sanitize frontend input
     *
     * @param $data
     *
     * @return array
     */
    public function sanitize($data)
    {
        return PropellerUtils::sanitize($data);
    }

    public function is_in_catalog_scope($data, $is_category = false)
    {
        if (!is_object($data) || !defined('PROPELLER_BASE_CATALOG') || !PROPELLER_BASE_CATALOG)
            return true;

        $root = (int) PROPELLER_BASE_CATALOG;

        if ($is_category && isset($data->categoryId) && (int) $data->categoryId === $root)
            return true;

        if (isset($data->categoryPath) && is_array($data->categoryPath)) {
            foreach ($data->categoryPath as $node) {
                if (isset($node->categoryId) && (int) $node->categoryId === $root)
                    return true;
            }
        }

        // categoryPath covers the default category only; categoryRelations carries
        // every category the product is linked to, in any catalog.
        $has_unreadable_relation = false;

        if (isset($data->categoryRelations) && is_array($data->categoryRelations)) {
            foreach ($data->categoryRelations as $relation) {
                // The API returns a null category for one this key may not read,
                // a hidden category typically. Its root is then unknown.
                if (!isset($relation->category) || !is_object($relation->category)) {
                    if (isset($relation->categoryId))
                        $has_unreadable_relation = true;

                    continue;
                }

                $category = $relation->category;

                if (isset($category->rootCategoryId) && (int) $category->rootCategoryId === $root)
                    return true;

                // The root can be the linked category itself.
                if (isset($category->categoryId) && (int) $category->categoryId === $root)
                    return true;

                if (isset($category->categoryPath) && is_array($category->categoryPath)) {
                    foreach ($category->categoryPath as $node) {
                        if (isset($node->categoryId) && (int) $node->categoryId === $root)
                            return true;
                    }
                }
            }
        }

        // No relation placed the record here, but an unreadable one still might:
        // the query is tenant-scoped, so treat unknown as in scope.
        return $has_unreadable_relation;
    }

    /**
     * Whether categoryPath is the trail for THIS catalog.
     *
     * categoryPath is the default category's ancestor chain, and the default category
     * may sit in another catalog - so a populated path is not necessarily this
     * channel's. Returns false when it is empty or rooted elsewhere, and the caller
     * then resolves the path from categoryRelations instead.
     */
    public function category_path_in_catalog($data)
    {
        if (!is_object($data) || empty($data->categoryPath) || !is_array($data->categoryPath))
            return false;

        if (!defined('PROPELLER_BASE_CATALOG') || !PROPELLER_BASE_CATALOG)
            return true;

        $root = (int) PROPELLER_BASE_CATALOG;

        foreach ($data->categoryPath as $node) {
            if (isset($node->categoryId) && (int) $node->categoryId === $root)
                return true;
        }

        return false;
    }

    /**
     * The ancestor chain for a product's breadcrumb within this catalog, taken from
     * the categoryRelations entry rooted here (preferring the default relation).
     *
     * For when categoryPath is unusable - empty, or rooted in another catalog.
     * Includes the linked category itself, matching categoryPath's shape; an empty
     * array means there is nothing better to offer.
     */
    public function resolve_catalog_category_path($data)
    {
        if (!is_object($data) || !isset($data->categoryRelations) || !is_array($data->categoryRelations))
            return [];

        if (!defined('PROPELLER_BASE_CATALOG') || !PROPELLER_BASE_CATALOG)
            return [];

        $root = (int) PROPELLER_BASE_CATALOG;
        $match = null;

        foreach ($data->categoryRelations as $relation) {
            if (!isset($relation->category) || !is_object($relation->category))
                continue;

            $category = $relation->category;
            $in_scope = (isset($category->rootCategoryId) && (int) $category->rootCategoryId === $root)
                || (isset($category->categoryId) && (int) $category->categoryId === $root);

            if (!$in_scope && isset($category->categoryPath) && is_array($category->categoryPath)) {
                foreach ($category->categoryPath as $node) {
                    if (isset($node->categoryId) && (int) $node->categoryId === $root) {
                        $in_scope = true;
                        break;
                    }
                }
            }

            if (!$in_scope)
                continue;

            // Reachable, but not something to advertise in a trail.
            if (isset($category->hidden) && $category->hidden === 'Y')
                continue;

            if ($match === null)
                $match = $relation;

            if (isset($relation->isDefault) && $relation->isDefault) {
                $match = $relation;
                break;
            }
        }

        if ($match === null)
            return [];

        $category = $match->category;
        $path = isset($category->categoryPath) && is_array($category->categoryPath)
            ? $category->categoryPath
            : [];

        // Append the linked category, so the shape matches a category page's.
        $last = count($path) ? end($path) : null;
        $already_listed = isset($last->categoryId) && isset($category->categoryId)
            && (int) $last->categoryId === (int) $category->categoryId;

        if (!$already_listed)
            $path[] = $category;

        return $path;
    }
}
