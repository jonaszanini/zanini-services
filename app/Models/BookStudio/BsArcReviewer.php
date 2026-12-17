<?php

namespace App\Models\BookStudio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BsArcReviewer extends Model
{
    protected $table = 'bs_arc_reviewers';

    protected $fillable = [
        'pipeline_id',
        'name',
        'email',
        'location',
        'pdf_sent',
        'reviewed_on_amazon',
        'verified_purchase',
        'notes',
    ];

    protected $casts = [
        'pdf_sent' => 'boolean',
        'reviewed_on_amazon' => 'boolean',
        'verified_purchase' => 'boolean',
    ];

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(BsPipeline::class, 'pipeline_id');
    }
}
