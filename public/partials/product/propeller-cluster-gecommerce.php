<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use Propeller\Includes\Controller\PageController;
use Propeller\Includes\Controller\UserController;
use Propeller\Includes\Enum\PageType;

if ($cluster->has_slug()) {
    // Built as an array and encoded. The hand-written version emitted invalid
    // JSON whenever an optional block was skipped - a missing manufacturer left
    // a double comma before "offers", and skipping both brand and offers left a
    // trailing comma. Array keys cannot produce either.
    $propel_cluster_url = $obj->buildUrl(PageController::get_slug(PageType::CLUSTER_PAGE), $cluster->get_slug(), $cluster->urlId);

    $propel_cluster_jsonld = [
        '@context'    => 'https://schema.org/',
        '@type'       => 'Product',
        'name'        => $cluster->name[0]->value,
        'url'         => $propel_cluster_url,
        'image'       => $cluster_product->has_images() ? $cluster_product->images[0]->images[0]->url : $obj->assets_url . '/img/no-image.webp',
        'description' => wp_strip_all_tags($cluster->description[0]->value ?? ''),
    ];

    if (isset($cluster_product->manufacturerCode))
        $propel_cluster_jsonld['mpn'] = $cluster_product->manufacturerCode;

    $propel_cluster_jsonld['sku']       = $cluster->code ?: $cluster_product->sku;
    $propel_cluster_jsonld['productId'] = $cluster->clusterId;

    if (isset($cluster->category) && $cluster->category)
        $propel_cluster_jsonld['category'] = $cluster->category->name[0]->value;

    if (isset($cluster_product->manufacturer))
        $propel_cluster_jsonld['brand'] = [
            '@type' => 'Brand',
            'name'  => $cluster_product->manufacturer,
        ];

    if (!(!UserController::is_propeller_logged_in() && PROPELLER_WP_SEMICLOSED_PORTAL))
        $propel_cluster_jsonld['offers'] = [
            '@type'         => 'Offer',
            'url'           => $propel_cluster_url,
            'priceCurrency' => 'EUR',
            'price'         => number_format((float) $cluster_product->price->net, 2, '.', ''),
            'itemCondition' => 'https://schema.org/NewCondition',
            'availability'  => 'https://schema.org/' . (!empty($cluster_product->inventory) && $cluster_product->inventory->totalQuantity > 0 ? 'InStock' : 'OutOfStock'),
        ];

    wp_print_inline_script_tag(wp_json_encode($propel_cluster_jsonld), ['type' => 'application/ld+json']);
}
