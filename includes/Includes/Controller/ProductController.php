<?php

namespace Propeller\Includes\Controller;

if (! defined('ABSPATH')) exit;

use Propeller\Includes\Enum\MediaImagesType;
use Propeller\Includes\Enum\MediaType;
use Propeller\Includes\Enum\PageType;
use Propeller\Includes\Enum\ProductClass;
use Propeller\Includes\Object\Cluster;
use Propeller\Includes\Object\FilterArray;
use Propeller\Includes\Object\Product;
use Propeller\Includes\Query\Media;
use Propeller\PropellerHelper;
use Propeller\PropellerUtils;
use stdClass;
use TRP_Translate_Press;

class ProductController extends BaseController
{
    protected $type = 'product';
    static $product_slug;
    public $product;
    public $attributes = [];

    public $offset_arr = [12, 24, 48];
    public $sort_arr = [];

    public $sort_order = [];

    protected $model;
    public $pagename;
    public $slug;
    public mixed $data;
    public mixed $products;
    public mixed $filters;
    public mixed $search_categories;

    public array $shortcode_atts = [
        "type" => '',                           // custom predefined values, like "recently_viewed", etc
        "manufacturers" => '',                   // [String!]
        "supplier" => '',                       // [String!]
        "brand" => '',                          // [String!]
        "categoryId" => 0,                      // Int
        "class" => '',                          // ProductClass: product/cluster
        "tag" => '',                            // [String!]
        "page" => 1,                            // Int = 1 = 1
        "offset" => 12,                         // Int = 12 = 12
        "languagege" => '',
        "attribute" => '',                      // [TextFilterInput!]
        "statuses" => "A,P,T,S",                // [ProductStatus!] = [ "A" ] = [A]
        "hidden" => false,                      // Boolean
        "sort" => '',                           // [SortInput!]
        "ids" => 0,                             // [Int!]
        "productIds" => 0,                      // [Int!]
        "clusterIds" => 0,                      // [Int!]
    ];

    public function __construct()
    {
        parent::__construct();

        $this->model = $this->load_model('product');

        // $this->sort_arr = [
        //     "dateChanged" => __('Date changed', 'propeller-ecommerce-v2'),
        //     "dateCreated" => __('Date created', 'propeller-ecommerce-v2'),
        //     "name" => __('Name', 'propeller-ecommerce-v2'),
        //     "price" => __('Price', 'propeller-ecommerce-v2'),
        //     "relevance" => __('Relevance', 'propeller-ecommerce-v2'),
        //     "sku" => __('SKU', 'propeller-ecommerce-v2'),
        //     "supplierCode" => __('Supplier code', 'propeller-ecommerce-v2'),
        // ];

        // $this->sort_order = [
        //     "asc" => __('Asc', 'propeller-ecommerce-v2'),
        //     "desc" => __('Desc', 'propeller-ecommerce-v2'),
        // ];

        self::$product_slug = PageController::get_slug(PageType::PRODUCT_PAGE);
    }

    /*

        Product actions

    */
    public function product_price($product, $quantity = 1, $is_bulk = false)
    {
        // require $this->load_template('partials', '/product/propeller-product-price.php');
    }

    public function cluster_price($product, $quantity = 1, $is_bulk = false)
    {
        // require $this->load_template('partials', '/product/propeller-cluster-price.php');
    }


    /* 
    
        Product filters 
    
    */
    public function product_gecommerce($product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-product-gecommerce.php');
    }

    public function product_gallery($product, $obj)
    {
        $lazy_load_images = defined('PROPELLER_LAZYLOAD_IMAGES') && PROPELLER_LAZYLOAD_IMAGES;

        require $this->load_template('partials', '/product/propeller-product-gallery.php');
    }

    public function product_name($product)
    {
        require $this->load_template('partials', '/product/propeller-product-name.php');
    }

    public function product_meta($product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-product-meta.php');
    }

    public function product_name_mobile($product)
    {
        require $this->load_template('partials', '/product/propeller-product-name-mobile.php');
    }

    public function product_meta_mobile($product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-product-meta-mobile.php');
    }

    public function product_desc_media($product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-product-desc-media.php');
    }

    public function product_price_details($product)
    {
        require $this->load_template('partials', '/product/propeller-product-price-details.php');
    }

    public function product_stock($product)
    {
        require $this->load_template('partials', '/product/propeller-product-stock.php');
    }

    public function product_short_desc($product)
    {
        require $this->load_template('partials', '/product/propeller-product-short-desc.php');
    }

    public function product_bulk_prices($product)
    {
        if (!is_null($product->bulkPrices) && is_array($product->bulkPrices) && count($product->bulkPrices)) {
            usort($product->bulkPrices, function ($first, $second) {
                return $first->discount->quantityFrom <=> $second->discount->quantityFrom;
            });

            for ($i = 0; $i < count($product->bulkPrices); $i++) {
                $product->bulkPrices[$i]->from = $product->bulkPrices[$i]->discount->quantityFrom;

                if ($i < count($product->bulkPrices) - 1)
                    $product->bulkPrices[$i]->to = $product->bulkPrices[$i + 1]->discount->quantityFrom - 1;
            }
        }

        require $this->load_template('partials', '/product/propeller-product-bulk-prices.php');
    }

    /**
     * Bulk prices as cards, with priceData->costPrices as a second tier source.
     *
     * Opt-in: core templates call propel_product_bulk_prices. A site switches by
     * calling propel_product_bulk_cost_prices from a template override.
     */
    public function product_bulk_cost_prices($product)
    {
        $bulk_tiers = $this->get_bulk_cost_tiers($product);

        if (!count($bulk_tiers))
            return;

        $this->assets()->std_requires_asset('propeller-bulk-cost-prices');

        require $this->load_template('partials', '/product/propeller-product-bulk-cost-prices.php');
    }

