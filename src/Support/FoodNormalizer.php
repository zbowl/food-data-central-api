<?php

namespace zbowl\FoodDataCentralApi\Support;

class FoodNormalizer
{
    /**
     * Normalize a USDA FoodData Central food payload into Sorrel's canonical food structure.
     *
     * @param  array<string, mixed>  $food
     * @return array{
     *     fdc_id: int,
     *     description: string,
     *     data_type: ?string,
     *     brand_owner: ?string,
     *     brand_name: ?string,
     *     gtin_upc: ?string,
     *     ingredients_text: ?string,
     *     category: ?string,
     *     nutrients: array<string, float|null>,
     *     extended_nutrients: array<string, float|null>,
     *     portions: list<array<string, mixed>>,
     *     serving: array<string, mixed>
     * }
     */
    public static function normalizeFood(array $food): array
    {
        $foodNutrients = is_array($food['foodNutrients'] ?? null) ? $food['foodNutrients'] : [];

        return [
            'fdc_id' => isset($food['fdcId']) && is_numeric($food['fdcId']) ? (int) $food['fdcId'] : 0,
            'description' => trim((string) ($food['description'] ?? '')),
            'data_type' => self::nullableString($food['dataType'] ?? null),
            'brand_owner' => self::nullableString($food['brandOwner'] ?? null),
            'brand_name' => self::nullableString($food['brandName'] ?? null),
            'gtin_upc' => self::nullableString($food['gtinUpc'] ?? null),
            'ingredients_text' => self::nullableString($food['ingredients'] ?? null),
            'category' => self::resolveCategory($food),
            'nutrients' => NutrientNormalizer::fromFoodNutrients($foodNutrients),
            'extended_nutrients' => NutrientNormalizer::extendedFromFoodNutrients($foodNutrients),
            'portions' => PortionNormalizer::extractPortions($food),
            'serving' => PortionNormalizer::extractServingInfo($food),
        ];
    }

    /**
     * @param  array<string, mixed>  $food
     */
    private static function resolveCategory(array $food): ?string
    {
        $brandedCategory = self::nullableString($food['brandedFoodCategory'] ?? null);
        if ($brandedCategory !== null) {
            return $brandedCategory;
        }

        $foodCategory = $food['foodCategory'] ?? null;
        if (is_string($foodCategory)) {
            return self::nullableString($foodCategory);
        }

        if (is_array($foodCategory)) {
            $categoryDescription = self::nullableString($foodCategory['description'] ?? null);
            if ($categoryDescription !== null) {
                return $categoryDescription;
            }
        }

        $wweiaCategory = $food['wweiaFoodCategory'] ?? null;
        if (is_array($wweiaCategory)) {
            return self::nullableString($wweiaCategory['wweiaFoodCategoryDescription'] ?? null);
        }

        return null;
    }

    private static function nullableString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
