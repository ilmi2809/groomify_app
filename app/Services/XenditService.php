<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class XenditService
{
    public function createInvoice(Reservation $reservation, string $successUrl, string $failureUrl): array
    {
        $secretKey = (string) config('xendit.secret_key');

        if ($secretKey === '') {
            throw new RuntimeException('Konfigurasi Xendit belum lengkap. Isi secret key dulu.');
        }

        $externalId = $reservation->merchant_order_id ?: sprintf('GRM-%d-%s', $reservation->id, now()->format('YmdHis'));

        $payload = [
            'external_id' => $externalId,
            'amount' => (int) $reservation->total,
            'description' => 'Reservasi '.$reservation->service->name.' - '.($reservation->capster ? $reservation->capster->name : 'Otomatis'),
            'invoice_duration' => (int) config('xendit.invoice_duration', 1800),
            'currency' => 'IDR',
            'success_redirect_url' => $successUrl,
            'failure_redirect_url' => $failureUrl,
            'customer' => [
                'given_names' => $reservation->user->name,
                'email' => $reservation->user->email,
                'mobile_number' => $this->normalizePhoneNumber($reservation->user->phone),
            ],
            'payment_methods' => ['QRIS'],
            'items' => [
                [
                    'name' => $reservation->service->name,
                    'currency' => 'IDR',
                    'price' => (int) $reservation->subtotal,
                    'quantity' => 1,
                    'category' => 'Service',
                ],
                [
                    'name' => 'Biaya layanan',
                    'currency' => 'IDR',
                    'price' => (int) $reservation->fee,
                    'quantity' => 1,
                    'category' => 'Fee',
                ],
            ],
            'metadata' => [
                'reservation_id' => $reservation->id,
                'capster' => $reservation->capster ? $reservation->capster->name : 'Otomatis',
                'service' => $reservation->service->name,
            ],
        ];

        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post(rtrim((string) config('xendit.base_url'), '/').'/v2/invoices', $payload);

        if ($response->failed()) {
            $responseBody = trim($response->body());

            throw new RuntimeException(
                'Gagal menghubungi Xendit. HTTP '.$response->status().($responseBody !== '' ? ' · '.$responseBody : '.')
            );
        }

        $data = $response->json();

        if (empty($data['invoice_url']) || empty($data['id'])) {
            throw new RuntimeException('Xendit tidak mengembalikan invoice URL yang valid.');
        }

        return [
            'merchant_order_id' => $externalId,
            'payment_reference' => $data['id'],
            'payment_url' => $data['invoice_url'],
            'payment_channel_code' => 'QRIS',
            'gateway_payload' => $data,
        ];
    }

    public function checkInvoiceStatus(Reservation $reservation): Reservation
    {
        if ($reservation->payment_status === 'Lunas' || $reservation->status === 'Dibatalkan' || $reservation->payment_status === 'Kedaluwarsa' || ! $reservation->payment_reference) {
            return $reservation;
        }

        $secretKey = (string) config('xendit.secret_key');
        if ($secretKey === '') {
            return $reservation;
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withBasicAuth($secretKey, '')
                ->acceptJson()
                ->timeout(10)
                ->get(rtrim((string) config('xendit.base_url'), '/').'/v2/invoices/'.$reservation->payment_reference);

            if ($response->successful()) {
                $data = $response->json();
                return $this->applyStatusPayload($reservation, $data);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $reservation;
    }

    public function isValidCallback(?string $callbackToken): bool
    {
        $configuredToken = (string) config('xendit.webhook_token');

        return $configuredToken !== ''
            && $callbackToken !== null
            && hash_equals($configuredToken, $callbackToken);
    }

    public function applyStatusPayload(Reservation $reservation, array $payload): Reservation
    {
        if ($reservation->status === 'Dibatalkan' || $reservation->payment_status === 'Kedaluwarsa') {
            return $reservation;
        }
        $status = strtoupper((string) ($payload['status'] ?? data_get($payload, 'data.status') ?? ''));

        if ($status === '' && is_string($payload['event'] ?? null)) {
            $event = strtolower((string) $payload['event']);
            $status = str_contains($event, 'succeed') || str_contains($event, 'complete') ? 'SUCCEEDED' : $status;
        }

        $isPaid = in_array($status, ['PAID', 'SUCCEEDED', 'COMPLETED'], true);
        $isExpired = in_array($status, ['EXPIRED', 'CANCELED', 'FAILED'], true);
        $paidAt = $payload['paid_at']
            ?? data_get($payload, 'data.paid_at')
            ?? data_get($payload, 'updated')
            ?? data_get($payload, 'data.updated');

        $reservation->update([
            'status' => $isPaid ? 'Lunas' : ($isExpired ? 'Dibatalkan' : 'Menunggu Pembayaran'),
            'payment_status' => $isPaid ? 'Lunas' : ($isExpired ? 'Kedaluwarsa' : 'Menunggu'),
            'payment_reference' => $payload['id']
                ?? $payload['payment_request_id']
                ?? data_get($payload, 'data.payment_request_id')
                ?? $reservation->payment_reference,
            'payment_channel_code' => (string) ($payload['channel_code']
                ?? data_get($payload, 'data.channel_code')
                ?? $payload['payment_channel']
                ?? $payload['payment_method']
                ?? $reservation->payment_channel_code
                ?? 'QRIS'),
            'paid_at' => $isPaid && $paidAt
                ? Carbon::parse((string) $paidAt)
                : ($isPaid ? now() : null),
            'gateway_payload' => $payload,
            'note' => $isPaid
                ? 'Pembayaran QRIS berhasil dikonfirmasi.'
                : ($isExpired
                    ? 'Waktu pembayaran telah kedaluwarsa.'
                    : 'Menunggu konfirmasi pembayaran QRIS.'),
        ]);

        return $reservation->fresh();
    }

    private function normalizePhoneNumber(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return '+620000000000';
        }

        if (str_starts_with($digits, '62')) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+62'.substr($digits, 1);
        }

        return '+'.$digits;
    }
}
