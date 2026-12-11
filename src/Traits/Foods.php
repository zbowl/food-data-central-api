<?php

namespace zbowl\FoodDataCentralApi\Traits;

trait Foods
{
    /**
     * Fetch a single food item by its FoodData Central ID.
     *
     * @param  list<int|string>  $nutrients
     * @return array<string, mixed>
     */
    public function getFood(int|string $fdcId, ?string $format = null, array $nutrients = []): array
    {
        $query = array_filter([
            'format' => $format,
            'nutrients' => $nutrients !== [] ? implode(',', $nutrients) : null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return $this->getJson("food/{$fdcId}", $query);
    }

    /**
     * Fetch multiple food items by FoodData Central IDs (max 20 per USDA API request) via GET.
     *
     * @param  list<int|string>  $fdcIdList
     * @param  list<int|string>  $nutrients
     * @return array<int, array<string, mixed>>
     */
    public function getFoods(array $fdcIdList = [], ?string $format = null, array $nutrients = []): array
    {
        $query = array_filter([
            'fdcIds' => $fdcIdList !== [] ? implode(',', $fdcIdList) : null,
            'format' => $format,
            'nutrients' => $nutrients !== [] ? implode(',', $nutrients) : null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return $this->getJson('foods', $query);
    }

    /**
     * Fetch multiple food items by FoodData Central IDs via POST.
     *
     * @param  list<int|string>  $fdcIdList
     * @param  list<int|string>  $nutrients
     * @return array<int, array<string, mixed>>
     */
    public function postFoods(array $fdcIdList = [], ?string $format = null, array $nutrients = []): array
    {
        $payload = array_filter([
            'fdcIds' => array_values($fdcIdList),
            'format' => $format,
            'nutrients' => $nutrients !== [] ? array_values($nutrients) : null,
        ], fn (mixed $value): bool => $value !== null);

        return $this->postJson('foods', $payload);
    }
}
