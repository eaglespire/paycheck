<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Record what reading a statement found, and which AI model read it at
     * what cost, so models can be compared on real statements.
     */
    public function up(): void
    {
        Schema::table('uploads', function (Blueprint $table) {
            $table->json('reading_summary')->nullable()->after('closing_balance_kobo');
            $table->string('ai_model', 60)->nullable()->after('reading_summary');
            $table->unsignedInteger('ai_input_tokens')->nullable()->after('ai_model');
            $table->unsignedInteger('ai_output_tokens')->nullable()->after('ai_input_tokens');
            $table->index(['business_id', 'type', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uploads', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'type', 'created_at']);
            $table->dropColumn(['reading_summary', 'ai_model', 'ai_input_tokens', 'ai_output_tokens']);
        });
    }
};
