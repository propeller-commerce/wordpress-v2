<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use Propeller\Includes\Controller\PageController;
use Propeller\Includes\Controller\UserController;
use Propeller\Includes\Enum\PageType;

// Built as an array and encoded, rather than hand-written JSON with escaped
// interpolation. wp_json_encode() handles quoting, so the manual
// str_replace('"', '\"', ...) guards this template used to need are gone.
$propel_product_jsonld = [
    '@context'    => 'https://schema.org/',
    '@type'       => 'Product',
    'name'        => $product->name[0]->value,
    'url'         => stripcslashes($obj->buildUrl(PageController::get_slug(PageType::PRODUCT_PAGE), $product->slug[0]->value, $product->urlId)),
    'image'       => $product->has_images() ? $product->images[0]->images[0]->url : $obj->assets_url . '/img/no-image.webp',
    'description' => wp_strip_all_tags(trim(preg_replace('/\s+/', ' ', $product->description[0]->value ?? ''))),
    'mpn'         => $product->manufacturerCode,
    'sku'         => $product->sku,
    'productId'   => $product->productId,
    'category'    => isset($product->category->name[0]->value) ? wp_strip_all_tags($product->category->name[0]->value) : '',
    'brand'       => [
        '@type' => 'Brand',
        'name'  => $product->manufacturer,
    ],
];

if (!(!UserController::is_propeller_logged_in() && PROPELLER_WP_SEMICLOSED_PORTAL) && isset($product->price)) {
    $propel_product_jsonld['offers'] = [
        '@type'         => 'Offer',
        'url'           => $obj->buildUrl(PageController::get_slug(PageType::PRODUCT_PAGE), $product->slug[0]->value, $product->urlId),
        'priceCurrency' => 'EUR',
        'price'         => number_format((float) $product->price->net, 2, '.', ''),
        'itemCondition' => 'https://schema.org/NewCondition',
        'availability'  => 'https://schema.org/' . (!empty($product->inventory) && $product->inventory->totalQuantity > 0 ? 'InStock' : 'OutOfStock'),
    ];
}

wp_print_inline_script_tag(wp_json_encode($propel_product_jsonld), ['type' => 'application/ld+json']);
