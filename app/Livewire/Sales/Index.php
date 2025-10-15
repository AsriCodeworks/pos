<?php

namespace App\Livewire\Sales;

use Livewire\Component;
use App\Models\Sale;

class Index extends Component
{
    public $filter = 'day';

    public function render()
    {
        $query = Sale::query();

        // Filter waktu
        if ($this->filter === 'day') {
            $query->whereDate('created_at', now());
        } elseif ($this->filter === 'week') {
            $query->whereBetween('created_at', [
                now()->startOfWeek(), now()->endOfWeek()
            ]);
        } elseif ($this->filter === 'month') {
            $query->whereMonth('created_at', now()->month)
                  ->whereYear('created_at', now()->year);
        }

        $sales = $query->latest()->get();
        $totalSales = $sales->sum('total');

        // Hitung jumlah dan total pendapatan cash & qr
        $cashSales = $sales->where('meta.payment_type', 'cash');
        $qrSales = $sales->where('meta.payment_type', 'qr');

        $cashCount = $cashSales->count();
        $qrCount = $qrSales->count();

        $cashTotal = $cashSales->sum('total');
        $qrTotal = $qrSales->sum('total');

        return view('livewire.sales.index', [
            'sales' => $sales,
            'totalSales' => $totalSales,
            'cashCount' => $cashCount,
            'qrCount' => $qrCount,
            'cashTotal' => $cashTotal,
            'qrTotal' => $qrTotal,
            'filter' => $this->filter,
        ])->layout('layouts.app');
    }
}
