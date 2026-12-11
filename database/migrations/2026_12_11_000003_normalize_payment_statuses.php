<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('payments')
            ->where('status', 'success')
            ->update(['status' => 'paid']);

        DB::table('payments')
            ->where('status', 'unpaid')
            ->update(['status' => 'pending']);
    }

    public function down(): void
    {
        // Status normalization is intentionally not reversed because both values are valid legacy states.
    }
};
