<?php

namespace zbowl\FoodDataCentralApi;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider as LaravelServiceProvider;
use zbowl\FoodDataCentralApi\Api\Client;

class FoodDataCentralServiceProvider extends LaravelServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/config.php', 'food-data-central');

        $this->app->singleton(Client::class, function (): Client {
            $retryTimes = config('food-data-central.retryTimes');
            $retryMilliseconds = config('food-data-central.retryMilliseconds');

            return new Client(
                baseUri: (string) config('food-data-central.baseUri', 'https://api.nal.usda.gov/fdc'),
                apiVersion: (string) config('food-data-central.apiVersion', 'v1'),
                apiKey: (string) (config('food-data-central.apiKey') ?? 'DEMO_KEY'),
                timeout: (int) config('food-data-central.timeout', 10),
                retryTimes: $retryTimes !== null ? (int) $retryTimes : null,
                retryMilliseconds: $retryMilliseconds !== null ? (int) $retryMilliseconds : null,
            );
        });

        $this->app->alias(Client::class, 'food-data-central');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/config/config.php' => config_path('food-data-central.php'),
            ], 'food-data-central-config');
        }
    }

    /**
     * @return list<string>
     */
    public function provides(): array
    {
        return [
            Client::class,
            'food-data-central',
        ];
    }
}
