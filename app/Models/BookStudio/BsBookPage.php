<?php

namespace App\Models\BookStudio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BsBookPage extends Model
{
    protected $table = 'bs_book_pages';

    public const LULU_IDEAL_PX = 2625;
    public const LULU_MIN_PRINT_READY_PX = 2550;

    public const SECTION_LABELS = [
        'front_matter' => 'Front Matter',
        'story_illustration' => 'Full-Bleed Illustration',
        'story_text' => 'Text Page + Vignettes',
        'back_matter' => 'Back Matter',
    ];

    protected $fillable = [
        'book_id',
        'page_number',
        'section_type',
        'page_title',
        'page_text',
        'illustration_prompt',
        'show_page_number',
        'image_url',
        'image_width',
        'image_height',
        'file_size_mb',
    ];

    protected $casts = [
        'page_number' => 'integer',
        'show_page_number' => 'boolean',
        'image_width' => 'integer',
        'image_height' => 'integer',
        'file_size_mb' => 'decimal:2',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(BsBook::class, 'book_id');
    }

    public function hasImage(): bool
    {
        return !empty($this->image_url);
    }

    public function isPrintReady(): bool
    {
        return $this->hasImage()
            && (int) $this->image_width >= self::LULU_MIN_PRINT_READY_PX
            && (int) $this->image_height >= self::LULU_MIN_PRINT_READY_PX;
    }

    public function needsUpscale(int $targetSize = self::LULU_IDEAL_PX): bool
    {
        return $this->hasImage()
            && ((int) $this->image_width < $targetSize || (int) $this->image_height < $targetSize);
    }

    public function sectionLabel(): string
    {
        return self::SECTION_LABELS[$this->section_type] ?? (string) $this->section_type;
    }

    public static function defaultSectionTypeForPage(int $pageNumber): string
    {
        if ($pageNumber <= 6) {
            return 'front_matter';
        }

        if ($pageNumber >= 29) {
            return 'back_matter';
        }

        return $pageNumber % 2 === 1 ? 'story_illustration' : 'story_text';
    }

    /**
     * Update a leading "Page X" prefix to the new page number while preserving
     * any separator and user text; custom titles without that prefix stay intact.
     */
    public static function renumberPageTitle(string $title, int $newPageNumber): string
    {
        return preg_replace('/^(\s*page\s+)\d+\b/iu', '${1}' . $newPageNumber, $title) ?? $title;
    }

    /**
     * Format the standardized prompt used to generate or regenerate this page's artwork.
     */
    public function formattedCopyPrompt(): string
    {
        $attributes = $this->getAttributes();
        $showNumber = array_key_exists('show_page_number', $attributes) && $attributes['show_page_number'] !== null
            ? (bool) $this->show_page_number
            : ((int) $this->page_number >= 7);

        $rule = $showNumber
            ? sprintf('Include small, discreet centered page number "%d" at the bottom margin in Roboto Medium font.', $this->page_number)
            : 'Do NOT display any page number on this front-matter page.';

        return "Create another image.\n{$this->page_title}\n\nText:\n\"{$this->page_text}\"\n\nPage Number Rule:\n{$rule}\n\nIllustration:\n{$this->illustration_prompt}";
    }
}
