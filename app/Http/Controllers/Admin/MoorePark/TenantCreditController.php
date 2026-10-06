<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\TenantCredit;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\TenantCreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantCreditController extends Controller
{
    public function __construct(
        protected TenantCreditService $creditService
    ) {
    }

    /**
     * Show credit ledger for a specific guest.
     */
    public function show(Guest $guest): View
    {
        return view('admin.moore-park.credits.show', [
            'guest' => $guest,
            'creditBalance' => $guest->creditBalance(),
            'creditEntries' => $this->creditService->getLedger($guest),
            'pendingRents' => Transaction::query()
                ->where('type', Transaction::TYPE_RENT_INCOME)
                ->where('status', Transaction::STATUS_PENDING)
                ->whereHas('assignment', fn ($q) => $q->where('guest_id', $guest->id))
                ->with('assignment.room')
                ->orderBy('month')
                ->get(),
        ]);
    }

    /**
     * Store a new advance payment as credit.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(TenantCreditService::advanceValidationRules());

        $credit = $this->creditService->recordAdvance($validated);

        return redirect()
            ->route('admin.moore-park.credits.show', $credit->guest_id)
            ->with('flash_success', sprintf(
                'Advance payment of $%s recorded as credit (income counted this month).',
                number_format((float) $credit->amount, 2)
            ));
    }

    /**
     * Apply credit to a pending rent transaction.
     */
    public function apply(Request $request, Guest $guest): RedirectResponse
    {
        $validated = $request->validate(TenantCreditService::applyValidationRules());

        $transaction = Transaction::findOrFail($validated['transaction_id']);

        try {
            $credit = $this->creditService->applyCredit($transaction, (float) $validated['amount']);

            return redirect()
                ->route('admin.moore-park.credits.show', $guest)
                ->with('flash_success', sprintf(
                    'Applied $%s credit to %s rent.',
                    number_format(abs((float) $credit->amount), 2),
                    $transaction->month->format('F Y')
                ));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Adjust credit balance (manual adjustment).
     */
    public function adjust(Request $request, Guest $guest): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:-99999.99', 'max:99999.99'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $credit = $this->creditService->adjustCredit(
            $guest,
            (float) $validated['amount'],
            $validated['reason'],
            $validated['notes'] ?? null
        );

        $direction = $credit->amount > 0 ? 'added' : 'removed';

        return redirect()
            ->route('admin.moore-park.credits.show', $guest)
            ->with('flash_success', sprintf(
                'Adjustment of $%s %s.',
                number_format(abs((float) $credit->amount), 2),
                $direction
            ));
    }

    /**
     * Refund credit back to tenant.
     */
    public function refund(Request $request, Guest $guest): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $credit = $this->creditService->refundCredit(
                $guest,
                (float) $validated['amount'],
                $validated['notes'] ?? null
            );

            return redirect()
                ->route('admin.moore-park.credits.show', $guest)
                ->with('flash_success', sprintf(
                    'Refunded $%s credit to tenant.',
                    number_format(abs((float) $credit->amount), 2)
                ));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }
    }
}
