<?php

namespace Tests\Feature\Views;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderCreateMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_create_menu_shows_invoice_option_for_authenticated_users(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('New Invoice');
    }

    public function test_header_create_menu_not_visible_for_guests(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertDontSee('New Invoice');
    }
}
