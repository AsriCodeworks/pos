<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShiftController extends Controller
{
    public function index()
    {
        $shifts = Auth::user()->shifts()->latest()->paginate(10);
        return view('shifts.index', compact('shifts'));
    }

    public function startShift(Request $request)
    {
        $request->validate([
            'starting_balance' => 'required|numeric|min:0',
        ]);

        $shift = Shift::create([
            'user_id' => Auth::id(),
            'started_at' => now(),
            'starting_balance' => $request->starting_balance,
            'status' => 'open',
        ]);

        return redirect()->route('dashboard')->with('success', 'Shift started.');
    }

    public function endShift(Shift $shift, Request $request)
    {
        $request->validate([
            'actual_ending_balance' => 'required|numeric|min:0',
        ]);

        if ($shift->status !== 'open') {
            return back()->withErrors('Shift already closed.');
        }

        $shift->update([
            'ended_at' => now(),
            'actual_ending_balance' => $request->actual_ending_balance,
            'status' => 'closed',
        ]);

        return redirect()->route('dashboard')->with('success', 'Shift ended.');
    }
}
