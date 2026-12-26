<?php

namespace Tests\Feature;

use Tests\TestCase;

class SwaggerDocumentationTest extends TestCase
{
    public function test_swagger_ui_is_accessible(): void
    {
        $this->get('/api/documentation')->assertOk();
    }

    public function test_generated_openapi_document_contains_api_routes_and_security_scheme(): void
    {
        $this->getJson('/docs')
            ->assertOk()
            ->assertJsonPath('info.title', 'BandUp API')
            ->assertJsonPath('components.securitySchemes.bearerAuth.type', 'http')
            ->assertJsonPath('components.securitySchemes.bearerAuth.scheme', 'bearer')
            ->assertJsonStructure([
                'paths' => [
                    '/api/auth/register',
                    '/api/auth/login',
                    '/api/auth/logout',
                    '/api/lessons',
                    '/api/lessons/{lesson}',
                    '/api/me',
                    '/api/me/avatar',
                    '/api/attempts',
                    '/api/sync-guest',
                    '/api/admin/questions',
                    '/api/admin/questions/{question}',
                ],
            ]);
    }
}
