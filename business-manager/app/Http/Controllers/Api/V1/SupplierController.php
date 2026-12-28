<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Supplier\StoreSupplierRequest;
use App\Http\Requests\Api\V1\Supplier\UpdateSupplierRequest;
use App\Http\Resources\Api\V1\SupplierResource;
use App\Http\Resources\Api\V1\TransactionResource;
use App\Models\Supplier;
use App\Services\Expense\SupplierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends BaseController
{
    public function __construct(private SupplierService $supplierService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $suppliers = $this->supplierService->list($request->all());

        return $this->paginatedResponse(
            $suppliers->through(fn ($s) => new SupplierResource($s)),
            'Suppliers retrieved'
        );
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $supplier = $this->supplierService->create($data);

        return $this->success(
            new SupplierResource($supplier),
            'Supplier created successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);

        return $this->success(
            new SupplierResource($supplier),
            'Supplier retrieved'
        );
    }

    public function update(UpdateSupplierRequest $request, string $id): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);
        $supplier = $this->supplierService->update($supplier, $request->validated());

        return $this->success(
            new SupplierResource($supplier),
            'Supplier updated successfully'
        );
    }

    public function ledger(string $id, Request $request): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);
        $ledger = $this->supplierService->getLedger($supplier, $request->all());

        return $this->paginatedResponse(
            $ledger->through(fn ($t) => new TransactionResource($t)),
            'Supplier ledger retrieved'
        );
    }

    public function outstanding(string $id): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);
        $outstanding = $this->supplierService->getOutstanding($supplier);

        return $this->success($outstanding, 'Supplier outstanding retrieved');
    }
}
