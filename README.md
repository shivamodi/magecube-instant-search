# Magecube Instant Search

Open-source OpenSearch instant search for Hyvä on Magento 2. Shoppers get autocomplete as they type, typo-tolerant results, and merchandising rules for synonyms, redirects, and pinned SKUs.

The live demo is [https://dev.magecube.in](https://dev.magecube.in). Source: [https://github.com/shivamodi/magecube-instant-search](https://github.com/shivamodi/magecube-instant-search).

## What it does

- Hyvä header autocomplete with products, categories, and brands.
- Typo tolerance for catalog search. A query such as `shrit` can resolve to `shirt`.
- Merchandising rules in Admin under **Catalog → Search Merchandising**: synonyms, redirect URLs, and pinned SKUs.
- Search stays on the Magento OpenSearch engine. The browser talks to Magento, not to OpenSearch.

Shop by Brand is a separate module: `magecube/module-shop-by-brand`. When it is enabled, matching brands in autocomplete link to `/brands/{slug}`.

## Requirements

- Magento Open Source 2.4.7 or later (developed on 2.4.9)
- PHP 8.2 or later
- OpenSearch as the Magento catalog search engine (developed on OpenSearch 3)
- Hyvä Default Theme, for the storefront search templates in this package

## Quick start

See [docs/INSTALL.md](docs/INSTALL.md).

```bash
php bin/magento module:enable Magecube_InstantSearch
php bin/magento setup:upgrade
php bin/magento cache:flush
```

## License

This package is dual-licensed under [OSL-3.0](LICENSE.txt) and [AFL-3.0](LICENSE_AFL.txt). See [NOTICE](NOTICE).
