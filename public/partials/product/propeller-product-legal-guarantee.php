<?php
/**
 * Mandatory European Legal Guarantee notice, shown on the product detail page
 * and in the checkout summary when the behavior setting is enabled.
 */

if (! defined('ABSPATH')) exit;

// PROPELLER_LANG follows get_locale(), which TranslatePress filters to the
// language picked in the switcher.
$propel_lg_lang = defined('PROPELLER_LANG') ? strtolower(PROPELLER_LANG) : 'en';

$propel_lg_ds  = DIRECTORY_SEPARATOR;
$propel_lg_dir = $propel_lg_ds . 'img' . $propel_lg_ds . 'legal-guarantee' . $propel_lg_ds;

// Resolves a poster across the three asset tiers (theme -> extend dir ->
// plugin default). Returns null when no tier has that language.
$propel_lg_resolve = function ($lang) use ($propel_lg_ds, $propel_lg_dir) {
    $filename = 'notice-' . $lang . '.svg';
    $rel_path = '/img/legal-guarantee/' . $filename;

    if (file_exists($this->theme_assets_dir . $propel_lg_dir . $filename))
        return $this->theme_assets_url . $rel_path;

    if ($this->assets_dir != $this->default_assets_dir && file_exists($this->assets_dir . $propel_lg_dir . $filename))
        return $this->assets_url . $rel_path;

    if (file_exists($this->default_assets_dir . $propel_lg_dir . $filename))
        return $this->default_assets_url . $rel_path;

    return null;
};

$propel_lg_poster_lang = $propel_lg_lang;
$propel_lg_src         = $propel_lg_resolve($propel_lg_lang);

// Always fall back to English when this shop's language has no poster.
if (is_null($propel_lg_src) && $propel_lg_lang !== 'en') {
    $propel_lg_poster_lang = 'en';
    $propel_lg_src         = $propel_lg_resolve('en');
}

// Nothing to show at all - render no empty accordion.
if (is_null($propel_lg_src))
    return;

// The link follows the resolved poster, so both always agree.
$propel_lg_link_lang = $propel_lg_poster_lang;
$propel_lg_link      = 'https://europa.eu/youreurope/citizens/consumers/shopping/guarantees/index_' . $propel_lg_link_lang . '.htm';

$propel_lg_link_label = sprintf(
    /* translators: %s: uppercase language code, e.g. NL */
    __('Your guarantee rights on the European Commission Your Europe site (%s)', 'propeller-ecommerce-v2'),
    strtoupper($propel_lg_link_lang)
);

// Unique per render, so the product page and the checkout summary never collide.
$propel_lg_id = 'legalGuarantee_' . wp_rand();

?>
<div class="filter propel-legal-guarantee" id="<?php echo esc_attr($propel_lg_id); ?>_container">
    <button class="btn-filter" type="button" href="#<?php echo esc_attr($propel_lg_id); ?>" data-bs-toggle="collapse" aria-expanded="false" aria-controls="<?php echo esc_attr($propel_lg_id); ?>">
        <span><?php echo esc_html(__('Your legal guarantee', 'propeller-ecommerce-v2')); ?></span>
    </button>
    <div class="collapse propel-legal-guarantee-body" id="<?php echo esc_attr($propel_lg_id); ?>">
        <a class="propel-legal-guarantee-link"
            href="<?php echo esc_url($propel_lg_link); ?>"
            rel="noopener noreferrer external"
            target="_blank">
            <img class="propel-legal-guarantee-poster img-fluid"
                src="<?php echo esc_url($propel_lg_src); ?>"
                alt="<?php echo esc_attr(__('Mandatory European Legal Guarantee', 'propeller-ecommerce-v2')); ?>"
                loading="lazy">
            <span class="propel-legal-guarantee-sr"><?php echo esc_html($propel_lg_link_label); ?></span>
        </a>
    </div>
</div>
