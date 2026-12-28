<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Models\Expense;
use App\Services\ActivityLogger;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;

class ExpenseController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $expense = Expense::create([
            'user_id' => $request->user()->id,
            'spent_at' => $data['spent_at'],
            'category' => $data['category'],
            'description' => $data['description'],
            'amount' => $data['amount'],
        ]);

        $this->activity->log(
            $request->user(),
            'expense.created',
            "mencatat pengeluaran {$expense->category}",
            'Pengeluaran • '.Format::rupiah($expense->amount)." ({$expense->description})",
            $expense,
        );

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }
}
