<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Payments\StripeEventInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StripeWebhookController
{
    public function __invoke(
        Request $request,
        StripeEventInbox $inbox
    ): JsonResponse {
        $record = $inbox->ingest(
            $request->getContent(),
            (string) $request->header('Stripe-Signature', '')
        );

        return response()->json([
            'received' => true,
            'status' => $record->status,
        ])->header('Cache-Control', 'no-store');
    }
}