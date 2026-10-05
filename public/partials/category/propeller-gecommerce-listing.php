<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use Propeller\Includes\Controller\PageController;
use Propeller\Includes\Controller\UserController;
use Propeller\Includes\Enum\PageType;
use Propeller\Includes\Enum\ProductClass;
use Propeller\Includes\Object\Product;

// Built as an array and encoded. The hand-written version placed separator
// commas from the loop index, so a skipped product left a dangling comma and
// invalidated the whole document; it also reported numberOfItems as the input
// count rather than the number actually emitted.
$propel_listing_items = [];
$propel_show_offers   = !(!UserController::is_propeller_logged_in() && PROPELLER_WP_SEMICLOSED_PORTAL);

foreach ($products as $product) {
    if ($product->class == ProductClass::Cluster)
        $product = new Product($product->defaultProduct);

    // A cluster's defaultProduct can arrive as little as a productId, which gives
    // an entry with no name and no URL. Skip it rather than emit an invalid one.
    if (!$product || empty($product->slug[0]->value) || empty($product->name[0]->value))
        continue;

    // Evaluated after the reassignment above, matching the previous behaviour.
    $propel_item_url = stripcslashes(
        $obj->buildUrl(
            PageController::get_slug(($product->class ?? '') == ProductClass::Cluster ? PageType::CLUSTER_PAGE : PageType::PRODUCT_PAGE),
            $product->slug[0]->value,
            $product->urlId
        )
    );

    $propel_item = [
        '@type'       => 'Product',
        'name'        => $product->name[0]->value,
        'url'         => $propel_item_url,
        'image'       => $product->has_images() ? stripcslashes($product->images[0]->images[0]->url) : $obj->assets_url . '/img/no-image.webp',
        'description' => isset($product->description[0]->value) ? wp_strip_all_tags(trim(preg_replace('/\s+/', ' ', $product->description[0]->value))) : '',
        'sku'         => $product->sku,
        'productId'   => $product->productId,
        'category'    => isset($product->category->name[0]->value) ? $product->category->name[0]->value : '',
        'brand'       => [
            '@type' => 'Brand',
            'name'  => $product->manufacturer,
        ],
    ];

    // The listing query does not select manufacturerCode, so on most sites this is
    // simply absent; an mpn of null is worse structured data than no mpn.
    if (isset($product->manufacturerCode))
        $propel_item['mpn'] = $product->manufacturerCode;

    if ($propel_show_offers && isset($product->price))
        $propel_item['offers'] = [
            '@type'         => 'Offer',
            'url'           => $propel_item_url,
            'priceCurrency' => 'EUR',
            'price'         => number_format((float) $product->price->net, 2, '.', ''),
            'itemCondition' => 'https://schema.org/NewCondition',
            'availability'  => 'https://schema.org/' . (isset($product->inventory->totalQuantity) && $product->inventory->totalQuantity > 0 ? 'InStock' : 'OutOfStock'),
        ];

    $propel_listing_items[] = [
        '@type'    => 'ListItem',
        'position' => count($propel_listing_items) + 1,
        'item'     => $propel_item,
    ];
}

wp_print_inline_script_tag(
    wp_json_encode([
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'numberOfItems'   => count($propel_listing_items),
        'itemListElement' => $propel_listing_items,
    ]),
    ['type' => 'application/ld+json']
);
