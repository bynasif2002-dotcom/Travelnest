<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SettingsController extends Controller
{
    private const SECRET_SETTINGS = [
        'mail_password',
        'shurjopay_password',
        'sslcommerz_store_password',
    ];

    public function index()
    {
        $settings = Setting::query()
            ->whereNotIn('key', self::SECRET_SETTINGS)
            ->pluck('value', 'key')
            ->toArray();
        $settings['mail_password_configured'] = (bool) (
            getSetting('mail_password') ?: config('mail.mailers.smtp.password')
        );
        $settings['shurjopay_password_configured'] = (bool) (
            getSetting('shurjopay_password') ?: config('services.shurjopay.password')
        );
        $settings['mail_driver'] = $settings['mail_driver'] ?? config('mail.default', 'smtp');
        $settings['mail_host'] = $settings['mail_host'] ?? config('mail.mailers.smtp.host');
        $settings['mail_port'] = $settings['mail_port'] ?? config('mail.mailers.smtp.port');
        $settings['mail_username'] = $settings['mail_username'] ?? config('mail.mailers.smtp.username');
        $settings['shurjopay_username'] = $settings['shurjopay_username'] ?? config('services.shurjopay.username');
        $settings['shurjopay_store_id'] = $settings['shurjopay_store_id'] ?? config('services.shurjopay.store_id');
        $settings['shurjopay_sandbox'] = $settings['shurjopay_sandbox']
            ?? (config('services.shurjopay.sandbox', true) ? '1' : '0');
        $settings['sslcommerz_store_id'] = $settings['sslcommerz_store_id']
            ?? config('services.sslcommerz.store_id');
        $settings['sslcommerz_store_password_configured'] = (bool) (
            getSetting('sslcommerz_store_password') ?: config('services.sslcommerz.store_password')
        );

        return view('admin.settings', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_logo' => ['nullable', 'image', 'max:2048'],
            'contact_email' => ['required', 'email'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'contact_map_embed' => ['nullable', 'string'],
            'payment_bkash_enabled' => ['nullable', 'boolean'],
            'payment_nagad_enabled' => ['nullable', 'boolean'],
            'payment_rocket_enabled' => ['nullable', 'boolean'],
            'payment_card_enabled' => ['nullable', 'boolean'],
            'shurjopay_username' => ['nullable', 'string', 'max:120'],
            'shurjopay_password' => ['nullable', 'string', 'max:255'],
            'shurjopay_store_id' => ['nullable', 'string', 'max:120'],
            'shurjopay_sandbox' => ['nullable', 'boolean'],
            'sslcommerz_store_id' => ['nullable', 'string', 'max:120'],
            'sslcommerz_store_password' => ['nullable', 'string', 'max:255'],
            'mail_driver' => ['required', 'string', 'in:smtp,sendmail,log,array,mailgun,ses,postmark,failover,roundrobin'],
            'mail_host' => ['nullable', 'string', 'max:120'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_username' => ['nullable', 'string', 'max:120'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'system_currency' => ['required', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'system_timezone' => ['required', 'timezone'],
            'maintenance_mode' => ['nullable', 'boolean'],
        ]);

        $existingLogo = getSetting('site_logo');

        if ($request->hasFile('site_logo')) {
            $path = $request->file('site_logo')->store('settings', 'public');
            $data['site_logo'] = $path;
        }

        $settings = [
            'site_name' => $data['site_name'],
            'site_logo' => $data['site_logo'] ?? $existingLogo,
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'] ?? null,
            'contact_address' => $data['contact_address'] ?? null,
            'contact_map_embed' => $data['contact_map_embed'] ?? null,
            'payment_bkash_enabled' => $request->boolean('payment_bkash_enabled'),
            'payment_nagad_enabled' => $request->boolean('payment_nagad_enabled'),
            'payment_rocket_enabled' => $request->boolean('payment_rocket_enabled'),
            'payment_card_enabled' => $request->boolean('payment_card_enabled'),
            'shurjopay_username' => $data['shurjopay_username'] ?? null,
            'shurjopay_password' => $data['shurjopay_password'] ?? null,
            'shurjopay_store_id' => $data['shurjopay_store_id'] ?? null,
            'shurjopay_sandbox' => $request->boolean('shurjopay_sandbox'),
            'sslcommerz_store_id' => $data['sslcommerz_store_id'] ?? null,
            'sslcommerz_store_password' => $data['sslcommerz_store_password'] ?? null,
            'mail_driver' => $data['mail_driver'],
            'mail_host' => $data['mail_host'] ?? null,
            'mail_port' => $data['mail_port'] ?? null,
            'mail_username' => $data['mail_username'] ?? null,
            'mail_password' => $data['mail_password'] ?? null,
            'system_currency' => strtoupper($data['system_currency']),
            'system_timezone' => $data['system_timezone'],
            'maintenance_mode' => $request->boolean('maintenance_mode'),
        ];

        foreach ($settings as $key => $value) {
            if (in_array($key, self::SECRET_SETTINGS, true)) {
                if (!filled($value)) {
                    continue;
                }

                $value = Crypt::encryptString($value);
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : $value]
            );
        }

        Cache::forget('settings.cache');

        return redirect()
            ->route('admin.settings')
            ->with('success', 'Settings updated successfully.');
    }
}
