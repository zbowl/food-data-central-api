<?php

namespace zbowl\FoodDataCentralApi\Tests;

use zbowl\FoodDataCentralApi\Support\PortionNormalizer;

class PortionNormalizerTest extends TestCase
{
    public function test_extracts_usda_portions_sorted_by_sequence_and_skips_invalid_weights(): void
    {
        $food = [
            'fdcId' => 171077,
            'foodPortions' => [
                [
                    'amount' => 2,
                    'gramWeight' => 280.0,
                    'modifier' => 'chopped',
                    'sequenceNumber' => 2,
                    'measureUnit' => ['id' => 1000, 'name' => 'cup', 'abbreviation' => 'c'],
                ],
                [
                    'amount' => 1,
                    'gramWeight' => 0,
                    'portionDescription' => 'invalid zero weight',
                    'sequenceNumber' => 3,
                ],
                [
                    'gramWeight' => 172.0,
                    'portionDescription' => '1 breast, bone and skin removed',
                    'sequenceNumber' => 1,
                    'measureUnit' => ['id' => 9999, 'name' => 'undetermined', 'abbreviation' => 'undetermined'],
                ],
            ],
        ];

        $portions = PortionNormalizer::extractPortions($food);

        $this->assertCount(2, $portions);

        $this->assertSame([
            'amount' => 1.0,
            'unit' => 'undetermined',
            'abbreviation' => 'undetermined',
            'modifier' => null,
            'description' => '1 breast, bone and skin removed',
            'gram_weight' => 172.0,
            'gram_weight_per_unit' => 172.0,
            'sequence' => 1,
            'source' => 'usda_portion',
        ], $portions[0]);

        $this->assertSame([
            'amount' => 2.0,
            'unit' => 'cup',
            'abbreviation' => 'c',
            'modifier' => 'chopped',
            'description' => '2 cup, chopped',
            'gram_weight' => 280.0,
            'gram_weight_per_unit' => 140.0,
            'sequence' => 2,
            'source' => 'usda_portion',
        ], $portions[1]);
    }

    public function test_appends_branded_serving_only_for_gram_units_not_ml(): void
    {
        $gramBranded = [
            'servingSize' => 28.0,
            'servingSizeUnit' => 'GRM',
            'householdServingFullText' => '1 ONZ (about 15 chips)',
        ];

        $gramPortions = PortionNormalizer::extractPortions($gramBranded);
        $this->assertCount(1, $gramPortions);
        $this->assertSame('branded_serving', $gramPortions[0]['source']);
        $this->assertSame(28.0, $gramPortions[0]['gram_weight']);
        $this->assertSame('1 ONZ (about 15 chips)', $gramPortions[0]['description']);

        $mlBranded = [
            'servingSize' => 240.0,
            'servingSizeUnit' => 'MLT',
            'householdServingFullText' => '1 cup',
        ];

        $this->assertSame([], PortionNormalizer::extractPortions($mlBranded));
    }

    public function test_extract_serving_info_maps_canonical_snake_case_label_nutrients(): void
    {
        $food = [
            'servingSize' => 40.0,
            'servingSizeUnit' => 'g',
            'householdServingFullText' => '1/2 cup',
            'packageWeight' => '510 g',
            'labelNutrients' => [
                'calories' => ['value' => 150],
                'fat' => ['value' => 3],
                'saturatedFat' => ['value' => 0.5],
                'cholesterol' => ['value' => 0],
                'sodium' => ['value' => 0],
                'carbohydrates' => ['value' => 27],
                'fiber' => ['value' => 4],
                'sugars' => ['value' => 1],
                'protein' => ['value' => 5],
                'calcium' => ['value' => 20],
                'iron' => ['value' => 1.8],
                'potassium' => ['value' => 140],
                'transFat' => ['value' => 0],
            ],
        ];

        $serving = PortionNormalizer::extractServingInfo($food);

        $this->assertSame(40.0, $serving['serving_size']);
        $this->assertSame('g', $serving['serving_size_unit']);
        $this->assertSame('1/2 cup', $serving['household_serving_text']);
        $this->assertSame('510 g', $serving['package_weight']);
        $this->assertSame([
            'calories' => 150.0,
            'fat' => 3.0,
            'saturated_fat' => 0.5,
            'cholesterol' => 0.0,
            'sodium' => 0.0,
            'carbohydrates' => 27.0,
            'fiber' => 4.0,
            'sugar' => 1.0,
            'protein' => 5.0,
            'calcium' => 20.0,
            'iron' => 1.8,
            'potassium' => 140.0,
        ], $serving['label_nutrients']);
    }
}
