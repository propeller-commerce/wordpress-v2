<?php
if (! defined('ABSPATH')) exit;

?>

<div class="row d-none d-md-flex g-0 mb-5">
    <form class="col" id="propel-orders-search-form" action="#" class="form-horizontal propel-orders-search form-handler modal-edit-form" method="post" autocomplete="off">
        <input type="hidden" name="action" value="propel_get_orders">
        <input type="hidden" name="greaterThan" value="<?php echo isset($_REQUEST['greaterThan']) ? esc_attr($_REQUEST['greaterThan']) : ''; ?>">
        <input type="hidden" name="lessThan" value="<?php echo isset($_REQUEST['lessThan']) ? esc_attr($_REQUEST['lessThan']) : ''; ?>">

        <div class="row">
            <div class="col">
                <input type="text" name="term" class="form-control form-control-sm" placeholder="<?php echo esc_html(__('Search orders (ID, Reference, Item name, Item SKU...)', 'propeller-ecommerce-v2')); ?>" value="<?php echo isset($_REQUEST['term']) ? esc_attr($_REQUEST['term']) : ''; ?>">
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-6">
                <input type="text" autocomplete="off" name="greaterThan_display" class="form-control form-control-sm propel-date-selector date-greaterThan" placeholder="<?php echo esc_html(__('Date from', 'propeller-ecommerce-v2')); ?>" value="<?php echo esc_attr($greaterThan_value); ?>">
            </div>
            <div class="col-6">
                <input type="text" autocomplete="off" name="lessThan_display" class="form-control form-control-sm propel-date-selector date-lessThan" placeholder="<?php echo esc_html(__('Date to', 'propeller-ecommerce-v2')); ?>" value="<?php echo esc_attr($lessThan_value); ?>">
            </div>
        </div>
        
        <div class="row mt-3 justify-content-end">
            <div class="col-auto">
                <button type="button" class="btn-modal w-100 justify-content-center order-search-reset"><?php echo esc_html(__('Reset', 'propeller-ecommerce-v2')); ?></button>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn-modal btn-proceed w-100 justify-content-center"><?php echo esc_html(__('Search', 'propeller-ecommerce-v2')); ?></button>
            </div>
        </div>
    </form>
</div>

<div class="calendar-modal modal modal-fullscreen-sm-down fade" id="datePickerModal" tabindex="-1" role="dialog" aria-labelledby="datePickerModalContent">
    <div class="modal-dialog modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="datePickerModalContent"><?php echo esc_html(__('Choose a date', 'propeller-ecommerce-v2')); ?></h6>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="calendar-wrapper" id="calendar-wrapper"></div>
                <div id="editor"></div>
            </div>
        </div>
    </div>
</div>