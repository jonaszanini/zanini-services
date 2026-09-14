<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\MonthlyInitializationService;
use App\Services\MoorePark\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        protected TransactionService $transactions,
        protected MonthlyInitializationService $monthlyInitialization
    ) {
    }

    public function index(Request $request): View
    {
        $month = $request->query('month')
            ? Carbon::parse($request->query('month'))->startOfMonth()
            : now()->startOfMonth();

        $query = Transaction::query()
            ->with(['assignment.guest', 'assignment.room', 'utility', 'guest', 'etransferEmail'])
            ->where('month', $month->toDateString());

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $transactions = $query->orderByDesc('due_date')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.moore-park.transactions.index', [
            'transactions' => $transactions,
            'month' => $month,
            'typeFilter' => $type ?? '',
            'statusFilter' => $status ?? '',
            'canInitializeMonth' => $this->monthlyInitialization->hasPendingWorkForMonth($month),
            'guests' => Guest::orderBy('name')->get(),
            'openModal' => old('_modal', $request->query('modal')),
        ]);
    }

    public function initializeMonth(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'date'],
            'redirect' => ['nullable', 'in:dashboard,transactions'],
        ]);

        $result = $this->monthlyInitialization->runForMonth(Carbon::parse($validated['month']));
        $monthLabel = $result['month']->format('F Y');
        $created = $result['rent_transactions_created'] + $result['utility_transactions_created'];
        $monthParam = $result['month']->format('Y-m-d');

        $message = $created > 0
            ? "Created {$result['rent_transactions_created']} rent and {$result['utility_transactions_created']} utility line(s) for {$monthLabel}."
            : "No new lines for {$monthLabel}. Active leases for that month may already be billed.";

        $route = ($validated['redirect'] ?? 'transactions') === 'dashboard'
            ? 'admin.moore-park.dashboard'
            : 'admin.moore-park.transactions.index';

        return redirect()
            ->route($route, ['month' => $monthParam])
            ->with('flash_success', $message);
    }

    public function markPaid(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate(TransactionService::markPaidValidationRules());

        $this->transactions->markPaid($transaction, $validated);

        return redirect()
            ->route('admin.moore-park.transactions.index', ['month' => $transaction->month->format('Y-m-d')])
            ->with('flash_success', 'Marked as paid.');
    }

    public function revertPaid(Transaction $transaction): RedirectResponse
    {
        if (
            $transaction->type !== Transaction::TYPE_RENT_INCOME
            || $transaction->status !== Transaction::STATUS_PAID
        ) {
            return redirect()
                ->route('admin.moore-park.transactions.index', ['month' => $transaction->month->format('Y-m-d')])
                ->with('flash_error', 'Only paid rent can be reverted.');
        }

        $this->transactions->revertRentPayment($transaction);

        return redirect()
            ->route('admin.moore-park.transactions.index', ['month' => $transaction->month->format('Y-m-d')])
            ->with('flash_success', 'Rent payment reverted to pending.');
    }

    public function createExpense(Request $request): RedirectResponse
    {
        return redirect()->route('admin.moore-park.transactions.index', [
            'month' => $request->query('month', now()->startOfMonth()->format('Y-m-d')),
            'modal' => 'expense',
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate(TransactionService::expenseValidationRules());

        $transaction = $this->transactions->createExpense($validated);

        return redirect()
            ->route('admin.moore-park.transactions.index', ['month' => $transaction->month->format('Y-m-d')])
            ->with('flash_success', 'Expense logged.');
    }

    public function createRefund(Request $request): RedirectResponse
    {
        return redirect()->route('admin.moore-park.transactions.index', [
            'month' => $request->query('month', now()->startOfMonth()->format('Y-m-d')),
            'modal' => 'refund',
        ]);
    }

    public function storeRefund(Request $request): RedirectResponse
    {
        $validated = $request->validate(TransactionService::refundValidationRules());

        $transaction = $this->transactions->createRefund($validated);

        return redirect()
            ->route('admin.moore-park.transactions.index', ['month' => $transaction->month->format('Y-m-d')])
            ->with('flash_success', 'Refund logged.');
    }
}
