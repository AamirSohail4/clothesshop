@props([
    'qrCodeDataUri' => null,
    'verificationUrl' => null,
    'size' => 'default',
])

@if ($qrCodeDataUri)
    <div {{ $attributes->merge(['class' => 'document-verification-qr document-verification-qr--'.$size]) }}>
        <img src="{{ $qrCodeDataUri }}" alt="Scan to verify document authenticity" class="document-qr-image">
        <span class="document-qr-label">Scan to verify authenticity</span>
        @if ($verificationUrl)
            <span class="document-qr-url">{{ $verificationUrl }}</span>
        @endif
    </div>
@endif
