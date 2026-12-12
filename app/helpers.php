<?php

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

if (!function_exists('getSetting')) {
	function getSetting(string $key, $default = null)
	{
		try {
			$settings = Cache::remember('settings.cache', 3600, function () {
				return Setting::query()->pluck('value', 'key')->toArray();
			});
			$value = $settings[$key] ?? $default;

			if ($value !== $default && in_array(
				$key,
				['mail_password', 'shurjopay_password', 'sslcommerz_store_password'],
				true
			)) {
				try {
					return Crypt::decryptString($value);
				} catch (DecryptException) {
					return $value;
				}
			}

			return $value;
		} catch (\Throwable $exception) {
			Log::warning('Unable to load application setting.', [
				'exception' => $exception,
			]);

			return $default;
		}
	}
}
