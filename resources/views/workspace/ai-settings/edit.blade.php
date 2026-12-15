<x-layouts.workspace title="AI Settings">
    <h1 class="text-xl font-semibold text-zinc-900">AI Assistant Configuration</h1>
    <form method="POST" action="{{ route('workspace.ai-settings.update') }}" class="mt-6 bg-white border border-zinc-200 rounded-lg p-6 space-y-4 max-w-2xl">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-zinc-700">Assistant Name</label>
                <input type="text" name="assistant_name" value="{{ old('assistant_name', $config->assistant_name) }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-700">Tone</label>
                <select name="tone" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    @foreach (['friendly_professional' => 'Friendly & Professional', 'concise_direct' => 'Concise & Direct', 'warm_consultative' => 'Warm & Consultative'] as $val => $lbl)
                        <option value="{{ $val }}" @selected(old('tone', $config->tone) === $val)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-zinc-700">Custom Business Instructions</label>
            <textarea name="system_prompt" rows="5" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">{{ old('system_prompt', $config->system_prompt) }}</textarea>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-zinc-700">Temperature (0.0 – 1.0)</label>
                <input type="number" step="0.1" min="0" max="1" name="temperature" value="{{ old('temperature', $config->temperature) }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-700">Context Message Window</label>
                <input type="number" min="2" max="30" name="max_context_messages" value="{{ old('max_context_messages', $config->max_context_messages) }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex gap-6 pt-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $config->is_enabled))>
                <span>Enable AI Auto-Reply</span>
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="auto_handoff_enabled" value="1" @checked(old('auto_handoff_enabled', $config->auto_handoff_enabled))>
                <span>Enable Auto Human Handoff</span>
            </label>
        </div>
        <button type="submit" class="rounded-md bg-[#0F4C5C] px-5 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">Save Configuration</button>
    </form>
</x-layouts.workspace>

