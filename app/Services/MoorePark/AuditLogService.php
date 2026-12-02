<?php

namespace App\Services\MoorePark;

use App\Models\AdminUser;
use App\Models\MoorePark\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public function record(string $action, array $data = []): AuditLog
    {
        return AuditLog::create([
            'actor' => $data['actor'] ?? $this->currentActor(),
            'action' => $action,
            'transaction_id' => $data['transaction_id'] ?? null,
            'assignment_id' => $data['assignment_id'] ?? null,
            'month' => $data['month'] ?? null,
            'amount' => $data['amount'] ?? null,
            'old_amount' => $data['old_amount'] ?? null,
            'new_amount' => $data['new_amount'] ?? null,
            'reason' => $data['reason'] ?? null,
            'details' => $data['details'] ?? null,
        ]);
    }

    public function currentActor(): string
    {
        $user = Auth::user();

        if ($user instanceof AdminUser) {
            return $user->getUsername();
        }

        return 'system';
    }
}
