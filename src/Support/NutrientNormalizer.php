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
     * Normalize a USDA `foodNutrients` array into consistent macro keys.
     *
     * @param  array<int, array<string, mixed>>  $foodNutrients
     * @param  array<string, list<string>>|null  $map
     * @return array<string, float|null>
     */
    public static function fromFoodNutrients(array $foodNutrients, ?array $map = null): array
    {
        $byNumber = [];

        foreach ($foodNutrients as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $number = $entry['nutrient']['number']
                ?? $entry['nutrientNumber']
                ?? $entry['number']
                ?? null;

            $amount = $entry['amount'] ?? $entry['value'] ?? null;

            if ($number === null || ! is_numeric($amount)) {
                continue;
            }

            $byNumber[(string) $number] = (float) $amount;
        }

        $normalized = [];

        foreach ($map ?? self::DEFAULT_MAP as $label => $numbers) {
            $normalized[$label] = null;

            foreach ($numbers as $number) {
                if (array_key_exists($number, $byNumber)) {
                    $normalized[$label] = $byNumber[$number];
                    break;
                }
            }
        }

        return $normalized;
    }
}
