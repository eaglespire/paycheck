<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paystack can only look up account names at banks that support transfers.
     */
    public function up(): void
    {
        Schema::table('banks', function (Blueprint $table) {
            $table->boolean('supports_transfer')->default(true)->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banks', function (Blueprint $table) {
            $table->dropColumn('supports_transfer');
        });
    }
};
