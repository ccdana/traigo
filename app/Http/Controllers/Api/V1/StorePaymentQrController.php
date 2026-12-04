<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Store\PaymentQr;
use App\Services\Store\StoreSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorePaymentQrController extends Controller
{
    public function show(StoreSettings $settings): JsonResponse
    {
        return $this->respond($settings->paymentQrUrl());
    }

    public function store(Request $request, PaymentQr $qr, StoreSettings $settings): JsonResponse
    {
        $qr->upload($request);

        return $this->show($settings);
    }

    public function destroy(Request $request, PaymentQr $qr): JsonResponse
    {
        $qr->remove($request->user());

        return $this->respond(null);
    }

    private function respond(?string $url): JsonResponse
    {
        return response()->json(['data' => ['payment_qr_url' => $url === null ? null : url($url)]])
            ->header('Cache-Control', 'private, no-store');
    }
}
