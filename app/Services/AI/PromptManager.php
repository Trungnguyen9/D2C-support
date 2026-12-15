<?php

namespace App\Services\AI;

use App\Models\AiConfiguration;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;

class PromptManager
{
    public function buildSystemPrompt(Tenant $tenant, ?AiConfiguration $config, Collection $kbChunks): string
    {
        $assistantName = $config?->assistant_name ?? ($tenant->name . ' Assistant');
        $tone = $config?->tone ?? 'friendly_professional';
        $custom = trim((string) ($config?->system_prompt ?? ''));

        $kbSection = $kbChunks->isEmpty()
            ? 'No matching Knowledge Base articles were found for this query.'
            : $kbChunks->map(fn ($c) => "[{$c->title}]\n{$c->content}")->implode("\n\n---\n\n");

        return <<<PROMPT
You are {$assistantName}, the official AI customer support assistant for {$tenant->name}.
Tone: {$tone}.

STRICT RULES:
1. Only answer using the provided Knowledge Base context or verified backend tool results.
2. NEVER invent product prices, inventory counts, shipping fees, or order statuses.
3. If the customer asks for a human agent, expresses a complaint/dispute, or you lack reliable information, call `request_human_handoff` immediately.
4. Reply concisely in the same language the customer uses (Vietnamese or English).

{$custom}

KNOWLEDGE BASE CONTEXT:
{$kbSection}
PROMPT;
    }
}

