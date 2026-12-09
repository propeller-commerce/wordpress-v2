<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use Propeller\Includes\Controller\SessionController;
?>
<input type="hidden" name="checkout_state" value="<?php echo esc_attr($this->checkout_state()); ?>" />
<div class="row form-group form-group-submit">
    <div class="col-form-fields col-12">
        <div class="row g-3">
            <div class="col-12 col-md-8">
                <?php if (SessionController::get(PROPELLER_ORDER_STATUS_TYPE) == 'REQUEST') { ?>
                    <button type="submit" class="btn-proceed btn-green"><?php echo esc_html(__('Place a quote request', 'propeller-ecommerce-v2')); ?></button>
                <?php } else { ?> 
                    <button type="submit" class="btn-proceed btn-green btn-cart-process"><?php echo esc_html(__('Place an order', 'propeller-ecommerce-v2')); ?></button>
                <?php } ?>
            </div>
        </div>
    </div>
</div>