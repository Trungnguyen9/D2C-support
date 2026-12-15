<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeCategory;
use App\Models\KnowledgeDocument;
use App\Services\Knowledge\KnowledgeDocumentService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KnowledgeDocumentController extends Controller
{
    public function index(): View
    {
        $documents = KnowledgeDocument::query()
            ->with('category')
            ->withCount('chunks')
            ->latest()
            ->paginate(15);

        return view('workspace.knowledge.index', compact('documents'));
    }

    public function create(): View
    {
        $categories = KnowledgeCategory::query()->orderBy('name')->get();

        return view('workspace.knowledge.form', [
            'document' => null,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request, KnowledgeDocumentService $service, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->id();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'knowledge_category_id' => ['nullable', Rule::exists('knowledge_categories', 'id')->where('tenant_id', $tenantId)],
            'raw_content' => ['required_without:document_file', 'nullable', 'string'],
            'document_file' => ['nullable', 'file', 'mimes:txt,md,pdf', 'max:5120'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $service->create($validated, $request->file('document_file'));

        return redirect()->route('workspace.knowledge.index')->with('success', 'Knowledge document saved and indexed.');
    }

    public function edit(KnowledgeDocument $knowledge): View
    {
        $categories = KnowledgeCategory::query()->orderBy('name')->get();

        return view('workspace.knowledge.form', [
            'document' => $knowledge,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, KnowledgeDocument $knowledge, KnowledgeDocumentService $service, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->id();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'knowledge_category_id' => ['nullable', Rule::exists('knowledge_categories', 'id')->where('tenant_id', $tenantId)],
            'raw_content' => ['required', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $service->update($knowledge, $validated);

        return redirect()->route('workspace.knowledge.index')->with('success', 'Knowledge document updated.');
    }

    public function destroy(KnowledgeDocument $knowledge): RedirectResponse
    {
        $knowledge->delete();

        return redirect()->route('workspace.knowledge.index')->with('success', 'Knowledge document deleted.');
    }

    public function storeCategory(Request $request, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->id();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        KnowledgeCategory::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::lower(Str::random(3)),
        ]);

        return back()->with('success', 'Knowledge category created.');
    }
}

