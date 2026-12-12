<?php

namespace zbowl\FoodDataCentralApi\Models;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use zbowl\FoodDataCentralApi\Support\Model;

class SurveyFoodItem extends Model
{

    protected $casts = [
        'fdcId'           => 'integer',
        'dataType'        => 'string',
        'description'     => 'string',
        'endDate'         => Carbon::class,
        'foodClass'       => 'string',
        'publicationDate' => Carbon::class,
        'startDate'       => Carbon::class,
        'foodAttributes'  => FoodAttribute::class,
        'foodPortions'    => FoodPortion::class,
        'inputFoods'      => InputFoodSurvey::class,
        'wweiaFoodCategory'   => WweiaFoodCategory::class,
    ];

    public function setFoodNutrientsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, FoodNutrient::class);
    }

    public function setFoodAttributesAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, FoodAttribute::class);
    }

    public function setFoodPortionsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, FoodPortion::class);
    }

    public function setInputFoodsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, InputFoodSurvey::class);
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
