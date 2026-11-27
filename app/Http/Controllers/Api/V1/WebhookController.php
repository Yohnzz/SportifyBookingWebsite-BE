<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(protected PaymentService $paymentService) {}

    public function handlePaymentWebhook(Request $request, string $provider): JsonResponse
    {
        $result = $this->paymentService->handleWebhook($provider, $request);

        return ApiResponse::success($result, 'Webhook processed successfully');
    }
}