    /**
     * Render-ready tiers: [from, to, price, percent, is_base], or [] when the
     * product has no actual staffel.
     *
     * bulkPrices wins when it yields at least two tiers. Some products carry
     * several bulkPrices rows that all start at quantity 1 -- competing price
     * rules, not a staffel -- while their real tiers live in costPrices.
     */
    protected function get_bulk_cost_tiers($product)
    {
        $user_prices = SessionController::get(PROPELLER_SPECIFIC_PRICES);

        $base_gross = isset($product->price->gross) ? (float) $product->price->gross : null;
        $base_net = isset($product->price->net) ? (float) $product->price->net : null;
        $base_price = $user_prices ? $base_net : $base_gross;

        $bulk_tiers = [];

        if (!empty($product->bulkPrices) && is_array($product->bulkPrices)) {
            $quantity_of = function ($price) {
                return $price->discount->quantityFrom ?? null;
            };

            $rows = $this->filter_valid_prices(
                $product->bulkPrices,
                $quantity_of,
                function ($price) {
                    return $price->discount->validFrom ?? null;
                },
                function ($price) {
                    return $price->discount->validTo ?? null;
                }
            );

            $bulk_tiers = $this->build_bulk_tiers(
                $rows,
                $quantity_of,
                function ($price) use ($user_prices) {
                    return $user_prices ? ($price->net ?? null) : ($price->gross ?? null);
                },
                $base_price,
                function ($price) {
                    return isset($price->discount->value) && is_numeric($price->discount->value)
                        ? (float) $price->discount->value
                        : null;
                }
            );
        }

        if (count($bulk_tiers) < 2 && !empty($product->priceData->costPrices) && is_array($product->priceData->costPrices)) {
            $quantity_of = function ($price) {
                return $price->quantityFrom ?? null;
            };

            $rows = $this->filter_valid_prices(
                $product->priceData->costPrices,
                $quantity_of,
                function ($price) {
                    return $price->validFrom ?? null;
                },
                function ($price) {
                    return $price->validTo ?? null;
                }
            );

            // costPrices.value is the BUY-IN price. Only the tier quantities are
            // taken from it; `value` itself must never reach the page.
            $cost_by_quantity = [];
            foreach ($rows as $price) {
                if (isset($price->quantityFrom) && isset($price->value) && is_numeric($price->value))
                    $cost_by_quantity[(int) $price->quantityFrom] = (float) $price->value;
            }

            $explained = count($cost_by_quantity) >= 2 && isset($product->productId)
                ? $this->price_explain_tiers($product->productId, $cost_by_quantity)
                : [];

            if (count($explained) >= 2) {
                // The engine resolves excl. VAT (gross). Shown incl. VAT, scale by
                // the product's own net/gross ratio, since VAT is proportional.
                $vat_ratio = ($user_prices && $base_gross > 0 && $base_net !== null) ? $base_net / $base_gross : 1;

                $cost_tiers = $this->build_bulk_tiers(
                    $rows,
                    $quantity_of,
                    function ($price) use ($explained, $vat_ratio) {
                        $quantity = isset($price->quantityFrom) ? (int) $price->quantityFrom : null;

                        return ($quantity !== null && isset($explained[$quantity]))
                            ? $explained[$quantity] * $vat_ratio
                            : null;
                    },
                    $base_price
                );

                // Drop tiers the engine did not price rather than showing a gap.
                $cost_tiers = array_values(array_filter($cost_tiers, function ($tier) {
                    return $tier['price'] !== null;
                }));

                if (count($cost_tiers) >= 2)
                    $bulk_tiers = $cost_tiers;
            }
        }

        if (count($bulk_tiers) < 2)
            return [];

        // Not a staffel either when every tier shows the same price (LIST_PRICE_MIN
        // and NET_PRICE do that by design). Compared as displayed, since
        // formatPrice() rounds.
        $displayed = [];
        foreach ($bulk_tiers as $tier) {
            if ($tier['price'] !== null)
                $displayed[] = PropellerHelper::formatPrice($tier['price']);
        }

        return count(array_unique($displayed)) < 2 ? [] : $bulk_tiers;
    }

    /**
     * One price per quantity tier, honouring validity dates. A currently-valid
     * dated price wins over a permanent one (both dates null). Mirrors the rule
     * in propeller-product-bulk-prices.php.
     */
    protected function filter_valid_prices(array $prices, callable $quantity_of, callable $valid_from, callable $valid_to)
    {
        $current_date = new \DateTime();
        $quantity_groups = [];

        foreach ($prices as $price)
            $quantity_groups[$quantity_of($price)][] = $price;

        $filtered = [];

        foreach ($quantity_groups as $group) {
            $valid_prices = [];
            $null_date_prices = [];

            foreach ($group as $price) {
                $from = $valid_from($price);
                $to = $valid_to($price);

                if ($from === null && $to === null) {
                    $null_date_prices[] = $price;
                    continue;
                }

                // An unparseable date must not throw and blank the page.
                try {
                    $is_valid = ($from === null || $current_date >= new \DateTime($from))
                        && ($to === null || $current_date <= new \DateTime($to));
                } catch (\Exception $e) {
                    $is_valid = false;
                }

                if ($is_valid)
                    $valid_prices[] = $price;
            }

            if (!empty($valid_prices))
                $filtered[] = $valid_prices[0];
            elseif (!empty($null_date_prices))
                $filtered[] = $null_date_prices[0];
        }

        return $filtered;
    }

    /**
     * `to` is the next tier's start minus one; the last tier is open-ended. The
     * quantity-1 tier is the baseline, so it carries no discount badge.
     */
    protected function build_bulk_tiers(array $rows, callable $quantity_of, callable $price_of, $base_price, ?callable $percent_of = null)
    {
        $rows = array_values(array_filter($rows, function ($row) use ($quantity_of) {
            return $quantity_of($row) !== null;
        }));

        usort($rows, function ($first, $second) use ($quantity_of) {
            return $quantity_of($first) <=> $quantity_of($second);
        });

        $tiers = [];

        foreach ($rows as $i => $row) {
            $from = (int) $quantity_of($row);
            $to = isset($rows[$i + 1]) ? (int) $quantity_of($rows[$i + 1]) - 1 : null;
            $price = $price_of($row);
            $is_base = $from <= 1;

            $percent = null;
            if (!$is_base) {
                // Prefer the API's own discount percentage where the source has one.
                if ($percent_of !== null)
                    $percent = $percent_of($row);

                if ($percent === null && $base_price > 0 && $price !== null)
                    $percent = (($base_price - $price) / $base_price) * 100;
            }

            $tiers[] = [
                'from'    => $from,
                'to'      => $to,
                'price'   => $price,
                'percent' => $percent,
                'is_base' => $is_base,
            ];
        }

        return $tiers;
    }

    /**
     * Turns cost prices into the customer prices the engine would charge.
     *
     * Returns [] on any failure: callers show nothing rather than fall back to
     * the cost price, which is the buy-in figure.
     *
     * ponytail: the rule resolved at quantity 1 is applied to every tier. A
     * pricesheet with a different rule at a higher quantity would show a price
     * the cart does not charge; resolve priceExplain per tier quantity if that
     * case appears.
     *
     * @param array<int, float> $cost_by_quantity Tier quantity => cost price.
     * @return array<int, float>
     */
    protected function price_explain_tiers($product_id, array $cost_by_quantity)
    {
        $rule = $this->fetch_applicable_pricing_rule($product_id);

        if ($rule === null)
            return [];

        $customer_prices = [];

        foreach ($cost_by_quantity as $quantity => $cost_price) {
            $customer_price = self::apply_pricing_rule($rule, $cost_price);

            if ($customer_price !== null)
                $customer_prices[(int) $quantity] = $customer_price;
        }

        return $customer_prices;
    }

    /**
     * The pricing rule that applies at quantity 1. Candidates come back ordered
     * by pricesheet priority, so the first entry applies.
     *
     * Cached per request: the partial renders twice on the product page
     * (desktop column and the mobile fixed wrapper).
     *
     * @return object|null {discount_type, percentage, list_price, fixed_price}
     */
    protected function fetch_applicable_pricing_rule($product_id)
    {
        static $rules = [];

        $product_id = (int) $product_id;

        if (array_key_exists($product_id, $rules))
            return $rules[$product_id];

        $rules[$product_id] = null;

        $response = $this->query($this->model::price_explain($product_id, 1), 'priceExplain');

        if (!is_array($response) || !count($response))
            return null;

        // On rejection query() returns the GraphQL errors in the same array
        // shape. Errors are arrays; price rules are objects.
        foreach ($response as $entry) {
            if (!is_object($entry)) {
                propel_log('priceExplain failed for product ' . $product_id . ': ' . (isset($entry['message']) ? $entry['message'] : wp_json_encode($entry)));

                return null;
            }
        }

        $applicable = $response[0];

        if (!isset($applicable->discountType))
            return null;

        $rule = new stdClass();
        $rule->discount_type = $applicable->discountType;
        $rule->percentage = isset($applicable->discount->value) && is_numeric($applicable->discount->value) ? (float) $applicable->discount->value : null;
        $rule->list_price = isset($applicable->list) && is_numeric($applicable->list) ? (float) $applicable->list : null;
        $rule->fixed_price = isset($applicable->gross) && is_numeric($applicable->gross) ? (float) $applicable->gross : null;

        $rules[$product_id] = $rule;

        return $rule;
    }

