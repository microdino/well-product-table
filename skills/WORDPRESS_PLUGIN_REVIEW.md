# WordPress.org security review — Well Product Table

**Reviewed:** 2026-11-29  
**Plugin:** Well Product Table 1.0.0, slug `well-product-table`, with WooCommerce required  
**Scope:** Sanitization, validation, escaping, nonces, and capability checks in table REST, settings REST, query-options REST, admin screens, storefront shortcodes, and uninstall.  
**Artifacts:** Current working tree and the release ZIP already in `dist/`. The existing ZIP predates the fixes. A fresh production ZIP was built separately and all 25 entries were compared with the source or staged production bundle.  
**Reviewed ZIP SHA-256:** `3c74d7d89f2e2b2728d9e50c5be5342644649361f6ed73155899d77e1be712f8`  
**Runtime coverage:** PHP 8.4.1 with WordPress and WooCommerce stubs. Installed WordPress and WooCommerce source was inspected for REST and nonce behavior. A browser and full WordPress security suite were outside this test run.

## Executive summary

Six confirmed findings and hardening gaps were addressed in the source. No blocker was verified in the assessed source after remediation. Live role, cart session, and page-cache tests are still pending. The pre-existing ZIP in `dist/` contains older code.

| Severity before remediation | Confirmed | Fixed in source |
|---|---:|---:|
| Blocker | 0 | 0 |
| High | 1 | 1 |
| Medium | 4 | 4 |
| Low | 1 | 1 |

## Findings and fixes

### WPR-001 — Private table REST capability check

