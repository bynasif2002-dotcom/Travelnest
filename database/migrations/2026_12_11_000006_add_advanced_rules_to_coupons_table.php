<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->decimal('minimum_amount', 10, 2)->default(0)->after('value');
            $table->unsignedInteger('usage_limit')->nullable()->after('minimum_amount');
            $table->unsignedInteger('used_count')->default(0)->after('usage_limit');
            $table->unsignedInteger('per_user_limit')->nullable()->after('used_count');
            $table->json('package_ids')->nullable()->after('per_user_limit');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn([
                'minimum_amount',
                'usage_limit',
                'used_count',
                'per_user_limit',
                'package_ids',
            ]);
        });
    }
};
