<?php

namespace zbowl\FoodDataCentralApi\Tests;

use zbowl\FoodDataCentralApi\Support\FoodNormalizer;

class FoodNormalizerTest extends TestCase
{
    public function test_normalizes_foundation_food_payload(): void
    {
        $normalized = FoodNormalizer::normalizeFood([
            'fdcId' => 748967,
            'description' => 'Eggs, Grade A, Large, egg whole',
            'dataType' => 'Foundation',
            'foodCategory' => ['id' => 1, 'description' => 'Dairy and Egg Products'],
            'foodNutrients' => [
                ['nutrient' => ['id' => 2047, 'number' => '957'], 'amount' => 148],
                ['nutrient' => ['id' => 1003, 'number' => '203'], 'amount' => 12.6],
                ['nutrient' => ['id' => 1004, 'number' => '204'], 'amount' => 9.5],
                ['nutrient' => ['id' => 1005, 'number' => '205'], 'amount' => 0.72],
                ['nutrient' => ['id' => 1253, 'number' => '601'], 'amount' => 372],
            ],
            'foodPortions' => [
                [
                    'amount' => 1,
                    'gramWeight' => 50.3,
                    'modifier' => 'large',
                    'sequenceNumber' => 1,
                    'measureUnit' => ['name' => 'unit', 'abbreviation' => 'unit'],
                ],
            ],
        ]);

        $this->assertSame(748967, $normalized['fdc_id']);
        $this->assertSame('Eggs, Grade A, Large, egg whole', $normalized['description']);
        $this->assertSame('Foundation', $normalized['data_type']);
        $this->assertNull($normalized['brand_owner']);
        $this->assertNull($normalized['gtin_upc']);
        $this->assertSame('Dairy and Egg Products', $normalized['category']);
        $this->assertSame(12.6, $normalized['nutrients']['protein']);
        $this->assertSame(148.0, $normalized['extended_nutrients']['calories']);
        $this->assertSame(372.0, $normalized['extended_nutrients']['cholesterol']);
        $this->assertCount(1, $normalized['portions']);
        $this->assertSame(50.3, $normalized['portions'][0]['gram_weight']);
        $this->assertNull($normalized['serving']['serving_size']);
    }

    public function test_normalizes_branded_food_payload_with_serving_and_label_nutrients(): void
    {
        $normalized = FoodNormalizer::normalizeFood([
            'fdcId' => 2345678,
            'description' => 'ORGANIC ROLLED OATS',
            'dataType' => 'Branded',
            'brandOwner' => 'Acme Foods LLC',
            'brandName' => 'Acme Organics',
            'gtinUpc' => '012345678901',
            'ingredients' => 'Organic whole grain rolled oats.',
            'brandedFoodCategory' => 'Cereal',
            'servingSize' => 40.0,
            'servingSizeUnit' => 'g',
            'householdServingFullText' => '1/2 cup',
            'packageWeight' => '510 g',
            'foodNutrients' => [
                ['nutrient' => ['id' => 1008, 'number' => '208'], 'amount' => 375],
                ['nutrient' => ['id' => 1003, 'number' => '203'], 'amount' => 12.5],
                ['nutrient' => ['id' => 1258, 'number' => '606'], 'amount' => 1.25],
            ],
            'labelNutrients' => [
                'calories' => ['value' => 150],
                'saturatedFat' => ['value' => 0.5],
                'sugars' => ['value' => 1],
            ],
        ]);

        $this->assertSame(2345678, $normalized['fdc_id']);
        $this->assertSame('Branded', $normalized['data_type']);
        $this->assertSame('Acme Foods LLC', $normalized['brand_owner']);
        $this->assertSame('Acme Organics', $normalized['brand_name']);
        $this->assertSame('012345678901', $normalized['gtin_upc']);
        $this->assertSame('Organic whole grain rolled oats.', $normalized['ingredients_text']);
        $this->assertSame('Cereal', $normalized['category']);
        $this->assertSame(375.0, $normalized['nutrients']['calories']);
        $this->assertSame(1.25, $normalized['extended_nutrients']['saturated_fat']);
        $this->assertCount(1, $normalized['portions']);
        $this->assertSame('branded_serving', $normalized['portions'][0]['source']);
        $this->assertSame(40.0, $normalized['serving']['serving_size']);
        $this->assertSame(0.5, $normalized['serving']['label_nutrients']['saturated_fat']);
        $this->assertSame(1.0, $normalized['serving']['label_nutrients']['sugar']);
    }

    public function test_normalizes_survey_food_category_and_search_result_string_category(): void
    {
        $survey = FoodNormalizer::normalizeFood([
            'fdcId' => 2705385,
            'description' => 'Milk, whole',
            'dataType' => 'Survey (FNDDS)',
            'wweiaFoodCategory' => ['wweiaFoodCategoryCode' => 1002, 'wweiaFoodCategoryDescription' => 'Milk, whole'],
            'foodNutrients' => [],
        ]);

        $search = FoodNormalizer::normalizeFood([
            'fdcId' => 12345,
            'description' => 'Popcorn',
            'dataType' => 'Branded',
            'foodCategory' => 'Popcorn & Snacks',
            'foodNutrients' => [],
        ]);

        $this->assertSame('Milk, whole', $survey['category']);
        $this->assertSame('Popcorn & Snacks', $search['category']);
    }
}
