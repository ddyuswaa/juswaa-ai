<?php


/**
 * Defines the message Eloquent model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'image_path',
        'attachment_name',
        'attachment_text',
    ];

    protected $touches = ['conversation']; // updates the chat's updated_at

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return HasMany<MessageAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class)->orderBy('id');
    }

    /**
     * All attachments of this message. Messages saved before the attachments
     * table existed fall back to the old columns on the message row.
     *
     * @return Collection<int, MessageAttachment>
     */
    public function attachmentItems(): Collection
    {
        $items = $this->relationLoaded('attachments')
            ? $this->attachments
            : $this->attachments()->get();

        if ($items->isNotEmpty()) {
            return $items;
        }

        if ($this->image_path === null && $this->attachment_name === null && $this->attachment_text === null) {
            return new Collection;
        }

        return new Collection([new MessageAttachment([
            'path' => $this->image_path,
            'name' => $this->attachment_name,
            'text' => $this->attachment_text,
        ])]);
    }

    /**
     * Whether the first stored attachment is a PDF document.
     */
    public function isPdfAttachment(): bool
    {
        return $this->attachmentItems()->first()?->extension() === 'pdf';
    }

    public function isDocumentAttachment(): bool
    {
        return $this->attachmentItems()->first()?->isDocument() ?? false;
    }

    public function isAudioAttachment(): bool
    {
        return $this->attachmentItems()->first()?->isAudio() ?? false;
    }
}
