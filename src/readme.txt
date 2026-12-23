=== Smart Wishlist & Product Waitlist for WooCommerce ===
Contributors:      wpwing, voboghure
Tags:              wishlist, waitlist, back in stock, woocommerce, save for later
Requires at least: 6.4
Tested up to:      7.2
Stable tag:        1.6.0
Requires PHP:      8.0
Requires Plugins:  woocommerce
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Smart, guest-friendly wishlist and product waitlist for WooCommerce in one plugin - free back-in-stock email alerts, zero setup, no ads.

== Description ==

Most stores install two separate plugins to offer a wishlist and a back-in-stock waitlist. **Smart Wishlist & Product Waitlist for WooCommerce** does both in a single install — sharing one admin menu, one asset file, and one pair of database tables.

Activate it, and both features are live immediately. No wizard, no shortcodes required (unless you want a dedicated wishlist page), no settings you have to touch. A settings page under **WPWing → Settings** is there when you want it - disable a feature, customise the restock notification email, change the sender / Reply-To address, or adjust how long guest wishlists are retained.

Requires WooCommerce 9.0 or higher.

= Why merchants choose it over two separate plugins =

* **One install instead of two** - one admin menu, one small asset file, one pair of database tables. Fewer updates, fewer conflicts, less weight on every page load.
* **Free features others sell** - guest wishlist, wishlist demand analytics, waitlist CSV export, and a variation-aware waitlist form are included in the free plugin, not locked behind a Pro tier.
* **No ads, no nags** - no dashboard banners, no upsell popups, no greyed-out settings teasing an upgrade. Just the features.
* **Built for performance** - dedicated database tables (no postmeta bloat) and background email sending via Action Scheduler, so a large restock blast never slows down your store or your admin.
* **Deliverability done right** - every restock alert includes a genuine one-click unsubscribe (RFC 8058 List-Unsubscribe header), the standard Gmail and Yahoo now expect from senders.

= WooCommerce Wishlist - let shoppers save products for later =

Shoppers can save any product with a single click. The button appears on every product page and toggles between "Add to wishlist" and "Remove from wishlist" via AJAX - no page reload.

* Works for logged-in customers and guests (cookie-based, no account required)
* Guest items carry over automatically when the shopper creates an account or logs in - no duplicates, no lost saves
* `[wpwing_wishlist]` shortcode renders the shopper's saved products anywhere on your site, with an inline Remove button
* Items are removed from the wishlist automatically once they're added to the cart
* Wishlist page shows a running total of every saved item's price
* Share the wishlist page via copy link, WhatsApp, X, Facebook, or email
* Wishlist data stored in a dedicated database table - not post meta

= Back in Stock Notifications - automated product waitlist =

When a product or variation goes out of stock, an email capture form appears on the product page automatically. When stock is restored, subscribers receive a restock notification email and can return to buy - recovering sales you would otherwise lose to "out of stock".

* Variation-aware: the form shows and hides in real time as a shopper selects different options - only out-of-stock selections trigger the form
* Unlimited subscribers and unlimited restock alerts - no monthly caps, no per-email pricing
* Notifications dispatched via Action Scheduler (bundled with WooCommerce) so a large restock batch never slows down your admin
* Every notification email includes a one-click unsubscribe link
* Honeypot field blocks automated spam signups without captcha friction

= Know what to restock and what to promote =

* **WPWing → Waitlist** - paginated table of all signups, filterable by status, with one-click CSV export for your email marketing tools
* **WPWing → Wishlist** - top 50 most-saved products ranked by wishlist count, so you can spot demand before it shows in sales

= For Developers =

Every meaningful step fires an action or filter hook so you can customise behaviour without modifying plugin files:

`wpwing_wl_restock_email_message` (filter the notification email body), `wpwing_wl_restock_queue_entries` (filter who gets notified), `wpwing_wl_before_send_restock_email`, `wpwing_wl_after_send_restock_email`, `wpwing_wl_before_process_restock_queue`, `wpwing_wl_after_process_restock_queue`, `wpwing_wl_product_stock_changed`, `wpwing_wl_wishlist_item_added`, `wpwing_wl_wishlist_item_removed`.

== Installation ==

1. Go to **Plugins → Add New → Upload Plugin**, upload the ZIP, and click **Activate**.
2. Both the wishlist toggle button and the waitlist form are now live on your product pages - no configuration needed.
3. Optional: create a page, add the `[wpwing_wishlist]` shortcode, and publish it to give shoppers a dedicated "My Wishlist" page.

== Frequently Asked Questions ==

= Can this replace my separate wishlist plugin and back in stock plugin? =

