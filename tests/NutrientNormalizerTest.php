<?php

namespace zbowl\FoodDataCentralApi\Tests;

use zbowl\FoodDataCentralApi\Support\NutrientNormalizer;

class NutrientNormalizerTest extends TestCase
{
    public function test_normalizes_nested_and_flat_usda_nutrient_entries(): void
    {
        $nutrients = NutrientNormalizer::fromFoodNutrients([
            ['nutrient' => ['number' => '208'], 'amount' => 165],
            ['nutrient' => ['number' => '203'], 'amount' => 31.02],
            ['nutrientNumber' => '204', 'value' => 3.57],
            ['number' => '205', 'amount' => 0],
            ['nutrient' => ['number' => '307'], 'amount' => 74],
        ]);

        $this->assertSame([
            'calories' => 165.0,
            'protein' => 31.02,
            'fat' => 3.57,
            'carbohydrates' => 0.0,
            'fiber' => null,
            'sugar' => null,
            'sodium' => 74.0,
        ], $nutrients);
    }

    public function test_extended_from_food_nutrients_resolves_all_15_keys_atwater_and_id_fallbacks(): void
    {
        $nutrients = NutrientNormalizer::extendedFromFoodNutrients([
            ['nutrient' => ['id' => 2047, 'number' => '957'], 'amount' => 148.0],
            ['nutrient' => ['id' => 1003, 'number' => '203'], 'amount' => 12.6],
            ['nutrient' => ['id' => 1004, 'number' => '204'], 'amount' => 9.5],
            ['nutrient' => ['id' => 1005, 'number' => '205'], 'amount' => 0.72],
            ['nutrient' => ['id' => 1079, 'number' => '291'], 'amount' => 0.0],
            ['nutrient' => ['id' => 2000, 'number' => '269.3'], 'amount' => 0.37],
            ['nutrient' => ['id' => 1093, 'number' => '307'], 'amount' => 142.0],
            ['nutrient' => ['id' => 1258, 'number' => '606'], 'amount' => 3.13],
            ['nutrient' => ['id' => 1292, 'number' => '645'], 'amount' => 3.66],
            ['nutrient' => ['id' => 1293, 'number' => '646'], 'amount' => 1.91],
            ['nutrient' => ['id' => 1253, 'number' => '601'], 'amount' => 372.0],
            ['nutrientId' => 1087, 'value' => 56.0],
            ['nutrientId' => 1089, 'value' => 1.75],
            ['nutrient' => ['id' => 1092], 'amount' => 138.0],
            ['nutrientId' => 1162, 'value' => 0.0],
        ]);

        $this->assertSame([
            'calories' => 148.0,
            'protein' => 12.6,
            'fat' => 9.5,
            'carbohydrates' => 0.72,
            'fiber' => 0.0,
            'sugar' => 0.37,
            'sodium' => 142.0,
            'saturated_fat' => 3.13,
            'monounsaturated_fat' => 3.66,
            'polyunsaturated_fat' => 1.91,
            'cholesterol' => 372.0,
            'calcium' => 56.0,
            'iron' => 1.75,
            'potassium' => 138.0,
            'vitamin_c' => 0.0,
        ], $nutrients);
    }

    public function test_from_food_nutrients_prefers_number_index_before_id_fallback(): void
    {
        $nutrients = NutrientNormalizer::fromFoodNutrients([
            // Entry with id 1008 but number 958 should not override explicit number 208
            ['nutrient' => ['id' => 1008, 'number' => '958'], 'amount' => 190.0],
            ['nutrient' => ['id' => 9999, 'number' => '208'], 'amount' => 200.0],
            // Entry without number falls back to nutrientId 1003
            ['nutrientId' => 1003, 'value' => 22.5],
        ]);

        $this->assertSame(200.0, $nutrients['calories']);
        $this->assertSame(22.5, $nutrients['protein']);
    }
}
