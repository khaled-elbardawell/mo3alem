<?php

namespace App\Console\Commands\Teacher;

use App\Models\TypingChallenge;
use App\Services\Teacher\TypingChallengeService;
use Illuminate\Console\Command;

class ExpireTypingChallenges extends Command
{
    protected $signature = 'typing:expire';

    protected $description = 'Close typing courses whose end date has passed';

    public function handle(TypingChallengeService $service): int
    {
        TypingChallenge::where('status', 'published')->where('closes_at', '<=', now('UTC')->format('Y-m-d H:i:s.u'))
            ->chunkById(100, function ($challenges) use ($service): void {
                foreach ($challenges as $challenge) {
                    $service->synchronize($challenge);
                }
            });

        return self::SUCCESS;
    }
}
