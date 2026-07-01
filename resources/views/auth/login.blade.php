@php
    $assetVersion = fn (string $path) => filemtime(public_path($path));
    $logoRelative = config('company.logo');
    $logoPath = $logoRelative ? public_path($logoRelative) : null;
    $logoUrl = ($logoPath && is_file($logoPath)) ? asset($logoRelative).'?v='.filemtime($logoPath) : null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ bilingual_en('erp.sign_in') }} — {{ config('erp.brand') }}</title>

    @if ($logoUrl)
        <link rel="icon" type="image/png" href="{{ $logoUrl }}">
    @endif

    <link href="{{ asset('css/inter.css') }}?v={{ $assetVersion('css/inter.css') }}" rel="stylesheet">
    <link href="{{ asset('css/urdu.css') }}?v={{ $assetVersion('css/urdu.css') }}" rel="stylesheet">
    <x-erp.vendor-styles :icons="false" />
    <link href="{{ asset('css/erp.css') }}?v={{ $assetVersion('css/erp.css') }}" rel="stylesheet">
    <style>
        .erp-login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(145deg, #f0f0f3 0%, #e8e4ec 100%);
            padding: 1.5rem;
        }

        .erp-login-card {
            width: 100%;
            max-width: 420px;
            background: var(--erp-card-bg);
            border: 1px solid var(--erp-border);
            border-radius: 0.75rem;
            box-shadow: var(--erp-shadow);
        }

        .erp-login-logo {
            max-height: 64px;
            width: auto;
        }
    </style>
</head>
<body class="erp-body">
    <div class="erp-login-page">
        <div class="erp-login-card p-4 p-md-5">
            <div class="text-center mb-4">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ config('company.name') }}" class="erp-login-logo mb-3">
                @endif
                <h1 class="h4 mb-1">{{ config('company.name') }}</h1>
                <p class="text-muted small mb-0">{{ config('company.tagline') }}</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-3">
                    <x-erp.form-label key="erp.email" for="email" />
                    <input type="email"
                           id="email"
                           name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="username">
                </div>

                <div class="mb-3">
                    <x-erp.form-label key="erp.password" for="password" />
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           required
                           autocomplete="current-password">
                </div>

                <div class="form-check mb-4">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                    <label class="form-check-label" for="remember">
                        <x-erp.bilingual-label key="erp.remember_me" />
                    </label>
                </div>

                <button type="submit" class="btn btn-erp-primary w-100">
                    <x-erp.bilingual-label key="erp.sign_in" />
                </button>
            </form>
        </div>
    </div>
</body>
</html>
