<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('guest_count')->default(1)->after('travel_date');
            $table->unsignedInteger('child_count')->default(0)->after('guest_count');
            $table->decimal('base_amount', 10, 2)->nullable()->after('child_count');
            $table->decimal('seasonal_adjustment', 10, 2)->default(0)->after('base_amount');
            $table->decimal('group_discount', 10, 2)->default(0)->after('seasonal_adjustment');
            $table->decimal('service_fee', 10, 2)->default(0)->after('group_discount');
            $table->decimal('tax_amount', 10, 2)->default(0)->after('service_fee');
        });

        DB::table('bookings')
            ->whereNull('base_amount')
            ->update(['base_amount' => DB::raw('amount')]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'guest_count',
                'child_count',
                'base_amount',
                'seasonal_adjustment',
                'group_discount',
                'service_fee',
                'tax_amount',
            ]);
        });
    }
};
