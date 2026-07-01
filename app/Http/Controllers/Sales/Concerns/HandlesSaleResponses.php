<?php

namespace App\Http\Controllers\Sales\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

trait HandlesSaleResponses
{
    protected function isDuplicateSaleSubmission(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        return Cache::has($this->saleSubmissionCacheKey($token));
    }

    protected function markSaleSubmissionProcessed(?string $token): void
    {
        if ($token === null || $token === '') {
            return;
        }

        Cache::put($this->saleSubmissionCacheKey($token), true, now()->addHour());
    }

    protected function saleSubmissionCacheKey(string $token): string
    {
        return 'sale_submit:'.$token;
    }

    protected function redirectDuplicateSubmission(string $route): RedirectResponse
    {
        return redirect()
            ->route($route)
            ->with('success', 'This sale was already saved.');
    }

    protected function redirectSaleSaveFailed(
        Throwable $e,
        string $route,
        string $fallbackMessage = 'Could not save sale. Please review your entries and try again.',
        array $routeParameters = [],
    ): RedirectResponse {
        if ($e instanceof InvalidArgumentException) {
            return redirect()
                ->route($route, $routeParameters)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        if ($e instanceof UniqueConstraintViolationException) {
            Log::warning('Sale save failed due to duplicate unique value.', [
                'message' => $e->getMessage(),
            ]);

            $message = str_contains($e->getMessage(), 'sale_number')
                ? 'Invoice number conflict detected. Please save again to generate a new number.'
                : (str_contains($e->getMessage(), 'payment_number')
                    ? 'Payment reference conflict detected. Please save again.'
                    : 'A duplicate record was detected. Please save again.');

            return redirect()
                ->route($route, $routeParameters)
                ->withInput()
                ->with('error', $message);
        }

        if ($e instanceof QueryException) {
            Log::error('Sale save failed due to database error.', [
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route($route, $routeParameters)
                ->withInput()
                ->with('error', 'Could not save sale due to a data issue. Please review your entries and try again.');
        }

        report($e);

        return redirect()
            ->route($route, $routeParameters)
            ->withInput()
            ->with('error', $fallbackMessage);
    }
}
