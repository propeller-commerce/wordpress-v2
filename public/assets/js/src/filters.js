(function ($, window, document) {

    Propeller.Filters = {
        sliders: [],
        slider_running: false,
        enumValuesetCache: {},
        init: function (initNumericFilters = true) {

            $(document).off('change').on('change', 'form.filterForm input:not(.numeric-min):not(.numeric-max):not(.stock-quantity-input)', this.filters_change);

            $(document).off('click', '.stock-toggle-btn').on('click', '.stock-toggle-btn', this.stock_toggle_click);
            $(document).off('click', '.btn-stock-quantity').on('click', '.btn-stock-quantity', this.stock_quantity_step);
            $(document).off('change', '.stock-quantity-input').on('change', '.stock-quantity-input', this.stock_quantity_change);
            $(document).off('keydown', '.stock-quantity-input').on('keydown', '.stock-quantity-input', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); $(this).blur(); }
            });

            $('a.btn-active-filter').off('click').on('click', this.active_filters_click);
            $('.btn-remove-active-filters').off('click').on('click', this.clear_filters);

            if (initNumericFilters)
                this.init_numeric_filters();

            $(document).off('propeller-search-success').on('propeller-search-success', this.init_filters);


            this.expand_filters();

            this.enum_init();
        },
        init_filters: function (event, filters, active_filter) {
            Propeller.Filters.redraw_filters(filters, active_filter);
            Propeller.Filters.enable_filters();
        },
        init_numeric_filters: function () {
            $('.numeric-filter').each(function (i, container) {
                var $min = $(container).find('.numeric-min');
                var $max = $(container).find('.numeric-max');
                var $el = $(container).find('.slider')[0];

                try {
                    // https://refreshless.com/nouislider/

                    var minName = $min.attr('name') || '';
                    var sliderKey = minName.replace(/\[from\]$/, '') || 'price';
                    var storageKey = 'propeller_slider_bounds_' + sliderKey;

                    var apiMin = Number($($el).data('min'));
                    var apiMax = Number($($el).data('max'));
                    var appliedFromAttr = $($el).data('from');
                    var appliedToAttr = $($el).data('to');
                    var appliedFrom = typeof appliedFromAttr != 'undefined' && appliedFromAttr !== '' ? Number(appliedFromAttr) : null;
                    var appliedTo = typeof appliedToAttr != 'undefined' && appliedToAttr !== '' ? Number(appliedToAttr) : null;

                    var saved = null;
                    try {
                        var raw = window.sessionStorage.getItem(storageKey);
                        if (raw) saved = JSON.parse(raw);
                    } catch (e) { saved = null; }

                    var widestMin = apiMin;
                    var widestMax = apiMax;
                    if (appliedFrom !== null) widestMin = Math.min(widestMin, appliedFrom);
                    if (appliedTo !== null) widestMax = Math.max(widestMax, appliedTo);
                    if (saved) {
                        widestMin = Math.min(widestMin, Number(saved.min));
                        widestMax = Math.max(widestMax, Number(saved.max));
                    }

                    try {
                        window.sessionStorage.setItem(storageKey, JSON.stringify({ min: widestMin, max: widestMax }));
                    } catch (e) { /* sessionStorage unavailable */ }

                    var sliderMin = widestMin;
                    var sliderMax = widestMax;

                    $min.attr('min', sliderMin).attr('max', sliderMax).data('min', sliderMin);
                    $max.attr('min', sliderMin).attr('max', sliderMax).data('max', sliderMax);

                    var startFrom = typeof $($el).data('from') != 'undefined' && $($el).data('from') !== '' ? $($el).data('from') : sliderMin;
                    var startTo = typeof $($el).data('to') != 'undefined' && $($el).data('to') !== '' ? $($el).data('to') : sliderMax;

                    var slider = noUiSlider.create($el, {
                        start: [startFrom, startTo],
                        connect: true,
                        range: {
                            'min': sliderMin,
                            'max': sliderMax
                        },
                        format: {
                            from: function (value) {
                                return Math.round(value);
                            },
                            to: function (value) {
                                return Math.round(value);
                            }
                        }
                    });

                    slider.on('slide', function (values) {
                        $min.val(values[0]);
                        $max.val(values[1]);
                    });

                    slider.on('set', function (values) {
                        if (!Propeller.Filters.slider_running) {
                            Propeller.Filters.slider_running = true;
                            var $form = $($el).closest('form');
                            var slug = $form.find('input[name="prop_value"]').val();
                            var $typeInput = $form.find('input[name$="[type]"]');

                            var slider_filters = [
                                {
                                    name: $min.attr('name'),
                                    value: values[0]
                                },
                                {
                                    name: $max.attr('name'),
                                    value: values[1]
                                }
                            ];

                            if ($typeInput.length && $typeInput.val()) {
                                slider_filters.push({
                                    name: $typeInput.attr('name'),
                                    value: $typeInput.val()
                                });
                            }

                            Propeller.Filters.apply_filter(slider_filters, slug, true, function () {
                                Propeller.Filters.slider_running = false;
                            });
                        }
                    });

                    $min.off("keypress").on("keypress", Propeller.Filters.min_max_keypress);
                    $max.off("keypress").on("keypress", Propeller.Filters.min_max_keypress);

                    $min.off("change").on("change", Propeller.Filters.handle_min);
                    $max.off("change").on("change", Propeller.Filters.handle_max);

                    Propeller.Filters.sliders.push(slider);
                }
                catch (ex) {
                    // probably slider is already initialized
                }
            });
        },
        min_max_keypress: function (e) {
            var keycode = (e.keyCode ? e.keyCode : e.which);
            if (keycode == '13') {
                e.preventDefault();
                e.stopPropagation();

                $(this).trigger('change');

                return false;
            }
        },
        handle_min: function (e) {
            var slider = $(this).closest('form').find('.slider')[0];
            var range = slider.noUiSlider.options.range;
            var rangeMin = Number(range.min);
            var rangeMax = Number(range.max);
            var typed = parseInt($(this).val(), 10);

            if (isNaN(typed) || typed < rangeMin)
                typed = rangeMin;
            else if (typed > rangeMax)
                typed = rangeMax;

            $(this).val(typed);
            slider.noUiSlider.set([typed, null], true);
        },
        handle_max: function (e) {
            var slider = $(this).closest('form').find('.slider')[0];
            var range = slider.noUiSlider.options.range;
            var rangeMin = Number(range.min);
            var rangeMax = Number(range.max);
            var typed = parseInt($(this).val(), 10);

            if (isNaN(typed) || typed > rangeMax)
                typed = rangeMax;
            else if (typed < rangeMin)
                typed = rangeMin;

            $(this).val(typed);
            slider.noUiSlider.set([null, typed], true);
        },
        filters_change: function (event) {
            var slug = $(this).closest('form').find('input[name="prop_value"]').val();

            Propeller.Filters.apply_filter([{
                name: $(this).attr('name'),
                value: $(this).attr('value'),
                type: $(this).data('type')
            }],
                slug,
                $(this).is(':checked')
            );
        },
        stock_toggle_click: function () {
            var $btn = $(this);
            var state = $btn.data('stock-state');
            var on = state === 'in-stock';
            var $form = $btn.closest('form');
            var slug = $form.find('input[name="prop_value"]').val();
            var $qty = $form.find('.stock-quantity-input');

            var $group = $btn.closest('.stock-toggle-group');
            $group.find('.stock-toggle-btn').removeClass('active').attr('aria-pressed', 'false');
            $btn.addClass('active').attr('aria-pressed', 'true');

            $form.find('.stock-quantity-wrapper').toggleClass('d-none', !on);
            $qty.prop('disabled', !on);

            var min = Math.max(1, parseInt($qty.val(), 10) || 1);
            $qty.val(min);

            Propeller.Filters.apply_filter(
                [{ name: 'stock[min]', value: min }],
                slug,
                on
            );
        },
        stock_quantity_step: function () {
            var $qty = $(this).closest('.stock-quantity-stepper').find('.stock-quantity-input');

            if ($qty.prop('disabled'))
                return;

            var current = Math.max(1, parseInt($qty.val(), 10) || 1);
            var next = $(this).data('type') === 'plus' ? current + 1 : current - 1;

            if (next < 1)
                next = 1;

            if (next === current)
                return;

            $qty.val(next).trigger('change');
        },
        stock_quantity_change: function () {
            var $form = $(this).closest('form');
            var slug = $form.find('input[name="prop_value"]').val();
            var min = Math.max(1, parseInt($(this).val(), 10) || 1);

            $(this).val(min);

            Propeller.Filters.apply_filter(
                [{ name: 'stock[min]', value: min }],
                slug,
                true
            );
        },
        apply_filter: function (filters, slug, do_add, callback = null, current = {}) {
            Propeller.Filters.disable_filters();

            var pageUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;

            if (window.location.href.indexOf('?') > -1) {
                var urlParams = Propeller.Global.parseQuery(window.location.search);
                // Merge URL parameters with current object, giving priority to URL parameters
                for (var param in urlParams) {
                    if (urlParams.hasOwnProperty(param)) {
                        current[param] = urlParams[param];
                    }
                }
            }

            for (var i = 0; i < filters.length; i++) {
                if (do_add) {
                    if (filters[i].name.indexOf('[from]') > -1 || filters[i].name.indexOf('[to]') > -1 || filters[i].name.indexOf('[type]') > -1 || filters[i].name.indexOf('[min]') > -1) {
                        current[filters[i].name] = filters[i].value;
                    }
                    else {
                        if (typeof current[filters[i].name] == 'undefined')
                            current[filters[i].name] = [];

                        current[filters[i].name].push(encodeURIComponent(filters[i].value));

                        if (typeof current[filters[i].name + '[type]'] == 'undefined')
                            current[filters[i].name + '[type]'] = filters[i].type;
                    }
                }
                else {
                    if (typeof current[filters[i].name] == 'object') {
                        var filterIndex = current[filters[i].name].indexOf(filters[i].value);

                        current[filters[i].name].splice(filterIndex, 1);

                        if (current[filters[i].name].length == 0) {
                            delete current[filters[i].name];

                            if (typeof current[filters[i].name + '[type]'] != 'undefined')
                                delete current[filters[i].name + '[type]'];
                        }
                    }
                    else {
                        delete current[filters[i].name];
                    }
                }
            }

            // remove the page prop when changing filters
            delete current.ppage;
            delete current.active_filter;

            var path = '';
            var obj_id = null;

            if (slug == '') {
                if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.category) > -1)
                    path = PropellerHelper.slugs.category;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.search) > -1)
                    path = PropellerHelper.slugs.search;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.brand) > -1)
                    path = PropellerHelper.slugs.brand;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.machines) > -1)
                    path = PropellerHelper.slugs.machines;

                var url_chunks = new RegExp(`\/(${path})\/(.*?)\/`).exec(window.location.pathname);

                if (url_chunks !== null) {
                    if (PropellerHelper.behavior.ids_in_url) {
                        id_chunks = url_chunks[2].split('/');

                        slug = id_chunks[1];
                        obj_id = id_chunks[0];
                    }
                    else
                        slug = url_chunks[2];
                }
            }

            // Ensure action is set from container if not already set
            if (!current.action) {
                current.action = $(Propeller.product_container).parent().data('action');
            }

            // Get prop_name and prop_value from parent container
            var propName = $(Propeller.product_container).parent().data('prop_name');
            var propValue = $(Propeller.product_container).parent().data('prop_value');

            if (propName && propValue) {
                current[propName] = propValue;
            }

            // ALWAYS ensure manufacturers is set for brand pages
            if (!current.manufacturers) {
                // First try to extract from URL path
                if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.brand) > -1) {
                    var brandPath = PropellerHelper.slugs.brand;
                    var brandRegex = new RegExp(`\/(${brandPath})\/(.*?)\/`);
                    var brandChunks = brandRegex.exec(window.location.pathname);

                    if (brandChunks !== null) {
                        var brandSlug = brandChunks[2];
                        current.action = 'propel_do_brand';
                        current.manufacturers = brandSlug;
                    }
                }
            }

            current.view = $(Propeller.product_container).parent().data('liststyle');
            current.offset = $('select[name="catalog-offset"]').val();
            current.sortInputs = $('select[name="catalog-sort"]').val();

            if (do_add)
                current.active_filter = filters[0].name;

            if (!obj_id && PropellerHelper.behavior.ids_in_url && window.location.pathname.indexOf('/' + PropellerHelper.slugs.category) > -1) {
                if (typeof $(Propeller.product_container).parent().data('obid') != 'undefined' && $(Propeller.product_container).parent().data('obid') != '') {
                    obj_id = $(Propeller.product_container).parent().data('obid');
                }
                else {
                    path = PropellerHelper.slugs.category;

                    var url_chunks = new RegExp(`\/(${path})\/(.*?)\/`).exec(window.location.pathname);

                    if (url_chunks !== null) {
                        if (PropellerHelper.behavior.ids_in_url) {
                            id_chunks = url_chunks[2].split('/');

                            obj_id = id_chunks[0];
                        }
                    }
                }

                if (obj_id)
                    current.obid = obj_id;
            }

            pageUrl += '?' + Propeller.Global.buildQuery(current);

            Propeller.Global.changeAjaxPage(current, $(document).attr('title'), pageUrl);

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: current,
                loading: Propeller.product_container,
                success: function (data, msg, xhr) {
                    // Ensure any existing overlays are properly removed
                    if (xhr.loader) {
                        xhr.loader.hide();
                        xhr.loader = null;
                    }
                    $(Propeller.product_container).html(data.content);

                    Propeller.Filters.redraw_filters(data.filters, current.active_filter);

                    Propeller.Filters.enable_filters();

                    if (typeof data.categories != 'undefined')
                        Propeller.Filters.redraw_categories(data.categories);

                    Propeller.Frontend.init();
                    Propeller.CatalogListstyle.init(current.view);

                    if (callback && typeof callback == 'function')
                        callback();

                    // custom event filters appllied
                },
                error: function () {
                    console.log('error', arguments);
                }
            });
        },
        disable_filters: function () {
            $("form.filterForm .slider").each(function (i, el) {
                el.setAttribute("disabled", true);
            });

            $("form.filterForm :input").prop("disabled", true);
        },
        enable_filters: function () {
            $("form.filterForm .slider").each(function (i, el) {
                el.removeAttribute("disabled");
            });

            $("form.filterForm :input").prop("disabled", false);
        },
        clear_filters: function (event) {
            event.preventDefault();

            try {
                var keysToRemove = [];
                for (var i = 0; i < window.sessionStorage.length; i++) {
                    var k = window.sessionStorage.key(i);
                    if (k && k.indexOf('propeller_slider_bounds_') === 0)
                        keysToRemove.push(k);
                }
                for (var j = 0; j < keysToRemove.length; j++)
                    window.sessionStorage.removeItem(keysToRemove[j]);
            } catch (e) { /* sessionStorage unavailable */ }

            $("form.filterForm :input").prop('checked', false);

            $('form.filterForm .slider').each(function () {
                if (!this.noUiSlider) return;

                var range = this.noUiSlider.options.range;
                var resetMin = Number(range.min);
                var resetMax = Number(range.max);
                var $sliderForm = $(this).closest('form');

                this.noUiSlider.set([resetMin, resetMax], false);
                $sliderForm.find('.numeric-min').val(resetMin);
                $sliderForm.find('.numeric-max').val(resetMax);
            });

            $('.filter-container .numeric-filter').removeClass('show');
            $('.filter-container .filter > button.btn-filter').attr('aria-expanded', 'false');

            // Reset stock filter UI: return the segmented toggle to "All products",
            // hide/disable/reset the stepper, and collapse the block.
            var $stockContainer = $('#stock_filter_container');
            if ($stockContainer.length) {
                var $stockForm = $stockContainer.find('form');
                $stockForm.find('.stock-toggle-btn').removeClass('active').attr('aria-pressed', 'false');
                $stockForm.find('.stock-toggle-btn[data-stock-state="all"]').addClass('active').attr('aria-pressed', 'true');
                $stockForm.find('.stock-quantity-wrapper').addClass('d-none');
                $stockForm.find('.stock-quantity-input').prop('disabled', true).val(1);
                $stockContainer.find('.text-filter').removeClass('show');
            }

            var pageUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;

            var slug = $('form.filterForm:first').find('input[name="prop_value"]').val();

            var current = {};
            if (window.location.href.indexOf('?') > -1)
                current = Propeller.Global.parseQuery(window.location.search);


            for (var prop in current) {
                if (typeof current[prop] == 'object')
                    delete current[prop];
                else if (typeof current[prop] == 'string' && prop.includes('['))
                    delete current[prop];
            }

            if (typeof current.term != 'undefined')
                delete current.term;

            delete current.ppage;
            delete current.active_filter;

            var path = '';
            var obj_id = null;

            if (slug == '') {
                if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.category) > -1)
                    path = PropellerHelper.slugs.category;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.search) > -1)
                    path = PropellerHelper.slugs.search;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.brand) > -1)
                    path = PropellerHelper.slugs.brand;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.machines) > -1)
                    path = PropellerHelper.slugs.machines;

                var url_chunks = new RegExp(`\/(${path})\/(.*?)\/`).exec(window.location.pathname);
                if (url_chunks !== null) {
                    if (PropellerHelper.behavior.ids_in_url) {
                        id_chunks = url_chunks[2].split('/');

                        slug = id_chunks[1];
                        obj_id = id_chunks[0];
                    }
                    else
                        slug = url_chunks[2];
                }
            }

            if (!obj_id && PropellerHelper.behavior.ids_in_url && window.location.pathname.indexOf('/' + PropellerHelper.slugs.category) > -1) {
                path = PropellerHelper.slugs.category;

                var url_chunks = new RegExp(`\/(${path})\/(.*?)\/`).exec(window.location.pathname);

                if (url_chunks !== null) {
                    if (PropellerHelper.behavior.ids_in_url) {
                        id_chunks = url_chunks[2].split('/');

                        obj_id = id_chunks[0];
                    }
                }

                if (obj_id)
                    current.obid = obj_id;
            }

            current.action = $('form.filterForm:first').find('input[name="action"]').val();

            // Get prop_name and prop_value from filter form
            var propName = $('form.filterForm:first').find('input[name="prop_name"]').val();
            var propValue = $('form.filterForm:first').find('input[name="prop_value"]').val();

            if (propName && propValue) {
                current[propName] = propValue;
            }

            // ALWAYS ensure manufacturers is set for brand pages
            if (!current.manufacturers && window.location.pathname.indexOf('/' + PropellerHelper.slugs.brand) > -1) {
                var brandPath = PropellerHelper.slugs.brand;
                var brandRegex = new RegExp(`\/(${brandPath})\/(.*?)\/`);
                var brandChunks = brandRegex.exec(window.location.pathname);

                if (brandChunks !== null) {
                    var brandSlug = brandChunks[2];
                    current.action = 'do_brand';
                    current.manufacturers = brandSlug;
                }
            }

            current.view = $(Propeller.product_container).parent().data('liststyle');

            pageUrl += '?' + Propeller.Global.buildQuery(current);

            Propeller.Global.changeAjaxPage(current, $(document).attr('title'), pageUrl);

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: current,
                loading: Propeller.product_container,
                success: function (data, msg, xhr) {
                    $(Propeller.product_container).html(data.content);

                    Propeller.Filters.redraw_filters(data.filters, null);

                    Propeller.Filters.enable_filters();

                    if (typeof data.categories != 'undefined')
                        Propeller.Filters.redraw_categories(data.categories);

                    Propeller.Frontend.init();
                    Propeller.CatalogListstyle.init(current.view);
                },
                error: function () {
                    console.log('error', arguments);
                }
            });

            return false;
        },
        clear_term_filter: function (term_obj) {
            event.preventDefault();

            var pageUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;

            var slug = $('form.filterForm:first').find('input[name="prop_value"]').val();

            var current = {};
            if (window.location.href.indexOf('?') > -1)
                current = Propeller.Global.parseQuery(window.location.search);

            delete current.term;
            delete current.ppage;
            delete current.active_filter;

            var path = '';
            var obj_id = null;

            if (slug == '') {
                if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.category) > -1)
                    path = PropellerHelper.slugs.category;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.search) > -1)
                    path = PropellerHelper.slugs.search;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.brand) > -1)
                    path = PropellerHelper.slugs.brand;
                else if (window.location.pathname.indexOf('/' + PropellerHelper.slugs.machines) > -1)
                    path = PropellerHelper.slugs.machines;

                var url_chunks = new RegExp(`\/(${path})\/(.*?)\/`).exec(window.location.pathname);
                if (url_chunks !== null) {
                    if (PropellerHelper.behavior.ids_in_url) {
                        id_chunks = url_chunks[2].split('/');

                        slug = id_chunks[1];
                        obj_id = id_chunks[0];
                    }
                    else
                        slug = url_chunks[2];
                }
            }

            if (!obj_id && PropellerHelper.behavior.ids_in_url && window.location.pathname.indexOf('/' + PropellerHelper.slugs.category) > -1) {
                path = PropellerHelper.slugs.category;

                var url_chunks = new RegExp(`\/(${path})\/(.*?)\/`).exec(window.location.pathname);

                if (url_chunks !== null) {
                    if (PropellerHelper.behavior.ids_in_url) {
                        id_chunks = url_chunks[2].split('/');

                        obj_id = id_chunks[0];
                    }
                }

                if (obj_id)
                    current.obid = obj_id;
            }

            current.action = $('form.filterForm:first').find('input[name="action"]').val();

            // Get prop_name and prop_value from filter form
            var propName = $('form.filterForm:first').find('input[name="prop_name"]').val();
            var propValue = $('form.filterForm:first').find('input[name="prop_value"]').val();

            if (propName && propValue) {
                current[propName] = propValue;
            }

            // ALWAYS ensure manufacturers is set for brand pages
            if (!current.manufacturers && window.location.pathname.indexOf('/' + PropellerHelper.slugs.brand) > -1) {
                var brandPath = PropellerHelper.slugs.brand;
                var brandRegex = new RegExp(`\/(${brandPath})\/(.*?)\/`);
                var brandChunks = brandRegex.exec(window.location.pathname);

                if (brandChunks !== null) {
                    var brandSlug = brandChunks[2];
                    current.action = 'propel_do_brand';
                    current.manufacturers = brandSlug;
                }
            }

            current.view = $(Propeller.product_container).parent().data('liststyle');

            pageUrl += '?' + Propeller.Global.buildQuery(current);

            Propeller.Global.changeAjaxPage(current, $(document).attr('title'), pageUrl);

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: current,
                loading: Propeller.product_container,
                success: function (data, msg, xhr) {
                    $(Propeller.product_container).html(data.content);

                    Propeller.Filters.redraw_filters(data.filters, null);

                    Propeller.Filters.enable_filters();

                    if (typeof data.categories != 'undefined')
                        Propeller.Filters.redraw_categories(data.categories);

                    Propeller.Frontend.init();
                    Propeller.CatalogListstyle.init(current.view);
                },
                error: function () {
                    console.log('error', arguments);
                }
            });

            return false;
        },
        active_filters_click: function (event) {
            if ($(this).data('type') == 'stock') {
                var $stockContainer = $('#stock_filter_container');
                var $stockForm = $stockContainer.find('form');
                var slug = $stockForm.find('input[name="prop_value"]').val();

                // Reset segmented toggle to "All products".
                $stockForm.find('.stock-toggle-btn').removeClass('active').attr('aria-pressed', 'false');
                $stockForm.find('.stock-toggle-btn[data-stock-state="all"]').addClass('active').attr('aria-pressed', 'true');

                // Reset quantity stepper.
                $stockForm.find('.stock-quantity-wrapper').addClass('d-none');
                $stockForm.find('.stock-quantity-input').prop('disabled', true).val(1);

                // Collapse the block, matching other filters.
                $stockContainer.find('.text-filter').removeClass('show');
                $stockContainer.find('button.btn-filter').attr('aria-expanded', 'false');

                Propeller.Filters.apply_filter(
                    [{ name: 'stock[min]', value: 1 }],
                    slug,
                    false
                );

                return;
            }

            if ($(this).data('type') == 'price') {
                Propeller.Filters.slider_running = true;
                var $priceForm = $('input[name="price[from]"]').closest('form');
                var slug = $priceForm.find('input[name="prop_value"]').val();
                var priceSlider = $priceForm.find('.slider')[0];
                var resetMin = null;
                var resetMax = null;

                if (priceSlider && priceSlider.noUiSlider) {
                    var priceRange = priceSlider.noUiSlider.options.range;
                    resetMin = Number(priceRange.min);
                    resetMax = Number(priceRange.max);

                    priceSlider.noUiSlider.set([resetMin, resetMax], false);
                    $priceForm.find('input[name="price[from]"]').val(resetMin);
                    $priceForm.find('input[name="price[to]"]').val(resetMax);
                }

                var $priceContainer = $('#price_filter_container');
                $priceContainer.find('.numeric-filter').removeClass('show');
                $priceContainer.find('button.btn-filter').attr('aria-expanded', 'false');

                Propeller.Filters.apply_filter(
                    [
                        { name: 'price[from]', value: resetMin !== null ? resetMin : $priceForm.find('input[name="price[from]"]').val() },
                        { name: 'price[to]', value: resetMax !== null ? resetMax : $priceForm.find('input[name="price[to]"]').val() }
                    ], slug, false, function () {
                        Propeller.Filters.slider_running = false;
                    });
            }
            else if ($(this).hasClass('btn-active-filter-range')) {
                Propeller.Filters.slider_running = true;
                var attr_name = $(this).data('filter');
                var $form = $('input[name="' + attr_name + '[from]"]').closest('form');
                var slug = $form.find('input[name="prop_value"]').val();
                var rangeSlider = $form.find('.slider')[0];

                if (rangeSlider && rangeSlider.noUiSlider) {
                    var rangeBounds = rangeSlider.noUiSlider.options.range;
                    rangeSlider.noUiSlider.set([Number(rangeBounds.min), Number(rangeBounds.max)], false);
                    $form.find('input[name="' + attr_name + '[from]"]').val(Number(rangeBounds.min));
                    $form.find('input[name="' + attr_name + '[to]"]').val(Number(rangeBounds.max));
                }

                Propeller.Filters.apply_filter(
                    [
                        { name: attr_name + '[from]', value: $(this).data('from') },
                        { name: attr_name + '[to]', value: $(this).data('to') },
                        { name: attr_name + '[type]', value: $(this).data('type') }
                    ], slug, false, function () {
                        Propeller.Filters.slider_running = false;
                    });
            }
            else {
                var attr_name = $(this).data('filter');
                var attr_value = $(this).data('value');

                if ($(this).hasClass('btn-active-filter-term')) {
                    Propeller.Filters.clear_term_filter(this);
                }
                else {
                    $('input[name="' + attr_name + '[]"][value="' + attr_value + '"]').prop('checked', false).change();
                }
            }
        },
        redraw_categories: function (categories) {
            if (!$('#propeller-catalog-filters').find('.catalog-menu').length)
                $('#propeller-catalog-filters').prepend(categories);
        },
        redraw_filters: function (filters, active_filter) {
            if (!$('#propeller-catalog-filters').find('.filter-container').length) {
                $('#propeller-catalog-filters').append(filters);
                Propeller.Filters.init(true);

                return;
            }

            $('#filtered_results').html($('#catalog_total').html());

            var newFilterContainer = $(filters);
            var oldFiltersContainer = $('.filter-container');

            var newFilters = $(filters).find('.filter');
            var oldFilters = $(oldFiltersContainer).find('.filter');

            for (var i = 0; i < newFilters.length; i++) {
                if (typeof $(newFilters[i]).attr('id') == 'undefined')
                    continue;

                if ($(newFilters[i]).attr('id') == 'price_filter_container' && active_filter == 'price_from') {
                    continue;
                }

                if ($(newFilters[i]).attr('id') != 'price_filter_container' && $(newFilters[i]).attr('id') != 'stock_filter_container') { // don't update the price or stock filter
                    if ($(newFilters[i]).attr('id') == active_filter && $(oldFiltersContainer).find('#' + active_filter).length > 0)
                        $(oldFiltersContainer).find('#' + active_filter).replaceWith(newFilters[i]);
                    else if ($(oldFiltersContainer).find('#' + $(newFilters[i]).attr('id')).length > 0)
                        $(oldFiltersContainer).find('#' + $(newFilters[i]).attr('id')).replaceWith(newFilters[i]);
                    else if ($(oldFiltersContainer).find('#' + $(newFilters[i]).attr('id')).length == 0) {
                        if (i > 0) {
                            if (typeof $(newFilters[i - 1]).attr('id') == 'undefined')
                                $(oldFiltersContainer).append(newFilters[i]);
                            else
                                $(oldFiltersContainer).find('#' + $(newFilters[i - 1]).attr('id')).after(newFilters[i]);
                        }
                        else
                            $(oldFiltersContainer).prepend(newFilters[i]);
                    }
                }
            }

            for (var i = 0; i < oldFilters.length; i++) {
                if (typeof $(oldFilters[i]).attr('id') == 'undefined')
                    continue;

                if ($(oldFilters[i]).attr('id') == active_filter)
                    continue;

                if ($(newFilterContainer).find('#' + $(oldFilters[i]).attr('id')).length == 0)
                    $(oldFilters[i]).remove();
            }

            var currentFilters = $('.filter-container').find('.filter').not('#price_filter_container').not('#stock_filter_container');
            if (currentFilters.length) {
                for (var i = 0; i < currentFilters.length; i++) {
                    if ($(currentFilters[i]).find('.form-check').length == 0
                        && $(currentFilters[i]).find('.numeric-filter').length == 0)
                        $(currentFilters[i]).remove();
                }
            }

            Propeller.Filters.init(true);

        },
        enum_init: function () {
            // Bind lazy fetch on ENUM filter expand.
            $(document)
                .off('show.bs.collapse.enum')
                .on('show.bs.collapse.enum', '.filter[data-filter-type="ENUM"] .text-filter', function () {
                    var $filter = $(this).closest('.filter[data-filter-type="ENUM"]');
                    Propeller.Filters.load_enum_valueset($filter.data('valueset-id'));
                });

            // Relabel any already-open ENUM filters and all ENUM chips on load/redraw.
            Propeller.Filters.relabel_all_enum();
        },
        relabel_all_enum: function () {
            var ids = {};

            $('.filter[data-filter-type="ENUM"]').each(function () {
                var id = $(this).data('valueset-id');
                // Only fetch for filters currently expanded; collapsed ones fetch on open.
                if (id && $(this).find('.text-filter.show').length)
                    ids[id] = true;
            });

            $('a.btn-active-filter[data-valueset-id]').each(function () {
                var id = $(this).data('valueset-id');
                if (id) ids[id] = true;
            });

            Object.keys(ids).forEach(function (id) {
                Propeller.Filters.load_enum_valueset(id);
            });
        },
        load_enum_valueset: function (valueset_id) {
            if (!valueset_id)
                return;

            valueset_id = String(valueset_id);

            if (Propeller.Filters.enumValuesetCache.hasOwnProperty(valueset_id)) {
                Propeller.Filters.apply_enum_map(valueset_id, Propeller.Filters.enumValuesetCache[valueset_id]);
                return;
            }

            Propeller.Ajax.call({
                url: PropellerHelper.ajax_url,
                method: 'POST',
                data: {
                    action: 'propel_do_enum_valueset',
                    valueset_id: valueset_id,
                    lang: PropellerHelper.language
                },
                success: function (response) {
                    var map = (response && response.data && response.data.map) ? response.data.map : {};
                    Propeller.Filters.enumValuesetCache[valueset_id] = map;
                    Propeller.Filters.apply_enum_map(valueset_id, map);
                },
                error: function () {
                    // On failure, reveal raw codes rather than leaving a stuck skeleton.
                    Propeller.Filters.reveal_enum_pending(valueset_id);
                }
            });
        },
        apply_enum_map: function (valueset_id, map) {
            if (!map) map = {};

            // Relabel filter option rows, then reveal the row (matched → description, unmatched → raw code).
            $('.filter[data-valueset-id="' + valueset_id + '"] .form-check').each(function () {
                var $label = $(this).find('label span.value');
                var code = $.trim($label.text());
                if (map.hasOwnProperty(code) && map[code])
                    $label.text(map[code]);
                $(this).removeClass('is-enum-pending');
            });

            // Relabel selected-filter chips, then reveal the chip.
            $('a.btn-active-filter[data-valueset-id="' + valueset_id + '"]').each(function () {
                var code = $(this).data('value');
                var $label = $(this).find('span.active-filter-name');
                if (typeof code !== 'undefined') {
                    code = String(code);
                    if (map.hasOwnProperty(code) && map[code])
                        $label.text(map[code]);
                }
                $(this).removeClass('is-enum-pending');
            });
        },
        reveal_enum_pending: function (valueset_id) {
            $('.filter[data-valueset-id="' + valueset_id + '"] .form-check.is-enum-pending, ' +
              'a.btn-active-filter[data-valueset-id="' + valueset_id + '"].is-enum-pending')
                .removeClass('is-enum-pending');
        },
        expand_filters: function () {
            $('.filter-container div.filter').each(function (i, container) {
                var current = {};
                if (window.location.href.indexOf('?') > -1)
                    current = Propeller.Global.parseQuery(window.location.search);

                if ($(container).attr('id') == 'price_filter_container') {
                    if ((typeof current['price[from]'] != 'undefined' || typeof current['price[to]'] != 'undefined') && !$(container).find('div.numeric-filter').hasClass('show'))
                        $(container).find('button.btn-filter').click();
                } else if ($(container).find('div.numeric-filter').length > 0) {
                    var $rangeInput = $(container).find('input.numeric-min, input.numeric-max').first();
                    var rangeName = $rangeInput.attr('name');
                    var attrName = rangeName ? rangeName.replace(/\[(from|to)\]$/, '') : null;

                    if (attrName && (typeof current[attrName + '[from]'] != 'undefined' || typeof current[attrName + '[to]'] != 'undefined')
                        && !$(container).find('div.numeric-filter').hasClass('show'))
                        $(container).find('button.btn-filter').click();
                } else if ($(container).attr('id') == 'stock_filter_container') {
                    var stockActive = current['stock[min]'] !== undefined || (current['stock'] && current['stock']['min'] !== undefined);
                    if (stockActive && $(container).find('button.btn-filter').attr('aria-expanded') == 'false')
                        $(container).find('button.btn-filter').click();
                } else {
                    if ($(container).find('form .form-check-input:checked').length > 0 && $(container).find('button.btn-filter').attr('aria-expanded') == 'false')
                        $(container).find('button.btn-filter').click();
                }
            });
        }
    };
    //Propeller.Filters.init();

}(window.jQuery, window, document));