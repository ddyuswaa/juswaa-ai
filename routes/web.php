<?php


/**
 * Registers the application's web routes.
 */

use App\Http\Controllers\ChatStreamController;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

$ownedConversations = static function () {
    return auth()->check()
        ? Conversation::where('owner_id', auth()->id())
        : Conversation::whereNull('owner_id')->where('session_id', request()->session()->getId());
};

$createConversation = static function (): Conversation {
    return Conversation::create([
        'owner_id' => auth()->id(),
        'session_id' => request()->session()->getId(),
    ]);
};

Route::get('/', function () use ($createConversation) {
    $conversation = $createConversation();

    return redirect()->route('chats.show', $conversation);
});

Route::get('/chats', function () use ($ownedConversations) {
    return view('chats.index', ['conversations' => $ownedConversations()->latest()->get()]);
})->name('chats.index');

Route::post('/chats', function () use ($createConversation) {
    return redirect()->route('chats.show', $createConversation());
})->name('chats.store');

Route::get('/chats/{conversation}', function (Conversation $conversation) use ($ownedConversations) {
    abort_unless($ownedConversations()->whereKey($conversation->id)->exists(), 403);

    return view('chats.show', ['conversation' => $conversation]);
})->name('chats.show');

Route::post('/chats/{conversation}/stream', ChatStreamController::class)
    ->middleware('throttle:10,1')
    ->name('chats.stream');

Route::get('/chats/{conversation}/export', function (Conversation $conversation) use ($ownedConversations) {
    abort_unless($ownedConversations()->whereKey($conversation->id)->exists(), 403);

    $lines = ['# '.$conversation->title, ''];

    foreach ($conversation->messages()->orderBy('id')->get() as $message) {
        $speaker = $message->role === 'user' ? 'You' : 'Ddyuswaa';
        $lines[] = '**'.$speaker.':** '.$message->content;
        $lines[] = '';
    }

    $filename = (Str::slug($conversation->title) ?: 'chat').'.md';

    return response(implode("\n", $lines), 200, [
        'Content-Type' => 'text/markdown; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="'.$filename.'"',
    ]);
})->name('chats.export');

Route::get('/chats/{conversation}/messages/{message}/image/{attachment?}', function (Conversation $conversation, Message $message, ?MessageAttachment $attachment = null) use ($ownedConversations) {
    abort_unless($ownedConversations()->whereKey($conversation->id)->exists(), 403);
    abort_unless($message->conversation_id === $conversation->id, 404);

    $path = $message->image_path;

    if ($attachment !== null) {
        abort_unless((int) $attachment->message_id === (int) $message->id, 404);
        $path = $attachment->path;
    }

    abort_unless($path !== null, 404);

    return Storage::disk('local')->response($path);
})->name('chats.messages.image');

Route::middleware(['auth'])->group(function (): void {
    Route::view('dashboard', 'dashboard')->middleware('verified')->name('dashboard');
    Route::view('profile', 'profile')->name('profile');
    Route::view('settings/custom-instructions', 'settings.custom-instructions')->name('settings.custom-instructions');
    Route::view('settings/memory', 'settings.memory')->name('settings.memory');
    Route::view('projects', 'projects.index')->name('projects.index');

    Route::post('/projects/{project}/chats', function (Project $project) {
        abort_unless((int) $project->owner_id === (int) auth()->id(), 403);

        $conversation = Conversation::create([
            'owner_id' => auth()->id(),
            'project_id' => $project->id,
            'session_id' => request()->session()->getId(),
        ]);

        return redirect()->route('chats.show', $conversation);
    })->name('projects.chats.store');

    Route::post('/theme', function (Request $request) {
        $validated = $request->validate([
            'theme' => ['required', 'string', Rule::in(array_keys(User::THEMES))],
        ]);

        $request->user()->update(['theme' => $validated['theme']]);

        return response()->noContent();
    })->name('theme.update');
});

require __DIR__.'/auth.php';
