<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Room;
use App\Models\MoorePark\ShortStay;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShortStayController extends Controller
{
    public static function validationRules(): array
    {
        return [
            'guest_name' => ['required', 'string', 'max:190'],
            'room_id' => ['required', 'exists:MoorePark_Rooms,id'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'is_nightly_rate' => ['nullable', 'boolean'],
            'platform' => ['required', 'string', 'in:'.implode(',', ShortStay::PLATFORMS)],
            'payout_date' => ['nullable', 'date'],
            'is_paid' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(self::validationRules());

        $shortStay = ShortStay::create([
            'guest_name' => $validated['guest_name'],
            'room_id' => $validated['room_id'],
            'check_in' => Carbon::parse($validated['check_in']),
            'check_out' => Carbon::parse($validated['check_out']),
            'amount' => round((float) $validated['amount'], 2),
            'is_nightly_rate' => ! empty($validated['is_nightly_rate']),
            'platform' => $validated['platform'],
            'payout_date' => ! empty($validated['payout_date']) ? Carbon::parse($validated['payout_date']) : null,
            'is_paid' => ! empty($validated['is_paid']),
            'notes' => $validated['notes'] ?? null,
        ]);

        $month = $shortStay->check_in->startOfMonth()->format('Y-m-d');

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $month])
            ->with('flash_success', sprintf(
                'Short stay recorded: %s for $%s.',
                $shortStay->displaySummary(),
                number_format($shortStay->totalAmount(), 2)
            ));
    }

    public function update(Request $request, ShortStay $shortStay): RedirectResponse
    {
        $validated = $request->validate(self::validationRules());

        $shortStay->update([
            'guest_name' => $validated['guest_name'],
            'room_id' => $validated['room_id'],
            'check_in' => Carbon::parse($validated['check_in']),
            'check_out' => Carbon::parse($validated['check_out']),
            'amount' => round((float) $validated['amount'], 2),
            'is_nightly_rate' => ! empty($validated['is_nightly_rate']),
            'platform' => $validated['platform'],
            'payout_date' => ! empty($validated['payout_date']) ? Carbon::parse($validated['payout_date']) : null,
            'is_paid' => ! empty($validated['is_paid']),
            'notes' => $validated['notes'] ?? null,
        ]);

        $month = $shortStay->check_in->startOfMonth()->format('Y-m-d');

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $month])
            ->with('flash_success', 'Short stay updated.');
    }

    public function markPaid(Request $request, ShortStay $shortStay): RedirectResponse
    {
        $validated = $request->validate([
            'payout_date' => ['required', 'date'],
        ]);

        $shortStay->update([
            'is_paid' => true,
            'payout_date' => Carbon::parse($validated['payout_date']),
        ]);

        $month = Carbon::parse($validated['payout_date'])->startOfMonth()->format('Y-m-d');

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $month])
            ->with('flash_success', sprintf(
                'Payout marked received for %s: $%s.',
                $shortStay->guest_name,
                number_format($shortStay->totalAmount(), 2)
            ));
    }

    public function destroy(ShortStay $shortStay): RedirectResponse
    {
        $month = $shortStay->check_in->startOfMonth()->format('Y-m-d');

        $shortStay->delete();

        return redirect()
            ->route('admin.moore-park.dashboard', ['month' => $month])
            ->with('flash_success', 'Short stay deleted.');
    }
}
