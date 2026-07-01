@props([
    'key',
    'for' => null,
    'required' => false,
])

<label @if ($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'form-label']) }}>
    <x-erp.bilingual-label :key="$key" />
    @if ($required)
        <span class="text-danger">*</span>
    @endif
</label>
