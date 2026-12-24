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
     * Whether the stored attachment is a PDF document. PDF uploads always
     * store their extracted text; images never do.
     */
    public function isPdfAttachment(): bool
    {
        return $this->attachment_text !== null;
    }
}