    /**
     * Mirrors the engine's PriceDiscountType semantics. Anything not understood
     * returns null, so the tier is dropped rather than guessed at.
     */
    protected static function apply_pricing_rule($rule, $cost_price)
    {
        switch ($rule->discount_type) {
            case 'COST_PRICE_PLUS':
                return $rule->percentage === null ? null : $cost_price * (1 + ($rule->percentage / 100));

            case 'LIST_PRICE_MIN':
                // Off list, not cost, so every tier lands on the same figure.
                return ($rule->percentage === null || $rule->list_price === null) ? null : $rule->list_price * (1 - ($rule->percentage / 100));

            case 'NET_PRICE':
                return $rule->fixed_price;
        }

        return null;
    }

    public function product_bundles($product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-product-bundles.php');
    }

    public function product_crossupsells($product, $obj, $type)
    {
        require $this->load_template('partials', '/product/propeller-product-crossupsells.php');
    }

    public function product_crossupsell_card($crossupsell, $obj)
    {
        $lazy_load_images = defined('PROPELLER_LAZYLOAD_IMAGES') && PROPELLER_LAZYLOAD_IMAGES;

        require $this->load_template('partials', '/product/propeller-product-card-crossupsell.php');
    }

    public function product_crossupsells_ajax_items($product, $obj, $type)
    {
        require $this->load_template('partials', '/product/propeller-product-crossupsells-ajax-items.php');
    }

    public function product_add_favorite($product, $obj)
    {
        $found = null;

        if (isset($product->favoriteLists) && $product->favoriteLists->itemsFound > 0) {
            foreach ($product->favoriteLists->items as $fav_list) {
                $fav_list_id = $fav_list->id;

                $found = array_filter(SessionController::get(PROPELLER_USER_FAV_LISTS)->items, function ($obj) use ($fav_list_id) {
                    return $obj->id == $fav_list_id;
                });
            }
        }

        require $this->load_template('partials', '/product/propeller-product-add-favorite.php');
    }

    public function product_add_to_basket($product)
    {
        require $this->load_template('partials', '/product/propeller-product-add-to-basket.php');
    }

    public function product_add_to_price_request($product)
    {
        require $this->load_template('partials', '/product/propeller-product-add-to-price-request.php');
    }

    public function product_description($product)
    {
        require $this->load_template('partials', '/product/propeller-product-description.php');
    }

    public function product_downloads($product)
    {
        require $this->load_template('partials', '/product/propeller-product-downloads.php');
    }

    public function product_videos($product)
    {
        require $this->load_template('partials', '/product/propeller-product-videos.php');
    }

    public function product_specifications($product)
    {
        require $this->load_template('partials', '/product/propeller-product-specifications.php');
    }

    public function product_downloads_content($product)
    {
        require $this->load_template('partials', '/product/propeller-product-downloads-content.php');
    }

    public function product_videos_content($product)
    {
        require $this->load_template('partials', '/product/propeller-product-videos-content.php');
    }

    public function product_specifications_content($product)
    {
        require $this->load_template('partials', '/product/propeller-product-specifications-content.php');
    }

    public function product_specifications_rows($product)
    {
        require $this->load_template('partials', '/product/propeller-product-specifications-rows.php');
    }

    public function product_surcharges($product)
    {
        require $this->load_template('partials', '/product/propeller-product-surcharges.php');
    }

    public function cluster_name($cluster)
    {
        require $this->load_template('partials', '/product/propeller-cluster-name.php');
    }

    public function cluster_name_mobile($cluster)
    {
        require $this->load_template('partials', '/product/propeller-cluster-name-mobile.php');
    }

    public function cluster_product_name($cluster_product)
    {
        require $this->load_template('partials', '/product/propeller-cluster-product-name.php');
    }

    public function cluster_product_name_mobile($cluster_product)
    {
        require $this->load_template('partials', '/product/propeller-cluster-product-name-mobile.php');
    }

    public function cluster_meta($cluster, $cluster_product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-meta.php');
    }

    public function cluster_meta_mobile($cluster, $cluster_product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-meta-mobile.php');
    }

    public function cluster_gallery($cluster_product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-gallery.php');
    }

    public function cluster_desc_media($cluster, $cluster_product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-desc-media.php');
    }

    public function cluster_description($cluster)
    {
        require $this->load_template('partials', '/product/propeller-cluster-description.php');
    }

    public function cluster_short_description($cluster)
    {
        require $this->load_template('partials', '/product/propeller-cluster-short-desc.php');
    }

    public function cluster_specifications($cluster_product)
    {
        require $this->load_template('partials', '/product/propeller-cluster-specifications.php');
    }

    public function cluster_downloads($cluster_product)
    {
        require $this->load_template('partials', '/product/propeller-cluster-downloads.php');
    }

    public function cluster_videos($cluster_product)
    {
        require $this->load_template('partials', '/product/propeller-cluster-videos.php');
    }

    public function cluster_price_details($cluster, $cluster_product, $obj)
    {
        $cluster->get_price();

        require $this->load_template('partials', '/product/propeller-cluster-price-details.php');
    }

    public function cluster_stock($cluster_product)
    {
        require $this->load_template('partials', '/product/propeller-cluster-stock.php');
    }

    public function cluster_gecommerce($cluster, $cluster_product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-gecommerce.php');
    }

    public function cluster_bundles($cluster_product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-bundles.php');
    }

    public function cluster_crossupsells($cluster, $obj)
    {

        require $this->load_template('partials', '/product/propeller-cluster-crossupsells.php');
    }

    public function cluster_crossupsell_card($crossupsell, $obj)
    {
        $lazy_load_images = defined('PROPELLER_LAZYLOAD_IMAGES') && PROPELLER_LAZYLOAD_IMAGES;

        require $this->load_template('partials', '/product/propeller-cluster-card-crossupsell.php');
    }

    public function cluster_crossupsells_ajax_items($crosupsells, $obj, $type)
    {
        require $this->load_template('partials', '/product/propeller-cluster-crossupsells-ajax-items.php');
    }

    public function cluster_options($cluster, $cluster_product, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-options-' . $cluster->cluster_type . '.php');
    }

    public function cluster_add_favorite($cluster, $obj)
    {
        $found = null;

        if (isset($cluster->favoriteLists) && $cluster->favoriteLists->itemsFound > 0) {
            foreach ($cluster->favoriteLists->items as $fav_list) {
                $fav_list_id = $fav_list->id;

                $found = array_filter(SessionController::get(PROPELLER_USER_FAV_LISTS)->items, function ($obj) use ($fav_list_id) {
                    return $obj->id == $fav_list_id;
                });
            }
        }

        require $this->load_template('partials', '/product/propeller-cluster-add-favorite.php');
    }

    public function cluster_config($cluster, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-config.php');
    }

    public function cluster_config_dropdown($option, $cluster, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-config-dropdown.php');
    }

    public function cluster_config_radio($option, $cluster, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-config-radio.php');
    }

    public function cluster_config_image($option, $cluster, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-config-image.php');
    }

    public function cluster_config_color($option, $cluster, $obj)
    {
        require $this->load_template('partials', '/product/propeller-cluster-config-color.php');
    }

    public function cluster_config_option($option, $cluster, $obj)
    {
        $request_data = $this->sanitize($_REQUEST);

        require $this->load_template('partials', '/product/propeller-cluster-config-option.php');
        add_action('wp_footer', function () use ($option, $cluster, $obj) {
            require $this->load_template('partials', '/product/propeller-cluster-config-option-description.php');
        });
    }


    public function product_card($product, $obj)
    {
        $lazy_load_images = defined('PROPELLER_LAZYLOAD_IMAGES') && PROPELLER_LAZYLOAD_IMAGES;

        require $this->load_template('partials', '/product/propeller-product-card.php');
    }

