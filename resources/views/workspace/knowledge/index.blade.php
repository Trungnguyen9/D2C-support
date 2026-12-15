<x-layouts.workspace title="Knowledge Base">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold text-zinc-900">Knowledge Base</h1>
        <a href="{{ route('workspace.knowledge.create') }}" class="rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">+ New Document</a>
    </div>
    <div class="mt-6 bg-white border border-zinc-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                <tr>
                    <th class="px-5 py-3 font-medium">Title</th>
                    <th class="px-5 py-3 font-medium">Source</th>
                    <th class="px-5 py-3 font-medium">Chunks</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($documents as $doc)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $doc->title }}</td>
                        <td class="px-5 py-3 font-mono text-xs uppercase text-zinc-500">{{ $doc->source_type }}</td>
                        <td class="px-5 py-3">{{ $doc->chunks_count }}</td>
                        <td class="px-5 py-3"><x-ui.badge :status="$doc->status" /></td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('workspace.knowledge.edit', $doc) }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-zinc-500">No knowledge documents yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $documents->links() }}</div>
</x-layouts.workspace>

