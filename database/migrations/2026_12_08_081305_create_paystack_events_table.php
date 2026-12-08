<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every signed webhook Paystack sends. Paystack retries until it gets a
     * 200, so the hash of the body is unique: a retry is stored once and
     * processed once.
     */
    public function up(): void
    {
        Schema::create('paystack_events', function (Blueprint $table) {
            $table->id();
            $table->char('payload_hash', 64)->unique();
            $table->string('event', 100)->index();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paystack_events');
    }
};
