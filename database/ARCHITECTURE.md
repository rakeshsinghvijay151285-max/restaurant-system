# Restaurant Booking System - MySQL Database Architecture

## Overview

This document describes the MySQL database schema for the Restaurant Booking System supporting:
- Online and offline table/food booking
- Delivery partners and orders
- Multiple payment gateways (Stripe, Paytm, Google Pay)
- User roles: Customer, Restaurant Admin, Delivery Partner, Super Admin

---

## Entity Relationship Summary

```
users ──┬──< bookings (customer_id)
        ├──< orders (user_id)
        ├──< restaurant_staff (user_id)
        └──< delivery_partner (user_id)

restaurants ──┬──< restaurant_tables
              ├──< menu_categories
              ├──< restaurant_staff
              └──< bookings

menu_categories ──< menu_items

bookings ──< booking_tables (many-to-many via pivot)

orders ──┬──< order_items
         └──< payments

delivery_partners ──< orders (delivery_partner_id)

payments ── payment_gateway (enum: stripe, paytm, google_pay)
```

---

## Tables

### 1. users (extends Laravel default)
- id, name, email, email_verified_at, password, phone, avatar (nullable), role (enum: customer, restaurant_admin, delivery_partner, super_admin), remember_token, timestamps

### 2. restaurants
- id, name, slug, description, address, city, state, country, postal_code, phone, email, logo (nullable), cover_image (nullable), opening_time, closing_time, is_active, timestamps

### 3. restaurant_tables
- id, restaurant_id (FK), name, capacity, min_capacity, is_available, position_x, position_y (for floor plan), timestamps

### 4. menu_categories
- id, restaurant_id (FK), name, sort_order, is_active, timestamps

### 5. menu_items
- id, menu_category_id (FK), name, description, price, image (nullable), is_available, is_veg, sort_order, timestamps

### 6. restaurant_staff
- id, user_id (FK), restaurant_id (FK), role (manager, waiter, chef), timestamps

### 7. bookings
- id, restaurant_id (FK), user_id (FK), booking_type (online, offline), booking_date, start_time, end_time, guest_count, status (pending, confirmed, cancelled, completed), special_requests (nullable), source (web, app, walk_in), timestamps

### 8. booking_table (pivot)
- id, booking_id (FK), restaurant_table_id (FK), timestamps

### 9. orders
- id, user_id (FK), restaurant_id (FK), delivery_partner_id (nullable FK), order_type (dine_in, takeaway, delivery), status (pending, confirmed, preparing, out_for_delivery, delivered, cancelled), delivery_address (nullable), subtotal, tax_amount, delivery_fee, discount_amount, total_amount, timestamps

### 10. order_items
- id, order_id (FK), menu_item_id (FK), quantity, unit_price, total_price, notes (nullable), timestamps

### 11. payments
- id, order_id (nullable FK), booking_id (nullable FK), user_id (FK), amount, currency, status (pending, completed, failed, refunded), gateway (stripe, paytm, google_pay), gateway_transaction_id (nullable), gateway_response (JSON nullable), paid_at (nullable), timestamps

### 12. delivery_partners
- id, user_id (FK), vehicle_type, vehicle_number, is_available, current_lat (nullable), current_lng (nullable), timestamps

### 13. password_reset_tokens, sessions, cache, jobs, job_batches, failed_jobs
- Standard Laravel tables for auth, queue, cache.

---

## Indexes (for performance)

- users: email (unique), role
- restaurants: slug (unique), is_active, city
- bookings: restaurant_id, user_id, booking_date, status
- orders: user_id, restaurant_id, delivery_partner_id, status, created_at
- payments: order_id, booking_id, user_id, gateway, status
- delivery_partners: user_id (unique), is_available

---

## Notes

- All monetary fields use decimal(10,2). Currency stored in payments.currency (e.g. INR, USD).
- Soft deletes can be added to restaurants, menu_items, users if required.
- Images (logo, cover_image, menu item image, avatar) store S3 key/path in DB; actual file on S3.
