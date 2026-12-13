<?php

namespace App\Providers;

use App\Models\BankAccount;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\CategorySuggester;
use App\Services\Categories\NoCategorySuggester;
use App\Services\Categories\OpenAiCategorySuggester;
use App\Services\Statements\AnthropicStatementReader;
use App\Services\Statements\OpenAiStatementReader;
use App\Services\Statements\StatementReader;
use App\View\Composers\BusinessSwitcherComposer;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StatementReader::class, fn (): StatementReader => match (config('statements.reader.driver')) {
            'openai' => new OpenAiStatementReader,
            'anthropic' => new AnthropicStatementReader,
            default => throw new InvalidArgumentException('STATEMENTS_AI_DRIVER must be openai or anthropic.'),
        });

        $this->app->bind(CategorySuggester::class, fn (): CategorySuggester => config('statements.reader.driver') === 'openai'
            ? new OpenAiCategorySuggester
            : new NoCategorySuggester);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->configureMorphMap();

        View::composer('components.business-switcher', BusinessSwitcherComposer::class);
    }

    /**
     * Limit how fast one person can send or try invitation links, look up the
     * names on bank accounts, and call Paystack through billing actions.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('invitations', fn (Request $request): Limit => Limit::perHour(config()->integer('businesses.invitations.per_hour'))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('billing', fn (Request $request): Limit => Limit::perMinute(10)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('category-suggestions', fn (Request $request): Limit => Limit::perMinute(3)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('bank-account-name-checks', fn (Request $request): Limit => Limit::perMinute(config()->integer('banks.name_checks.per_minute'))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }

    /**
     * Store short names, not class names, in polymorphic columns such as the
     * audit log's actor and subject, so renaming a class never breaks old rows.
     */
    protected function configureMorphMap(): void
    {
        Relation::morphMap([
            'user' => User::class,
            'business' => Business::class,
            'business_invitation' => BusinessInvitation::class,
            'bank_account' => BankAccount::class,
            'upload' => Upload::class,
            'transaction' => Transaction::class,
            'category' => Category::class,
            'category_rule' => CategoryRule::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
