@extends('admin.layouts.app')

@section('heading', 'Lulu Specs & Pricing')
@section('subtitle', 'Lulu Direct print specifications, bundle pricing, and live profit calculator')

@section('content')
    @include('admin.book-studio.partials.subnav')

    @php
        $specsData = $luluSpecs ?? ($specs ?? []);
        $specTrim = $specsData['trim_size'] ?? '8.5" × 8.5"';
        $specBleed = $specsData['bleed_size'] ?? '8.75" × 8.75"';
        $idealPxRaw = $specsData['ideal_px'] ?? 2625;
        $minPxRaw = $specsData['min_px'] ?? 2550;
        $specIdealPx = is_numeric($idealPxRaw) ? ($idealPxRaw . ' × ' . $idealPxRaw . ' px') : (string) $idealPxRaw;
        $specMinPx = is_numeric($minPxRaw) ? ($minPxRaw . ' × ' . $minPxRaw . ' px') : (string) $minPxRaw;
        $specPages = (int) ($specsData['page_count'] ?? $specsData['pages'] ?? 32);
        $colorUnitCost = (float) ($specsData['standard_color_cost'] ?? 4.00);
        $bwUnitCost = (float) ($specsData['standard_bw_cost'] ?? 2.15);

        $comboRows = $comboPresets ?? ($combos ?? [
            [
                'key' => 'single',
                'name' => 'Single Storybook',
                'description' => '1× Standard Color (32p)',
                'color_qty' => 1,
                'bw_qty' => 0,
                'price_usd' => 14.99,
            ],
            [
                'key' => 'trio',
                'name' => 'Trio Pack',
                'description' => '3× Standard Color (32p)',
                'color_qty' => 3,
                'bw_qty' => 0,
                'price_usd' => 39.99,
            ],
            [
                'key' => 'collection',
                'name' => 'Series Collection',
                'description' => '5× Standard Color (Full Series)',
                'color_qty' => 5,
                'bw_qty' => 0,
                'price_usd' => 59.99,
            ],
            [
                'key' => 'chest',
                'name' => 'Complete Chest / Baú Completo',
                'description' => '10× Standard Color + 2× Standard B&W Coloring',
                'color_qty' => 10,
                'bw_qty' => 2,
                'price_usd' => 109.99,
            ],
        ]);
    @endphp

    <div class="admin-stat-grid">
        <div class="admin-stat">
            <div class="admin-stat__label">Full-Bleed Canvas</div>
            <div class="admin-stat__value">{{ $specBleed }}</div>
            <div class="admin-stat__sub">{{ $specIdealPx }} @ 300 DPI</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Final Trim Size</div>
            <div class="admin-stat__value">{{ $specTrim }}</div>
            <div class="admin-stat__sub">Min {{ $specMinPx }} &middot; {{ $specPages }} pages</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Standard Color Cost</div>
            <div class="admin-stat__value">${{ number_format($colorUnitCost, 2) }}</div>
            <div class="admin-stat__sub">80# coated white &middot; L01&ndash;L10</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Standard B&amp;W Cost</div>
            <div class="admin-stat__value">${{ number_format($bwUnitCost, 2) }}</div>
            <div class="admin-stat__sub">60# uncoated &middot; C01&ndash;C02</div>
        </div>
    </div>

    <div class="bs-pricing-grid">
        <section class="admin-card">
            <h2 class="admin-card__title">Lulu Direct Technical Specs (8.5" &times; 8.5" Square Saddle-Stitch / Paperback)</h2>
            <p class="bs-card-desc">Every exported PDF from Book Studio uses exact 630 &times; 630 pt MediaBox/BleedBox and 9 pt inner TrimBox margins.</p>

            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Specification</th>
                            <th>Requirement</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Full-Bleed Page Size</strong></td>
                            <td>8.75" &times; 8.75" (630 &times; 630 pt)</td>
                            <td>0.125" bleed added on all 4 edges</td>
                        </tr>
                        <tr>
                            <td><strong>Trim Size</strong></td>
                            <td>8.5" &times; 8.5" (612 &times; 612 pt)</td>
                            <td>Final cut size after bindery trim</td>
                        </tr>
                        <tr>
                            <td><strong>Ideal Artwork Resolution</strong></td>
                            <td>2625 &times; 2625 px @ 300 DPI</td>
                            <td>Exact 1:1 square aspect ratio</td>
                        </tr>
                        <tr>
                            <td><strong>Minimum Print-Ready</strong></td>
                            <td>2550 &times; 2550 px (300 DPI @ 8.5")</td>
                            <td>Below 2550 px flags Low Res warning</td>
                        </tr>
                        <tr>
                            <td><strong>Page Count</strong></td>
                            <td>32 pages (16 two-page spreads)</td>
                            <td>Page 1 right cover, 2&ndash;31 spreads, Page 32 back</td>
                        </tr>
                        <tr>
                            <td><strong>Standard Color Interior</strong></td>
                            <td>${{ number_format($colorUnitCost, 2) }} USD / book</td>
                            <td>80# coated white paper (Books L01&ndash;L10)</td>
                        </tr>
                        <tr>
                            <td><strong>Standard B&amp;W Interior</strong></td>
                            <td>${{ number_format($bwUnitCost, 2) }} USD / book</td>
                            <td>60# uncoated paper (Coloring C01&ndash;C02)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card">
            <h2 class="admin-card__title">Bundle Combo Margin Presets</h2>
            <p class="bs-card-desc">Click any preset to load it into the interactive margin calculator below.</p>

            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Bundle</th>
                            <th>Included Books</th>
                            <th>Retail</th>
                            <th>Lulu Print Cost</th>
                            <th>Gross Margin</th>
                            <th class="admin-table__actions">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comboRows as $combo)
                            @php
                                $cQty = (int) ($combo['color_qty'] ?? 0);
                                $bQty = (int) ($combo['bw_qty'] ?? 0);
                                $retail = (float) ($combo['price_usd'] ?? $combo['price'] ?? 0);
                                $comboDesc = $combo['description'] ?? $combo['composition'] ?? '';
                                $printCost = ($cQty * $colorUnitCost) + ($bQty * $bwUnitCost);
                                $grossProfit = $retail - $printCost;
                                $grossMarginPct = $retail > 0 ? ($grossProfit / $retail) * 100 : 0;
                            @endphp
                            <tr>
                                <td><strong>{{ $combo['name'] }}</strong></td>
                                <td>{{ $comboDesc }}</td>
                                <td>${{ number_format($retail, 2) }}</td>
                                <td>${{ number_format($printCost, 2) }}</td>
                                <td>
                                    <span class="admin-badge admin-badge--positive">
                                        ${{ number_format($grossProfit, 2) }} ({{ number_format($grossMarginPct, 1) }}%)
                                    </span>
                                </td>
                                <td class="admin-table__actions">
                                    <button type="button"
                                            class="admin-btn admin-btn--sm"
                                            data-bs-calc-preset
                                            data-bs-preset-price="{{ number_format($retail, 2, '.', '') }}"
                                            data-bs-preset-color="{{ $cQty }}"
                                            data-bs-preset-bw="{{ $bQty }}">
                                        Load
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="admin-card" data-bs-pricing-calc data-bs-color-cost="{{ number_format($colorUnitCost, 2, '.', '') }}" data-bs-bw-cost="{{ number_format($bwUnitCost, 2, '.', '') }}">
        <div class="bs-calc-header">
            <div>
                <h2 class="admin-card__title">Interactive Margin Calculator</h2>
                <p class="bs-card-desc">Adjust bundle quantities, retail price, shipping subsidy, and payment processing fees to model net unit economics.</p>
            </div>
            <div class="bs-calc-presets">
                @foreach ($comboRows as $combo)
                    @php
                        $presetPrice = (float) ($combo['price_usd'] ?? $combo['price'] ?? 0);
                    @endphp
                    <button type="button"
                            class="bs-pill"
                            data-bs-calc-preset
                            data-bs-preset-price="{{ number_format($presetPrice, 2, '.', '') }}"
                            data-bs-preset-color="{{ (int) ($combo['color_qty'] ?? 0) }}"
                            data-bs-preset-bw="{{ (int) ($combo['bw_qty'] ?? 0) }}">
                        {{ $combo['name'] }} (${{ number_format($presetPrice, 2) }})
                    </button>
                @endforeach
            </div>
        </div>

        <div class="bs-calc-layout">
            <div class="bs-calc-inputs">
                <div class="admin-form-grid-2">
                    <div class="admin-form-group">
                        <label for="calc-price">Selling Price (USD)</label>
                        <input type="number" id="calc-price" class="admin-input" step="0.01" min="0" value="109.99" data-bs-calc-price>
                    </div>
                    <div class="admin-form-group">
                        <label for="calc-shipping">Shipping / Packaging Subsidy (USD)</label>
                        <input type="number" id="calc-shipping" class="admin-input" step="0.01" min="0" value="0.00" data-bs-calc-shipping>
                    </div>
                </div>

                <div class="admin-form-grid-2">
                    <div class="admin-form-group">
                        <label for="calc-color-qty">Standard Color Books (${{ number_format($colorUnitCost, 2) }} ea)</label>
                        <input type="number" id="calc-color-qty" class="admin-input" step="1" min="0" max="100" value="10" data-bs-calc-color>
                    </div>
                    <div class="admin-form-group">
                        <label for="calc-bw-qty">Standard B&amp;W Books (${{ number_format($bwUnitCost, 2) }} ea)</label>
                        <input type="number" id="calc-bw-qty" class="admin-input" step="1" min="0" max="100" value="2" data-bs-calc-bw>
                    </div>
                </div>

                <div class="admin-form-grid-2">
                    <div class="admin-form-group">
                        <label for="calc-fee-pct">Payment / Platform Fee (%)</label>
                        <input type="number" id="calc-fee-pct" class="admin-input" step="0.1" min="0" max="50" value="2.9" data-bs-calc-fee-pct>
                    </div>
                    <div class="admin-form-group">
                        <label for="calc-fee-fixed">Fixed Fee per Order (USD)</label>
                        <input type="number" id="calc-fee-fixed" class="admin-input" step="0.01" min="0" value="0.30" data-bs-calc-fee-fixed>
                    </div>
                </div>
            </div>

            <div class="bs-calc-results">
                <div class="bs-calc-row">
                    <span>Gross Revenue</span>
                    <strong data-bs-out-revenue>$109.99</strong>
                </div>
                <div class="bs-calc-row">
                    <span>Lulu Print Cost</span>
                    <strong data-bs-out-print>$44.30</strong>
                </div>
                <div class="bs-calc-row">
                    <span>Payment Fees</span>
                    <strong data-bs-out-fees>$3.49</strong>
                </div>
                <div class="bs-calc-row">
                    <span>Shipping / Packaging</span>
                    <strong data-bs-out-shipping>$0.00</strong>
                </div>
                <div class="bs-calc-divider"></div>
                <div class="bs-calc-row bs-calc-row--total">
                    <span>Net Profit</span>
                    <strong class="admin-stat__value--positive" data-bs-out-profit>$62.20</strong>
                </div>
                <div class="bs-calc-row">
                    <span>Net Margin %</span>
                    <strong data-bs-out-margin>56.6%</strong>
                </div>
            </div>
        </div>
    </section>
@endsection
