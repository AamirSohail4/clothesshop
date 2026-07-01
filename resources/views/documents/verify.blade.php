<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Verification — {{ config('company.name') }}</title>
    <link href="{{ asset('css/inter.css') }}" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', system-ui, sans-serif;
            background: #f3f4f6;
            color: #111827;
        }
        .verify-wrap {
            max-width: 480px;
            margin: 3rem auto;
            padding: 0 1rem;
        }
        .verify-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            padding: 1.5rem;
        }
        .verify-status {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        .verify-status.valid {
            background: #ecfdf5;
            color: #047857;
        }
        .verify-status.invalid {
            background: #fef2f2;
            color: #b91c1c;
        }
        .verify-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.45rem 0;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.9rem;
        }
        .verify-row dt {
            margin: 0;
            color: #6b7280;
        }
        .verify-row dd {
            margin: 0;
            font-weight: 600;
            text-align: right;
        }
        h1 {
            font-size: 1.15rem;
            margin: 0 0 0.35rem;
        }
        p {
            margin: 0 0 1rem;
            color: #4b5563;
            line-height: 1.5;
        }
        .verify-brand {
            text-align: center;
            margin-bottom: 1rem;
            color: #714B67;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="verify-wrap">
        <div class="verify-brand">{{ config('company.name') }}</div>
        <div class="verify-card">
            <h1>{{ $typeLabel }} Verification</h1>

            <div class="verify-status {{ $valid ? 'valid' : 'invalid' }}">
                {{ $valid ? '✓ Authentic Document' : '✗ Verification Failed' }}
            </div>

            <p>{{ $message }}</p>

            @if ($valid && $document)
                <dl>
                    <div class="verify-row">
                        <dt>Document No.</dt>
                        <dd>{{ $document['number'] }}</dd>
                    </div>
                    <div class="verify-row">
                        <dt>Date</dt>
                        <dd>{{ $document['date'] }}</dd>
                    </div>
                    <div class="verify-row">
                        <dt>{{ $document['party_label'] }}</dt>
                        <dd>{{ $document['party_name'] }}</dd>
                    </div>
                    <div class="verify-row">
                        <dt>{{ $document['amount_label'] }}</dt>
                        <dd>{{ $document['amount'] }}</dd>
                    </div>
                    <div class="verify-row">
                        <dt>Status</dt>
                        <dd>{{ $document['status'] }}</dd>
                    </div>
                </dl>
            @endif
        </div>
    </div>
</body>
</html>
