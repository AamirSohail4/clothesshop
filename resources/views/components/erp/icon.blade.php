@props([
    'name',
    'size' => 18,
    'class' => '',
    'stroke' => 2,
])

<i data-lucide="{{ $name }}"
   class="erp-lucide {{ $class }}"
   style="width: {{ $size }}px; height: {{ $size }}px; stroke-width: {{ $stroke }};"
   aria-hidden="true"></i>
