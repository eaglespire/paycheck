<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * One subscription per business. Card details are limited to the brand,
     * last four digits and expiry; Paystack's reusable card code and email
     * token are encrypted by the model.
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->foreignId('business_id')->unique()->constrained()->restrictOnDelete();
            $table->string('plan', 30)->nullable();
            $table->string('next_plan', 30)->nullable();
            $table->string('status', 20)->index();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('trial_reminder_sent_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('paystack_customer_code', 50)->nullable();
            $table->string('paystack_subscription_code', 50)->nullable()->unique();
            $table->text('paystack_email_token')->nullable();
            $table->text('paystack_authorization_code')->nullable();
            $table->string('card_brand', 30)->nullable();
            $table->char('card_last4', 4)->nullable();
            $table->string('card_expires', 7)->nullable();
            $table->timestamps();
        });

        $this->openSubscriptionsForExistingBusinesses();
    }

    /**
     * Give each existing business a subscription: a trial from when it was
     * created if it was its owner's first business, otherwise none.
     */
    private function openSubscriptionsForExistingBusinesses(): void
    {
        $ownerships = DB::table('business_user')
            ->join('businesses', 'businesses.id', '=', 'business_user.business_id')
            ->where('business_user.role', 'owner')
            ->orderBy('businesses.id')
            ->get(['businesses.id', 'businesses.created_at', 'business_user.user_id']);

        $ownersSeen = [];

        foreach ($ownerships as $ownership) {
            $isFirst = ! isset($ownersSeen[$ownership->user_id]);
            $ownersSeen[$ownership->user_id] = true;

            DB::table('subscriptions')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $ownership->id,
                'status' => $isFirst ? 'trialing' : 'expired',
                'trial_ends_at' => $isFirst ? Carbon::parse($ownership->created_at)->addDays(14) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
