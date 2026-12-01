# Changelog

Isotope eCommerce follows [semantic versioning](VERSIONING.md). See the [upgrade guide](UPGRADE.md) when moving from Isotope 2.9 to 3.0.

## 3.0.0 (2026-12-01)

### Storefront and catalog

- Isotope now ships as a Contao bundle and requires PHP 8.3 or later and Contao 5.7.4 or later within their respective major versions.
- Storefront modules have been rebuilt as content elements, and storefront and document templates use Twig.
- Product lists and related products support filter queries. The cumulative filter offers available choices based on the current product selection.
- Product reader pages render structured product data. The sitemap includes published products and their eligible variants.
- Product pricing uses a dedicated calculator with events for price definitions and calculated prices. The storefront can render list prices, price ranges and option charges.

### Checkout and order management

- Each website root selects a shop configuration. Available shipping and payment methods can be configured per shop configuration.
- The rule builder supports reusable conditions for checkout, including cart totals, quantities, product types, weight and member restrictions.
- Orders, payment transactions and deliveries have separate status workflows. Orders that require no payment complete without a payment transaction.
- Order notifications use Notification Center 2, and order documents support Twig template variants.
- PayPal checkout passes unit prices and cart discounts. Weight-based shipping excludes exempt products and handles unit conversions at weight limits.

### Fixes since 3.0.0-RC1

- Fixed migrated order prices, payment and delivery states, and invalid product category sorting data.
- Fixed related-product pagination, cumulative filter counts, empty category handling and sitemap publishing checks.
- Fixed cart merging, recalculation after quantity updates, and handling of zero values in weight, address and variant data.
- Fixed tax aggregation, missing price tiers, option charges and preservation of base prices when storing calculated prices.
- Prevented unpublished products already in a cart from being purchased and prevented deletion of shipping methods used by orders.

[Changes since 3.0.0-RC1](https://github.com/isotope/core/compare/3.0.0-RC1...3.0.0)
