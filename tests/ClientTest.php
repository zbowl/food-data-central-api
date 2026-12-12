<?php

namespace zbowl\FoodDataCentralApi\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use zbowl\FoodDataCentralApi\Api\Client;
use zbowl\FoodDataCentralApi\Exceptions\FoodDataCentralException;
use zbowl\FoodDataCentralApi\Facades\FoodDataCentral;
use zbowl\FoodDataCentralApi\Models\AbridgedFoodNutrient;
use zbowl\FoodDataCentralApi\Models\BrandedFoodItem;
use zbowl\FoodDataCentralApi\Models\Food;
use zbowl\FoodDataCentralApi\Models\FoodComponent;
use zbowl\FoodDataCentralApi\Models\FoodNutrient;
use zbowl\FoodDataCentralApi\Models\FoodPortion;
use zbowl\FoodDataCentralApi\Models\FoodUpdateLog;
use zbowl\FoodDataCentralApi\Models\FoundationFoodItem;
use zbowl\FoodDataCentralApi\Models\LabelNutrient;
use zbowl\FoodDataCentralApi\Models\MeasureUnit;
use zbowl\FoodDataCentralApi\Models\SRLegacyFoodItem;
use zbowl\FoodDataCentralApi\Models\SearchResultFood;
use zbowl\FoodDataCentralApi\Models\SurveyFoodItem;

class ClientTest extends TestCase
{
    public function test_service_provider_binds_client_and_facade(): void
    {
        $this->assertInstanceOf(Client::class, $this->app->make(Client::class));
        $this->assertInstanceOf(Client::class, $this->app->make('food-data-central'));
    }

