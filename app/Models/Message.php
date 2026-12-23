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
    ];

    protected $touches = ['conversation']; // updates the chat's updated_at


    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }
    //
}
