<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RootRouteTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function guest_redirected_to_login_when_visiting_root()
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function authenticated_user_redirected_to_dashboard_when_visiting_root()
    {
        $user = \App\Models\User::factory()->create();
        
        $response = $this->actingAs($user)->get('/');

        $response->assertRedirect(route('dashboard'));
    }

    /** @test */
    public function register_route_returns_404()
    {
        $response = $this->get('/register');

        $response->assertNotFound();
    }
}