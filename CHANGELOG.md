# Changelog

All notable changes to Propeller Commerce are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and
the plugin uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

A shorter, user-facing summary of each release also appears under
`== Changelog ==` in `readme.txt`, which is what the WordPress plugin directory
and the update screen display.

## [1.5.0] - 2026-12-17

### Added

- **Google Ads click IDs survive the payment.** When a visitor declines
  cookies, Google keeps the ad click ID (gclid, gbraid or wbraid) in the page
  address instead. The shop dropped it at "Place order", so a purchase paid
  through the payment provider reached the thank-you page without it and could
  not be attributed to the ad. It is now carried through checkout, the payment
  provider and back to the thank-you page. Nothing is stored.

### Fixed

- **An order keeps the reference and notes the shopper entered.** A cart
  keeps the delivery date it was started with, and once that date had passed
  far enough the shop refused the order details at "Place order" - and placed
  the order anyway, without the reference and notes. A delivery date that has
  passed is now replaced by the current date. If the order details still can't
  be saved, the order is not placed and the shopper sees "Your order details
  could not be saved, so your order was not placed. Please try again."
- **A purchase is sent to Google Analytics once.** Reloading the thank-you
  page, or opening it again later, sent the purchase again. It is now sent only
  on the first visit after the order is placed.
- **A paid order is no longer missed when the payment provider confirms
  late.** A shopper who came back before the payment was confirmed stayed on
  the "payment is being processed" page, and the purchase was never sent to
  Google Analytics. The page now checks the payment for about three minutes and
  continues to the thank-you page as soon as it is confirmed.
- **A quote request is no longer counted as a purchase** in Google Analytics.
- **The price and availability filters show on every product listing.** On a
  category, a search or a machine page whose products have no filterable
  properties, the filter column was empty, so shoppers could not narrow the
  list by price or by what is in stock. Both filters now show there too.
- **A quote downloads as a quote.** The PDF button on a quote that is not in
  the standard quote status printed the order confirmation instead of the
  quote, under an "Order Confirmation (PDF)" label. Every quote now downloads
  with the quote layout and its button reads "Quote (PDF)", whatever its status
  is called; orders are unchanged.
- **A quote request has no PDF button.** Its details page offered an order
  confirmation for a request that is not an order yet. The button is gone from
  quote requests; orders and quotes keep theirs.

## [1.4.0] - 2026-12-09

### Changed

- **Seven texts no longer end in a space**: "Synchronized valuesets:", the two
  Yoast sitemap notices, the three lines of the return confirmation and "This
  quote is no longer valid. Reason:". What shoppers see is unchanged, but a
  translation made for the old text no longer applies; after "Scan for new
  translations", translate these seven again. The quantity on a return form's
  bundle lines now uses the same "x" translation as the cart.

### Fixed

- **An order goes out with the order type and delivery address the shopper
  confirmed.** All tabs and windows of one account share a cart. Continuing from
  a delivery step opened earlier (in another tab, or reached with the back
  button) switched the order type back but kept the other type's delivery
  address, so a regular order could go to a dropshipment customer's address.
  Changing the order type at the delivery step now resets the delivery address
  to the company's default; the invoice address chosen in the first step is
  kept. "Place order" is also refused, with "Your order was changed in another
  window or tab. Reload this page and check your order before you place it.",
  when the order type or delivery address has changed since the confirmation
  page was shown.
  Custom checkout templates get the check through the summary's submit button;
  a template that posts its own order form needs a `checkout_state` field,
  filled from `checkout_state()`, to be checked.
- **A favorites list keeps the right product count when items are removed from
  it.** The count was worked out in the browser and could drop to 0 until the
  page was reloaded; it now comes from the shop with every removal, including
  the last items on a later page.
- **Removing a product from several favorites lists at once reports each
  list's own result.** The message repeated the first list's outcome for every
  list. Adding and removing favorites also no longer write warnings to the PHP
  error log.
- **"Remove from this list" and "Delete" keep working on every page of a
  favorites list.** After going to another page of the list, or adding a
  product from the list's own page, both dialogs opened without their question
  and buttons, so selected products could not be removed and the list could not
  be deleted until the page was reloaded.
- **The greeting after signing in is translated.** It always read "Welcome",
  in English and with a double space before the name, whatever the shop's
  language; it now uses the same translation as the account menu's "Welcome".
- **Translations saved in the Translation Editor stay saved.** Saving could
  empty the translation of another text, so texts such as "Welcome" and
  "I agree with the" fell back to English after the next save, however often
  they were translated. Texts that begin or end with a space, contain a double
  space or contain HTML, such as the password-reset link, could not be saved at
  all, although the editor said "Translations saved". Translations now keep
  their HTML and spacing as typed, and the quote page's "I agree with the" uses
  the same translation as checkout. A valueset text that also appears
  elsewhere in the shop, such as a country name, is labelled "valuesets" and
  saved on its own instead of overwriting the other.
