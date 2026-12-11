# FoodData Central API Wrapper (`zbowl/food-data-central-api`)

A standalone, reusable Laravel package wrapping the [USDA FoodData Central API](https://fdc.nal.usda.gov/api-guide.html), including a stateless HTTP client, Laravel auto-discovery, typed exceptions, and a USDA nutrient normalizer.

## Why a Separate Package?

Keep external API clients (authentication headers, retries, endpoint paths, response normalization, and USDA nutrient number mappings) in a dedicated Composer package so any Laravel app (recipe managers, fitness trackers, meal planners) can pull it in without duplicating HTTP plumbing.

## Installation

### Local Path Repository (Monorepo / Local Development)

Add the path repository to your application's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../../../packages/food-data-central-api",
            "options": {
                "symlink": true
            }
        }
    ],
    "require": {
        "zbowl/food-data-central-api": "@dev"
    }
}
```

Then run `composer update zbowl/food-data-central-api`.

## Configuration

Publish the optional config file:

```bash
php artisan vendor:publish --tag=food-data-central-config
```

Supported `.env` variables:

```dotenv
FOOD_DATA_CENTRAL_API_URI=https://api.nal.usda.gov/fdc
FOOD_DATA_CENTRAL_API_VERSION=v1
FOOD_DATA_CENTRAL_API_KEY=your-api-key
FOOD_DATA_CENTRAL_API_TIMEOUT=10
FOOD_DATA_CENTRAL_API_RETRY_TIMES=
FOOD_DATA_CENTRAL_API_RETRY_DELAY=
```

If `FOOD_DATA_CENTRAL_API_KEY` is not set, it falls back to `USDA_API_KEY` and then `DEMO_KEY`.

## Usage

```php
use zbowl\FoodDataCentralApi\Api\Client;
use zbowl\FoodDataCentralApi\Facades\FoodDataCentral;
use zbowl\FoodDataCentralApi\Support\NutrientNormalizer;

// Via Facade
$results = FoodDataCentral::getFoodsSearch('chicken breast', pageSize: 5);
$food = FoodDataCentral::getFood(171077);
$macros = NutrientNormalizer::fromFoodNutrients($food['foodNutrients'] ?? []);

// Or via Dependency Injection
public function __construct(private readonly Client $fdc) {}
```

## Running Package Tests

```bash
composer install
composer test
```
