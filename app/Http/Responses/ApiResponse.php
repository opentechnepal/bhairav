<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResponse
{
    public static function success(mixed $data, array $meta = [], int $status = 200): JsonResponse
    {
        $payload = ['data' => self::resolveData($data)];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    public static function error(mixed $errors, string $message = '', int $status = 422): JsonResponse
    {
        $payload = ['errors' => $errors];

        if ($message !== '') {
            $payload['message'] = $message;
        }

        return response()->json($payload, $status);
    }

    public static function accountDisabled(): JsonResponse
    {
        return self::error(
            ['email' => ['This account has been disabled. Contact the store if you need help.']],
            'This account has been disabled.',
            403,
        );
    }

    protected static function resolveData(mixed $data): mixed
    {
        if ($data instanceof JsonResource) {
            return $data->resolve();
        }

        return $data;
    }
}
