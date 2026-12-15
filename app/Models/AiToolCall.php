<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AiToolCall extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'ai_run_id',
        'tool_name',
        'arguments_json',
        'result_status',
        'duration_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'arguments_json' => 'array',
            'created_at' => 'datetime',
        ];
    }
}

