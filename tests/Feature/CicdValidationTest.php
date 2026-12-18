<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CicdValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_succeeds_when_migration_is_applied(): void
    {
        $this->assertTrue(
            Schema::hasTable('cicd_validation_checks')
        );

        $response = $this->getJson('/api/v1/cicd-validation');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'version' => 'CICD-V1.0',
                'backend' => 'operational',
                'migration_applied' => true,
            ]);
    }

    public function test_validation_fails_when_table_is_missing(): void
    {
        Schema::dropIfExists('cicd_validation_checks');

        $response = $this->getJson('/api/v1/cicd-validation');

        $response->assertStatus(503)
            ->assertJson([
                'success' => false,
                'migration_applied' => false,
            ]);
    }

    public function test_validation_is_not_available_in_production(): void
    {
        $this->app->instance('env', 'production');

        config([
            'app.url' => 'https://apitami.tamimaquinarias.com',
        ]);

        $this->getJson('/api/v1/cicd-validation')
            ->assertNotFound();
    }

    public function test_validation_is_available_in_staging(): void
    {
        $this->app->instance('env', 'production');

        config([
            'app.url' => 'https://apitami.staging.tamimaquinarias.com',
        ]);

        $this->getJson('/api/v1/cicd-validation')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'migration_applied' => true,
            ]);
    }
}
