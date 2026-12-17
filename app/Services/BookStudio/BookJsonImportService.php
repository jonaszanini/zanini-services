<?php

namespace App\Services\BookStudio;

use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsBookPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookJsonImportService
{
    /**
     * Validate and upsert book metadata and pages from a JSON payload
     * while preserving any previously uploaded page images.
     *
     * @return array{imported_count: int}
     */
    public function import(BsBook $book, string $rawJson): array
    {
        $data = json_decode($rawJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw ValidationException::withMessages([
                'payload' => 'JSON inválido: ' . json_last_error_msg(),
            ]);
        }

        if (! is_array($data)) {
            throw ValidationException::withMessages([
                'payload' => 'JSON inválido: o conteúdo raiz deve ser um objeto JSON.',
            ]);
        }

        if (isset($data['book_code']) && trim((string) $data['book_code']) !== '') {
            $payloadCode = strtoupper(trim((string) $data['book_code']));
            if ($payloadCode !== strtoupper($book->code)) {
                throw ValidationException::withMessages([
                    'payload' => sprintf(
                        'O book_code do JSON (%s) não corresponde ao livro atual (%s).',
                        $payloadCode,
                        $book->code
                    ),
                ]);
            }
        }

        if (! isset($data['pages']) || ! is_array($data['pages']) || count($data['pages']) === 0) {
            throw ValidationException::withMessages([
                'payload' => 'O JSON deve conter um array "pages" não vazio.',
            ]);
        }

        $allowedSections = array_keys(BsBookPage::SECTION_LABELS);
        $maxPages = min(200, max(32, (int) ($book->total_pages ?: 32), count($data['pages'])));
        $normalizedPages = [];
        $seenPageNumbers = [];

        foreach ($data['pages'] as $index => $pageData) {
            if (! is_array($pageData)) {
                throw ValidationException::withMessages([
                    'payload' => sprintf('Entrada pages[%d] deve ser um objeto JSON.', $index),
                ]);
            }

            $rawPageNum = $pageData['page_number'] ?? null;
            $pageNumber = filter_var($rawPageNum, FILTER_VALIDATE_INT);
            if ($pageNumber === false || is_bool($rawPageNum) || $pageNumber < 1 || $pageNumber > $maxPages) {
                throw ValidationException::withMessages([
                    'payload' => sprintf('pages[%d].page_number deve ser um inteiro entre 1 e %d.', $index, $maxPages),
                ]);
            }

            if (isset($seenPageNumbers[$pageNumber])) {
                throw ValidationException::withMessages([
                    'payload' => sprintf('Número de página duplicado no JSON: %d.', $pageNumber),
                ]);
            }
            $seenPageNumbers[$pageNumber] = true;

            $sectionType = $pageData['section_type'] ?? null;
            if (! is_string($sectionType) || ! in_array($sectionType, $allowedSections, true)) {
                throw ValidationException::withMessages([
                    'payload' => sprintf(
                        'pages[%d].section_type inválido. Valores aceitos: %s.',
                        $index,
                        implode(', ', $allowedSections)
                    ),
                ]);
            }

            $pageTitle = $pageData['page_title'] ?? null;
            if (! is_string($pageTitle) || trim($pageTitle) === '') {
                throw ValidationException::withMessages([
                    'payload' => sprintf('pages[%d].page_title deve ser uma string não vazia.', $index),
                ]);
            }

            if (! array_key_exists('page_text', $pageData) || ! is_string($pageData['page_text'])) {
                throw ValidationException::withMessages([
                    'payload' => sprintf('pages[%d].page_text deve ser uma string.', $index),
                ]);
            }

            if (! array_key_exists('illustration_prompt', $pageData) || ! is_string($pageData['illustration_prompt'])) {
                throw ValidationException::withMessages([
                    'payload' => sprintf('pages[%d].illustration_prompt deve ser uma string.', $index),
                ]);
            }

            $showPageNumber = $pageNumber >= 7;
            if (array_key_exists('show_page_number', $pageData)) {
                if (! is_bool($pageData['show_page_number'])) {
                    throw ValidationException::withMessages([
                        'payload' => sprintf('pages[%d].show_page_number deve ser booleano (true/false).', $index),
                    ]);
                }
                $showPageNumber = $pageData['show_page_number'];
            }

            $normalizedPages[] = [
                'page_number' => $pageNumber,
                'section_type' => $sectionType,
                'page_title' => trim($pageTitle),
                'page_text' => $pageData['page_text'],
                'illustration_prompt' => $pageData['illustration_prompt'],
                'show_page_number' => $showPageNumber,
            ];
        }

        $highestImportedPage = max(array_keys($seenPageNumbers));

        DB::transaction(function () use ($book, $data, $normalizedPages, $highestImportedPage): void {
            foreach (['title', 'subtitle', 'bible_reference'] as $field) {
                if (isset($data[$field]) && is_string($data[$field]) && trim($data[$field]) !== '') {
                    $book->{$field} = trim($data[$field]);
                }
            }

            if ($highestImportedPage > (int) $book->total_pages) {
                $book->total_pages = $highestImportedPage;
            }

            if ($book->status === 'draft') {
                $book->status = 'in_progress';
            }

            if ($book->isDirty()) {
                $book->save();
            }

            foreach ($normalizedPages as $pagePayload) {
                $pageNumber = $pagePayload['page_number'];
                unset($pagePayload['page_number']);

                BsBookPage::query()->updateOrCreate(
                    [
                        'book_id' => $book->id,
                        'page_number' => $pageNumber,
                    ],
                    $pagePayload
                );
            }
        });

        return [
            'imported_count' => count($normalizedPages),
        ];
    }
}
