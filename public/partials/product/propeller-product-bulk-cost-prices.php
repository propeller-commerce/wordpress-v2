<?php
if (! defined('ABSPATH')) exit;

use Propeller\PropellerHelper;

/**
 * Bulk prices as selectable cards. Tiers are resolved in
 * ProductController::get_bulk_cost_tiers(); $bulk_tiers is always at least two.
 */
?>
<div class="bulk-prices-wrapper bulk-cost-prices-wrapper d-none d-md-block">
    <div class="row bulk-prices g-3">
        <?php foreach ($bulk_tiers as $tier) { ?>
            <div class="col-6 col-md-4">
                <div class="bulk-price-card"
                    data-min="<?php echo esc_attr($tier['from']); ?>"
                    data-max="<?php echo esc_attr($tier['to']); ?>"
                    role="button"
                    tabindex="0">
                    <div class="bulk-price-qty">
                        <?php if ($tier['is_base']) {
                            echo esc_html(__('Per piece', 'propeller-ecommerce-v2'));
                        } else {
                            /* translators: %s: minimum quantity of the price tier */
                            echo esc_html(sprintf(__('from %s pcs', 'propeller-ecommerce-v2'), $tier['from']));
                        } ?>
                    </div>
                    <div class="bulk-price-value">
                        <span class="price"><span class="symbol"><?php echo esc_html(PropellerHelper::currency()); ?>&nbsp;</span><?php echo esc_html(PropellerHelper::formatPrice($tier['price'])); ?></span>
                        <?php if ($tier['percent'] !== null && round($tier['percent'], 1) != 0) { ?>
                            <span class="bulk-price-discount <?php echo esc_attr($tier['percent'] > 0 ? 'is-saving' : 'is-increase'); ?>">
                                <?php echo esc_html(($tier['percent'] > 0 ? '-' : '+') . PropellerHelper::formatPrice(abs($tier['percent'])) . '%'); ?>
                            </span>
                        <?php } ?>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>