    public function product_card_placecholder($obj)
    {
        require $this->load_template('partials', '/product/propeller-product-card-loading-placeholder.php');
    }

    public function cluster_card($product, $obj)
    {
        $lazy_load_images = defined('PROPELLER_LAZYLOAD_IMAGES') && PROPELLER_LAZYLOAD_IMAGES;

        $price_incl_vat = $product->defaultProduct->price->net ?? 0;
        $price_excl_vat = $product->defaultProduct->price->gross ?? 0;

        // The block that computed this lives commented out at the foot of this file,
        // so the card's "not available" branch has never rendered. Kept that way.
        $cluster_unavailable = false;

        foreach ($product->options as $option) {
            $option->required = $option->isRequired == 'Y' ? true : false;

            if ($option->required && isset($option->defaultProduct)) {
                $default_option_product = $option->defaultProduct->productId;

                $found = array_filter($option->products, function ($obj) use ($default_option_product) {
                    return $obj->productId == $default_option_product;
                });

                if (count($found)) {
                    $selected_product = current($found);

                    $price_incl_vat += $selected_product->price->net ?? 0;
                    $price_excl_vat += $selected_product->price->gross ?? 0;
                }
            }
        }

        // purge_cluster() nulls defaultProduct when every product is unavailable,
        // and assigning through null is fatal.
        if (isset($product->defaultProduct->price)) {
            $product->defaultProduct->price->net = $price_incl_vat;
            $product->defaultProduct->price->gross = $price_excl_vat;
        }

        require $this->load_template('partials', '/product/propeller-cluster-card.php');
    }

    public function crossupsells_ajax($obj, $type)
    {
        require $this->load_template('partials', '/product/propeller-crossupsells-ajax.php');
    }


    /* 
    
        Product shortcodes 
    
    */
    public function product_details($is_ajax = false)
    {
        if (null === get_query_var('slug') || empty(get_query_var('slug')))
            return;

        global $propel, $wp_query;

        $productId = null;

        if (PROPELLER_ID_IN_URL) {
            if (isset($wp_query->query_vars) && isset($wp_query->query_vars['obid']) && is_numeric($wp_query->query_vars['obid']))
                $productId = (int) $wp_query->query_vars['obid'];
        }

        $data = isset($propel['data'])
            ? $propel['data']
            : $this->get_product(get_query_var('slug'), $productId);

        $this->product = new Product($data);

        $this->product->crossupsells = $this->get_crossupsell_types($this->product);

        $this->slug = get_query_var('slug');

        // set GA4 data
        if ($this->analytics)
            $this->analytics->setData($data);

        ob_start();

        require $this->load_template('templates', '/propeller-product-details.php');

        if ($this->analytics)
            apply_filters('propel_ga4_fire_event', 'product');

        $content = ob_get_contents();
        ob_end_clean();

        return $content;
    }

    private function get_crossupsell_types($product)
    {
        $types = new stdClass();

        $types->from = [];
        $types->to = [];

        if (isset($product->crossupsellsFrom) && $product->crossupsellsFrom->itemsFound > 0) {
            foreach ($product->crossupsellsFrom->items as $cu) {
                $related = $cu->productTo && $cu->productTo->class == ProductClass::Product
                    ? $cu->productTo
                    : $cu->clusterTo;

                // An unservable relation answers null for both productTo and clusterTo.
                // Registering the type anyway renders a heading with nothing under it.
                if (!$related)
                    continue;

                $types->from[$cu->type][] = $related;
            }
        }

        return $types;
    }

    public function cluster_details($slug = '', $cluster_id = 0, $price_only = false)
    {
        global $propel, $wp_query;

        $data = null;

        if (!wp_doing_ajax() && (null === get_query_var('slug') || empty(get_query_var('slug'))))
            return;

        if (PROPELLER_ID_IN_URL) {
            if (isset($wp_query->query_vars) && isset($wp_query->query_vars['obid']) && is_numeric($wp_query->query_vars['obid']))
                $cluster_id = (int) $wp_query->query_vars['obid'];
        }

        if (isset($propel['data']))
            $data = $propel['data'];

        if ($cluster_id > 0 && !$data) {
            $cluster_transient = $this->cluster_cache_key($cluster_id);

            if (false === ($data = CacheController::get($cluster_transient))) {
                $data = $this->get_cluster(get_query_var('slug'), $cluster_id, []);

                CacheController::set($cluster_transient, $data, 30 * MINUTE_IN_SECONDS);
            }
        }

        if ($data) {
            $this->product = new Cluster($data);

            $this->slug = $this->product->slug[0]->value;

            $fav_lists = $this->load_cluster_favorite_lists($this->product->clusterId);

            if (!is_null($fav_lists))
                $this->product->favoriteLists = $fav_lists->favoriteLists;

            $this->product->crossupsells = $this->get_crossupsell_types($this->product);

            ob_start();

            if ($price_only)
                echo wp_kses_data(apply_filters('propel_cluster_price_details', $this->product, $this->product->defaultProduct, $this));
            else {
                // set GA4 data
                if ($this->analytics)
                    $this->analytics->setData($this->product);

                require $this->load_template('templates', '/propeller-cluster-details.php');

                if ($this->analytics)
                    apply_filters('propel_ga4_fire_event', 'cluster');
            }

            $content = ob_get_contents();

            ob_end_clean();

            $this->slug = $slug;

            return $content;
        }

        return '';
    }

    private function load_cluster_favorite_lists($cluster_id)
    {
        if (UserController::is_propeller_logged_in()) {
            $type = 'cluster';

            $gql = $this->model->get_cluster_favorite_lists(
                ['cluster_id' => (int) $cluster_id, 'language' => PROPELLER_LANG],
            );

            return $this->query($gql, $type);
        }

        return null;
    }

    /**
     * Build the transient key for a cached cluster payload.
     *
     * The cached response is fetched with the visitor's own bearer token and tax
     * zone and embeds contract prices, so keying on cluster + language alone shared
     * one customer's pricing with every other visitor until the transient expired.
     *
     * @param int|string $cluster_id
     *
     * @return string
     */
    private function cluster_cache_key($cluster_id)
    {
        $scope = SessionController::has(PROPELLER_USER_ID) && SessionController::get(PROPELLER_USER_ID)
            ? 'u' . SessionController::get(PROPELLER_USER_ID)
            : 'anon';

        $tax_zone = defined('PROPELLER_DEFAULT_TAXZONE') && PROPELLER_DEFAULT_TAXZONE ? PROPELLER_DEFAULT_TAXZONE : 'default';

        return PROPELLER_VIEWING_CLUSTER . '_' . $cluster_id . '_' . PROPELLER_LANG . '_' . $tax_zone . '_' . $scope;
    }

    public function load_crossupsells($slug, $obid, $class, $crossupsell_type)
    {
        $crossupsell_type = strtolower($crossupsell_type);

        $data = $class == ProductClass::Product
            ? $this->load_product_crossupsells($slug, $obid, $crossupsell_type)
            : $this->load_cluster_crossupsells($slug, $obid, $crossupsell_type);

        // query() can return null, a string (exception message) or an array of GraphQL
        // errors as well as the expected object, so resolve the list defensively —
        // an unguarded count() here is a TypeError on PHP 8 and takes the whole
        // admin-ajax request down with an HTML 500 instead of the error envelope.
        $items = is_object($data) && isset($data->{$crossupsell_type}) && is_array($data->{$crossupsell_type})
            ? $data->{$crossupsell_type}
            : [];

        foreach ($items as $i => $entry) {
            $is_hidden = isset($entry->item->isHidden) && $entry->item->isHidden == 'Y';
            $has_no_slug = !isset($entry->item->slug) || !is_array($entry->item->slug) || !count($entry->item->slug);

            if ($is_hidden || $has_no_slug)
                unset($items[$i]);
        }

        if (is_object($data))
            $data->{$crossupsell_type} = array_values($items);

        ob_start();

        apply_filters('propel_' . $class . '_crossupsells_ajax_items', $data, $this, $crossupsell_type);

        $content = ob_get_clean();

        ob_end_clean();

        return $content;
    }

