=== Tagbridge – Deep Integration for PostHog ===
Contributors: mcgreat
Tags: analytics, posthog, tracking, events, statistics
Requires at least: 5.8
Tested up to: 7.0
Requires PHP: 8.2
Stable tag: 0.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Independent PostHog integration for WordPress. Connect your project and send pageviews and events to PostHog. Not affiliated with PostHog.

== Description ==

Tagbridge adds PostHog to a WordPress site without writing code. Enter your PostHog project token, choose your region, and it loads PostHog with the settings you pick.

Tagbridge is an independent project. It is not affiliated with, endorsed by, or sponsored by PostHog. "PostHog" is a trademark of its respective owner and is used here only to describe what this plugin connects to.

= Features =

* Connect to PostHog Cloud (US or EU) or a custom host (self-hosted or a reverse proxy). The project token is validated with a live request before it is saved.
* Browser capture via posthog-js, loaded from the configured host. Each capability is a separate toggle: pageviews, autocapture, heatmaps, session replay, and JavaScript error tracking.
* Session replay masks all form inputs and, by default, text inside known WooCommerce / CheckoutWC containers that render a name, email, or address.
* Person profile mode (identified-only or everyone) and a cookieless mode (in-memory persistence; no PostHog cookie).
* Identity: logged-in users are tied to one PostHog person via a stable hashed identifier (not the raw user ID). Email, name, and role are individually optional.
* Server-side events via posthog-php, each with an on/off toggle behind a master switch. Sent from the server, so an ad blocker does not drop them; a failed or slow request never affects page output.
* Server-side events carry the visitor's user agent and IP (resolved from your CDN / proxy's forwarded headers, supporting Cloudflare and Google Cloud / nginx fronts), so PostHog can attribute location and filter bot traffic.
* Server-side PHP error tracking (opt-in): posthog-php installs chained exception/error handlers; captured errors carry the visitor's distinct ID.
* WooCommerce (when active): the full commerce funnel as server-side events, plus client-side variant selections. Product, cart, and purchase events carry the SKU, categories, and attributes, and each completed order emits one purchase event per line item, so sales break down by SKU and attribute.

= Events sent to PostHog =

Client-side (posthog-js): $pageview, $autocapture, $heatmap, $exception, session-replay snapshots, $identify, product_variant_selected (WooCommerce variation picks), and product_viewed / product_list_viewed (see below).

Server-side (posthog-php), each individually toggleable:

* user_logged_in, user_registered, user_logged_out
* products_searched
* product_added_to_cart, product_removed_from_cart, cart_viewed
* coupon_applied, coupon_removed
* checkout_viewed, checkout_started, order_placed, order_completed, product_purchased, payment_failed, order_refunded, order_cancelled
* product_review_submitted

product_viewed and product_list_viewed are sent from the browser (posthog-js) on every product, shop, category and tag page view. They keep their server-event toggles. Those pages are usually served from a full-page cache, where a server-side event would only fire when the cache is rebuilt.

WooCommerce events are registered only when WooCommerce is active. Order events include value and currency and resolve to the same person as the checkout session.

Event properties follow PostHog's ecommerce spec where they apply: product events carry product_id, sku, name, category, price, quantity and currency; cart_viewed, checkout_viewed, checkout_started, order_placed and order_completed carry value, revenue, shipping, tax, discount, coupon, currency and a products list; orders also carry order_id, order_number, subtotal, payment_method and created_via. On order_completed and order_placed, revenue (and value) is the order total in major units (109.00 for £109), with currency as the ISO code. Each product_purchased carries product_id, variation_id, sku, name, variant, category, price (unit price before discounts), quantity, subtotal, discount, tax, revenue (line total after discounts), currency and coupon. For PostHog revenue analytics, use order_completed with revenue property "revenue", currency property "currency" and coupon property "coupon", and leave "values are in cents" off. checkout_viewed fires on every checkout page load; checkout_started fires once per cart, the first time that cart reaches checkout.

= Cookie consent =

"Wait for cookie consent" is off by default, so PostHog behaves as before: cookies, session replay (if enabled) and server-side events for anonymous visitors. Turn it on only once the site has a consent banner that supports the WP Consent API. With it on, posthog-js starts cookieless (in-memory only, nothing stored on the device) with session replay off. Pageviews and autocapture still run. When the visitor gives "statistics" consent through the WordPress Consent API, PostHog switches to its normal cookie storage and starts session replay if you enabled it; withdrawing consent switches back. The decision is made in the browser from the Consent API cookie, so it works with full-page caching.

