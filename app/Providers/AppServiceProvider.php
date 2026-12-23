<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\User;
use App\Policies\EmployeePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::define('admin', fn (User $user): bool => $user->isActive() && $user->isAdmin());

        // Our layout uses Bootstrap 5, so pagination should too.
        Paginator::useBootstrapFive();

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(5)->by(Str::transliterate($email.'|'.$request->ip())),
                Limit::perMinute(30)->by($request->ip()),
            ];
        });

        RateLimiter::for('password-reset', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(3)->by(Str::transliterate($email.'|'.$request->ip())),
                Limit::perMinute(15)->by($request->ip()),
            ];
        });
    }
}
