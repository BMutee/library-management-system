<?php

namespace App\Providers;

use App\BusinessIdentity\BusinessAccess;
use App\BusinessIdentity\RestrictedStaffVerifier;
use App\BusinessIdentity\StaffVerifier;
use App\Infrastructure\BusinessDatabase\BusinessCredentialProvider;
use App\Infrastructure\BusinessDatabase\BusinessDatabaseConfig;
use App\Infrastructure\BusinessDatabase\LocalCredentialProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Laravel merges framework connection defaults into config/database.php.
        $sqlite = config('database.connections.sqlite');
        if (config('database.default') !== 'sqlite' || $sqlite['driver'] !== 'sqlite' || ! empty($sqlite['url'])) {
            throw new \LogicException('Only SQLite is permitted for framework storage.');
        }
        config(['database.connections' => ['sqlite' => $sqlite]]);
        $this->app->bind(StaffVerifier::class, RestrictedStaffVerifier::class);
        $this->app->bind(BusinessDatabaseConfig::class,
            fn () => new BusinessDatabaseConfig(config('business')));
        $this->app->bind(BusinessCredentialProvider::class,
            fn () => new LocalCredentialProvider);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Gate::define('business', [BusinessAccess::class, 'allows']);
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
