<?php

namespace zbowl\FoodDataCentralApi\Models;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use zbowl\FoodDataCentralApi\Support\Model;

class Food extends Model
{

    protected $casts = [
        'discontinuedDate'         => 'string',
        'foodComponents'           => 'array',
        'foodAttributes'           => 'array',
        'foodPortions'             => 'array',
        'fdcId'                    => 'integer',
        'description'              => 'string',
        'publicationDate'          => Carbon::class,
        'foodNutrients'            => FoodNutrient::class,
        'dataType'                 => 'string',
        'foodClass'                => 'string',
        'modifiedDate'             => Carbon::class,
        'availableDate'            => Carbon::class,
        'brandOwner'               => 'string',
        'dataSource'               => 'string',
        'brandedFoodCategory'      => 'string',
        'gtinUpc'                  => 'string',
        'householdServingFullText' => 'string',
        'ingredients'              => 'string',
        'marketCountry'            => 'string',
        'servingSize'              => 'float',
        'servingSizeUnit'          => 'string',
        'foodUpdateLog'            => FoodUpdateLog::class,
        'labelNutrients'           => LabelNutrient::class,

    ];



    public function setFoodNutrientsAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, FoodNutrient::class);
    }

    public function setFoodUpdateLogAttribute(mixed $attributes): mixed
    {
        return $this->hydrateModelList($attributes, FoodUpdateLog::class);
    }

    public function setLabelNutrientsAttribute(mixed $attributes): ?LabelNutrient
    {
        if ($attributes === null || $attributes instanceof LabelNutrient) {
            return $attributes;
        }

        if (! is_array($attributes)) {
            return null;
        }

        $newAttributes = [];
        foreach ($attributes as $key => $valueArray) {
            if (is_array($valueArray)) {
                if (array_key_exists('value', $valueArray)) {
                    $newAttributes[$key] = $valueArray['value'];
                } elseif ($valueArray !== []) {
                    $newAttributes[$key] = reset($valueArray);
                }
            } else {
                $newAttributes[$key] = $valueArray;
            }
        }

        return new LabelNutrient($newAttributes);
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