    private function load_product_crossupsells($slug, $id, $crossupsell_type)
    {
        $type = 'product';

        $gql = $this->model->crossupsells(
            is_numeric($id) ?
                ['productId' => $id, 'language' => PROPELLER_LANG] :
                ['slug' => $slug, 'language' => PROPELLER_LANG],
            Media::get([
                'name' => MediaImagesType::MEDIUM,
                'offset' => 1
            ], MediaType::IMAGES),
            PROPELLER_LANG,
            $crossupsell_type,
            $type
        );

        return $this->query($gql, $type);
    }

    private function load_cluster_crossupsells($slug, $id, $crossupsell_type)
    {
        $type = 'cluster';

        $gql = $this->model->crossupsells(
            is_numeric($id) ?
                ['clusterId' => $id, 'language' => PROPELLER_LANG] :
                ['slug' => $slug, 'language' => PROPELLER_LANG],
            Media::get([
                'name' => MediaImagesType::MEDIUM,
                'offset' => 1
            ], MediaType::IMAGES),
            PROPELLER_LANG,
            $crossupsell_type,
            $type
        );

        return $this->query($gql, $type);
    }

    public function load_specifications($product_id, $page = 1, $offset = 1000)
    {
        $type = 'product';

        $gql = $this->model->specifications($product_id, [
            'attributeDescription' => [
                'isPublic' => true,
            ],
            'page' => (int) $page,
            'offset' => (int) $offset
        ]);

        $product = new Product($this->query($gql, $type));

        $product->current_page = $page;
        $product->items_per_page = $offset;

        ob_start();

        $page == 1
            ? apply_filters('propel_product_specifications_content', $product)
            : apply_filters('propel_product_specifications_rows', $product);

        $content = ob_get_clean();

        ob_end_clean();

        return $content;
    }

    public function load_downloads($product_id)
    {
        $type = 'product';

        $gql = $this->model->downloads($product_id, Media::get([], MediaType::DOCUMENTS));

        $product = new Product($this->query($gql, $type));

        ob_start();

        apply_filters('propel_product_downloads_content', $product);

        $content = ob_get_clean();

        ob_end_clean();

        return $content;
    }

    public function load_videos($product_id)
    {
        $type = 'product';

        $gql = $this->model->videos($product_id, Media::get([], MediaType::VIDEOS));

        $product = new Product($this->query($gql, $type));

        ob_start();

        apply_filters('propel_product_videos_content', $product);

        $content = ob_get_clean();

        ob_end_clean();

        return $content;
    }

    public function search_products()
    {

        static $search_id = null;
        if (is_null($search_id)) {
            $search_id = 0;
        }
        $search_id++;

        ob_start();

        require $this->load_template('partials', '/other/propeller-product-search.php');

        return ob_get_clean();
    }

    public function search($applied_filters = [], $is_ajax = false)
    {
        global $propel;

        if (!$applied_filters || !sizeof($applied_filters))
            $applied_filters = PropellerUtils::sanitize($_REQUEST);

        $applied_filters['language'] = PROPELLER_LANG;

        $filters_applied = $this->process_filters($applied_filters);
        $qry_params = $this->build_search_arguments($applied_filters);

        $qry_params = array_merge($filters_applied, $qry_params);

        $term = isset($applied_filters['term']) ? $applied_filters['term'] : get_query_var('term');
        $term = wp_unslash($term);
        $term = urldecode($term);

        if (!empty($term))
            $qry_params['term'] = $term;

        if (!isset($qry_params['language']))
            $qry_params['language'] = PROPELLER_LANG;

        $sort_params = isset($applied_filters['sortInputs']) && !empty($applied_filters['sortInputs'])
            ? explode(',', $applied_filters['sortInputs'])
            : 'RELEVANCE,' . PROPELLER_DEFAULT_SORT_DIRECTION;

        $style = isset($applied_filters['view']) ? $applied_filters['view'] : 'blocks';

        $this->data = isset($propel['data'])
            ? $propel['data']
            : $this->get_products($qry_params);

        $this->products = [];

        foreach ($this->data->items as $product) {
            if (!count($product->slug) || ($product->class == ProductClass::Product && $product->status == 'N')) {
                $this->data->itemsFound--;
                continue;
            }

            if ($product->class == ProductClass::Product)
                $this->products[] = new Product($product);
            if ($product->class == ProductClass::Cluster) {
                // $this->purge_cluster($product);

                if (is_null($product->defaultProduct))
                    continue;

                $this->products[] = new Cluster($product, false);
            }
        }

        $this->attributes = [];
        if ($this->data->filters)
            $this->attributes = new FilterArray($this->data->filters);

        $this->filters = new FilterController($this->attributes, [$this->data->minPrice, $this->data->maxPrice]);
        $this->filters->set_slug($term);
        $this->filters->set_action("propel_do_search");
        $this->filters->set_prop('term');
        $this->filters->set_liststyle($style);

        $this->search_categories = [];
        foreach ($this->products as $product) {
            if (isset($product->category) && is_object($product->category)) {
                if (!isset($this->search_categories[$product->category->categoryId])) {
                    $cat = new stdClass();
                    $cat->id = $product->category->categoryId;
                    $cat->items = 1;

                    $this->search_categories[$product->category->categoryId] = $cat;
                } else {
                    $cat = $this->search_categories[$product->category->categoryId];
                    $cat->items++;
                }
            }
        }

        $this->pagename = PageController::get_slug(PageType::SEARCH_PAGE);

        $paging_data = $this->data;
        $do_action = "propel_do_search";
        $prop_name = "term";
        $prop_value = $term;

        ob_start();

        // set GA4 data
        if ($this->analytics)
            $this->analytics->setData($this->data);

        if ($is_ajax) {
            $response = new stdClass();

            apply_filters('propel_category_grid', $this, $this->products, $paging_data, $sort_params, $prop_name, $prop_value, $do_action);
            $response->content = ob_get_clean();

            ob_start();
            apply_filters('propel_category_filters', $this->filters);
            $filters_content = ob_get_clean();

            ob_start();
            apply_filters('propel_category_menu', $this->data);
            $categories_content = ob_get_clean();

            $cat_ga4 = '';
            if ($this->analytics) {
                ob_start();

                apply_filters('propel_ga4_fire_event', 'view_search');
                apply_filters('propel_ga4_print_data', 'view_search');

                $cat_ga4 = ob_get_clean();
            }

            $response->filters = $filters_content;
            $response->categories = $categories_content . $cat_ga4;

            return $response;
        } else {
            $sort = $sort_params;

            require $this->load_template('templates', '/propeller-search-results.php');

            if ($this->analytics) {
                $this->analytics->setData((object) ['term' => $term]);
                apply_filters('propel_ga4_fire_event', 'search');

                $this->analytics->setData($this->data);
                apply_filters('propel_ga4_fire_event', 'view_search');
                apply_filters('propel_ga4_print_data', 'view_search');
            }
        }

        return ob_get_clean();
    }

