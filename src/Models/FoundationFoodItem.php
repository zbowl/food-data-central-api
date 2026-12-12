<?php

namespace zbowl\FoodDataCentralApi\Models;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use zbowl\FoodDataCentralApi\Support\Model;

class FoundationFoodItem extends Model
{

    protected $casts = [
        'fdcId'                     => 'integer',
        'dataType'                  => 'string',
        'description'               => 'string',
        'foodClass'                 => 'string',
        'footNote'                  => 'string',
        'isHistoricalReference'     => 'boolean',
        'ndbNumber'                 => 'string',
        'publicationDate'           => Carbon::class,
        'scientificName'            => 'string',
        'foodCategory'              => FoodCategory::class,
        'foodComponents'            => FoodComponent::class,
        'foodNutrients'             => FoodNutrient::class,
        'foodPortions'              => FoodPortion::class,
        'inputFoods'                => InputFoodFoundation::class,
        'nutrientConversionFactors' => NutrientConversionFactors::class,
    ];

    public function setFoodComponentsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, FoodComponent::class);
    }

    public function setFoodNutrientsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, FoodNutrient::class);
    }

    public function setFoodPortionsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, FoodPortion::class);
    }

    public function setInputFoodsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, InputFoodFoundation::class);
    }

    public function setNutrientConversionFactorsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, NutrientConversionFactors::class);
    }

    private function hydrateModelList(mixed $attributes, string $modelClass): mixed
    {
        if ($attributes === null || $attributes instanceof $modelClass || ! is_array($attributes)) {
            return $attributes;
        }

        if ($attributes === []) {
            return [];
        }

        if (! Arr::isAssoc($attributes)) {
            return array_values(array_map(
                static fn (mixed $item) => $item instanceof $modelClass ? $item : new $modelClass((array) $item),
                $attributes,
            ));
        }

        return new $modelClass($attributes);
    }

}
