<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_are_applied_and_secrets_are_encrypted_and_not_rendered(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'site_name' => 'Updated TravelNest',
                'contact_email' => 'support@example.test',
                'contact_phone' => '0123456789',
                'contact_address' => 'Dhaka',
                'payment_bkash_enabled' => '1',
                'payment_nagad_enabled' => '1',
                'payment_rocket_enabled' => '1',
                'payment_card_enabled' => '1',
                'shurjopay_username' => 'gateway-user',
                'shurjopay_password' => 'gateway-secret',
                'shurjopay_store_id' => 'store-123',
                'shurjopay_sandbox' => '1',
                'sslcommerz_store_id' => 'demo-store-123',
                'sslcommerz_store_password' => 'demo-store-secret',
                'mail_driver' => 'log',
                'mail_host' => 'smtp.example.test',
                'mail_port' => 2525,
                'mail_username' => 'mail-user',
                'mail_password' => 'mail-secret',
                'system_currency' => 'usd',
                'system_timezone' => 'America/New_York',
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame(
            'gateway-secret',
            Crypt::decryptString(Setting::query()->where('key', 'shurjopay_password')->value('value'))
        );
        $this->assertSame(
            'mail-secret',
            Crypt::decryptString(Setting::query()->where('key', 'mail_password')->value('value'))
        );
        $this->assertSame(
            'demo-store-secret',
            Crypt::decryptString(Setting::query()->where('key', 'sslcommerz_store_password')->value('value'))
        );

        $settingsPage = $this->get(route('admin.settings'))
            ->assertOk()
            ->assertDontSee('gateway-secret')
            ->assertDontSee('mail-secret');
        $settingsPage->assertViewHas('settings', function (array $settings) {
            $this->assertArrayNotHasKey('shurjopay_password', $settings);
            $this->assertArrayNotHasKey('mail_password', $settings);
            $this->assertArrayNotHasKey('sslcommerz_store_password', $settings);

            return true;
        });

        $this->get(route('contact'))->assertOk();
        $this->assertSame('Updated TravelNest', config('app.name'));
        $this->assertSame('USD', config('app.currency'));
        $this->assertSame('America/New_York', config('app.timezone'));
        $this->assertSame('log', config('mail.default'));
        $this->assertSame('smtp.example.test', config('mail.mailers.smtp.host'));
        $this->assertSame(2525, (int) config('mail.mailers.smtp.port'));
        $this->assertSame('mail-secret', config('mail.mailers.smtp.password'));
        $this->assertSame('gateway-user', config('services.shurjopay.username'));
        $this->assertSame('gateway-secret', config('services.shurjopay.password'));
        $this->assertSame('store-123', config('services.shurjopay.store_id'));
        $this->assertTrue(config('services.shurjopay.sandbox'));
        $this->assertSame('demo-store-123', config('services.sslcommerz.store_id'));
        $this->assertSame('demo-store-secret', config('services.sslcommerz.store_password'));

        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->post(route('bookings.from-package'), [
                'package_name' => 'Configured Currency Package',
                'amount' => 100,
                'travel_date' => now()->addDays(7)->format('Y-m-d'),
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'package_name' => 'Configured Currency Package',
            'currency' => 'USD',
        ]);
    }

    public function test_maintenance_mode_blocks_public_pages_but_keeps_admin_accessible(): void
    {
        Setting::query()->create(['key' => 'maintenance_mode', 'value' => '1']);
        Cache::forget('settings.cache');

        $this->get(route('home'))->assertServiceUnavailable();
        $this->get(route('admin.login'))->assertOk();
        $this->post(route('payment.success'))->assertRedirect('/');

        Setting::query()->where('key', 'maintenance_mode')->update(['value' => '0']);
        Cache::forget('settings.cache');

        $this->get(route('home'))->assertOk();
    }

    public function test_disabled_payment_method_is_hidden_and_rejected_by_the_server(): void
    {
        Setting::query()->create(['key' => 'payment_bkash_enabled', 'value' => '0']);
        Cache::forget('settings.cache');

        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'status' => 'pending',
        ]);

        $this->actingAs($customer)
            ->get(route('payment.checkout', $booking))
            ->assertOk()
            ->assertDontSee('data-method="bkash"');

        $this->from(route('payment.checkout', $booking))
            ->post(route('payment.initiate'), [
                'booking_id' => $booking->id,
                'payment_method' => 'bkash',
            ])
            ->assertRedirect(route('payment.checkout', $booking))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_migration_encrypts_existing_plaintext_credentials(): void
    {
        Setting::query()->create([
            'key' => 'mail_password',
            'value' => 'legacy-mail-secret',
        ]);

        $migration = require database_path('migrations/2026_12_12_000001_encrypt_sensitive_settings.php');
        $migration->up();

        $encryptedValue = Setting::query()->where('key', 'mail_password')->value('value');
        $this->assertNotSame('legacy-mail-secret', $encryptedValue);
        $this->assertSame('legacy-mail-secret', Crypt::decryptString($encryptedValue));
    }
}
