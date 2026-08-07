<?php

namespace Database\Seeders;

use App\Models\Capster;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $services = collect([
            [
                'slug' => 'regular-service',
                'name' => 'Regular Service',
                'description' => "Groomy\'s Cut / Skin Fade / Long Trim",
                'duration_minutes' => 45,
                'price' => 50000,
                'badge' => 'Essential',
            ],
            [
                'slug' => 'fresh',
                'name' => 'Fresh',
                'description' => 'Haircut + Face Mask',
                'duration_minutes' => 60,
                'price' => 110000,
                'badge' => 'Fresh Look',
            ],
            [
                'slug' => 'relax',
                'name' => 'Relax',
                'description' => 'Haircut + Face Mask + Head Massage',
                'duration_minutes' => 75,
                'price' => 135000,
                'badge' => 'Best Choice',
            ],
            [
                'slug' => 'complete-grooming',
                'name' => 'Complete Grooming',
                'description' => 'Haircut + Face Mask + Head Massage + Australian Shaving',
                'duration_minutes' => 90,
                'price' => 170000,
                'badge' => 'Executive',
            ],
        ]);

        $capsters = collect([
            ['slug' => 'agung', 'name' => 'AGUNG', 'role' => 'Beard Styling Expert', 'experience_years' => 12, 'rating' => 5.0, 'specialty' => 'Classic Cut, Hot Towel Shave', 'availability_note' => 'Tersedia hari ini · 10:00 WIB', 'sort_order' => 1],
            ['slug' => 'herdi', 'name' => 'HERDI', 'role' => 'Hair Spa & Treatment', 'experience_years' => 6, 'rating' => 4.9, 'specialty' => 'Buzz Cut, Hair Styling, Color', 'availability_note' => 'Tersedia hari ini · 11:30 WIB', 'sort_order' => 2],
            ['slug' => 'nanda', 'name' => 'NANDA', 'role' => 'Master of Classic Fade', 'experience_years' => 8, 'rating' => 4.8, 'specialty' => 'Fade, Pompadour, Beard Sculpting', 'availability_note' => 'Tersedia hari ini · 13:00 WIB', 'sort_order' => 3],
        ]);

        Service::query()->upsert($services->all(), ['slug'], ['name', 'description', 'duration_minutes', 'price', 'badge']);
        Capster::query()->upsert($capsters->all(), ['slug'], ['name', 'role', 'experience_years', 'rating', 'specialty', 'availability_note', 'sort_order']);

        $user = User::query()->updateOrCreate(
            ['email' => 'john@groomify.test'],
            [
                'name' => 'John',
                'username' => 'john',
                'phone' => '+62 822 9922 5991',
                'password' => Hash::make('password123'),
            ],
        );

        $serviceMap = Service::query()->pluck('id', 'slug');
        $capsterMap = Capster::query()->pluck('id', 'slug');

        $reservations = [
            [
                'user_id' => $user->id,
                'service_id' => $serviceMap['regular-service'],
                'capster_id' => $capsterMap['agung'],
                'status' => 'Selesai',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 50000,
                'fee' => 2000,
                'total' => 52000,
                'reserved_at' => Carbon::parse('2026-06-24 14:30:00'),
                'ends_at' => Carbon::parse('2026-06-24 15:15:00'),
                'note' => 'Rapikan samping dan belakang.',
            ],
            [
                'user_id' => $user->id,
                'service_id' => $serviceMap['fresh'],
                'capster_id' => $capsterMap['herdi'],
                'status' => 'Selesai',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 110000,
                'fee' => 2000,
                'total' => 112000,
                'reserved_at' => Carbon::parse('2026-07-05 10:00:00'),
                'ends_at' => Carbon::parse('2026-07-05 11:00:00'),
                'note' => 'Tambahkan face mask setelah haircut.',
            ],
            [
                'user_id' => $user->id,
                'service_id' => $serviceMap['relax'],
                'capster_id' => $capsterMap['agung'],
                'status' => 'Lunas',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 135000,
                'fee' => 2000,
                'total' => 137000,
                'reserved_at' => Carbon::parse('2026-08-12 10:30:00'),
                'ends_at' => Carbon::parse('2026-08-12 11:45:00'),
                'note' => 'Pakai cooling shampoo.',
            ],
        ];

        foreach ($reservations as $reservation) {
            Reservation::query()->updateOrCreate(
                [
                    'user_id' => $reservation['user_id'],
                    'service_id' => $reservation['service_id'],
                    'capster_id' => $reservation['capster_id'],
                    'reserved_at' => $reservation['reserved_at'],
                ],
                $reservation,
            );
        }

        $testUser = User::query()->updateOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
            'username' => 'testuser',
            'phone' => '+62 811 0000 0000',
            'password' => Hash::make('password123'),
        ]);

        $guestReviewer = User::query()->updateOrCreate([
            'email' => 'fajar@groomify.test',
        ], [
            'name' => 'Fajar',
            'username' => 'fajar',
            'phone' => '+62 812 1000 2200',
            'password' => Hash::make('password123'),
        ]);

        $completedReservation = Reservation::query()
            ->where('user_id', $user->id)
            ->where('status', 'Selesai')
            ->first();

        if ($completedReservation) {
            Review::query()->updateOrCreate(
                ['reservation_id' => $completedReservation->id],
                [
                    'user_id' => $user->id,
                    'service_id' => $completedReservation->service_id,
                    'capster_id' => $completedReservation->capster_id,
                    'rating' => 5,
                    'title' => 'Hasilnya rapih',
                    'comment' => 'Potongannya rapih, capsternya enak diajak diskusi, dan hasil akhirnya sesuai yang diminta.',
                ],
            );
        }

        $fajarReservation = Reservation::query()->updateOrCreate(
            [
                'user_id' => $guestReviewer->id,
                'service_id' => $serviceMap['complete-grooming'],
                'capster_id' => $capsterMap['herdi'],
                'reserved_at' => Carbon::parse('2026-05-09 16:00:00'),
            ],
            [
                'status' => 'Selesai',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 170000,
                'fee' => 2000,
                'total' => 172000,
                'ends_at' => Carbon::parse('2026-05-09 17:30:00'),
                'note' => 'Perawatan lengkap dengan shaving.',
            ],
        );

        Review::query()->updateOrCreate(
            ['reservation_id' => $fajarReservation->id],
            [
                'user_id' => $guestReviewer->id,
                'service_id' => $fajarReservation->service_id,
                'capster_id' => $fajarReservation->capster_id,
                'rating' => 5,
                'title' => 'Nyaman dan presisi',
                'comment' => 'Pelayanannya tenang, hasil cukurnya bersih, dan finishing-nya terasa premium.',
            ],
        );

        $testReservation = Reservation::query()->updateOrCreate(
            [
                'user_id' => $testUser->id,
                'service_id' => $serviceMap['relax'],
                'capster_id' => $capsterMap['nanda'],
                'reserved_at' => Carbon::parse('2026-04-18 11:00:00'),
            ],
            [
                'status' => 'Selesai',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 135000,
                'fee' => 2000,
                'total' => 137000,
                'ends_at' => Carbon::parse('2026-04-18 12:15:00'),
                'note' => 'Minta sesi relaks dan pijat kepala.',
            ],
        );

        Review::query()->updateOrCreate(
            ['reservation_id' => $testReservation->id],
            [
                'user_id' => $testUser->id,
                'service_id' => $testReservation->service_id,
                'capster_id' => $testReservation->capster_id,
                'rating' => 4,
                'title' => 'Cepat dan tetap rapih',
                'comment' => 'Booking dari HP enak, datang tinggal duduk, dan prosesnya cepat tanpa terasa buru-buru.',
            ],
        );
    }
}
