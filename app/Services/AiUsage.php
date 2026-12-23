<?php

namespace App\Services;

use App\Models\User;

/**
 * Counts AI messages per day and enforces the daily limit.
 *
 * Logged-in users are counted in the users table. Guests are counted in the
 * session.
 */
class AiUsage
{
    public function hasReachedDailyLimit(?User $user): bool
    {
        return $this->usedToday($user) >= $this->dailyLimit();
    }

    public function recordMessage(?User $user): void
    {
        if ($user === null) {
            session()->put('ai_messages_date', now()->toDateString());
            session()->put('ai_messages_used', $this->usedToday(null) + 1);

            return;
        }

        $user->forceFill([
            'daily_messages_used' => $this->usedToday($user) + 1,
            'daily_messages_date' => now()->toDateString(),
        ])->save();
    }

    public function dailyLimitMessage(): string
    {
        return "You've reached today's message limit ({$this->dailyLimit()} per day). Please come back tomorrow.";
    }

    private function usedToday(?User $user): int
    {
        $today = now()->toDateString();

        if ($user === null) {
            if (session()->get('ai_messages_date') !== $today) {
                return 0;
            }

            return (int) session()->get('ai_messages_used', 0);
        }

        if ($user->daily_messages_date === null || $user->daily_messages_date->toDateString() !== $today) {
            return 0;
        }

        return (int) $user->daily_messages_used;
    }

    private function dailyLimit(): int
    {
        return (int) config('services.ai.daily_limit', 20);
    }
}
