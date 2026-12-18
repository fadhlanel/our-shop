<?php
namespace App\Http\Controllers;
use App\Http\Requests\StoreSaleRequest;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
class SaleController extends Controller { public function store(StoreSaleRequest $request, SaleService $service): JsonResponse { return response()->json($service->create($request->validated(), $request->user()->id), 201); } }
