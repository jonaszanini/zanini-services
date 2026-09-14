<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\MonthlyInitializationService;
use App\Services\MoorePark\SplitEngineService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class DashboardController extends Controller
{
    public function __construct(
        protected SplitEngineService $splitEngine,
        protected MonthlyInitializationService $monthlyInitialization
    ) {
    }

    public function index(Request $request): View
    {
        $month = $this->resolveMonth($request);

        return view('admin.moore-park.dashboard.index', [
            'month' => $month,
            'figures' => $this->splitEngine->calculateForMonth($month),
            'canInitializeMonth' => $this->monthlyInitialization->hasPendingWorkForMonth($month),
            'openModal' => old('_modal', $request->query('modal')),
            'partnerConstants' => [
                'landlord' => Transaction::PARTNER_LANDLORD,
                'manager' => Transaction::PARTNER_MANAGER,
            ],
        ]);
    }

    public function storeDistribution(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'redirect' => ['nullable', 'in:dashboard,transactions'],
        ]);

        $month = Carbon::parse($validated['month']);

        try {
            $result = $this->splitEngine->recordManagerDistribution(
                $month,
                (float) $validated['amount'],
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        $route = ($validated['redirect'] ?? 'dashboard') === 'transactions'
            ? 'admin.moore-park.transactions.index'
            : 'admin.moore-park.dashboard';

        return redirect()
            ->route($route, ['month' => $month->format('Y-m-d')])
            ->with('flash_success', sprintf(
                'Distribution logged: %s received $%s, %s share auto-calculated as $%s (total pool $%s).',
                Transaction::partnerLabel(Transaction::PARTNER_MANAGER),
                number_format($result['manager_amount'], 2),
                Transaction::partnerLabel(Transaction::PARTNER_LANDLORD),
                number_format($result['landlord_amount'], 2),
                number_format($result['total_pool'], 2)
            ));
    }

    protected function resolveMonth(Request $request): Carbon
    {
        $month = $request->query('month');

        if (! $month) {
            return now()->startOfMonth();
        }

        try {
            return Carbon::parse($month)->startOfMonth();
        } catch (\Throwable $e) {
            return now()->startOfMonth();
        }
    }
}
