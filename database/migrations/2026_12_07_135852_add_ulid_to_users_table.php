<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The column is added as nullable, existing users are given a ULID, and
     * only then is it made required and unique.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->ulid()->nullable()->after('id');
        });

        DB::table('users')->whereNull('ulid')->orderBy('id')->lazyById()->each(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update(['ulid' => Str::lower((string) Str::ulid())]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->ulid()->nullable(false)->unique()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['ulid']);
            $table->dropColumn('ulid');
        });
    }
};
