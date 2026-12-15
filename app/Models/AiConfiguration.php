<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AiConfiguration extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'assistant_name',
        'system_prompt',
        'tone',
        'temperature',
        'max_context_messages',
        'auto_handoff_enabled',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'max_context_messages' => 'integer',
            'auto_handoff_enabled' => 'boolean',
            'is_enabled' => 'boolean',
        ];
    }
}

