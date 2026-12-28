<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Customer\StoreCustomerRequest;
use App\Http\Requests\Api\V1\Customer\UpdateCustomerRequest;
use App\Http\Resources\Api\V1\BuildingResource;
use App\Http\Resources\Api\V1\CustomerResource;
use App\Http\Resources\Api\V1\CustomerPaymentResource;
use App\Http\Resources\Api\V1\ProjectResource;
use App\Models\Customer;
use App\Services\Customer\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends BaseController
{
    public function __construct(private CustomerService $customerService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $customers = $this->customerService->list($request->all());

        return $this->paginatedResponse(
            $customers->through(fn ($c) => new CustomerResource($c)),
            'Customers retrieved'
        );
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        if (!$request->user()) {
            return $this->error('Authentication failed: no user found. Make sure you send Bearer token in Authorization header.', 401);
        }

        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $customer = $this->customerService->create($data);

        return $this->success(
            new CustomerResource($customer),
            'Customer created successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $customer = Customer::withCount(['buildings', 'projects'])->findOrFail($id);

        return $this->success(
            new CustomerResource($customer),
            'Customer retrieved'
        );
    }

    public function update(UpdateCustomerRequest $request, string $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $customer = $this->customerService->update($customer, $request->validated());

        return $this->success(
            new CustomerResource($customer),
            'Customer updated successfully'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $this->customerService->delete($customer);

        return $this->success(null, 'Customer deleted successfully');
    }

    public function buildings(string $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $buildings = $this->customerService->getBuildings($customer);

        return $this->success(
            BuildingResource::collection($buildings),
            'Customer buildings retrieved'
        );
    }

    public function projects(string $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $projects = $this->customerService->getProjects($customer);

        return $this->success(
            ProjectResource::collection($projects),
            'Customer projects retrieved'
        );
    }

    public function payments(Request $request, string $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $payments = $this->customerService->getPayments($customer, $request->all());

        return $this->paginatedResponse(
            $payments->through(fn ($p) => new CustomerPaymentResource($p)),
            'Customer payments retrieved'
        );
    }

    public function statement(Request $request, string $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $statement = $this->customerService->getStatement($customer, $request->all());

        return $this->success($statement, 'Customer statement retrieved');
    }
}
