<?php

namespace App\Services;

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use InvalidArgumentException;

class DocumentVerificationService
{
    public const TYPE_SALE = 'sale';

    public const TYPE_PAYMENT = 'payment';

    public const TYPE_PURCHASE = 'purchase';

    /**
     * @return array{verificationUrl: string, qrCodeDataUri: string}
     */
    public function forDocument(string $type, int $id, string $number, int $size = 120): array
    {
        $verificationUrl = $this->verifyUrl($type, $id, $number);

        return [
            'verificationUrl' => $verificationUrl,
            'qrCodeDataUri' => $this->qrCodeDataUri($verificationUrl, $size),
        ];
    }

    public function verifyUrl(string $type, int $id, string $number): string
    {
        return route('documents.verify', [
            'type' => $type,
            'id' => $id,
            'sig' => $this->signature($type, $id, $number),
        ]);
    }

    public function signature(string $type, int $id, string $number): string
    {
        return substr(hash_hmac('sha256', "{$type}:{$id}:{$number}", (string) config('app.key')), 0, 20);
    }

    public function isValid(string $type, int $id, string $number, string $signature): bool
    {
        if ($signature === '') {
            return false;
        }

        return hash_equals($this->signature($type, $id, $number), $signature);
    }

    public function qrCodeDataUri(string $content, int $size = 120): string
    {
        $writer = new Writer(new GDLibRenderer($size, 1));

        return 'data:image/png;base64,'.base64_encode($writer->writeString($content));
    }

    public function labelForType(string $type): string
    {
        return match ($type) {
            self::TYPE_SALE => 'Sale Invoice',
            self::TYPE_PAYMENT => 'Payment Receipt',
            self::TYPE_PURCHASE => 'Purchase Invoice',
            default => throw new InvalidArgumentException("Unknown document type [{$type}]."),
        };
    }
}
