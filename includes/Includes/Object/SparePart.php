<?php
declare(strict_types=1);

namespace Propeller\Includes\Object;

if ( ! defined( 'ABSPATH' ) ) exit;

class SparePart extends BaseObject {
    public array $images = [];
    public ?Product $product = null;

    public function __construct(object $part) {
        $product = $part->product ?? null;
        unset($part->product);

        parent::__construct($part);

        if (is_object($product))
            $this->product = new Product($product);
    }
}
