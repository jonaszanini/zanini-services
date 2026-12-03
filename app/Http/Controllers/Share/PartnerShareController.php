<?php

namespace App\Http\Controllers\Share;

use App\Http\Controllers\Controller;
use App\Services\MoorePark\PartnerShareReportService;
use App\Services\MoorePark\ShareLinkService;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PartnerShareController extends Controller
{
    public function __construct(
        protected ShareLinkService $shareLinks,
        protected PartnerShareReportService $reports
    ) {
    }

    public function show(Request $request, string $token): View
    {
        $link = $this->shareLinks->findActiveByPlainToken($token);

        if ($link === null) {
            throw new NotFoundHttpException();
        }

        $month = $this->resolveMonth($request);
        $report = $this->reports->buildForMonth($month);

        $this->shareLinks->recordOpen($link, $month);

        $prevMonth = $month->copy()->subMonth()->format('Y-m-d');
        $nextMonth = $month->copy()->addMonth()->format('Y-m-d');

        return view('share.moore-park.show', [
            'report' => $report,
            'month' => $month,
            'shareToken' => $token,
            'prevMonth' => $prevMonth,
            'nextMonth' => $nextMonth,
        ]);
    }

    protected function resolveMonth(Request $request): Carbon
    {
        $monthParam = $request->query('month');

        if ($monthParam === null || $monthParam === '') {
            return now()->startOfMonth();
        }

        if (! is_string($monthParam)) {
            abort(400, 'Invalid month parameter.');
        }

        if (preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            $monthParam .= '-01';
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $monthParam)) {
            abort(400, 'Invalid month parameter.');
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $monthParam);
        } catch (InvalidFormatException) {
            abort(400, 'Invalid month parameter.');
        }

        if ($parsed === false || $parsed->format('Y-m-d') !== $monthParam) {
            abort(400, 'Invalid month parameter.');
        }

        return $parsed->startOfMonth();
    }
}