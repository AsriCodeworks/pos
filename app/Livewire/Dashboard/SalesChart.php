<?php

namespace App\Livewire\Dashboard;

use Livewire\Component;
use App\Models\SaleItem;
use Carbon\Carbon;

class SalesChart extends Component
{
    public $period = 'daily';
    public $startDate;
    public $endDate;
    public $chartData = [
        'labels' => [],
        'totals' => [],
    ];
    public $topProducts = [];

    public function mount()
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        $this->loadChart();
    }

    public function updatedPeriod()
    {
        $this->loadChart();
    }

    public function updatedStartDate()
    {
        $this->loadChart();
    }

    public function updatedEndDate()
    {
        $this->loadChart();
    }

    public function loadChart()
    {
        $query = SaleItem::query()
            ->whereHas('sale', function ($q) {
                $q->whereBetween('created_at', [
                    $this->startDate ?? Carbon::now()->startOfMonth()->format('Y-m-d'),
                    $this->endDate ?? Carbon::now()->endOfMonth()->format('Y-m-d')
                ]);
            });

        // Grouping logic
        if ($this->period === 'daily') {
            $items = $query->selectRaw('DATE(sale_items.created_at) as date, SUM(line_total) as total')
                ->groupBy('date')
                ->orderBy('date')
                ->get();
            $labels = $items->pluck('date')->map(fn($d) => Carbon::parse($d)->format('d/m'))->toArray();
            $totals = $items->pluck('total')->toArray();
        } elseif ($this->period === 'weekly') {
            $items = $query->selectRaw('YEARWEEK(sale_items.created_at) as week, SUM(line_total) as total')
                ->groupBy('week')
                ->orderBy('week')
                ->get();
            $labels = $items->pluck('week')->map(fn($w) => 'Week ' . $w)->toArray();
            $totals = $items->pluck('total')->toArray();
        } else { // monthly
            $items = $query->selectRaw('DATE_FORMAT(sale_items.created_at, "%Y-%m") as month, SUM(line_total) as total')
                ->groupBy('month')
                ->orderBy('month')
                ->get();
            $labels = $items->pluck('month')->toArray();
            $totals = $items->pluck('total')->toArray();
        }

        $this->chartData = [
            'labels' => $labels,
            'totals' => $totals,
        ];

        // Top 5 products
        $this->topProducts = SaleItem::selectRaw('product_id, SUM(quantity) as total_sold')
            ->whereHas('sale', function ($q) {
                $q->whereBetween('created_at', [
                    $this->startDate ?? Carbon::now()->startOfMonth()->format('Y-m-d'),
                    $this->endDate ?? Carbon::now()->endOfMonth()->format('Y-m-d')
                ]);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->with('product')
            ->limit(5)
            ->get();
    }

    public function render()
    {
        return view('livewire.dashboard.sales-chart', [
            'chartData' => $this->chartData,
            'topProducts' => $this->topProducts,
        ]);
    }
}
