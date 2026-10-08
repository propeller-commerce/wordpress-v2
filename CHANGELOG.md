# Changelog

All notable changes to Propeller Commerce are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and
the plugin uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

A shorter, user-facing summary of each release also appears under
`== Changelog ==` in `readme.txt`, which is what the WordPress plugin directory
and the update screen display.

## [1.2.0] - 2026-10-08

### Changed

- **Logged-out shoppers are now identified on catalog queries.** Category,
  product listing and search requests send the configured anonymous user, so a
  logged-out visitor sees the same order-list filtering a signed-in one does
  instead of an unfiltered catalog. The product slider query is deliberately
  left out: it reads the top-level `products` field, which rejects that
  identifier outright and returned an error in place of products. A slider
  response that is not a product list is now treated as an empty slider rather
  than warning on every request.

### Fixed

- **A contact's order and quote history is now their own.** The order, quote
  and dashboard listings filtered on the company alone, so a contact saw every
  order and quote their colleagues had placed as well. They now narrow to the
  signed-in contact within their active company. Invoices were already scoped
  this way and are unchanged.
- **The intra-community supply flag is now derived, not guessed.** The cart's
  delivery address is seeded from the company's default address when the
  shopper logs in, which happens before the order type is known. The flag was
  recorded as "not intra-community" from that undecided state, and nothing
  recomputed it afterwards, so an order whose delivery and invoice address
  both sat in another EU country could still be placed without it. The two
  countries now decide on their own. The order type only rules the flag out
  once it is known to be a pickup or a quote, a flag set by hand in the back
  office is still leading, and the flag is left out of the request entirely
  when there is genuinely nothing to decide.
- **The Pages tab no longer retypes a page on save.** Its page type control
  is a dropdown of the known types, and a page whose stored type was not one
  of them left nothing selected - so the browser submitted the first entry in
  the list, and saving the tab silently changed the page's type. The stored
  value is now kept and shown as unrecognised, and adding a page requires
  choosing a type instead of defaulting to the first one.
- **The SSO login page type is spelled consistently.** The page created on
  activation did not match the plugin's own constant, and the comparison is
  case sensitive, so the SSO login page could not be resolved on a fresh
  install. A migration repairs page types that differ from a known type only
  by case or by quoting left over from older versions.

## [1.1.0] - 2026-10-05

### Security

- Firebase ID tokens are now verified before a visitor is logged in. Previously
  the token was trusted as sent.
- Closed a path traversal in the translations editor that allowed reading and
  writing files outside the translations directory.
- Credentials are masked in the error log. Every variant is covered, including
  API keys and bearer tokens embedded in GraphQL error payloads, which were
  written in full before.
- cXML punchout logs are no longer written into the plugin directory, where a
  plugin update would delete them and a web request could reach them. They go
  to the uploads directory with the same protection as the error log.
- The session-bound nonce now applies only to Propeller's own AJAX action.
  Other plugins' nonces created during a Propeller page render are no longer
  scoped to the Propeller session, which had made them fail verification in
  those plugins' own AJAX calls.
- Cookies set by the plugin now carry `HttpOnly`, `SameSite=Lax` and `Secure`
  on HTTPS. The PHP session cookie carried no attributes at all before, and it
  is what the API token, the cart and the nonce all hang off.
- The anonymous payment-return path read `order_id` from the URL into the
  session without checking or sanitizing it.
- Dependencies are pinned to stable releases instead of tracking development
  branches.

### Added

- **Mandatory European Legal Guarantee notice.** A new *Show Mandatory European
  Legal Guarantee link* setting under Display Options, off by default. When
  enabled, a collapsed accordion with the EU legal guarantee poster is shown on
  the product detail page, the cluster page, and the checkout summary between
  the terms checkbox and the order button. Posters ship in six languages.
- **Bulk cost prices**, an opt-in alternative to the standard bulk price table.
  Tiers render as selectable cards and can be sourced from `costPrices` for
  products whose `bulkPrices` rows are competing price rules rather than a
  genuine quantity staffel. Buy-in prices are never rendered.
- **Stock filter** on catalog listings.
- **Error log rotation.** The log is rotated by size, older files are
  compressed, and a retention period removes the rest. Both limits are
  configurable in the admin. Previously the log grew without bound.
- **Full-page cache compatibility.** Three filters let a page cache keep
  per-visitor state out of markup it will store: `propel_hydrate_mini_cart`
  renders the mini cart empty so `cart.js` can fill in the real badge and
  total, `propel_inline_recently_viewed` keeps the visitor's browsing history
  out of the page, and `propel_preserve_recently_viewed_on_render` moves the
  recently-viewed cookie write off the render. All three default to the
  existing behaviour, so nothing changes on a site without a page cache.
- **Selectable sitemaps.** A new *Sitemap* section in the Behavior tab with
  a checkbox per sitemap type - products, categories and brands - all enabled
  by default. Unchecking a type stops it from being generated and removes the
  files it had already written, on the nightly cron run and on the admin
  Generate button alike.

### Changed

- **Intra-community supply (ICP/ICS) is now decided on the server**, from the
  shop's configured home country. It was partly decided in the browser, which
  flagged domestic deliveries as intra-community on any shop whose home country
  was not the Netherlands. The flag is also derived from the delivery *and*
  invoice country together: a Belgian delivery address with a Dutch invoice
  address is no longer zero-rated when VAT is due. A flag set by hand in the
  back office still wins.
- `priceCalculate` is sent with the order API key. It is part of the same
  pricing service as `priceExplain` and was being refused with a 403.
