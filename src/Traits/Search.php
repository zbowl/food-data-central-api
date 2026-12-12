<?php

namespace zbowl\FoodDataCentralApi\Traits;

trait Search
{
    /**
     * Search foods via GET /foods/search.
     *
     * @param  string|list<string>|null  $dataType
     * @return array<string, mixed>
     */
    public function getFoodsSearch(
        string $searchTerm,
        string|array|null $dataType = null,
        int $pageSize = 25,
        int $pageNumber = 1,
        ?string $sortBy = null,
        ?string $sortOrder = null,
        ?string $brandOwner = null,
    ): array {
        $query = array_filter([
            'query' => $searchTerm,
            'dataType' => is_array($dataType) ? implode(',', $dataType) : $dataType,
            'pageSize' => $pageSize,
            'pageNumber' => $pageNumber,
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
            'brandOwner' => $brandOwner,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return $this->getJson('foods/search', $query);
    }

    /**
     * Search foods via POST /foods/search.
     *
     * @param  string|list<string>|null  $dataType
     * @return array<string, mixed>
     */
    public function postFoodsSearch(
        string $searchTerm,
        string|array|null $dataType = null,
        ?string $brandOwner = null,
        int $pageSize = 25,
        int $pageNumber = 1,
        ?string $sortBy = null,
        ?string $sortOrder = null,
    ): array {
        $payload = array_filter([
            'query' => $searchTerm,
            'dataType' => is_string($dataType) ? [$dataType] : $dataType,
            'brandOwner' => $brandOwner,
            'pageSize' => $pageSize,
            'pageNumber' => $pageNumber,
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        return $this->postJson('foods/search', $payload);
    }

    /**
     * Search branded foods by GTIN/UPC barcode via GET /foods/search.
     *
     * @return array<string, mixed>
     */
    public function searchByGtinUpc(string $upc, int $pageSize = 5): array
    {
        return $this->getFoodsSearch(
            searchTerm: trim($upc),
            dataType: ['Branded'],
            pageSize: $pageSize,
        );
    }
}
