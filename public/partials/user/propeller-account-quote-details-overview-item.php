<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use Propeller\Includes\Controller\PageController;
use Propeller\Includes\Enum\PageType;
use Propeller\PropellerHelper;
?>

<div class="order-product-item">
    <div class="row g-0 align-items-start">
        <div class="col-2 col-md-2 col-lg-1 px-22 product-image">
            <?php if (!is_null($item->product)) { ?> 
                <?php if (is_object($item->product->cluster)) { ?>
                    <a href="<?php echo esc_url($obj->buildUrl(PageController::get_slug(PageType::CLUSTER_PAGE), $item->product->cluster->slug[0]->value, $item->product->cluster->urlId)); ?>">
                <?php } else { ?>
                    <a href="<?php echo esc_url($obj->buildUrl(PageController::get_slug(PageType::PRODUCT_PAGE), $item->product->slug[0]->value, $item->product->urlId)); ?>">
                <?php } ?>
                        <img class="img-fluid"
                            loading="lazy"
                            src="<?php echo esc_url($item->product->has_images() ? $item->product->images[0]->images[0]->url : $obj->assets_url . '/img/no-image-card.webp'); ?>"
                            alt="<?php echo esc_attr($item->product->name[0]->value); ?>">
                    </a>
            <?php } else { ?>
                <img class="img-fluid"
                    loading="lazy"
                    src="<?php echo esc_url($obj->assets_url . '/img/no-image-card.webp'); ?>"
                    alt="<?php echo esc_attr($item->name); ?>">
            <?php } ?>
        </div>
        <div class="col-10 col-md-4 col-lg-5 pe-5 product-description">
            <?php if (!is_null($item->product)) { ?> 
                <?php if (is_object($item->product->cluster)) { ?>
                    <a class="product-name" href="<?php echo esc_url($obj->buildUrl(PageController::get_slug(PageType::CLUSTER_PAGE), $item->product->cluster->slug[0]->value, $item->product->cluster->urlId)); ?>">
                <?php } else { ?>
                    <a class="product-name" href="<?php echo esc_url($obj->buildUrl(PageController::get_slug(PageType::PRODUCT_PAGE), $item->product->slug[0]->value, $item->product->urlId)); ?>">
                <?php } ?>
                    <?php echo esc_html($item->product->name[0]->value); ?>
                </a>
            <?php } else { ?> 
                <?php echo esc_html($item->name); ?>
            <?php } ?>
            <div class="product-sku">
                <?php echo esc_html(__('SKU', 'propeller-ecommerce-v2')); ?>: <?php echo esc_html($item->sku); ?>
            </div>

            <?php echo !is_null($item->product) ? esc_html(apply_filters('propel_product_surcharges', $item->product)) : ''; ?>
        </div>
        <!-- <div class="col-5 col-md-3 reference">
            <?php echo esc_html($item->notes); ?>
        </div> -->
        <div class="offset-2 offset-md-0 col-2 col-md-2 order-3">
            <div class="d-block d-md-none label-title"><?php echo esc_html(__('Quantity', 'propeller-ecommerce-v2')); ?></div>
            <span class="product-quantity"><?php echo esc_html($item->quantity); ?></span>
        </div>
        <div class="col-3 col-md-2 order-discount order-4">
            <div class="d-block d-md-none label-title"><?php echo esc_html(__('Discount', 'propeller-ecommerce-v2')); ?></div>
            <?php if ($item->discount > 0) { ?>
                <span class="discount">
                    <?php echo esc_html(PropellerHelper::currency()); ?>&nbsp;<?php echo esc_html(PropellerHelper::formatPrice($item->discount * $item->quantity)); ?>
                    <?php
                        // The percentage comes from the line's own prices, so it does not need
                        // $item->product at all - a hidden product carries no catalog price, but
                        // the line still has originalPrice. Gate on originalPrice because
                        // percentage_from_price() divides by it, and 0 is fatal on PHP 8.
                        echo $item->originalPrice > 0 ? esc_html('(' . PropellerHelper::percentage_from_price($item->price, $item->originalPrice) . '%)') : '';
                    ?>
                </span>
            <?php } else if ($item->price < $item->originalPrice) { ?>
                <span class="discount">
                    <?php echo esc_html(PropellerHelper::currency()); ?>&nbsp;<?php echo esc_html(PropellerHelper::formatPrice($item->originalPrice - $item->price)); ?>
                    <?php echo $item->originalPrice > 0 ? esc_html('(' . PropellerHelper::percentage_from_price($item->price, $item->originalPrice) . '%)') : ''; ?>
                </span>
            <?php } ?>
        </div>
        <div class="col-3 col-md-2 price-per-item order-5 text-end">
            <div class="d-block d-md-none label-title"><?php echo esc_html(__('Price', 'propeller-ecommerce-v2')); ?></div>
            <span class="price"><span class="symbol"><?php echo esc_html(PropellerHelper::currency()); ?>&nbsp;</span>
                <?php echo esc_html(PropellerHelper::formatPrice($item->priceTotal)); ?>
            </span>
        </div>


    </div>
</div>