@props([
    'bootstrap' => true,
    'lucide' => true,
])

@php
    $vendorVersion = fn (string $path) => filemtime(public_path($path));
@endphp

@if ($bootstrap)
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}?v={{ $vendorVersion('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
@endif

@if ($lucide)
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}?v={{ $vendorVersion('vendor/lucide/lucide.min.js') }}"></script>
@endif
