<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class RuntimeSettings
{
    public function apply(): void
    {
        $sandboxSetting = getSetting('shurjopay_sandbox');
        config([
            'app.name' => getSetting('site_name', config('app.name')),
            'app.currency' => getSetting('system_currency', config('app.currency', 'BDT')),
        ]);

        $timezone = getSetting('system_timezone', config('app.timezone'));
        if (in_array($timezone, timezone_identifiers_list(), true)) {
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);
        } else {
            Log::warning('Invalid system timezone setting; using the configured application timezone.', [
                'timezone' => $timezone,
            ]);
        }

        $mailer = getSetting('mail_driver', config('mail.default'));
        if (!array_key_exists($mailer, config('mail.mailers', []))) {
            Log::warning('Invalid mail driver setting; using the configured default mailer.', [
                'mailer' => $mailer,
            ]);
            $mailer = config('mail.default');
        }

        $mailConfig = [
            'mail.default' => $mailer,
            'mail.mailers.smtp.host' => getSetting('mail_host') ?: config('mail.mailers.smtp.host'),
            'mail.mailers.smtp.port' => getSetting('mail_port') ?: config('mail.mailers.smtp.port'),
            'mail.mailers.smtp.username' => getSetting('mail_username') ?: config('mail.mailers.smtp.username'),
            'mail.mailers.smtp.password' => getSetting('mail_password') ?: config('mail.mailers.smtp.password'),
            'mail.from.address' => getSetting('contact_email', config('mail.from.address')),
            'mail.from.name' => getSetting('site_name', config('mail.from.name')),
        ];
        $mailConfigChanged = false;
        foreach ($mailConfig as $key => $value) {
            if (config($key) !== $value) {
                $mailConfigChanged = true;
                config([$key => $value]);
            }
        }
        if ($mailConfigChanged) {
            Mail::purge();
        }

        config([
            'services.shurjopay.username' => getSetting(
                'shurjopay_username',
                config('services.shurjopay.username')
            ),
            'services.shurjopay.password' => getSetting(
                'shurjopay_password',
                config('services.shurjopay.password')
            ),
            'services.shurjopay.store_id' => getSetting(
                'shurjopay_store_id',
                config('services.shurjopay.store_id')
            ),
            'services.shurjopay.sandbox' => $sandboxSetting === null
                ? config('services.shurjopay.sandbox', true)
                : filter_var($sandboxSetting, FILTER_VALIDATE_BOOLEAN),
            'services.sslcommerz.store_id' => getSetting(
                'sslcommerz_store_id',
                config('services.sslcommerz.store_id')
            ),
            'services.sslcommerz.store_password' => getSetting(
                'sslcommerz_store_password',
                config('services.sslcommerz.store_password')
            ),
        ]);
    }
}
