<?php
if (! defined('ABSPATH')) exit;

use Propeller\Includes\Controller\UserController;

$applied_stock = isset($_REQUEST['stock']) && is_array($_REQUEST['stock']) ? $_REQUEST['stock'] : [];
$is_active = isset($applied_stock['min']) && $applied_stock['min'] !== '';
$applied_min = $is_active ? max(1, (int) $applied_stock['min']) : 1;
?>
<?php if (!(!UserController::is_propeller_logged_in() && PROPELLER_WP_SEMICLOSED_PORTAL)) { ?>
    <div class="filter" id="stock_filter_container">
        <button class="btn-filter" type="button" href="#filterForm_stock" data-bs-toggle="collapse" aria-expanded="<?php echo esc_attr($expanded ? 'true' : 'false'); ?>" aria-controls="filterForm_stock">
            <span><?php echo esc_html(__('Availability', 'propeller-ecommerce-v2')); ?></span>
        </button>
        <div class="text-filter collapse <?php echo esc_html((bool) $expanded ? 'show' : ''); ?>" id="filterForm_stock">
            <form method="get" class="filterForm" id="filterForm_stock_form">
                <input type="hidden" name="prop_value" value="<?php echo esc_attr($this->slug); ?>" />
                <input type="hidden" name="prop_name" value="<?php echo esc_attr($this->prop); ?>" />
                <input type="hidden" name="action" value="<?php echo esc_attr($this->action); ?>" />

                <div class="form-check stock-toggle-group" role="group" aria-label="<?php echo esc_attr(__('Availability', 'propeller-ecommerce-v2')); ?>">
                    <button type="button"
                        class="btn stock-toggle-btn <?php echo $is_active ? '' : 'active'; ?>"
                        data-stock-state="all"
                        aria-pressed="<?php echo esc_attr($is_active ? 'false' : 'true'); ?>">
                        <?php echo esc_html(__('All products', 'propeller-ecommerce-v2')); ?>
                    </button>
                    <button type="button"
                        class="btn stock-toggle-btn <?php echo $is_active ? 'active' : ''; ?>"
                        data-stock-state="in-stock"
                        aria-pressed="<?php echo esc_attr($is_active ? 'true' : 'false'); ?>">
                        <?php echo esc_html(__('In stock', 'propeller-ecommerce-v2')); ?>
                    </button>
                </div>

                <div class="stock-quantity-wrapper <?php echo $is_active ? '' : 'd-none'; ?>">
                    <span class="stock-quantity-label"><?php echo esc_html(__('at least', 'propeller-ecommerce-v2')); ?></span>
                    <div class="input-group input-group-sm stock-quantity-stepper">
                        <button type="button" class="btn btn-stock-quantity" data-type="minus" aria-label="<?php echo esc_attr(__('Decrease', 'propeller-ecommerce-v2')); ?>">&minus;</button>
                        <input type="number"
                            name="stock[min]"
                            class="form-control form-control-sm stock-quantity-input"
                            value="<?php echo esc_attr($applied_min); ?>"
                            min="1"
                            step="1"
                            <?php echo $is_active ? '' : 'disabled'; ?>>
                        <button type="button" class="btn btn-stock-quantity" data-type="plus" aria-label="<?php echo esc_attr(__('Increase', 'propeller-ecommerce-v2')); ?>">+</button>
                    </div>
                    <span class="stock-quantity-unit"><?php echo esc_html(__('pcs', 'propeller-ecommerce-v2')); ?></span>
                </div>
            </form>
        </div>
    </div>
<?php } ?>
