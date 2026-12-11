<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('refund_status')->nullable()->after('paid_at');
            $table->decimal('refunded_amount', 10, 2)->nullable()->after('refund_status');
            $table->string('refund_reference')->nullable()->after('refunded_amount');
            $table->json('refund_response')->nullable()->after('refund_reference');
            $table->timestamp('refunded_at')->nullable()->after('refund_response');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'refund_status',
                'refunded_amount',
                'refund_reference',
                'refund_response',
                'refunded_at',
            ]);
        });
    }
};
