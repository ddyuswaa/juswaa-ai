<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'ai_tone', 'ai_language', 'ai_rules', 'memory_enabled', 'theme'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Mirror the database default so new, unsaved models have it.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'memory_enabled' => true,
    ];

    /** Supported AI tone values. */
    public const array AI_TONES = ['friendly', 'professional', 'casual', 'concise'];

    /** Supported AI reply languages. */
    public const array AI_LANGUAGES = ['English', 'Filipino', 'Korean'];

    /**
     * Supported UI themes and their swatch metadata.
     *
     * @var array<string, array{label: string, swatch: string, dark: bool}>
     */
    public const array THEMES = [
        'light' => ['label' => 'Light', 'swatch' => '#f5f5f4', 'dark' => false],
        'dark' => ['label' => 'Dark', 'swatch' => '#1c1917', 'dark' => true],
        'midnight' => ['label' => 'Midnight', 'swatch' => '#1e3a8a', 'dark' => true],
        'forest' => ['label' => 'Forest', 'swatch' => '#166534', 'dark' => true],
        'plum' => ['label' => 'Plum', 'swatch' => '#6b21a8', 'dark' => true],
        'ember' => ['label' => 'Ember', 'swatch' => '#9a3412', 'dark' => true],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'daily_messages_date' => 'date',
            'memory_enabled' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'owner_id');
    }

    /**
     * Attach chats created in the current guest session to this account.
     */
    public function claimGuestConversations(string $sessionId): void
    {
        Conversation::query()
            ->whereNull('owner_id')
            ->where('session_id', $sessionId)
            ->update([
                'owner_id' => $this->getKey(),
                'session_id' => null,
            ]);
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    /**
     * @return HasMany<Memory, $this>
     */
    public function memories(): HasMany
    {
        return $this->hasMany(Memory::class);
    }
}
