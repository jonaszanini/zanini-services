<?php

namespace App\Models\BookStudio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BsOutreachPartner extends Model
{
    protected $table = 'bs_outreach_partners';

    public const TYPES = [
        'influencer' => 'Microinfluenciador',
        'church' => 'Igreja / Ministério Infantil',
    ];

    public const CONTACT_STATUSES = [
        'prospect' => 'Prospectado',
        'contacted' => 'Contatado',
        'replied' => 'Respondeu',
        'agreed' => 'Confirmado',
        'declined' => 'Recusou',
    ];

    protected $fillable = [
        'pipeline_id',
        'partner_type',
        'name',
        'channel_or_city',
        'audience_size',
        'contact_status',
        'kit_sent',
        'posted_or_closed',
        'notes',
    ];

    protected $casts = [
        'kit_sent' => 'boolean',
        'posted_or_closed' => 'boolean',
    ];

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(BsPipeline::class, 'pipeline_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->partner_type] ?? (string) $this->partner_type;
    }

    public function contactStatusLabel(): string
    {
        return self::CONTACT_STATUSES[$this->contact_status] ?? (string) $this->contact_status;
    }
}