    public function global_product_search($applied_filters = [], $is_ajax = false)
    {
        if (!$applied_filters || !sizeof($applied_filters))
            $applied_filters = PropellerUtils::sanitize($_REQUEST);

        $term = isset($applied_filters['term']) ? $applied_filters['term'] : get_query_var('term');
        $term = wp_unslash($term);

        // $filters_applied = $this->process_filters($applied_filters);
        $qry_params = $this->build_search_arguments($applied_filters);

        $term = str_replace('"', '\"', urldecode($term));
        $qry_params['term'] = $term;

        $qry_params['offset'] = PROPELLER_SEARCH_SUGGESTIONS;
        $qry_params['page'] = 1;

        $results = $this->global_search_products($qry_params);

        return $results;
    }

    public function brand($applied_filters = [], $is_ajax = false)
    {
        global $propel;

        if (!$applied_filters || !sizeof($applied_filters))
            $applied_filters = PropellerUtils::sanitize($_REQUEST);

        $applied_filters['language'] = PROPELLER_LANG;

        $filters_applied = $this->process_filters($applied_filters);
        $qry_params = $this->build_search_arguments($applied_filters);

        $qry_params = array_merge($filters_applied, $qry_params);

        $term = isset($applied_filters['manufacturers']) ? $applied_filters['manufacturers'] : get_query_var('manufacturers');
        $term = wp_unslash($term);
        $term = urldecode($term);

        if (!empty($term))
            $qry_params['manufacturers'] = [$term];

        if (!isset($qry_params['language']))
            $qry_params['language'] = PROPELLER_LANG;

        $sort_params = isset($applied_filters['sortInputs']) && !empty($applied_filters['sortInputs'])
            ? explode(',', $applied_filters['sortInputs'])
            : PROPELLER_DEFAULT_SORT_FIELD . ',' . PROPELLER_DEFAULT_SORT_DIRECTION;

        $style = isset($applied_filters['view']) ? $applied_filters['view'] : 'blocks';

        $this->data = isset($propel['data'])
            ? $propel['data']
            : $this->get_products($qry_params);

        $this->products = [];

        foreach ($this->data->items as $product) {
            if (!count($product->slug) || ($product->class == ProductClass::Product && $product->status == 'N')) {
                $this->data->itemsFound--;
                continue;
            }

            if ($product->class == ProductClass::Product)
                $this->products[] = new Product($product);
            if ($product->class == ProductClass::Cluster)
                $this->products[] = new Cluster($product, false);
        }

        $this->attributes = [];
        if ($this->data->filters)
            $this->attributes = new FilterArray($this->data->filters);

        $this->filters = new FilterController($this->attributes, [$this->data->minPrice, $this->data->maxPrice]);
        $this->filters->set_slug($term);
        $this->filters->set_prop('manufacturers');
        $this->filters->set_action("propel_do_brand");
        $this->filters->set_liststyle($style);

        $this->search_categories = [];
        foreach ($this->products as $product) {
            if (!isset($this->search_categories[$product->category->categoryId])) {
                $cat = new stdClass();
                $cat->id = $product->category->categoryId;
                $cat->items = 1;

                $this->search_categories[$product->category->categoryId] = $cat;
            } else {
                $cat = $this->search_categories[$product->category->categoryId];
                $cat->items++;
            }
        }

        $this->pagename = PageController::get_slug(PageType::BRAND_PAGE);

        $paging_data = $this->data;
        $do_action = "propel_do_brand";
        $prop_name = "manufacturers";
        $prop_value = $term;

        ob_start();

        // set GA4 data
        if ($this->analytics)
            $this->analytics->setData($this->data);

        if ($is_ajax) {
            $response = new stdClass();

            apply_filters('propel_category_grid', $this, $this->products, $paging_data, $sort_params, $prop_name, $prop_value, $do_action);
            $response->content = ob_get_clean();

            $cat_ga4 = '';
            if ($this->analytics) {
                ob_start();

                apply_filters('propel_ga4_fire_event', 'view_brand');
                apply_filters('propel_ga4_print_data', 'view_brand');

                $cat_ga4 = ob_get_clean();
            }

            ob_start();
            apply_filters('propel_category_filters', $this->filters);
            $filters_content = ob_get_clean();

            $filters_content .= $cat_ga4;

            $response->filters = $filters_content;

            return $response;
        } else {
            require $this->load_template('templates', '/propeller-brand-listing.php');

            if ($this->analytics) {
                $this->analytics->setData((object) ['manufacturer' => get_query_var('manufacturer')]);
                apply_filters('propel_ga4_fire_event', 'brand');

                $this->analytics->setData($this->data);
                apply_filters('propel_ga4_fire_event', 'view_brand');
                apply_filters('propel_ga4_print_data', 'view_brand');
            }
        }

        return ob_get_clean();
    }

    public function brand_listing_content($applied_filters = [], $is_ajax = false)
    {
        ob_start();

        if (!$applied_filters || !sizeof($applied_filters)) {
            $applied_filters = PropellerUtils::sanitize($_REQUEST);
        }

        $filters_applied = $this->process_filters($applied_filters);
        $qry_params = $this->build_search_arguments($filters_applied);

        $term = isset($applied_filters['manufacturers']) ? $applied_filters['manufacturers'] : get_query_var('manufacturers');
        $term = wp_unslash($term);

        if (!empty($term))
            $qry_params['manufacturers'] = [$term];

        require $this->load_template('partials', '/other/propeller-brand-listing-content.php');

        return ob_get_clean();
    }

    public function product_slider($atts = [], $content = null)
    {
        $this->shortcode_atts['language'] = PROPELLER_LANG;

        $arguments = [];

        foreach ($this->shortcode_atts as $key => $val) {
            if (isset($atts[strtolower($key)]) && !empty($atts[strtolower($key)]))
                $arguments[$key] = $atts[strtolower($key)];
            else
                $atts[$key] = $val;
        }

        // var_dump($atts);

        $data_attrs = [];

        foreach ($atts as $key => $value) {
            if (!empty($value))
                $data_attrs[$key] = $value;
        }

        $slider_id = PropellerHelper::random_string();

        $slider_template = $this->load_template('partials', '/other/propeller-product-slider.php');

        $do_search = true;

        if (isset($arguments['type']) && $arguments['type'] != '') {
            switch ($arguments['type']) {
                case 'recently_viewed':
                    $slider_template = $this->load_template('partials', '/other/propeller-recent-slider.php');

                    $do_search = false;

                    add_action('wp_enqueue_scripts', function () {
                        wp_enqueue_style('slick_theme_css', $this->assets_dir . '/css/lib/slick-theme.css', array(), null, 'all');
                        wp_enqueue_style('slick_css', $this->assets_dir . '/css/lib/slick.css', array(), null, 'all');
                    });

                    break;
                default:
                    break;
            }
        }

        $no_results = false;
        $products = [];

        if (isset($arguments['productIds']) && !empty($arguments['productIds']) && is_string($arguments['productIds']) && str_contains($arguments['productIds'], ','))
            $arguments['productIds'] = explode(',', $arguments['productIds']);

        if (isset($arguments['clusterIds']) && !empty($arguments['clusterIds']) && is_string($arguments['clusterIds']) && str_contains($arguments['clusterIds'], ','))
            $arguments['clusterIds'] = explode(',', $arguments['clusterIds']);

        if ($do_search) {
            $qry_params = $this->build_search_arguments($arguments);

            $products_data = $this->get_slider_products($qry_params);

            foreach ($products_data->items as $product) {
                if (!count($product->slug))
                    continue;

                if ($product->class == ProductClass::Product)
                    $products[] = new Product($product);
                if ($product->class == ProductClass::Cluster)
                    $products[] = new Cluster($product, false);
            }
        } else
            $no_results = true;

        ob_start();

        require $slider_template;

        return ob_get_clean();
    }

