<?php

namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\Sale;
use Carbon\Carbon;

class DashboardWidget extends Component
{
    public $dailySales;
    public $weeklySales;
    public $monthlySales;

    public function mount()
    {
        $this->loadSales();
    }

    public function loadSales()
    {
        $this->dailySales = Sale::whereDate('created_at', today())->sum('total');
        $this->weeklySales = Sale::whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])->sum('total');
        $this->monthlySales = Sale::whereMonth('created_at', now()->month)->sum('total');
    }

    public function render()
    {
        return view('livewire.dashboard-widget');
    }
}
