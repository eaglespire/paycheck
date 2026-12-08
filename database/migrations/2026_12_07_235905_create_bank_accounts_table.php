<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * "bank" is a key from config/banks.php. A deleted account is soft deleted
     * and restored if it is added again, so the unique rule still holds.
     */
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('bank', 50);
            $table->string('account_name');
            $table->string('account_number', 10);
            $table->char('currency', 3)->default('NGN');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['business_id', 'bank', 'account_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