    public function load_slider_products($arguments)
    {
        $products = [];

        $qry_params = $this->build_search_arguments($arguments);

        $products_data = $this->get_slider_products($qry_params);

        foreach ($products_data->items as $product) {
            if (!count($product->slug) || ($product->class == ProductClass::Product && $product->status == 'N'))
                continue;

            if ($product->class == ProductClass::Product)
                $products[] = new Product($product);
            if ($product->class == ProductClass::Cluster)
                $products[] = new Cluster($product, false);
        }

        ob_start();

        require $this->load_template('partials', '/other/propeller-product-slider-items.php');

        $content = ob_get_clean();

        return $content;
    }

    public function get_recently_viewed_products($arguments)
    {
        $products = [];

        $qry_params = $this->build_search_arguments($arguments);

        $products_data = $this->get_slider_products($qry_params);

        foreach ($products_data->items as $product) {
            if (!count($product->slug) || ($product->class == ProductClass::Product && $product->status == 'N'))
                continue;

            if ($product->class == ProductClass::Product)
                $products[] = new Product($product);
            if ($product->class == ProductClass::Cluster)
                $products[] = new Cluster($product, false);
        }

        ob_start();

        require $this->load_template('partials', '/other/propeller-recent-viewed-products.php');

        $content = ob_get_clean();

        return $content;
    }

    /**
     * Temporary function, checks if /product/$slug is product or cluster
     */
    private function check_product($slug, $productId = null)
    {
        $class = null;

        $product_gql = $this->model->check_product(
            $productId
                ? ['productId' => (int) $productId, 'language' => PROPELLER_LANG]
                : ['slug' => $slug, 'language' => PROPELLER_LANG]
        );

        $product_check_response = $this->query($product_gql, 'product', false, false);

        if (isset($product_check_response->class))
            $class = $product_check_response->class;
        else {
            $cluster_gql = $this->model->check_cluster(
                $productId
                    ? ['clusterId' => (int) $productId, 'language' => PROPELLER_LANG]
                    : ['slug' => $slug, 'language' => PROPELLER_LANG]
            );

            $cluster_check_response = $this->query($cluster_gql, 'cluster', false, false);

            if (isset($cluster_check_response->class))
                $class = $cluster_check_response->class;
        }

        return $class;
    }

    private function check_product_language($slug, $productId = null, $type = 'product')
    {
        $language = PROPELLER_LANG;

        $company_id = null;
        $contact_id = null;
        $customer_id = null;

        if (UserController::is_propeller_logged_in()) {
            if (UserController::is_contact())
                $company_id = UserController::get_company()->companyId;
            else if (UserController::is_customer())
                $customer_id = UserController::user()->customerId;
        }

        $gql = $this->model->check_product_language($slug, $productId, $type, $language, $company_id, $contact_id, $customer_id);

        $response = $this->query($gql, $type);

        $return = new stdClass();

        if (is_object($response) && count($response->slugs)) {
            $found = array_filter($response->slugs, function ($obj) use ($language) {
                return strtolower($obj->language) == strtolower($language);
            });

            if (!count($found)) {
                $return->exists = false;


                $default_lang = PROPELLER_DEFAULT_LOCALE;

                if (strpos($default_lang, '_'))
                    $default_lang = explode('_', $default_lang)[1];

                $default_found = array_filter($response->slugs, function ($obj) use ($default_lang) {
                    return strtolower($obj->language) == strtolower($default_lang);
                });

                if (count($default_found))
                    $return->languages = [current($default_found)];
                else
                    $return->languages = $response->slugs;
            } else
                $return->exists = true;
        } else {
            $return->exists = false;
        }

        return $return;
    }

    public function get_product_default_lang_url($language, $original_url)
    {
        if (class_exists('TRP_Translate_Press')) {
            $trp = TRP_Translate_Press::get_trp_instance();
            $url_converter = $trp->get_component('url_converter');

            // It's recommended to keep third parameter of the get_url_for_language() an empty string.
            $url = $url_converter->get_url_for_language($language, $original_url, '');

            return $url;
        }

        return null;
    }

    public function get_product($slug, $productId = null, $args = [])
    {
        $product_data = $this->check_product_language($slug, $productId, 'product');

        $company_id = null;
        $contact_id = null;
        $customer_id = null;

        if (UserController::is_propeller_logged_in()) {
            if (UserController::is_contact())
                $company_id = UserController::get_company()->companyId;
            else if (UserController::is_customer())
                $customer_id = UserController::user()->customerId;
        }

        if ($product_data->exists) {
            $gql = $this->model->get_product(
                $productId
                    ? ['productId' => (int) $productId, 'language' => PROPELLER_LANG]
                    : ['slug' => $slug, 'language' => PROPELLER_LANG],
                Media::get([
                    'name' => MediaImagesType::LARGE
                ], MediaType::IMAGES),
                [],
                PROPELLER_LANG,
                $company_id,
                $contact_id,
                $customer_id
            );

            // var_dump($gql->query);
            // var_dump(json_encode($gql->variables));

            $product_data = $this->query($gql, $this->type);


            return $product_data;
        } else {
            return $product_data;
        }
    }

    public function get_cluster($slug, $clusterId = null, $args = [])
    {
        $type = 'cluster';
        $data = null;
        $cluster_data = $this->check_product_language($slug, $clusterId, 'cluster');

        if ($clusterId) {
            $cluster_transient = $this->cluster_cache_key($clusterId);

            $clusterId = (int) $clusterId;

            if (false !== ($data = CacheController::get($cluster_transient))) {
                $data->exists = $cluster_data->exists;

                $fav_lists = $this->load_cluster_favorite_lists($clusterId);

                if (!is_null($fav_lists))
                    $data->favoriteLists = $fav_lists->favoriteLists;

                return $data;
            }
        }

        if ($cluster_data->exists) {
            $attrs_gql = $this->model->get_cluster_attributes($clusterId
                ? ['clusterId' => (int) $clusterId, 'language' => PROPELLER_LANG]
                : ['slug' => $slug, 'language' => PROPELLER_LANG], PROPELLER_LANG);

            $attr_data = $this->query($attrs_gql, $type);

            $attr_names = [];
            $attr_offset = 12;

            if (isset($attr_data->config) && isset($attr_data->config->settings) && count($attr_data->config->settings)) {
                foreach ($attr_data->config->settings as $dd)
                    $attr_names[] = $dd->name;
            }

            $attr_offset = count($attr_names);

            $gql = $this->model->get_cluster(
                $clusterId
                    ? ['clusterId' => (int) $clusterId, 'language' => PROPELLER_LANG]
                    : ['slug' => $slug, 'language' => PROPELLER_LANG],
                count($attr_names)
                    ? [
                        'offset' => $attr_offset,
                        'attributeDescription' => [
                            'names' => $attr_names
                        ]
                    ]
                    : [],
                Media::get([
                    'name' => MediaImagesType::LARGE
                ], MediaType::IMAGES),
                PROPELLER_LANG
            );

            // var_dump($gql->query);
            // var_dump(json_encode($gql->variables));

            // die;

            $data = $this->query($gql, $type);

            $data->exists = $cluster_data->exists;

            $this->preserve_cluster($clusterId, $data);

            return $data;
        } else {
            return $cluster_data;
        }
    }

