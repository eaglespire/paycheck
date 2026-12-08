<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * amount_kobo is always positive; "direction" gives the sign. The
     * fingerprint is deliberately not unique: two genuine sales can look
     * identical, so likely duplicates are flagged for review, never dropped.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('upload_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 10);
            $table->unsignedBigInteger('amount_kobo');
            $table->bigInteger('balance_after_kobo')->nullable();
            $table->date('transacted_on');
            $table->date('value_date')->nullable();
            $table->text('narration');
            $table->string('reference')->nullable();
            $table->string('counterparty_name')->nullable();
            $table->string('source', 20);
            $table->char('fingerprint', 64);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_id', 'transacted_on']);
            $table->index(['bank_account_id', 'transacted_on']);
            $table->index(['bank_account_id', 'fingerprint']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
