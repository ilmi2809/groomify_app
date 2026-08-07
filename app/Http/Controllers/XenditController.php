<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\XenditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class XenditController extends Controller
{
    public function webhook(Request $request, XenditService $xendit): Response
    {
        if (! $xendit->isValidCallback($request->header('x-callback-token'))) {
            return response('Invalid callback token', 400);
        }

        $payload = $request->all();
        $referenceId = (string) (
            $payload['reference_id']
            ?? $payload['external_id']
            ?? data_get($payload, 'data.reference_id')
            ?? ''
        );
        $paymentRequestId = (string) (
            $payload['payment_request_id']
            ?? data_get($payload, 'data.payment_request_id')
            ?? $payload['id']
            ?? ''
        );

        $reservation = Reservation::query()
            ->when($referenceId !== '', fn ($query) => $query->where('merchant_order_id', $referenceId))
            ->when($referenceId === '' && $paymentRequestId !== '', fn ($query) => $query->where('payment_reference', $paymentRequestId))
            ->first();

        if (! $reservation) {
            return response('Reservation not found', 404);
        }

        $xendit->applyStatusPayload($reservation, $payload);

        return response('OK');
    }

    public function return(Request $request): RedirectResponse
    {
        return redirect()
            ->route('reservations.current')
            ->with('status', 'Terima kasih! Pembayaran Anda sedang diproses. Status reservasi akan diperbarui secara otomatis setelah pembayaran terkonfirmasi.');
    }
}
