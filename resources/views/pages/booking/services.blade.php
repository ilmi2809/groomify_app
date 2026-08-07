@extends('layouts.app', ['title' => 'Reservasi · Groomify'])

@section('content')
<div class="container unified-booking-page">
    <form method="POST" action="{{ route('booking.store') }}" data-booking-form>
        @csrf
        
        <!-- Stepper (Hanya tampil di mobile/tablet) -->
        <div class="booking-mobile-stepper" style="display: none; margin-bottom: 30px;">
            <div class="mobile-steps-row" style="display: flex; justify-content: space-between; position: relative; margin-bottom: 10px;">
                <div class="mobile-step-item active" data-step="1" style="flex: 1; text-align: center; position: relative; z-index: 2;">
                    <div class="step-circle" style="width: 32px; height: 32px; border-radius: 50%; background: var(--gold); color: #121212; display: flex; align-items: center; justify-content: center; margin: 0 auto 6px; font-weight: bold; font-size: 0.85rem; border: 2px solid var(--gold);">1</div>
                    <span style="font-size: 0.65rem; font-weight: 600; color: #eee; text-transform: uppercase; letter-spacing: 0.05em; display: block;">Layanan</span>
                </div>
                <div class="mobile-step-item" data-step="2" style="flex: 1; text-align: center; position: relative; z-index: 2;">
                    <div class="step-circle" style="width: 32px; height: 32px; border-radius: 50%; background: #202020; color: #888; display: flex; align-items: center; justify-content: center; margin: 0 auto 6px; font-weight: bold; font-size: 0.85rem; border: 2px solid #303030;">2</div>
                    <span style="font-size: 0.65rem; font-weight: 600; color: #888; text-transform: uppercase; letter-spacing: 0.05em; display: block;">Capster</span>
                </div>
                <div class="mobile-step-item" data-step="3" style="flex: 1; text-align: center; position: relative; z-index: 2;">
                    <div class="step-circle" style="width: 32px; height: 32px; border-radius: 50%; background: #202020; color: #888; display: flex; align-items: center; justify-content: center; margin: 0 auto 6px; font-weight: bold; font-size: 0.85rem; border: 2px solid #303030;">3</div>
                    <span style="font-size: 0.65rem; font-weight: 600; color: #888; text-transform: uppercase; letter-spacing: 0.05em; display: block;">Jadwal</span>
                </div>
                <!-- Line connecting steps -->
                <div class="steps-line" style="position: absolute; top: 16px; left: 16%; right: 16%; height: 2px; background: #303030; z-index: 1;">
                    <div class="steps-line-progress" style="width: 0%; height: 100%; background: var(--gold); transition: width 0.3s ease;"></div>
                </div>
            </div>
        </div>

        <div class="unified-booking-layout">
            <div class="booking-content">
                <h1>Reservasi Sesi Anda</h1>
                
                <!-- STEP 1: PILIH LAYANAN -->
                <section class="booking-section" data-booking-step="1">
                    <h2>Pilih Layanan</h2>
                    <div class="booking-service-list">
                        @foreach ($services as $service)
                            <label class="booking-service-option">
                                <input type="radio" name="service_id" value="{{ $service->id }}" data-name="{{ $service->name }}" data-price="{{ $service->price }}" @checked($selectedServiceId === $service->id)>
                                <span class="booking-service-icon">{{ $loop->iteration === 1 ? '☻' : '▣' }}</span>
                                <span><strong>{{ $service->name }}</strong><small>{{ $service->benefit }}</small></span>
                                <b>Rp{{ number_format($service->price, 0, ',', '.') }}</b>
                            </label>
                        @endforeach
                    </div>
                    @error('service_id')<small class="field-error">{{ $message }}</small>@enderror
                </section>

                <!-- STEP 2: PILIH SPESIALIS (CAPSTER) -->
                <section class="booking-section" data-booking-step="2">
                    <h2>Pilih Spesialis Anda</h2>
                    <div class="unified-capster-grid">
                        <label class="unified-capster-option">
                            <input type="radio" name="capster_id" value="" data-name="Siapa Saja (Auto-Assign)" @checked(empty($selectedCapsterId))>
                            <span class="unified-capster-photo" style="background-image: none !important; background-color: #202020 !important; display: flex !important; align-items: center !important; justify-content: center !important; font-size: 2rem !important; color: var(--gold) !important;">⚡</span>
                            <strong>Otomatis</strong>
                            <small>Penugasan Capster Otomatis</small>
                        </label>
                        @foreach ($capsters as $capster)
                            <label class="unified-capster-option"><input type="radio" name="capster_id" value="{{ $capster->id }}" data-name="{{ $capster->name }}" @checked($selectedCapsterId === $capster->id)>
                                <span class="unified-capster-photo capster-photo--{{ $capster->slug }}"></span><strong>{{ $capster->name }}</strong><small>{{ $capster->role }}</small><em>★ {{ number_format($capster->average_rating, 1) }} ({{ $capster->reviews_count }} ulasan)</em>
                            </label>
                        @endforeach
                    </div>
                    @error('capster_id')<small class="field-error">{{ $message }}</small>@enderror
                </section>

                <!-- STEP 3: JADWALKAN PERTEMUAN -->
                <section class="booking-section" data-booking-step="3">
                    <h2>Jadwalkan Pertemuan</h2>
                    <div class="schedule-picker-grid">
                        @php
                            $calendarDate = \Carbon\Carbon::create($calendar['year'], $calendar['month'] + 1, 1);
                            $calendarDays = $calendarDate->daysInMonth;
                            $calendarOffset = $calendarDate->dayOfWeek;
                        @endphp
                        <div class="booking-calendar" data-calendar data-month="{{ $calendar['month'] }}" data-year="{{ $calendar['year'] }}" data-selected-day="{{ $calendar['selectedDay'] }}">
                            <div class="calendar-head"><strong data-calendar-label>{{ $calendarDate->translatedFormat('F Y') }}</strong><div class="calendar-nav"><button type="button" data-calendar-prev>‹</button><button type="button" data-calendar-next>›</button></div></div>
                            <div class="calendar-grid labels">@foreach (['M','S','S','R','K','J','S'] as $day)<span>{{ $day }}</span>@endforeach</div>
                            <div class="calendar-grid" data-calendar-grid>
                                @php
                                    $prevMonthDate = $calendarDate->copy()->subMonth();
                                    $prevMonthDays = $prevMonthDate->daysInMonth;
                                    $totalCellsNeeded = $calendarOffset + $calendarDays;
                                    $rowsNeeded = (int) ceil($totalCellsNeeded / 7);
                                    $cellsCount = $rowsNeeded * 7;
                                @endphp
                                @for ($cell = 0; $cell < $cellsCount; $cell++)
                                    @php
                                        $isPast = false;
                                    @endphp
                                    @if ($cell < $calendarOffset)
                                        @php
                                            $prevDay = $prevMonthDays - $calendarOffset + $cell + 1;
                                        @endphp
                                        <button class="calendar-cell is-muted" type="button" disabled>{{ $prevDay }}</button>
                                    @elseif ($cell >= $calendarOffset + $calendarDays)
                                        @php
                                            $nextDay = $cell - $calendarOffset - $calendarDays + 1;
                                        @endphp
                                        <button class="calendar-cell is-muted" type="button" disabled>{{ sprintf('%02d', $nextDay) }}</button>
                                    @else
                                        @php
                                            $day = $cell - $calendarOffset + 1;
                                            $cellDate = \Carbon\Carbon::create($calendar['year'], $calendar['month'] + 1, $day)->startOfDay();
                                            $isPast = $cellDate->isPast() && !$cellDate->isToday();
                                        @endphp
                                        <button type="button" data-day="{{ $day }}" @class(['calendar-cell', 'is-selected' => $day === $calendar['selectedDay'], 'is-muted' => $isPast]) @disabled($isPast)>{{ $day }}</button>
                                    @endif
                                @endfor
                            </div>
                        </div>
                    @php
                        $formattedSelectedDate = '';
                        if ($calendar['selectedDay']) {
                            $formattedSelectedDate = sprintf('%04d-%02d-%02d', $calendar['year'], $calendar['month'] + 1, $calendar['selectedDay']);
                        }
                        $totalCapstersCount = count($capsters);
                    @endphp
                    <div class="booking-slots" data-slot-picker><span class="slot-group-label">WAKTU TERSEDIA</span><div class="slot-grid slot-grid-wide">@foreach ($slots as $slot)@php
                        $isSlotPast = false;
                        if (!empty($formattedSelectedDate)) {
                            $isSlotPast = \Carbon\Carbon::parse($formattedSelectedDate . ' ' . $slot)->isPast();
                        }
                        $isSlotBooked = false;
                        if (!empty($formattedSelectedDate)) {
                            if ($selectedCapsterId) {
                                $isSlotBooked = $bookedSlots->contains(function ($b) use ($selectedCapsterId, $formattedSelectedDate, $slot) {
                                    return (string) $b['capster_id'] === (string) $selectedCapsterId
                                        && $b['date'] === $formattedSelectedDate
                                        && $b['time'] === $slot;
                                });
                            } else {
                                $bookingsCount = $bookedSlots->filter(function ($b) use ($formattedSelectedDate, $slot) {
                                    return $b['date'] === $formattedSelectedDate && $b['time'] === $slot;
                                })->count();
                                $isSlotBooked = $bookingsCount >= $totalCapstersCount;
                            }
                        }
                        $isDisabledSlot = $isSlotPast || $isSlotBooked;
                    @endphp<button type="button" data-slot="{{ $slot }}" @class(['slot-pill', 'is-selected' => $slot === $selectedTime && !$isDisabledSlot, 'is-disabled' => $isDisabledSlot]) @disabled($isDisabledSlot)>{{ $slot }}</button>@endforeach</div></div>
                    </div>
                    <input type="hidden" name="date" value="{{ $formattedSelectedDate }}"><input type="hidden" name="time" value="{{ $selectedTime }}">
                    @error('date')<small class="field-error">{{ $message }}</small>@enderror @error('time')<small class="field-error">{{ $message }}</small>@enderror
                </section>
                
                <!-- Wizard Navigation Buttons (Hanya untuk mobile/tablet) -->
                <div class="booking-mobile-nav" style="display: none; justify-content: space-between; gap: 16px; margin-top: 30px;">
                    <button type="button" class="btn btn-outline mobile-btn-back" style="flex: 1; min-height: 48px; border-radius: 4px; font-weight: 600;">Kembali</button>
                    <button type="button" class="btn btn-gold mobile-btn-next" style="flex: 1; min-height: 48px; border-radius: 4px; font-weight: 600;">Lanjut</button>
                </div>
            </div>
            
            <aside class="unified-summary"><h2>▢ &nbsp; Ringkasan Reservasi</h2><div class="summary-rule"></div><dl><div><dt>LAYANAN</dt><dd data-booking-service>Belum dipilih</dd></div><div><dt>JADWAL</dt><dd><span data-summary-date>Belum dipilih</span><span data-summary-time></span></dd></div><div><dt>CAPSTER</dt><dd data-booking-capster>Belum dipilih</dd></div></dl><div class="summary-rule"></div><div class="summary-total"><span>Subtotal</span><strong data-booking-total>—</strong><span>Total</span><b data-booking-total>—</b></div><button class="btn btn-gold booking-save-button" type="submit">SIMPAN RESERVASI</button></aside>
        </div>
    </form>
