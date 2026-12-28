<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class SupplierController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());
        $this->activity->log(
            $request->user(),
            'supplier.created',
            "menambahkan supplier {$supplier->name}",
            'Data Supplier • Supplier baru ditambahkan',
            $supplier,
        );

        return back()->with('success', "Supplier {$supplier->name} berhasil ditambahkan.");
    }
}
