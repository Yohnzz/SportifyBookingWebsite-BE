<?php

namespace Tests\Feature\Api\V1;

use Tests\TestCase;

class PingTest extends TestCase
{
    public function test_api_v1_ping_returns_standard_json_response(): void
    {
        $response = $this->getJson('/api/v1/ping');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'SPORTIFY API v1 is operational',
                'data' => [
                    'status' => 'healthy',
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'status',
                    'timestamp',
                ],
                'meta',
            ]);
    }
}
