@props([
    'headers' => [],
    'headerKeys' => [],
    'empty' => null,
    'emptyKey' => 'erp.no_records',
    'responsive' => true,
    'alignEnd' => [],
    'alignCenter' => [],
])

@php
    $wrapperClass = $responsive ? 'table-responsive' : '';
    $emptyText = $empty ?? bilingual_en($emptyKey);

    $alignsEnd = function (?string $key, int $index) use ($alignEnd): bool {
        if (in_array($index, $alignEnd, true)) {
            return true;
        }

        if ($key === null || $key === '' || $key === '#') {
            return false;
        }

        if (in_array($key, ['erp.debit', 'erp.credit', 'erp.amount', 'erp.total', 'erp.actions', 'erp.date', 'sales.qty', 'inventory.products_using'], true)) {
            return true;
        }

        return (bool) preg_match('/(debit|credit|amount|balance|total|paid|remaining|subtotal|price|revenue|margin|qty|quantity|units|rate|cost|value)$/i', $key);
    };

    $headerItems = ! empty($headerKeys)
        ? collect($headerKeys)->map(fn ($key) => [
            'key' => $key,
            'labels' => bilingual($key),
        ])->all()
        : collect($headers)->map(fn ($header) => [
            'key' => null,
            'labels' => ['en' => $header, 'ur' => ''],
        ])->all();
@endphp

<div class="{{ $wrapperClass }}">
    <table {{ $attributes->merge(['class' => 'table erp-table align-middle mb-0']) }}>
        @if (! empty($headerItems))
            <thead>
                <tr>
                    @foreach ($headerItems as $index => $item)
                        <th scope="col" @class([
                            'text-end' => $alignsEnd($item['key'], $index),
                            'text-center' => in_array($index, $alignCenter, true),
                        ])>
                            <x-erp.bilingual-label :en="$item['labels']['en']" :ur="$item['labels']['ur']" />
                        </th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            @if (trim($slot) === '')
                <tr>
                    <td colspan="{{ count($headerItems) ?: 1 }}" class="text-center text-muted py-5">
                        @if ($empty)
                            {{ $empty }}
                        @else
                            <x-erp.bilingual-label :key="$emptyKey" />
                        @endif
                    </td>
                </tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
