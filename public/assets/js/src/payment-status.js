(function ($, window, document) {

    // Polls a pending payment on the "payment is being processed" page and moves on once it settles
    Propeller.PaymentStatus = {
        delay: 4000,
        max_checks: 45,     // about three minutes
        checks: 0,
        order_id: null,
        init: function () {
            var $marker = $('[data-propel-payment-status]');

            if (!$marker.length || this.order_id)
                return;

            this.order_id = $marker.first().attr('data-propel-payment-status');

            this.schedule();
        },
        schedule: function () {
            var self = this;

            if (this.checks >= this.max_checks)
                return;

            window.setTimeout(function () {
                self.check();
            }, this.delay);
        },
        check: function () {
            var self = this;

            this.checks++;

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: {
                    action: 'propel_check_payment_status',
                    order_id: this.order_id
                },
                success: function (response) {
                    if (response && response.data && response.data.redirect) {
                        window.location.href = response.data.redirect;

                        return;
                    }

                    self.schedule();
                },
                error: function () {
                    self.schedule();
                }
            });
        }
    };

}(window.jQuery, window, document));
