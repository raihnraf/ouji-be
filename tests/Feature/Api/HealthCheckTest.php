<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_returns_a_consistent_json_payload(): void
    {
        $response = $this->getJson('/api/health');

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Application is healthy.',
                'data' => [
                    'status' => 'ok',
                    'app' => config('app.name'),
                    'environment' => 'testing',
                ],
            ])
            ->assertJsonPath('data.timestamp', fn (mixed $timestamp): bool => is_string($timestamp) && $timestamp !== '');
    }

    public function test_missing_api_route_uses_json_error_shape(): void
    {
        $response = $this->getJson('/api/unknown-route');

        $response
            ->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Endpoint not found.',
            ]);
    }
}
