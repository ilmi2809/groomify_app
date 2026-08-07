document.documentElement.classList.add('js');

const formatCalendarLabel = (date) =>
    new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(date);

const formatSummaryDate = (date) =>
    new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);

const initializeCalendar = () => {
    const calendar = document.querySelector('[data-calendar]');

    if (!calendar) {
        return;
    }

    const label = calendar.querySelector('[data-calendar-label]');
    const grid = calendar.querySelector('[data-calendar-grid]');
    const prevButton = calendar.querySelector('[data-calendar-prev]');
    const nextButton = calendar.querySelector('[data-calendar-next]');
    const summaryDate = document.querySelector('[data-summary-date]');
    const summaryTime = document.querySelector('[data-summary-time]');
    const slotButtons = Array.from(document.querySelectorAll('[data-slot]'));
    const dateInput = document.querySelector('input[name="date"]');
    const timeInput = document.querySelector('input[name="time"]');

    const state = {
        month: Number(calendar.dataset.month),
        year: Number(calendar.dataset.year),
        selectedDay: Number(calendar.dataset.selectedDay) || null,
        selectedTime: slotButtons.find((button) => button.classList.contains('is-selected'))?.dataset.slot ?? '11:00',
    };

    const renderSummary = () => {
        if (!state.selectedDay) {
            if (summaryDate) {
                summaryDate.textContent = 'Belum dipilih';
            }
            if (summaryTime) {
                summaryTime.textContent = '';
            }
            if (dateInput) {
                dateInput.value = '';
            }
            if (timeInput) {
                timeInput.value = state.selectedTime;
            }
            return;
        }

        const selectedDate = new Date(state.year, state.month, state.selectedDay);
        const isoDate = [
            selectedDate.getFullYear(),
            String(selectedDate.getMonth() + 1).padStart(2, '0'),
            String(selectedDate.getDate()).padStart(2, '0'),
        ].join('-');

        if (summaryDate) {
            summaryDate.textContent = formatSummaryDate(selectedDate);
        }

        if (summaryTime) {
            summaryTime.textContent = state.selectedTime ? `, ${state.selectedTime} WIB` : '';
        }

        if (dateInput) {
            dateInput.value = isoDate;
        }

        if (timeInput) {
            timeInput.value = state.selectedTime;
        }
    };

    const renderCalendar = () => {
        const firstDay = new Date(state.year, state.month, 1);
        const startOffset = firstDay.getDay();
        const daysInMonth = new Date(state.year, state.month + 1, 0).getDate();
        const daysInPreviousMonth = new Date(state.year, state.month, 0).getDate();

        const totalCellsNeeded = startOffset + daysInMonth;
        const rowsNeeded = Math.ceil(totalCellsNeeded / 7);
        const cellsCount = rowsNeeded * 7;

        label.textContent = formatCalendarLabel(firstDay);
        grid.innerHTML = '';

        for (let index = 0; index < cellsCount; index += 1) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'calendar-cell';

            if (index < startOffset) {
                button.textContent = String(daysInPreviousMonth - startOffset + index + 1);
                button.classList.add('is-muted');
                button.disabled = true;
            } else if (index >= startOffset + daysInMonth) {
                button.textContent = String(index - startOffset - daysInMonth + 1).padStart(2, '0');
                button.classList.add('is-muted');
                button.disabled = true;
            } else {
                const day = index - startOffset + 1;
                button.textContent = String(day);
                button.dataset.day = String(day);

                const cellDate = new Date(state.year, state.month, day);
                const today = new Date();
                today.setHours(0, 0, 0, 0);

                if (cellDate < today) {
                    button.classList.add('is-muted');
                    button.disabled = true;
                } else {
                    if (day === state.selectedDay) {
                        button.classList.add('is-selected');
                    }

                    button.addEventListener('click', () => {
                        state.selectedDay = day;
                        renderCalendar();
                        renderSummary();
                    });
                }
            }

            grid.appendChild(button);
        }
    };

    prevButton?.addEventListener('click', () => {
        const nextDate = new Date(state.year, state.month - 1, 1);
        state.month = nextDate.getMonth();
        state.year = nextDate.getFullYear();
        state.selectedDay = 1;
        renderCalendar();
        renderSummary();
    });

    nextButton?.addEventListener('click', () => {
        const nextDate = new Date(state.year, state.month + 1, 1);
        state.month = nextDate.getMonth();
        state.year = nextDate.getFullYear();
        state.selectedDay = 1;
        renderCalendar();
        renderSummary();
    });

    slotButtons.forEach((button) => {
        if (button.classList.contains('is-disabled')) {
            button.disabled = true;
            return;
        }

        button.addEventListener('click', () => {
            slotButtons.forEach((item) => item.classList.remove('is-selected'));
            button.classList.add('is-selected');
            state.selectedTime = button.dataset.slot ?? state.selectedTime;
            renderSummary();
        });
    });

    renderCalendar();
    renderSummary();
};

const initializeHashNavigation = () => {
    const navLinks = Array.from(document.querySelectorAll('[data-nav-key]'));

    if (!navLinks.length) {
        return;
    }

    const setActive = (key) => {
        navLinks.forEach((link) => {
            link.classList.toggle('is-active', link.dataset.navKey === key);
        });
    };

    const syncFromLocation = () => {
        const { pathname, hash } = window.location;
        const homePath = new URL(navLinks[0].href, window.location.origin).pathname;

        if (pathname === homePath) {
            if (hash === '#layanan') {
                setActive('layanan');
                return;
            }

            if (hash === '#capster') {
                setActive('capster');
                return;
            }

            setActive('beranda');
            return;
        }

        const activeLink = navLinks.find((link) => {
            const url = new URL(link.href, window.location.origin);
            return url.pathname === pathname && (!url.hash || url.hash === hash);
        });

        if (activeLink) {
            setActive(activeLink.dataset.navKey);
        }
    };

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            const url = new URL(link.href, window.location.origin);

            if (url.pathname === window.location.pathname && url.hash) {
                if (url.hash === '#layanan') {
                    setActive('layanan');
                } else if (url.hash === '#capster') {
                    setActive('capster');
                }
            }
        });
    });

    window.addEventListener('hashchange', syncFromLocation);
    syncFromLocation();
};

initializeCalendar();
initializeHashNavigation();
