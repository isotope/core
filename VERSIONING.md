# Semantic versioning

Isotope eCommerce follows [Semantic Versioning](https://semver.org/).

- Patch releases fix bugs while preserving API compatibility.
- Minor releases may add backwards-compatible features.
- Backwards-incompatible public API changes require a major release.

## API compatibility

Public and protected methods of Isotope PHP classes are part of the API unless marked `@internal`. Templates may change in minor and patch releases. Compare customized templates and CSS with the shipped versions when updating.

See the [changelog](CHANGELOG.md) for release changes and the [upgrade guide](UPGRADE.md) for steps that may require changes to a shop or extension.
