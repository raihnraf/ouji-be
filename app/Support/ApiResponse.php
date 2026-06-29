<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

final class ApiResponse
{
    public static function success(mixed $data = [], string $message = 'OK', int $status = 200, array $meta = []): JsonResponse
    {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => self::resolve($data),
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    private static function resolve(mixed $data): mixed
    {
        if ($data instanceof \Illuminate\Http\Resources\Json\JsonResource) {
            return $data->resolve();
        }

        if (is_array($data)) {
            $resolved = [];
            foreach ($data as $key => $value) {
                $resolved[$key] = self::resolve($value);
            }
            return $resolved;
        }

        if ($data instanceof \Illuminate\Contracts\Support\Arrayable) {
            return $data->toArray();
        }

        return $data;
    }

    public static function error(string $message, int $status, array $errors = [], array $meta = []): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }
}
