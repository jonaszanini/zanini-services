<?php

namespace App\Models\BookStudio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BsPipelineChecklistItem extends Model
{
    protected $table = 'bs_pipeline_checklist_items';

    protected $fillable = [
        'pipeline_id',
        'stage_number',
        'phase_key',
        'item_key',
        'sort_order',
        'title',
        'is_completed',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'stage_number' => 'integer',
        'sort_order' => 'integer',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(BsPipeline::class, 'pipeline_id');
    }
}
