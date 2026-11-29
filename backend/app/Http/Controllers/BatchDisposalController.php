<?php

namespace App\Http\Controllers;

use App\Http\Requests\BatchDisposalRequest;
use App\Http\Resources\BatchDisposalResource;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;

class BatchDisposalController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function store(BatchDisposalRequest $request): JsonResponse
    {
        $disposal = $this->stock->dispose(
            (int) $request->validated('batch_id'),
            $request->validated('reason'),
            $request->user(),
        );

        return response()->json([
            'data' => (new BatchDisposalResource($disposal))->resolve($request),
            'message' => 'Batch berhasil dimusnahkan.',
        ], 201);
    }
}
