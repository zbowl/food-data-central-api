# Changelog

Notable changes to `zbowl/food-data-central-api`. There is no tagged release yet, so everything here is on `main`.

## Unreleased

### Added
- `NutrientNormalizer`, `PortionNormalizer` and `FoodNormalizer`
- `searchByGtinUpc()` for barcode searches
- Tests for the client, normalizers and models
- Guide to the USDA data types in `docs/data-types.md`

### Changed
- Works with Laravel 10 to 13 and PHP 8.2 or newer
- The client builds a new request for every call, so nothing carries over from one call to the next
- API errors and connection failures throw `FoodDataCentralException`

### Fixed
- Models no longer trigger PHP deprecation notices when loaded

## 2023-01-23

- First version
