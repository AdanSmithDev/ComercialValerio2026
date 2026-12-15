<?php

namespace App\Http\Controllers\Api;

use App\Actions\Sales\RegisterSale;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApiSaleRequest;
use App\Http\Resources\Api\SaleResource;
use Illuminate\Http\JsonResponse;

class SaleController extends Controller
{
    /** RNF-006 / RF-030, RF-048 / CU-30. */
    public function __invoke(ApiSaleRequest $request, RegisterSale $registerSale): JsonResponse
    {
        $data = $request->saleData();
        $sale = $registerSale->handle($data['user'], $data['submission'], $data['customer'], $data['lines'], $data['payments']);

        return new SaleResource($sale)->response()->setStatusCode($sale->wasRecentlyCreated ? 201 : 200);
    }
}
