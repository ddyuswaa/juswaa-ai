<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    public const string DEFAULT_TITLE = 'New Chat';

    protected $fillable = [
        'user_id',
        'session_id',
        'title',
    ];

    public function messages()
    {
        return $this->hasMany(Message::class);
    }
    //
}
