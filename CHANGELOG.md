# Changelog

Isotope eCommerce follows [semantic versioning](VERSIONING.md). See the [upgrade guide](UPGRADE.md) when moving from Isotope 2.9 to 3.0.


## 3.0.2 (2026-12-17)

### Storefront and checkout

- Cumulative filters add the `equal` CSS class to multiple-choice options that leave the product selection unchanged when counts are enabled.
- Fixed product offers in JSON-LD and fixed rendering structured data for products without images (#2633, #2642).
- Order details format dates using Contao translations and hide the delivery status for orders that do not require shipping (#2611, #2620).
- Invalid category scope errors identify the content element that caused them.

### Catalog and order management

- Fixed the category filter preview, dynamic product subpalettes and backend permissions for advanced product prices (#2635, #2636, #2640).
- Fixed the backend variant list when no variants exist and prevented extra rows in the product type variant wizard (#2632).
- The backend order list searches by order number by default, and the order information view links to related records (#2619, #2631).
- Restored the `collection_*` order notification tokens in Notification Center.

### Migration from Isotope 2

- Fixed the migration of checkout condition steps (#2627).
- Fixed order status migration for long names and strict SQL mode (#2615).


## 3.0.1 (2026-12-09)

### Storefront and checkout

- The cart shows an error when a product quantity falls below its configured minimum.
- Checkout prefills the billing form with the default billing address and saves the address to the cart only after the form is submitted (#2609).

### Catalog and order management

- Prevented deletion of product types that are still used by products.
- Fixed the default date added when creating products (#2613).
- Fixed the display of inherited values and grouped option labels in the backend variant list (#2630).
- Restored the order status notification tokens for tracking numbers, tracking URLs and notes.

### Migration from Isotope 2

- Preserved the configured tax rounding when migrating historical orders (#2612).
- Enabled search on migrated product filters that had search fields configured (#2626).

### Translations

- Updated French, Italian and Spanish translations and removed obsolete translation entries.
- Fixed translated labels in the backend product filters and shipping settings, and translated tooltips in the media manager.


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
