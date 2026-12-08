# MageSuite_SeoCanonical

## Overview

- Module: `MageSuite_SeoCanonical`
- Namespace: `MageSuite\SeoCanonical`
- Package: `creativestyle/magesuite-seo-canonical`
- GitLab repo: `magesuite/seo-canonical`
- Project: reusable MageSuite module
- Depends on:
  - `Magento_Catalog`: category canonical helper, product canonical asset, `seo_canonical_url` product attribute
  - `Magento_Theme`: pager plugin, `head.additional`
  - `MageSuite_Opengraph` (composer only, not in `module.xml` sequence): `og:url` data provider and post-processor injected into `MageSuite\Opengraph\Service\TagsCollector`
- Admin config: MageSuite tab, section `seo`, groups `canonical` and `category` (the section is shared with other SEO packages)
- ACL: `MageSuite_SeoCanonical::config_seo`
- Config reader: `Helper/Configuration.php`

## Summary

Extends Magento's canonical handling: adds a canonical link (and a matching `og:url`) to pages Magento does not cover, such as CMS pages and the homepage, with options to strip the trailing slash and the store code from the homepage URL. It drops the canonical on non-first category pages unless configured otherwise, can add `rel="prev"`/`rel="next"` links on paginated categories, aligns `og:url` with the canonical on paginated categories, and lets editors override a product's canonical with the `seo_canonical_url` attribute. `magesuite-seo-hreflang` reuses its service to suppress hreflang on non-canonical URLs.

## Features

### 1. Canonical tag for other pages (RK-614, KRA-1021, P2G-2930, MGS-5880)

- Entry: `view/frontend/layout/default.xml`, block `Block/Canonical.php` (`link.canonical`) in `head.additional`, template `view/frontend/templates/canonical.phtml`; logic in `Service/CanonicalUrl.php`
- Config: `seo/canonical/canonical_tag_enabled`, default `0`, store scope
- Logic:
  - skipped on `catalog_category_view`, `catalog_product_view` (Magento renders those) and `catalogsearch_result_index`, and on `cms_noroute_index`
  - URL = `getUrl('*/*/*', _current, _use_rewrite)` with the query string stripped and the trailing slash trimmed (see feature 2)
- Gotchas:
  - the URL is echoed without escaping in the template

### 2. Trailing slash and store code on the homepage (RK-2311, SCAFA-1577)

- Entry: `Service/CanonicalUrl::formatCanonicalUrl()` / `isHomepageWithStoreCodeInPath()`
- Config: `seo/canonical/remove_trailing_slash` (default `0`, default scope only), `seo/canonical/remove_store_code_from_homepage` (no default in `config.xml`, store scope)
- Logic:
  - every non-category canonical is `rtrim`med of `/`; only the homepage keeps its trailing slash while `remove_trailing_slash` is off (`/de-de/` stays, with the option on it becomes `/de-de`)
  - `remove_store_code_from_homepage` turns the homepage canonical into `scheme://host/` (root domain declared canonical instead of the store-view URL)
- Gotchas:
  - `remove_store_code_from_homepage` only has an effect while `remove_trailing_slash` is off: the store code is stripped inside `isHomepageWithStoreCodeInPath()`, which the `&&` short-circuits when trailing-slash removal is on
  - the homepage `og:url` follows the same URL via `DataProviders/CanonicalUrl.php` (feature 5)

### 3. No canonical on paginated category pages (HAAR-4750)

