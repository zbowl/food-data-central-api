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
}
