<?php

namespace Tests\Feature;

use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_spa_shell_is_served_for_client_routes(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk()->assertSee('id="root"', false);
        $this->get('/some/client/route')->assertOk()->assertSee('id="root"', false);
    }

    public function test_unknown_api_routes_return_json_404_not_the_spa(): void
    {
        $this->getJson('/api/does-not-exist')->assertNotFound();
    }
}
