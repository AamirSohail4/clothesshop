@props([
    'action',
    'range',
    'presets',
    'showCustom' => true,
])

<x-erp.card class="mb-3 erp-filter-form">
    <div class="p-3">
        <form method="GET" action="{{ $action }}" class="row g-3 align-items-end erp-filter-form">
            <div class="col-lg-3">
                <x-erp.form-label key="reports.period" for="report-preset" />
                <select name="preset" class="form-select" id="report-preset">
                    @foreach ($presets as $preset)
                        <option value="{{ $preset['value'] }}" @selected($range['preset'] === $preset['value'])>
                            {{ $preset['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 report-custom-dates {{ $range['preset'] === 'custom' ? '' : 'd-none' }}">
                <x-erp.form-label key="reports.from" for="date_from" />
                <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $range['date_from'] }}">
            </div>
            <div class="col-lg-2 report-custom-dates {{ $range['preset'] === 'custom' ? '' : 'd-none' }}">
                <x-erp.form-label key="reports.to" for="date_to" />
                <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $range['date_to'] }}" max="{{ now()->format('Y-m-d') }}">
            </div>
            <x-erp.filter-actions submit-key="reports.apply" class="col-lg-4">
                <x-slot:after>
                    <span class="text-muted small align-self-center">
                        {{ \Carbon\Carbon::parse($range['date_from'])->format('d M Y') }}
                        —
                        {{ \Carbon\Carbon::parse($range['date_to'])->format('d M Y') }}
                    </span>
                </x-slot:after>
            </x-erp.filter-actions>
        </form>
    </div>
</x-erp.card>

@once
    @push('scripts')
        <script>
            document.getElementById('report-preset')?.addEventListener('change', function () {
                document.querySelectorAll('.report-custom-dates').forEach(function (el) {
                    el.classList.toggle('d-none', this.value !== 'custom');
                }, this);
            });
        </script>
    @endpush
@endonce
