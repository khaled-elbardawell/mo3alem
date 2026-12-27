<?php

namespace App\Providers;

use App\Actions\General\Fortify\CreateNewUser;
use App\Actions\General\Fortify\UpdateUserPassword;
use App\Actions\General\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\General\LoginResponse;
use App\Http\Responses\General\RegisterResponse;
use App\Models\User;
use App\Services\General\MetricService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(MetricService $metrics): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::loginView(fn () => view('general.auth.login'));
        Fortify::registerView(fn () => view('general.auth.register'));
        Fortify::verifyEmailView(fn () => view('general.auth.verify-email'));
        Fortify::confirmPasswordView(fn () => view('general.auth.confirm-password'));

        Fortify::authenticateUsing(function (Request $request) use ($metrics): ?User {
            $password = $request->string('password')->toString();
            $user = User::query()
                ->where('email', Str::lower($request->string(Fortify::username())->toString()))
                ->first();

            if (! $user || ! $user->isActive() || ! Hash::check($password, $user->password)) {
                return null;
            }

            $attributes = ['last_login_at' => now()];

            if (Hash::needsRehash($user->password)) {
                $attributes['password'] = Hash::make($password);
            }

            $user->forceFill($attributes)->save();
            $metrics->recordActiveUser($user);

            return $user;
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(config('general.rate_limits.login.minute'))->by($throttleKey);
        });

        RateLimiter::for('verification', function (Request $request): array {
            $identifier = $request->user()?->id ?? $request->ip();

            return [
                Limit::perMinute(config('general.rate_limits.verification.minute'))->by('minute:'.$identifier),
                Limit::perHour(config('general.rate_limits.verification.hour'))->by('hour:'.$identifier),
            ];
        });
    }
}
