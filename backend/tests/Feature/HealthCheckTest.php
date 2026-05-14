<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\Test]
    public function health_check_endpoint_returns_success()
    {
        $response = $this->get('/api/health');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'OK'
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function health_check_includes_timestamp()
    {
        $response = $this->get('/api/health');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'timestamp'
            ]);
    }
}

