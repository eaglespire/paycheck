<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->string('type', 20);
            $table->string('name');
            $table->string('rc_number', 20)->nullable();
            $table->string('tin', 20)->nullable();
            $table->boolean('is_professional_services')->default(false);
            $table->unsignedTinyInteger('financial_year_start_month')->default(1);
            $table->foreignId('practice_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
