<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$has_shipments = is_array($order->shipments) && count($order->shipments);
?>
<div class="order-headers d-none d-md-flex">
    <div class="row w-100 g-0 align-items-center">
        <div class="col-md-7 description">
            <?php echo esc_html(__('Products', 'propeller-ecommerce-v2')); ?>
        </div>
        <div class="col-md-2 quantity">
            <?php echo esc_html(__('Quantity', 'propeller-ecommerce-v2')); ?>
        </div>
        <div class="<?php echo $has_shipments ? 'col-md-1' : 'col-md-3'; ?> price-per-item text-end">
            <?php echo esc_html(__('Price', 'propeller-ecommerce-v2')); ?>
        </div>
        <?php if ($has_shipments) { ?>
            <div class="col-md-2 status text-end">
                <?php echo esc_html(__('Status', 'propeller-ecommerce-v2')); ?>
            </div>
        <?php } ?>
    </div>
</div>
