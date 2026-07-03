# AWS Deployment Guide — Restaurant Booking System

## Overview

- **Backend (Laravel)**: Deploy on AWS Elastic Beanstalk (PHP) or EC2. Use RDS (MySQL) for database.
- **Frontend (React)**: Build with `npm run build` and serve via S3 + CloudFront (static hosting).
- **Images**: Stored in S3; Laravel uses `league/flysystem-aws-s3-v3` with `FILESYSTEM_DISK=s3`.

---

## 1. S3 — Image storage

1. Create bucket (e.g. `restaurant-booking-images`).
2. Enable public read for bucket policy if you want public image URLs, or use signed URLs.
3. In Laravel `.env`:
   - `FILESYSTEM_DISK=s3`
   - `AWS_ACCESS_KEY_ID=...`
   - `AWS_SECRET_ACCESS_KEY=...`
   - `AWS_DEFAULT_REGION=us-east-1`
   - `AWS_BUCKET=restaurant-booking-images`
4. Optional: `AWS_URL` for custom CloudFront URL for images.

---

## 2. RDS — MySQL

1. Create RDS MySQL instance (e.g. 8.0).
2. Security group: allow inbound 3306 from Laravel app (EB/EC2 security group).
3. Laravel `.env`:
   - `DB_HOST=<rds-endpoint>`
   - `DB_DATABASE=restaurant_booking`
   - `DB_USERNAME=...`
   - `DB_PASSWORD=...`
4. Run migrations from deploy or CLI: `php artisan migrate --force`.

---

## 3. Laravel on Elastic Beanstalk (PHP)

1. Create PHP 8.2 platform environment.
2. Upload source (zip of Laravel app with `vendor/` or run `composer install` in build).
3. Set environment variables in EB console (all `.env` keys).
4. Document root: `public`.
5. Optional: use `.ebextensions` to run `php artisan migrate` and `php artisan config:cache` on deploy.
6. Enable **queue worker** (separate worker environment or same instance with supervisor) for jobs (emails, etc.).

---

## 4. React on S3 + CloudFront

1. Build: `cd frontend && npm run build`.
2. Create S3 bucket for static website (or generic bucket).
3. Upload contents of `dist/` to bucket. Enable static website hosting (index: `index.html`, error: `index.html` for SPA).
4. Create CloudFront distribution; origin = S3 bucket or website endpoint.
5. Set default root object: `index.html`. Add error page 403/404 → 200 → `/index.html` for client-side routing.
6. Point domain (e.g. `app.example.com`) to CloudFront (CNAME or Route 53 alias).
7. In production, set `VITE_API_URL=https://api.yourdomain.com/api` and rebuild so API calls go to Laravel backend.

---

## 5. CORS and Sanctum

- Laravel `config/cors.php`: set `allowed_origins` to your React origin (e.g. `https://app.yourdomain.com`).
- `SANCTUM_STATEFUL_DOMAINS`: include `app.yourdomain.com`.
- Ensure API domain is under same “site” or configure Sanctum for SPA (cookie + CSRF if using cookie auth).

---

## 6. Queue and scheduler

- **Queue**: Use database driver or SQS. Run `php artisan queue:work` via supervisor on EB/EC2 (or use Laravel Horizon on Redis).
- **Scheduler**: Add cron on instance: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`.

---

## 7. Security checklist

- Use HTTPS (CloudFront + EB/ALB).
- Keep `APP_DEBUG=false`, `APP_ENV=production`.
- Rotate `APP_KEY`, DB and AWS credentials periodically.
- Restrict RDS and S3 to VPC/security groups and IAM roles where possible.
