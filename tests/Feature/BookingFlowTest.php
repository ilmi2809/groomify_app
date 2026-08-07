<?php

namespace Tests\Feature;

use App\Models\Capster;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_services_but_booking_requires_login(): void
    {
        $this->seed();

        $this->get(route('booking.services'))->assertOk();
    }

    public function test_selecting_service_as_guest_stores_booking_and_redirects_to_login(): void
    {
        $this->seed();

        $service = Service::query()->firstOrFail();
        $capster = Capster::query()->firstOrFail();

        $this->post(route('booking.store'), [
            'service_id' => $service->id,
            'capster_id' => $capster->id,
            'date' => '2026-10-06',
            'time' => '11:00',
        ])->assertRedirect(route('login'));

        $this->assertSame($service->id, session('booking.service_id'));
    }

    public function test_authenticated_user_can_complete_booking_flow(): void
    {
        $this->seed();
        config()->set('xendit.secret_key', 'xnd_development_test');

        Http::fake([
            'https://api.xendit.co/v2/invoices' => Http::response([
                'id' => 'inv-test-123',
                'external_id' => 'GRM-1-20260718010101',
                'status' => 'PENDING',
                'invoice_url' => 'https://checkout.xendit.co/web/mock-123',
            ], 200),
        ]);

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $capster = Capster::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('booking.store'), [
                'service_id' => $service->id,
                'capster_id' => $capster->id,
                'date' => '2026-10-06',
                'time' => '11:00',
            ])
            ->assertRedirect(route('booking.payment'));

        $this->actingAs($user)
            ->get(route('booking.payment'))
            ->assertRedirect(); // should redirect directly to reservations.show

        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'payment_reference' => 'inv-test-123',
            'payment_status' => 'Menunggu',
        ]);
    }

    public function test_xendit_webhook_marks_reservation_as_paid(): void
    {
        $this->seed();
        config()->set('xendit.webhook_token', 'xendit-webhook-test');

        $reservation = Reservation::query()->create([
            'user_id' => User::query()->where('email', 'john@groomify.test')->firstOrFail()->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'capster_id' => Capster::query()->firstOrFail()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Menunggu',
            'merchant_order_id' => 'GRM-TEST-001',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
        ]);

        $this->postJson(route('xendit.webhook'), [
            'id' => 'inv-test-001',
            'external_id' => 'GRM-TEST-001',
            'status' => 'PAID',
            'payment_channel' => 'QRIS',
            'paid_at' => now()->toIso8601String(),
        ], [
            'x-callback-token' => 'xendit-webhook-test',
        ])->assertOk();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Lunas',
            'payment_status' => 'Lunas',
            'payment_reference' => 'inv-test-001',
            'payment_channel_code' => 'QRIS',
        ]);
    }

    public function test_check_invoice_status_updates_database_from_api(): void
    {
        $this->seed();
        config()->set('xendit.secret_key', 'xnd_development_test');
        config()->set('xendit.base_url', 'https://api.xendit.co');

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'capster_id' => Capster::query()->firstOrFail()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Menunggu',
            'payment_reference' => 'inv-api-test-001',
            'merchant_order_id' => 'GRM-TEST-002',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://api.xendit.co/v2/invoices/inv-api-test-001' => \Illuminate\Support\Facades\Http::response([
                'id' => 'inv-api-test-001',
                'external_id' => 'GRM-TEST-002',
                'status' => 'PAID',
                'payment_channel' => 'QRIS',
                'paid_at' => now()->toIso8601String(),
            ], 200)
        ]);

        $this->actingAs($user)
            ->get(route('reservations.show', $reservation))
            ->assertOk();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Lunas',
            'payment_status' => 'Lunas',
        ]);
    }

    public function test_cannot_book_already_reserved_slot(): void
    {
        $this->seed();
        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $capster = Capster::query()->firstOrFail();
        
        Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'capster_id' => $capster->id,
            'status' => 'Lunas',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => \Illuminate\Support\Carbon::parse('2026-10-06 11:00'),
            'ends_at' => \Illuminate\Support\Carbon::parse('2026-10-06 11:45'),
        ]);

        $this->actingAs($user)
            ->post(route('booking.store'), [
                'service_id' => $service->id,
                'capster_id' => $capster->id,
                'date' => '2026-10-06',
                'time' => '11:00',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Jadwal ini sudah dipesan oleh pelanggan lain. Silakan pilih waktu yang berbeda.');
    }

    public function test_cancelled_reservation_status_is_preserved_when_checking_invoice(): void
    {
        $this->seed();
        config()->set('xendit.secret_key', 'xnd_development_test');
        config()->set('xendit.base_url', 'https://api.xendit.co');

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'capster_id' => Capster::query()->firstOrFail()->id,
            'status' => 'Dibatalkan',
            'payment_method' => 'QRIS',
            'payment_status' => 'Kedaluwarsa',
            'payment_reference' => 'inv-cancelled-001',
            'merchant_order_id' => 'GRM-CANCELLED-001',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
        ]);

        Http::fake([
            'https://api.xendit.co/v2/invoices/inv-cancelled-001' => Http::response([
                'id' => 'inv-cancelled-001',
                'external_id' => 'GRM-CANCELLED-001',
                'status' => 'PENDING',
            ], 200),
        ]);

        $this->actingAs($user)
            ->get(route('reservations.show', $reservation))
            ->assertOk();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Dibatalkan',
            'payment_status' => 'Kedaluwarsa',
        ]);
    }

    public function test_booking_flow_with_optional_capster_auto_assigns(): void
    {
        $this->seed();
        config()->set('xendit.secret_key', 'xnd_development_test');

        Http::fake([
            'https://api.xendit.co/v2/invoices' => Http::response([
                'id' => 'inv-test-456',
                'external_id' => 'GRM-2-20260718010102',
                'status' => 'PENDING',
                'invoice_url' => 'https://checkout.xendit.co/web/mock-456',
            ], 200),
        ]);

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('booking.store'), [
                'service_id' => $service->id,
                'capster_id' => '',
                'date' => '2026-10-06',
                'time' => '11:00',
            ])
            ->assertRedirect(route('booking.payment'));

        $this->actingAs($user)
            ->get(route('booking.payment'))
            ->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'payment_reference' => 'inv-test-456',
            'payment_status' => 'Menunggu',
        ]);

        $reservation = Reservation::where('payment_reference', 'inv-test-456')->firstOrFail();
        $this->assertNotNull($reservation->capster_id);
    }

    public function test_reservation_calculates_estimated_wait_time_correctly(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $capster = Capster::query()->firstOrFail();

        $unpaid = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'capster_id' => $capster->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Menunggu',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addHours(2),
            'ends_at' => now()->addHours(2)->addMinutes(45),
        ]);

        $this->assertFalse($unpaid->isConfirmedOrPaid());
        $this->assertNull($unpaid->estimatedWaitTime());

        $paid = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'capster_id' => $capster->id,
            'status' => 'Terkonfirmasi',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addHours(2)->addMinutes(15),
            'ends_at' => now()->addHours(3),
        ]);

        $this->assertTrue($paid->isConfirmedOrPaid());
        $this->assertNotNull($paid->estimatedWaitTime());
        $this->assertStringContainsString('Jam', $paid->estimatedWaitTime());

        $completed = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'capster_id' => $capster->id,
            'status' => 'Selesai',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->subHours(2),
            'ends_at' => now()->subHours(1),
        ]);

        $this->assertNull($completed->estimatedWaitTime());
    }

    public function test_cannot_book_past_time_slot(): void
    {
        $this->seed();
        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $capster = Capster::query()->firstOrFail();

        $yesterdayDate = now()->subDay()->format('Y-m-d');

        $this->actingAs($user)
            ->post(route('booking.store'), [
                'service_id' => $service->id,
                'capster_id' => $capster->id,
                'date' => $yesterdayDate,
                'time' => '10:00',
            ])
            ->assertSessionHasErrors('time');
    }
}
