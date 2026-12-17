<?php

namespace Propeller\Includes\Controller;

if ( ! defined( 'ABSPATH' ) ) exit;

use Propeller\Includes\Enum\OrderStatus;
use Propeller\Includes\Enum\PageType;
use Propeller\Includes\Enum\PaymentStatuses;
use stdClass;

class PaymentController extends BaseController {
    const PENDING_STATUSES = [
        PaymentStatuses::PENDING,
        PaymentStatuses::OPEN,
        PaymentStatuses::UNKNOWN,
        PaymentStatuses::EMPTY,
    ];

    public $providers = [];

    public function __construct() {
        parent::__construct();

        $this->providers = $this->get_active_payment_provider();
    }

    public function payment_success() {
        $order = $this->get_order((int) $_GET['order_id']);

        ob_start();

        if(isset($order) && is_object($order)) {
            if ($order->paymentData->status == PaymentStatuses::FAILED || 
                $order->paymentData->status == PaymentStatuses::CANCELLED ||
                $order->paymentData->status == PaymentStatuses::EXPIRED) {
                wp_safe_redirect(home_url('/' . PageController::get_slug(PageType::PAYMENT_FAILED_PAGE)) . '?order_id=' . $_GET['order_id']);
                die;
            } 
        }

        require $this->load_template('partials', '/payment/propeller-payment-success.php');
        
        if ($this->analytics && $this->should_track_purchase($order)) {
            $this->analytics->setData($order);

            apply_filters('propel_ga4_fire_event', 'purchase');
        }

        return ob_get_clean();
    }

    // Only the first view after placing the order counts, so a reload does not send the purchase again
    private function should_track_purchase($order) {
        if (!is_object($order) || !isset($order->id))
            return false;

        if ((int) FlashController::get(PROPELLER_ORDER_PLACED) !== (int) $order->id)
            return false;

        if (isset($order->status) && $order->status == OrderStatus::ORDER_STATUS_REQUEST) {
            FlashController::remove(PROPELLER_ORDER_PLACED);

            return false;
        }

        // Unconfirmed provider payment: keep the flag for the view after confirmation
        $method = isset($order->paymentData->method) ? (string) $order->paymentData->method : '';
        $status = isset($order->paymentData->status) ? $order->paymentData->status : '';

        $default_paymethods = array_values(array_filter(array_map('trim', explode(',', (string) PROPELLER_ONACCOUNT_PAYMENTS)), 'strlen'));

        if ($method !== '' && !in_array($method, $default_paymethods) && $status !== PaymentStatuses::PAID)
            return false;

        FlashController::remove(PROPELLER_ORDER_PLACED);

        return (bool) apply_filters('propel_ga4_track_purchase', true, $order);
    }

    public static function is_pending_status($status) {
        return in_array((string) $status, self::PENDING_STATUSES, true);
    }

    public static function get_payment_result_url($status, $order_id) {
        switch ($status) {
            case PaymentStatuses::FAILED:
                $page_type = PageType::PAYMENT_FAILED_PAGE;

                break;
            case PaymentStatuses::CANCELLED:
                $page_type = PageType::PAYMENT_CANCELLED_PAGE;

                break;
            case PaymentStatuses::AUTHORIZED:
                $page_type = PageType::PAYMENT_AUTHORIZATION_CONFIRMED_PAGE;

                break;
            case PaymentStatuses::EXPIRED:
                $page_type = PageType::PAYMENT_EXPIRED_PAGE;

                break;
            case PaymentStatuses::PENDING:
            case PaymentStatuses::OPEN:
            case PaymentStatuses::UNKNOWN:
            case PaymentStatuses::EMPTY:
                $page_type = PageType::PAYMENT_PROCESSED_PAGE;

                break;
            case PaymentStatuses::PAID:
                $page_type = PageType::THANK_YOU_PAGE;

                break;
            default:
                return home_url();
        }

        return home_url('/' . PageController::get_slug($page_type)) . '?order_id=' . (int) $order_id;
    }

    public function payment_failed() {
        $order = $this->get_order((int) $_GET['order_id']);
        
        ob_start();

        require $this->load_template('partials', '/payment/propeller-payment-failed.php');
        
        return ob_get_clean();
    }

    public function payment_processed() {
        $order = $this->get_order((int) $_GET['order_id']);
        
        ob_start();

        require $this->load_template('partials', '/payment/propeller-payment-processed.php');

        // Polled by payment-status.js. Printed here, not in the template, so template overrides keep it
        if (is_object($order) && isset($order->id, $order->paymentData->status) && self::is_pending_status($order->paymentData->status))
            echo '<span hidden data-propel-payment-status="' . esc_attr((string) (int) $order->id) . '"></span>';

        return ob_get_clean();
    }

    public function payment_cancelled() {
        $order = $this->get_order((int) $_GET['order_id']);
        
        ob_start();

        require $this->load_template('partials', '/payment/propeller-payment-cancelled.php');
        
        return ob_get_clean();
    }

    public function payment_expired() {
        $order = $this->get_order((int) $_GET['order_id']);
        
        ob_start();

        require $this->load_template('partials', '/payment/propeller-payment-expired.php');
        
        return ob_get_clean();
    }

    public function authorization_confirmed() {
        $order = $this->get_order((int) $_GET['order_id']);
        
        ob_start();

        require $this->load_template('partials', '/payment/propeller-payment-authorization-confirmed.php');
        
        return ob_get_clean();
    }

    private function get_order($order_id) {
        global $propel;

        $orderController = new OrderController();

        return isset($propel['order']) 
            ? $propel['order'] 
            : $orderController->get_order($order_id);
    }

    private function get_active_payment_provider() {
        $payment_providers = [];

        $plugins = array_filter(glob(ABSPATH . 'wp-content' . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR . 'propeller-*-provider'), 'is_dir');

        if (is_array($plugins) && count($plugins)) {
            foreach ($plugins as $plg) {
                $name = basename($plg);

                if (in_array("$name/$name.php", (array) get_option('active_plugins', array()))) {
                    require_once $plg . DIRECTORY_SEPARATOR . $name . '.php';
                    
                    $provider = new stdClass();  
                    $provider->provider = get_provider();
                    $provider->name = $name;

                    $payment_providers[] = $provider;
                }
            }
        }
        
        return $payment_providers;
    }

    public function has_providers() {
        return sizeof($this->providers) > 0;
    }

    public function create($data) {    
        if ($this->has_providers()) {
            $payment = $this->providers[0]->provider->create($data);

            return $payment;
        }    
        
        return null;
    }
}