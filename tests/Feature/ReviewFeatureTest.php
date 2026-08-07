<?php

namespace Tests\Feature;

use App\Models\Capster;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReviewFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_review_for_completed_reservation(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $capster = Capster::query()->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'capster_id' => $capster->id,
            'status' => 'Selesai',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 100000,
            'fee' => 2000,
            'total' => 102000,
            'reserved_at' => Carbon::parse('2026-07-10 10:00:00'),
            'ends_at' => Carbon::parse('2026-07-10 10:45:00'),
            'note' => 'Reservasi test review.',
        ]);

        $this->actingAs($user)
            ->post(route('reservations.review.store', $reservation), [
                'rating' => 5,
                'title' => 'Bagus banget',
                'comment' => 'Booking cepat, capster ramah, dan hasil potongannya bersih.',
            ])
            ->assertRedirect(route('reservations.show', $reservation));

        $this->assertDatabaseHas('reviews', [
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'rating' => 5,
            'title' => 'Bagus banget',
        ]);
    }

    public function test_user_cannot_submit_review_for_future_reservation(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $reservation = Reservation::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'Selesai')
            ->latest('reserved_at')
            ->firstOrFail();

        $this->actingAs($user)
            ->post(route('reservations.review.store', $reservation), [
                'rating' => 4,
                'comment' => 'Belum waktunya direview.',
            ])
            ->assertForbidden();
    }
}
