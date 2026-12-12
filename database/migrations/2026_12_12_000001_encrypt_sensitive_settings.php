<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Encryption\DecryptException;

return new class extends Migration
{
    private const SECRET_KEYS = [
        'mail_password',
        'shurjopay_password',
        'sslcommerz_store_password',
    ];

    public function up(): void
    {
        DB::table('settings')
            ->whereIn('key', self::SECRET_KEYS)
            ->whereNotNull('value')
            ->get()
            ->each(function ($setting) {
                try {
                    Crypt::decryptString($setting->value);
                } catch (DecryptException) {
                    DB::table('settings')
                        ->where('id', $setting->id)
                        ->update(['value' => Crypt::encryptString($setting->value)]);
                }
            });

        Cache::forget('settings.cache');
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('key', self::SECRET_KEYS)
            ->whereNotNull('value')
            ->get()
            ->each(function ($setting) {
                DB::table('settings')
                    ->where('id', $setting->id)
                    ->update(['value' => Crypt::decryptString($setting->value)]);
            });

        Cache::forget('settings.cache');
    }
};
