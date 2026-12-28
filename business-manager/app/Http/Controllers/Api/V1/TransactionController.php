<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\TransactionResource;
use App\Models\Transaction;
use App\Services\Account\CashbookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends BaseController
{
    public function __construct(private CashbookService $cashbookService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $transactions = $this->cashbookService->getTransactions($request->all());

        return $this->paginatedResponse(
            $transactions->through(fn ($t) => new TransactionResource($t)),
            'Transactions retrieved'
        );
    }

    public function show(string $id): JsonResponse
    {
        $transaction = Transaction::findOrFail($id);
        $transaction = $this->cashbookService->show($transaction);

        return $this->success(
            new TransactionResource($transaction),
            'Transaction retrieved'
        );
    }

    public function cashbookSummary(Request $request): JsonResponse
    {
        $summary = $this->cashbookService->getSummary($request->all());

        return $this->success($summary, 'Cashbook summary retrieved');
    }

    public function cashbookStatement(Request $request): JsonResponse
    {
        $statement = $this->cashbookService->getStatement($request->all());

        return $this->success($statement, 'Cashbook statement retrieved');
    }
}