    public function test_get_foods_search_sends_api_key_header_and_query_params(): void
    {
        config(['food-data-central.apiKey' => 'test-secret-key']);

        Http::fake([
            'https://api.nal.usda.gov/fdc/v1/foods/search*' => Http::response([
                'totalHits' => 1,
                'foods' => [
                    ['fdcId' => 171077, 'description' => 'Chicken, broilers or fryers, breast, meat only, raw'],
                ],
            ], 200),
        ]);

        $response = FoodDataCentral::getFoodsSearch('chicken breast', dataType: ['Foundation', 'SR Legacy'], pageSize: 5);

        $this->assertSame(1, $response['totalHits']);
        $this->assertSame(171077, $response['foods'][0]['fdcId']);

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'GET'
                && $request->hasHeader('X-Api-Key', 'test-secret-key')
                && str_contains($request->url(), 'query=chicken')
                && str_contains($request->url(), 'pageSize=5')
                && str_contains($request->url(), 'dataType=Foundation');
        });
    }

    public function test_get_food_and_post_foods_do_not_leak_state_between_requests(): void
    {
        Http::fake([
            'https://api.nal.usda.gov/fdc/v1/foods' => Http::response([
                ['fdcId' => 100, 'description' => 'Apple'],
                ['fdcId' => 200, 'description' => 'Banana'],
            ], 200),
            'https://api.nal.usda.gov/fdc/v1/food/171077*' => Http::response([
                'fdcId' => 171077,
                'description' => 'Chicken Breast',
            ], 200),
        ]);

        $batch = FoodDataCentral::postFoods([100, 200], format: 'abridged');
        $single = FoodDataCentral::getFood(171077);

        $this->assertCount(2, $batch);
        $this->assertSame('Chicken Breast', $single['description']);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request['fdcIds'] === [100, 200]);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET' && str_ends_with($request->url(), '/food/171077'));
    }

    public function test_failed_api_response_throws_food_data_central_exception(): void
    {
        Http::fake([
            'https://api.nal.usda.gov/fdc/v1/food/999999*' => Http::response(['error' => 'Not found'], 404),
        ]);

        $this->expectException(FoodDataCentralException::class);
        $this->expectExceptionCode(404);

        FoodDataCentral::getFood(999999);
    }

    public function test_search_by_gtin_upc_targets_branded_foods(): void
    {
        Http::fake([
            'https://api.nal.usda.gov/fdc/v1/foods/search*' => Http::response([
                'totalHits' => 1,
                'foods' => [
                    [
                        'fdcId' => 2345678,
                        'description' => 'ROLLED OATS',
                        'dataType' => 'Branded',
                        'gtinUpc' => '012345678901',
                    ],
                ],
            ], 200),
        ]);

        $response = FoodDataCentral::searchByGtinUpc(' 012345678901 ', pageSize: 3);

        $this->assertSame(1, $response['totalHits']);
        $this->assertSame(2345678, $response['foods'][0]['fdcId']);

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'GET'
                && str_contains($request->url(), 'query=012345678901')
                && str_contains($request->url(), 'dataType=Branded')
                && str_contains($request->url(), 'pageSize=3');
        });
    }

    public function test_model_casts_and_list_hydration_work_cleanly(): void
    {
        $measureUnit = new MeasureUnit(['id' => '1000', 'name' => 'cup', 'abbreviation' => 'c']);
        $this->assertSame(1000, $measureUnit->id);
        $this->assertSame('cup', $measureUnit->name);

        $srLegacy = new SRLegacyFoodItem([
            'fdcId' => 171077,
            'description' => 'Chicken breast',
            'foodNutrients' => [
                ['id' => 1, 'amount' => 165],
                ['id' => 2, 'amount' => 31.0],
            ],
            'foodPortions' => [
                ['id' => 10, 'amount' => 1, 'gramWeight' => 120, 'measureUnit' => ['id' => 1, 'name' => 'cup']],
                ['id' => 11, 'amount' => 1, 'gramWeight' => 172, 'measureUnit' => ['id' => 2, 'name' => 'unit']],
            ],
        ]);
        $this->assertCount(2, $srLegacy->foodNutrients);
        $this->assertInstanceOf(FoodNutrient::class, $srLegacy->foodNutrients[0]);
        $this->assertCount(2, $srLegacy->foodPortions);
        $this->assertInstanceOf(FoodPortion::class, $srLegacy->foodPortions[0]);
        $this->assertSame('cup', $srLegacy->foodPortions[0]->measureUnit->name);

        $foundation = new FoundationFoodItem([
            'fdcId' => 748967,
            'foodComponents' => [['id' => 1, 'name' => 'Refuse']],
            'foodNutrients' => [],
            'foodPortions' => [['id' => 20, 'amount' => 1, 'gramWeight' => 50]],
        ]);
        $this->assertCount(1, $foundation->foodComponents);
        $this->assertInstanceOf(FoodComponent::class, $foundation->foodComponents[0]);
        $this->assertSame([], $foundation->foodNutrients);
        $this->assertCount(1, $foundation->foodPortions);
        $this->assertInstanceOf(FoodPortion::class, $foundation->foodPortions[0]);

        $survey = new SurveyFoodItem([
            'fdcId' => 2705385,
            'foodNutrients' => [['id' => 1, 'amount' => 61]],
            'foodPortions' => [['id' => 30, 'gramWeight' => 244, 'portionDescription' => '1 cup']],
        ]);
        $this->assertCount(1, $survey->foodNutrients);
        $this->assertCount(1, $survey->foodPortions);

        $branded = new BrandedFoodItem([
            'fdcId' => 2345678,
            'foodNutrients' => [['id' => 1, 'amount' => 375], ['id' => 2, 'amount' => 12.5]],
            'foodUpdateLog' => [['fdcId' => 2345678, 'description' => 'Updated']],
            'labelNutrients' => ['calories' => ['value' => 150], 'fat' => ['value' => 3]],
        ]);
        $this->assertCount(2, $branded->foodNutrients);
        $this->assertCount(1, $branded->foodUpdateLog);
        $this->assertInstanceOf(FoodUpdateLog::class, $branded->foodUpdateLog[0]);
        $this->assertInstanceOf(LabelNutrient::class, $branded->labelNutrients);
        $this->assertSame(150.0, $branded->labelNutrients->calories);

        $searchResult = new SearchResultFood([
            'fdcId' => 2345678,
            'servingSizeUnit' => 100,
            'foodNutrients' => [
                ['nutrientId' => 1008, 'nutrientNumber' => '208', 'value' => 375],
                ['nutrientId' => 1003, 'nutrientNumber' => '203', 'value' => 12.5],
            ],
        ]);
        $this->assertSame('100', $searchResult->servingSizeUnit);
        $this->assertCount(2, $searchResult->foodNutrients);
        $this->assertInstanceOf(AbridgedFoodNutrient::class, $searchResult->foodNutrients[0]);

        $food = new Food([
            'fdcId' => 999,
            'foodNutrients' => [['id' => 1, 'amount' => 100]],
            'foodUpdateLog' => [],
            'labelNutrients' => ['protein' => 5],
        ]);
        $this->assertCount(1, $food->foodNutrients);
        $this->assertInstanceOf(FoodNutrient::class, $food->foodNutrients[0]);
        $this->assertSame([], $food->foodUpdateLog);
        $this->assertSame(5.0, $food->labelNutrients->protein);
    }
}
