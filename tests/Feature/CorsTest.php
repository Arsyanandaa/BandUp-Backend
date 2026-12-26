<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsTest extends TestCase
{
    public function test_preflight_request_returns_cors_headers(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://localhost:8081',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Authorization, Content-Type',
        ])->options('/api/auth/login');

        $response->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', '*');

        $this->assertStringContainsString('POST', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertStringContainsString('Authorization', $response->headers->get('Access-Control-Allow-Headers'));
    }

    public function test_api_response_includes_cors_header_for_cross_origin_request(): void
    {
        $this->withHeader('Origin', 'http://localhost:8081')
            ->getJson('/api/me')
            ->assertUnauthorized()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }
}
