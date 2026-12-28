<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Account\StoreAccountRequest;
use App\Http\Requests\Api\V1\Account\TransferRequest;
use App\Http\Requests\Api\V1\Account\UpdateAccountRequest;
use App\Http\Resources\Api\V1\AccountResource;
use App\Http\Resources\Api\V1\TransactionResource;
use App\Models\Account;
use App\Services\Account\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends BaseController
{
    public function __construct(private AccountService $accountService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $accounts = $this->accountService->list($request->all());

        return $this->paginatedResponse(
            $accounts->through(fn ($a) => new AccountResource($a)),
            'Accounts retrieved'
        );
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $account = $this->accountService->create($data);

        return $this->success(
            new AccountResource($account),
            'Account created successfully',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $account = Account::findOrFail($id);

        return $this->success(
            new AccountResource($account),
            'Account retrieved'
        );
    }

    public function update(UpdateAccountRequest $request, string $id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $account = $this->accountService->update($account, $request->validated());

        return $this->success(
            new AccountResource($account),
            'Account updated successfully'
        );
    }

    public function transfer(TransferRequest $request): JsonResponse
    {
        try {
            $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
            $result = $this->accountService->transfer($data);

            return $this->success([
                'out_transaction' => new TransactionResource($result['out_transaction']),
                'in_transaction' => new TransactionResource($result['in_transaction']),
                'from_account' => new AccountResource($result['from_account']),
                'to_account' => new AccountResource($result['to_account']),
            ], 'Transfer completed successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
