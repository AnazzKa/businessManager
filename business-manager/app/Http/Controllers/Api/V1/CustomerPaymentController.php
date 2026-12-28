<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Payment\StorePaymentRequest;
use App\Http\Resources\Api\V1\CustomerPaymentResource;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Project;
use App\Services\Payment\CustomerPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerPaymentController extends BaseController
{
    public function __construct(private CustomerPaymentService $paymentService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $payments = $this->paymentService->list($request->all());

        return $this->paginatedResponse(
            $payments->through(fn ($p) => new CustomerPaymentResource($p)),
            'Payments retrieved'
        );
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $payment = $this->paymentService->create($data);

        return $this->success(
            new CustomerPaymentResource($payment),
            'Payment recorded successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $payment = CustomerPayment::findOrFail($id);
        $payment = $this->paymentService->show($payment);

        return $this->success(
            new CustomerPaymentResource($payment),
            'Payment retrieved'
        );
    }

    public function reverse(string $id): JsonResponse
    {
        $payment = CustomerPayment::findOrFail($id);

        try {
            $payment = $this->paymentService->reverse($payment);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new CustomerPaymentResource($payment),
            'Payment reversed successfully'
        );
    }

    public function receipt(string $id): JsonResponse
    {
        $payment = CustomerPayment::findOrFail($id);
        $receipt = $this->paymentService->getReceipt($payment);

        return $this->success($receipt, 'Receipt generated');
    }

    public function paymentSummary(string $projectId): JsonResponse
    {
        $project = Project::findOrFail($projectId);
        $summary = $this->paymentService->getPaymentSummary($project);

        return $this->success($summary, 'Payment summary retrieved');
    }

    public function paymentHistory(string $customerId, Request $request): JsonResponse
    {
        $customer = Customer::findOrFail($customerId);
        $payments = $this->paymentService->getPaymentHistory($customer, $request->all());

        return $this->paginatedResponse(
            $payments->through(fn ($p) => new CustomerPaymentResource($p)),
            'Payment history retrieved'
        );
    }
}