- **Status:** Confirmed, fixed. **Severity:** High. **Confidence:** High.
- **Evidence:** `includes/class-post-type.php:38`, `includes/class-cart-settings.php:111`, `includes/class-init.php:54`.
- The table REST guard compared case-sensitively while WordPress matches REST routes case-insensitively. The guard now follows WordPress route matching and consistently requires `manage_options`. The existing custom settings and query-options endpoints already require the same capability.
- **Verified:** The smoke suite tests capability denial and authorized delegation through the same guard. Retest all three routes as a visitor, subscriber, and administrator in WordPress.
- **Policy basis:** [WordPress capability checks](https://developer.wordpress.org/plugins/security/checking-user-capabilities/) and [REST endpoint permissions](https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/).

### WPR-002 — Table JSON and selection IDs

- **Status:** Confirmed, fixed. **Severity:** Medium. **Confidence:** High.
- **Evidence:** `includes/class-post-type.php:56`, `includes/class-post-type.php:194`.
- The table validator accepted an empty JSON array as an object and could coerce booleans, floating-point numbers, and out-of-range IDs. It now requires a JSON object and positive integer IDs or equivalent digit strings within PHP's integer range.
- **Verified:** The smoke suite covers accepted table saves and rejection of the malformed shapes and IDs.
- **Policy basis:** [WordPress input sanitization and validation](https://developer.wordpress.org/plugins/wordpress-org/common-issues/#sanitize).

### WPR-003 — Storefront query and admin request scope

- **Status:** Confirmed, fixed. **Severity:** Low. **Confidence:** High.
- **Evidence:** `includes/class-shortcode.php:970`, `includes/class-init.php:212`, `includes/class-init.php:258`.
- Storefront forms previously processed and replayed arbitrary scalar GET data. They now preserve registered public routing arguments, the language argument, and recognized product-table parameters. Taxonomy filters receive slug sanitization. Admin assets use the WordPress submenu hook rather than request input. Bulk activation detection sanitizes its action value under the existing core activation hook.
- **Verified:** Smoke coverage checks that routing arguments and another table's filter survive while unrelated arguments are excluded. Retest plain permalinks, filtered archives, and the Products submenu in WordPress.
- **Policy basis:** [WordPress guidance on processing request parameters](https://developer.wordpress.org/plugins/wordpress-org/common-issues/#processing-the-whole-input).

### WPR-004 — Public Author filter and contextual escaping

- **Status:** Confirmed, fixed. **Severity:** Medium. **Confidence:** High.
- **Evidence:** `includes/class-shortcode.php:531`, `includes/class-shortcode.php:641`, `includes/class-shortcode.php:1349`, `templates/archive-product-table.php:8`.
- The public Author filter used an unrestricted user dropdown and passed a configurable placeholder to a core helper that interpolates it as HTML. Author choices now come from users with published products. The heading, option values, and display names use context-specific escaping. WooCommerce rating markup passes through the WordPress post HTML allowlist. The two generated markup boundaries document their existing per-value escaping so that valid cart form markup is retained.
- **Verification:** PHP syntax and storefront markup smoke checks passed. Retest the Author dropdown and rated products with representative data and a theme that styles ratings.
- **Policy basis:** [WordPress guidance on escaping output](https://developer.wordpress.org/plugins/wordpress-org/common-issues/#escape).

### WPR-005 — Cart nonce scope and verification order

- **Status:** Confirmed, fixed. **Severity:** Medium. **Confidence:** High.
- **Evidence:** `includes/class-shortcode.php:16`, `includes/class-shortcode.php:88`, `includes/class-shortcode.php:1305`.
- The existing nonce was verified before cart mutation, but its action did not use WooCommerce's session-aware namespace. Generation and verification now share a WooCommerce-prefixed action, which WooCommerce can bind to an established guest session. WordPress still handles unsessioned guests through its normal guest nonce behavior. Public Add to cart remains available to shoppers and uses WooCommerce product and cart validation. Admin API calls rely on WordPress REST authentication and capability checks.
- **Verified:** Stubbed requests with missing or invalid nonces exit before reaching the cart. Retest first-time guests, established guest sessions, logged-in customers, and cached storefront pages in WordPress.
- **Policy basis:** [WordPress nonce guidance](https://developer.wordpress.org/apis/security/nonces/) and [Plugin Review Team guidance on sanitizing nonces](https://developer.wordpress.org/plugins/wordpress-org/common-issues/#sanitize-nonces).

### WPR-006 — Superseded distribution ZIP

- **Status:** Confirmed, fixed in a separate reviewed artifact. **Severity:** Medium. **Confidence:** High.
- **Evidence:** `dist/well-product-table-1.0.0.zip`, compared with the current `includes/class-post-type.php` and the reviewed package.
- The existing archive has older PHP and admin assets. The reviewed archive was built with the repository's production packaging command. Its integrity and all 25 entries were checked. It includes the admin source and build script. Source maps are excluded by the package configuration.
- **Verification:** `unzip -tq` and byte-for-byte comparison with the current working tree and staged production bundle.
- **Policy basis:** [WordPress.org Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/).

## Validation and remaining checks

- Passed `php tests/smoke.php`, PHP syntax checks for all first-party PHP files, `npm run lint`, frontend JavaScript syntax check, production build, ZIP verification, and whitespace checks on changed security files.
- The delegated admin audit, reviewer cases, rulebook, and static triage outputs for the working tree and the older ZIP were used as review evidence. Scanner candidates were traced to reachable code before assigning a finding.
- Retest live roles, nonce handling and guest cart behavior with and without page caching, plus the Author filter and admin asset loading. Plugin Check and WordPress Coding Standards PHPCS were unavailable in the workspace.
- A full directory submission audit, browser runtime, and destructive uninstall testing were outside the requested scope. The uninstall entry point was inspected for its WordPress uninstall guard and saved opt-in. The reviewed PHP and JavaScript security paths showed no custom AJAX handler. Admin documentation and support links are user-triggered links.

## Follow-up review — caching, assets, and error handling

**Verified:** 2026-11-29. The changes below are in the current working tree. The ZIP hash above identifies the previous security review package.

### WPR-007 — Full-page caching of cart and table HTML

- **Status:** Confirmed, fixed in source. **Severity:** Medium. **Confidence:** High for the checked integration points.
- **Evidence:** `includes/class-shortcode.php:30`, `includes/class-shortcode.php:58`, `includes/class-cart-settings.php:52`.
- Table HTML contains cart nonces, current product availability and prices, and filtered results. Table requests now send WordPress no-cache headers when headers can still be sent, set the cache exclusion constant, and call the cache integrations below. The separate product-query cache still stores IDs and pagination for the configured duration. A cache entry with missing products is regenerated.
- The four free plugins below were selected from widely installed WordPress.org page caches. Their current WordPress.org distribution ZIPs were downloaded and the exclusion paths were inspected.

| Free cache plugin | Version reviewed | Verified integration in vendor source |
|---|---|---|
| [LiteSpeed Cache](https://wordpress.org/plugins/litespeed-cache/) | 7.9.4 | `src/api.cls.php` registers `litespeed_control_set_nocache`, and `src/control.cls.php` marks the response non-cacheable. [LiteSpeed cache control API](https://docs.litespeedtech.com/lscache/lscwp/api/#cache-control) |
| [WP Super Cache](https://wordpress.org/plugins/wp-super-cache/) | 3.1.5 | `wp-cache-phase2.php` disables cache creation for `DONOTCACHEPAGE`. [Automattic source](https://github.com/Automattic/wp-super-cache/blob/trunk/wp-cache-phase2.php) |
| [WP Fastest Cache](https://wordpress.org/plugins/wp-fastest-cache/) | 1.5.5 | `wpFastestCache.php` exposes `wpfc_exclude_current_page()`; `inc/cache.php` consumes it before cache creation. The wrapper is used because the vendor checks for it in the call stack. |
| [WP-Optimize](https://wordpress.org/plugins/wp-optimize/) | 4.7.1 | `cache/file-based-page-cache-functions.php` honors `DONOTCACHEPAGE` under its default filter behavior. |

- **Runtime coverage:** The storefront integration and generated cache headers were verified on `table.local`. PHP smoke tests cover the exclusion calls, cache reuse and duration, and stale product IDs. None of the four cache plugins was active on that site, and a disposable Docker server was unavailable. Live warm-cache testing with each vendor and its actual server configuration remains unverified.
- **Retest:** On a disposable site, enable one cache plugin at a time. Purge existing entries, warm a normal page and a table URL, and inspect cache headers or vendor logs. The normal page should be cacheable; table pages should be excluded. Verify filters, Infinite Scroll, and cart submissions in fresh and established guest sessions. Run LiteSpeed's full-page test on a supported LiteSpeed or QUIC.cloud environment. Purge previously cached table URLs when adopting this change.

### WPR-008 — Frontend and admin assets loaded outside their scope

- **Status:** Confirmed, fixed. **Severity:** Low. **Confidence:** High.
- **Evidence:** `includes/class-shortcode.php:30`, `includes/class-shortcode.php:58`, `includes/class-init.php:176`.
- The frontend stylesheet and script were enqueued globally. The admin screen also loaded the frontend stylesheet and duplicate script dependencies already bundled with the editor. Frontend assets now load for a valid shortcode table, the product-archive table template, or a table rendered dynamically. The admin menu retains its own assets and required WordPress dependencies.
- **Verified:** Live HTTP on `table.local/shortcode/` found one frontend stylesheet in the document head and one frontend script. The ordinary `/sample-page/` and the invalid-shortcode `/product-table/` loaded neither and had no table-specific cache headers. Admin screen and capability checks passed in the smoke suite. [WordPress asset guidance](https://developer.wordpress.org/plugins/wordpress-org/common-issues/#use-wp_enqueue-commands)

### WPR-009 — Failed product, cart, and settings operations needed recovery

- **Status:** Confirmed, fixed. **Severity:** Medium. **Confidence:** High for tested paths.
- **Evidence:** `includes/class-shortcode.php:165`, `includes/class-shortcode.php:1314`, `includes/class-cart-settings.php:299`, `src/dashboard/Single.js:520`, `src/dashboard/Dashboard.js:162`, `assets/js/frontend.js:39`.
- Product-query failures now render a storefront message and log the failure through WooCommerce. Cart failures show a WooCommerce notice, and settings persistence failures return a REST error. An editor whose table failed to load offers a retry with saving unavailable. Failed lookup and Infinite Scroll requests show recovery guidance. Bulk delete and status updates refresh the list and retain failed selections for retry.
- **Verified:** PHP smoke tests cover failed database writes, failed product queries, and asset scoping. Simulated JavaScript requests cover HTTP failure, a repeated next-page URL, successful retry, and spinner cleanup. PHP syntax, JavaScript lint, and the admin bundle build passed. Live cart and admin failure presentation remain to be verified.

## Follow-up review — WCAG 2.0 and Node build tooling

**Verified:** 2026-11-29 against [WCAG 2.0 Level A and AA](https://www.w3.org/TR/WCAG20/) criteria for the assessed surfaces.

- **Storefront.** Product filters explain automatic updates and associate that guidance with the controls. Image links have product-specific names. Scroll containers with vertical overflow can be focused, and Infinite Scroll exposes a keyboard-operable load link and moves focus to appended rows after keyboard activation. Live Chromium and axe checks on `table.local/shortcode/` at desktop and 390 px reported zero automated violations. The keyboard scroll and Infinite Scroll behavior passed in an isolated browser fixture.
- **Admin.** The table list exposes row, column header, and cell relationships. Bulk actions, per-table publication toggles, pagination, and reordering have accessible names or states. The reorder handle exposes keyboard actions and announces the resulting position. Chromium and axe reported zero automated violations in the table list, table editor, Settings at desktop and 390 px, and the Data Remove confirmation dialog. The actual production admin bundle was tested with stubbed REST data. Keyboard reordering and Escape dismissal passed.
- **Contrast.** Computed text and flat-background pairs flagged by axe passed the relevant thresholds in the tested views. The remaining storefront flags were selects with a decorative 16 px chevron on the padded end. The select foreground and background are `#202733` and `#fff`, with a 15.01:1 text contrast ratio. Theme overrides, assistive technology behavior, and other site states can affect conformance. This review did not certify the entire site.
- **Build.** Node.js 26.13.0 was used for `npm ci`, lint, the production build, and ZIP verification. The reinstall used the versioned, integrity-pinned lockfile. npm reported zero known advisories. The current ZIP contains 27 files and has SHA-256 `16825a4f65dfe210a3fa76463a9f96c4b223c6bbf8b440f5dde2230f3fa7f96f`. See [the dependency audit](DEPENDENCY-AUDIT.md) for retained packages and the ESLint peer constraint.

## Follow-up review — file structure and product-table performance

**Verified:** 2026-11-29.

- Traced PHP entry points through WordPress hooks, REST routes, the shortcode, archive template, and uninstall routine. The remaining private methods and registered callbacks have callers. Removed the unused `src/dashboard/style.css`, its obsolete ZIP exclusion, and the generated development source map left over after the production build. Watch mode generates the map when needed.
- The release layout keeps PHP in `includes/` and `templates/`, editable admin JavaScript in `src/`, and runtime CSS and JavaScript in `assets/`. The rebuilt ZIP contains 27 entries and retains the build source and configuration. Development reviews, tests, and generated source maps stay outside the archive.
- Frontend variation setup previously recalculated all row totals after each variation. It now initializes each row once per batch and updates only the affected row when a quantity or variation changes. Bulk totals are calculated once per update, and Infinite Scroll registers only newly appended rows. The server now uses one WooCommerce display-price lookup per row for both bulk and line totals.
- In five headless Chromium runs with 200 variation rows and preselected options, median script initialization was 33.5 ms before and 2.0 ms after. The measured initialization plus one quantity change and one variation change went from 203 full-table total scans to zero. The fixture verified selection, quantities, variation changes, and back-navigation restoration. A separate fixture verified Infinite Scroll keyboard focus. These are script measurements for the fixture. Production page load and database response times vary with the site and catalog.
- Lint, the production build, PHP smoke tests, and ZIP integrity passed. The production admin JavaScript is 799,065 bytes, frontend JavaScript is 13,056 bytes, and the ZIP is 338,854 bytes.

## Follow-up review — full WordPress Coding Standards scan

PHP_CodeSniffer 3.13.6 and WPCS 3.4.1 ran the complete `WordPress` ruleset on first-party PHP and the extracted release ZIP on 2026-11-29. The release scan reported 4,826 errors and 249 warnings. PHPCS marked 5,009 findings as auto-fixable. PHP syntax and smoke tests passed. See the [full WPCS report](WPCS_REPORT.md) for per-file totals, manual security review, and raw diagnostic links.
