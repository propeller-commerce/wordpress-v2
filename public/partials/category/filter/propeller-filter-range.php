<?php
if (! defined('ABSPATH')) exit;
$attr_lang = array_filter($filter->attributeDescription->descriptions, function ($obj) {
    return $obj->language == PROPELLER_LANG;
});

$attr_description = '';

if (count($attr_lang))
    $attr_description = current($attr_lang)->value;
else
    $attr_description = $filter->attributeDescription->descriptions[0]->value;

$range_source = isset($filter->decimalRangeFilter) && $filter->decimalRangeFilter !== null
    ? $filter->decimalRangeFilter
    : (isset($filter->integerRangeFilter) ? $filter->integerRangeFilter : null);

if ($range_source === null)
    return;

$range_min = $range_source->min;
$range_max = $range_source->max;

$attr_name = $filter->attributeDescription->name;
$applied = isset($_REQUEST[$attr_name]) && is_array($_REQUEST[$attr_name]) ? $_REQUEST[$attr_name] : [];
$applied_from = isset($applied['from']) && $applied['from'] !== '' ? $applied['from'] : $range_min;
$applied_to = isset($applied['to']) && $applied['to'] !== '' ? $applied['to'] : $range_max;
?>
<div class="filter" id="<?php echo esc_attr($filter->id); ?>">
    <button class="btn-filter" type="button" href="#filtersForm_<?php echo esc_attr($filter->id); ?>" data-bs-toggle="collapse" aria-expanded="<?php echo esc_attr($expanded ? 'true' : 'false'); ?>" aria-controls="filterForm_<?php echo esc_attr($filter->id); ?>">
        <span><?php echo esc_html($attr_description); ?></span>
    </button>

    <div class="numeric-filter collapse <?php echo esc_html((bool) $expanded ? 'show' : ''); ?>" id="filtersForm_<?php echo esc_attr($filter->id); ?>">
        <form method="get" class="filterForm filterFormNumeric" id="filterForm_<?php echo esc_attr($filter->id); ?>">
            <input type="hidden" name="prop_value" value="<?php echo esc_attr($this->slug); ?>" />
            <input type="hidden" name="prop_name" value="<?php echo esc_attr($this->prop); ?>" />
            <input type="hidden" name="action" value="<?php echo esc_attr($this->action); ?>" />
            <input type="hidden" name="<?php echo esc_attr($attr_name); ?>[type]" value="<?php echo esc_attr($filter->type); ?>" />

            <div class="slider-container">
                <div id="<?php echo esc_attr($filter->id); ?>_slider" class="slider" data-prop_value="<?php echo esc_attr($this->slug); ?>" data-prop_name="<?php echo esc_attr($this->prop); ?>" data-action="<?php echo esc_attr($this->action); ?>" data-min="<?php echo esc_attr($range_min); ?>" data-max="<?php echo esc_attr($range_max); ?>" data-from="<?php echo esc_attr($applied_from); ?>" data-to="<?php echo esc_attr($applied_to); ?>"></div>
            </div>

            <div class="input-wrapper">
                <div class="input-group min">
                    <input type="number" name="<?php echo esc_attr($attr_name); ?>[from]" ondrop="return false;" onpaste="return false;" onkeypress="return event.charCode>=48 && event.charCode<=57" value="<?php echo esc_attr($applied_from); ?>" class="form-control form-control-sm numeric-min" data-min="<?php echo esc_attr($range_min); ?>" min="<?php echo esc_attr($range_min); ?>" max="<?php echo esc_attr($range_max); ?>">
                </div>
                <div class="price-tot"><span><?php echo esc_html(__('from', 'propeller-ecommerce-v2')); ?></span></div>
                <div class="input-group max">
                    <input type="number" name="<?php echo esc_attr($attr_name); ?>[to]" ondrop="return false;" onpaste="return false;" onkeypress="return event.charCode>=48 && event.charCode<=57" value="<?php echo esc_attr($applied_to); ?>" class="form-control form-control-sm numeric-max" data-max="<?php echo esc_attr($range_max); ?>" min="<?php echo esc_attr($range_min); ?>" max="<?php echo esc_attr($range_max); ?>">
                </div>
            </div>

        </form>
    </div>

</div>