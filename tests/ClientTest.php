<?php

namespace zbowl\FoodDataCentralApi\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use zbowl\FoodDataCentralApi\Api\Client;
use zbowl\FoodDataCentralApi\Exceptions\FoodDataCentralException;
use zbowl\FoodDataCentralApi\Facades\FoodDataCentral;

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
}
