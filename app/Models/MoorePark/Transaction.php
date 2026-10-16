<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_Transactions';

    // Types
    public const TYPE_RENT_INCOME = 'rent_income';
    public const TYPE_CREDIT_RECEIVED = 'credit_received';
    public const TYPE_UTILITY_EXPENSE = 'utility_expense';
    public const TYPE_SUPPLY_EXPENSE = 'supply_expense';
    public const TYPE_GUEST_REFUND = 'guest_refund';
    public const TYPE_DISTRIBUTION = 'distribution';

    public const TYPES = [
        self::TYPE_RENT_INCOME,
        self::TYPE_CREDIT_RECEIVED,
        self::TYPE_UTILITY_EXPENSE,
        self::TYPE_SUPPLY_EXPENSE,
        self::TYPE_GUEST_REFUND,
        self::TYPE_DISTRIBUTION,
    ];

    /** Types that count as "income" in the estimated/real income totals. */
    public const INCOME_TYPES = [self::TYPE_RENT_INCOME, self::TYPE_CREDIT_RECEIVED];

    /** Types that count as "expense" in the estimated/real expense totals. */
    public const EXPENSE_TYPES = [
        self::TYPE_UTILITY_EXPENSE,
        self::TYPE_SUPPLY_EXPENSE,
        self::TYPE_GUEST_REFUND,
    ];

    // Status
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_PAID];

    // Payment methods. METHOD_CREDIT is internal (tenant credit), not a
    // choice on expense forms. Older rows may have a null method.
    public const METHOD_CASH = 'cash';
    public const METHOD_ETRANSFER = 'etransfer';
    public const METHOD_BILL_PAYMENT = 'bill_payment';
    public const METHOD_CREDIT_CARD = 'credit_card';
    public const METHOD_DEBIT = 'debit';
    public const METHOD_OTHER = 'other';
    public const METHOD_CREDIT = 'credit';

    public const METHODS = [
        self::METHOD_CASH,
        self::METHOD_ETRANSFER,
        self::METHOD_BILL_PAYMENT,
        self::METHOD_CREDIT_CARD,
        self::METHOD_DEBIT,
        self::METHOD_OTHER,
        self::METHOD_CREDIT,
    ];

    public const METHOD_LABELS = [
        self::METHOD_CASH => 'Cash',
        self::METHOD_ETRANSFER => 'eTransfer',
        self::METHOD_BILL_PAYMENT => 'Bill payment',
        self::METHOD_CREDIT_CARD => 'Credit card',
        self::METHOD_DEBIT => 'Debit',
        self::METHOD_OTHER => 'Other',
        self::METHOD_CREDIT => 'Credit',
    ];

    /** Optional expense categories. Null on older rows and uncategorized lines. */
    public const CATEGORY_UTILITIES = 'utilities';
    public const CATEGORY_REPAIRS = 'repairs_maintenance';
    public const CATEGORY_RENTALS = 'rentals';
    public const CATEGORY_CLEANING = 'cleaning';
    public const CATEGORY_SUPPLIES = 'supplies';
    public const CATEGORY_OTHER = 'other';

    public const EXPENSE_CATEGORIES = [
        self::CATEGORY_UTILITIES,
        self::CATEGORY_REPAIRS,
        self::CATEGORY_RENTALS,
        self::CATEGORY_CLEANING,
        self::CATEGORY_SUPPLIES,
        self::CATEGORY_OTHER,
    ];

    public const CATEGORY_LABELS = [
        self::CATEGORY_UTILITIES => 'Utilities',
        self::CATEGORY_REPAIRS => 'Repairs and maintenance',
        self::CATEGORY_RENTALS => 'Rentals (e.g. water heater)',
        self::CATEGORY_CLEANING => 'Cleaning',
        self::CATEGORY_SUPPLIES => 'Supplies',
        self::CATEGORY_OTHER => 'Other',
    ];

    // Partners (used for `paid_by` and `partner`)
    public const PARTNER_LANDLORD = 'landlord';
    public const PARTNER_MANAGER = 'manager';

    public const PARTNERS = [self::PARTNER_LANDLORD, self::PARTNER_MANAGER];

    /** User-facing names for the two partners (DB keys stay landlord/manager). */
    public const PARTNER_LABELS = [
        self::PARTNER_LANDLORD => 'Whitney',
        self::PARTNER_MANAGER => 'Jonas',
    ];

    public static function partnerLabel(?string $partner): string
    {
        if ($partner === null || $partner === '') {
            return '';
        }

        return self::PARTNER_LABELS[$partner] ?? ucfirst($partner);
    }

    /**
     * Methods a person can pick when recording an expense or rent payment.
     * Tenant credit is applied by the ledger, not chosen on these forms.
     *
     * @return array<int, string>
     */
    public static function selectablePaymentMethods(?string $type = null): array
    {
        $expenseMethods = array_values(array_diff(self::METHODS, [self::METHOD_CREDIT]));

        if ($type === null || in_array($type, self::EXPENSE_TYPES, true)) {
            return $expenseMethods;
        }

        return [self::METHOD_ETRANSFER, self::METHOD_CASH];
    }

    public static function methodLabel(?string $method): string
    {
        if ($method === null || $method === '') {
            return '';
        }

        return self::METHOD_LABELS[$method] ?? ucfirst(str_replace('_', ' ', $method));
    }

    public static function categoryLabel(?string $category): string
    {
        if ($category === null || $category === '') {
            return '';
        }

        return self::CATEGORY_LABELS[$category] ?? ucfirst(str_replace('_', ' ', $category));
    }

    protected $fillable = [
        'type',
        'amount',
        'expected_amount',
        'status',
        'month',
        'due_date',
        'paid_at',
        'payment_method',
        'etransfer_email_id',
        'paid_by',
        'is_owner_cost',
        'owner_contribution',
        'partner',
        'assignment_id',
        'utility_id',
        'guest_id',
        'description',
        'category',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expected_amount' => 'decimal:2',
        'month' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'is_owner_cost' => 'boolean',
        'owner_contribution' => 'decimal:2',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function utility(): BelongsTo
    {
        return $this->belongsTo(Utility::class, 'utility_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'guest_id');
    }

    public function etransferEmail(): BelongsTo
    {
        return $this->belongsTo(EtransferEmail::class, 'etransfer_email_id');
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isIncome(): bool
    {
        return in_array($this->type, self::INCOME_TYPES, true);
    }

    public function isExpense(): bool
    {
        return in_array($this->type, self::EXPENSE_TYPES, true);
    }

    /** Billed / room (or bill) amount for this line. */
    public function expectedAmount(): float
    {
        if ($this->expected_amount !== null) {
            return round((float) $this->expected_amount, 2);
        }

        return round((float) $this->amount, 2);
    }

    /** Cash actually received/paid, or null while still pending. */
    public function paidAmount(): ?float
    {
        if (! $this->isPaid()) {
            return null;
        }

        return round((float) $this->amount, 2);
    }

    /**
     * Paid minus expected. Null when unpaid or when the amounts match.
     */
    public function amountDifference(): ?float
    {
        $paid = $this->paidAmount();

        if ($paid === null) {
            return null;
        }

        $diff = round($paid - $this->expectedAmount(), 2);

        return abs($diff) < 0.005 ? null : $diff;
    }
}
