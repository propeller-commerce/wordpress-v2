<?php 
namespace Propeller\Includes\Controller;

if ( ! defined( 'ABSPATH' ) ) exit;

use Propeller\Includes\Controller\CategoryController;

class CategoryAjaxController extends BaseAjaxController {
    protected $category;

    public function __construct() { 
        parent::__construct();

        $this->category = new CategoryController();
    }

    public function do_filter() {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

	    $data = $this->sanitize($_POST);

        unset($data['action']);

        $response = $this->category->product_listing($data, true);

        die(json_encode($response));
    }
}