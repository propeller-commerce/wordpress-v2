(function ($, window, document) {

    Propeller.days = PropellerHelper.days;
    Propeller.months = PropellerHelper.months;

    Propeller.AccountPaginator = {
        paging_container: $('.propeller-account-pagination'),
        prev: $('.propeller-account-pagination a.page-item.previous'),
        next: $('.propeller-account-pagination a.page-item.next'),
        loading_el: $('.propeller-account-list'),
        scroll_to_el: $('.propeller-account-table'),

        init: function () {
            $('.propeller-account-pagination a.page-item').off('click').click(this.do_paging);
            $('.sort-link').off('click').click(this.do_sorting);
            $('.orders-sort-mobile, .mobile-sort-select').off('change').change(this.do_mobile_sorting);
            $('#propel-orders-search-form').off('submit').submit(this.orders_search);
            $('.propel-date-selector').off('focus').focus(this.show_calendar);
            $('.order-search-reset').off('click').click(this.reset_search);

            // Initialize sorting states based on current URL
            var urlParams = Propeller.Global.parseQuery(window.location.search);
            if (urlParams.sort_field && urlParams.sort_order) {
                this.updateSortingStates(urlParams.sort_field, urlParams.sort_order);
            }
        },
        reset_search: function (event) {
            event.preventDefault();
            event.stopPropagation();

            // Reset form fields
            $('#propel-orders-search-form').trigger('reset');
            $(this).closest('form').find('input[name="greaterThan"]').val('');
            $(this).closest('form').find('input[name="lessThan"]').val('');
            $(this).closest('form').find('input[name="greaterThan_display"]').val('');
            $(this).closest('form').find('input[name="lessThan_display"]').val('');
            $(this).closest('form').find('input[name="term"]').val('');

            var current = {};

            current.action = 'propel_get_orders';
            
            // Update URL without page reload
            var newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?' + Propeller.Global.buildQuery(current);
            window.history.pushState({}, '', newUrl);

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: current,
                loading: Propeller.AccountPaginator.loading_el,
                success: function (data, msg, xhr) {
                    $(Propeller.AccountPaginator.loading_el).html(data.content);

                    Propeller.AccountPaginator.init();
                    Propeller.Global.convertLocalDates();
                },
                error: function () {
                    console.log('error', arguments);
                }
            });

            return false;
        },
        show_calendar: function (e) {
            if ($(this).hasClass('propel-date-selector')) {
                var elem = this;
                var calendar = null;
                var today = new Date();
                var calendar_start = $(this).val() ? new Date($(this).val()) : new Date();

                // calendar_start.setDate(today.getDate() - 999999);

                calendar = $('#calendar-wrapper').calendar({
                    weekDayLength: 1,
                    date: calendar_start,
                    onClickDate: function (date) {
                        $('#calendar-wrapper').updateCalendarOptions({
                            date: date
                        });

                        var selectedDate = new Date(date);
                        var month = ('0' + (selectedDate.getMonth() + 1)).slice(-2);
                        var day = ('0' + (selectedDate.getDate())).slice(-2)

                        if ($(elem).hasClass('date-greaterThan')) {
                            var timeValue = '00:00:00';
                            var date_val = `${selectedDate.getFullYear()}-${month}-${day}T${timeValue}Z`;
                            $(elem).closest('form').find('input[name="greaterThan"]').val(date_val);
                            $(elem).val(`${day}/${month}/${selectedDate.getFullYear()}`);
                        } else if ($(elem).hasClass('date-lessThan')) {
                            var timeValue = '23:59:59';
                            var date_val = `${selectedDate.getFullYear()}-${month}-${day}T${timeValue}Z`;
                            $(elem).closest('form').find('input[name="lessThan"]').val(date_val);
                            $(elem).val(`${day}/${month}/${selectedDate.getFullYear()}`);
                        }
                        
                        $('#datePickerModal').modal('hide');
                    },
                    showYearDropdown: true,
                    startOnMonday: true,
                    enableMonthChange: true,
                    // whether to disable year view
                    enableYearView: true,
                    // shows a Today button on the bottom of the calendar
                    showTodayButton: false,
                    // highlights all other dates with the same week-day
                    highlightSelectedWeekday: false,
                    // highlights the selected week that contains the selected date
                    highlightSelectedWeek: false,

                    monthMap: {
                        1: Propeller.months[0],
                        2: Propeller.months[1],
                        3: Propeller.months[2],
                        4: Propeller.months[3],
                        5: Propeller.months[4],
                        6: Propeller.months[5],
                        7: Propeller.months[6],
                        8: Propeller.months[7],
                        9: Propeller.months[8],
                        10: Propeller.months[9],
                        11: Propeller.months[10],
                        12: Propeller.months[11],
                    }, 

                    dayMap: {
                        0: Propeller.days[0],
                        1: Propeller.days[1],
                        2: Propeller.days[2],
                        3: Propeller.days[3],
                        4: Propeller.days[4],
                        5: Propeller.days[5],
                        6: Propeller.days[6]
                    }
                });

                $('#datePickerModal').modal('show');
            }
        },
        orders_search: function (event) {
            event.preventDefault();
            event.stopPropagation();

            var current = Propeller.Global.parseQuery(window.location.search);
            current.action = $(Propeller.AccountPaginator.paging_container).data('action');

            // Collect form data
            var formData = $(this).serialize();

            // Merge form data into current query parameters
            var formParams = new URLSearchParams(formData);
            for (var [key, value] of formParams.entries()) {
                if (key === 'greaterThan_display' || key === 'lessThan_display')
                    continue; // Skip display fields

                if (value === '')
                    continue; // Skip empty values

                current[key] = value;
            }

            // Reset pagination when searching
            delete current.ppage;

            // Update URL without page reload
            var newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?' + Propeller.Global.buildQuery(current);
            window.history.pushState({}, '', newUrl);

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: current,
                loading: Propeller.AccountPaginator.loading_el,
                success: function (data, msg, xhr) {
                    $(Propeller.AccountPaginator.loading_el).html(data.content);

                    Propeller.AccountPaginator.init();
                    Propeller.Global.convertLocalDates();
                },
                error: function () {
                    console.log('error', arguments);
                }
            });

            return false;
        },
        do_paging: function (event) {
            event.preventDefault();
            event.stopPropagation();
            var current = Propeller.Global.parseQuery(window.location.search);

            current.action = $(Propeller.AccountPaginator.paging_container).data('action');
            current.ppage = $(this).data('page');

            if ($(this).attr('disabled') == 'disabled')
                return;

            Propeller.Global.scrollTo($(Propeller.AccountPaginator.scroll_to_el));

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: current,
                loading: Propeller.AccountPaginator.loading_el,
                success: function (data, msg, xhr) {
                    $(Propeller.AccountPaginator.loading_el).html(data.content);

                    Propeller.AccountPaginator.init();
                    Propeller.Global.convertLocalDates();
                },
                error: function () {
                    console.log('error', arguments);
                }
            });

            return false;
        },
        do_sorting: function (event) {
            event.preventDefault();
            event.stopPropagation();

            var $clickedLink = $(this);
            var current = Propeller.Global.parseQuery(window.location.search);

            // Get action from pagination container, with fallback logic
            var action = $(Propeller.AccountPaginator.paging_container).data('action');
            
            // Fallback: detect page type and set appropriate action
            if (!action) {
                if (window.location.pathname.indexOf('quotes') > -1 || $('.quotations-list').length > 0) {
                    action = 'propel_get_quotes';
                } else if (window.location.pathname.indexOf('orders') > -1 || $('.orders-list').length > 0 || $('.propeller-account-list').length > 0) {
                    action = 'propel_get_orders';
                } else {
                    action = 'propel_get_orders'; // default fallback
                }
            }
            
            current.action = action;
            current.sort_field = $clickedLink.data('sort-field');
            current.sort_order = $clickedLink.data('sort-order');
            
            // Debug output
            console.log('DEBUG SORTING: action =', action);
            console.log('DEBUG SORTING: current data =', current);

            // Reset pagination when sorting
            delete current.ppage;

            // Update URL without page reload
            var newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?' + Propeller.Global.buildQuery(current);
            window.history.pushState({}, '', newUrl);

            // Update active states immediately
            Propeller.AccountPaginator.updateSortingStates(current.sort_field, current.sort_order);

            Propeller.Global.scrollTo($(Propeller.AccountPaginator.scroll_to_el));

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: current,
                loading: Propeller.AccountPaginator.loading_el,
                success: function (data, msg, xhr) {
                    $(Propeller.AccountPaginator.loading_el).html(data.content);
                    Propeller.AccountPaginator.init();
                    Propeller.Global.convertLocalDates();
                    // Re-apply active states after content reload
                    Propeller.AccountPaginator.updateSortingStates(current.sort_field, current.sort_order);
                },
                error: function () {
                    console.log('error', arguments);
                }
            });

            return false;
        },
        do_mobile_sorting: function (event) {
            var $select = $(this);
            var sortValue = $select.val();
            var current = Propeller.Global.parseQuery(window.location.search);
            
            // Handle different mobile dropdown formats
            if ($select.hasClass('mobile-sort-select')) {
                // New quotations format - toggle order based on current state
                var currentField = $select.data('current-field');
                var currentOrder = $select.data('current-order');
                
                current.sort_field = sortValue;
                
                // If clicking same field, toggle order; otherwise use DESC as default
                if (currentField === sortValue) {
                    current.sort_order = (currentOrder === 'DESC') ? 'ASC' : 'DESC';
                } else {
                    current.sort_order = 'DESC';
                }
                
                // Update data attributes for next toggle
                $select.data('current-field', current.sort_field);
                $select.data('current-order', current.sort_order);
            } else {
                // Original orders format with pipe separator
                var sortParts = sortValue.split('|');
                if (sortParts.length !== 2) return;
                
                current.sort_field = sortParts[0];
                current.sort_order = sortParts[1];
            }

            // Get action from pagination container, with fallback logic
            var action = $(Propeller.AccountPaginator.paging_container).data('action');
            
            // Fallback: detect page type and set appropriate action
            if (!action) {
                if (window.location.pathname.indexOf('quotes') > -1 || $('.quotations-list').length > 0) {
                    action = 'propel_get_quotes';
                } else if (window.location.pathname.indexOf('orders') > -1 || $('.orders-list').length > 0 || $('.propeller-account-list').length > 0) {
                    action = 'propel_get_orders';
                } else {
                    action = 'propel_get_orders'; // default fallback
                }
            }
            
            current.action = action;

            // Reset pagination when sorting
            delete current.ppage;

            // Update URL without page reload
            var newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?' + Propeller.Global.buildQuery(current);
            window.history.pushState({}, '', newUrl);

            // Update active states immediately
            Propeller.AccountPaginator.updateSortingStates(current.sort_field, current.sort_order);

            Propeller.Global.scrollTo($(Propeller.AccountPaginator.scroll_to_el));

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: current,
                loading: Propeller.AccountPaginator.loading_el,
                success: function (data, msg, xhr) {
                    $(Propeller.AccountPaginator.loading_el).html(data.content);
                    Propeller.AccountPaginator.init();
                    Propeller.Global.convertLocalDates();
                    // Re-apply active states after content reload
                    Propeller.AccountPaginator.updateSortingStates(current.sort_field, current.sort_order);
                },
                error: function () {
                    console.log('error', arguments);
                }
            });
        },

        updateSortingStates: function (currentSortField, currentSortOrder) {
            // Update desktop sort links
            $('.sort-link').each(function() {
                var $link = $(this);
                var linkField = $link.data('sort-field');
                
                // Remove active class from all links
                $link.removeClass('active');
                
                // Add active class to current sort field
                if (linkField === currentSortField) {
                    $link.addClass('active');
                }
                
                // Update sort order for next click (toggle logic)
                var nextOrder = (linkField === currentSortField && currentSortOrder === 'DESC') ? 'ASC' : 'DESC';
                $link.data('sort-order', nextOrder);
                
                // Update sort icons
                var $icon = $link.find('.sort-icon');
                if (linkField === currentSortField) {
                    // Show current sort direction
                    $icon.removeClass('sort-none sort-asc sort-desc');
                    if (currentSortOrder === 'ASC') {
                        $icon.addClass('sort-asc').html('↑');
                    } else {
                        $icon.addClass('sort-desc').html('↓');
                    }
                } else {
                    // Show inactive state
                    $icon.removeClass('sort-asc sort-desc').addClass('sort-none').html('↕');
                }
            });
            
            // Update mobile dropdowns
            $('.orders-sort-mobile').val(currentSortField + '|' + currentSortOrder);
            
            // Update quotations mobile dropdown
            $('.mobile-sort-select').each(function() {
                var $select = $(this);
                $select.val(currentSortField);
                $select.data('current-field', currentSortField);
                $select.data('current-order', currentSortOrder);
            });
        }
    };

    //Propeller.AccountPaginator.init();

}(window.jQuery, window, document));