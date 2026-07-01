@php
    $summary = $report['summary'];
    $totals = $report['totals'];
    $cashIn = $report['cash_in'];
    $cashOut = $report['cash_out'];
    $close = $report['close'];
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
    $dateLabel = $report['date']->format('d M Y');
    $exportQuery = http_build_query(['date' => $selectedDate]);
    $rowCount = max(count($cashIn), count($cashOut), 1);
@endphp

<x-erp.layout :title="bilingual_en('reports.daily_cash_title')">
    <x-erp.page-header
        title-key="reports.daily_cash_title"
        :subtitle="bilingual_en('reports.daily_cash_subtitle', ['date' => $dateLabel])"
    >
        <x-slot:actions>
            <a href="{{ route('reports.daily-cash.export') }}{{ $exportQuery ? '?' . $exportQuery : '' }}"
               class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i>
                <x-erp.bilingual-label key="reports.export_excel" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 erp-daily-cash-filter erp-filter-form">
        <form method="GET" action="{{ route('reports.daily-cash') }}" class="row g-3 align-items-end erp-filter-form">
            <div class="col-sm-6 col-md-4 col-lg-3">
                <x-erp.form-label key="reports.pick_date" for="report_date" />
                <input type="date"
                       id="report_date"
                       name="date"
                       class="form-control"
                       value="{{ $selectedDate }}"
                       max="{{ now()->format('Y-m-d') }}">
            </div>
            <x-erp.filter-actions submit-key="reports.show_report" class="col-sm-6 col-md-4 col-lg-4" icon="bi-search" />
            <div class="col-sm-6 col-md-4 col-lg-2 erp-filter-actions-col">
                <label class="form-label erp-filter-label-spacer" aria-hidden="true">
                    <x-erp.bilingual-label key="reports.today" />
                </label>
                <a href="{{ route('reports.daily-cash') }}" class="btn btn-outline-secondary erp-filter-submit-btn w-100">
                    <x-erp.bilingual-label key="reports.today" />
                </a>
            </div>
        </form>
    </x-erp.card>

    <x-erp.card title-key="reports.cash_summary" class="mb-4 erp-daily-cash-summary">
        <p class="text-muted mb-0 px-3 pt-3 erp-daily-cash-help">
            <x-erp.bilingual-label key="reports.cash_summary_help" inline />
        </p>
        <div class="table-responsive">
            <table class="table erp-table erp-cash-summary-table align-middle mb-0">
                <tbody>
                    <tr class="erp-cash-summary-base">
                        <td>
                            <span class="erp-cash-summary-label">
                                <x-erp.bilingual-label key="reports.opening_cash" />
                            </span>
                            <span class="d-block text-muted small mt-1 ps-1">
                                <x-erp.bilingual-label key="reports.opening_cash_hint" inline />
                            </span>
                        </td>
                        <td class="text-end erp-cash-summary-amount fw-semibold">
                            {{ $formatMoney($summary['opening_cash']) }}
                        </td>
                    </tr>
                    <tr class="erp-cash-summary-in">
                        <td>
                            <span class="erp-cash-sign erp-cash-sign--in">+</span>
                            <span class="erp-cash-summary-label">
                                <x-erp.bilingual-label key="reports.total_cash_in" />
                            </span>
                        </td>
                        <td class="text-end erp-cash-summary-amount fw-semibold text-success">
                            {{ $formatMoney($totals['cash_in']) }}
                        </td>
                    </tr>
                    <tr class="erp-cash-summary-out">
                        <td>
                            <span class="erp-cash-sign erp-cash-sign--out">−</span>
                            <span class="erp-cash-summary-label">
                                <x-erp.bilingual-label key="reports.total_cash_out" />
                            </span>
                        </td>
                        <td class="text-end erp-cash-summary-amount fw-semibold text-danger">
                            {{ $formatMoney($totals['cash_out']) }}
                        </td>
                    </tr>
                    <tr class="erp-cash-summary-total">
                        <td class="fw-bold">
                            <x-erp.bilingual-label key="reports.book_closing_cash" />
                            <span class="d-block text-muted small fw-normal mt-1">
                                <x-erp.bilingual-label key="reports.closing_cash_hint" inline />
                            </span>
                        </td>
                        <td class="text-end erp-cash-summary-amount fw-bold">
                            {{ $formatMoney($summary['closing_cash']) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-erp.card>

    <x-erp.card title-key="reports.cash_movements" class="mb-4 erp-daily-cash-movements">
        <div class="table-responsive">
            <table class="table erp-table erp-daily-cash-columns align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-success">
                            <x-erp.bilingual-label key="reports.cash_received_col" />
                        </th>
                        <th class="text-end text-success" style="width: 8rem;">Amount</th>
                        <th class="text-danger">
                            <x-erp.bilingual-label key="reports.cash_paid_col" />
                        </th>
                        <th class="text-end text-danger" style="width: 8rem;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @for ($i = 0; $i < $rowCount; $i++)
                        @php
                            $in = $cashIn[$i] ?? null;
                            $out = $cashOut[$i] ?? null;
                        @endphp
                        <tr>
                            <td class="erp-cash-movement-detail">
                                @if ($in)
                                    <x-erp.bilingual-label :en="$in['detail_en']" :ur="$in['detail_ur']" />
                                @elseif ($i === 0 && empty($cashIn))
                                    <span class="text-muted">
                                        <x-erp.bilingual-label key="reports.no_cash_in" inline />
                                    </span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-success">
                                @if ($in)
                                    +{{ $formatMoney($in['amount']) }}
                                @endif
                            </td>
                            <td class="erp-cash-movement-detail">
                                @if ($out)
                                    <x-erp.bilingual-label :en="$out['detail_en']" :ur="$out['detail_ur']" />
                                @elseif ($i === 0 && empty($cashOut))
                                    <span class="text-muted">
                                        <x-erp.bilingual-label key="reports.no_cash_out" inline />
                                    </span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-danger">
                                @if ($out)
                                    −{{ $formatMoney($out['amount']) }}
                                @endif
                            </td>
                        </tr>
                    @endfor
                </tbody>
                <tfoot>
                    <tr class="erp-cash-summary-total">
                        <td class="fw-bold">
                            <x-erp.bilingual-label key="reports.total_cash_in" />
                        </td>
                        <td class="text-end fw-bold text-success">
                            +{{ $formatMoney($totals['cash_in']) }}
                        </td>
                        <td class="fw-bold">
                            <x-erp.bilingual-label key="reports.total_cash_out" />
                        </td>
                        <td class="text-end fw-bold text-danger">
                            −{{ $formatMoney($totals['cash_out']) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-erp.card>

    <x-erp.card title-key="reports.close_day_title" class="erp-daily-cash-close">
        <p class="text-muted mb-3 px-3 pt-3">
            <x-erp.bilingual-label key="reports.close_day_help" inline />
        </p>

        @if ($close)
            <div class="px-3 pb-2">
                <div class="row g-3 mb-3">
                    <div class="col-sm-4">
                        <div class="text-muted small">
                            <x-erp.bilingual-label key="reports.book_closing_cash" inline />
                        </div>
                        <div class="fw-semibold">{{ $formatMoney($close->book_closing_cash) }}</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted small">
                            <x-erp.bilingual-label key="reports.physical_count" inline />
                        </div>
                        <div class="fw-semibold">{{ $formatMoney($close->counted_cash) }}</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted small">
                            <x-erp.bilingual-label key="reports.variance" inline />
                        </div>
                        @php $variance = (float) $close->variance; @endphp
                        @if (abs($variance) < 0.01)
                            <div class="fw-semibold text-success">
                                <i class="bi bi-check-circle me-1"></i>
                                <x-erp.bilingual-label key="reports.variance_matched" inline />
                            </div>
                        @elseif ($variance < 0)
                            @php $varianceLabel = bilingual('reports.variance_short', replace: ['amount' => number_format(abs($variance), 0)]); @endphp
                            <div class="fw-semibold text-danger">
                                <x-erp.bilingual-label :en="$varianceLabel['en']" :ur="$varianceLabel['ur']" />
                            </div>
                        @else
                            @php $varianceLabel = bilingual('reports.variance_over', replace: ['amount' => number_format($variance, 0)]); @endphp
                            <div class="fw-semibold text-warning">
                                <x-erp.bilingual-label :en="$varianceLabel['en']" :ur="$varianceLabel['ur']" />
                            </div>
                        @endif
                    </div>
                </div>

                @if ($close->closer)
                    @php $closedByLabel = bilingual('reports.closed_by', replace: [
                        'name' => $close->closer->name,
                        'time' => $close->updated_at->format('d M Y H:i'),
                    ]); @endphp
                    <p class="text-muted small mb-3">
                        <x-erp.bilingual-label :en="$closedByLabel['en']" :ur="$closedByLabel['ur']" inline />
                    </p>
                @endif

                @if ($close->notes)
                    <p class="text-muted small mb-3">{{ $close->notes }}</p>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('reports.daily-cash.close') }}" class="px-3 pb-3">
            @csrf
            <input type="hidden" name="date" value="{{ $selectedDate }}">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-md-4">
                    <x-erp.form-label key="reports.counted_cash" for="counted_cash" />
                    <input type="number"
                           id="counted_cash"
                           name="counted_cash"
                           class="form-control @error('counted_cash') is-invalid @enderror"
                           step="0.01"
                           min="0"
                           value="{{ old('counted_cash', $close?->counted_cash) }}"
                           required>
                    @error('counted_cash')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-sm-6 col-md-5">
                    <x-erp.form-label key="reports.close_notes" for="close_notes" />
                    <input type="text"
                           id="close_notes"
                           name="notes"
                           class="form-control"
                           maxlength="500"
                           value="{{ old('notes', $close?->notes) }}">
                </div>
                <div class="col-sm-6 col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-lock me-1"></i>
                        <x-erp.bilingual-label :key="$close ? 'reports.reclose_day' : 'reports.close_day'" />
                    </button>
                </div>
            </div>
        </form>
    </x-erp.card>
</x-erp.layout>
