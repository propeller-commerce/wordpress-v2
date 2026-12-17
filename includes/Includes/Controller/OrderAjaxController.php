<?php

namespace Propeller\Includes\Controller;

if ( ! defined( 'ABSPATH' ) ) exit;

use Propeller\PropellerUtils;
use stdClass;

class OrderAjaxController extends BaseAjaxController
{
    protected $order;
    protected $object_name = 'Order';

    public function __construct()
    {
        parent::__construct();

        $this->order = new OrderController();
    }

    public function change_order_status()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_REQUEST);

        $response = $this->order->change_status($data);

        $response->object = $this->object_name;

        die(json_encode($response));
    }

    public function check_payment_status()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        $order_id = isset($data['order_id']) ? absint($data['order_id']) : 0;

        if (!$order_id)
            wp_send_json_error();

        $order = $this->order->get_order_payment_status($order_id);

        // A failed request is not a payment result, keep polling
        if (!is_object($order) || !isset($order->userId, $order->paymentData->status))
            wp_send_json_success(['redirect' => null]);

        if (!$this->may_see_order($order, $order_id))
            wp_send_json_error();

        $status = $order->paymentData->status;

        wp_send_json_success([
            'redirect' => PaymentController::is_pending_status($status)
                ? null
                : PropellerUtils::add_passthrough_params(
                    PaymentController::get_payment_result_url($status, $order_id),
                    PropellerUtils::get_passthrough_params()
                )
        ]);
    }

    // Same access rule as the payment result pages in RequestHandler
    private function may_see_order($order, $order_id)
    {
        if (UserController::is_propeller_logged_in()) {
            $user_data = SessionController::get(PROPELLER_USER_DATA);

            return is_object($user_data) && isset($user_data->userId) && (int) $user_data->userId === (int) $order->userId;
        }

        return PROPELLER_ANONYMOUS_ORDERS &&
            SessionController::has('anonymous_order_id') &&
            (int) SessionController::get('anonymous_order_id') === (int) $order_id &&
            (int) $order->userId === (int) PROPELLER_ANONYMOUS_USER;
    }

    public function get_orders()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $response = $this->order->orders(true);

        die(json_encode($response));
    }

    public function get_quotes()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $response = $this->order->quotations(true);

        die(json_encode($response));
    }

    public function return_request()
    {
        $this->init_ajax();

        $postprocess = new stdClass();
        $response = new stdClass();

        if ($this->validate_form_request('nonce')) {
            $data = $this->sanitize($_REQUEST);

            $response = $this->order->return_request($data);
        } else {
            $postprocess->status = false;
            $postprocess->reload = false;
            $postprocess->error = true;
            $postprocess->message = __("Security check failed", "propeller-ecommerce-v2");

            $response->postprocess = $postprocess;
        }

        $response->object = $this->object_name;

        die(json_encode($response));
    }

    public function download_order_pdf()
    {
        $this->init_ajax();

        $response = new stdClass();

        if ($this->validate_form_request('nonce')) {
            $data = $this->sanitize($_REQUEST);

            $response = $this->order->get_order_pdf_url($data);
        } else {
            $response->success = false;
            $response->message = __("Unable to download order confirmation PDF", "propeller-ecommerce-v2");
        }

        $response->object = $this->object_name;

        die(json_encode($response));
    }

    public function delete_order_pdf()
    {
        $this->init_ajax();

        $response = new stdClass();

        if ($this->validate_form_request('nonce')) {
            $data = $this->sanitize($_REQUEST);

            $response = $this->order->delete_order_pdf($data);
        } else {
            $response->success = false;
            $response->message = __("Unable to delete order confirmation PDF", "propeller-ecommerce-v2");
        }

        $response->object = $this->object_name;

        die(json_encode($response));
    }

    public function download_secure_attachment()
    {
        $this->init_ajax();

        $response = new stdClass();

        if ($this->validate_form_request('nonce')) {
            $data = $this->sanitize($_REQUEST);

            $response = $this->order->get_secure_attachment_url($data);
        } else {
            $response->success = false;
            $response->message = __("Unable to download secure attachment", "propeller-ecommerce-v2");
        }

        $response->object = $this->object_name;

        die(json_encode($response));
    }

    public function delete_attachment()
    {
        $this->init_ajax();

        $response = new stdClass();

        if ($this->validate_form_request('nonce')) {
            $data = $this->sanitize($_REQUEST);

            $response = $this->order->delete_attachment($data);
        } else {
            $response->success = false;
            $response->message = __("Unable to delete attachment", "propeller-ecommerce-v2");
        }

        $response->object = $this->object_name;

        die(json_encode($response));
    }

    public function view_shipment_details()
    {
        $this->init_ajax();

        $response = new stdClass();

        if ($this->validate_form_request('nonce')) {
            $data = $this->sanitize($_REQUEST);

            $response = $this->order->view_shipment_details($data['shipment']);
        } else {
            $response->success = false;
            $response->message = __("Unable to view shipment details", "propeller-ecommerce-v2");
        }

        die(json_encode($response));
    }
}
