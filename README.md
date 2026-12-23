# FoodData Central for Laravel

A Laravel client for the [USDA FoodData Central API](https://fdc.nal.usda.gov/api-guide), the US government's public food and nutrition database. It searches foods, looks them up by ID or barcode, and turns USDA's several response formats into one consistent array.

It handles USDA food lookups in Sorrel, a household meal planning app, and works in any Laravel app.

I wrote the first version in 2023. Claude, Anthropic's coding agent, wrote most of the December 2026 update.

## Quick start

You need PHP 8.2 or newer and a Laravel app (10 to 13).

```bash
composer require zbowl/food-data-central-api:dev-main
```

There is no tagged release yet, so the command asks for `dev-main`. Laravel finds the package by itself. With no key set, it uses USDA's shared `DEMO_KEY`. That is enough for a quick try, but its hourly limit is low, and going over it returns a 429 error.

Try it in `php artisan tinker`:

```php
use zbowl\FoodDataCentralApi\Facades\FoodDataCentral;
use zbowl\FoodDataCentralApi\Support\FoodNormalizer;

$food = FoodNormalizer::normalizeFood(FoodDataCentral::getFood(171077));

$food['description']; // "Chicken, broiler or fryers, breast, skinless, boneless, meat only, raw"
$food['nutrients'];   // amounts per 100 g
// [
//     'calories' => 120.0,
//     'protein' => 22.5,
//     'fat' => 2.62,
//     'carbohydrates' => 0.0,
//     'fiber' => 0.0,
//     'sugar' => 0.0,
//     'sodium' => 45.0,
// ]
```

For real use, get a [free API key](https://fdc.nal.usda.gov/api-key-signup) and put it in `.env`:

```dotenv
FOOD_DATA_CENTRAL_API_KEY=your-api-key
```

## Why the normalizers exist

USDA describes the same nutrient in different ways depending on the endpoint and the kind of food. Protein can be number `203` or ID `1003`, nested under `nutrient` or flat on the entry, with its value in `amount` or `value`. Many Foundation foods have no plain calorie entry, only calculated ones.

- [`NutrientNormalizer`](src/Support/NutrientNormalizer.php) reads all of these. It returns 7 main nutrients, or 15 with `extendedFromFoodNutrients()`, which also accepts the calculated calorie entries. A nutrient USDA didn't report is `null`, never `0`, so "unknown" and "none" stay different.
- [`PortionNormalizer`](src/Support/PortionNormalizer.php) turns household measures such as "1 cup" into gram weights. A branded serving measured in millilitres is left out, because its weight isn't known.
- [`FoodNormalizer`](src/Support/FoodNormalizer.php) combines both with the name, brand, barcode, ingredients and category.

For Foundation foods, read calories from `$food['extended_nutrients']`. The shorter `$food['nutrients']` list only knows the plain calorie entry.

## Using the client

```php
// Search, optionally by data type
$results = FoodDataCentral::getFoodsSearch('chicken breast', dataType: ['Foundation', 'SR Legacy'], pageSize: 5);

// Look up a barcode
$results = FoodDataCentral::searchByGtinUpc('012345678901');

// Fetch several foods at once (USDA allows up to 20)
$foods = FoodDataCentral::postFoods([171077, 748967]);
```

These methods return USDA's response as a plain array. [Data types](docs/data-types.md) explains what `Foundation`, `SR Legacy` and the others mean.

You can also inject the client instead of using the facade:

```php
use zbowl\FoodDataCentralApi\Api\Client;

public function __construct(private readonly Client $fdc) {}
```

### Errors

An error response or a failed connection throws one exception type:

```php
use zbowl\FoodDataCentralApi\Exceptions\FoodDataCentralException;

try {
    $food = FoodDataCentral::getFood($id);
} catch (FoodDataCentralException $e) {
    $e->statusCode;   // 404, 429 and so on, or 0 if there was no response
    $e->responseBody; // what USDA sent back, or null
}
```

The API key is sent in a header, not in the URL, so it doesn't end up in logged addresses.

## Settings

| `.env` name | Default | What it does |
|---|---|---|
| `FOOD_DATA_CENTRAL_API_KEY` | `USDA_API_KEY`, then `DEMO_KEY` | Your API key |
| `FOOD_DATA_CENTRAL_API_TIMEOUT` | `10` | Seconds to wait for a response |
| `FOOD_DATA_CENTRAL_API_RETRY_TIMES` | not set | How many times to try in total |
| `FOOD_DATA_CENTRAL_API_RETRY_DELAY` | not set | Milliseconds between tries |
| `FOOD_DATA_CENTRAL_API_URI` | `https://api.nal.usda.gov/fdc` | API address |
| `FOOD_DATA_CENTRAL_API_VERSION` | `v1` | API version |

Retries are off unless both retry settings are set. To change the config file itself, run `php artisan vendor:publish --tag=food-data-central-config`.

## Limits

- Responses aren't cached. With USDA's limit of 1,000 requests an hour, cache what you look up often.
- The `/foods/list` endpoint isn't covered.
- Older `SR Legacy` foods often have `undetermined` as the portion unit. The useful word, such as `piece`, is in `modifier`.
- The classes in [`src/Models`](src/Models) are optional typed wrappers from the first version. The client doesn't use them, and `SearchResult` and `AbridgedFoodItem` keep only the first item of a list. Use the arrays and normalizers instead.

## Tests

```bash
composer install
composer test
```

The tests use fake HTTP responses, so they need no API key or network.

## License and data

The code is MIT licensed. See [LICENSE.md](LICENSE.md). USDA publishes FoodData Central data under CC0 (public domain) and asks that you name FoodData Central as the source.

This project isn't affiliated with USDA.
