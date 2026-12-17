<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$pdf_label = !empty($is_quote)
    ? __('Quote (PDF)', 'propeller-ecommerce-v2')
    : __('Order Confirmation (PDF)', 'propeller-ecommerce-v2');
?>
<a href="#" data-action="propel_download_order_pdf" target="_blank" data-order="<?php echo esc_attr($order->id); ?>" class="order-pdf-btn"><?php echo esc_html($pdf_label); ?></a>