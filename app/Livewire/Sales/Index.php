<?php

namespace App\Livewire\Sales;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Sale;
use Carbon\Carbon;

class Index extends Component
{
    use WithPagination;

    public $filter = 'day'; // day | week | month | all
    public $perPage = 10;
    public $openId = null; // currently opened sale id (null = none)

    protected $updatesQueryString = ['filter', 'page'];

    public function mount()
    {
        $this->fill(request()->only('filter'));
    }

    public function setFilter($value)
    {
        $this->filter = $value;
        $this->resetPage();
        $this->openId = null;
    }

    public function toggleDetails($id)
    {
        $this->openId = $this->openId === $id ? null : $id;
        // keep the current page when toggling
    }

    protected function applyFilter($query)
    {
        $now = Carbon::now();

        if ($this->filter === 'day') {
            $query->whereDate('created_at', $now->toDateString());
        } elseif ($this->filter === 'week') {
            $query->whereBetween('created_at', [
                $now->copy()->startOfWeek()->startOfDay(),
                $now->copy()->endOfWeek()->endOfDay(),
            ]);
        } elseif ($this->filter === 'month') {
            $query->whereMonth('created_at', $now->month)
                  ->whereYear('created_at', $now->year);
        }
        // 'all' = no time restriction
    }

    public function render()
    {
        $baseQuery = Sale::with(['items.product', 'payments'])->orderBy('created_at', 'desc');

        $this->applyFilter($baseQuery);

        $sales = (clone $baseQuery)->paginate($this->perPage);

        // compute summary for current page
        $pageCollection = $sales->getCollection();
        $totalSales = $pageCollection->sum('total') ?? 0;

        $cashCount = $pageCollection->filter(fn($s) => data_get($s->meta, 'payment_type') === 'cash')->count();
        $qrCount   = $pageCollection->filter(fn($s) => data_get($s->meta, 'payment_type') === 'qr')->count();
        $cashTotal = $pageCollection->filter(fn($s) => data_get($s->meta, 'payment_type') === 'cash')->sum('total');
        $qrTotal   = $pageCollection->filter(fn($s) => data_get($s->meta, 'payment_type') === 'qr')->sum('total');

        return view('livewire.sales.index', [
            'sales' => $sales,
            'totalSales' => $totalSales,
            'cashCount' => $cashCount,
            'qrCount' => $qrCount,
            'cashTotal' => $cashTotal,
            'qrTotal' => $qrTotal,
            'openId' => $this->openId,
        ])->layout('layouts.app');
    }
}
