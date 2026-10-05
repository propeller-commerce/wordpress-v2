<?php
if (! defined('ABSPATH')) exit; ?>
<div class="row g-0">
    <div class="col-12 mb-4 mt-4">
        <?php

        use Propeller\PropellerHelper;

        if (sizeof($selected_filters)) { ?>
            <span class="label"> <?php echo esc_html(__('Selected filters', 'propeller-ecommerce-v2')); ?> </span>
            <?php }

        foreach ($selected_filters as $selected_filter) {

            if ($selected_filter->filter->type == 'price') {
            ?>
                <a class="btn-active-filter"
                    data-filter="<?php echo esc_html($selected_filter->filter->type); ?>"
                    data-value="<?php echo esc_attr($selected_filter->value); ?>"
                    data-type="<?php echo esc_html($selected_filter->filter->type); ?>">
                    <span class="active-filter-name"><?php echo esc_html(__('Price', 'propeller-ecommerce-v2')); ?>:
                        <?php echo esc_html(PropellerHelper::currency() . $selected_filter->values->from); ?> -
                        <?php echo esc_html(PropellerHelper::currency() . $selected_filter->values->to); ?></span>
                    <svg class="icon icon-svg" aria-hidden="true">
                        <use xlink:href="#shape-close"></use>
                    </svg>
                </a>
            <?php
            } else if ($selected_filter->filter->type == 'stock') { ?>
                <a class="btn-active-filter"
                    data-filter="stock"
                    data-type="stock">
                    <span class="active-filter-name"><?php echo esc_html(__('In stock', 'propeller-ecommerce-v2')); ?><?php if ($selected_filter->values->min > 1) { ?>: <?php echo esc_html($selected_filter->values->min); ?>+<?php } ?></span>
                    <svg class="icon icon-svg" aria-hidden="true">
                        <use xlink:href="#shape-close"></use>
                    </svg>
                </a>
            <?php
            } else if (isset($selected_filter->subtype) && $selected_filter->subtype == 'range') {
                $range_attr_lang = array_filter($selected_filter->filter->attributeDescription->descriptions, function ($obj) {
                    return $obj->language == PROPELLER_LANG;
                });
                $range_attr_label = count($range_attr_lang)
                    ? current($range_attr_lang)->value
                    : $selected_filter->filter->attributeDescription->descriptions[0]->value;
            ?>
                <a class="btn-active-filter btn-active-filter-range"
                    data-filter="<?php echo esc_attr($selected_filter->filter->attributeDescription->name); ?>"
                    data-from="<?php echo esc_attr($selected_filter->values->from); ?>"
                    data-to="<?php echo esc_attr($selected_filter->values->to); ?>"
                    data-type="<?php echo esc_attr($selected_filter->filter->type); ?>">
                    <span class="active-filter-name"><?php echo esc_html($range_attr_label); ?>:
                        <?php echo esc_html($selected_filter->values->from); ?> -
                        <?php echo esc_html($selected_filter->values->to); ?></span>
                    <svg class="icon icon-svg" aria-hidden="true">
                        <use xlink:href="#shape-close"></use>
                    </svg>
                </a>
            <?php
            } else {
                $chip_is_enum = isset($selected_filter->filter->type)
                    && $selected_filter->filter->type === 'ENUM'
                    && isset($selected_filter->filter->attributeDescription->valuesetId)
                    && (int) $selected_filter->filter->attributeDescription->valuesetId > 0;
            ?>
                <a class="btn-active-filter<?php echo $chip_is_enum ? ' is-enum-pending' : ''; ?>"
                    data-filter="<?php echo esc_html($selected_filter->filter->attributeDescription->name); ?>"
                    data-value="<?php echo esc_attr($selected_filter->value); ?>"
                    data-type="<?php echo esc_html($selected_filter->filter->type); ?>"<?php if ($chip_is_enum) : ?> data-valueset-id="<?php echo esc_attr((string) (int) $selected_filter->filter->attributeDescription->valuesetId); ?>"<?php endif; ?>>
                    <span class="active-filter-name"><?php echo esc_html($selected_filter->value); ?></span>
                    <svg class="icon icon-svg" aria-hidden="true">
                        <use xlink:href="#shape-close"></use>
                    </svg>
                </a>
        <?php }
        } ?>

        <?php if (sizeof($selected_filters)) { ?>
            <a class="btn-remove-active-filters"><?php echo esc_html(__('Clear all filters', 'propeller-ecommerce-v2')); ?></a>
        <?php } ?>
    </div>
</div>