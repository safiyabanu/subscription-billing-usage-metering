# Subscription Billing & Usage-Metering System

A multi-tenant SaaS subscription billing and usage-metering application built using Laravel 13, PHP 8.3 and MySQL.

The application allows merchants to manage subscription plans, customers to subscribe to plans, usage events to be recorded through APIs, and invoices to be generated based on subscription pricing, included usage and overage charges.

---

## 1. Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.3 | Backend development |
| Laravel 13 | Application framework |
| MySQL | Relational database |
| Laravel Sanctum | API authentication |
| Laravel Queue | Background processing |
| Laravel Cache | Plan and pricing caching |
| Blade | Merchant dashboard UI |
| JavaScript | Dashboard interactions |
| Chart.js | Dashboard charts |
| Postman | API testing |

**Cache configuration:** The application supports Laravel's array cache driver for local development. Redis is recommended for production deployments.

---

## 2. Main Features

### Multi-Tenant Merchant Management
- Multiple merchants can use the application independently.
- Each merchant manages their own plans and customers.
- Merchant data is scoped to the authenticated merchant.
- Customers cannot access another merchant's subscription plans.

### Merchant Authentication
- Merchant browser login.
- Session-based authentication.
- Protected merchant dashboard.
- Merchant API authentication using Laravel Sanctum.

### Subscription Plan Management
- Create, view, update and deactivate plans.
- Configure base price.
- Configure monthly or yearly billing cycles.
- Define included usage units.
- Define overage pricing.

### Customer Subscription Management
- Customer authentication using Sanctum.
- Discover plans belonging to their merchant.
- Subscribe to a plan.
- View current subscription.
- Change subscription plans during a billing cycle.
- Record plan-change history and proration adjustments.

### Usage Metering API
- Record customer usage through an API.
- Validate subscription ownership.
- Validate usage quantity.
- Support idempotency keys to prevent duplicate usage events.
- Apply API rate limiting.
- Store raw usage events for auditing and aggregation.

### Daily Usage Aggregation
- Process pending usage events through Laravel queued jobs.
- Aggregate usage by subscription, date and event type.
- Process records in chunks.
- Mark processed events to prevent duplicate aggregation.
- Use database transactions to maintain consistency.

### Subscription Billing
- Generate invoices for billing periods.
- Calculate subscription base charges.
- Calculate prorated charges for mid-cycle subscriptions.
- Include plan-change proration adjustments.
- Calculate overage charges.
- Prevent duplicate invoices for the same subscription and billing period.
- Generate invoice line items.

### Merchant Dashboard
- Display current cycle usage.
- Display included usage allowance.
- Display top five customers by usage.
- Display projected overage revenue.
- Identify customers whose usage has dropped by more than 50% compared with the previous month.
- Filter dashboard information by merchant plan.

---

## 3. Application Architecture

The application follows a Laravel MVC architecture with service-based business logic and queued background processing.

```text
Merchant
   |
   +-- Merchant Login
   |
   +-- Merchant Dashboard
   |
   +-- Plan Management APIs
   |
   +-- Customer Management

Customer
   |
   +-- Customer Login
   |
   +-- Plan Discovery
   |
   +-- Subscription APIs
   |
   +-- Usage API
           |
           v
      Usage Events
           |
           v
    Aggregation Job
           |
           v
  Daily Usage Aggregates
           |
           v
   Invoice Generation Job
           |
           v
         Invoices
```

### High-Level Database Design

Main database tables:

1. merchants
2. customers
3. plans
4. subscriptions
5. subscription_plan_changes
6. usage_events
7. daily_usage_aggregates
8. invoices
9. invoice_line_items

---

## 4. Installation and Setup

### Requirements

- PHP 8.3 or later
- Composer
- MySQL 8 or compatible MySQL version
- Laravel 13
- Node.js and npm (only if rebuilding frontend assets)

### Clone the repository

```bash
git clone YOUR_PRIVATE_GITHUB_REPOSITORY_URL
cd subscription-metering
```

### Install dependencies

```bash
composer install
```

### Configure environment

```bash
copy .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

Update `.env`:

```env
APP_NAME="Subscription Metering"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_metering
DB_USERNAME=root
DB_PASSWORD=

CACHE_STORE=array
QUEUE_CONNECTION=database
```

Create the `subscription_metering` database using phpMyAdmin or MySQL.

### Run migrations

```bash
php artisan migrate
```

### Seed initial data

```bash
php artisan db:seed
```

### Start Laravel server

```bash
php artisan serve
```

Application URL:

http://127.0.0.1:8000

---

## 5. Authentication

### Merchant Login

Merchant browser login:

```text
GET /merchant/login
POST /merchant/login
```

Merchant API login:

```text
POST /api/merchant/login
```

### Customer Login

```text
POST /api/customer/login
```

Customer authentication uses Laravel Sanctum bearer tokens.

Protected API requests must include:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

---

## 6. API Endpoints

### Merchant APIs

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/merchant/login` | Merchant login |
| GET | `/api/merchant/plans` | List merchant plans |
| POST | `/api/merchant/plans` | Create a plan |
| GET | `/api/merchant/plans/{id}` | View a plan |
| PUT | `/api/merchant/plans/{id}` | Update a plan |
| DELETE | `/api/merchant/plans/{id}` | Deactivate a plan |
| GET | `/api/merchants/{id}/dashboard` | Merchant analytics |

