<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageAttachment extends Model
{
    /** Extensions that are shown as an audio player. */
    private const array AUDIO_EXTENSIONS = ['aac', 'm4a', 'mp3', 'ogg', 'wav', 'webm'];

    /** Extensions that are shown as an inline image. */
    private const array IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    protected $fillable = [
        'message_id',
        'path',
        'name',
        'text',
    ];

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function extension(): string
    {
        $source = $this->name ?: (string) $this->path;

        return strtolower(pathinfo($source, PATHINFO_EXTENSION));
    }

    public function isAudio(): bool
    {
        return in_array($this->extension(), self::AUDIO_EXTENSIONS, true);
    }

    public function isImage(): bool
    {
        return in_array($this->extension(), self::IMAGE_EXTENSIONS, true);
    }

    public function isDocument(): bool
    {
        return ! $this->isAudio() && ! $this->isImage();
    }
}
