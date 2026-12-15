<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\AiConfiguration;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiSettingsController extends Controller
{
    public function edit(TenantContext $context): View
    {
        $config = AiConfiguration::query()->firstOrCreate(
            ['tenant_id' => $context->id()],
            ['assistant_name' => $context->getTenant()->name . ' Assistant']
        );

        return view('workspace.ai-settings.edit', compact('config'));
    }

    public function update(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'assistant_name' => ['required', 'string', 'max:80'],
            'tone' => ['required', 'string', 'max:60'],
            'system_prompt' => ['nullable', 'string', 'max:2000'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:1'],
            'max_context_messages' => ['required', 'integer', 'min:2', 'max:30'],
            'auto_handoff_enabled' => ['nullable', 'boolean'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        AiConfiguration::query()->updateOrCreate(
            ['tenant_id' => $context->id()],
            [
                'assistant_name' => $validated['assistant_name'],
                'tone' => $validated['tone'],
                'system_prompt' => $validated['system_prompt'] ?? null,
                'temperature' => $validated['temperature'],
                'max_context_messages' => $validated['max_context_messages'],
                'auto_handoff_enabled' => (bool) ($validated['auto_handoff_enabled'] ?? false),
                'is_enabled' => (bool) ($validated['is_enabled'] ?? false),
            ]
        );

        return back()->with('success', 'AI settings saved.');
    }
}