### Customer APIs

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/customer/login` | Customer login |
| GET | `/api/customer/plans` | Discover available plans |
| POST | `/api/customer/subscriptions` | Subscribe to a plan |
| GET | `/api/customer/subscription` | View current subscription |
| PATCH | `/api/customer/subscription/change-plan` | Change subscription plan |
| POST | `/api/usage` | Record usage |

*All protected routes require the appropriate authentication token.*

---

## 7. Usage Metering and Idempotency

The usage endpoint accepts usage details and an idempotency key.

Example request:

```json
{
    "quantity": 100,
    "event_type": "api_call",
    "idempotency_key": "unique-request-001"
}
```

The idempotency key prevents the same request from creating duplicate usage records.

A database unique constraint on merchant and idempotency key provides an additional safeguard.

Rate limiting protects the usage endpoint from excessive requests.

---

## 8. Background Processing

The application uses Laravel's database queue for asynchronous processing.

Configure:

```env
QUEUE_CONNECTION=database
```

Run the queue worker:

```bash
php artisan queue:work database --tries=3
```

### Aggregate Usage

```bash
php artisan usage:aggregate
```

This dispatches the daily usage aggregation job.

### Generate Invoices

```bash
php artisan billing:generate-invoices
```

For a specific subscription during development:

```bash
php artisan billing:generate-invoices --subscription=1 --force
```

The force option is intended for manual demonstration and does not advance the subscription's billing period.

---

## 9. Billing Calculation

Invoice calculation follows:

```text
Base Charge = Subscription Base Price

Overage Units =
Maximum of (Actual Usage - Included Units, 0)

Overage Amount =
Overage Units × Overage Rate

Invoice Total =
Base Charge
+ Proration Adjustment
+ Overage Amount
```

For a subscription activated partway through a billing cycle, the base charge is prorated according to the active portion of the cycle.

Plan changes are recorded with their effective date and pricing details. Their proration adjustments are included in the invoice.

---

## 10. Performance and Scalability

The design considers high-volume usage data, including scenarios with 50 lakh or more usage events.

Performance considerations:

- Database indexes on merchant, customer, subscription and usage date.
- Unique constraints for idempotency.
- Chunk-based usage aggregation.
- Daily aggregate tables for reporting.
- Background invoice processing.
- Caching of plan and pricing lookups.
- Tenant-level data isolation.
- Database transactions and row locking for billing operations.

For production deployment:

- Use Redis for persistent distributed caching.
- Use multiple queue workers with appropriate concurrency controls.
- Consider partitioning the raw usage events table.
- Consider read replicas for reporting workloads.
- Monitor queue failures and database performance.

---

## 11. Testing

Run automated tests:

```bash
php artisan test
```

The feature tests cover:

- Usage event aggregation.
- Duplicate aggregation prevention.
- Base subscription charges.
- Overage calculations.
- Usage exactly at the included allowance.
- Mid-cycle subscription proration.
- Plan-change proration adjustments.
- Duplicate invoice prevention.
- Forced invoice generation without advancing the billing period.

Test results should be verified in the development environment before submission.

---

## 12. Demo Flow

The application demonstration covers:

1. Merchant login.
2. Merchant dashboard.
3. Merchant plan management through Postman.
4. Customer authentication.
5. Customer plan discovery.
6. Customer subscription.
7. Usage event recording.
8. Daily usage aggregation.
9. Invoice generation.
10. Dashboard usage and analytics.

---

## 13. Project Structure

```text
app/
 ├── Http/
 │    └── Controllers/
 │         ├── Api/
 │         └── Merchant/
 ├── Jobs/
 │    ├── AggregateUsageEvents.php
 │    └── GenerateSubscriptionInvoice.php
 ├── Models/
 └── Services/

database/
 ├── factories/
 ├── migrations/
 └── seeders/

resources/
 └── views/
      └── merchant/

routes/
 ├── api.php
 ├── web.php
 └── console.php

tests/
 ├── Feature/
 └── Unit/

prompts/
 └── AI development prompts
```

---

## 14. Future Improvements

- Redis-based distributed caching.
- Dedicated queue infrastructure.
- Invoice PDF generation.
- Payment gateway integration.
- Automated subscription renewal.
- Production monitoring and alerting.
- Advanced reporting and analytics.

---

## Author

Developed as a subscription billing and usage-metering system demonstrating Laravel backend development, REST API design, multi-tenant architecture, database optimization, background processing and billing calculations.
