<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\AuditLog;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Transaction;
use App\Models\MoorePark\Utility;
use App\Services\MoorePark\AuditLogService;
use App\Services\MoorePark\MonthlyInitializationService;
use App\Services\MoorePark\RentLedgerService;
use App\Services\MoorePark\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        protected TransactionService $transactions,
        protected MonthlyInitializationService $monthlyInitialization,
        protected RentLedgerService $rentLedger,
        protected AuditLogService $auditLog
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

    public function syncUtilities(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'date'],
        ]);

        $month = Carbon::parse($validated['month']);
        $monthLabel = $month->format('F Y');
        $created = $this->monthlyInitialization->syncMissingUtilitiesForMonth($month);
        $monthParam = $month->startOfMonth()->format('Y-m-d');

        $message = $created > 0
            ? "Added {$created} missing utility bill(s) for {$monthLabel}."
            : "No missing utilities for {$monthLabel}. All active bills are already on the ledger.";

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $monthParam])
            ->with('flash_success', $message);
    }

    public function storeMissingUtilityLine(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'date'],
            'utility_id' => ['required', 'integer', 'exists:MoorePark_Utilities,id'],
        ]);

        $month = Carbon::parse($validated['month'])->startOfMonth();
        $utility = Utility::query()->findOrFail((int) $validated['utility_id']);

        $allowedIds = $this->monthlyInitialization
            ->missingUtilitiesForMonth($month)
            ->pluck('id')
            ->all();

        if (! in_array($utility->id, $allowedIds, true)) {
            return redirect()
                ->route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')])
                ->withErrors([
                    'utility_id' => $utility->is_active
                        ? sprintf('%s already has a utility line for %s.', $utility->name, $month->format('F Y'))
                        : 'This utility is inactive and cannot be added to the ledger.',
                ]);
        }

        try {
            $transaction = $this->monthlyInitialization->addUtilityLineForMonth($month, $utility);
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')])
                ->withErrors(['utility_id' => $e->getMessage()]);
        }

        $this->auditLog->record(AuditLog::ACTION_UTILITY_LINE_ADDED, [
            'transaction_id' => $transaction->id,
            'month' => $month->toDateString(),
            'amount' => $transaction->amount,
            'details' => sprintf(
                'Added pending %s bill for %s.',
                $utility->name,
                $month->format('F Y')
            ),
        ]);

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')])
            ->with('flash_success', sprintf('Added %s to the %s ledger.', $utility->name, $month->format('F Y')));
    }

    public function markPaid(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate(TransactionService::markPaidValidationRules());

        try {
            $updated = $this->transactions->markPaid($transaction, $validated);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        $message = $updated->status === Transaction::STATUS_PENDING_ACCEPTANCE
            ? 'Marked as pending acceptance. It stays out of paid totals until you confirm it was received.'
            : 'Marked as paid.';

        return $this->backToDashboard($transaction, $message);
    }

    public function confirmReceived(Transaction $transaction): RedirectResponse
    {
        try {
            $this->transactions->confirmRentReceived($transaction);
        } catch (\InvalidArgumentException $e) {
            return $this->backToDashboard($transaction, $e->getMessage(), 'flash_error');
        }

        return $this->backToDashboard($transaction, 'E-transfer confirmed as received.');
    }

    public function revertPaid(Transaction $transaction): RedirectResponse
    {
        if (
            $transaction->type !== Transaction::TYPE_RENT_INCOME
            || ! in_array($transaction->status, [Transaction::STATUS_PAID, Transaction::STATUS_PENDING_ACCEPTANCE], true)
        ) {
            return $this->backToDashboard($transaction, 'Only paid or pending-acceptance rent can be reverted.', 'flash_error');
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

    public function editExpense(Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_SUPPLY_EXPENSE) {
            return $this->backToDashboard($transaction, 'Only supply expenses can be edited here.', 'flash_error');
        }

        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $transaction->month->format('Y-m-d'),
            'modal' => 'edit-expense',
            'edit_id' => $transaction->id,
        ]);
    }

    public function updateExpense(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_SUPPLY_EXPENSE) {
            return $this->backToDashboard($transaction, 'Only supply expenses can be updated.', 'flash_error');
        }

        $validated = $request->validate(TransactionService::expenseValidationRules());

        $this->transactions->updateExpense($transaction, $validated);

        return $this->backToDashboard($transaction, 'Expense updated.');
    }

    public function editRefund(Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_GUEST_REFUND) {
            return $this->backToDashboard($transaction, 'Only guest refunds can be edited here.', 'flash_error');
        }

        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $transaction->month->format('Y-m-d'),
            'modal' => 'edit-refund',
            'edit_id' => $transaction->id,
        ]);
    }

    public function updateRefund(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_GUEST_REFUND) {
            return $this->backToDashboard($transaction, 'Only guest refunds can be updated.', 'flash_error');
        }

        $validated = $request->validate(TransactionService::refundValidationRules());

        $this->transactions->updateRefund($transaction, $validated);

        return $this->backToDashboard($transaction, 'Refund updated.');
    }

    public function editDistribution(Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_DISTRIBUTION) {
            return $this->backToDashboard($transaction, 'Only distributions can be edited here.', 'flash_error');
        }

        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $transaction->month->format('Y-m-d'),
            'modal' => 'edit-distribution',
            'edit_id' => $transaction->id,
        ]);
    }

    public function updateDistribution(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_DISTRIBUTION) {
            return $this->backToDashboard($transaction, 'Only distributions can be updated.', 'flash_error');
        }

        $validated = $request->validate(TransactionService::distributionValidationRules());

        $this->transactions->updateDistribution($transaction, $validated);

        return $this->backToDashboard($transaction, 'Distribution updated.');
    }

    public function editUtility(Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_UTILITY_EXPENSE) {
            return $this->backToDashboard($transaction, 'Only utility expenses can be edited here.', 'flash_error');
        }

        if ($transaction->status !== Transaction::STATUS_PAID) {
            return $this->backToDashboard($transaction, 'Only paid utilities can be edited. Mark it paid first.', 'flash_error');
        }

        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $transaction->month->format('Y-m-d'),
            'modal' => 'edit-utility',
            'edit_id' => $transaction->id,
        ]);
    }

    public function updateUtility(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_UTILITY_EXPENSE) {
            return $this->backToDashboard($transaction, 'Only utility expenses can be updated.', 'flash_error');
        }

        if ($transaction->status !== Transaction::STATUS_PAID) {
            return $this->backToDashboard($transaction, 'Only paid utilities can be edited.', 'flash_error');
        }

        $validated = $request->validate(TransactionService::paidUtilityValidationRules());

        $this->transactions->updatePaidUtility($transaction, $validated);

        return $this->backToDashboard($transaction, 'Utility payment updated.');
    }

    public function revertUtility(Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_UTILITY_EXPENSE) {
            return $this->backToDashboard($transaction, 'Only utility expenses can be reverted.', 'flash_error');
        }

        if ($transaction->status !== Transaction::STATUS_PAID) {
            return $this->backToDashboard($transaction, 'Only paid utilities can be reverted.', 'flash_error');
        }

        $this->transactions->revertUtilityPayment($transaction);

        return $this->backToDashboard($transaction, 'Utility payment reverted to pending.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->type === Transaction::TYPE_RENT_INCOME) {
            $validated = $request->validate(RentLedgerService::removeRentValidationRules());

            try {
                $this->rentLedger->removeUnpaidPendingRent($transaction, $validated['reason'] ?? null);
            } catch (\InvalidArgumentException $e) {
                return $this->backToDashboard($transaction, $e->getMessage(), 'flash_error');
            }

            return redirect()
                ->route('admin.moore-park.dashboard', ['month' => $transaction->month->format('Y-m-d')])
                ->with('flash_success', 'Unpaid rent line removed.');
        }

        $allowedTypes = [
            Transaction::TYPE_SUPPLY_EXPENSE,
            Transaction::TYPE_GUEST_REFUND,
            Transaction::TYPE_DISTRIBUTION,
        ];

        if (! in_array($transaction->type, $allowedTypes, true)) {
            return $this->backToDashboard($transaction, 'Only expenses, refunds, and distributions can be deleted.', 'flash_error');
        }

        $month = $transaction->month;

        $this->transactions->deleteTransaction($transaction);

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')])
            ->with('flash_success', 'Transaction deleted.');
    }

    public function createRent(Request $request): RedirectResponse
    {
        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $request->query('month', now()->startOfMonth()->format('Y-m-d')),
            'modal' => 'add-rent',
        ]);
    }

    public function storeRent(Request $request): RedirectResponse
    {
        $validated = $request->validate(RentLedgerService::createRentLineValidationRules());

        try {
            $transaction = $this->rentLedger->createRentLine($validated);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['assignment_id' => $e->getMessage()])->withInput();
        }

        return $this->backToDashboard($transaction, 'Rent line added.');
    }

    public function editRent(Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_RENT_INCOME) {
            return $this->backToDashboard($transaction, 'Only rent amounts can be edited here.', 'flash_error');
        }

        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $transaction->month->format('Y-m-d'),
            'modal' => 'edit-rent',
            'edit_id' => $transaction->id,
        ]);
    }

    public function updateRent(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->type !== Transaction::TYPE_RENT_INCOME) {
            return $this->backToDashboard($transaction, 'Only rent amounts can be updated.', 'flash_error');
        }

        $validated = $request->validate(RentLedgerService::rentAmountValidationRules());

        try {
            $this->rentLedger->updateRentBilledAmount(
                $transaction,
                (float) $validated['amount'],
                $validated['reason'] ?? null
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        return $this->backToDashboard($transaction, 'Rent amount updated.');
    }

    public function removeRent(Transaction $transaction): RedirectResponse
    {
        if (! $this->rentLedger->isUnpaidPendingRent($transaction)) {
            return $this->backToDashboard($transaction, 'Rent that has a payment cannot be deleted.', 'flash_error');
        }

        return redirect()->route('admin.moore-park.dashboard', [
            'month' => $transaction->month->format('Y-m-d'),
            'modal' => 'remove-rent',
            'edit_id' => $transaction->id,
        ]);
    }
}
