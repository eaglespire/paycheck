<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Filled from Paystack's bank list by "php artisan banks:sync". The slug
     * is the key: CBN codes are not unique (Zenith NGN and USD share 057).
     * Banks are never deleted, only marked inactive, so old accounts keep them.
     */
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('name');
            $table->string('code', 20)->index();
            $table->char('currency', 3)->default('NGN');
            $table->unsignedInteger('paystack_id')->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banks');
    }
};