- The checkout order is fetched in a separate GraphQL call, which keeps the
  checkout responsive on large orders.
- `debtorId` handling for external payment providers was reworked, and the
  debtor id is now separated with a pipe.
- Order lines whose product is hidden are shown rather than silently dropped,
  and order PDF generation reports failures instead of returning an empty file.
- Products missing from an order are greyed out in the order details.
- The registration failure message no longer implies the account already
  exists.
- The email address was removed from the thank-you page.
- The *open product in a new window* checkbox was removed from the catalog,
  search, machine and brand listings.
- **The deprecated GraphQL surface is migrated**, ahead of its removal from
  the API on 1 March 2027. 44 field selections now read their replacements:
  `class` becomes `type`, `Category`'s singular localized fields become the
  plural ones, `Cluster.sku` becomes `code`, `ClusterConfigSetting`'s `id`
  and `name` become `uuid` and `attributeName`, and `Order.date` becomes
  `createdAt`. Most are aliased under the old response key, so the PHP and
  templates reading them are untouched. The deprecated arguments and input
  fields went with them: `startSession(siteId:)`,
  `passwordResetLink(email:/redirectUrl:)` and
  `OrderSetStatusInput.addPDFAttachment`. Six methods calling operations the
  schema no longer has were removed (`cartSetUser`, `logout`,
  `orderSendConfirmationEmail`), along with a `cartUpdateItems` pair for a
  mutation that never existed.
- **A product view is recorded over AJAX** once the page has rendered,
  instead of writing the cookie during the render. A response that sets a
  cookie cannot be stored by a page cache, so a visitor's first view of any
  product used to prevent that page being cached at all.

### Fixed

- **Choosing a pickup location left the order with the customer's default
  delivery address** and no warehouse recorded. Four separate causes: an
  order-status guard read a property that does not exist and wiped both cart
  addresses, anonymous and logged-in visitors took diverging paths, the pickup
  location id was never persisted, and a chosen pickup cart was reset to a
  regular order on a session/cart mismatch.
- Delivery addresses saved without a country were marked as intra-community
  supply. Deliveries outside the EU were also marked `Y` instead of `N`.
- The quick order Excel upload dropped the first product of every file that did
  not carry the template's hidden header row.
- Free-text fields (`notes`, `reference`, `extra3`, `extra4`) were cast to
  numbers during sanitization, so a reference like `00123` became `123`.
- Attribute values were discarded when one language had no translation, which
  silently emptied cluster configurator dropdowns and specification rows.
- Valueset descriptions resolved to the wrong language: finding the correct one
  triggered the fallback instead of skipping it, and the fallback was a country
  code standing in for a language code.
- Quote details no longer fail when an order line's product is missing.
- Mollie payments with a 0.00 amount.
- **Every page was rendered twice.** The shortcode registration built a second
  frontend instance, so the request was routed and the meta built twice — each
  page emitted each of its `hreflang` tags twice.
- The XML sitemap wrote to disk without checking the filesystem was available,
  which could abort a cron run mid-way. On multisite the sitemap index was
  written under one path and deleted under another, so it was never removed.
- **Storefront pages no longer fill `debug.log`.** Browsing category, product
  and cluster pages emitted thousands of PHP warnings and deprecations per
  session — from optional API fields, products returned without a price, and
  attribute accessors that assumed a value was always present. Two forgotten
  debug statements that logged on every cluster page view were removed.
- The *Request a price* button on cross-upsell cards rendered with empty
  product data, so it identified no product.
- A CSS custom property typo, and several CSS and quote-request issues.
- **`startSession` has never worked.** Its query was built in a
  double-quoted PHP string, so the site id was interpolated into the GraphQL
  itself - `mutation WPStartSession( 621: Int )` - which the API rejects as a
  syntax error. It runs on every fresh session, and the error was swallowed
  into a response property nothing reads, so it failed silently.
- **`orderSetStatus` failures were reported as success.** A failed call set
  `status` to true alongside an error message, so a 403 raised by an order
  API key configured identically to the read key left the order created but
  never confirmed - the shopper saw only a generic message, and the cause
  appeared nowhere but the error log.
- Cluster structured data emitted an empty `sku`. It now falls back to the
  selected product's sku, which is what the page itself displays.
- `get_date_created()` read `Cart.dateCreated`, which is not a field in the
  schema, so it always returned null.
- The XML sitemap never emitted `<lastmod>` for products. The writer read
  `dateChanged`, which is not a field on `Product`, while the query selected
  `lastModifiedAt`; an `isset()` guard made it fail silently.
- An empty *payment methods on account* setting resolved the payment method
  to an empty string instead of the configured default, because
  `explode(',', '')` yields one empty entry rather than none. The same bug
  made an order carrying no payment method match as an on-account payment.
- The guest cart could be lost on login. It is captured and deleted before
  the merge runs, and the merge was skipped entirely when the customer had
  no existing cart of their own.

## [1.0.0] - 2026-03-10

First tagged release, after multiple successful customer go-lives. Not
published on the WordPress plugin directory - this plugin's slug has never
been submitted.

- Full B2B portal with catalog browsing, customer-specific pricing and ordering
- Quote request and management flows
- Favorite lists and quick reordering
- Multi-company account support
- Open, Semi-Closed and Closed portal modes
- cXML Punchout support
- Google Analytics 4 and Tag Manager integration
- Automatic XML sitemap generation
- Full UI translation management
- Template override system via theme or extend plugin
- WordPress Multisite support