</div>
<script>
    (() => {
        const calendar = document.querySelector('[data-calendar]');
        if (!calendar) return;

        const dateInput = document.querySelector('input[name="date"]');
        const summaryDate = document.querySelector('[data-summary-date]');
        const timeInput = document.querySelector('input[name="time"]');
        const summaryTime = document.querySelector('[data-summary-time]');
        const month = Number(calendar.dataset.month);
        const year = Number(calendar.dataset.year);

        let selectedDateStr = 'Belum dipilih';
        let selectedTimeStr = '';

        const updateScheduleSummary = () => {
            if (selectedDateStr === 'Belum dipilih') {
                if (summaryDate) summaryDate.textContent = 'Belum dipilih';
                if (summaryTime) summaryTime.textContent = '';
            } else {
                if (summaryDate) summaryDate.textContent = selectedDateStr;
                if (summaryTime) summaryTime.textContent = selectedTimeStr ? `, ${selectedTimeStr} WIB` : '';
            }
        };

        const bookedSlots = @json($bookedSlots);

        const updateSlotAvailability = () => {
            const selectedCapsterVal = document.querySelector('input[name="capster_id"]:checked')?.value;
            const selectedDateVal = dateInput?.value;
            const totalCapsters = document.querySelectorAll('input[name="capster_id"][value]:not([value=""])').length;

            document.querySelectorAll('[data-slot]').forEach((button) => {
                const slotTime = button.dataset.slot;
                let isBooked = false;

                if (selectedCapsterVal) {
                    isBooked = bookedSlots.some(b => 
                        String(b.capster_id) === String(selectedCapsterVal) && 
                        b.date === selectedDateVal && 
                        b.time === slotTime
                    );
                } else {
                    const bookingsAtSlot = bookedSlots.filter(b => 
                        b.date === selectedDateVal && 
                        b.time === slotTime
                    );
                    isBooked = bookingsAtSlot.length >= totalCapsters;
                }

                let isPastTime = false;
                if (selectedDateVal) {
                    const parts = selectedDateVal.split('-');
                    if (parts.length === 3) {
                        const timeParts = slotTime.split(':');
                        const slotDateTime = new Date(
                            parseInt(parts[0], 10),
                            parseInt(parts[1], 10) - 1,
                            parseInt(parts[2], 10),
                            parseInt(timeParts[0], 10),
                            parseInt(timeParts[1], 10)
                        );
                        if (slotDateTime <= new Date()) {
                            isPastTime = true;
                        }
                    }
                }

                if (isBooked || isPastTime) {
                    button.disabled = true;
                    button.classList.add('is-disabled');
                    button.classList.remove('is-selected');
                } else {
                    button.disabled = false;
                    button.classList.remove('is-disabled');
                }
            });

            // Auto-select active slot or first available slot for real-time responsiveness
            const activeSlotBtn = document.querySelector('[data-slot].is-selected:not([disabled]):not(.is-disabled)');
            if (!activeSlotBtn) {
                const firstAvailable = document.querySelector('[data-slot]:not([disabled]):not(.is-disabled)');
                if (firstAvailable) {
                    document.querySelectorAll('[data-slot]').forEach((item) => item.classList.remove('is-selected'));
                    firstAvailable.classList.add('is-selected');
                    if (timeInput) timeInput.value = firstAvailable.dataset.slot;
                    selectedTimeStr = firstAvailable.dataset.slot;
                } else {
                    if (timeInput) timeInput.value = '';
                    selectedTimeStr = '';
                }
            } else {
                selectedTimeStr = activeSlotBtn.dataset.slot;
                if (timeInput) timeInput.value = activeSlotBtn.dataset.slot;
            }

            updateScheduleSummary();
        };

        let currentMonth = Number(calendar.dataset.month);
        let currentYear = Number(calendar.dataset.year);

        const monthNames = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        const calendarLabel = document.querySelector('[data-calendar-label]');
        const calendarGrid = document.querySelector('[data-calendar-grid]');

        const renderCalendarGrid = (m, y) => {
            currentMonth = m;
            currentYear = y;
            calendar.dataset.month = m;
            calendar.dataset.year = y;

            if (calendarLabel) {
                calendarLabel.textContent = `${monthNames[m]} ${y}`;
            }

            if (!calendarGrid) return;

            const firstDay = new Date(y, m, 1);
            const daysInMonth = new Date(y, m + 1, 0).getDate();
            const offset = firstDay.getDay();
            const prevMonthDays = new Date(y, m, 0).getDate();

            const totalCellsNeeded = offset + daysInMonth;
            const rowsNeeded = Math.ceil(totalCellsNeeded / 7);
            const cellsCount = rowsNeeded * 7;

            const today = new Date();
            today.setHours(0, 0, 0, 0);

            const activeDateVal = dateInput?.value || '';

            let html = '';
            for (let cell = 0; cell < cellsCount; cell++) {
                if (cell < offset) {
                    const prevDay = prevMonthDays - offset + cell + 1;
                    html += `<button class="calendar-cell is-muted" type="button" disabled>${prevDay}</button>`;
                } else if (cell >= offset + daysInMonth) {
                    const nextDay = cell - offset - daysInMonth + 1;
                    const formattedNextDay = String(nextDay).padStart(2, '0');
                    html += `<button class="calendar-cell is-muted" type="button" disabled>${formattedNextDay}</button>`;
                } else {
                    const dayNum = cell - offset + 1;
                    const cellDate = new Date(y, m, dayNum);
                    cellDate.setHours(0, 0, 0, 0);
                    const isPast = cellDate < today;

                    const dateStr = `${y}-${String(m + 1).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`;
                    const isSelected = (dateStr === activeDateVal);

                    html += `<button type="button" data-day="${dayNum}" class="calendar-cell${isSelected ? ' is-selected' : ''}${isPast ? ' is-muted' : ''}" ${isPast ? 'disabled' : ''}>${dayNum}</button>`;
                }
            }

            calendarGrid.innerHTML = html;
        };

        const setDate = (day, m = currentMonth, y = currentYear) => {
            currentMonth = m;
            currentYear = y;
            const date = new Date(y, m, day);
            if (dateInput) dateInput.value = `${y}-${String(m + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            selectedDateStr = date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
            
            if (calendarGrid) {
                calendarGrid.querySelectorAll('[data-day]').forEach((button) => {
                    button.classList.toggle('is-selected', Number(button.dataset.day) === day);
                });
            }

            updateSlotAvailability();
        };

        calendar.addEventListener('click', (e) => {
            const dayBtn = e.target.closest('[data-day]');
            if (dayBtn && !dayBtn.disabled) {
                setDate(Number(dayBtn.dataset.day));
            }
        });

        document.querySelectorAll('[data-slot]').forEach((button) => button.addEventListener('click', () => {
            if (button.disabled || button.classList.contains('is-disabled')) return;
            document.querySelectorAll('[data-slot]').forEach((item) => item.classList.remove('is-selected'));
            button.classList.add('is-selected');
            if (timeInput) timeInput.value = button.dataset.slot;
            selectedTimeStr = button.dataset.slot;
            updateScheduleSummary();
        }));

        const selectedDay = Number(calendar.dataset.selectedDay);
        if (selectedDay > 0) setDate(selectedDay);

        const rupiah = (amount) => `Rp${Number(amount).toLocaleString('id-ID')}`;
        document.querySelectorAll('input[name="service_id"]').forEach((input) => input.addEventListener('change', () => {
            document.querySelector('[data-booking-service]').textContent = input.dataset.name;
            document.querySelectorAll('[data-booking-total]').forEach((element) => element.textContent = rupiah(input.dataset.price));
        }));
        document.querySelectorAll('input[name="capster_id"]').forEach((input) => input.addEventListener('change', () => {
            document.querySelector('[data-booking-capster]').textContent = input.dataset.name;
            updateSlotAvailability();
        }));

        // Initialize values on page load
        const checkedService = document.querySelector('input[name="service_id"]:checked');
        if (checkedService) {
            document.querySelector('[data-booking-service]').textContent = checkedService.dataset.name;
            document.querySelectorAll('[data-booking-total]').forEach((element) => element.textContent = rupiah(checkedService.dataset.price));
        }

        const checkedCapster = document.querySelector('input[name="capster_id"]:checked');
        if (checkedCapster) {
            document.querySelector('[data-booking-capster]').textContent = checkedCapster.dataset.name;
        }

        updateSlotAvailability();

        const activeTimeButton = document.querySelector('[data-slot].is-selected');
        if (activeTimeButton) {
            if (!activeTimeButton.disabled) {
                selectedTimeStr = activeTimeButton.dataset.slot;
                if (timeInput) timeInput.value = activeTimeButton.dataset.slot;
                updateScheduleSummary();
            } else {
                if (timeInput) timeInput.value = '';
                selectedTimeStr = '';
                activeTimeButton.classList.remove('is-selected');
                updateScheduleSummary();
            }
        }

        const prevBtn = document.querySelector('[data-calendar-prev]');
        const nextBtn = document.querySelector('[data-calendar-next]');

        if (prevBtn && nextBtn) {
            prevBtn.addEventListener('click', (e) => {
                e.preventDefault();
                let newMonth = currentMonth - 1;
                let newYear = currentYear;
                if (newMonth < 0) {
                    newMonth = 11;
                    newYear--;
                }
                renderCalendarGrid(newMonth, newYear);
                const firstAvailableDayBtn = calendarGrid?.querySelector('[data-day]:not([disabled])');
                if (firstAvailableDayBtn) {
                    setDate(Number(firstAvailableDayBtn.dataset.day), newMonth, newYear);
                } else {
                    updateSlotAvailability();
                }
            });

            nextBtn.addEventListener('click', (e) => {
                e.preventDefault();
                let newMonth = currentMonth + 1;
                let newYear = currentYear;
                if (newMonth > 11) {
                    newMonth = 0;
                    newYear++;
                }
                renderCalendarGrid(newMonth, newYear);
                const firstAvailableDayBtn = calendarGrid?.querySelector('[data-day]:not([disabled])');
                if (firstAvailableDayBtn) {
                    setDate(Number(firstAvailableDayBtn.dataset.day), newMonth, newYear);
                } else {
                    updateSlotAvailability();
                }
            });
        }
    })();
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const isMobile = () => window.innerWidth <= 900;
    
    let currentStep = 1;
    const totalSteps = 3;
    
    const stepper = document.querySelector('.booking-mobile-stepper');
    const mobileNav = document.querySelector('.booking-mobile-nav');
    const btnBack = document.querySelector('.mobile-btn-back');
    const btnNext = document.querySelector('.mobile-btn-next');
    
    const stepItems = document.querySelectorAll('.mobile-step-item');
    const lineProgress = document.querySelector('.steps-line-progress');
    
    const sections = {
        1: document.querySelector('[data-booking-step="1"]'),
        2: document.querySelector('[data-booking-step="2"]'),
        3: document.querySelector('[data-booking-step="3"]')
    };
    
    const summaryCard = document.querySelector('.unified-summary');
    const submitBtn = document.querySelector('.booking-save-button');
    
    const updateSteps = () => {
        if (!isMobile()) {
            if (stepper) stepper.style.display = 'none';
            if (mobileNav) mobileNav.style.display = 'none';
            Object.values(sections).forEach(sec => { if (sec) sec.style.display = 'block'; });
            if (summaryCard) summaryCard.style.display = 'block';
            if (submitBtn) submitBtn.style.display = 'block';
            return;
        }
        
        if (stepper) stepper.style.display = 'block';
        if (mobileNav) mobileNav.style.display = 'flex';
        
        Object.keys(sections).forEach(step => {
            const sec = sections[step];
            if (sec) {
                sec.style.display = parseInt(step) === currentStep ? 'block' : 'none';
            }
        });
        
        if (summaryCard) {
            summaryCard.style.display = currentStep === 3 ? 'block' : 'none';
        }
        
        stepItems.forEach(item => {
            const stepNum = parseInt(item.dataset.step);
            const circle = item.querySelector('.step-circle');
            const label = item.querySelector('span');
            
            if (stepNum === currentStep) {
                item.classList.add('active');
                if (circle) {
                    circle.style.background = 'var(--gold)';
                    circle.style.color = '#121212';
                    circle.style.borderColor = 'var(--gold)';
                    circle.textContent = stepNum;
                }
                if (label) label.style.color = '#eee';
            } else if (stepNum < currentStep) {
                item.classList.add('completed');
                if (circle) {
                    circle.style.background = '#8b701b';
                    circle.style.color = '#eee';
                    circle.style.borderColor = '#8b701b';
                    circle.textContent = '✓';
                }
                if (label) label.style.color = '#8b701b';
            } else {
                item.classList.remove('active', 'completed');
                if (circle) {
                    circle.style.background = '#202020';
                    circle.style.color = '#888';
                    circle.style.borderColor = '#303030';
                    circle.textContent = stepNum;
                }
                if (label) label.style.color = '#888';
            }
        });
        
        if (lineProgress) {
            lineProgress.style.width = `${((currentStep - 1) / (totalSteps - 1)) * 100}%`;
        }
        
        if (currentStep === 1) {
            btnBack.style.display = 'none';
            btnNext.style.display = 'block';
            btnNext.style.width = '100%';
        } else if (currentStep === 2) {
            btnBack.style.display = 'block';
            btnNext.style.display = 'block';
            btnNext.style.width = 'auto';
        } else {
            btnBack.style.display = 'block';
            btnNext.style.display = 'none';
        }
    };
    
    btnNext?.addEventListener('click', () => {
        if (currentStep < totalSteps) {
            if (currentStep === 1) {
                const serviceSelected = document.querySelector('input[name="service_id"]:checked');
                if (!serviceSelected) {
                    alert('Silakan pilih layanan terlebih dahulu.');
                    return;
                }
            }
            currentStep++;
            updateSteps();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });
    
    btnBack?.addEventListener('click', () => {
        if (currentStep > 1) {
            currentStep--;
            updateSteps();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });
    
    window.addEventListener('resize', updateSteps);
    updateSteps();
});
</script>
@endsection
