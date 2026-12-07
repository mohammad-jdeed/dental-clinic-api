<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_unknown_api_route_returns_standard_json_response(): void
    {
        $response = $this->getJson('/api/not-a-real-endpoint');

        $response->assertNotFound()
            ->assertJsonStructure(['success', 'message', 'data', 'errors'])
            ->assertJsonPath('success', false);
    }
}
