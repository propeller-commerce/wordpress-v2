(function ($, window, document) {

    /**
     * Bulk price cards: highlight the tier matching the quantity, and let a click
     * on a tier set that quantity. The headline price is left alone, so nothing
     * here can show a figure that disagrees with what the cart charges.
     */
    Propeller.BulkCostPrices = {
        init: function () {
            var $cards = $('.bulk-price-card');

            if (!$cards.length)
                return;

            var $input = $('.add-to-basket-wrapper input.product-quantity-input').first();

            if (!$input.length)
                $input = $('.propeller-product-details input.product-quantity-input').first();

            if (!$input.length)
                return;

            $input.off('.bulkCostPrices').on('change.bulkCostPrices keyup.bulkCostPrices input.bulkCostPrices', function () {
                Propeller.BulkCostPrices.update($cards, $(this));
            });

            $cards.off('.bulkCostPrices')
                .on('click.bulkCostPrices', function () {
                    Propeller.BulkCostPrices.select($(this), $input);
                })
                .on('keydown.bulkCostPrices', function (event) {
                    if (event.which !== 13 && event.which !== 32)
                        return;

                    event.preventDefault();
                    Propeller.BulkCostPrices.select($(this), $input);
                });

            this.update($cards, $input);
        },

        select: function ($card, $input) {
            var min = parseInt($card.attr('data-min'), 10);

            if (isNaN(min))
                return;

            // Never go below the product's own minimum order quantity.
            var input_min = parseInt($input.attr('data-min'), 10);

            if (!isNaN(input_min) && min < input_min)
                min = input_min;

            $input.val(min).trigger('change');
        },

        update: function ($cards, $input) {
            var quantity = parseInt($input.val(), 10);

            $cards.removeClass('is-active');

            if (isNaN(quantity))
                return;

            $cards.filter(function () {
                var min = parseInt($(this).attr('data-min'), 10);
                var max = parseInt($(this).attr('data-max'), 10);

                // The last tier has no upper bound, so an empty max is open-ended.
                return !isNaN(min) && quantity >= min && (isNaN(max) || quantity <= max);
            }).addClass('is-active');
        }
    };

    $(function () {
        Propeller.BulkCostPrices.init();
    });

}(window.jQuery, window, document));
