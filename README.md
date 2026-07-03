# Restaurant Booking System

Full-stack restaurant system with **online and offline table booking**, **food orders**, **delivery partner** support, and **multiple payment gateways** (Stripe, Paytm, Google Pay).

## Stack

- **Backend**: Laravel 11 (PHP 8.2+) — API with Sanctum, validation, policies, CORS, jobs, scheduler, S3
- **Frontend**: React 18 + Vite — routing, auth context, responsive UI
- **Database**: MySQL (see [Database Architecture](database/ARCHITECTURE.md))
- **Deployment**: AWS (S3, RDS, Elastic Beanstalk/EC2, CloudFront) — see [AWS Deployment](docs/AWS_DEPLOYMENT.md)

## Features

- **Bookings**: Online and offline table booking; date, time, guest count, table selection
- **Orders**: Dine-in, takeaway, delivery with cart and checkout
- **Payments**: Stripe (Checkout), Paytm (redirect), Google Pay (config placeholder)
- **Auth**: Register, login, logout; roles: customer, restaurant_admin, delivery_partner, super_admin
- **Laravel**: Validation (Form Requests), Policies, CORS, Sanctum, Job Queue, Schedule (reminder/summary emails), S3 image uploads
- **React**: Context (auth), protected routes, toasts, modular CSS

## Quick start

### Backend (Laravel)

```bash
cd backend
cp .env.example .env
# Edit .env: DB_*, APP_KEY, STRIPE_*, PAYTM_*, AWS_* (for S3)
composer install
php artisan key:generate
php artisan migrate
php artisan serve
# Optional: php artisan queue:work (for jobs)
# Optional: Add cron for schedule:run
```

API base: `http://localhost:8000`. Health: `http://localhost:8000/up`.

### Frontend (React)

```bash
cd frontend
npm install
npm run dev
```

App: `http://localhost:3000`. Vite proxies `/api` to Laravel.

### First user (super admin)

After migration, set a user role in DB:

```sql
UPDATE users SET role = 'super_admin' WHERE email = 'admin@example.com';
```

## API overview

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/register` | No | Register |
| POST | `/api/login` | No | Login |
| GET | `/api/restaurants` | No | List restaurants |
| GET | `/api/restaurants/{id}` | No | Restaurant detail + menu + tables |
| POST/GET/PUT/DELETE | `/api/bookings` | Yes | CRUD bookings |
| POST/GET/PUT | `/api/orders` | Yes | Create/list/update orders |
| POST | `/api/payments/initiate` | Yes | Start payment (Stripe/Paytm/Google Pay) |
| GET | `/api/payments` | Yes | List payments |

Use header: `Authorization: Bearer <token>` for protected routes.

## Project structure

```
restaurant-system/
├── backend/                 # Laravel 11 API
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   ├── Http/Requests/
│   │   ├── Jobs/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Services/        # Payment, ImageUpload
│   ├── config/              # cors, sanctum, filesystems, services
│   ├── database/migrations/
│   └── routes/api.php
├── frontend/                # React + Vite
│   ├── src/
│   │   ├── components/
│   │   ├── context/
│   │   ├── lib/
│   │   └── pages/
│   └── vite.config.js
├── database/
│   └── ARCHITECTURE.md      # MySQL schema
├── docs/
│   └── AWS_DEPLOYMENT.md
└── README.md
```

## Security and optimization

- **Laravel**: Form Request validation on all inputs; Policies on booking, order, restaurant; CORS restricted to frontend origin; Sanctum for API tokens; rate limiting (optional in `Route::middleware`).
- **React**: Token in memory + localStorage; axios interceptor clears token on 401; protected routes redirect to login.
- **Deployment**: HTTPS, env-based config, S3 for images, RDS in private subnet.

## Comments

Backend and frontend code include comments explaining controllers, policies, services, jobs, and key functions.
