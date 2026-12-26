<?php

namespace App\Services;

use App\Models\User;

/**
 * Saves and checks long-term memories for signed-in users.
 */
class MemoryManager
{
    /** Maximum number of memories kept for one user. */
    public const int MAX_MEMORIES = 50;

    /** Maximum number of characters kept in one memory. */
    public const int MAX_LENGTH = 200;

    /** Words and numbers that must never be stored as a memory. */
    private const string SENSITIVE_PATTERN = '/\b(passwords?|passcodes?|passwd|pwd|pin|otp|security code|cvv|cvc|credit card|debit card|card number|bank account|account number|routing number|ssn|social security|national id|id number|student number|employee number|passport|licen[cs]e number|health|medical|medicine|medication|prescription|diagnos[ie]s|diagnosed|illness|disease|symptom|allerg(?:y|ies|ic)|blood (?:type|pressure)|disability|therapy|therapist|mental health|depression|anxiety|pregnan\w*|diabetes|asthma|cancer|hiv|hospital|clinic|surgery|vaccine|insurance)\b|\b\d{6,}\b/i';

    /**
     * Save a memory when the user clearly asks for one or approves a suggestion.
     * Returns a short notice for the user, or null when the message asks for nothing.
     */
    public function rememberFromMessage(User $user, string $message, string $previousAssistantReply = ''): ?string
    {
        $fact = $this->requestedFact($message);

        if ($fact === null && $this->isApproval($message)) {
            $fact = $this->suggestedFact($previousAssistantReply);
        }

        if ($fact === null) {
            return null;
        }

        return $this->remember($user, $fact);
    }

    /**
     * Save one memory and return a short message that says what happened.
     */
    public function remember(User $user, string $fact): string
    {
        if (! $user->memory_enabled) {
            return 'Memory is off. Turn it on in Settings to save memories.';
        }

        $fact = $this->clean($fact);

        if ($fact === '') {
            return 'Nothing was saved. Say what you want me to remember.';
        }

        if ($this->isSensitive($fact)) {
            return 'That was not saved. Memories never store passwords, ID numbers, payment details, or health information.';
        }

        if ($this->isDuplicate($user, $fact)) {
            return 'That is already in your memories.';
        }

        if ($user->memories()->count() >= self::MAX_MEMORIES) {
            return 'Memory is full. Delete some memories in Settings to add more.';
        }

        $user->memories()->create(['content' => $fact]);

        return 'Saved to memory.';
    }

    /**
     * Read a new fact from a clear request such as "remember that I study Laravel".
     */
    private function requestedFact(string $message): ?string
    {
        $pattern = '/^(?:(?:please|hey|ok|okay|can you|could you|would you)\s+)*remember(?:\s+that|\s+this)?\s*[:,]?\s*(.+)$/isu';

        if (preg_match($pattern, trim($message), $match) !== 1) {
            return null;
        }

        $fact = $this->clean($match[1]);

        return $fact === '' ? null : $fact;
    }

    /**
     * Whether the message clearly agrees to save a suggested memory.
     */
    private function isApproval(string $message): bool
    {
        $normalized = mb_strtolower(trim($message));
        $normalized = trim((string) preg_replace('/\s+/u', ' ', $normalized), ' .,!?:;)(');

        return in_array($normalized, [
            'yes', 'yes please', 'sure', 'ok', 'okay',
            'remember it', 'yes remember it', 'yes please remember it', 'please remember it',
            'save it', 'yes save it', 'yes please save it', 'please save it',
        ], true);
    }

    /**
     * Read the fact from the assistant's suggestion question.
     */
    private function suggestedFact(string $assistantReply): ?string
    {
        if (preg_match('/do you want me to remember\s*\**\s*:\s*\**\s*([^\n?]+)/i', $assistantReply, $match) !== 1) {
            return null;
        }

        $fact = $this->clean(trim($match[1], " \t\n\r\0\x0B*_\"'`"));

        return $fact === '' ? null : $fact;
    }

    /**
     * Whether the user already has this memory, ignoring case. One memory can be skipped.
     */
    public function isDuplicate(User $user, string $fact, ?int $ignoreId = null): bool
    {
        $needle = mb_strtolower($fact);

        return $user->memories()
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('content')
            ->contains(fn ($content): bool => mb_strtolower(trim((string) $content)) === $needle);
    }

    /**
     * Whether the text looks like a password, ID number, payment detail, or health information.
     */
    public function isSensitive(string $content): bool
    {
        return preg_match(self::SENSITIVE_PATTERN, $content) === 1;
    }

    /**
     * Remove extra spaces and end punctuation, and cap the length.
     */
    public function clean(string $fact): string
    {
        $fact = trim((string) preg_replace('/\s+/u', ' ', $fact));
        $fact = rtrim($fact, " \t\n\r\0\x0B.!?");

        return mb_substr($fact, 0, self::MAX_LENGTH);
    }
}