Yes - that is exactly what it is for. It ships both a full guest-friendly wishlist and an automated back-in-stock waitlist, so you can run one plugin instead of two, with one settings page and one set of database tables.

= Are the back in stock notifications really free? =

Yes. Unlimited products, unlimited subscribers, unlimited restock emails. Emails are sent through your site's normal WordPress mail setup, so there are no monthly caps or per-email fees.

= Will it slow down my store? =

No. The plugin loads one small script and stylesheet on the frontend, stores its data in two dedicated database tables instead of post meta, and sends restock emails in the background via Action Scheduler - so even restocking hundreds of products at once will not block a page load or your admin screen.

= Does the plugin work with variable products? =

Yes. The waitlist form is variation-aware - it appears and disappears in real time as a shopper selects different options, and only fires for variations that are actually out of stock. The wishlist button works for both simple and variable products.

= Do shoppers need an account to use the wishlist or waitlist? =

No. Guests can save products to a wishlist (stored in a cookie) and join waitlists using only an email address. If a guest later logs in or registers, their wishlist items merge into their account automatically.

= Is there anything to configure after activation? =

No. Both features work immediately after activation using WooCommerce's own stock status and the email address from the waitlist form. A settings page is available under **WPWing → Settings** for merchants who want to disable a feature, customise the restock notification email, change the sender / Reply-To address, or adjust how long guest wishlists are retained.

= How does the restock email get sent? =

When WooCommerce records a stock change that brings a product back into stock, the plugin schedules a job via Action Scheduler (bundled with WooCommerce - no separate install needed). Action Scheduler runs the job in the background, so restocking 200 products at once does not slow down your admin screen.

= Can I customise the notification email? =

Yes. Use the `wpwing_wl_restock_email_message` filter to replace the default plain-text message with HTML, a custom template, or a call to a transactional email service.

= What happens to the data if I uninstall the plugin? =

Deleting the plugin via **Plugins → Delete** drops both custom database tables and removes all plugin options. Deactivating without deleting leaves all data in place.

== Screenshots ==

1. Wishlist toggle button on a single product page.
2. Customer saved wishlist page with stock status, per-item quantity selector, bulk actions, and running total.
3. Back-in-stock waitlist form on an out-of-stock product page.
4. Variation-aware waitlist form appears when an out-of-stock variation is selected.
5. Admin Waitlist dashboard with subscriber details and CSV export.
6. Admin Wishlist dashboard ranking most-saved products with item quantities and CSV export.
7. Admin Settings screen - button styles, icon shapes, and live form preset preview.
8. Admin Email Logs screen - delivery status tracking, retry count, and failure details.
9. Waitlist popup modal mode on an out-of-stock product page.

== Changelog ==

= 1.6.0 - 23/12/2026 =
* New: WordPress Dashboard demand analytics widget ranking Most Wished Products and Highest Demand Waitlist Products over a selectable 7, 30, or 90 day window with quick edit and filter links.
* New: sortable Wishlist and Active Waitlist count columns on the WooCommerce Products list screen, batch-loaded with zero N+1 queries.
* New: Product Edit screen "Wishlist & Waitlist Demand" metabox displaying total wishlist saves, active waitlist subscribers, notified count, and direct links to filtered admin screens.
* Hardening: added covering database indexes on wishlists (`created_product`) and waitlists (`product_status`, `status_created_product`) plus short transient caching with automatic invalidation on wishlist, restock, and product delete events.

= 1.5.2 - 16/12/2026 =
* Fix: admin Email Logs bulk delete now uses dedicated bulk_action/bulk_action2 fields so the form action is not overwritten.
* Fix: waitlist restock notifications now trigger on stock status changes even when WooCommerce "Manage stock" is disabled.
* Fix: Shop Managers with the manage_woocommerce capability can now save plugin settings without hitting a 403 error.
* Fix: scoped variable product wishlist toggle JS to the matching product ID so Related and Upsell product buttons are unaffected.
* Fix: re-enabled the "Remove me from waitlist" button after leaving so re-joining without a page refresh keeps the button usable.
* Fix: registered the My Account wishlist endpoint before flushing rewrite rules on activation to prevent 404 errors on fresh installs.
* Fix: corrected stock status badge branch order on the wishlist page so "On Backorder" items display properly.
* Security: hardened waitlist rate-limit client IP detection to default to REMOTE_ADDR with an opt-in wpwing_wl_client_ip filter for reverse proxies.
* Privacy: added waitlist email logs to the WordPress GDPR personal data exporter and eraser.
* Accessibility: restored :focus-visible outline on the waitlist modal close button, darkened wishlist accent green to #167a5e for WCAG AA contrast, and respected prefers-reduced-motion.
* Tested up to WordPress 7.2.