- Entry: `Plugin/Catalog/Helper/Category/RemoveCanonicalForPagination.php`, around `Magento\Catalog\Helper\Category::canUseCanonicalTag`, global `etc/di.xml`, no sortOrder
- Config: `seo/canonical/canonical_pagination_enabled`, default `0`
- Logic:
  - option off: `?p=` other than 1 disables Magento's category canonical
  - option on: Magento behaviour (the canonical, including `?p=`, built by Magento's category helper)
- Gotchas:
  - `Service/CanonicalUrl::isCanonicalPage()` (used by `magesuite-seo-hreflang` with P2G-2805) treats a URL as canonical only without query params, or with `p` as the only one when this option is on

### 4. Prev/next links on category pages

- Entry: `Plugin/Theme/Block/Html/Pager/AddToPrevAndNextUrlToRegistry.php` (after `getNextPageUrl` / `getPreviousPageUrl`, global, no sortOrder) stores URLs in the registry; `Observer/Category/AddPrevNextTags.php` on `controller_front_send_response_before` (`etc/frontend/events.xml`) inserts `<link rel="next|prev">` before `</head>` via `Helper/HeaderTag.php`
- Config: `seo/category/prev_next_link_enabled`, default `0`
- Gotchas:
  - links appear only if the pager template actually calls `getNextPageUrl()` / `getPreviousPageUrl()` during rendering
  - string replacement on the response body: every `</head>` occurrence gets the tag

### 5. og:url aligned with canonical (P2G-2884)

- Entry: `etc/di.xml` on `MageSuite\Opengraph\Service\TagsCollector`: data provider `DataProviders/CanonicalUrl.php` (page types `default` sortOrder 20, `cms` sortOrder 40) and post-processor `PostProcessor/CategoryOgUrlPagination.php`
- Config: `seo/canonical/og_url_match_canonical_enabled`, default `1`
- Logic:
  - data provider sets `og:url` to the feature-1 canonical where that one is output
  - post-processor (category page type only): appends `p=<n>` to `og:url` when the canonical keeps it (`p=1`, or any page with `canonical_pagination_enabled` on)

### 6. Product canonical override

- Why: editors set a custom canonical per product
- Entry: `Plugin/Framework/View/Page/Config/OverrideProductCanonicalUrl.php`, before `Magento\Framework\View\Page\Config::addRemotePageAsset`, global, sortOrder 1, plugin name `magesuiteCheckoutRegistrationExtensionConfig` (misleading copy-paste name)
- DB: product attribute `seo_canonical_url` (varchar, store scope, group "Search Engine Optimization"), created by legacy `Setup/UpgradeData.php` (< 1.0.1)
- Logic:
  - on `catalog_product_view`, replaces Magento's canonical asset with the attribute value when not empty; requires `catalog/seo/product_canonical_tag` enabled
- Gotchas:
  - `Form/Modifier/CreativeshopIcon.php` (adminhtml `di.xml`, product form modifier pool) only adds the MageSuite logo CSS class to the field

## Dead code

- `DataProviders/CategoryCanonicalUrl.php`: not registered in any `di.xml`; no caller found in `vendor/creativestyle`, `app/code` or other vendor code. Leftover of the first P2G-2884 approach, replaced by `PostProcessor/CategoryOgUrlPagination.php`

## Known inaccuracies

- `etc/module.xml` does not sequence `MageSuite_Opengraph` (used in `etc/di.xml` and by classes) nor `Magento_Eav`
- No `changelog.xml` in the package
- README says the setting is under "Creativeshop→SEO"; it is the MageSuite tab
- Commit `c29b799` (reverted) cites P2G-2769, a ticket about a minimum order value message
- `Setup/Patch/Data/MigrateConfigPaths.php` moved old `seo/configuration/*` paths to the current `seo/canonical/*` and `seo/category/*` paths; projects overriding the old paths in `config.xml`/`env.php` must move them too

## Tests

- `Test/Integration/Service/CanonicalUrlTest.php`: canonical for other pages on/off, homepage trailing slash with the option on/off, no canonical on the no-route page
- `Test/Integration/Controller/OverrideCanonicalUrlTest.php`: product canonical default vs `seo_canonical_url` override
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-seo-canonical/Test/` (run as in `mgs-cli`)
- Not covered: pagination canonical removal, prev/next links, `og:url` post-processor, store code removal