- **Synchronizing valuesets fills the Translation Editor correctly.** On a shop
  with more than one translation file, every sync overwrote all of them with
  the contents of one file, so the other languages lost their translations,
  and the translation template was filled with that language too. Each sync
  also kept only the valuesets from its last page - a handful out of
  hundreds - paired them with the wrong language, added an empty row and
  wrote thousands of warnings to the PHP error log. Now every valueset and
  value appears once, each language file receives that language's text from
  the shop, a Belgian or other regional file gets its language rather than its
  country's, and a sync that cannot reach the shop changes nothing.
- **The Translation Editor no longer falls back to another file when the chosen
  one is missing**, for instance after it was deleted in another tab. Saving
  ended in a critical error, publishing wrote a stray translation file, and
  creating a file merged with previous translations took them from a different
  language. It now answers "Please select a translations file" and changes
  nothing.
- **Turning on "Apply Read/Write rules" for a page in Propeller > Pages takes
  effect.** Saving left the page's new addresses unknown to WordPress, so its
  links - a favorites list, for example - answered "page not found" until
  something else rebuilt the site's addresses. They now work from the next page
  view.
- **Opening a wp-admin page no longer rebuilds the shop's addresses.** Every
  admin page view dropped all product, category and other shop addresses, and
  the next shop page rebuilt them: two full rebuilds per admin click.

## [1.3.0] - 2026-11-25

### Security

- **A machine page shows that installation's own machine, never another
  company's.** Machines that share a name - every installation has a "Spare
  parts list favourites" - all opened whichever one was created first, which
  could belong to another company, so a shopper was shown someone else's spare
  parts. A machine is now found by its full address, followed down from the
  shopper's own installations, and an address outside them answers "page not
  found". Filters, sorting, paging and search on the machine page follow the
  same address.

### Added

- **Cart lines carry the promotion that discounted them.** When a promotion
  (an incentive rule) lowers the price of a cart line, the line now arrives
  with that promotion's name, how many pieces it covers and the discount per
  piece. A shop's templates can use it to show the price before the promotion
  next to the price after it. The plugin's own cart pages look the same as
  before.

### Fixed

- **A machine's spare parts keep their order across pages.** The first page
  of a machine's spare parts was sorted differently from the pages reached
  through the page links, so going to page 2 and back showed different parts
  on page 1, and paging forward from the first visit skipped some parts
  altogether - on one machine, 21 of its 82 parts never appeared. Every page
  now uses the same order, so each part shows up exactly once.

- **A product's breadcrumb follows this shop's catalogue.** On a shop that
  serves a catalogue other than the primary one, a product whose main category
  sits in the primary catalogue showed that catalogue's trail on its page and
  sent those categories to Google Analytics. Both now use the category the
  product has in this shop's catalogue. A product whose main category is
  already here keeps the trail it had.

- **A product filed only under a category the shop cannot show now opens
  normally.** Shops hide a category from the storefront without hiding the
  products in it. Until now a product whose only category was a hidden one
  answered "page not found" when a shopper clicked it, even though it appeared
  in the listing and in search. It opens as it should; its breadcrumb shows just
  "Home", because the one category it belongs to is not one the shop puts on
  display.

- **Analytics category names are right on every shop.** The top level of the
  product category trail - the catalogue's own root, which means nothing to a
  report - was only recognised on one shop, so everywhere else it was sent to
  Google Analytics as the product's first category and pushed the real
  categories down a level. Shops whose catalogue happened to contain a category
  with the number that was recognised lost that one from their reports instead.
  The trail now starts at the first real category on every shop.

- **A code pasted from a document, an e-mail or a PDF now finds its product.**
  Copying an article number out of Word, a PDF or a Teams message often brings
  along characters nobody can see - a zero-width space, a soft hyphen, or a
  space that is not quite a space. Search counted them as part of the code, so a
  product that plainly exists returned no results, while retyping the same code,
  or copying it off the product page, found it at once. Those characters are now
  removed from anything typed or pasted into the storefront, so search, the
  instant suggestions and every form read a code the way it looks.

## [1.2.2] - 2026-11-10

### Fixed

- **Signing in now returns the shopper to the exact page they asked for, even
  when its address contains an apostrophe or a space.** Those characters were
  dropped from the address, so a brand page such as `Meguiar's` turned into one
  that does not exist and the shopper landed on "page not found" straight after
  signing in. Any other stored value carrying an escaped character now survives
  intact too. The check that stops a crafted link sending a shopper to another
  site at sign-in is unchanged.

## [1.2.1] - 2026-11-09

### Security

- **An account page whose page type is not set under *Propeller → Pages* is no
  longer readable by a signed-out visitor.** The login gate recognised these
  pages only through that setting, so a missing one quietly left the page
  open — it answered normally instead of sending the visitor to the login
  page. The gate now falls back to the page the plugin installs by default,
  and only when that page is genuinely the Propeller one, so a page of your
  own that happens to share the address is left alone.

