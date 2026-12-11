<?php

namespace zbowl\FoodDataCentralApi\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use zbowl\FoodDataCentralApi\Facades\FoodDataCentral;
use zbowl\FoodDataCentralApi\FoodDataCentralServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            FoodDataCentralServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'FoodDataCentral' => FoodDataCentral::class,
        ];
    }
}
