<?php

namespace App\Livewire\Shifts;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Shift;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserSummary extends Component
{
    use WithPagination;

    public $userId = null;
    public $period = 'day'; // day | week | month | all
    public $perPage = 10;
    public $users; // deklarasi agar view bisa gunakan

    protected $updatesQueryString = ['userId', 'period', 'page', 'perPage'];

    public function mount()
    {
        // load users (restrict to roles if desired)
        $this->users = User::orderBy('name')->get();

        if (!$this->userId && $this->users->count()) {
            $this->userId = $this->users->first()->id;
        }
    }

    public function updatedUserId($value)
    {
        // pastikan tipe benar dan reset pagination
        $this->userId = (int) $value;
        $this->resetPage();
    }

    public function updatedPeriod()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    // method dipanggil dari blade saat salah satu filter di-change
    public function onFilterChanged()
    {
        $this->resetPage();
    }

    /**
     * Return Carbon instances in UTC representing the period window
     * based on local tz (Asia/Makassar => UTC+8).
     * If period === 'all' returns [null, null].
     */
    protected function periodRangeTimestamps()
    {
        $tz = 'Asia/Makassar';
        $nowLocal = Carbon::now($tz);

        if ($this->period === 'day') {
            $startLocal = $nowLocal->copy()->startOfDay();
            $endLocal = $nowLocal->copy()->endOfDay();
        } elseif ($this->period === 'week') {
            $startLocal = $nowLocal->copy()->startOfWeek()->startOfDay();
            $endLocal = $nowLocal->copy()->endOfWeek()->endOfDay();
        } elseif ($this->period === 'month') {
            $startLocal = $nowLocal->copy()->startOfMonth()->startOfDay();
            $endLocal = $nowLocal->copy()->endOfMonth()->endOfDay();
        } else {
            return [null, null];
        }

        // return as Carbon instances in UTC (for DB) AND keep local for PHP checks
        return [
            'utc' => [$startLocal->copy()->setTimezone('UTC'), $endLocal->copy()->setTimezone('UTC')],
            'local' => [$startLocal, $endLocal],
        ];
    }

    public function render()
    {
        $tz = 'Asia/Makassar';

        // base query for selected user
        $baseQuery = Shift::query()
            ->when($this->userId, fn($q) => $q->where('user_id', $this->userId))
            ->orderBy('started_at', 'desc');

        // compute period ranges
        $periodRanges = $this->periodRangeTimestamps();
        $periodUtc = $periodRanges['utc'] ?? [null, null];
        $periodLocal = $periodRanges['local'] ?? [null, null];
        [$periodStartUtc, $periodEndUtc] = $periodUtc;
        [$periodStartLocal, $periodEndLocal] = $periodLocal;

        $shiftsPaginator = null;

        if ($periodStartUtc && $periodEndUtc) {
            // Try DB-level filter first (works when started_at/ended_at stored in UTC)
            $q = (clone $baseQuery)->where(function ($q) use ($periodStartUtc, $periodEndUtc) {
                $q->whereBetween('started_at', [$periodStartUtc, $periodEndUtc])
                  ->orWhereBetween('ended_at', [$periodStartUtc, $periodEndUtc])
                  ->orWhere(function ($q2) use ($periodStartUtc, $periodEndUtc) {
                      $q2->where('started_at', '<=', $periodEndUtc)
                         ->where(function ($q3) use ($periodStartUtc) {
                             $q3->where('ended_at', '>=', $periodStartUtc)
                                ->orWhereNull('ended_at');
                         });
                  });
            });

            $shiftsPaginator = $q->paginate($this->perPage);
        } else {
            // no period -> just paginate all shifts for user
            $shiftsPaginator = (clone $baseQuery)->paginate($this->perPage);
        }

        // If no shifts returned by DB filter but a period was requested, do fallback:
        // fetch all shifts for user and filter in PHP using local timezone overlap logic,
        // then create a LengthAwarePaginator from the filtered collection.
        if (($shiftsPaginator->total() === 0) && $periodStartLocal && $periodEndLocal) {
            $allShifts = Shift::where('user_id', $this->userId)->orderBy('started_at', 'desc')->get();

            $filtered = $allShifts->filter(function ($shift) use ($periodStartLocal, $periodEndLocal, $tz) {
                $s = $shift->started_at ? Carbon::parse($shift->started_at)->setTimezone($tz) : null;
                $e = $shift->ended_at ? Carbon::parse($shift->ended_at)->setTimezone($tz) : null;
                // treat open shift as ongoing -> use now
                $e = $e ?: Carbon::now($tz);

                if (!$s) {
                    return false;
                }

                // overlap condition: start <= periodEnd && end >= periodStart
                return $s->lte($periodEndLocal) && $e->gte($periodStartLocal);
            })->values();

            // manual pagination
            // ambil halaman saat ini dari query string (Livewire tidak expose $page sebagai properti)
            $page = (int) request()->query('page', 1);
            $perPage = (int) $this->perPage;
            $total = $filtered->count();
            $items = $filtered->forPage($page, $perPage)->values();
            $shiftsPaginator = new LengthAwarePaginator($items, $total, $perPage, $page, [
                'path' => request()->url(),
                'query' => request()->query(),
            ]);
        }

        // compute aggregations for items in current paginator (collection)
        $shiftsPaginator->getCollection()->transform(function ($shift) use ($tz) {
            $start = $shift->started_at ? Carbon::parse($shift->started_at) : null;
            $end = $shift->ended_at ? Carbon::parse($shift->ended_at) : Carbon::now();

            // convert to UTC for sales query
            $startUtc = $start ? $start->copy()->setTimezone('UTC') : null;
            $endUtc = $end ? $end->copy()->setTimezone('UTC') : Carbon::now('UTC');

            $salesQuery = Sale::with('payments')->where('user_id', $shift->user_id);
            if ($startUtc && $endUtc) {
                $salesQuery->whereBetween('created_at', [$startUtc, $endUtc]);
            } elseif ($startUtc) {
                $salesQuery->where('created_at', '>=', $startUtc);
            }
            $sales = $salesQuery->get();

            $totalSales = $sales->sum(fn($s) => $s->total ?? 0);
            $transactions = $sales->count();

            $payments = $sales->flatMap(fn($s) => $s->payments ?? collect());
            $paymentsTotal = $payments->sum(fn($p) => $p->amount ?? data_get($p->meta, 'amount', 0));
            $changeTotal = $payments->sum(fn($p) => data_get($p->meta, 'change', data_get($p->meta, 'kembalian', 0)));

            $byMethod = $payments->groupBy(fn($p) => $p->method ?? 'unknown')
                ->map(fn($g) => ['count' => $g->count(), 'amount' => $g->sum(fn($p) => $p->amount ?? data_get($p->meta, 'amount', 0))]);

            $shift->agg = [
                'totalSales' => $totalSales,
                'transactions' => $transactions,
                'paymentsTotal' => $paymentsTotal,
                'changeTotal' => $changeTotal,
                'byMethod' => $byMethod,
                'sales' => $sales,
            ];

            return $shift;
        });

        return view('livewire.shifts.user-summary', [
            'shifts' => $shiftsPaginator,
            'users' => $this->users ?? User::orderBy('name')->get(),
            'selectedUser' => $this->userId,
            'period' => $this->period,
            'tz' => $tz,
        ])->layout('layouts.app');
    }
}