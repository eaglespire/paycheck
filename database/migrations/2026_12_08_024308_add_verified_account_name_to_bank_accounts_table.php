<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The name the bank holds for the account, as Paystack returned it. Kept apart
     * from account_name, which is our own label and can be renamed.
     */
    public function up(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->string('verified_account_name')->nullable()->after('account_name');
            $table->timestamp('name_verified_at')->nullable()->after('verified_account_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn(['verified_account_name', 'name_verified_at']);
        });
    }
};
