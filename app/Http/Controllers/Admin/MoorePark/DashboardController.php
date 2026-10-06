<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Guest;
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
        $this->monthlyInitialization->ensureShortTermRentForMonth($month);
        $typeFilter = (string) $request->query('type', '');
        $statusFilter = (string) $request->query('status', '');

        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $query = Transaction::query()
            ->with(['assignment.guest', 'assignment.room', 'utility', 'guest', 'etransferEmail'])
            ->where('month', $month->toDateString());

        if ($typeFilter !== '') {
            $query->where('type', $typeFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $editTransaction = null;
        $editId = $request->query('edit_id');
        if ($editId) {
            $editTransaction = Transaction::find($editId);
        }

        $shortStays = Assignment::query()
            ->with(['guest', 'room'])
            ->where('is_long_term', false)
            ->where('start_date', '<=', $monthEnd)
            ->where(function ($q) use ($monthStart) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $monthStart);
            })
            ->orderBy('start_date')
            ->get();

        $ownerCosts = Transaction::query()
            ->with(['utility'])
            ->where('month', $month->toDateString())
            ->where('paid_by', Transaction::PARTNER_LANDLORD)
            ->whereIn('type', Transaction::EXPENSE_TYPES)
            ->orderByDesc('paid_at')
            ->get();

        return view('admin.moore-park.dashboard.index', [
            'month' => $month,
            'figures' => $this->splitEngine->calculateForMonth($month),
            'transactions' => $query->orderByDesc('due_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
            'canInitializeMonth' => $this->monthlyInitialization->hasPendingWorkForMonth($month),
            'canSyncUtilities' => $this->monthlyInitialization->hasMissingUtilitiesForMonth($month),
            'guests' => Guest::active()->orderBy('name')->get(),
            'openModal' => old('_modal', $request->query('modal')),
            'editTransaction' => $editTransaction,
            'partnerConstants' => [
                'landlord' => Transaction::PARTNER_LANDLORD,
                'manager' => Transaction::PARTNER_MANAGER,
            ],
            'shortStays' => $shortStays,
            'ownerCosts' => $ownerCosts,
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

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')])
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
