# Contributing to Isotope eCommerce

Use the [issue tracker](https://github.com/isotope/core/issues) to report bugs and discuss features. For a bug report, include the Isotope, Contao and PHP versions, the relevant shop configuration and the steps to reproduce the problem. Redact credentials and customer data. For vulnerabilities, follow the [private reporting instructions](SECURITY.md).

For a pull request, explain the behavior change and how you verified it. Target the branch for the affected release and use `main` for new development. If the change requires action from shop administrators or extension developers, include an entry in the [upgrade guide](UPGRADE.md).

From the repository root, install the development dependencies with `composer install` and run the unit tests with `composer run unit-tests`. Changes to storefront or checkout behavior can also be checked by installing the branch in a Contao application.

See [GitHub's contributor list](https://github.com/isotope/core/graphs/contributors) for contributors to the repository.
