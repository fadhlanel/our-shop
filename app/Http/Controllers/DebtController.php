<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DebtController extends Controller
{
    public function index(Request $request)
    {
        $debts = Debt::with(['sale' => ['items']])
            ->when($request->search, fn ($q, $search) => $q->where('customer_name', 'like', "%$search%"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (Debt $debt) => Str::lower(trim($debt->customer_name)))
            ->map(function ($group) {
                $group = $group->values();
                $unpaid = $group->filter(fn (Debt $debt) => $debt->status !== 'paid');
                $allPaid = $unpaid->isEmpty();
                $latest = $group->first();
                $total = $group->sum(fn (Debt $debt) => (float) $debt->total_amount);
                $remaining = $unpaid->sum(fn (Debt $debt) => (float) $debt->remaining_amount);
                $nextDue = $unpaid->pluck('due_date')->filter()->sort()->first();

                return [
                    'id' => $latest->id,
                    'customer_name' => $latest->customer_name,
                    'total_amount' => $total,
                    'remaining_amount' => $allPaid ? 0 : $remaining,
                    'status' => $allPaid ? 'paid' : 'unpaid',
                    'due_date' => $allPaid ? null : $nextDue,
                    'paid_at' => $allPaid ? $group->pluck('paid_at')->filter()->max() : null,
                    'created_at' => $latest->created_at,
                    'transaction_count' => $group->count(),
                    'sale' => $latest->sale,
                    'sales' => $group->map(fn (Debt $debt) => [
                        'id' => $debt->sale?->id,
                        'invoice_number' => $debt->sale?->invoice_number,
                        'total_amount' => (float) $debt->total_amount,
                        'remaining_amount' => (float) $debt->remaining_amount,
                        'status' => $debt->status,
                        'due_date' => $debt->due_date,
                        'created_at' => $debt->created_at,
                        'items' => $debt->sale?->items ?? [],
                    ])->values(),
                ];
            })
            ->when($request->status, fn ($groups, $status) => $groups->where('status', $status))
            ->values();

        return inertia('Debts/Index', [
            'debts' => $debts,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function pay(Debt $debt)
    {
        $debts = Debt::where('status', '!=', 'paid')
            ->whereRaw('LOWER(TRIM(customer_name)) = ?', [Str::lower(trim($debt->customer_name))])
            ->get();

        if ($debts->isEmpty()) {
            return back()->withErrors(['debt' => 'Utang ini sudah lunas.']);
        }

        foreach ($debts as $item) {
            $item->update([
                'status' => 'paid',
                'remaining_amount' => 0,
                'paid_at' => now(),
            ]);
        }

        return back()->with('success', "Hutang {$debt->customer_name} berhasil dilunasi.");
    }
}
