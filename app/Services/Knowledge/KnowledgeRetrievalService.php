<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeChunk;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class KnowledgeRetrievalService
{
    public function search(int $tenantId, string $query, int $limit = 4): Collection
    {
        $clean = trim($query);
        if ($clean === '') {
            return new Collection();
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $fulltext = KnowledgeChunk::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('is_published', true)
                ->whereRaw('MATCH(title, content) AGAINST(? IN NATURAL LANGUAGE MODE)', [$clean])
                ->limit($limit)
                ->get();

            if ($fulltext->isNotEmpty()) {
                return $fulltext;
            }
        }

        // Keyword LIKE fallback (supports SQLite tests and short Vietnamese phrases)
        $tokens = collect(preg_split('/\s+/u', mb_strtolower($clean)) ?: [])
            ->filter(fn (string $t): bool => mb_strlen($t) >= 2)
            ->take(5);

        if ($tokens->isEmpty()) {
            return new Collection();
        }

        return KnowledgeChunk::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('is_published', true)
            ->where(function ($q) use ($tokens): void {
                foreach ($tokens as $token) {
                    $q->orWhere('title', 'like', "%{$token}%")
                        ->orWhere('content', 'like', "%{$token}%");
                }
            })
            ->limit($limit)
            ->get();
    }
}

