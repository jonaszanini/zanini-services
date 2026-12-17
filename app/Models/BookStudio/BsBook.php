<?php

namespace App\Models\BookStudio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BsBook extends Model
{
    protected $table = 'bs_books';

    public const SERIES_HEART_PEACE = 'Series 1: Heart & Peace';
    public const SERIES_KINDNESS_CHARACTER = 'Series 2: Kindness & Character';
    public const SERIES_COLORING_BONUS = 'Coloring Bonus';

    public const SERIES_LIST = [
        self::SERIES_HEART_PEACE,
        self::SERIES_KINDNESS_CHARACTER,
        self::SERIES_COLORING_BONUS,
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'in_progress' => 'In Progress',
        'ready_for_lulu' => 'Ready for Lulu',
        'published' => 'Published',
    ];

    public const INTERIOR_TYPES = [
        'standard_color' => 'Standard Color',
        'standard_bw' => 'Standard B&W',
    ];

    protected $fillable = [
        'code',
        'series',
        'title',
        'subtitle',
        'bible_reference',
        'interior_type',
        'trim_size',
        'bleed_size',
        'total_pages',
        'print_cost_usd',
        'status',
        'isbn_paperback',
        'isbn_hardcover',
        'isbn_ebook',
        'kdp_asin',
        'lulu_sku_paperback',
        'lulu_sku_hardcover',
    ];

    protected $casts = [
        'total_pages' => 'integer',
        'print_cost_usd' => 'decimal:2',
    ];

    /**
     * All pages belonging to this book, ordered sequentially.
     */
    public function pages(): HasMany
    {
        return $this->hasMany(BsBookPage::class, 'book_id')->orderBy('page_number');
    }

    /**
     * Support route model binding by numeric ID or case-insensitive book code (e.g. L01).
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        if (ctype_digit((string) $value)) {
            $byId = $this->where('id', (int) $value)->first();
            if ($byId !== null) {
                return $byId;
            }
        }

        return $this->where('code', strtoupper((string) $value))->firstOrFail();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function interiorLabel(): string
    {
        return self::INTERIOR_TYPES[$this->interior_type] ?? (string) $this->interior_type;
    }
}
