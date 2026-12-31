<?php

namespace App\Http\Middleware;

use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $store = StoreSetting::current();

        return [
            ...parent::share($request),
            'appName' => 'SembakoPOS',
            'auth' => [
                'user' => fn () => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'username' => $request->user()->username,
                    'role' => $request->user()->role?->name,
                    'role_label' => \App\Support\Format::roleLabel($request->user()->role?->name),
                ] : null,
            ],
            'store' => fn () => [
                'name' => $store->name,
                'brand' => $store->brand(),
                'address_contact' => $store->address_contact,
                'receipt_footer' => $store->receipt_footer,
                'logo_url' => $store->logo_path ? asset('storage/'.$store->logo_path) : null,
                'qris_url' => $store->qris_path ? asset('storage/'.$store->qris_path) : null,
                'bank_details' => $store->bank_details ?? [],
            ],
            'lowStockCount' => fn () => $request->user()
                ? Product::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->count()
                : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
