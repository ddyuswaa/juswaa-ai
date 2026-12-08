<section>
    <form wire:submit="save" class="space-y-6">
        <div>
            <x-input-label for="tone" value="Tone" />
            <select wire:model="tone" id="tone" class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100">
                <option value="friendly">Friendly</option>
                <option value="professional">Professional</option>
                <option value="concise">Concise</option>
                <option value="casual">Casual</option>
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('tone')" />
        </div>

        <div>
            <x-input-label for="language" value="Language" />
            <input wire:model="language" id="language" type="text" maxlength="60" placeholder="English" class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm placeholder:text-stone-400 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:placeholder:text-stone-500">
            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">For example: English, Filipino, or Spanish.</p>
            <x-input-error class="mt-2" :messages="$errors->get('language')" />
        </div>

        <div>
            <x-input-label for="rules" value="Additional rules" />
            <textarea wire:model="rules" id="rules" rows="6" maxlength="3000" placeholder="Use plain language. Give examples when they help. Ask one question at a time." class="mt-1 block w-full rounded-lg border-stone-300 bg-white text-sm text-stone-900 shadow-sm placeholder:text-stone-400 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:placeholder:text-stone-500"></textarea>
            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">Add preferences that should apply across your chats. Up to 3,000 characters.</p>
            <x-input-error class="mt-2" :messages="$errors->get('rules')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save instructions') }}</x-primary-button>
            <x-action-message on="instructions-saved">{{ __('Saved.') }}</x-action-message>
        </div>
    </form>
</section>
