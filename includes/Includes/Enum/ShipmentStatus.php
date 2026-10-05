<?php
namespace Propeller\Includes\Enum;

if ( ! defined( 'ABSPATH' ) ) exit;

class ShipmentStatus {
    const CREATED             = 'CREATED';
    const PROCESSING          = 'PROCESSING';
    const IN_TRANSIT          = 'IN_TRANSIT';
    const OUT_FOR_DELIVERY    = 'OUT_FOR_DELIVERY';
    const DELIVERED           = 'DELIVERED';
    const CANCELED            = 'CANCELED';
    const PARTIALLY_DELIVERED = 'PARTIALLY_DELIVERED';
    const FAILED_DELIVERY     = 'FAILED_DELIVERY';
    const EXCEPTION           = 'EXCEPTION';

    /**
     * Pseudo-status used in the UI for order items that are not part of any
     * shipment. Not a value the API returns.
     */
    const NOT_DELIVERED       = 'NOT_DELIVERED';

    /**
     * Pseudo-status for an item that IS in a shipment but the shipment's
     * status is empty/missing from the API. Not a value the API returns.
     */
    const UNKNOWN             = 'UNKNOWN';

    /**
     * Translatable, human-readable label for a raw shipment status string.
     * Unknown values are returned as-is so nothing is ever silently hidden.
     */
    public static function label(string $status): string {
        switch ($status) {
            case self::CREATED:
                return __('Created', 'propeller-ecommerce-v2');
            case self::PROCESSING:
                return __('Processing', 'propeller-ecommerce-v2');
            case self::IN_TRANSIT:
                return __('In transit', 'propeller-ecommerce-v2');
            case self::OUT_FOR_DELIVERY:
                return __('Out for delivery', 'propeller-ecommerce-v2');
            case self::DELIVERED:
                return __('Delivered', 'propeller-ecommerce-v2');
            case self::CANCELED:
                return __('Canceled', 'propeller-ecommerce-v2');
            case self::PARTIALLY_DELIVERED:
                return __('Partially delivered', 'propeller-ecommerce-v2');
            case self::FAILED_DELIVERY:
                return __('Failed delivery', 'propeller-ecommerce-v2');
            case self::EXCEPTION:
                return __('Exception', 'propeller-ecommerce-v2');
            case self::NOT_DELIVERED:
                return __('Not delivered', 'propeller-ecommerce-v2');
            case self::UNKNOWN:
                return __('Unknown', 'propeller-ecommerce-v2');
            default:
                return $status;
        }
    }
}
