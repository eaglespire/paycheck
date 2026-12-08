<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Paystack plan made for each of our plans at each price, in test and
     * live mode, by "php artisan billing:sync-plans".
     */
    public function up(): void
    {
        Schema::create('paystack_plans', function (Blueprint $table) {
            $table->id();
            $table->string('plan', 30);
            $table->unsignedBigInteger('amount_kobo');
            $table->string('interval', 20);
            $table->string('mode', 4);
            $table->string('paystack_plan_code', 50)->unique();
            $table->timestamps();

            $table->unique(['plan', 'amount_kobo', 'interval', 'mode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paystack_plans');
    }
};
