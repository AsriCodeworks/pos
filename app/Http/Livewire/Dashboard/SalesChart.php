<?php

namespace App\Http\Livewire\Dashboard;

use Livewire\Component;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;

class SalesChart extends Component
{
    public $period = 'daily'; // daily, weekly, monthly
    public $chartData = [];
    public $topProducts = [];

    public $startDate;
    public $endDate;

    public function mount()
    {
        $this->startDate = now()->subDays(30)->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');
        $this->updateChart();
    }

    public function updatedPeriod()
    {
        $this->updateChart();
    }

    public function updatedStartDate()
    {
        $this->updateChart();
    }

    public function updatedEndDate()
    {
        $this->updateChart();
    }

    public function updateChart()
    {
        // Determine start/end for query
        $start = $this->startDate ?? now()->subDays(30)->format('Y-m-d');
        $end = $this->endDate ?? now()->format('Y-m-d');

        // Aggregate sales by period
        switch ($this->period) {
            case 'weekly':
                $sales = Sale::selectRaw('YEARWEEK(created_at) as week, SUM(total) as total')
                    ->whereBetween('created_at', [$start, $end])
                    ->groupBy('week')
                    ->orderBy('week')
                    ->get();

                $labels = $sales->pluck('week')->toArray();
                $totals = $sales->pluck('total')->toArray();
                break;

            case 'monthly':
                $sales = Sale::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(total) as total')
                    ->whereBetween('created_at', [$start, $end])
                    ->groupBy('month')
                    ->orderBy('month')
                    ->get();

                $labels = $sales->pluck('month')->toArray();
                $totals = $sales->pluck('total')->toArray();
                break;

            default: // daily
                $sales = Sale::selectRaw('DATE(created_at) as date, SUM(total) as total')
                    ->whereBetween('created_at', [$start, $end])
                    ->groupBy('date')
                    ->orderBy('date')
                    ->get();

                $labels = $sales->pluck('date')->toArray();
                $totals = $sales->pluck('total')->toArray();
                break;
        }

        $this->chartData = [
            'labels' => $labels,
            'totals' => $totals
        ];

        // Top 5 products
        $this->topProducts = SaleItem::selectRaw('product_id, SUM(quantity) as total_sold')
            ->with('product')
            ->whereHas('sale', function($q) use($start, $end) {
                $q->whereBetween('created_at', [$start, $end]);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();
    }

    public function render()
    {
        return view('livewire.dashboard.sales-chart');
    }
}
