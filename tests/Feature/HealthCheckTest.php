<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_returns_successful_response(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()
            ->assertExactJson([
                'success' => true,
                'service' => 'TAMI Maquinarias API',
                'status' => 'operational',
                'message' => 'Backend funcionando correctamente',
            ]);
    }
}