= 1.5.1 - 2026-12-08 =
* New: real-time cross-tab synchronization for wishlist and waitlist state via browser storage events — toggling, clearing, joining, or leaving in one tab updates all other open tabs instantaneously without server requests.
* Improved: updated Plugins screen documentation links to point directly to the online User Manual and Developer Docs on wpwing.com, and removed the obsolete bundled offline HTML copy to keep the plugin package lighter.
* Improved: added WordPress Playground Live Preview blueprint (`assets/blueprints/blueprint.json`) with pre-seeded in-stock, out-of-stock, and variable sample products for instant browser testing.

= 1.5.0 - 2026-11-24 =
* New: Fair Sending inventory allocation (FIFO) for limited restocks — notify only as many subscribers as units restocked, keeping remaining shoppers on the waitlist for future shipments.
* New: restock email speed limiting / throttling (configurable emails per minute) to comply with host SMTP sending limits and prevent spam blocks.
* New: Action Scheduler restock queue health and depth status card across Waitlist and Email Logs admin screens.
* Hardening: Action Scheduler batch chaining resilience, connection lock handling, and query optimizations for high-volume BFCM restock blasts.

= 1.4.0 - 2026-11-10 =
* New: customer WooCommerce My Account tab ("Wishlist & Waitlist") with dedicated endpoint and navigation placement.
* New: social proof wishlist counts on product buttons ("saved by 32 shoppers") with configurable minimum threshold.
* New: batch-loaded, transient-cached product wishlist count query engine to preserve full page caching and eliminate per-render database queries.
* Fix: enqueue frontend styles and scripts across WooCommerce My Account pages so interactive wishlist and waitlist actions work seamlessly.
* Hardening: add covering index on `product_id` in wishlists table for optimized demand queries and aggregate caching.

= 1.3.0 - 2026-10-27 =
* New: stock-status visibility column on the wishlist page (In Stock, On Backorder, Out of Stock).
* New: per-item quantity selector in the wishlist table with dynamic running total updates (premium in both YITH and TI Wishlist, shipped free here).
* New: bulk actions - select all items, add all/selected items to cart, and clear wishlist.
* New: icon shape choices for the wishlist button and nav badge - heart, bookmark, bell, or star.
* New: wishlist item quantity column in admin list table and CSV export.
* Fix: preserve customer-selected quantities when merging guest wishlists into registered accounts.
* Hardening: semantic column classes and mobile card layout refinements to prevent accidental content clipping.

= 1.2.0 - 2026-10-13 =
* New: waitlist form presets - standard stacked, compact inline pill, card container, and popup modal mode.
* New: live interactive preview of the selected form preset in WPWing Settings.
* New: stock-status visibility rules - display waitlist form for out-of-stock, on backorder, and in-stock products.
* Fix: allow waitlist signups on backordered products without rejection when backorder visibility is enabled.
* Hardening: WCAG 2.1 AA dialog accessibility and keyboard Escape listener on waitlist popup modal.

= 1.1.0 - 2026-09-22 =
* New: waitlist bot protection with optional Google reCAPTCHA v3 and Cloudflare Turnstile support.
* New: waitlist email logs admin screen under WPWing → Email Logs to track delivery status, retries, and errors.
* New: automated listing screenshot capture system with Playwright and sample data seeder.
* Fix: client IP resolution now correctly respects Cloudflare and reverse proxy headers for rate limiting.
* Fix: database schema activator check and unneeded return statements in AJAX handlers.

= 1.0.3 - 2026-09-08 =
* New: items are automatically removed from the wishlist once added to the cart.
* New: wishlist page shows a running total of every saved item's price.
* New: share the wishlist page via copy link, WhatsApp, X, Facebook, or email.

= 1.0.1 - 2026-08-31 =
* New: guided setup wizard on first activation - enable features, pick a wishlist button style, and choose your wishlist/waitlist pages in three steps.
* New: wishlist button style setting - default, filled, outline, or icon.
* New: wishlist button position setting - render before or after Add to Cart, on both single product pages and shop/archive loop cards.
* Fix: guest wishlist and waitlist items now merge into the account created during registration, not just at login.
* Fix: the admin bulk-delete "Apply" button could silently do nothing when clicked from the top toolbar.
* Fix: the Settings page now shows a confirmation message after saving.
* Tested up to WordPress 7.1 and WooCommerce 11.0.1.

= 1.0.0 - 2026-08-24 =
* Initial release - full wishlist and back-in-stock waitlist system for WooCommerce.

