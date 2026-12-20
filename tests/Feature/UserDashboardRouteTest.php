<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDashboardRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_can_open_the_user_dashboard_route(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get('/user')
            ->assertRedirect(route('user.bookings.index'));
    }

    public function test_authenticated_customer_can_open_the_user_bookings_page(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('user.bookings.index'))
            ->assertOk()
            ->assertViewIs('user.bookings.index');
    }

    public function test_guest_is_redirected_to_login_from_the_user_dashboard_route(): void
    {
        $this->get('/user')
            ->assertRedirect(route('login'));
    }

    public function test_user_login_page_uses_the_portal_design(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Customer Portal')
            ->assertSee('Sign in to TravelNest')
            ->assertSee('Create an account')
            ->assertSee('Agency login')
            ->assertSee('class="user-login-page"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }
}
