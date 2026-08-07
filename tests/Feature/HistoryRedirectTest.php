<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_history(): void
    {
        $this->seed();

        $response = $this->get(route('history.index'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'Silakan login terlebih dahulu untuk melihat riwayat reservasi Anda.');
        $this->assertEquals(route('history.index'), session('url.intended'));
    }

    public function test_authenticated_user_can_access_history(): void
    {
        $this->seed();

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('history.index'));

        $response->assertStatus(200);
    }

    public function test_reservation_auto_cancelled_after_10_minutes(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $reservation = \App\Models\Reservation::create([
            'user_id' => $user->id,
            'service_id' => \App\Models\Service::first()->id,
            'capster_id' => \App\Models\Capster::first()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_status' => 'Menunggu',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
        ]);

        $reservation->created_at = now()->subMinutes(11);
        $reservation->save();

        $this->actingAs($user)->get(route('history.index'));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Dibatalkan',
            'payment_status' => 'Kedaluwarsa',
        ]);
    }

    public function test_user_can_manually_cancel_unpaid_reservation(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $reservation = \App\Models\Reservation::create([
            'user_id' => $user->id,
            'service_id' => \App\Models\Service::first()->id,
            'capster_id' => \App\Models\Capster::first()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_status' => 'Menunggu',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
        ]);

        $response = $this->actingAs($user)->post(route('reservations.cancel', $reservation));

        $response->assertRedirect(route('history.index'));
        $response->assertSessionHas('status', 'Reservasi Anda telah berhasil dibatalkan.');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Dibatalkan',
            'payment_status' => 'Kedaluwarsa',
        ]);
    }
}
