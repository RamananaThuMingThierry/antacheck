<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StorePaymentMethodRequest;
use App\Http\Requests\Web\UpdatePaymentMethodRequest;
use App\Services\PaymentMethodService;
use Illuminate\Http\JsonResponse;

class PaymentMethodController extends Controller
{
    public function index(PaymentMethodService $paymentMethods): JsonResponse
    {
        return response()->json(['data' => $paymentMethods->getAll()]);
    }

    public function store(StorePaymentMethodRequest $request, PaymentMethodService $paymentMethods): JsonResponse
    {
        return response()->json(['data' => $paymentMethods->create($request->validated())], 201);
    }

    public function update(UpdatePaymentMethodRequest $request, int $paymentMethodId, PaymentMethodService $paymentMethods): JsonResponse
    {
        return response()->json(['data' => $paymentMethods->update($paymentMethodId, $request->validated())]);
    }

    public function destroy(int $paymentMethodId, PaymentMethodService $paymentMethods): JsonResponse
    {
        $paymentMethods->delete($paymentMethodId);

        return response()->json(['message' => 'Payment method deleted.']);
    }
}
