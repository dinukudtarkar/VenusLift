<?php

use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

if (! function_exists('api_success')) {
    function api_success(mixed $data = null, string $message = 'Request completed successfully.', int $status = 200, array $meta = []): JsonResponse
    {
        return ApiResponse::success($data, $message, $status, $meta);
    }
}

if (! function_exists('api_error')) {
    function api_error(string $message, int $status = 400, array $errors = [], mixed $data = null): JsonResponse
    {
        return ApiResponse::error($message, $status, $errors, $data);
    }
}
