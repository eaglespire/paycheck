<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The bank keys used before banks came from Paystack, with the Paystack
     * bank each one maps to.
     *
     * @var array<string, array{slug: string, name: string, code: string}>
     */
    private const LEGACY_BANKS = [
        'gtbank' => ['slug' => 'guaranty-trust-bank', 'name' => 'Guaranty Trust Bank', 'code' => '058'],
        'access' => ['slug' => 'access-bank', 'name' => 'Access Bank', 'code' => '044'],
        'zenith' => ['slug' => 'zenith-bank', 'name' => 'Zenith Bank', 'code' => '057'],
        'first_bank' => ['slug' => 'first-bank-of-nigeria', 'name' => 'First Bank of Nigeria', 'code' => '011'],
        'uba' => ['slug' => 'united-bank-for-africa', 'name' => 'United Bank For Africa', 'code' => '033'],
        'moniepoint' => ['slug' => 'moniepoint-mfb-ng', 'name' => 'Moniepoint MFB', 'code' => '50515'],
        'opay' => ['slug' => 'paycom', 'name' => 'OPay Digital Services Limited (OPay)', 'code' => '999992'],
        'kuda' => ['slug' => 'kuda-bank', 'name' => 'Kuda Bank', 'code' => '50211'],
    ];

    /**
     * Run the migrations.
     *
     * Existing accounts are linked to their bank first. The bank rows created
     * here are filled in properly by the next "banks:sync".
     */
    public function up(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->foreignId('bank_id')->nullable()->after('business_id')->constrained()->restrictOnDelete();
        });

        foreach (DB::table('bank_accounts')->distinct()->pluck('bank') as $legacyKey) {
            $bank = self::LEGACY_BANKS[$legacyKey] ?? ['slug' => $legacyKey, 'name' => $legacyKey, 'code' => ''];

            DB::table('banks')->insertOrIgnore([
                ...$bank,
                'currency' => 'NGN',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('bank_accounts')
                ->where('bank', $legacyKey)
                ->update(['bank_id' => DB::table('banks')->where('slug', $bank['slug'])->value('id')]);
        }

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->foreignId('bank_id')->nullable(false)->change();
            $table->unique(['business_id', 'bank_id', 'account_number']);
            $table->dropUnique(['business_id', 'bank', 'account_number']);
            $table->dropColumn('bank');
        });
    }

    /**
     * Reverse the migrations. Accounts get their bank's Paystack slug back as the key.
     */
    public function down(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->string('bank', 100)->default('')->after('business_id');
        });

        DB::table('bank_accounts')->update([
            'bank' => DB::raw('(select slug from banks where banks.id = bank_accounts.bank_id)'),
        ]);

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->unique(['business_id', 'bank', 'account_number']);
            $table->dropUnique(['business_id', 'bank_id', 'account_number']);
            $table->dropConstrainedForeignId('bank_id');
        });
    }
};
