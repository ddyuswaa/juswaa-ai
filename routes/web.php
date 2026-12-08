<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    $conversation = Conversation::create([
        'user_id' => (string) Str::uuid(),
        'session_id' => session()->getId(),
    ]);

    return redirect()->route('chats.show', $conversation);
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::view('settings/custom-instructions', 'settings.custom-instructions')
    ->middleware(['auth'])
    ->name('settings.custom-instructions');

Route::get('/chats', fn() => view('chats.index', [
    'conversations' => Conversation::where('session_id', session()->getId())->latest()->get(),
]))->name('chats.index');

Route::post('/chats', function () {
    $conversation = Conversation::create([
        'user_id' => (string) Str::uuid(),
        'session_id' => session()->getId(),
    ]);

    return redirect()->route('chats.show', $conversation);
})->name('chats.store');

Route::get('/chats/{conversation}', function (Conversation $conversation) {
    abort_unless($conversation->session_id === session()->getId(), 404);

    return view('chats.show', ['conversation' => $conversation]);
})->name('chats.show');

require __DIR__ . '/auth.php';
