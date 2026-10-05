<?php
if (! defined('ABSPATH')) exit;

use Propeller\Includes\Enum\ShipmentStatus;
use Propeller\PropellerHelper;

$has_shipments = is_array($item->shipments) && count($item->shipments);
$statuses = $has_shipments ? $item->shipment_statuses() : [];
?>
<div class="order-cluster-items">
    <div class="row g-0">
        <div class="col-10 col-md-5 col-lg-6 pe-5 product-description offset-2 offset-lg-1">
            <?php // Hidden product: the line still has its own name. ?>
            <?php echo esc_html(is_null($item->product) ? $item->name : $item->product->get_name()); ?>
        </div>
        <div class="offset-2 offset-md-0 col-2 col-md-2 order-3">
            <div class="d-block d-md-none label-title"><?php echo esc_html(__('Quantity', 'propeller-ecommerce-v2')); ?></div>
            <span class="product-quantity"><?php echo esc_html($item->quantity); ?></span>
        </div>
        <div class="<?php echo $has_shipments ? 'col-3 col-md-1' : 'col-3'; ?> price-per-item order-5 text-end">
            <div class="d-block d-md-none label-title"><?php echo esc_html(__('Price', 'propeller-ecommerce-v2')); ?></div>
            <span class="price"><span class="symbol"><?php echo esc_html(PropellerHelper::currency()); ?>&nbsp;</span>
                <?php echo esc_html(PropellerHelper::formatPrice($item->priceTotal)); ?>
            </span>
        </div>
        <?php if ($has_shipments) { ?>
            <div class="col-3 col-md-2 order-last product-status text-end">
                <div class="d-block d-md-none label-title"><?php echo esc_html(__('Status', 'propeller-ecommerce-v2')); ?></div>
                <?php if (count($statuses)) { ?>
                    <?php foreach ($statuses as $status) { ?>
                        <span class="shipment-status shipment-<?php echo esc_attr(strtolower($status)); ?>"><?php echo esc_html(ShipmentStatus::label($status)); ?></span>
                    <?php } ?>
                <?php } else { ?>
                    <span class="shipment-status shipment-<?php echo esc_attr(strtolower(ShipmentStatus::UNKNOWN)); ?>"><?php echo esc_html(ShipmentStatus::label(ShipmentStatus::UNKNOWN)); ?></span>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>