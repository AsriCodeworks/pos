<?php

namespace App\Livewire\Dashboard;

use Livewire\Component;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SalesChart extends Component
{
    public $period = 'daily'; // daily | weekly | monthly
    public $startDate;
    public $endDate;

    public $chartData = [
    ];

    public $topProducts = [];

    // timezone offset for processing (UTC+8)
    protected $tz = '+08:00';

    public function mount()
    {
        $tz = $this->tz;
        $now = Carbon::now($tz);

        // defaults
        $this->applyDefaultRange($now);
    }

    // called from view when user changes period select
    public function setPeriod($value)
    {
        $this->period = $value;
        $this->applyDefaultRange();
    }

    // called from view when start date changed
    public function onStartDateChange($value)
    {
        $this->startDate = $value;
        // optionally normalize/validate dates here
    }

    // called from view when end date changed
    public function onEndDateChange($value)
    {
        $this->endDate = $value;
        // optionally normalize/validate dates here
    }

    protected function applyDefaultRange(?Carbon $now = null)
    {
        $tz = $this->tz;
        $now = $now ?? Carbon::now($tz);

        if ($this->period === 'daily') {
            $this->startDate = $now->copy()->subDays(6)->toDateString();
            $this->endDate   = $now->toDateString();
        } elseif ($this->period === 'weekly') {
            // show last 8 weeks by default
            $this->startDate = $now->copy()->subWeeks(7)->startOfWeek()->toDateString();
            $this->endDate   = $now->copy()->endOfWeek()->toDateString();
        } else { // monthly -> perbandingan antar bulan selama setahun (tahun berjalan)
            $this->startDate = $now->copy()->startOfYear()->toDateString();
            $this->endDate   = $now->copy()->endOfYear()->toDateString();
        }
    }

    // allow period changes from UI
    public function updatedPeriod($value)
    {
        $this->period = $value;
        // set reasonable default ranges when period changes
        $tz = $this->tz;
        $now = Carbon::now($tz);

        if ($value === 'daily') {
            $this->startDate = $now->copy()->subDays(6)->toDateString();
            $this->endDate   = $now->toDateString();
        } elseif ($value === 'weekly') {
            $this->startDate = $now->copy()->subWeeks(7)->startOfWeek()->toDateString();
            $this->endDate   = $now->endOfWeek()->toDateString();
        } else {
            $this->startDate = $now->copy()->startOfMonth()->toDateString();
            $this->endDate   = $now->copy()->endOfMonth()->toDateString();
        }
    }

    protected function getUtcRangeFromLocal($startDate, $endDate)
    {
        // Interpret provided dates as midnight/23:59 in UTC+8 then convert to UTC for DB query
        $tz = $this->tz;

        $start = Carbon::parse($startDate, $tz)->startOfDay()->setTimezone('UTC');
        $end   = Carbon::parse($endDate, $tz)->endOfDay()->setTimezone('UTC');

        return [$start, $end];
    }

    protected function buildDailyData($sales, Carbon $start, Carbon $end)
    {
        $tz = $this->tz;
        $labels = [];
        $totals = [];

        $current = $start->copy();
        while ($current->lte($end)) {
            $labels[] = $current->format('d M');
            $key = $current->toDateString(); // will match grouping key below
            $totals[$key] = 0;
            $current->addDay();
        }

        // group sales by date in local tz
        $grouped = $sales->groupBy(function ($s) use ($tz) {
            return $s->created_at->setTimezone($tz)->toDateString();
        });

        foreach (array_keys($totals) as $date) {
            $totals[$date] = optional($grouped->get($date))->sum('total') ?? 0;
        }

        // align labels and totals arrays
        $finalLabels = [];
        $finalTotals = [];
        $current = Carbon::parse($start->toDateString(), $tz);
        while ($current->lte(Carbon::parse($end->toDateString(), $tz))) {
            $finalLabels[] = $current->format('d M');
            $key = $current->toDateString();
            $finalTotals[] = $totals[$key] ?? 0;
            $current->addDay();
        }

        return [$finalLabels, $finalTotals];
    }

    protected function buildWeeklyData($sales, Carbon $start, Carbon $end)
    {
        $tz = $this->tz;
        $labels = [];
        $totals = [];

        $current = $start->copy()->startOfWeek();
        while ($current->lte($end)) {
            $weekStart = $current->copy();
            $weekEnd = $weekStart->copy()->endOfWeek();
            $label = $weekStart->format('d M') . ' - ' . $weekEnd->format('d M');
            $labels[] = $label;
            $totals[$weekStart->toDateString()] = 0; // key by weekStart
            $current->addWeek();
        }

        // group by week-start in local tz — ensure copy() to avoid mutating created_at
        $grouped = $sales->groupBy(function ($s) use ($tz) {
            $d = $s->created_at->copy()->setTimezone($tz)->startOfWeek();
            return $d->toDateString();
        });

        foreach (array_keys($totals) as $weekStartDate) {
            $totals[$weekStartDate] = optional($grouped->get($weekStartDate))->sum('total') ?? 0;
        }

        $finalLabels = array_values($labels);
        $finalTotals = array_values($totals);

        return [$finalLabels, $finalTotals];
    }

    protected function buildMonthlyData($sales, Carbon $start, Carbon $end)
    {
        // Group sales per month between $start and $end (inclusive)
        $tz = $this->tz;
        $labels = [];
        $totals = [];

        $current = $start->copy()->startOfMonth();
        // build month keys like "2025-01"
        while ($current->lte($end)) {
            $key = $current->format('Y-m');
            $labels[] = $current->format('M'); // e.g. "Jan", "Feb"
            $totals[$key] = 0;
            $current->addMonth();
        }

        // group sales by year-month in local tz
        $grouped = $sales->groupBy(function ($s) use ($tz) {
            return $s->created_at->copy()->setTimezone($tz)->format('Y-m');
        });

        foreach (array_keys($totals) as $monthKey) {
            $totals[$monthKey] = optional($grouped->get($monthKey))->sum('total') ?? 0;
        }

        // align arrays
        $finalLabels = array_values($labels);
        $finalTotals = array_values($totals);

        return [$finalLabels, $finalTotals];
    }

    protected function loadTopProducts($startUtc, $endUtc)
    {
        // aggregate by sale items joined to sales in range
        $items = SaleItem::select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->whereHas('sale', function ($q) use ($startUtc, $endUtc) {
                $q->whereBetween('created_at', [$startUtc, $endUtc]);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->with('product')
            ->limit(5)
            ->get();

        return $items;
    }

    public function render()
    {
        $tz = $this->tz;

        // ensure start/end exist
        if (! $this->startDate || ! $this->endDate) {
            $now = Carbon::now($tz);
            $this->startDate = $this->startDate ?? $now->copy()->subDays(6)->toDateString();
            $this->endDate   = $this->endDate ?? $now->toDateString();
        }

        [$startUtc, $endUtc] = $this->getUtcRangeFromLocal($this->startDate, $this->endDate);

        // load sales in UTC range (DB stored as UTC)
        $sales = Sale::whereBetween('created_at', [$startUtc, $endUtc])->get();

        // prepare chart data depending on period
        if ($this->period === 'daily') {
            // make start/end as Carbon in local tz for iteration
            $startLocal = Carbon::parse($this->startDate, $tz)->startOfDay();
            $endLocal   = Carbon::parse($this->endDate, $tz)->endOfDay();
            [$labels, $totals] = $this->buildDailyData($sales, $startLocal, $endLocal);
        } elseif ($this->period === 'weekly') {
            $startLocal = Carbon::parse($this->startDate, $tz)->startOfWeek();
            $endLocal   = Carbon::parse($this->endDate, $tz)->endOfWeek();
            [$labels, $totals] = $this->buildWeeklyData($sales, $startLocal, $endLocal);
        } else {
            $startLocal = Carbon::parse($this->startDate, $tz)->startOfDay();
            $endLocal   = Carbon::parse($this->endDate, $tz)->endOfDay();
            [$labels, $totals] = $this->buildMonthlyData($sales, $startLocal, $endLocal);
        }

        $this->chartData = [
            'labels' => $labels,
            'totals' => $totals,
        ];

        $this->topProducts = $this->loadTopProducts($startUtc, $endUtc);

        return view('livewire.dashboard.sales-chart', [
            'chartData' => $this->chartData,
            'topProducts' => $this->topProducts,
        ]);
    }
}
