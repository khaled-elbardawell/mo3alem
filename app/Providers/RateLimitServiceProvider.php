<?php

namespace App\Providers;

use App\Models\ApiClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerResourceCreationLimits();
        $this->registerPublicLimits();
        $this->registerTypingLimits();
        $this->registerApiLimits();
    }

    private function registerResourceCreationLimits(): void
    {
        foreach ([
            'competition-creation',
            'qr-code-creation',
            'short-link-creation',
            'certificate-creation',
            'smart-board-creation',
            'smart-board-session-creation',
        ] as $name) {
            RateLimiter::for($name, fn (Request $request): array => $this->windowLimits(
                $name,
                $request->user()?->getAuthIdentifier() ?? $request->ip(),
            ));
        }
    }

    private function registerPublicLimits(): void
    {
        foreach (['social-authentication', 'qr-redirect', 'short-link-redirect'] as $name) {
            RateLimiter::for($name, fn (Request $request): array => $this->windowLimits($name, $request->ip()));
        }

        RateLimiter::for('smart-board-session-updates', fn (Request $request): Limit => Limit::perMinute(config('general.rate_limits.smart-board-session-updates.minute'))
            ->by($request->user()?->id ?? $request->ip()));

        RateLimiter::for('smart-board-join', fn (Request $request): Limit => Limit::perMinute(config('general.rate_limits.smart-board-join.minute'))->by($request->ip()));

        foreach (['smart-board-polling', 'smart-board-responses'] as $name) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute(config("general.rate_limits.{$name}.minute"))
                ->by($request->ip().':'.(string) $request->route('smartBoardSession')));
        }
    }

    private function registerTypingLimits(): void
    {
        RateLimiter::for('typing-creation', fn (Request $request): array => [
            Limit::perMinute(config('general.rate_limits.typing-creation.minute'))->by((string) $request->user()->id),
            Limit::perDay(config('general.rate_limits.typing-creation.day'))->by('day:'.$request->user()->id),
        ]);

        RateLimiter::for('typing-entry', fn (Request $request): array => [
            Limit::perMinute(config('general.rate_limits.typing-entry.session'))->by('session:'.$request->session()->getId()),
            Limit::perMinute(config('general.rate_limits.typing-entry.network'))->by('network:'.$request->ip()),
        ]);

        RateLimiter::for('typing-actions', fn (Request $request): Limit => Limit::perMinute(config('general.rate_limits.typing-actions.minute'))->by($request->session()->getId()));
    }

    private function registerApiLimits(): void
    {
        RateLimiter::for('trusted-user-creation', function (Request $request): array {
            $identifier = $request->user() instanceof ApiClient
                ? $request->user()->getAuthIdentifier()
                : $request->ip();

            return $this->windowLimits('trusted-user-creation', 'api-client:'.$identifier);
        });
    }

    /**
     * Preserve distinct cache keys for each time window and caller.
     *
     * @return list<Limit>
     */
    private function windowLimits(string $name, int|string|null $identifier): array
    {
        $limits = [];

        foreach (config("general.rate_limits.{$name}") as $window => $attempts) {
            $limit = match ($window) {
                'minute' => Limit::perMinute($attempts),
                'hour' => Limit::perHour($attempts),
                'day' => Limit::perDay($attempts),
            };

            $limits[] = $limit->by($window.':'.$identifier);
        }

        return $limits;
    }
}
