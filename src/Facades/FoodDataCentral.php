<?php

namespace zbowl\FoodDataCentralApi\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array<string, mixed> getFood(int|string $fdcId, ?string $format = null, array $nutrients = [])
 * @method static array<int, array<string, mixed>> getFoods(array $fdcIdList = [], ?string $format = null, array $nutrients = [])
 * @method static array<int, array<string, mixed>> postFoods(array $fdcIdList = [], ?string $format = null, array $nutrients = [])
 * @method static array<string, mixed> getFoodsSearch(string $searchTerm, string|array|null $dataType = null, int $pageSize = 25, int $pageNumber = 1, ?string $sortBy = null, ?string $sortOrder = null, ?string $brandOwner = null)
 * @method static array<string, mixed> searchByGtinUpc(string $upc, int $pageSize = 5)
 * @method static array<string, mixed> postFoodsSearch(string $searchTerm, string|array|null $dataType = null, ?string $brandOwner = null, int $pageSize = 25, int $pageNumber = 1, ?string $sortBy = null, ?string $sortOrder = null)
 * @method static array<string, mixed>|string getDocumentation(string $specification = 'json')
 *
 * @see \zbowl\FoodDataCentralApi\Api\Client
 */
class FoodDataCentral extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'food-data-central';
    }
}
