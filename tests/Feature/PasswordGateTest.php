<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_password_allows_access(): void
    {
        config(['app.password' => null]);

        $response = $this->get('/');
        $response->assertStatus(200);
    }

    public function test_password_blocks_without_credentials(): void
    {
        config(['app.password' => 'secret123']);

        $response = $this->get('/');
        $response->assertStatus(401);
        $response->assertHeader('WWW-Authenticate', 'Basic realm="SwipeDecide"');
    }

    public function test_password_allows_correct_credentials(): void
    {
        config(['app.password' => 'secret123']);

        $response = $this->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('user:secret123'),
        ])->get('/');

        $response->assertStatus(200);
    }

    public function test_password_rejects_wrong_credentials(): void
    {
        config(['app.password' => 'secret123']);

        $response = $this->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('user:wrongpassword'),
        ])->get('/');

        $response->assertStatus(401);
    }
}
