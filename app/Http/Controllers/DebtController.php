<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use Illuminate\Http\Request;

class DebtController extends Controller
{
    public function index(Request $request)
    {
        $debts = Debt::with(['sale' => ['items']])
            ->when($request->search, fn ($q, $search) => $q->where('customer_name', 'like', "%$search%"))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->orderBy('created_at', 'desc')
            ->get();

        return inertia('Debts/Index', [
            'debts' => $debts,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function pay(Debt $debt)
    {
        if ($debt->status === 'paid') {
            return back()->withErrors(['debt' => 'Utang ini sudah lunas.']);
        }

        $debt->update([
            'status' => 'paid',
            'remaining_amount' => 0,
            'paid_at' => now(),
        ]);

        return back()->with('success', "Hutang {$debt->customer_name} berhasil dilunasi.");
    }
}
