(function ($, window, document) {

    Propeller.Ajax = {
        overlay: null,
        lazyload: null,
        init: function () {
            if (!this.lazyload && PropellerHelper.behavior.lazyload_images) {
                var lazy_options = {};

                // lazy_options.data_src = 'data_src';
                // lazy_options.use_native = true;

                lazy_options.treshold = 100;
                this.lazyload = new LazyLoad(lazy_options);
            }
        },
        hide_loader: function (xhr) {
            if (typeof xhr.loader != 'undefined' && xhr.loader) {
                xhr.loader.hide();
                xhr.loader = null;
            }
        },
        // Remove any loading overlay left on an element, including the inline blur
        // filter PlainOverlay can leave behind when show/hide calls overlap.
        clear_overlay: function (loading) {
            if (!loading)
                return;

            var $el = $(loading);

            if (!$el.length)
                return;

            if ($el.data('plainOverlay'))
                $el.data('plainOverlay').hide();

            if ($el[0].style && $el[0].style.filter)
                $el[0].style.filter = '';
        },
        // Nonces are bound to the Propeller session, so they can only come from the
        // uncacheable propel_get_nonce endpoint - never from page markup, which may
        // have been cached and served to a different session.
        resolve_nonce: function () {
            return window.newnonce || null;
        },
        call: function (args) {
            var nonce = Propeller.Ajax.resolve_nonce();

            if (nonce)
                return Propeller.Ajax.send(args, nonce);

            // No nonce yet. Reuse an in-flight fetch if there is one, otherwise start
            // it, then send once it settles - success or failure. This never re-enters
            // call(), so a failing propel_get_nonce cannot produce a request loop.
            //
            // Do not weaken this gate. ajax.php calls session_start() on every AJAX
            // hit, so two requests racing before a session cookie exists each create
            // their own session and one nonce is orphaned - the request carrying it
            // then fails its security check for no visible reason. Funnelling cold
            // requests through one shared promise is what prevents that, which makes
            // this a correctness guarantee rather than a request-count optimisation.
            // Anything issuing plugin AJAX outside Propeller.Ajax.call reintroduces it.
            var ready = (window.nonceReady && window.nonceReady.state() === 'pending')
                ? window.nonceReady
                : (Propeller.hasOwnProperty('Global') ? Propeller.Global.get_nonce() : null);

            if (!ready)
                return Propeller.Ajax.send(args, '');

            var deferred = $.Deferred();

            ready.always(function () {
                Propeller.Ajax.send(args, Propeller.Ajax.resolve_nonce() || '')
                    .done(function () { deferred.resolveWith(this, arguments); })
                    .fail(function () { deferred.rejectWith(this, arguments); });
            });

            // The deferred send owns the overlay from here.
            deferred.always(function () {
                Propeller.Ajax.clear_overlay(args.loading);
            });

            return deferred.promise();
        },
        send: function (args, nonce) {
            var opts = {};
            var loading = args.loading || null;

            opts.url = args.url;
            opts.type = args.method || 'GET';
            opts.data = args.data || {};
            opts.dataType = args.dataType || 'json';
            opts.error = args.error || null;
            // Every handler reports a rejected nonce with wp_send_json_error() and no
            // status code, so WordPress answers HTTP 200 with {"success":false,...}.
            // jQuery routes that to success, and callers that render data.content
            // would blank their own widget. Treat the envelope as the failure signal.
            opts.success = function (data, textStatus, xhr) {
                if (data && typeof data === 'object' && data.success === false) {
                    if (PropellerHelper.debug)
                        console.warn('Propeller.Ajax: request rejected for', opts.data.action, data);

                    if (args.error)
                        args.error.call(this, xhr, 'error', (data.data && data.data.message) || 'Request failed');

                    return;
                }

                if (args.success)
                    args.success.apply(this, arguments);
            };
            opts.complete = function (xhr, success) {
                // hide the loader and remove it's instance
                if (typeof opts.loader != 'undefined' && opts.loader) {
                    opts.loader.hide();
                    opts.loader = null;
                }

                // Additional cleanup: ensure any remaining overlays are removed
                Propeller.Ajax.clear_overlay(loading);

                if (typeof Propeller.Ajax.lazyload != 'undefined' && Propeller.Ajax.lazyload) {
                    Propeller.Ajax.lazyload.update();
                }
            }

            opts.data.nonce = nonce || '';
            opts.data.lang = PropellerHelper.language;

            if (!opts.data.nonce && PropellerHelper.debug)
                console.warn('Propeller.Ajax: no nonce available for', opts.data.action);

            opts.loader = null;

            if (loading) {
                Propeller.Ajax.clear_overlay(loading);

                opts.loader = PlainOverlay.show($(loading)[0], {
                    blur: 2,
                    opacity: 0.6,
                    fillColor: '#888',
                    style: {
                        // backgroundColor: 'rgba(136, 136, 136, 0.6)',
                        backgroundColor: 'transparent',
                        cursor: 'wait',
                        zIndex: 9000,
                        // face: `${PropellerHelper.base_assets_url}/img/loading.gif`
                        // face: document.getElementById('purchase_auth_loading_img')
                    }
                });
            }

            var ajax = $.ajax(opts);

            ajax.loader = opts.loader;

            return ajax;
        }
    };

    // $(function() {
    //     if (typeof Propeller.Ajax.lazyload != 'undefined' && Propeller.Ajax.lazyload) {
    //         Propeller.Ajax.lazyload.update();
    //     }
    // });

}(window.jQuery, window, document));