It needs a consent banner that supports the WP Consent API (for example Complianz, CookieYes or Cookiebot with the WP Consent API plugin). With the setting on and no such banner, visitors are never asked, so PostHog stays cookieless. Server-side events (orders, payments, refunds) are sent from your server and set no cookies, so they are sent whatever the visitor chose.

= On the roadmap =

Planned for future releases:

* A no-flicker feature-flag block and shortcode evaluated on the server.
* Optional starter dashboards created in your PostHog project.

== Installation ==

1. Install and activate the plugin.
2. In the WordPress admin, go to Settings, then Tagbridge.
3. Paste your PostHog project token and choose your region (US, EU, or self-hosted / reverse proxy).
4. Save. Tagbridge checks the key with PostHog before saving and tells you if it worked.
5. Choose what to track, then save again. PostHog will start receiving data from your site.

You can find your project token in PostHog under Settings, General, Project token. It is a public key and is safe to use in the browser.

== Frequently Asked Questions ==

= Is this an official PostHog plugin? =

No. Tagbridge is an independent project and is not affiliated with or endorsed by PostHog.

= Do I need a PostHog account? =

Yes. You need a PostHog project and its project token. PostHog offers a free tier. See https://posthog.com.

= Does it work with self-hosted PostHog or a reverse proxy? =

Yes. Choose "Self-hosted or reverse proxy" and enter your host URL. PostHog loads from that host.

We recommend PostHog's free managed reverse proxy: it routes events through a subdomain of your own domain so ad blockers do not drop them (typically 10-30% more events). Set it up at https://posthog.com/docs/advanced/proxy/managed-reverse-proxy and paste the subdomain as your host.

= Are server-side events attributed to the right location and visitor? =

