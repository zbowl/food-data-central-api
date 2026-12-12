<?php

namespace zbowl\FoodDataCentralApi\Support;

class PortionNormalizer
{
    /**
     * Canonical label nutrient key mappings from USDA `labelNutrients` keys.
     *
     * @var array<string, list<string>>
     */
    private const LABEL_NUTRIENT_KEYS = [
        'calories' => ['calories'],
        'fat' => ['fat'],
        'saturated_fat' => ['saturatedFat', 'saturated_fat'],
        'cholesterol' => ['cholesterol'],
        'sodium' => ['sodium'],
        'carbohydrates' => ['carbohydrates', 'carbohydrate'],
        'fiber' => ['fiber'],
        'sugar' => ['sugars', 'sugar'],
        'protein' => ['protein'],
        'calcium' => ['calcium'],
        'iron' => ['iron'],
        'potassium' => ['potassium'],
    ];

    /**
     * Extract normalized portions from USDA `foodPortions` and Branded serving metadata.
     *
     * @param  array<string, mixed>  $food
     * @return list<array{
     *     amount: float,
     *     unit: string,
     *     abbreviation: ?string,
     *     modifier: ?string,
     *     description: string,
     *     gram_weight: float,
     *     gram_weight_per_unit: float,
     *     sequence: int,
     *     source: string
     * }>
     */
    public static function extractPortions(array $food): array
    {
        $portions = [];
        $rawPortions = is_array($food['foodPortions'] ?? null) ? $food['foodPortions'] : [];

        foreach (array_values($rawPortions) as $index => $portion) {
            if (! is_array($portion)) {
                continue;
            }

            $rawGramWeight = $portion['gramWeight'] ?? null;
            if (! is_numeric($rawGramWeight) || (float) $rawGramWeight <= 0) {
                continue;
            }

            $gramWeight = (float) $rawGramWeight;
            $rawAmount = $portion['amount'] ?? null;
            $amount = (is_numeric($rawAmount) && (float) $rawAmount > 0) ? (float) $rawAmount : 1.0;

            $measureUnit = is_array($portion['measureUnit'] ?? null) ? $portion['measureUnit'] : [];
            $unit = self::nullableString($measureUnit['name'] ?? null) ?? 'serving';
            $abbreviation = self::nullableString($measureUnit['abbreviation'] ?? null);
            $modifier = self::nullableString($portion['modifier'] ?? null);

            $description = self::nullableString($portion['portionDescription'] ?? null);
            if ($description === null) {
                $formattedAmount = rtrim(rtrim(number_format($amount, 4, '.', ''), '0'), '.');
                $description = trim($formattedAmount.' '.$unit);
                if ($modifier !== null) {
                    $description .= ', '.$modifier;
                }
            }

            $sequence = isset($portion['sequenceNumber']) && is_numeric($portion['sequenceNumber'])
                ? (int) $portion['sequenceNumber']
                : ($index + 1);

            $portions[] = [
                'amount' => $amount,
                'unit' => $unit,
                'abbreviation' => $abbreviation,
                'modifier' => $modifier,
                'description' => $description,
                'gram_weight' => $gramWeight,
                'gram_weight_per_unit' => round($gramWeight / max($amount, 0.0001), 4),
                'sequence' => $sequence,
                'source' => 'usda_portion',
            ];
        }

        usort($portions, static fn (array $a, array $b): int => $a['sequence'] <=> $b['sequence']);

        $servingSize = isset($food['servingSize']) && is_numeric($food['servingSize'])
            ? (float) $food['servingSize']
            : null;
        $servingSizeUnit = self::nullableString($food['servingSizeUnit'] ?? null);
        $householdText = self::nullableString($food['householdServingFullText'] ?? null);

        if (
            $servingSize !== null
            && $servingSize > 0
            && $servingSizeUnit !== null
            && $householdText !== null
            && in_array(strtolower($servingSizeUnit), ['g', 'grm'], true)
        ) {
            $portions[] = [
                'amount' => 1.0,
                'unit' => 'serving',
                'abbreviation' => null,
                'modifier' => null,
                'description' => $householdText,
                'gram_weight' => $servingSize,
                'gram_weight_per_unit' => round($servingSize, 4),
                'sequence' => count($portions) + 1,
                'source' => 'branded_serving',
            ];
        }

        return array_values($portions);
    }

    /**
     * Extract Branded serving metadata and canonical snake_case `label_nutrients`.
     *
     * @param  array<string, mixed>  $food
     * @return array{
     *     serving_size: ?float,
     *     serving_size_unit: ?string,
     *     household_serving_text: ?string,
     *     package_weight: ?string,
     *     label_nutrients: array<string, float|null>
     * }
     */
    public static function extractServingInfo(array $food): array
    {
        $rawLabel = is_array($food['labelNutrients'] ?? null) ? $food['labelNutrients'] : [];
        $labelNutrients = [];

        foreach (self::LABEL_NUTRIENT_KEYS as $canonicalKey => $sourceKeys) {
            $labelNutrients[$canonicalKey] = null;

            foreach ($sourceKeys as $sourceKey) {
                if (! array_key_exists($sourceKey, $rawLabel)) {
                    continue;
                }

                $entry = $rawLabel[$sourceKey];
                $value = is_array($entry) ? ($entry['value'] ?? null) : $entry;

                if (is_numeric($value)) {
                    $labelNutrients[$canonicalKey] = (float) $value;
                    break;
                }
            }
        }

        return [
            'serving_size' => isset($food['servingSize']) && is_numeric($food['servingSize'])
                ? (float) $food['servingSize']
                : null,
            'serving_size_unit' => self::nullableString($food['servingSizeUnit'] ?? null),
            'household_serving_text' => self::nullableString($food['householdServingFullText'] ?? null),
            'package_weight' => self::nullableString($food['packageWeight'] ?? null),
            'label_nutrients' => $labelNutrients,
        ];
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
