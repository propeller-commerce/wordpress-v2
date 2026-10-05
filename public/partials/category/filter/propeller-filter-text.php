<?php
if ( ! defined( 'ABSPATH' ) ) exit;
if (!$filter->attributeDescription || !is_array($filter->attributeDescription->descriptions) || !count($filter->attributeDescription->descriptions)) {
    return;
}

$attr_lang = array_filter($filter->attributeDescription->descriptions, function ($obj) {
    return $obj->language == PROPELLER_LANG;
});

$attr_description = '';

if (count($attr_lang))
    $attr_description = current($attr_lang)->value;
else
    $attr_description = $filter->attributeDescription->descriptions[0]->value;

// The number shown in brackets: count, or countActive when this filter is the
// active one (or when count is 0). Same rule as FilterController::filter_total().
$is_active_filter = isset($_REQUEST['active_filter']) && $_REQUEST['active_filter'] == $filter->attributeDescription->name;

$option_count = function ($vals) use ($is_active_filter) {
    if ($is_active_filter) {
        if ($vals->countActive > 0)
            return $vals->countActive;
    }
    else if ($vals->count == 0 && $vals->countActive > 0)
        return $vals->countActive;

    return $vals->count;
};

$has_valid_options = false;
if (!empty($filter->textFilters)) {
    foreach ($filter->textFilters as $vals) {
        if ($vals->value != '' && $option_count($vals) > 0) {
            $has_valid_options = true;
            break;
        }
    }
}

if (!$has_valid_options) {
    return;
}

$is_enum = isset($filter->type) && $filter->type === 'ENUM'
    && isset($filter->attributeDescription->valuesetId)
    && (int) $filter->attributeDescription->valuesetId > 0;

?>
<div class="filter" id="<?php echo esc_attr($filter->id); ?>"<?php if ($is_enum) : ?> data-filter-type="ENUM" data-valueset-id="<?php echo esc_attr((string) (int) $filter->attributeDescription->valuesetId); ?>"<?php endif; ?>>
    <button class="btn-filter" type="button" href="#filtersForm_<?php echo esc_attr($filter->id); ?>" data-bs-toggle="collapse" aria-expanded="<?php echo esc_attr($expanded ? 'true' : 'false'); ?>" aria-controls="filterForm_<?php echo esc_attr($filter->id); ?>">
        <span><?php echo esc_html($attr_description); ?></span>
    </button>

    <div class="text-filter collapse <?php echo esc_html((bool) $expanded ? 'show' : ''); ?>" id="filtersForm_<?php echo esc_attr($filter->id); ?>">
        <form method="get" class="filterForm" id="filterForm_<?php echo esc_attr($filter->id); ?>">
            <input type="hidden" name="prop_value" value="<?php echo esc_attr($this->slug); ?>" />
            <input type="hidden" name="prop_name" value="<?php echo esc_attr($this->prop); ?>" />
            <input type="hidden" name="action" value="<?php echo esc_attr($this->action); ?>" />

            <?php
            // Highest count first.
            usort($filter->textFilters, function ($a, $b) use ($option_count) {
                return $option_count($b) <=> $option_count($a);
            });

            $type = $filter->type;

            foreach ($filter->textFilters as $vals) {
                if ($vals->value != '') {
                    $checked = '';
                    $count = $option_count($vals);
                    $vals->value = trim($vals->value);

                    if ($count == 0)
                        continue;

                    if (isset($_REQUEST[$filter->attributeDescription->name])) {

                        $filter_vals = $_REQUEST[$filter->attributeDescription->name];

                        for ($i = 0; $i < count($filter_vals); $i++) {
                            if (!is_array($filter_vals[$i]))
                                $filter_vals[$i] = wp_unslash(rawurldecode($filter_vals[$i]));
                            else
                                $filter_vals[$i] = wp_unslash(rawurldecode($filter_vals[$i][0] ?? ''));
                        }

                        if (in_array($vals->value, $filter_vals)) {
                            $checked = 'checked';
                        }
                    }
            ?>
                    <div class="form-check <?php echo $is_enum ? 'is-enum-pending' : ''; ?>">
                        <input
                            type="checkbox"
                            data-id="<?php echo esc_attr($filter->id); ?>"
                            data-type="<?php echo esc_attr($filter->type); ?>"
                            name="<?php echo esc_attr($filter->attributeDescription->name); ?>[]"
                            class="form-check-input styled-checkbox"
                            id="filterForm_<?php echo esc_attr($filter->id); ?>_<?php echo esc_html($vals->value); ?>"
                            value="<?php echo esc_html($vals->value); ?>"
                            <?php echo esc_attr((string) $checked); ?>>
                        <label for="filterForm_<?php echo esc_attr($filter->id); ?>_<?php echo esc_attr($vals->value); ?>" title="<?php echo esc_attr($vals->value); ?>"
                            class="form-check-label"><span class="value"><?php echo esc_html($vals->value); ?></span>

                            <span class="totals"> (<span class="filter-count"><?php echo esc_html($count); ?></span>)</span>
                        </label>
                    </div>
            <?php }
            } ?>
        </form>
    </div>
</div>