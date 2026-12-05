<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\ApiClient;
use RedSky\Framework\Http\Response;

class RentalCustomerController
{
    public function __construct(
        private ApiClient $apiClient
    ) {
    }

    /**
     * Display the rental customers.
     *
     * @return Response
     */
    public function index(): Response
    {
        try {
            $apiResponse = $this->apiClient->get('/rental-customers');

            if (!$apiResponse->successful()) {
                return Response::json([
                    'status' => 'error',
                    'http_code' => $apiResponse->status(),
                    'message' => $apiResponse->body(),
                ], $apiResponse->status());
            }

            return Response::json(
                $apiResponse->toArray()
            );

        } catch (\Throwable $e) {
            return Response::json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}