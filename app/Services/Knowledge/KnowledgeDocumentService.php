<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class KnowledgeDocumentService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TextExtractionService $extractor,
        private readonly ChunkingService $chunker,
    ) {}

    public function create(array $data, ?UploadedFile $file = null): KnowledgeDocument
    {
        $tenantId = $this->tenantContext->id();
        $sourceType = 'manual';
        $filePath = null;
        $rawContent = (string) ($data['raw_content'] ?? '');

        if ($file !== null) {
            $extracted = $this->extractor->extract($file);
            $sourceType = $extracted['source_type'];
            $rawContent = $extracted['content'];
            $filePath = $file->store("tenants/{$tenantId}/knowledge", 'local');
        }

        $isPublished = (bool) ($data['is_published'] ?? false);

        return DB::transaction(function () use ($tenantId, $data, $sourceType, $filePath, $rawContent, $isPublished): KnowledgeDocument {
            $document = KnowledgeDocument::create([
                'tenant_id' => $tenantId,
                'knowledge_category_id' => $data['knowledge_category_id'] ?? null,
                'title' => $data['title'],
                'source_type' => $sourceType,
                'file_path' => $filePath,
                'raw_content' => $rawContent,
                'status' => $isPublished ? 'published' : 'draft',
                'is_published' => $isPublished,
                'last_indexed_at' => now(),
            ]);

            $this->reindexDocument($document);

            return $document;
        });
    }

    public function update(KnowledgeDocument $document, array $data): KnowledgeDocument
    {
        $isPublished = (bool) ($data['is_published'] ?? false);

        return DB::transaction(function () use ($document, $data, $isPublished): KnowledgeDocument {
            $document->update([
                'knowledge_category_id' => $data['knowledge_category_id'] ?? null,
                'title' => $data['title'],
                'raw_content' => $data['raw_content'],
                'status' => $isPublished ? 'published' : 'draft',
                'is_published' => $isPublished,
                'last_indexed_at' => now(),
            ]);

            $this->reindexDocument($document);

            return $document;
        });
    }

    public function reindexDocument(KnowledgeDocument $document): void
    {
        KnowledgeChunk::withoutGlobalScope('tenant')
            ->where('tenant_id', $document->tenant_id)
            ->where('knowledge_document_id', $document->id)
            ->delete();

        $chunks = $this->chunker->chunk($document->raw_content);
        foreach ($chunks as $index => $content) {
            KnowledgeChunk::create([
                'tenant_id' => $document->tenant_id,
                'knowledge_document_id' => $document->id,
                'chunk_index' => $index,
                'title' => $document->title,
                'content' => $content,
                'is_published' => $document->is_published,
                'created_at' => now(),
            ]);
        }
    }
}

