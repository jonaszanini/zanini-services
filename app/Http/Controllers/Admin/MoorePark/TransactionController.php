<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\MonthlyInitializationService;
use App\Services\MoorePark\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        protected TransactionService $transactions,
        protected MonthlyInitializationService $monthlyInitialization
    ) {
    }

    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('admin.moore-park.dashboard', $request->query());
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

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $monthParam])
            ->with('flash_success', $message);
    }

    public function markPaid(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate(TransactionService::markPaidValidationRules());

        $this->transactions->markPaid($transaction, $validated);

        return $this->backToDashboard($transaction, 'Marked as paid.');
    }

    public function revertPaid(Transaction $transaction): RedirectResponse
    {
        if (
            $transaction->type !== Transaction::TYPE_RENT_INCOME
            || $transaction->status !== Transaction::STATUS_PAID
        ) {
            return $this->backToDashboard($transaction, 'Only paid rent can be reverted.', 'flash_error');
        }

        $this->transactions->revertRentPayment($transaction);

        return $this->backToDashboard($transaction, 'Rent payment reverted to pending.');
    }

    public function createExpense(Request $request): RedirectResponse
    {
        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $request->query('month', now()->startOfMonth()->format('Y-m-d')),
            'modal' => 'expense',
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate(TransactionService::expenseValidationRules());

        $transaction = $this->transactions->createExpense($validated);

        return $this->backToDashboard($transaction, 'Expense logged.');
    }

    public function createRefund(Request $request): RedirectResponse
    {
        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $request->query('month', now()->startOfMonth()->format('Y-m-d')),
            'modal' => 'refund',
        ]);
    }

    public function storeRefund(Request $request): RedirectResponse
    {
        $validated = $request->validate(TransactionService::refundValidationRules());

        $transaction = $this->transactions->createRefund($validated);

        return $this->backToDashboard($transaction, 'Refund logged.');
    }

    protected function backToDashboard(Transaction $transaction, string $message, string $flash = 'flash_success'): RedirectResponse
    {
        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $transaction->month->format('Y-m-d')])
            ->with($flash, $message);
    }
}
