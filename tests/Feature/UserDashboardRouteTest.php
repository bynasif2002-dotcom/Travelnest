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

    public function test_guest_is_redirected_to_login_from_the_user_dashboard_route(): void
    {
        $this->get('/user')
            ->assertRedirect(route('login'));
    }
}
