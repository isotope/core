# Upgrading Isotope eCommerce

## Version 2.9 to 3.0

### Requirements and database migration

Isotope 3.0 requires PHP `^8.3`, Contao `^5.7.4` and Notification Center `^2.7`. Start with an up-to-date Isotope 2.9 installation on Contao 4.13. Remove `isotope/isotope_documents` from your Composer requirements if it is installed. Isotope 3.0 includes its own document system and conflicts with that package.

Back up the database and files, and run the upgrade on a copy of the shop first. After updating the Composer packages, run the database migrations through the Contao Manager or with `vendor/bin/contao-console contao:migrate`. Keep the backup until you have verified the storefront and existing orders.

### Storefront and Twig templates

- Supported front end modules are migrated to reusable content elements. The migration updates page layouts and replaces module content elements with content element aliases. Update direct references to old module IDs in custom code and insert tags.
- Rebuild PHP template overrides as Twig templates. Use the shipped templates in `contao/templates/content_element/` and `contao/templates/isotope/` as a reference. The module migration clears custom template selections for the converted elements. Reapply your overrides after conversion and review product type template settings.
- Product lists no longer supply the `first`, `last`, `even`, `odd` and `row_*` CSS classes or a column count setting. Use CSS structural selectors and control the layout in CSS.
- Replace ElevateZoom and Inline galleries with a supported gallery and reselect it wherever used. Gallery watermarking has been removed.
- Replace custom SQL list queries with the filter query setting (`iso_filterQuery`). For example, `type:1` matches products with product type ID 1. Product lists, product filters, cumulative filters and related products support this setting. The current article category scope, new-product marking and filtering, range filters and legacy advanced filter modules have been removed.
- The product variant list and generator, product groups and reports have been removed. The Google Analytics integration, Trusted Shops badge module, shipping calculator and cart address modules have also been removed.

### Shop configuration, checkout and existing orders

- Select a shop configuration on every website root that uses Isotope. Review the shipping and payment methods assigned to each configuration and remove dependencies on the global fallback configuration.
- Review shipping and payment availability rules. The migration converts supported legacy total, quantity, shop configuration and product type restrictions into rule builder conditions. The old shop-wide minimum subtotal and built-in VAT number validation have been removed.
- Replace DHL Business shipping and payment integrations that no longer ship with Isotope. Cash and PayPal are included. Review credentials and checkout behavior for each active method.
- Review the processing, paid and failed transaction status mappings on each payment method and the allowed transitions for order, transaction and delivery statuses. Status references use aliases in place of numeric IDs. Check migrated historical orders for their totals and statuses.
- Review existing order notifications in Notification Center 2. The migration changes `iso_order_status_change` notifications to `iso_order`. Review the separate `iso_order_update` notification type for status changes, check the available tokens and test both notification flows.
- Review document settings and port customized order document templates to Twig. Test the documents for both migrated and new orders.
- Review any storefronts that used the legacy price display or automatic currency conversion. Both configuration options have been removed.

### Attributes and optional features

- QuantitySurcharge, BasePrice, PageTree, Price, PriceTiers, ShippingPrice, Upload, Weight and FineUploader are no longer available as legacy attribute types. Review product types and data that use these attributes before upgrading.
- Downloads, FileTree and Media are available through the [Isotope File Attribute extension](https://extensions.terminal42.ch/p/isotope-file-attribute).
- Favorites are available through the [Isotope Favorites extension](https://extensions.terminal42.ch/p/isotope-favorites). The wishlist feature has been removed.

### Custom extensions

- Move hook registrations from `@IsotopeHook` to `#[AsIsotopeHook]` in the `Isotope\CoreBundle\DependencyInjection\Attribute` namespace. Review callbacks against the hooks and events available in 3.0.
- Port custom model types from the legacy type registration to the bundle's model type registries and service attributes, such as `#[AsPayment]`, `#[AsShipping]` and `#[AsGallery]`.
- Replace integrations that call the PostSale entry point with a controller or a Symfony webhook integration.
- Replace subclasses of the old abstract Isotope content element with Contao content element controllers and load any required assets in the new integration.
- Review code that reads the legacy Isotope configuration and globals. The bundle uses Symfony configuration and resolves shop-specific settings through `StoreContext`.
