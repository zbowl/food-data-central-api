<?php

namespace zbowl\FoodDataCentralApi\Support;

class NutrientNormalizer
{
    /**
     * Standard USDA nutrient number mappings.
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_MAP = [
        'calories' => ['208', '1008'],
        'protein' => ['203', '1003'],
        'fat' => ['204', '1004'],
        'carbohydrates' => ['205', '1005'],
        'fiber' => ['291', '1079'],
        'sugar' => ['269', '2000'],
        'sodium' => ['307', '1093'],
    ];

    /**
     * Extended USDA nutrient number & ID mappings covering fats, minerals, and Atwater calories.
     *
     * @var array<string, list<string>>
     */
    public const EXTENDED_MAP = [
        'calories' => ['208', '957', '958', '1008', '2047', '2048'],
        'protein' => ['203', '1003'],
        'fat' => ['204', '1004'],
        'carbohydrates' => ['205', '1005'],
        'fiber' => ['291', '1079'],
        'sugar' => ['269', '269.3', '2000'],
        'sodium' => ['307', '1093'],
        'saturated_fat' => ['606', '1258'],
        'monounsaturated_fat' => ['645', '1292'],
        'polyunsaturated_fat' => ['646', '1293'],
        'cholesterol' => ['601', '1253'],
        'calcium' => ['301', '1087'],
        'iron' => ['303', '1089'],
        'potassium' => ['306', '1092'],
        'vitamin_c' => ['401', '1162'],
    ];

    /**
     * Normalize a USDA `foodNutrients` array into the extended 15-nutrient map.
     *
     * @param  array<int, array<string, mixed>>  $foodNutrients
     * @return array<string, float|null>
     */
    public static function extendedFromFoodNutrients(array $foodNutrients): array
    {
        return self::fromFoodNutrients($foodNutrients, self::EXTENDED_MAP);
    }

    /**
     * Normalize a USDA `foodNutrients` array into consistent nutrient keys.
     *
     * @param  array<int, array<string, mixed>>  $foodNutrients
     * @param  array<string, list<string>>|null  $map
     * @return array<string, float|null>
     */
    public static function fromFoodNutrients(array $foodNutrients, ?array $map = null): array
    {
        $byNumber = [];
        $byId = [];

        foreach ($foodNutrients as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $nutrient = is_array($entry['nutrient'] ?? null) ? $entry['nutrient'] : [];

            $number = $nutrient['number']
                ?? $entry['nutrientNumber']
                ?? $entry['number']
                ?? null;

            $id = $nutrient['id']
                ?? $entry['nutrientId']
                ?? null;

            $amount = $entry['amount'] ?? $entry['value'] ?? null;

            if (! is_numeric($amount)) {
                continue;
            }

            $floatAmount = (float) $amount;

            if ($number !== null && $number !== '') {
                $byNumber[(string) $number] = $floatAmount;
            }

            if ($id !== null && $id !== '') {
                $byId[(string) $id] = $floatAmount;
            }
        }

        $normalized = [];

        foreach ($map ?? self::DEFAULT_MAP as $label => $numbers) {
            $normalized[$label] = null;

            foreach ($numbers as $number) {
                $key = (string) $number;
                if (array_key_exists($key, $byNumber)) {
                    $normalized[$label] = $byNumber[$key];
                    break;
                }
            }

            if ($normalized[$label] === null) {
                foreach ($numbers as $number) {
                    $key = (string) $number;
                    if (array_key_exists($key, $byId)) {
                        $normalized[$label] = $byId[$key];
                        break;
                    }
                }
            }
        }

        return $normalized;
    }
}
