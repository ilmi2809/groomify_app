# Groomify

A barbershop reservation web app. Customers pick a service and a capster (barber), choose a time slot, and pay online. Groomify is also a Progressive Web App (PWA), so it can be installed on a phone like a native app.

## Features

- **Accounts:** register, login, and logout, plus forgot/reset password by email
- **Booking flow:** service → capster → date and time slot → payment, in one guided flow
- **Online payment:** Xendit invoices with webhook handling and a return page after payment
- **Reservations:** view the current reservation and its details, or cancel it
- **Reviews:** rate and review a completed reservation
- **History:** booking history per user
- **PWA:** web app manifest and service worker, so it is installable on mobile

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Payment | Xendit (invoice + webhook) |
| Frontend | Blade, Tailwind CSS 4, PWA (manifest + service worker) |
| Database | MySQL |
| Testing | PHPUnit feature tests |
| Build | Vite |

## Getting Started

```bash
git clone https://github.com/ilmi2809/groomify_app.git
cd groomify_app
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Set your database credentials in `.env`. For payments, add your Xendit sandbox keys:

```env
XENDIT_SECRET_KEY=
XENDIT_WEBHOOK_TOKEN=
```

Then run:

```bash
php artisan migrate --seed
npm run dev
php artisan serve
```

Open http://127.0.0.1:8000.

## Tests

Feature tests cover the booking flow, password reset, history redirects, and reviews:

```bash
php artisan test
```

## Team

- **Ilmi Syahbana Hasanudin**: [@ilmi2809](https://github.com/ilmi2809). Built password reset and PWA support, consolidated payments on Xendit (removing Duitku), refactored barbers into the capster model with data migrations, redesigned the booking/reservation/history pages, and wrote the password-reset and history tests and extended the booking-flow tests.
- [@ahmadaalifi](https://github.com/ahmadaalifi). Built the initial version, including the first booking flow and the Xendit integration.