    public function get_products($qry_params, $is_ajax = false)
    {
        $type = 'category';

        if ($is_ajax)
            $qry_params = $this->build_search_arguments($qry_params);

        if (!isset($qry_params['language']))
            $qry_params['language'] = PROPELLER_LANG;
        if (!isset($qry_params['page']))
            $qry_params['page'] = 1;
        if (!isset($qry_params['offset']))
            $qry_params['offset'] = intval(PROPELLER_DEFAULT_OFFSET);
        if (!isset($qry_params['statuses']))
            $qry_params['statuses'] = ["A", "P", "T", "S"];
        if (!isset($qry_params['hidden']))
            $qry_params['hidden'] = false;

        if (UserController::is_propeller_logged_in()) {
            if (UserController::is_contact() && SessionController::has(PROPELLER_CONTACT_COMPANY_ID)) {
                $qry_params['companyId'] = SessionController::get(PROPELLER_CONTACT_COMPANY_ID);
                $qry_params['userId'] = SessionController::get(PROPELLER_USER_DATA)->userId;
            } else if (UserController::is_customer())
                $qry_params['userId'] = SessionController::get(PROPELLER_USER_DATA)->userId;
        }
        else
            $qry_params['userId'] = intval(PROPELLER_ANONYMOUS_USER);

        $qry_params['searchFields'] = [
            [
                'fieldNames' => [
                    "NAME",
                    "KEYWORDS",
                    "SKU",
                    "CUSTOM_KEYWORDS"
                ],
                'boost' => 5
            ],
            [
                'fieldNames' => [
                    "DESCRIPTION",
                    "MANUFACTURER",
                    "MANUFACTURER_CODE",
                    "EAN_CODE",
                    "BAR_CODE",
                    "CLUSTER_ID",
                    "CUSTOM_KEYWORDS",
                    "PRODUCT_ID",
                    "SHORT_DESCRIPTION",
                    "SUPPLIER",
                    "SUPPLIER_CODE"
                ],
                'boost' => 1
            ]
        ];

        $images_fragment = Media::get([
            'name' => MediaImagesType::MEDIUM,
            'offset' => 1
        ], MediaType::IMAGES);

        $filters_args = [
            'isSearchable' => true
        ];

        $gql = $this->model->get_products(
            $qry_params,
            $filters_args,
            $images_fragment,
            PROPELLER_LANG
        );

        // var_dump($gql);
        // var_dump(json_encode($gql->variables));

        return $this->query($gql, $type)->products;
    }

    public function get_slider_products($qry_params, $is_ajax = false)
    {
        $type = 'products';

        if (!isset($qry_params['language']))
            $qry_params['language'] = PROPELLER_LANG;
        if (!isset($qry_params['statuses']))
            $qry_params['statuses'] = ["A", "P", "T", "S"];
        if (!isset($qry_params['hidden']))
            $qry_params['hidden'] = false;

        if (UserController::is_propeller_logged_in()) {
            if (UserController::is_contact() && SessionController::has(PROPELLER_CONTACT_COMPANY_ID)) {
                $qry_params['companyId'] = SessionController::get(PROPELLER_CONTACT_COMPANY_ID);
                $qry_params['userId'] = SessionController::get(PROPELLER_USER_DATA)->userId;
            } else if (UserController::is_customer())
                $qry_params['userId'] = SessionController::get(PROPELLER_USER_DATA)->userId;
        }
        // No anonymous userId here: the bare `products` root rejects it with
        // "Unauthorized use of userId", unlike the category.products the catalog
        // and search queries use.

        $images_fragment = Media::get([
            'name' => MediaImagesType::MEDIUM,
            'offset' => 1
        ], MediaType::IMAGES);

        $gql = $this->model->get_slider_products(
            $qry_params,
            $images_fragment,
            PROPELLER_LANG
        );

        $products_data = $this->query($gql, $type);

        // All three callers read ->items directly, and query() can return an error
        // array or a string. The error is already in propel-errors.log by now.
        return is_object($products_data) && isset($products_data->items)
            ? $products_data
            : (object) ['items' => []];
    }

    public function global_search_products($qry_params, $is_ajax = false)
    {
        $type = 'category';

        $qry_params = $this->build_search_arguments($qry_params);

        if (!isset($qry_params['language']))
            $qry_params['language'] = PROPELLER_LANG;
        if (!isset($qry_params['statuses']))
            $qry_params['statuses'] = ["A", "P", "T", "S"];
        if (!isset($qry_params['hidden']))
            $qry_params['hidden'] = false;
        if (!isset($qry_params['sortInputs']))
            $qry_params['sortInputs'] = [
                'field' => 'RELEVANCE',
                'order' => PROPELLER_DEFAULT_SORT_DIRECTION
            ];

        if (UserController::is_propeller_logged_in()) {
            if (UserController::is_contact() && SessionController::has(PROPELLER_CONTACT_COMPANY_ID)) {
                $qry_params['companyId'] = SessionController::get(PROPELLER_CONTACT_COMPANY_ID);
                $qry_params['userId'] = SessionController::get(PROPELLER_USER_DATA)->userId;
            } else if (UserController::is_customer())
                $qry_params['userId'] = SessionController::get(PROPELLER_USER_DATA)->userId;
        }
        else
            $qry_params['userId'] = intval(PROPELLER_ANONYMOUS_USER);

        $qry_params['searchFields'] = [
            [
                'fieldNames' => [
                    "NAME",
                    "KEYWORDS",
                    "SKU",
                    "CUSTOM_KEYWORDS"
                ],
                'boost' => 5
            ],
            [
                'fieldNames' => [
                    "DESCRIPTION",
                    "MANUFACTURER",
                    "MANUFACTURER_CODE",
                    "EAN_CODE",
                    "BAR_CODE",
                    "CLUSTER_ID",
                    "CUSTOM_KEYWORDS",
                    "PRODUCT_ID",
                    "SHORT_DESCRIPTION",
                    "SUPPLIER",
                    "SUPPLIER_CODE"
                ],
                'boost' => 1
            ]
        ];

        $images_fragment = Media::get([
            'name' => MediaImagesType::SMALL,
            'offset' => 1
        ], MediaType::IMAGES);

        $searchGql = $this->model->global_search_products(
            $qry_params,
            $images_fragment,
            PROPELLER_LANG
        );

        // var_dump($searchGql->query);
        // var_dump(json_encode($searchGql->variables));

        $response = $this->query($searchGql, $type)->products;

        return $response;
    }

    public function preserve_recently_viewed($class_with_id)
    {
        $cookie = $this->get_cookie(PROPELLER_RECENT_PRODS_COOKIE);
        $products = [];

        if ($cookie)
            $products = explode(',', $cookie);

        if (!in_array($class_with_id, $products))
            array_unshift($products, $class_with_id);

        if (sizeof($products) > 12)
            array_pop($products);

        // Only when it changed. Re-sending an identical cookie makes every repeat view
        // emit a Set-Cookie, which stops a full-page cache storing the page.
        $value = implode(',', $products);

        if ($value !== (string) $cookie)
            $this->set_cookie(PROPELLER_RECENT_PRODS_COOKIE, $value);
    }

    public function preserve_cluster($clusterId, $data)
    {
        $cluster_transient = $this->cluster_cache_key($clusterId);

        if (false === CacheController::get($cluster_transient))
            CacheController::set($cluster_transient, $data, 30 * MINUTE_IN_SECONDS);
    }

    public function get_product_codes($product_ids, $is_quickorder = false)
    {
        $gql = $this->model->get_product_codes($product_ids);

        return $this->query($gql, 'products');
    }
}

/*

$total_products = count($product->products);
        $unavailable_products = 0;
        $not_orderable_products = 0;

        foreach ($product->products as $cluster_product) {
            if ($cluster_product->status == ProductStatus::N)
                $unavailable_products++;
            if ($cluster_product->orderable == 'N')
                $not_orderable_products++;
        }

        var_dump(count($product->products));
        var_dump($total_products);
        var_dump($unavailable_products);
        var_dump($not_orderable_products);

        $cluster_unavailable = ($unavailable_products + $not_orderable_products) >= $total_products;

*/