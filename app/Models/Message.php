<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
     * Whether the stored attachment is a PDF document.
     */
    public function isPdfAttachment(): bool
    {
        return strtolower(pathinfo($this->attachment_name ?? '', PATHINFO_EXTENSION)) === 'pdf';
    }

    public function isDocumentAttachment(): bool
    {
        return $this->attachment_text !== null;
    }

    public function isAudioAttachment(): bool
    {
        return in_array(strtolower(pathinfo($this->attachment_name ?? '', PATHINFO_EXTENSION)), [
            'aac',
            'm4a',
            'mp3',
            'ogg',
            'wav',
            'webm',
        ], true);
    }
}
