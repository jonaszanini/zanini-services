<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Deposit;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssignmentService
{
    public function __construct(
        protected MonthlyInitializationService $monthlyInitialization,
        protected ExchangeRateService $exchangeRates,
        protected RentLedgerService $rentLedger
    ) {
    }

    public static function creationValidationRules(): array
    {
        return [
            'room_id' => ['required', 'exists:MoorePark_Rooms,id'],
            'guest_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    if ((string) $value === Guest::AIRBNB_SELECT_VALUE) {
                        return;
                    }

                    if (! Guest::where('id', $value)->exists()) {
                        $fail('Please select a guest.');
                    }
                },
            ],
            'airbnb_guest_name' => [
                'exclude_unless:guest_id,'.Guest::AIRBNB_SELECT_VALUE,
                'nullable',
                'string',
                'max:190',
                Rule::requiredIf(function () {
                    return (string) request('guest_id') === Guest::AIRBNB_SELECT_VALUE;
                }),
            ],
            'amount_currency' => [
                'exclude_unless:guest_id,'.Guest::AIRBNB_SELECT_VALUE,
                'nullable',
                'string',
                Rule::in(['CAD', 'USD']),
            ],
            'start_date' => ['required', 'date'],
            'is_long_term' => ['nullable', 'boolean'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
                Rule::requiredIf(function () {
                    $isLongTerm = filter_var(request('is_long_term'), FILTER_VALIDATE_BOOLEAN);
                    $mode = request('rent_pricing_mode', Assignment::PRICING_MONTHLY);

                    // Short-term stays need an end date; daily and whole-period pricing always need one.
                    return (! $isLongTerm) || $mode === Assignment::PRICING_WHOLE_PERIOD || $mode === Assignment::PRICING_DAILY;
                }),
            ],
            'rent_pricing_mode' => [
                'exclude_if:is_long_term,1',
                'nullable',
                'string',
                'in:'.implode(',', Assignment::PRICING_MODES),
            ],
            // Monthly rent applies to long-term stays and short-term monthly
            // pricing. Whole-period uses period_rent; daily uses daily_rent.
            // Long-term may post 0.00 from an untouched CAD mask — treat that
            // as "use room default" by excluding empty/zero values.
            'monthly_rent' => [
                Rule::excludeIf(function () {
                    $isLongTerm = filter_var(request('is_long_term'), FILTER_VALIDATE_BOOLEAN);
                    $mode = request('rent_pricing_mode', Assignment::PRICING_MONTHLY);

                    if ((! $isLongTerm) && in_array($mode, [Assignment::PRICING_WHOLE_PERIOD, Assignment::PRICING_DAILY], true)) {
                        return true;
                    }

                    if ($isLongTerm) {
                        $value = request('monthly_rent');

                        return $value === null || $value === '' || (float) $value < 0.01;
                    }

                    return false;
                }),
                'nullable',
                'numeric',
                'min:0.01',
                'max:99999.99',
                Rule::requiredIf(function () {
                    $isLongTerm = filter_var(request('is_long_term'), FILTER_VALIDATE_BOOLEAN);
                    $mode = request('rent_pricing_mode', Assignment::PRICING_MONTHLY);

                    return (! $isLongTerm) && $mode === Assignment::PRICING_MONTHLY;
                }),
            ],
            'period_rent' => [
                'exclude_if:is_long_term,1',
                'exclude_unless:rent_pricing_mode,'.Assignment::PRICING_WHOLE_PERIOD,
                'nullable',
                'numeric',
                'min:0.01',
                'max:99999.99',
                Rule::requiredIf(function () {
                    $isLongTerm = filter_var(request('is_long_term'), FILTER_VALIDATE_BOOLEAN);
                    $mode = request('rent_pricing_mode');

                    return (! $isLongTerm) && $mode === Assignment::PRICING_WHOLE_PERIOD;
                }),
            ],
            'daily_rent' => [
                'exclude_if:is_long_term,1',
                'exclude_unless:rent_pricing_mode,'.Assignment::PRICING_DAILY,
                'nullable',
                'numeric',
                'min:0.01',
                'max:99999.99',
                Rule::requiredIf(function () {
                    $isLongTerm = filter_var(request('is_long_term'), FILTER_VALIDATE_BOOLEAN);
                    $mode = request('rent_pricing_mode');

                    return (! $isLongTerm) && $mode === Assignment::PRICING_DAILY;
                }),
            ],
            'paid_last_month_upfront' => ['nullable', 'boolean'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0.01', 'max:99999.99'],
        ];
    }

    public static function updateValidationRules(Assignment $assignment): array
    {
        $rules = self::creationValidationRules();
        unset($rules['room_id'], $rules['guest_id'], $rules['start_date'], $rules['airbnb_guest_name'], $rules['amount_currency']);

        $rules['rent_effective_on'] = [
            'nullable',
            'date',
            Rule::requiredIf(function () use ($assignment) {
                $submitted = request('monthly_rent');

                if ($submitted === null || $submitted === '') {
                    return false;
                }

                $mode = request('rent_pricing_mode', Assignment::PRICING_MONTHLY);
                $isLongTerm = filter_var(request('is_long_term'), FILTER_VALIDATE_BOOLEAN);

                if ((! $isLongTerm) && in_array($mode, [Assignment::PRICING_WHOLE_PERIOD, Assignment::PRICING_DAILY], true)) {
                    return false;
                }

                return round((float) $submitted, 2) !== round((float) $assignment->monthly_rent, 2);
            }),
        ];

        return $rules;
    }

    public function create(array $data): Assignment
    {
        $data = $this->convertQuotedAmountsToCad($data);
        $data = $this->resolveAirbnbGuest($data);

        $room = Room::findOrFail($data['room_id']);
        $isLongTerm = (bool) ($data['is_long_term'] ?? false);
        $paidUpfront = (bool) ($data['paid_last_month_upfront'] ?? false);
        $pricing = $this->resolvePricing($data, $room, $isLongTerm);

        return DB::transaction(function () use ($data, $room, $isLongTerm, $paidUpfront, $pricing) {
            $assignment = Assignment::create([
                'room_id' => $room->id,
                'guest_id' => $data['guest_id'],
                'start_date' => $data['start_date'],
                'end_date' => $isLongTerm ? null : ($data['end_date'] ?? null),
                'is_long_term' => $isLongTerm,
                'paid_last_month_upfront' => $paidUpfront,
                'monthly_rent' => $pricing['monthly_rent'],
                'rent_pricing_mode' => $pricing['rent_pricing_mode'],
                'period_rent' => $pricing['period_rent'],
                'daily_rent' => $pricing['daily_rent'],
                'status' => Assignment::stayHasAlreadyEnded(
                    $data['start_date'],
                    $isLongTerm ? null : ($data['end_date'] ?? null)
                ) ? Assignment::STATUS_ENDED : Assignment::STATUS_ACTIVE,
            ]);

            if ($paidUpfront) {
                Deposit::create([
                    'assignment_id' => $assignment->id,
                    'amount' => $data['deposit_amount'] ?? $pricing['monthly_rent'],
                    'status' => Deposit::STATUS_HELD,
                ]);
            }

            $this->billShortTermStay($assignment);

            return $assignment;
        });
    }

    public function update(Assignment $assignment, array $data): Assignment
    {
        $isLongTerm = (bool) ($data['is_long_term'] ?? false);
        $paidUpfront = (bool) ($data['paid_last_month_upfront'] ?? false);
        $pricing = $this->resolvePricing($data, $assignment->room, $isLongTerm, $assignment);

        return DB::transaction(function () use ($assignment, $data, $isLongTerm, $paidUpfront, $pricing) {
            $endDate = $isLongTerm ? null : ($data['end_date'] ?? null);
            $updates = [
                'end_date' => $endDate,
                'is_long_term' => $isLongTerm,
                'paid_last_month_upfront' => $paidUpfront,
                'monthly_rent' => $pricing['monthly_rent'],
                'rent_pricing_mode' => $pricing['rent_pricing_mode'],
                'period_rent' => $pricing['period_rent'],
                'daily_rent' => $pricing['daily_rent'],
            ];

            if (Assignment::stayHasAlreadyEnded($assignment->start_date, $endDate)) {
                $updates['status'] = Assignment::STATUS_ENDED;
            }

            $previousRent = round((float) $assignment->monthly_rent, 2);
            $assignment->update($updates);
            $assignment = $assignment->fresh();

            $newRent = round((float) $assignment->monthly_rent, 2);
            $effectiveOn = $data['rent_effective_on'] ?? null;

            if ($newRent !== $previousRent && $effectiveOn) {
                $this->rentLedger->applyMonthlyRentFrom(
                    $assignment,
                    $newRent,
                    Carbon::parse($effectiveOn)
                );
            }

            if ($assignment->end_date) {
                $this->rentLedger->removeUnpaidRentAfterMoveOut($assignment);
            }

            $deposit = $assignment->deposit;

            if ($paidUpfront && ! $deposit) {
                Deposit::create([
                    'assignment_id' => $assignment->id,
                    'amount' => $data['deposit_amount'] ?? $pricing['monthly_rent'],
                    'status' => Deposit::STATUS_HELD,
                ]);
            } elseif ($paidUpfront && $deposit && $deposit->isHeld() && isset($data['deposit_amount'])) {
                $deposit->update(['amount' => $data['deposit_amount']]);
            }

            $this->billShortTermStay($assignment->fresh());

            return $assignment;
        });
    }

    /**
     * Mark active assignments as ended once their move-out date has passed,
     * so rooms show vacant without a manual End Assignment click.
     */
    public function expireCompletedStays($on = null): int
    {
        $assignments = Assignment::query()->dueToEnd($on)->get();

        foreach ($assignments as $assignment) {
            $assignment->update([
                'status' => Assignment::STATUS_ENDED,
            ]);
            $this->rentLedger->removeUnpaidRentAfterMoveOut($assignment);
        }

        return $assignments->count();
    }

    /**
     * End an assignment before its natural final month (e.g. tenant leaves
     * early). Any still-held deposit is released as "refunded" - the actual
     * money movement, if any, should be logged separately on the Ledger as
     * a guest refund transaction.
     */
    public function end(Assignment $assignment, ?string $endDate = null): Assignment
    {
        return DB::transaction(function () use ($assignment, $endDate) {
            $assignment->update([
                'status' => Assignment::STATUS_ENDED,
                'is_long_term' => false,
                'end_date' => $endDate ?? $assignment->end_date ?? now()->toDateString(),
            ]);

            $deposit = $assignment->deposit;

            if ($deposit && $deposit->isHeld()) {
                $deposit->update(['status' => Deposit::STATUS_REFUNDED]);
            }

            $this->rentLedger->removeUnpaidRentAfterMoveOut($assignment->fresh());

            return $assignment;
        });
    }

    protected function resolveAirbnbGuest(array $data): array
    {
        if ((string) ($data['guest_id'] ?? '') !== Guest::AIRBNB_SELECT_VALUE) {
            return $data;
        }

        $guest = Guest::create([
            'name' => trim((string) ($data['airbnb_guest_name'] ?? '')),
            'source' => Guest::SOURCE_AIRBNB,
        ]);

        $data['guest_id'] = $guest->id;

        return $data;
    }

    protected function convertQuotedAmountsToCad(array $data): array
    {
        if ((string) ($data['guest_id'] ?? '') !== Guest::AIRBNB_SELECT_VALUE) {
            return $data;
        }

        $currency = strtoupper((string) ($data['amount_currency'] ?? 'CAD'));

        if ($currency !== 'USD') {
            return $data;
        }

        $rate = $this->exchangeRates->usdToCad();

        foreach (['monthly_rent', 'daily_rent', 'period_rent', 'deposit_amount'] as $field) {
            if (! array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') {
                continue;
            }

            $data[$field] = round((float) $data[$field] * $rate, 2);
        }

        return $data;
    }

    protected function billShortTermStay(Assignment $assignment): void
    {
        if ($assignment->isDailyPricing() || $assignment->isWholePeriodPricing()) {
            $this->monthlyInitialization->ensureRentForAssignment($assignment);
        }
    }

    /**
     * Long-term stays use a monthly rate (room default, or a custom share for
     * roommates). Short-term stays use a custom monthly rate, a per-night
     * rate, or a flat period total.
     *
     * @return array{rent_pricing_mode: string, monthly_rent: float, period_rent: float|null, daily_rent: float|null}
     */
    protected function resolvePricing(array $data, Room $room, bool $isLongTerm, ?Assignment $existing = null): array
    {
        if ($isLongTerm) {
            return [
                'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
                'monthly_rent' => $this->resolveMonthlyRent($data, $room, $existing),
                'period_rent' => null,
                'daily_rent' => null,
            ];
        }

        $mode = $data['rent_pricing_mode'] ?? Assignment::PRICING_MONTHLY;
        $monthlySnapshot = (float) ($existing?->monthly_rent ?? $room->rent_amount);

        if ($mode === Assignment::PRICING_WHOLE_PERIOD) {
            $periodRent = (float) ($data['period_rent'] ?? $existing?->period_rent ?? 0);

            return [
                'rent_pricing_mode' => Assignment::PRICING_WHOLE_PERIOD,
                'monthly_rent' => $monthlySnapshot,
                'period_rent' => $periodRent,
                'daily_rent' => null,
            ];
        }

        if ($mode === Assignment::PRICING_DAILY) {
            $dailyRent = (float) ($data['daily_rent'] ?? $existing?->daily_rent ?? 0);

            return [
                'rent_pricing_mode' => Assignment::PRICING_DAILY,
                'monthly_rent' => $monthlySnapshot,
                'period_rent' => null,
                'daily_rent' => $dailyRent,
            ];
        }

        return [
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
            'monthly_rent' => $this->resolveMonthlyRent($data, $room, $existing),
            'period_rent' => null,
            'daily_rent' => null,
        ];
    }

    protected function resolveMonthlyRent(array $data, Room $room, ?Assignment $existing = null): float
    {
        if (array_key_exists('monthly_rent', $data) && $data['monthly_rent'] !== null && $data['monthly_rent'] !== '') {
            $amount = round((float) $data['monthly_rent'], 2);

            if ($amount >= 0.01) {
                return $amount;
            }
        }

        return (float) ($existing?->monthly_rent ?? $room->rent_amount);
    }
}
