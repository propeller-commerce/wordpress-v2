=== Propeller Ecommerce v2 ===
Contributors: Propeller Ecommerce v2
Tags: b2b, ecommerce, propeller, graphql, wholesale
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 1.5.0
Requires PHP: 8.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Add a complete B2B ecommerce portal to your WordPress site powered by Propeller Commerce and GraphQL API V2.

== Description ==

**Propeller Ecommerce v2** gives your WordPress site a full B2B customer portal where your buyers can browse your catalog, see their own prices, place orders, request quotes and manage their account. Connect the plugin to your Propeller environment and you have a working storefront without building a custom frontend.

All product data, pricing rules and order processing live in Propeller. The plugin fetches everything in real time through the GraphQL API V2 so your WordPress site always shows up-to-date information. WordPress stays your CMS for pages, blog posts and content while Propeller handles the commerce.

One package, everything included. There are no paid add-ons, premium tiers or feature unlocks. Every B2B capability ships with the plugin out of the box.

= Features =

* Product catalog with filtering, sorting and multiple view modes
* Product detail pages with image galleries, pricing, specifications and downloadable files
* Cluster pages with variant selection and optional add-on products
* Shopping cart with quantity management, discount codes and full order summaries
* Checkout with address forms, payment selection, carrier selection and delivery date picking
* Customer-specific pricing with pricesheets, bulk pricing and tiered pricing tables
* User accounts with login, registration, SSO, address management and company switching
* Order history with search, filtering, return requests and reordering
* Quote request flows with accept and change request actions
* Favorite lists for saving and organizing products
* Budget limits, authorization requests and approval flows
* Configurable portal mode (Open, Semi-Closed or Closed) to control anonymous visitor access
* cXML Punchout support for B2B procurement integration
* Google Analytics 4 and Tag Manager integration
* Automatic XML sitemap generation for products, categories and brands
* Full translation management for all UI labels
* Template overrides through your theme or a custom extend plugin
* WordPress Multisite support with per-site configuration

= Portal Access Modes =

* **Open portal** (default) — Anonymous visitors can browse the catalog, see prices and place orders
* **Semi-closed portal** — Anonymous visitors can browse the catalog but must log in to see prices, stock and add products to cart
* **Closed portal** — Anonymous visitors see only the login page. All storefront content requires authentication

= Who Is This For? =

This plugin is built for B2B companies that want to offer customers a self-service ordering portal on their existing WordPress site. Ideal for manufacturers, wholesalers, distributors and any business with customer-specific catalogs or pricing.

Use the plugin to evaluate Propeller or run it in production. For projects that need full design control, most partners choose the Storefront SDK or build a custom frontend on the GraphQL API.

= Links =