Yes. Server-side events are stamped with the visitor's user agent and IP address so PostHog can determine approximate location and identify bots. The IP is read from your CDN or reverse proxy's forwarded headers (Cloudflare's CF-Connecting-IP, X-Real-IP, or X-Forwarded-For) and falls back to the direct connection IP. If your proxy chain is unusual, the `tagbridge_server_event_ip` filter lets you supply the IP yourself.

= Will it set cookies? =

By default PostHog uses its normal storage. Turn on "Privacy-first cookieless mode" to keep visitor state in memory only, so no PostHog cookie is set.

== Screenshots ==

1. Connect your PostHog project: paste the project token and choose your region. The key is checked with PostHog before it is saved.
2. Once connected, choose what to track with plain-language toggles: pageviews, autocapture, heatmaps, error tracking, session recording, person profiles, and privacy-first cookieless mode.

== Reference ==

= WordPress actions the plugin hooks =

* wp_head: print the posthog-js snippet
* wp_enqueue_scripts: load the WooCommerce variant-tracking script on product pages
* wp_login, user_register, wp_logout: the user_logged_in / user_registered / user_logged_out events (and identity on login/register)
* template_redirect: products_searched, cart_viewed, checkout_viewed, checkout_started; product_viewed and product_list_viewed are queued here and printed in wp_footer as a posthog-js capture call
* woocommerce_add_to_cart, woocommerce_cart_item_removed
* woocommerce_applied_coupon, woocommerce_removed_coupon
* comment_post: product_review_submitted
* woocommerce_checkout_order_processed: order_placed
* woocommerce_payment_complete and the paid order statuses: order_completed, product_purchased
* woocommerce_order_status_failed, woocommerce_order_refunded, woocommerce_order_status_cancelled
* shutdown: flush queued server-side events
* admin_menu, admin_init, admin_enqueue_scripts, admin_notices, admin_post_*: the settings screen

= Filters the plugin provides =

* tagbridge_posthog_js_config: the posthog-js init config array, before it is printed.
* tagbridge_posthog_mask_text_selector: the session-replay text-masking CSS selector (empty disables it).
* tagbridge_server_event_ip: the resolved visitor IP stamped on server-side events; return a non-empty string to override detection for an unusual proxy chain.
* tagbridge_posthog_consent_category: the WP Consent API category PostHog waits for (default "statistics").
* tagbridge_posthog_ignored_php_errors: message fragments of PHP errors kept out of PostHog error tracking (default: the parse_str() input-nesting warning that bots trigger).
* tagbridge_posthog_ignored_php_error_levels: PHP error severities kept out of PostHog error tracking (default: notices and deprecations).
* tagbridge_purchase_order_statuses: the order statuses treated as a purchase.
* tagbridge_module_manifest: the list of registered integration modules.

== External services ==

This plugin connects to PostHog, the analytics service you configure. It is required for the plugin to do anything, because the plugin's purpose is to send your site's analytics to your PostHog project.

What is sent and when:

* When you save your settings in the admin, the plugin makes one request to the PostHog feature-flags endpoint (for example https://us.i.posthog.com/flags) with your project token to confirm the key and host are valid. This request does not record any analytics event.
* On your site's front end, after you have connected and only when configured, the plugin loads PostHog (posthog-js) from the host you choose (PostHog US cloud, EU cloud, or your own host). PostHog then sends visitor analytics such as pageviews and, if enabled, clicks and form interactions and session recordings, to your PostHog project. The exact data depends on the toggles you choose.
* When server-side events are enabled, your WordPress server sends those events (for example user logged in, or a completed WooCommerce order with its value and currency) directly to your configured PostHog host. This happens from your server, not the visitor's browser.

The host the data is sent to is the one you configure:

* US cloud: https://us.i.posthog.com
* EU cloud: https://eu.i.posthog.com
* Self-hosted or reverse proxy: the URL you enter

PostHog terms of service: https://posthog.com/terms
PostHog privacy policy: https://posthog.com/privacy

== Privacy ==

No analytics are sent until you enter a PostHog project token and connect. You control what is captured with the tracking toggles, and you can turn on cookieless mode so no PostHog cookie is set.

Server-side events include the visitor's IP address (resolved from your CDN / proxy's forwarded headers) so PostHog can determine approximate location and filter bot traffic. PostHog can be configured to discard the raw IP after geolocation.

You are responsible for telling your visitors what you collect and for obtaining any consent your jurisdiction requires. Tagbridge supports the WordPress Consent API: with "Wait for cookie consent" on (off by default), PostHog stays cookieless, with session replay off, until the visitor gives statistics consent (see Cookie consent above).

== Changelog ==

= 0.11.0 =
* Every order_completed and product_purchased now carries the full revenue breakdown. order events add subtotal, order_number, payment_method and created_via next to revenue, currency, shipping, tax, discount and coupon; product_purchased adds revenue (line total after discounts), subtotal, discount, tax and product, and price is always a number (before 0.10.0 it was not sent, so older events have no price and no revenue). The property code is shared in one place (OrderProps) so the order events cannot drift apart.
* Old orders no longer report a late purchase. Orders from before 0.9.0 have no "purchase sent" flag, so a later status change (e.g. marking an old order completed or shipped) sent order_completed again, months after the payment. A purchase is now sent only when the payment is at most 7 days old (filter: tagbridge_purchase_max_age_days; 0 disables the check). Orders without a payment date still count.
* product_viewed and product_list_viewed are now sent from the browser. Product and archive pages are served from the full-page cache, so the server-side events fired only on cache rebuilds: products whose stock changed often were over-counted and the rest under-counted. Properties are unchanged.

= 0.10.0 =
* Cookie consent: WordPress Consent API support. With the new "Wait for cookie consent" setting (off by default, so existing sites keep cookies and replay), posthog-js runs cookieless with session replay off until the visitor gives statistics consent, then switches to cookies and starts replay; withdrawing consent switches back. The check runs in the browser, so cached pages work. When it is on, Tagbridge registers with the Consent API, and the server reads the PostHog cookie only with consent. Server-side events set no cookies.
* New checkout_started event (PostHog ecommerce spec "Checkout Started"): fires once per cart, the first time that cart reaches checkout. checkout_viewed still fires on every checkout page load. Note that checkout_started meant "order created" before 0.9.0; that event is order_placed.
* Ecommerce-spec properties: category and price on product events, price and value on add to cart, sku/category/price on remove from cart; value, revenue, shipping, tax, discount, coupon and a products list on cart_viewed, checkout_viewed, checkout_started, order_placed and order_completed; category, price, value and coupon on product_purchased; coupon on coupon_applied.
* PHP error tracking no longer sends benign errors: notices and deprecations are dropped, and so is the parse_str() input-nesting warning that bots trigger. They still go to the PHP error log. Both lists are filterable.
* Coding standards: sanitize forwarded IP headers before validating them.

= 0.9.5 =
* Person profiles now honor the "identified-only" setting on the server side. posthog-php (like every backend SDK) creates a PostHog person for each event by default and ignores the browser's person-profile mode, so anonymous server events (a posthog cookie id, a WooCommerce session id, or a per-order fallback) were minting a person each — inflating unique-person counts and costing several times more than an anonymous event. When the site is set to identified-only, those events now send $process_person_profile = false, matching what posthog-js does for the same visitor; only logged-in users create a profile. Sites set to "everyone" are unchanged.
* Logout now resets the browser identity. The plugin flags a one-shot posthog.reset() on the next page load after logout, so the logged-out user's identified id no longer lingers in the browser — preventing a later visitor on a shared device from being tracked as that user, and avoiding a refused merge of two already-identified people on a subsequent different login.
* Corrected an inaccurate code comment about identify de-duplication in cookieless mode (persistence 'memory' does not persist across page loads).

= 0.9.4 =
* Server-side events now carry the visitor's browser session id ($session_id), read from the same posthog-js cookie as the distinct id and reused verbatim (a valid UUIDv7), so commerce events such as product_viewed and product_added_to_cart attach to the visitor's session replay and recordings can be filtered by them. Previously these events reached PostHog without a session id and could not be used to filter recordings. The id is stamped only while the browser still considers the session current (not idle past 30 minutes, not older than 24 hours), and is skipped for browserless requests (payment-gateway and admin order callbacks) and in cookieless mode — matching PostHog's rules for a custom $session_id so an expired id is never sent. A listener that already set $session_id wins.

= 0.9.3 =
* Maintenance release: build and release automation only. No functional changes to the plugin.

= 0.9.2 =
* Server-side events now carry the visitor's user agent ($raw_user_agent) and IP ($ip), stamped centrally in the dispatcher so every server event gets them. The IP is resolved for sites behind a CDN or reverse proxy and supports both Cloudflare (CF-Connecting-IP) and a Google Cloud / nginx front end (X-Real-IP, then the trustworthy hop of X-Forwarded-For that a Google Cloud load balancer leaves), falling back to REMOTE_ADDR only when that is itself public, with a `tagbridge_server_event_ip` filter to override for an unusual proxy chain. This lets PostHog attribute geography and run its bot detection (isLikelyBot / getBotName) on server events, so automated traffic can be filtered at ingestion. Events that fire without a browser request (payment-gateway and admin order callbacks) intentionally carry no user agent.

= 0.9.1 =
* Fixed WooCommerce identity stitching: server-side commerce events (product_viewed, product_added_to_cart, cart_viewed, checkout_viewed, order_placed) no longer mint a fresh random distinct id per event when the posthog-js cookie cannot be read server-side. That bug turned one cookieless visitor — or one cookieless bot hitting several endpoints — into a separate phantom person per event, inflating unique-person counts and breaking the funnel (e.g. more unique persons at checkout_viewed than at product_viewed). Anonymous server events now reuse the stable posthog-js cookie id when present, fall back to the WooCommerce session id only when a real session exists (so the id is stable across the visit), and are otherwise dropped rather than attributed to an invented person.

= 0.9.0 =
* WooCommerce purchases now fire when payment is received (woocommerce_payment_complete plus every paid status from wc_get_is_paid_statuses()), not only on the "completed" status. Stores that use a custom terminal status such as "shipped" or leave paid orders in "processing" no longer lose purchase/revenue events. The purchase is de-duplicated per order and adapts to each site; filterable via `tagbridge_purchase_order_statuses`.
* Renamed the order-creation event `checkout_started` to `order_placed` to match what it measures (it fires when the order is created at checkout submission), giving a correct, monotonic funnel: product viewed -> added to cart -> checkout viewed -> order placed -> order completed.
* Added client-side `cart_viewed` capture for CheckoutWC's slide-out side-cart (which has no cart page), loaded only when CheckoutWC is active so other sites are unaffected.

= 0.8.1 =
* Documentation: updated the developer README (three-layer architecture, events overview, repository layout) and the feature list. No functional changes.

= 0.8.0 =
* product_purchased: one event per line item in a completed order, with SKU, variant, quantity, line revenue, categories, and attributes - so sales break down by SKU and attribute, closing the want-to-bought loop.

= 0.7.0 =
* Attribute & SKU intent: product_viewed and product_added_to_cart now carry the product SKU, categories, and descriptive attributes (blade material, origin, etc.); add-to-cart and variant selection also carry the variation id, SKU, and chosen variant, so you can see which attributes and SKUs people want across the funnel.

= 0.6.0 =
* Track product variant selections: a new tracking toggle that sends a product_variant_selected event when a shopper picks a WooCommerce variation (size, colour, etc.) on a product page, with the variation, price, and stock status.

= 0.5.0 =
* Three more events: checkout_viewed (WooCommerce checkout page view), product_review_submitted (approved WooCommerce review), and user_logged_out.

= 0.4.1 =
* Move the settings screen under the WordPress Settings menu (Settings, Tagbridge) instead of a top-level sidebar item.

= 0.4.0 =
* Link to PostHog's WooCommerce data warehouse source from the Server events screen, for SQL analytics on your orders, customers, and products.
* Reverse proxy: the connection screen now recommends PostHog's free managed reverse proxy (with a link to the docs) and points the custom-host field at a proxy subdomain, so events get past ad blockers.
* Error tracking: capture unhandled browser (JavaScript) errors out of the box, and optionally uncaught PHP exceptions and errors from your server (opt-in; installs a chained PHP error handler that does not replace existing ones). Server-side errors are stitched to the same person as your other events.

= 0.3.1 =
* Heatmaps: a new tracking toggle that turns on PostHog click and scroll heatmaps (also enable heatmaps in your PostHog project settings).
* Renamed the connection field to "Project token" to match PostHog's wording (Settings, General, Project token).

= 0.3.0 =
* More WooCommerce events (each individually toggleable): product list viewed, products searched, removed from cart, cart viewed, coupon applied, coupon removed, payment failed, order refunded, and order cancelled. All are server-side and stitched to the same person.
* Session replay: when recording is on, form inputs are masked and a filterable text-masking selector (`tagbridge_posthog_mask_text_selector`) covers common WooCommerce / CheckoutWC surfaces that render a name, email, or address as text.

= 0.2.1 =
* Redesigned the settings screen: a clearer page header, each section's status or master switch in its header, a two-column layout for tracking and identity, and refined controls. No functional changes.

= 0.2.0 =
* Identity: tie logged-in users to one PostHog person with a stable, hashed identifier. Configurable, with per-property control over email, name, and role.
* Server-side events: send events from your WordPress server (user logged in, user registered), each with an on/off toggle and a master switch. A failed or slow PostHog request never affects your pages.
* WooCommerce events (when active): product viewed, added to cart, checkout started, and order completed with order value and currency, stitched to the same person from session through to the completed order.

= 0.1.0 =
* First release: connect to PostHog (US, EU, or self-hosted / reverse proxy), validate the key before saving, and load PostHog on the front end with tracking toggles (pageviews, autocapture, session recording, person profiles, cookieless mode).

== Upgrade Notice ==

= 0.11.0 =
Revenue fields on every purchase event, and product views counted from the browser so cached pages are counted on every visit.

= 0.10.0 =
Adds optional WordPress Consent API support ("Wait for cookie consent", off by default, so tracking is unchanged on upgrade). Adds checkout_started and ecommerce-spec properties, and stops sending PHP notices to error tracking.

= 0.9.5 =
Server-side events now respect your person-profile setting (no more phantom people from anonymous events when set to identified-only), and logout resets the browser identity so shared-device visitors are not tracked as the previous user.

= 0.9.4 =
Server-side WooCommerce events (product viewed, added to cart, and more) now link to session recordings via $session_id, so you can filter replays by them.

= 0.9.3 =
Maintenance only. No functional changes.

= 0.9.2 =
Server-side events now include the visitor user agent and IP (resolved from your CDN / proxy forwarded headers, supporting Cloudflare and Google Cloud / nginx), so PostHog can geo-locate them and filter bot traffic at ingestion.

= 0.8.1 =
Documentation only. No functional changes.

= 0.8.0 =
Adds a per-line-item product_purchased event for SKU/attribute sales breakdowns.

= 0.7.0 =
Product events now include SKU, categories, and attributes for intent analysis.

= 0.6.0 =
Adds a product_variant_selected event for WooCommerce variations.

= 0.5.0 =
Adds checkout_viewed, product_review_submitted, and user_logged_out events.

= 0.4.1 =
The settings screen moved under Settings, Tagbridge.

= 0.4.0 =
Adds JavaScript error tracking (on by default) and opt-in server-side PHP error tracking.

= 0.3.1 =
Adds a heatmaps toggle and clarifies the connection field label.

= 0.3.0 =
Adds nine more WooCommerce events and session-replay input/text masking. All new events are on by default and individually toggleable.

= 0.2.1 =
A redesigned settings screen. No functional changes.

= 0.2.0 =
Adds identity stitching and server-side event capture (including WooCommerce), all configurable.

= 0.1.0 =
First release.
