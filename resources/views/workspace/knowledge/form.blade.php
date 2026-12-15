<x-layouts.workspace :title="$document ? 'Edit Knowledge' : 'New Knowledge'">
    <h1 class="text-xl font-semibold text-zinc-900">{{ $document ? 'Edit Document' : 'Add Knowledge Document' }}</h1>
    <form method="POST" enctype="multipart/form-data" action="{{ $document ? route('workspace.knowledge.update', $document) : route('workspace.knowledge.store') }}" class="mt-6 bg-white border border-zinc-200 rounded-lg p-6 space-y-4 max-w-3xl">
        @csrf
        @if ($document) @method('PUT') @endif
        <div>
            <label class="block text-sm font-medium text-zinc-700">Title</label>
            <input type="text" name="title" value="{{ old('title', $document?->title) }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-zinc-700">Category</label>
            <select name="knowledge_category_id" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                <option value="">General</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('knowledge_category_id', $document?->knowledge_category_id) == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        @if (!$document)
            <div>
                <label class="block text-sm font-medium text-zinc-700">Upload file (.txt, .md, .pdf — optional)</label>
                <input type="file" name="document_file" accept=".txt,.md,.pdf" class="mt-1 text-xs">
            </div>
        @endif
        <div>
            <label class="block text-sm font-medium text-zinc-700">Content</label>
            <textarea name="raw_content" rows="10" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">{{ old('raw_content', $document?->raw_content) }}</textarea>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $document?->is_published ?? true))>
            <span>Publish for AI retrieval</span>
        </label>
        <button type="submit" class="rounded-md bg-[#0F4C5C] px-5 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">Save & Index</button>
    </form>
</x-layouts.workspace>