* [Documentation](https://docs.propeller-commerce.com/)
* [Propeller Commerce](https://propeller-commerce.com/)
* [GitHub Repository](https://github.com/propeller-commerce/wordpress-v2)

== Installation ==

= Requirements =

* WordPress 6.2 or higher
* PHP 8.1 or higher
* An active Propeller Commerce account with two GraphQL API keys: one for general storefront operations and one for order processing

= Install from WordPress =

1. Go to Plugins > Add New in your WordPress admin
1. Search for "Propeller Ecommerce v2"
1. Click "Install Now" and then "Activate"

= Install Manually =

1. Download the plugin from the [Propeller Commerce GitHub](https://github.com/propeller-commerce/wordpress-v2)
1. Upload the plugin folder to `/wp-content/plugins/`
1. Go to Plugins in your WordPress admin and activate Propeller Ecommerce v2

= Configure the Connection =

1. Go to **Propeller > General** in your WordPress admin
1. The API URL is pre-filled with the Propeller GraphQL endpoint. Leave the default unless you use a custom environment
1. Enter your **API key** for general storefront operations (catalog browsing, authentication, product data)
1. Enter your **Orders API key** for order processing (cart mutations, placing orders)
1. Set the **Channel ID** to match your Propeller channel
1. Set the **Anonymous user ID** to control which prices anonymous visitors see
1. Set the **Catalog root ID** to define the starting category for the product tree
1. Set the **Default currency** (for example EUR, USD)
1. Click **Save settings**

= Add Header Shortcodes =

The plugin creates all commerce pages automatically but the header navigation must be added manually. Place these shortcodes in your theme header area using your page builder:

* `[menu]` — category navigation menu
* `[search]` — search bar
* `[mini-account]` — account icon and login link
* `[mini-shopping-cart]` — cart icon with item count

Without these shortcodes the commerce pages still work (accessible by URL) but the site will not have navigation, search or cart access in the header.

= Verify the Shop =

1. Visit your WordPress site frontend
1. You should see category navigation in the header
1. Navigate to a category page and confirm products from your Propeller environment appear
1. Click a product to see the detail page with pricing

If the catalog is empty, check that your API key is correct, the Channel ID matches a channel with published products and the Catalog root ID points to a category with products.

== External services ==

This plugin relies on the following third party services. Nothing below is optional unless stated.

= Propeller Commerce API =

This plugin is a storefront for the Propeller Commerce platform and cannot function without it. All catalog, pricing, cart, checkout, order and customer account data is stored on and retrieved from Propeller Commerce over its GraphQL API V2. The API endpoint is configured by the site administrator in the plugin settings.

Data sent, and when:

* On every catalog, product, search or filter page view: the requested category, product or search terms, the selected language, and the site's API key.
* When a visitor uses the cart or checkout: cart contents, quantities, delivery and invoice addresses, and any order notes.
* When a visitor registers, logs in, or manages their account: e-mail address, password, name, company details, contact details and addresses.
* On every authenticated request: the customer's session token.

This service is provided by Propeller Commerce B.V.: terms of service https://propeller-commerce.com/terms-and-conditions/ , privacy policy https://propeller-commerce.com/privacy-policy/

= Google reCAPTCHA =

Optional. Used only when reCAPTCHA is enabled in the plugin settings, to protect the registration, login, contact and price request forms against automated abuse.

When enabled, the reCAPTCHA script is loaded from google.com on pages containing those forms, and Google receives the visitor's IP address, browser information and interaction data. On submission, the resulting token and the site's reCAPTCHA secret key are sent to google.com for verification.

This service is provided by Google: terms of service https://policies.google.com/terms , privacy policy https://policies.google.com/privacy

= Google Tag Manager and Google Analytics 4 =

Optional. Used only when a GTM container ID or GA4 measurement ID is entered in the plugin settings.

When enabled, the GTM and/or gtag.js scripts are loaded from googletagmanager.com on every page view, and Google receives the visitor's IP address, browser information, pages viewed, and e-commerce events (product views, cart actions, and completed purchases including product identifiers, quantities and order values).

This service is provided by Google: terms of service https://policies.google.com/terms , privacy policy https://policies.google.com/privacy

= Firebase Authentication =

Optional. Used only when single sign-on is enabled and configured with Firebase credentials in the plugin settings.

When enabled, the Firebase authentication library is loaded from the configured Firebase project on the login page, and Google receives the visitor's sign-in credentials and browser information in order to authenticate them. The resulting identity token is returned to this site and exchanged for a Propeller Commerce session.

This service is provided by Google: terms of service https://firebase.google.com/terms , privacy policy https://policies.google.com/privacy

== Frequently Asked Questions ==

= Do I need a Propeller Commerce account? =

Yes. The plugin connects to the Propeller Commerce platform via GraphQL API V2. You need an active account and two valid API keys to use the plugin.

= Why are there two API keys? =

The two keys follow the principle of least privilege. The standard API key has minimum permissions for catalog browsing and general frontend operations. The orders key adds specific permissions for order processing. This separation limits the impact if a key is compromised.

= Does the plugin work with any WordPress theme? =

Yes. The commerce components work with any properly coded WordPress theme, including default themes like Twenty Twenty-Five.

= What portal access modes are available? =

Three modes. **Open** lets anonymous visitors browse, see prices and order. **Semi-closed** lets them browse the catalog but hides prices, stock and cart until they log in. **Closed** requires login before any content is visible. Open is the default.

= Can customers manage multiple companies? =

Yes. Contacts associated with multiple companies can toggle between them from the account area. Each company has its own addresses, orders, quotes and cart.

= How does pricing work? =

All pricing is managed on the Propeller backend and fetched in real time via the API. The plugin supports customer-specific pricesheets, bulk pricing, tiered pricing tables and contract rates. No pricing data is stored in WordPress.

= Can I customize the templates? =

Yes. The plugin resolves templates in priority order: theme overrides in `propeller/templates/` within your active theme, then an extend plugin directory defined via `PROPELLER_PLUGIN_EXTEND_DIR` in `wp-config.php`, then the default plugin templates. You can also use filter hooks to swap partial templates.

= Does the plugin support multiple languages? =

Yes. Set your site language via WordPress Settings > General > Site Language. Product and catalog data is fetched in that language from Propeller. For multi-language sites, the plugin works with TranslatePress (the recommended translation plugin). The plugin provides its own translation management for UI labels under Propeller > Translations.

= Does the plugin support WordPress Multisite? =

Yes. Install the plugin at the network level and configure each site independently. Each site can connect to a different Propeller channel, show a different catalog and serve a different audience. Common setups include one catalog with multiple languages, separate catalogs per site or selective commerce on only some sites in the network.

= How are sitemaps handled? =

The plugin generates XML sitemaps automatically once daily after midnight for products, categories and brands. Each sitemap type is created per language. If Yoast SEO is active, Propeller's sitemaps are included in Yoast's sitemap index instead.

= Where can I get support? =

Visit the [Propeller Documentation](https://docs.propeller-commerce.com/) or contact the Propeller support team through the [Service Desk](https://propeller-commerce.com/).

== Changelog ==

= 1.5.0 =
* Added: the Google Ads click ID (gclid, gbraid or wbraid) that Google keeps in the page address when a visitor declines cookies is now carried through checkout and the payment provider to the thank-you page, so a purchase can still be attributed to the ad click; nothing is stored
* Fixed: an order from a cart started some time ago could go out without the shopper's reference and notes - the shop refused the cart's old delivery date and placed the order anyway; a delivery date that has passed is now replaced by today's, and an order whose details can't be saved is no longer placed
* Fixed: reloading the thank-you page, or opening it again later, sent the purchase to Google Analytics again; it is now sent once, on the first visit after the order is placed
* Fixed: a paid order was never counted in Google Analytics when the shopper came back before the payment provider confirmed the payment; the "payment is being processed" page now waits for the confirmation and continues to the thank-you page
* Fixed: a quote request was counted as a purchase in Google Analytics
* Fixed: the price and availability filters were missing from a category, search or machine page whose products have no filterable properties
* Fixed: the PDF of a quote outside the standard quote status was printed as an order confirmation; quotes now download with the quote layout, from a "Quote (PDF)" button
* Fixed: a quote request offered an order confirmation PDF; it no longer shows a PDF button

= 1.4.0 =
* Changed: seven texts no longer end in a space - "Synchronized valuesets:", the two Yoast sitemap notices, the three lines of the return confirmation and "This quote is no longer valid. Reason:"; after scanning for new translations, translate them again, as a translation of the old text no longer applies
* Fixed: an order could go out with a delivery address the shopper never confirmed - continuing from a delivery step opened earlier in another tab switched the order type but kept the other type's address; changing the order type now resets the delivery address (the chosen invoice address is kept), and "Place order" is refused when the order type or delivery address changed after the confirmation page was shown
* Fixed: the product count on a favorites list could drop to 0 after removing an item, until the page was reloaded; it now comes from the shop with every removal
* Fixed: removing a product from several favorites lists at once reported the first list's result for every list, and adding or removing favorites wrote warnings to the PHP error log
* Fixed: after going to another page of a favorites list, or adding a product from the list's own page, the "Remove from this list" and "Delete" dialogs opened without their buttons until the page was reloaded
* Fixed: the greeting after signing in always read "Welcome" in English, with a double space before the name; it now uses the shop's translation of "Welcome"
* Fixed: saving in the Translation Editor could empty other translations, such as "Welcome" and "I agree with the", and texts that begin or end with a space or contain HTML could not be saved at all; translations now keep their HTML and spacing as typed, and a valueset text that also appears elsewhere, such as a country name, is saved on its own
* Fixed: synchronizing valuesets overwrote every translation file and the template with one language's file, kept only the last page of valuesets with the wrong language's texts, and filled the PHP error log; every valueset now appears once with each file's own language, and a sync that cannot reach the shop changes nothing
* Fixed: when the chosen translation file was missing, the Translation Editor fell back to another one - saving ended in a critical error, publishing wrote a stray file, and a merge took another language's translations; it now asks for a translations file and changes nothing
* Fixed: turning on "Apply Read/Write rules" for a page in Propeller > Pages now takes effect; its links (a favorites list, for example) answered "page not found" until the site's addresses were rebuilt some other way
* Fixed: opening a wp-admin page no longer makes WordPress rebuild all of the shop's addresses twice

= 1.3.0 =
* Security: a machine page under My installations could show another company's machine of the same name, and its spare parts; a machine is now found by its full address within the shopper's own installations
* Added: a cart line discounted by a promotion now carries that promotion's name, the pieces it covers and the discount per piece, so a shop's templates can show the price before and after it; the plugin's own cart pages are unchanged
* Fixed: a machine's first page of spare parts was sorted differently from the pages after it, so page 1 changed after going to page 2 and back, and some parts never appeared on any page; every page now uses the same order
* Fixed: on a shop serving a catalogue other than the primary one, a product whose main category sits in the primary catalogue showed that catalogue's breadcrumb and sent its categories to Google Analytics; both now follow this shop's catalogue
* Fixed: a product filed only under a category the shop does not show answered "page not found" when clicked, although it appeared in the listing and in search; it now opens normally, with "Home" as its breadcrumb
* Fixed: the product categories sent to Google Analytics began with the catalogue root instead of the first real category on every shop but one, shifting item_category, item_category2 and so on down a level
* Fixed: an article number pasted from a document, an e-mail or a PDF found no products in search, because the paste carried characters nobody can see such as a zero-width space; those are now removed from anything typed or pasted into the storefront

= 1.2.2 =
* Fixed: signing in landed the shopper on "page not found" when the page they came from had an apostrophe or a space in its address, such as a brand page named Meguiar's; any other stored value carrying an escaped character survives intact too, and the protection against being sent to another site at sign-in is unchanged

= 1.2.1 =
* Security: the page a shopper returns to after signing in is validated against the site's own host, so a crafted link cannot redirect them elsewhere at sign-in
* Security: an account page whose page type is not set under Propeller > Pages was readable by a signed-out visitor; the login gate now falls back to the page the plugin installs by default, and only when that page is genuinely the Propeller one
* Fixed: a product that belongs to this catalog through a second category appeared in the listing and in search but answered "page not found" when clicked; its breadcrumb, category link, structured-data category and analytics categories are filled in as well
* Fixed: a cross-sell or up-sell heading was printed above an empty slider when none of the related products could be served by this site
* Fixed: a category page repeated its own name at the end of the breadcrumb
* Fixed: searching for a term containing a slash, such as the code 1403250/A, opened the search page with no term and no results; the term is now carried in the query string
* Fixed: a signed-in session dropped out after about an hour because the renewal still presented the expired token, which the API refused
* Fixed: changing a quantity or removing a line in a cart left open for about an hour answered "unauthorized", and the plugin then started an empty cart, losing the basket
* Fixed: the last checkout step sent an empty payment method and the API rejected the whole cart with "Failed to fetch final order"
* Fixed: the payment methods on the pick up checkout were printed as raw page code instead of selectable options, so the step could not be submitted
* Fixed: new installations seeded the Purchase authorization requests page with a misspelled shortcode, so the page showed the shortcode as text
* Fixed: the purchase-authorization requests page was readable by a signed-out visitor instead of redirecting to the login page
* Fixed: the purchase-authorization actions ended in WordPress's critical-error page for a signed-out visitor instead of the "insufficient rights" answer
* Fixed: signing in sent you to the home page instead of the link you had opened, most visibly on a closed portal; a link carrying a query string also lost it
* Fixed: signing in from the header form while on the login page bounced back to the login page
* Fixed: deleting a favorite list reported success and moved on even when the deletion failed
* Fixed: removing a favorite that named neither a product nor a cluster built its request from an uninitialised value
* Fixed: the product specifications, downloads and videos tabs returned a blank "critical error" page instead of an error message when the request carried no product reference

= 1.2.0 =
* Changed: logged-out visitors are now identified on catalog queries, so they see the same order-list filtering as signed-in ones (the product slider is excluded, where the API does not accept it)
* Fixed: a contact's order and quote history listed the whole company's orders, including those placed by colleagues; it now shows only their own
* Fixed: the intra-community supply (ICS) flag was recorded as "no" whenever the order type was not yet known, instead of being derived from the delivery and invoice country
* Fixed: saving the Pages tab could silently change a page's type
* Fixed: the SSO login page type did not match the plugin's own constant, so it never resolved on a fresh install

= 1.1.0 =
* Security: Firebase ID tokens are now verified before login
* Security: closed a path traversal in the translations editor
* Security: credentials are masked in the error log, including inside GraphQL error payloads
* Security: cXML punchout logs moved out of the plugin directory
* Security: cookies now carry HttpOnly, SameSite and Secure; the session cookie had no attributes at all
* Security: the session-bound nonce no longer applies to other plugins' nonces
* Security: dependencies pinned to stable releases
* New: optional Mandatory European Legal Guarantee notice, off by default
* New: bulk cost prices as an opt-in alternative to the standard bulk price table
* New: stock filter on catalog listings
* New: error log rotation, compression and retention, configurable in the admin
* Intra-community supply is now decided server-side, from both the delivery and invoice country
* Fixed: choosing a pickup location left the order with the customer's default delivery address
* Fixed: the quick order Excel upload dropped the first product
* Fixed: free-text fields such as reference were cast to numbers, so 00123 became 123
* Fixed: attribute values were discarded when one language had no translation, emptying cluster dropdowns
* Fixed: valueset descriptions resolved to the wrong language
* Fixed: every page was rendered twice, duplicating its hreflang tags
* Fixed: the XML sitemap could abort a cron run, and was never removed on multisite
* Fixed: storefront pages filled debug.log with PHP warnings
* Fixed: Mollie payments with a 0.00 amount
* New: full-page cache compatibility, so anonymous catalog pages can be cached without exposing a cart or browsing history
* GraphQL queries migrated off the API's deprecated fields, ahead of their removal on 1 March 2027
* Fixed: the Propeller session was never started - the query was malformed and failed silently on every visit
* Fixed: a failed order status change was reported as success, leaving the order created but never confirmed
* Fixed: the XML sitemap never included a last-modified date for products
* Fixed: an empty "payment methods on account" setting resolved to no payment method instead of the default
* Fixed: a guest cart could be lost when logging in
* Fixed: cluster structured data reported an empty product code
* New: the products, categories and brands sitemaps can each be switched off in the Behavior tab
* See CHANGELOG.md for the full list

= 1.0.0 =
* First tagged release after multiple successful customer go-lives
* Full B2B portal with catalog browsing, customer-specific pricing and ordering
* Quote request and management flows
* Favorite lists and quick reordering
* Multi-company account support
* Open, Semi-Closed and Closed portal modes
* cXML Punchout support
* Google Analytics 4 and Tag Manager integration
* Automatic XML sitemap generation
* Full UI translation management
* Template override system via theme or extend plugin
* WordPress Multisite support

== Upgrade Notice ==

= 1.5.0 =
Recommended for all sites: an order could be placed without the shopper's
reference and notes. Also sends each purchase to Google Analytics once, keeps
Google Ads click IDs through the payment, shows the price and stock filters on
every listing and downloads quotes as quotes.

= 1.4.0 =
Recommended for all sites: an order could go out to a delivery address the
shopper never confirmed. Also fixes Translation Editor saves and valueset syncs
that overwrote translations. Seven texts lost a trailing space; translate them
again after scanning.

= 1.3.0 =
Recommended for sites using My installations: a machine page could show another
company's spare parts. Also finds pasted article numbers, opens products filed
under hidden categories, and adds promotion details to cart lines.

= 1.2.2 =
Recommended if any brand, category or product address on your site holds an
apostrophe or a space. Shoppers arriving from such a page were sent to "page not
found" after signing in instead of back to it. The sign-in redirect protection
from 1.2.1 is unchanged.

= 1.2.1 =
Contains security fixes and is recommended for all sites. Two login-gate fixes
close account pages that could be read without signing in; check the Pages tab
if an account page stops answering. Products linked into your catalog through a
secondary category become reachable.

= 1.2.0 =
Logged-out visitors are now identified on catalog queries, so an anonymous
shopper sees order-list filtered results where they previously saw the full
catalog - check your category and search pages if your shop relies on the
unfiltered listing. Contacts now see only their own orders and quotes in their
history, where the listings previously covered the whole company. Adds a
database migration (1.1) that repairs page types
differing from a known type only by case or by stray quotes, which runs
automatically. The intra-community supply flag is now derived from the
delivery and invoice country instead of defaulting to "no" while the order
type is still unknown; verify VAT on a test order if your home country is not
the Netherlands.

= 1.1.0 =
Contains security fixes and is recommended for all sites. Adds a database
migration (0.9) for the legal guarantee setting, which runs automatically.
Intra-community supply is now decided server-side - verify VAT on a test order
if your shop's home country is not the Netherlands.

= 1.0.0 =
First release on the WordPress plugin directory.
