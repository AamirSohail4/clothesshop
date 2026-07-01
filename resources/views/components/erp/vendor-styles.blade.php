@props([
    'bootstrap' => true,
    'icons' => true,
])

@php
    $vendorVersion = fn (string $path) => filemtime(public_path($path));
@endphp

@if ($bootstrap)
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}?v={{ $vendorVersion('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
@endif

@if ($icons)
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}?v={{ $vendorVersion('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
@endif
