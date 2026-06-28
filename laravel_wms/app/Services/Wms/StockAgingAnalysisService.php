<?php

namespace App\Services\Wms;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StockAgingAnalysisService
{
    public function build(?int $warehouseId, int $year): array
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end = Carbon::create($year, 12, 31)->endOfDay();

        $query = DB::table('wm_inventory as inv')
            ->select(
                DB::raw('MONTH(inv.expirydate) as month'),
                DB::raw('COALESCE(SUM(inv.quantity), 0) as total_qty')
            )
            ->where('inv.status', 'G')
            ->whereNotNull('inv.expirydate')
            ->whereBetween('inv.expirydate', [$start, $end])
            ->groupBy(DB::raw('MONTH(inv.expirydate)'));

        if ($warehouseId) {
            $query->where('inv.warehouse_id', $warehouseId);
        }

        $rows = $query->get();
        $byMonth = [];
        foreach ($rows as $row) {
            $m = (int) ($row->month ?? 0);
            if ($m >= 1 && $m <= 12) {
                $byMonth[$m] = (float) ($row->total_qty ?? 0);
            }
        }

        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthly = [];
        $totalYear = 0;
        for ($m = 1; $m <= 12; $m++) {
            $val = $byMonth[$m] ?? 0;
            $totalYear += $val;
            $monthly[] = [
                'month' => $m,
                'label' => $labels[$m - 1],
                'value' => $val
            ];
        }

        $now = Carbon::now();
        $thisMonthIndex = (int) $now->month;
        $nextMonthIndex = $thisMonthIndex === 12 ? 1 : ($thisMonthIndex + 1);

        $thisMonth = $byMonth[$thisMonthIndex] ?? 0;
        $nextMonth = $byMonth[$nextMonthIndex] ?? 0;

        $peakMonth = 1;
        $peakValue = 0;
        foreach ($monthly as $m) {
            if ($m['value'] > $peakValue) {
                $peakValue = $m['value'];
                $peakMonth = (int) $m['month'];
            }
        }

        return [
            'year' => $year,
            'monthly' => $monthly,
            'thisMonth' => [
                'month' => $thisMonthIndex,
                'label' => $labels[$thisMonthIndex - 1],
                'value' => $thisMonth
            ],
            'nextMonth' => [
                'month' => $nextMonthIndex,
                'label' => $labels[$nextMonthIndex - 1],
                'value' => $nextMonth
            ],
            'totalYear' => $totalYear,
            'peak' => [
                'month' => $peakMonth,
                'label' => $labels[$peakMonth - 1],
                'value' => $peakValue
            ],
            'insights' => [
                [
                    'type' => 'danger',
                    'text' => (int) round($thisMonth) . ' items are expiring this month - immediate action required'
                ],
                [
                    'type' => 'warning',
                    'text' => (int) round($nextMonth) . ' items will expire next month - plan disposition'
                ],
                [
                    'type' => 'info',
                    'text' => 'Peak expiration in ' . $labels[$peakMonth - 1] . ' with ' . (int) round($peakValue) . ' items'
                ]
            ]
        ];
    }
}

