<?php

namespace App\Models\BookStudio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BsPipeline extends Model
{
    protected $table = 'bs_pipelines';

    public const SCOPE_TYPES = [
        'bundle' => 'Coleção / Lote (3 Livros)',
        'book' => 'Livro Individual',
    ];

    protected $fillable = [
        'slug',
        'name',
        'scope_type',
        'book_id',
        'book_codes_json',
        'launch_target_date',
        'annual_cad_revenue',
        'pricing_config_json',
        'ads_config_json',
        'active_stage',
    ];

    protected $casts = [
        'book_codes_json' => 'array',
        'launch_target_date' => 'date',
        'annual_cad_revenue' => 'decimal:2',
        'pricing_config_json' => 'array',
        'ads_config_json' => 'array',
        'active_stage' => 'integer',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(BsBook::class, 'book_id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(BsPipelineChecklistItem::class, 'pipeline_id')
            ->orderBy('stage_number')
            ->orderBy('sort_order');
    }

    public function arcReviewers(): HasMany
    {
        return $this->hasMany(BsArcReviewer::class, 'pipeline_id')
            ->orderByDesc('verified_purchase')
            ->orderByDesc('reviewed_on_amazon')
            ->orderBy('name');
    }

    public function outreachPartners(): HasMany
    {
        return $this->hasMany(BsOutreachPartner::class, 'pipeline_id')
            ->orderByDesc('kit_sent')
            ->orderBy('name');
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        if (ctype_digit((string) $value)) {
            $byId = $this->where('id', (int) $value)->first();
            if ($byId !== null) {
                return $byId;
            }
        }

        return $this->where('slug', (string) $value)->firstOrFail();
    }

    public function scopeLabel(): string
    {
        return self::SCOPE_TYPES[$this->scope_type] ?? (string) $this->scope_type;
    }
}
