<?php

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $conversation = Conversation::create([
        'owner_id' => auth()->id(),
    ]);

    return redirect()->route('chats.show', $conversation);
});

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')
        ->middleware('verified')
        ->name('dashboard');

    Route::view('profile', 'profile')
        ->name('profile');

    Route::view('settings/custom-instructions', 'settings.custom-instructions')
        ->name('settings.custom-instructions');

    Route::post('/theme', function (Request $request) {
        $validated = $request->validate([
            'theme' => ['required', 'string', Rule::in(array_keys(\App\Models\User::THEMES))],
        ]);

        $request->user()->update(['theme' => $validated['theme']]);

        return response()->noContent();
    })->name('theme.update');

    Route::get('/chats', fn () => view('chats.index', [
        'conversations' => Conversation::where('owner_id', auth()->id())->latest()->get(),
    ]))->name('chats.index');

    Route::post('/chats', function () {
        $conversation = Conversation::create([
            'owner_id' => auth()->id(),
        ]);

        return redirect()->route('chats.show', $conversation);
    })->name('chats.store');

    Route::get('/chats/{conversation}', function (Conversation $conversation) {
        abort_unless((int) $conversation->owner_id === (int) auth()->id(), 403);

        return view('chats.show', ['conversation' => $conversation]);
    })->name('chats.show');

    Route::get('/chats/{conversation}/export', function (Conversation $conversation) {
        abort_unless((int) $conversation->owner_id === (int) auth()->id(), 403);

        $lines = ['# '.$conversation->title, ''];

        foreach ($conversation->messages()->orderBy('id')->get() as $message) {
            $speaker = $message->role === 'user' ? 'You' : 'Juswaa AI';
            $lines[] = '**'.$speaker.':** '.$message->content;
            $lines[] = '';
        }

        $filename = (Str::slug($conversation->title) ?: 'chat').'.md';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    })->name('chats.export');
});

require __DIR__.'/auth.php';
