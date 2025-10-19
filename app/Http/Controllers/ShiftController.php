<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Shift;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ShiftController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    /**
     * Tampilkan wrapper view yang akan mount Livewire component.
     * Jangan mereturn view('livewire.shifts.index') langsung.
     */
    public function index()
    {
        return view('shifts.index');
    }

    /**
     * Handle POST start shift (dipanggil dari form non-Livewire/JS jika diperlukan).
     */
    public function startShift(Request $request)
    {
        $request->validate([
            'starting_balance' => 'required|numeric|min:0',
        ]);

        // pastikan tidak ada shift terbuka untuk user ini
        $open = Shift::where('user_id', Auth::id())
            ->where('status', 'open')
            ->first();

        if ($open) {
            return redirect()->route('shifts.index')->with('error', 'Anda sudah memiliki shift yang sedang berjalan.');
        }

        Shift::create([
            'user_id' => Auth::id(),
            'started_at' => now(),
            'starting_balance' => $request->starting_balance,
            'status' => 'open',
            'opened_by' => Auth::id(),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift dimulai.');
    }

    /**
     * Handle POST end shift (dipanggil dari form non-Livewire/JS jika diperlukan).
     * Jika ingin menutup shift tertentu, kirim input shift_id.
     */
    public function endShift(Request $request)
    {
        $shiftId = $request->input('shift_id');

        $shift = $shiftId
            ? Shift::where('id', $shiftId)->where('user_id', Auth::id())->first()
            : Shift::where('user_id', Auth::id())->where('status', 'open')->latest()->first();

        if (! $shift) {
            return redirect()->route('shifts.index')->with('error', 'Tidak ada shift aktif untuk diakhiri.');
        }

        if ($shift->status !== 'open') {
            return redirect()->route('shifts.index')->with('error', 'Shift sudah ditutup.');
        }

        $shift->update([
            'ended_at' => now(),
            'status' => 'closed',
            'closed_by' => Auth::id(),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift berhasil ditutup.');
    }

    /**
     * Admin-only: show aggregated sales for a given shift (per user who owned the shift)
     * Paginate sales and convert times to UTC+8 for display.
     */
    public function summary(Request $request, $shiftId)
    {
        $shift = Shift::findOrFail($shiftId);

        $start = $shift->started_at ? Carbon::parse($shift->started_at) : null;
        $end = $shift->ended_at ? Carbon::parse($shift->ended_at) : Carbon::now();

        // per-page setting via querystring (fallback 10)
        $perPage = (int) $request->query('perPage', 10);
        if ($perPage <= 0) $perPage = 10;

        // eager-load required relations
        $salesQuery = Sale::with(['items.product', 'payments'])
            ->where('user_id', $shift->user_id);

        if ($start) {
            $salesQuery->where('created_at', '>=', $start);
        }
        if ($end) {
            $salesQuery->where('created_at', '<=', $end);
        }

        // paginate (preserve querystring)
        $sales = $salesQuery->orderBy('created_at', 'asc')->paginate($perPage)->appends($request->query());

        // compute aggregates for current page
        $totalSalesAmount = $sales->getCollection()->sum(fn($s) => $s->total ?? 0);
        $transactionCount = $sales->getCollection()->count();

        $payments = $sales->getCollection()->flatMap(fn($s) => $s->payments ?? collect());

        $paymentsTotal = $payments->sum(fn($p) => $p->amount ?? data_get($p->meta, 'amount', 0));
        $changeTotal = $payments->sum(fn($p) => data_get($p->meta, 'change', data_get($p->meta, 'kembalian', 0)));

        $byMethod = $payments->groupBy(fn($p) => $p->method ?? 'unknown')
            ->map(fn($g) => [
                'count' => $g->count(),
                'amount' => $g->sum(fn($p) => $p->amount ?? data_get($p->meta, 'amount', 0)),
            ]);

        return view('shifts.summary', [
            'shift' => $shift,
            'sales' => $sales,
            'totalSalesAmount' => $totalSalesAmount,
            'transactionCount' => $transactionCount,
            'paymentsTotal' => $paymentsTotal,
            'changeTotal' => $changeTotal,
            'byMethod' => $byMethod,
            'tz' => 'Asia/Makassar',
            'perPage' => $perPage,
        ])->with('title', 'Shift Summary');
    }
}
