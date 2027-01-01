<?php


/**
 * Defines the conversation Eloquent model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Conversation extends Model
{
    public const string DEFAULT_TITLE = 'New Chat';

    protected $fillable = [
        'owner_id',
        'project_id',
        'user_id',
        'session_id',
        'title',
        'saved_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'saved_at' => 'datetime',
    ];

    /**
     * The old schema required a unique UUID in user_id. Keep filling it so
     * existing databases stay valid; ownership now lives in owner_id.
     */
    protected static function booted(): void
    {
        static::creating(function (Conversation $conversation): void {
            if (empty($conversation->user_id)) {
                $conversation->user_id = (string) Str::uuid();
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
