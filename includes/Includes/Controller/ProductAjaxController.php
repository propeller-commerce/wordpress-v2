<?php

namespace Propeller\Includes\Controller;

if ( ! defined( 'ABSPATH' ) ) exit;

use Propeller\Includes\Enum\PageType;
use Propeller\Includes\Enum\ProductClass;
use Propeller\Includes\Object\Cluster;
use Propeller\Includes\Object\Product;
use stdClass;

class ProductAjaxController extends BaseAjaxController
{
    protected $product;

    public function __construct()
    {
        parent::__construct();

        $this->product = new ProductController();
    }

    public function search()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $_REQUEST = $this->sanitize($_REQUEST);

        if (isset($_REQUEST['action'])) {
            unset($_REQUEST['action']); // remove action from the params
        }

        $response = $this->product->get_products($_REQUEST, true);
        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }

    public function do_search()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        unset($data['action']);

        $response = $this->product->search($data, true);

        die(json_encode($response));
    }

    public function do_brand()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        unset($data['action']);

        $response = $this->product->brand($data, true);

        die(json_encode($response));
    }

    public function global_search()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        unset($data['action']); // remove action from the params

        if (isset($data['term']))
            $data['term'] = wp_unslash($data['term']);

        $response = $this->product->global_product_search($data, true);
        $response->status = true;
        $response->error = null;

        for ($i = 0; $i < count($response->items); $i++) {
            if ($response->items[$i]->class == ProductClass::Product) {
                $response->items[$i] = new Product($response->items[$i]);

                $response->items[$i]->url = $this->product->buildUrl(PageController::get_slug(PageType::PRODUCT_PAGE), $response->items[$i]->slug[0]->value, $response->items[$i]->urlId);

                // var_dump($response->items[$i]->images);
                $response->items[$i]->image = $response->items[$i]->has_images()
                    ? $response->items[$i]->images[0]->images[0]->url
                    : $this->product->assets_url . '/img/no-image-card.webp';
            } else if ($response->items[$i]->class == ProductClass::Cluster) {
                //$this->product->purge_cluster($response->items[$i]);

                if (is_null($response->items[$i]->defaultProduct))
                    continue;

                $response->items[$i] = new Cluster($response->items[$i], false);

                $response->items[$i]->url = $this->product->buildUrl(PageController::get_slug(PageType::CLUSTER_PAGE), $response->items[$i]->slug[0]->value, $response->items[$i]->urlId);

                $response->items[$i]->defaultProduct = !$response->items[$i]->defaultProduct
                    ? new Product($response->items[$i]->products[0])
                    : new Product($response->items[$i]->defaultProduct);

                $response->items[$i]->image = $response->items[$i]->defaultProduct->has_images()
                    ? $response->items[$i]->defaultProduct->images[0]->images[0]->url
                    : $this->product->assets_url . '/img/no-image-card.webp';
            }
        }

        die(json_encode($response));
    }

    public function quick_product_search()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        unset($data['action']); // remove action from the params

        if (isset($data['sku'])) {
            $data['term'] = $data['sku'];
            unset($data['sku']);
        }

        if (isset($data['term']))
            $data['term'] = wp_unslash($data['term']);

        $response = $this->product->global_product_search($data, true);
        $response->status = true;
        $response->error = null;

        for ($i = 0; $i < count($response->items); $i++) {
            if (isset($data['subaction']) && $data['subaction'] == 'quick_order') {
                if ($response->items[$i]->priceData->display == Product::PRICE_ON_REQUEST) {
                    unset($response->items[$i]);
                    continue;
                }
            }

            if ($response->items[$i]->class == ProductClass::Product) {
                $response->items[$i] = new Product($response->items[$i]);

                $response->items[$i]->url = esc_url($this->product->buildUrl(PageController::get_slug(PageType::PRODUCT_PAGE), $response->items[$i]->slug[0]->value, $response->items[$i]->urlId));

                $response->items[$i]->image = esc_url($response->items[$i]->has_images() ? $response->items[$i]->images[0]->images[0]->url : $this->product->get_no_image());
            } else if ($response->items[$i]->class == ProductClass::Cluster) {
                $response->items[$i] = new Cluster($response->items[$i]);

                $response->items[$i]->url = $this->product->buildUrl(PageController::get_slug(PageType::CLUSTER_PAGE), $response->items[$i]->slug[0]->value, $response->items[$i]->urlId);

                $response->items[$i]->defaultProduct = !$response->items[$i]->defaultProduct
                    ? new Product($response->items[$i]->products[0])
                    : new Product($response->items[$i]->defaultProduct);

                $response->items[$i]->image = esc_url($response->items[$i]->defaultProduct->has_images() ? $response->items[$i]->defaultProduct->images[0]->images[0]->url : $this->product->get_no_image());
            }
        }

        die(json_encode($response));
    }

    public function get_product()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        if (!isset($data['id']))
            die;

        unset($data['action']); // remove action from the params

        $response = $this->product->get_product(null, $data['id'], true);
        $response->status = true;
        $response->error = null;

        $response->url = $this->product->buildUrl(PageController::get_slug(PageType::PRODUCT_PAGE), $response->slug[0]->value, $response->urlId);

        die(json_encode($response));
    }

    public function update_cluster_content()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        if (!isset($data['slug']))
            die;

        $cluster_id = isset($data['cluster_id']) && !empty($data['cluster_id']) && is_numeric($data['cluster_id']) ? sanitize_text_field($data['cluster_id']) : 0;

        $response = new stdClass();
        $response->content = $this->product->cluster_details($data['slug'], (int) $cluster_id);
        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }

    public function update_cluster_price()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        if (!isset($data['slug']))
            die;

        $cluster_id = isset($data['cluster_id']) && !empty($data['cluster_id']) && is_numeric($data['cluster_id']) ? sanitize_text_field($data['cluster_id']) : 0;

        $response = new stdClass();
        $response->content = $this->product->cluster_details($data['slug'], $cluster_id, true);
        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }

    public function load_slider_products()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        unset($data['action']);
        unset($data['nonce']);
        unset($data['lang']);

        if (isset($data['productids']) && !empty($data['productids'])) {
            $data['productIds'] = $data['productids'];
            unset($data['productids']);
        }

        if (isset($data['clusterids']) && !empty($data['clusterids'])) {
            $data['clusterIds'] = $data['clusterids'];
            unset($data['clusterids']);
        }

        $response = new stdClass();
        $response->content = $this->product->load_slider_products($data);

        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }

    /**
     * Record one product or cluster as viewed.
     *
     * Exists so a product page need not write the recently-viewed cookie while it is
     * being rendered. A response that sets a cookie cannot be stored by a full-page
     * cache, which meant every visitor's first view of a product blocked the store and
     * only revisited products were ever cached.
     */
    public function track_recently_viewed()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $ref = isset($_POST['ref']) ? sanitize_text_field(wp_unslash($_POST['ref'])) : '';
        $parts = explode('-', $ref);

        if (count($parts) != 2 || !in_array($parts[0], ['PRODUCT', 'CLUSTER']) || !is_numeric($parts[1])) {
            wp_send_json_error(['message' => __('Invalid product reference.', 'propeller-ecommerce-v2')]);
        }

        $this->product->preserve_recently_viewed($parts[0] . '-' . (int) $parts[1]);

        wp_send_json_success();
    }

    public function get_recently_viewed_products()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        // Both absent is the normal case with a full-page cache active.
        $product_ids = isset($data['product_ids']) ? (array) $data['product_ids'] : [];
        $cluster_ids = isset($data['cluster_ids']) ? (array) $data['cluster_ids'] : [];

        // With a full-page cache active the ids are not rendered into the page, so fall
        // back to the cookie. It is HttpOnly, so JavaScript cannot pass them in.
        if (empty($product_ids) && empty($cluster_ids)) {
            foreach (explode(',', (string) $this->product->get_cookie(PROPELLER_RECENT_PRODS_COOKIE)) as $entry) {
                $parts = explode('-', trim($entry));

                if (count($parts) != 2 || !is_numeric($parts[1]))
                    continue;

                if ($parts[0] == 'CLUSTER')
                    $cluster_ids[] = (int) $parts[1];
                else
                    $product_ids[] = (int) $parts[1];
            }
        }

        $response = new stdClass();
        $response->content = $this->product->get_recently_viewed_products([
            'productIds' => $product_ids,
            'clusterIds' => $cluster_ids,
        ]);

        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }

    public function load_crossupsells()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        // A missing key here reached the controller as null and died as an HTML 500
        // instead of the error envelope every caller expects. Either id or slug will
        // do - load_product_crossupsells() branches on is_numeric($id).
        if ((empty($data['id']) && empty($data['slug'])) || empty($data['class']) || empty($data['crossupsell_type']))
            wp_send_json_error(['message' => __('Missing product reference.', 'propeller-ecommerce-v2')]);

        $response = new stdClass();
        $response->content = $this->product->load_crossupsells(
            isset($data['slug']) ? $data['slug'] : '',
            isset($data['id']) ? $data['id'] : '',
            $data['class'],
            $data['crossupsell_type']
        );

        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }

    public function load_product_specifications()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        if (empty($data['id']))
            wp_send_json_error(['message' => __('Missing product reference.', 'propeller-ecommerce-v2')]);

        $response = new stdClass();
        $response->content = $this->product->load_specifications($data['id'], isset($data['ppage']) ? $data['ppage'] : 1, isset($data['offset']) ? (int) $data['offset'] : 1000);

        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }

    public function load_product_downloads()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        if (empty($data['id']))
            wp_send_json_error(['message' => __('Missing product reference.', 'propeller-ecommerce-v2')]);

        $response = new stdClass();
        $response->content = $this->product->load_downloads($data['id']);

        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }

    public function load_product_videos()
    {
        $this->init_ajax();

        if (!$this->validate_form_request('nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'propeller-ecommerce-v2')]);
        }

        $data = $this->sanitize($_POST);

        if (empty($data['id']))
            wp_send_json_error(['message' => __('Missing product reference.', 'propeller-ecommerce-v2')]);

        $response = new stdClass();
        $response->content = $this->product->load_videos($data['id']);

        $response->status = true;
        $response->error = null;

        die(json_encode($response));
    }
}
