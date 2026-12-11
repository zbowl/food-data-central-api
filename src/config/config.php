<?php

return [
    /*
     * The base URL for the USDA FoodData Central API.
     */
    'baseUri' => env('FOOD_DATA_CENTRAL_API_URI', 'https://api.nal.usda.gov/fdc'),

    /*
     * The FoodData Central API version.
     */
    'apiVersion' => env('FOOD_DATA_CENTRAL_API_VERSION', 'v1'),

    /*
     * API key from https://fdc.nal.usda.gov/api-key-signup.html.
     * Falls back to USDA_API_KEY and then DEMO_KEY.
     */
    'apiKey' => env('FOOD_DATA_CENTRAL_API_KEY', env('USDA_API_KEY', 'DEMO_KEY')),

    /*
     * Request timeout in seconds.
     */
    'timeout' => (int) env('FOOD_DATA_CENTRAL_API_TIMEOUT', 10),

    /*
     * Optional retry count for transient HTTP failures.
     */
    'retryTimes' => env('FOOD_DATA_CENTRAL_API_RETRY_TIMES') !== null
        ? (int) env('FOOD_DATA_CENTRAL_API_RETRY_TIMES')
        : null,

    /*
     * Optional delay between retry attempts in milliseconds.
     */
    'retryMilliseconds' => env('FOOD_DATA_CENTRAL_API_RETRY_DELAY') !== null
        ? (int) env('FOOD_DATA_CENTRAL_API_RETRY_DELAY')
        : null,
];