- **The page a shopper returns to after signing in is now validated.** The login
  form posts that URL and it reached the redirect unchecked, so a crafted link
  could send someone to another site at the moment they signed in. Both the
  posted value and the one the plugin stores itself are now checked against the
  site's own host.

### Fixed

- **A product that belongs to this catalog through a second category now
  opens.** Whether a product was in this site's catalog was decided by walking
  its default category upwards, and for a product whose default category sits
  in another catalog that walk leads nowhere — so the card appeared in the
  listing and in search, then answered "page not found" when it was clicked.
  Every category the product belongs to is now consulted. Its breadcrumb, the
  category link under the title and the category in the page's structured data
  are built from the category rooted in this catalog, and Google Analytics
  reports those categories instead of none at all.

- **A cross-sell or up-sell block with nothing to show is no longer printed.**
  Where every related product was one this site does not serve, the heading
  rendered above an empty slider.

- **A category page no longer repeats its own name at the end of the
  breadcrumb.** The trail read "Home > Coffee > Coffee beans > Coffee beans".
  Product and cluster pages were correct and are unchanged.

- **Searching for a term that contains a slash now finds it.** A code such as
  `1403250/A` went into the address as part of the path, where the search route
  accepts only a single segment, so the search page opened with no term and no
  results — while the type-ahead suggestions found the product perfectly well.
  The term is now carried in the query string, and a `#` or `?` in it no longer
  disappears on the way. Existing `/search/<term>/` links keep working.

- **Signed-in sessions no longer drop out early.** When an access token
  expired, the plugin asked the API for a new one but still presented the
  expired token while doing so, and the API refused the request. The renewal
  therefore never succeeded, and the shopper was treated as signed out at the
  next page they opened. The renewal is now sent without the expired token,
  which is how the plugin already handled magic-token sign-in.

- **A cart left open for an hour keeps working, and keeps its contents.** The
  sign-in is renewed when a page is opened, but never when the page talks to
  the site in the background — so after about an hour, changing a quantity or
  removing a line answered "unauthorized". Worse, the plugin read that refusal
  as "this cart no longer exists" and quietly started an empty one, losing the
  shopper's basket. Background requests now renew the sign-in the same way a
  page does, and a cart is only given up when the API actually says it is gone,
  not when the request failed.

- **Checkout no longer fails at the payment step when no payment method was
  chosen.** The last checkout step sent an empty payment method to the API
  instead of asking for one, and the API rejected the whole cart — the shopper
  saw "Failed to fetch final order" and could not finish ordering. The step now
  asks for a payment method before continuing, and sends payment details only
  once there is a method to send.

- **The payment methods on the *pick up* checkout now appear as choices.** On
  that checkout they were printed as raw page code instead of selectable
  options, so there was nothing to pick and no way to submit the step. The
  regular and drop-shipment checkouts were unaffected.

- **The *Purchase authorization requests* page installs with a working
  shortcode.** New installations seeded it with a misspelled one, so the page
  showed the shortcode as text instead of the requests list.

- **The purchase-authorization requests page is no longer readable by a
  signed-out visitor.** It is created at the top level of the site rather than
  under *My account*, and the login gate recognised it only by that parent, so
  the page listing a company's authorization requests answered normally to
  anyone with the link. It now redirects to the login page like the rest of the
  account area.

- **The purchase-authorization actions no longer raise a critical error for a
  signed-out visitor.** Nine checks for "is this an authorization manager" asked
  the question of a user record that does not exist when nobody is signed in,
  which ended the request with WordPress's critical-error page instead of the
  "you don't have sufficient rights" answer the same code already prepares.
  Sites with *Allow adding contacts* switched on were affected on the
  add-contact action as well.

- **Signing in returns you to the page you asked for.** Opening a deep link on a
  closed portal sent you to the login page and then to the home page instead of
  the link. The page to return to is kept in the PHP session, but a first-time
  visitor has no session yet - the plugin deliberately starts none, so pages stay
  cacheable - and the value was discarded with no warning, after which the login
  form rendered no return field at all. Visitors who already had a session were
  unaffected, which is why it looked intermittent. A link carrying a query
  string, such as an order's `?order_id=`, also came back without it.

- **Signing in from the header form no longer bounces off the login page.** That
  form posts whichever page it is rendered on, which on the login page is the
  login page itself, and it took precedence over the stored destination. A
  return address pointing at either login page is now ignored in favour of the
  stored one; anywhere else it still wins, so signing in from the header returns
  you to the page you were reading.

- **Deleting a favorite list no longer reports success when it failed.** The
  answer carried the API's error in the field that reports the outcome, which a
  browser reads as success, so the page moved on as though the list had gone.

- **Removing a favorite no longer depends on which identifier was sent.** A
  removal naming neither a product nor a cluster built its request from an
  uninitialised value.

- **The product specifications, downloads and videos tabs answer an error
  instead of a blank page.** A request arriving without a product reference
  produced the "critical error" page rather than a message.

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
