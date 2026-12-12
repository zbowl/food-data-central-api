<?php

namespace zbowl\FoodDataCentralApi\Models;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use zbowl\FoodDataCentralApi\Support\Model;

class SearchResultFood extends Model
{
    protected $casts = [
        'fdcId'       => 'integer',
        'description' => 'string',
        'lowercaseDescription' => 'string',
        'dataType'    => 'string',
        'gtinUpc' => 'string',
        'publishedDate' => Carbon::class,
        'brandOwner' => 'string',
        'brandName' => 'string',
        'ingredients' => 'string',
        'marketCountry' => 'string',
        'foodCategory' => 'string',
        'modifiedDate' => Carbon::class,
        'dataSource' => 'string',
        'packageWeight' => 'string',
        'servingSizeUnit' => 'string',
        'servingSize' => 'float',
        'householdServingFullText' => 'string',
        'shortDescription' => 'string',
        'tradeChannels' => 'array',
        'allHighlightFields' => 'string',
        'score' => 'float',
        'foodCode' => 'string',
        'foodNutrients' => AbridgedFoodNutrient::class
    ];

    public function setFoodNutrientsAttribute(mixed $attributes): mixed
    {
        if ($attributes === null || $attributes instanceof AbridgedFoodNutrient || ! is_array($attributes)) {
            return $attributes;
        }

        if ($attributes === []) {
            return [];
        }

        if (! Arr::isAssoc($attributes)) {
            return array_values(array_map(
                static fn (mixed $item) => $item instanceof AbridgedFoodNutrient ? $item : new AbridgedFoodNutrient((array) $item),
                $attributes,
            ));
        }

        return new AbridgedFoodNutrient($attributes);
    }

}
