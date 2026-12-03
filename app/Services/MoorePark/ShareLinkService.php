<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\AuditLog;
use App\Models\MoorePark\ShareLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShareLinkService
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function activeLink(): ?ShareLink
    {
        return ShareLink::query()->active()->orderByDesc('id')->first();
    }

    /**
     * @return array{link: ShareLink, plain_token: string, url: string}
     */
    public function generate(string $label = ShareLink::DEFAULT_LABEL): array
    {
        return DB::transaction(function () use ($label) {
            $this->revokeAllActive();

            $created = $this->createLink($label);

            $this->auditLog->record(AuditLog::ACTION_SHARE_LINK_GENERATED, [
                'details' => 'Partner share link generated',
            ]);

            return $created;
        });
    }

    /**
     * @return array{link: ShareLink, plain_token: string, url: string}
     */
    public function regenerate(string $label = ShareLink::DEFAULT_LABEL): array
    {
        return DB::transaction(function () use ($label) {
            $this->revokeAllActive();

            $created = $this->createLink($label);

            $this->auditLog->record(AuditLog::ACTION_SHARE_LINK_REGENERATED, [
                'details' => 'Partner share link regenerated',
            ]);

            return $created;
        });
    }

    public function revoke(): void
    {
        DB::transaction(function () {
            $revoked = $this->revokeAllActive();

            if ($revoked) {
                $this->auditLog->record(AuditLog::ACTION_SHARE_LINK_REVOKED, [
                    'details' => 'Partner share link revoked',
                ]);
            }
        });
    }

    public function findActiveByPlainToken(string $plainToken): ?ShareLink
    {
        $hash = self::hashToken($plainToken);

        return ShareLink::query()
            ->active()
            ->where('token_hash', $hash)
            ->first();
    }

    public function recordOpen(ShareLink $link, ?\Carbon\Carbon $month = null): void
    {
        $link->forceFill([
            'open_count' => $link->open_count + 1,
            'last_opened_at' => now(),
        ])->save();

        $details = 'Partner share page opened';
        if ($month !== null) {
            $details .= ' for '.$month->format('Y-m');
        }

        $this->auditLog->record(AuditLog::ACTION_SHARE_LINK_OPENED, [
            'month' => $month?->copy()->startOfMonth(),
            'details' => $details,
        ]);
    }

    public function buildUrl(string $plainToken): string
    {
        return url('/share/'.$plainToken);
    }

    protected function revokeAllActive(): bool
    {
        $updated = ShareLink::query()
            ->active()
            ->update(['revoked_at' => now()]);

        return $updated > 0;
    }

    /**
     * @return array{link: ShareLink, plain_token: string, url: string}
     */
    protected function createLink(string $label): array
    {
        $plainToken = Str::random(64);
        $link = ShareLink::create([
            'token_hash' => self::hashToken($plainToken),
            'label' => $label,
        ]);

        return [
            'link' => $link,
            'plain_token' => $plainToken,
            'url' => $this->buildUrl($plainToken),
        ];
    }
}