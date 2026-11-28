# Mawaed Pro (concept project)

A full appointment-management platform for a small business, built with
**Laravel 13, Inertia.js, React, and a SQL database**. The demo data is a
dental clinic ("Smile Clinic"), but the domain fits any appointment business:
salons, clinics, studios, tutors.

> **This is a concept project.** The clinic, the people, and the appointments
> are fictional demo data. It was built to practise and demonstrate a real
> full-stack workflow: roles, relations, validation, a race-safe booking
> engine, a REST API, tests, and clean Git history.

## What it does

- **Three roles**: admin (clinic owner), staff (doctors), client (patients).
- **Clients** browse services, pick a doctor, a date, and an open time, book,
  cancel (up to 60 minutes before), and review completed visits.
- **Staff** see their schedule day by day and mark visits completed or no-show.
- **Admins** get a dashboard (today, this week, revenue, popular services),
  manage services and which doctors provide them, edit each doctor's working
  hours (future open slots regenerate automatically), and search/filter all
  appointments.
- **REST API v1** with Sanctum tokens: clients, staff, and admins each get
  tokens whose abilities match their role.

## The booking engine (the interesting part)

Booking is **not** "check for conflicts, then save". That has a race
condition: two requests can both pass the check and both save.

Instead, working hours are turned into concrete 30-minute **slot rows** with a
`UNIQUE(staff_id, starts_at)` index. Booking **claims** the needed consecutive
rows inside one transaction (`lockForUpdate`, then an atomic
`UPDATE ... WHERE status = 'open'`). If the claim count is short, the
transaction rolls back and the client gets a **409 / friendly error**. The
unique index is the final guard: the database itself makes a double booking
impossible, the same guarantee the original
[Mawaed](https://github.com/kareemsakroo67-ship-it) demo made on Cloudflare D1.

Cancelling frees the slots so someone else can take the time.

## Tech stack

| Layer    | Choice |
| -------- | ------ |
| Backend  | Laravel 13 (PHP 8.5) |
| Frontend | React 19 through Inertia.js (no separate SPA to deploy) |
| Styling  | Tailwind CSS (Breeze starter) |
| Auth     | Laravel Breeze (web session) + Sanctum (API tokens with abilities) |
| Database | SQLite locally; MySQL/PostgreSQL supported (change `DB_*` in `.env`) |
| Tests    | PHPUnit: 44 tests, 100 assertions |

## Run it locally

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed     # creates the demo clinic
npm run build                  # or: npm run dev
php artisan serve
```

Demo accounts (password for all: `password`):

| Role   | Email             |
| ------ | ----------------- |
| Admin  | admin@mawaed.test |
| Staff  | mona@mawaed.test  |
| Staff  | karim@mawaed.test |
| Client | ahmed@example.com |

## REST API v1

```bash
curl -X POST http://localhost:8000/api/v1/tokens \
  -H 'Accept: application/json' \
  -d 'email=ahmed@example.com&password=password&device_name=curl'
```

| Method | Endpoint                              | Notes |
| ------ | ------------------------------------- | ----- |
| POST   | `/api/v1/tokens`                      | issue a token (abilities mirror the role) |
| GET    | `/api/v1/me`                          | current user |
| GET    | `/api/v1/services`                    | active services |
| GET    | `/api/v1/availability`                | `service_id`, `staff_id`, `date` |
| GET    | `/api/v1/appointments`                | scoped to the caller (admins see all) |
| POST   | `/api/v1/appointments`                | book; **409** if the time is taken |
| POST   | `/api/v1/appointments/{ref}/cancel`   | frees the slots |

## Tests

```bash
php artisan test
```

Includes a double-booking race test (two clients, same slot, one must fail),
policy tests (clients cannot touch other people's appointments or admin
routes), API token tests, and slot-generator tests.

## Slots and scheduling

`php artisan slots:generate` turns staff working hours into bookable slots
(registered as a nightly schedule). It uses `insertOrIgnore`, so rerunning it
never duplicates or overwrites booked slots.
