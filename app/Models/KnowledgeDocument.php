<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeDocument extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'knowledge_category_id',
        'title',
        'source_type',
        'file_path',
        'raw_content',
        'status',
        'is_published',
        'error_message',
        'last_indexed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'last_indexed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(KnowledgeCategory::class, 'knowledge_category_id');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(KnowledgeChunk::class);
    }
}

