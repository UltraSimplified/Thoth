<?php

namespace App\Providers;

use App\CelticCrossPosition;
use App\Services\MemberDeck;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request, so every card on a page shares the member's notes and scan tokens from one query.
        $this->app->scoped(MemberDeck::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->bindRouteParameters();
    }

    /**
     * Route parameters Laravel cannot bind on its own. Its implicit enum binding takes only string-backed enums,
     * so a spread's {position} is bound here: a number from 1 to 10, anything else a 404.
     */
    protected function bindRouteParameters(): void
    {
        Route::bind('position', fn (string $value): CelticCrossPosition => CelticCrossPosition::tryFrom((int) $value) ?? abort(404));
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
