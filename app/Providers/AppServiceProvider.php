<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Gate::define('library.access', fn (User $user): bool => in_array($user->role, [UserRole::Admin, UserRole::Librarian], true));
        Gate::define('library.admin', fn (User $user): bool => $user->role === UserRole::Admin);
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
