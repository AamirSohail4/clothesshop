<?php

namespace App\Services\Reports;

use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportDateRangeService
{
    /**
     * @return array{
     *   preset: string,
     *   date_from: string,
     *   date_to: string,
     *   group_by: string,
     *   from: Carbon,
     *   to: Carbon
     * }
     */
    public function resolve(Request $request, string $defaultPreset = 'month'): array
    {
        $preset = (string) $request->query('preset', $defaultPreset);
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        if ($preset === 'custom' && $dateFrom !== '' && $dateTo !== '') {
            $from = Carbon::parse($dateFrom)->startOfDay();
            $to = Carbon::parse($dateTo)->endOfDay();

            return $this->pack($preset, $from, $to);
        }

        return match ($preset) {
            'today' => $this->pack('today', today()->startOfDay(), today()->endOfDay()),
            'week' => $this->pack('week', now()->startOfWeek()->startOfDay(), now()->endOfWeek()->endOfDay()),
            'year' => $this->pack('year', now()->startOfYear()->startOfDay(), now()->endOfYear()->endOfDay()),
            'month' => $this->pack('month', now()->startOfMonth()->startOfDay(), now()->endOfMonth()->endOfDay()),
            default => $this->pack('month', now()->startOfMonth()->startOfDay(), now()->endOfMonth()->endOfDay()),
        };
    }

    /**
     * @return array{preset: string, date_from: string, date_to: string, group_by: string, from: Carbon, to: Carbon}
     */
    protected function pack(string $preset, Carbon $from, Carbon $to): array
    {
        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $days = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $groupBy = $days > 62 ? 'month' : 'day';

        return [
            'preset' => $preset,
            'date_from' => $from->toDateString(),
            'date_to' => $to->toDateString(),
            'group_by' => $groupBy,
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function presets(): array
    {
        return [
            ['value' => 'today', 'label' => 'Today'],
            ['value' => 'week', 'label' => 'This Week'],
            ['value' => 'month', 'label' => 'This Month'],
            ['value' => 'year', 'label' => 'This Year'],
            ['value' => 'custom', 'label' => 'Custom Range'],
        ];
    }
}
