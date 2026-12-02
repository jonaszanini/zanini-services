<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'MoorePark_AuditLogs';

    public const ACTION_RENT_REMOVED = 'rent_removed';
    public const ACTION_RENT_AUTO_REMOVED = 'rent_auto_removed';
    public const ACTION_RENT_AMOUNT_EDITED = 'rent_amount_edited';
    public const ACTION_RENT_RATE_APPLIED = 'rent_rate_applied';
    public const ACTION_RENT_LINE_CREATED = 'rent_line_created';

    public const ACTION_LABELS = [
        self::ACTION_RENT_REMOVED => 'Removed unpaid rent',
        self::ACTION_RENT_AUTO_REMOVED => 'Removed unpaid rent after move-out',
        self::ACTION_RENT_AMOUNT_EDITED => 'Edited rent amount',
        self::ACTION_RENT_RATE_APPLIED => 'Applied new monthly rent',
        self::ACTION_RENT_LINE_CREATED => 'Added rent line',
    ];

    protected $fillable = [
        'actor',
        'action',
        'transaction_id',
        'assignment_id',
        'month',
        'amount',
        'old_amount',
        'new_amount',
        'reason',
        'details',
    ];

    protected $casts = [
        'month' => 'date',
        'amount' => 'decimal:2',
        'old_amount' => 'decimal:2',
        'new_amount' => 'decimal:2',
    ];

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }
}
