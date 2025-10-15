<?php

namespace App\Livewire\Shifts;

use Livewire\Component;
use App\Models\Shift;
use Illuminate\Support\Facades\Auth;

class ShiftManager extends Component
{
    public $starting_balance;

    public $activeShift;

    public function mount()
    {
        // Ambil shift aktif user saat ini
        $this->activeShift = Shift::where('user_id', Auth::id())
                                  ->where('status', 'open')
                                  ->first();
    }

    public function startShift()
    {
        // Validasi input
        $this->validate([
            'starting_balance' => 'required|numeric|min:0',
        ]);

        // Cek apakah sudah ada shift open
        if ($this->activeShift) {
            session()->flash('error', 'Anda sudah memiliki shift yang sedang berjalan.');
            return;
        }

        // Buat shift baru dengan status 'open'
        $shift = Shift::create([
            'user_id' => Auth::id(),
            'started_at' => now(),
            'starting_balance' => $this->starting_balance,
            'status' => 'open', // PENTING: ENUM harus 'open'
        ]);

        $this->activeShift = $shift;

        session()->flash('success', 'Shift baru berhasil dimulai.');
    }

    public function endShift()
    {
        if (!$this->activeShift) {
            session()->flash('error', 'Tidak ada shift yang sedang berjalan.');
            return;
        }

        $this->activeShift->update([
            'status' => 'closed', // PENTING: ENUM harus 'closed'
            'ended_at' => now(),
        ]);

        $this->activeShift = null;

        session()->flash('success', 'Shift berhasil ditutup.');
    }

    public function render()
    {
        // Ambil semua shift user
        $shifts = Shift::where('user_id', Auth::id())
                       ->orderBy('started_at', 'desc')
                       ->get();

        return view('livewire.shifts.index', [
            'shifts' => $shifts,
        ])->layout('layouts.app');
    }
}
