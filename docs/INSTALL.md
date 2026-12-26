# Installation

Install Hyvä Default Theme first. Instant Search replaces the Hyvä header search form with an autocomplete dropdown.

Magento must already use OpenSearch for catalog search. Confirm **Stores → Configuration → Catalog → Catalog Search → Search Engine** is OpenSearch, and that the catalog search index is valid.

Clone the repository, or unpack the release zip, then copy the module into Magento.

```bash
git clone https://github.com/shivamodi/magecube-instant-search.git
```

## 1. Copy the files

```bash
MAGENTO_ROOT=/var/www/html
PACKAGE=/path/to/magecube-instant-search

mkdir -p "$MAGENTO_ROOT/app/code/Magecube"
cp -a "$PACKAGE/src/app/code/Magecube/InstantSearch" \
  "$MAGENTO_ROOT/app/code/Magecube/InstantSearch"
```

## 2. Composer path install (optional)

```bash
cd /var/www/html
composer config repositories.magecube-instant-search path /path/to/magecube-instant-search/src/app/code/Magecube/InstantSearch
composer require magecube/module-instant-search:@dev
```

If Composer only drops the package into `vendor/`, use the copy method above.

## 3. Enable the module

```bash
cd /var/www/html
php bin/magento module:enable Magecube_InstantSearch
php bin/magento setup:upgrade
php bin/magento indexer:reindex catalogsearch_fulltext
php bin/magento cache:flush
```

`setup:upgrade` creates the `magecube_search_rule` table and inserts sample merchandising rules when the table is empty.

In production mode, also compile and deploy static content:

```bash
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
php bin/magento cache:flush
```

## 4. Confirm the storefront

1. Open the storefront and click the search icon.
2. Type `shirt`. Autocomplete should list products, with images and prices.
3. Type `shrit`. The dropdown should offer **Did you mean shirt?** and show matching products.
4. Submit `shrit`. The results page should list shirt and tee products.
5. Search `yoga`. Sprite Yoga Companion Kit should appear first if the sample rules are installed.
6. Search `magecube`. The sample rule redirects to `/brands/magecube` when Shop by Brand is installed. Change or disable that rule if the brand page is not on the store.
7. In Admin, open **Catalog → Search Merchandising** and edit a rule.

## 5. Merchandising rules

Each rule has:

- **Search query**: the term shoppers type, stored in lowercase.
- **Synonyms**: comma-separated terms that should match the same rule, for example `tee, t-shirt`.
- **Redirect URL**: optional. An exact match sends the shopper to this URL.
- **Pinned SKUs**: comma-separated SKUs shown first in autocomplete and boosted on the results page.

## 6. Optional: Shop by Brand

Install `magecube/module-shop-by-brand` if you want brand landing pages in autocomplete. Without it, Instant Search still returns products and categories.

## 7. Rebuild theme CSS (optional)

The module ships its own `instant-search.css`. If the store rebuilds Hyvä Tailwind CSS, add the module templates to the theme content paths:

```json
{
  "src": "app/code/Magecube/InstantSearch"
}
```

Then rebuild the theme CSS.
