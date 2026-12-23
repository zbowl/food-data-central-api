<?php

namespace zbowl\FoodDataCentralApi\Tests;

use zbowl\FoodDataCentralApi\Support\FoodNormalizer;
use zbowl\FoodDataCentralApi\Support\NutrientNormalizer;
use zbowl\FoodDataCentralApi\Support\PortionNormalizer;

class NormalizerEdgeCasesTest extends TestCase
{
    public function test_nutrient_normalizer_handles_empty_malformed_and_zero_values_and_atwater_fallbacks(): void
    {
        $this->assertSame([
            'calories' => null,
            'protein' => null,
            'fat' => null,
            'carbohydrates' => null,
            'fiber' => null,
            'sugar' => null,
            'sodium' => null,
        ], NutrientNormalizer::fromFoodNutrients(['not-an-array', ['nutrient' => ['number' => '208'], 'amount' => 'N/A']]));

        // Atwater 958 (Specific Factors) & ID 2048 fallback when 208/957 are absent
        $extended = NutrientNormalizer::extendedFromFoodNutrients([
            ['nutrient' => ['id' => 2048, 'number' => '958'], 'amount' => 0.0],
            ['nutrient' => ['id' => 2000, 'number' => '269.3'], 'amount' => 12.4],
        ]);

        $this->assertSame(0.0, $extended['calories']);
        $this->assertSame(12.4, $extended['sugar']);

        // ID-only fallback for Atwater 2047 when number is omitted
        $idFallback = NutrientNormalizer::extendedFromFoodNutrients([
            ['nutrientId' => 2047, 'value' => 315.5],
        ]);
        $this->assertSame(315.5, $idFallback['calories']);
    }

    public function test_portion_normalizer_skips_negative_or_zero_weights_and_defaults_invalid_amounts(): void
    {
        $portions = PortionNormalizer::extractPortions([
            'foodPortions' => [
                ['amount' => 0, 'gramWeight' => 100.0, 'sequenceNumber' => 2, 'measureUnit' => ['name' => 'cup']],
                ['amount' => -2, 'gramWeight' => 50.0, 'sequenceNumber' => 1, 'measureUnit' => ['name' => 'tbsp']],
                ['amount' => 1, 'gramWeight' => -10.0, 'sequenceNumber' => 3, 'measureUnit' => ['name' => 'oz']],
                'malformed-entry',
            ],
            'servingSize' => 0,
            'servingSizeUnit' => 'g',
            'householdServingFullText' => '1 piece',
        ]);

        $this->assertCount(2, $portions);
        $this->assertSame(1.0, $portions[0]['amount']);
        $this->assertSame(50.0, $portions[0]['gram_weight_per_unit']);
        $this->assertSame(1.0, $portions[1]['amount']);
        $this->assertSame(100.0, $portions[1]['gram_weight_per_unit']);
    }

    public function test_food_normalizer_handles_missing_fields_and_category_variants(): void
    {
        $normalized = FoodNormalizer::normalizeFood([]);
        $this->assertSame(0, $normalized['fdc_id']);
        $this->assertSame('', $normalized['description']);
        $this->assertNull($normalized['category']);
        $this->assertSame([], $normalized['portions']);

        $wweia = FoodNormalizer::normalizeFood([
            'fdcId' => '171077',
            'description' => '  Chicken breast  ',
            'wweiaFoodCategory' => ['wweiaFoodCategoryDescription' => 'Chicken, whole pieces'],
        ]);
        $this->assertSame(171077, $wweia['fdc_id']);
        $this->assertSame('Chicken breast', $wweia['description']);
        $this->assertSame('Chicken, whole pieces', $wweia['category']);
    }
}
