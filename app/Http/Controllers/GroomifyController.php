<?php

namespace App\Http\Controllers;

use App\Models\Capster;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Service;
use App\Services\XenditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class GroomifyController extends Controller
{
    public function home(): View
    {
        $featuredReviews = Review::query()
            ->with(['user', 'capster', 'service'])
            ->latest()
            ->limit(3)
            ->get();

        return view('pages.home', [
            'services' => Service::query()->orderBy('id')->limit(4)->get()->map(fn (Service $service) => $this->decorateService($service)),
            'capsters' => Capster::query()->orderBy('sort_order')->limit(4)->get()->map(fn (Capster $capster) => $this->decorateCapster($capster)),
            'featuredReviews' => $featuredReviews,
            'reviewAverage' => number_format((float) Review::query()->avg('rating'), 1),
            'reviewCount' => Review::query()->count(),
            'footerTagline' => 'Penyedia layanan grooming pria terbaik yang mengedepankan presisi dan kenyamanan dalam setiap potongan.',
        ]);
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $upcomingReservation = $this->upcomingReservationFor($user->id);
        $recentReservations = $user->reservations()
            ->with(['service', 'capster'])
            ->latest('reserved_at')
            ->limit(2)
            ->get();

        return view('pages.dashboard', [
            'dashboard' => [
                'user' => $user->name,
                'recent_activity' => $recentReservations->map(fn (Reservation $reservation) => $this->decorateReservation($reservation)),
                'next_visit' => $upcomingReservation ? $this->decorateReservation($upcomingReservation) : null,
                'stats' => [
                    'total_visits' => $user->reservations()->count(),
                    'points' => $user->reservations()->where('status', 'Selesai')->count() * 50 + 1000,
                    'member_status' => $user->reservations()->count() >= 4 ? 'Platinum Executive' : 'Gold Member',
                ],
            ],
        ]);
    }

    public function services(Request $request): View
    {
        $this->cancelExpiredReservations();

        // Membuka menu Reservasi selalu berarti memulai draft baru jika tidak ada input sebelumnya (validation error).
        if (!$request->old()) {
            $request->session()->forget('booking');
        }

        if ($request->has('service_id')) {
            $request->session()->put('booking.service_id', (int) $request->query('service_id'));
        }
        if ($request->has('capster_id')) {
            $capsterId = $request->query('capster_id');
            if ($capsterId === '') {
                $request->session()->put('booking.capster_id', null);
            } else {
                $request->session()->put('booking.capster_id', (int) $capsterId);
            }
        }
        if ($request->has('date')) {
            $request->session()->put('booking.date', $request->query('date'));
        }
        if ($request->has('time')) {
            $request->session()->put('booking.time', $request->query('time'));
        }

        $selectedServiceId = $request->old('service_id') ? (int) $request->old('service_id') : $request->session()->get('booking.service_id');
        $selectedCapsterId = $request->old('capster_id') ? (int) $request->old('capster_id') : $request->session()->get('booking.capster_id');
        $selectedTime = $request->old('time') ?? $request->session()->get('booking.time');

        [$month, $year, $day] = $this->calendarState($request);

        $selectedDay = ($request->old('date') || $request->session()->has('booking.date')) ? $day : null;

        $activeReservations = Reservation::query()
            ->whereIn('status', ['Menunggu Pembayaran', 'Lunas', 'Terkonfirmasi', 'Selesai'])
            ->get(['id', 'capster_id', 'reserved_at']);

        $bookedSlots = $activeReservations->map(fn ($r) => [
            'capster_id' => $r->capster_id,
            'date' => $r->reserved_at->format('Y-m-d'),
            'time' => $r->reserved_at->format('H:i'),
        ]);

        return view('pages.booking.services', [
            'services' => Service::query()->orderBy('id')->get()->map(fn (Service $service) => $this->decorateService($service)),
            'capsters' => Capster::query()->orderBy('sort_order')->get()->map(fn (Capster $capster) => $this->decorateCapster($capster)),
            'slots' => ['10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00', '21:00'],
            'calendar' => ['month' => $month, 'year' => $year, 'selectedDay' => $selectedDay],
            'selectedServiceId' => $selectedServiceId,
            'selectedCapsterId' => $selectedCapsterId,
            'selectedTime' => $selectedTime,
            'bookedSlots' => $bookedSlots,
        ]);
    }

    public function saveBookingSelection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'capster_id' => ['nullable', 'exists:capsters,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
        ]);

        $startsAt = Carbon::parse($validated['date'].' '.$validated['time']);
        if ($startsAt->isPast()) {
            return back()->withErrors(['time' => 'Waktu reservasi yang dipilih telah lewat. Silakan pilih waktu lain.'])->withInput();
        }

        $capsterId = $validated['capster_id'] ?? null;
        if ($capsterId) {
            $isBooked = Reservation::query()
                ->where('capster_id', $capsterId)
                ->where('reserved_at', $startsAt)
                ->whereIn('status', ['Menunggu Pembayaran', 'Lunas', 'Terkonfirmasi', 'Selesai'])
                ->exists();

            if ($isBooked) {
                return back()->with('error', 'Jadwal ini sudah dipesan oleh pelanggan lain. Silakan pilih waktu yang berbeda.')->withInput();
            }
        } else {
            $busyCapsterIds = Reservation::query()
                ->where('reserved_at', $startsAt)
                ->whereIn('status', ['Menunggu Pembayaran', 'Lunas', 'Terkonfirmasi', 'Selesai'])
                ->pluck('capster_id')
                ->toArray();

            $totalCapsters = Capster::count();
            if (count($busyCapsterIds) >= $totalCapsters) {
                return back()->with('error', 'Semua capster kami sedang penuh pada jadwal tersebut. Silakan pilih waktu yang berbeda.')->withInput();
            }
        }

        $request->session()->put('booking', [
            'service_id' => $validated['service_id'],
            'capster_id' => $validated['capster_id'],
            'date' => $validated['date'],
            'time' => $validated['time'],
        ]);

        if (! $request->user()) {
            $request->session()->put('url.intended', route('booking.payment'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk menyimpan reservasi.');
        }

        return redirect()->route('booking.payment');
    }

    public function selectService(Request $request, Service $service): RedirectResponse
    {
        $request->session()->put('booking.service_id', $service->id);
        $request->session()->forget(['booking.capster_id', 'booking.date', 'booking.time']);

        if (! $request->user()) {
            $request->session()->put('url.intended', route('booking.capsters'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk lanjut booking.');
        }

        return redirect()->route('booking.capsters');
    }

    public function capsters(): View
    {
        return view('pages.booking.capsters', [
            'capsters' => Capster::query()->orderBy('sort_order')->get()->map(fn (Capster $capster) => $this->decorateCapster($capster)),
            'step' => 2,
            'stepRoutes' => $this->stepRoutes(),
        ]);
    }

    public function selectCapster(Request $request, Capster $capster): RedirectResponse
    {
        if (! $request->session()->get('booking.service_id')) {
            return redirect()->route('booking.services')->with('status', 'Pilih layanan dulu ya.');
        }

        $request->session()->put('booking.capster_id', $capster->id);
        $request->session()->forget(['booking.date', 'booking.time']);

        if (! $request->user()) {
            $request->session()->put('url.intended', route('booking.schedule'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk pilih jadwal.');
        }

        return redirect()->route('booking.schedule');
    }

    public function schedule(Request $request): View|RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service']) {
            return redirect()->route('booking.services');
        }

        if (! $selection['capster']) {
            return redirect()->route('booking.capsters');
        }

        [$month, $year, $day] = $this->calendarState($request);

        return view('pages.booking.schedule', [
            'step' => 3,
            'stepRoutes' => $this->stepRoutes(),
            'service' => $this->decorateService($selection['service']),
            'capster' => $this->decorateCapster($selection['capster']),
            'slots' => ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00', '21:00'],
            'calendar' => [
                'month' => $month,
                'year' => $year,
                'selectedDay' => $day,
            ],
            'selectedTime' => $selection['time'] ?? '11:00',
        ]);
    }

    public function saveSchedule(Request $request): RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service'] || ! $selection['capster']) {
            return redirect()->route('booking.services');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
        ]);

        $request->session()->put('booking.date', $validated['date']);
        $request->session()->put('booking.time', $validated['time']);

        return redirect()->route('booking.payment');
    }

    public function payment(Request $request): RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service'] || ! $selection['date'] || ! $selection['time']) {
            return redirect()->route('booking.services');
        }

        $startsAt = Carbon::parse($selection['date'].' '.$selection['time']);
        if ($startsAt->isPast()) {
            return redirect()->route('booking.services')->with('status', 'Waktu reservasi yang Anda pilih telah lewat. Silakan pilih waktu lain.');
        }

        $subtotal = $selection['service']->price;
        $fee = 2000;

        $xendit = app(XenditService::class);

        try {
            $reservation = DB::transaction(function () use ($request, $selection, $startsAt, $subtotal, $fee, $xendit) {
                $capsterId = null;
                if ($selection['capster']) {
                    $capsterId = $selection['capster']->id;
                    $exists = Reservation::query()
                        ->where('capster_id', $capsterId)
                        ->where('reserved_at', $startsAt)
                        ->whereIn('status', ['Menunggu Pembayaran', 'Lunas', 'Terkonfirmasi', 'Selesai'])
                        ->exists();

                    if ($exists) {
                        throw new \Exception('Jadwal ini sudah dipesan oleh pelanggan lain. Silakan pilih waktu yang berbeda.');
                    }
                } else {
                    $busyCapsterIds = Reservation::query()
                        ->where('reserved_at', $startsAt)
                        ->whereIn('status', ['Menunggu Pembayaran', 'Lunas', 'Terkonfirmasi', 'Selesai'])
                        ->pluck('capster_id')
                        ->toArray();

                    $freeCapster = Capster::query()
                        ->whereNotIn('id', $busyCapsterIds)
                        ->orderBy('sort_order')
                        ->first();

                    if (!$freeCapster) {
                        throw new \Exception('Semua capster kami sedang penuh pada jadwal tersebut. Silakan pilih waktu yang berbeda.');
                    }

                    $capsterId = $freeCapster->id;
                }

                $reservation = Reservation::create([
                    'user_id' => $request->user()->id,
                    'service_id' => $selection['service']->id,
                    'capster_id' => $capsterId,
                    'status' => 'Menunggu Pembayaran',
                    'payment_method' => 'QRIS',
                    'payment_status' => 'Menunggu',
                    'subtotal' => $subtotal,
                    'fee' => $fee,
                    'total' => $subtotal + $fee,
                    'reserved_at' => $startsAt,
                    'ends_at' => (clone $startsAt)->addMinutes($selection['service']->duration_minutes),
                    'note' => 'Reservasi dibuat dari flow booking customer.',
                ]);

                $reservation->load(['service', 'capster', 'user']);

                $transaction = $xendit->createInvoice(
                    $reservation,
                    route('xendit.return'),
                    route('booking.services')
                );

                $reservation->update($transaction);

                return $reservation->fresh();
            });
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('booking.services')
                ->with('error', $exception->getMessage());
        }

        $request->session()->forget('booking');
        $request->session()->put('reservation.current_id', $reservation->id);

        return redirect()->route('reservations.show', $reservation);
    }



    public function reservation(Request $request): View
    {
        $this->cancelExpiredReservations();

        $reservationId = $request->session()->get('reservation.current_id');

        $reservation = Reservation::query()
            ->with(['service', 'capster', 'user', 'review'])
            ->where('user_id', $request->user()->id)
            ->when($reservationId, fn ($query) => $query->whereKey($reservationId))
            ->when(! $reservationId, fn ($query) => $query->where('user_id', $request->user()->id)->latest('reserved_at'))
            ->firstOrFail();

        $reservation = app(XenditService::class)->checkInvoiceStatus($reservation);

        return view('pages.reservations.show', [
            'reservation' => $this->decorateReservation($reservation),
            'canReview' => $this->canReview($reservation),
        ]);
    }

    public function showReservation(Request $request, Reservation $reservation): View
    {
        $this->cancelExpiredReservations();

        abort_unless($reservation->user_id === $request->user()->id, 404);

        $reservation->load(['service', 'capster', 'user', 'review']);

        $reservation = app(XenditService::class)->checkInvoiceStatus($reservation);

        return view('pages.reservations.show', [
            'reservation' => $this->decorateReservation($reservation),
            'canReview' => $this->canReview($reservation),
        ]);
    }

    public function cancelReservation(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);

        if ($reservation->status === 'Menunggu Pembayaran') {
            $reservation->update([
                'status' => 'Dibatalkan',
                'payment_status' => 'Kedaluwarsa',
                'note' => 'Reservasi dibatalkan oleh pengguna.'
            ]);

            return redirect()->route('history.index')->with('status', 'Reservasi Anda telah berhasil dibatalkan.');
        }

        return redirect()->route('history.index')->with('status', 'Reservasi ini tidak dapat dibatalkan.');
    }

    public function createReview(Request $request, Reservation $reservation): View
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        abort_unless($this->canReview($reservation), 403);

        $reservation->load(['service', 'capster', 'user']);

        return view('pages.reviews.create', [
            'reservation' => $this->decorateReservation($reservation),
        ]);
    }

    public function storeReview(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        abort_unless($this->canReview($reservation), 403);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:80'],
            'comment' => ['required', 'string', 'min:8', 'max:500'],
        ]);

        $reservation->review()->updateOrCreate(
            ['reservation_id' => $reservation->id],
            [
                'user_id' => $request->user()->id,
                'service_id' => $reservation->service_id,
                'capster_id' => $reservation->capster_id,
                'rating' => $validated['rating'],
                'title' => $validated['title'] ?: null,
                'comment' => $validated['comment'],
            ],
        );

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('status', 'Review berhasil dikirim.');
    }

    public function history(Request $request): View|RedirectResponse
    {
        if (! $request->user()) {
            $request->session()->put('url.intended', route('history.index'));

            return redirect()->route('login')->with('status', 'Silakan login terlebih dahulu untuk melihat riwayat reservasi Anda.');
        }

        $this->cancelExpiredReservations();

        $history = $request->user()->reservations()
            ->with(['service', 'capster', 'review'])
            ->latest()
            ->get()
            ->map(fn (Reservation $reservation) => $this->decorateReservation($reservation));

        return view('pages.history.index', [
            'history' => $history,
            'historyStats' => [
                'total_visits' => $history->count(),
                'points' => $request->user()->reservations()->where('status', 'Selesai')->count() * 50 + 1000,
                'member_status' => $request->user()->reservations()->count() >= 4 ? 'Platinum Executive' : 'Gold Member',
            ],
        ]);
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $reservations = $user->reservations()->with('service')->latest('reserved_at')->limit(2)->get();

        return view('pages.profile.show', [
            'profile' => [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'membership' => $user->reservations()->count() >= 4 ? 'Member Platinum' : 'Member Gold',
                'recent_appointments' => $reservations->map(fn (Reservation $reservation) => $this->decorateReservation($reservation)),
                'points' => $user->reservations()->where('status', 'Selesai')->count() * 50 + 1000,
                'points_needed' => max(0, 1500 - ($user->reservations()->where('status', 'Selesai')->count() * 50 + 1000)),
                'point_history' => [
                    ['date' => '12 Okt 2024', 'activity' => 'Grooming Executive & Beard Trim', 'points' => '+150'],
                    ['date' => '28 Sep 2024', 'activity' => 'Pembelian Hair Pomade "Strong Hold"', 'points' => '+50'],
                    ['date' => '05 Sep 2024', 'activity' => 'Signature Haircut', 'points' => '+100'],
                    ['date' => '15 Agu 2024', 'activity' => 'Penukaran Voucher Diskon 20%', 'points' => '-500'],
                ],
            ],
        ]);
    }

    private function bookingSelection(Request $request): array
    {
        return [
            'service' => Service::find($request->session()->get('booking.service_id')),
            'capster' => Capster::find($request->session()->get('booking.capster_id')),
            'date' => $request->session()->get('booking.date'),
            'time' => $request->session()->get('booking.time'),
        ];
    }

    private function stepRoutes(): array
    {
        return [
            1 => route('booking.services'),
            2 => route('booking.services'),
            3 => route('booking.services'),
            4 => route('booking.payment'),
        ];
    }

    private function calendarState(Request $request): array
    {
        if ($request->has('month') && $request->has('year')) {
            $month = (int) $request->query('month');
            $year = (int) $request->query('year');
            
            $day = null;
            $date = $request->old('date') ?? $request->session()->get('booking.date');
            if ($date) {
                $parsed = Carbon::parse($date);
                if ((int) $parsed->month - 1 === $month && (int) $parsed->year === $year) {
                    $day = (int) $parsed->day;
                }
            }
            return [$month, $year, $day];
        }

        $date = $request->old('date') ?? $request->session()->get('booking.date');

        if ($date) {
            $parsed = Carbon::parse($date);

            return [(int) $parsed->month - 1, (int) $parsed->year, (int) $parsed->day];
        }

        $now = Carbon::now();

        return [(int) $now->month - 1, (int) $now->year, (int) $now->day];
    }

    private function upcomingReservationFor(int $userId): ?Reservation
    {
        return Reservation::query()
            ->with(['service', 'capster'])
            ->where('user_id', $userId)
            ->whereNotIn('status', ['Dibatalkan', 'Selesai'])
            ->where('reserved_at', '>=', now()->subDay())
            ->orderBy('reserved_at')
            ->first();
    }

    private function bookingDateTimeLabel(string $date, string $time): string
    {
        return Carbon::parse($date.' '.$time)->translatedFormat('j M Y, H:i');
    }

    private function bookingDateLabel(string $date): string
    {
        return Carbon::parse($date)->translatedFormat('l, j F Y');
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function canReview(Reservation $reservation): bool
    {
        return $reservation->review()->doesntExist()
            && $reservation->payment_status === 'Lunas'
            && $reservation->status === 'Selesai';
    }

    private function decorateService(Service $service): Service
    {
        $catalog = $this->serviceCatalog()[$service->slug] ?? [];
        $service->display_price = $catalog['display_price'] ?? $this->rupiah($service->price);
        $service->secondary_price = $catalog['secondary_price'] ?? null;
        $service->included_items = $catalog['included_items'] ?? [$service->description];
        $service->benefit = $catalog['benefit'] ?? $service->description;
        $service->note = $catalog['note'] ?? null;
        $service->is_featured = (bool) ($catalog['is_featured'] ?? false);
        $service->eyebrow = $catalog['eyebrow'] ?? 'Layanan termasuk';
        return $service;
    }

    private function decorateCapster(Capster $capster): ?Capster
    {
        if (!$capster) return null;
        $profiles = $this->capsterProfiles()[$capster->slug] ?? [];
        $capster->headline = $profiles['headline'] ?? $capster->role;
        $capster->experience_label = $profiles['experience_label'] ?? $capster->experience_years.' Tahun Pengalaman';
        $capster->works = $profiles['works'] ?? ['Karya terbaru', 'Konsultasi style', 'Presisi potongan'];
        return $capster;
    }

    private function decorateReservation(Reservation $reservation): Reservation
    {
        $reservation->setRelation('service', $this->decorateService($reservation->service));
        if ($reservation->capster) {
            $reservation->setRelation('capster', $this->decorateCapster($reservation->capster));
        }
        $reservation->can_review = $this->canReview($reservation);
        return $reservation;
    }

    private function serviceCatalog(): array
    {
        return [
            'regular-service' => [
                'display_price' => 'Rp 50.000',
                'secondary_price' => null,
                'included_items' => ["Groomy\'s Cut", 'Skin Fade', 'Long Trim'],
                'benefit' => 'Potongan rambut standar berkualitas tinggi untuk penampilan sehari-hari.',
                'note' => 'Catatan: Skin Fade / Long Trim +Rp10.000',
            ],
            'fresh' => [
                'display_price' => 'Rp 110.000',
                'secondary_price' => 'Rp 120.000',
                'included_items' => ['Haircut', 'Face Mask'],
                'benefit' => 'Tampilan bersih, wajah lebih segar, dan meningkatkan rasa percaya diri.',
            ],
            'relax' => [
                'display_price' => 'Rp 135.000',
                'secondary_price' => 'Rp 145.000',
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage'],
                'benefit' => 'Pijat kepala untuk relaksasi dan mengurangi stres.',
                'is_featured' => true,
                'note' => 'Best Choice',
            ],
            'complete-grooming' => [
                'display_price' => 'Rp 170.000',
                'secondary_price' => 'Rp 180.000',
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage', 'Australian Shaving'],
                'benefit' => 'Perawatan lengkap ala Groomify untuk hasil terbaik.',
            ],
        ];
    }

    private function capsterProfiles(): array
    {
        return [
            'agung' => [
                'headline' => 'Senior Capster',
                'experience_label' => '12 Tahun Pengalaman',
                'works' => ['Classic cut', 'Hot towel shave', 'Texture trim'],
            ],
            'herdi' => [
                'headline' => 'Executive Specialist',
                'experience_label' => '6 Tahun Pengalaman',
                'works' => ['Buzz cut', 'Color', 'Hair spa'],
            ],
            'nanda' => [
                'headline' => 'Senior Capster',
                'experience_label' => '8 Tahun Pengalaman',
                'works' => ['Fade premium', 'Classic look', 'Beard sculpting'],
            ],
        ];
    }

    private function cancelExpiredReservations(): void
    {
        Reservation::query()
            ->where('status', 'Menunggu Pembayaran')
            ->where('created_at', '<=', now()->subMinutes(10))
            ->update([
                'status' => 'Dibatalkan',
                'payment_status' => 'Kedaluwarsa',
                'note' => 'Dibatalkan otomatis karena tidak dibayar dalam 10 menit.'
            ]);
    }
}
