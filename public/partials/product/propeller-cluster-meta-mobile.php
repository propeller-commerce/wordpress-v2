<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use Propeller\Includes\Controller\PageController;
use Propeller\Includes\Enum\PageType;

?>
<div class="product-meta d-flex d-md-none">
    <?php if ($cluster->category) { ?>
        <span class="product-category"><a href="<?php echo esc_url($obj->buildUrl(PageController::get_slug(PageType::CATEGORY_PAGE), $cluster->category->slug[0]->value, $cluster->category->urlId)); ?>"><?php echo esc_html($cluster->category->name[0]->value); ?></a></span>
    <?php } ?>

    <span class="product-code"><?php echo esc_html( __('SKU', 'propeller-ecommerce-v2') ); ?>: <?php if (!empty($cluster->code)) echo esc_html($cluster->code);
                                                                                    else echo esc_html($cluster_product->sku); ?></span>
    <input type="hidden" id="productId" value="<?php echo esc_attr($cluster_product->productId); ?>">
</div>