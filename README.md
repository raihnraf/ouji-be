# OujiLogix BE

Backend API untuk simulasi omnichannel inventory, order processing asynchronous, dan FMCG traceability berbasis Laravel.

## Stack

- Laravel 13
- PHP 8.4
- MySQL 8
- Redis 7
- Laravel Sanctum
- PHPUnit

## Phase 1 Scope

- Bootstrap Laravel API project
- Docker-first local environment
- MySQL dan Redis sebagai default runtime service
- Baseline JSON API response
- Health endpoint `GET /api/health`
- Baseline automated smoke test

## Phase 2 Scope

- Product master data schema dan CRUD API
- Central inventory schema dan relationship model
- Inventory restock dan adjustment API
- Inventory movement audit trail
- Feature tests untuk product CRUD dan inventory mutation

## Phase 3 Scope

- Channel stock management API untuk Shopee, Tokopedia, dan TikTok
- Async stock sync job per product-channel
- `MarketplaceSyncService` untuk dispatch dan simulasi sync
- `sync_logs` audit trail untuk hasil sinkronisasi
- Auto-dispatch sync saat stok pusat berubah
- Feature tests untuk dispatch, sync result, dan idempotent rerun

## Phase 4 Scope

- Webhook event storage untuk order ingestion
- Dynamic webhook endpoint per marketplace channel
- `ProcessIncomingOrderJob` untuk async order processing
- Persistence `orders` dan `order_items`
- Stock deduction dengan lock untuk mencegah overselling
- Idempotent order processing dan rollback saat failure
- Auto-trigger sync stok marketplace setelah order sukses diproses

## Phase 5 Scope

- Batch dan batch allocation schema untuk traceability FMCG
- Batch CRUD API per product
- FEFO allocation rule untuk order processing
- Inventory total otomatis disinkronkan dari batch stock
- Traceability endpoint per order untuk melihat batch allocation aktual
- Inventory mutation langsung diblokir setelah product memakai batch

## Phase 6 Scope

- Sales summary endpoint dengan filter tanggal dan channel
- Inventory summary endpoint dengan pagination, search, dan sorting
- Low stock alert endpoint berbasis safety stock atau threshold manual
- Near-expiry endpoint berbasis batch expiry window
- Query report utama dibangun dengan aggregate query/join untuk menghindari N+1
- Cache summary sederhana berbasis version key untuk report yang sering dibaca

## Local Setup

1. Copy environment file.

```bash
cp .env.example .env
```

2. Build dan naikkan service.

```bash
docker compose up -d --build
```

3. Generate app key.

```bash
docker compose exec app php artisan key:generate
```

4. Jalankan migration.

```bash
docker compose exec app php artisan migrate
```

5. Seed demo data dan admin user lokal.

```bash
docker compose exec app php artisan db:seed
```

6. Verifikasi health endpoint.

```bash
curl http://localhost:18000/api/health
```

## Daily Commands

Start service:

```bash
docker compose up -d
```

Stop service:

```bash
docker compose down
```

Run test suite:

```bash
docker compose exec app php artisan test
```

Run queue worker:

```bash
docker compose exec app php artisan queue:work redis --tries=1 --timeout=0
```

## Demo Admin Access

- Seed default admin email: `admin@oujilogix.test`
- Seed default admin password: `password`
- Semua endpoint admin di bawah `/api/v1/*` sekarang memerlukan bearer token, kecuali `POST /api/v1/admin/login` dan endpoint webhook.

Issue token:

```bash
curl -X POST http://localhost:18000/api/v1/admin/login \
  -H 'Content-Type: application/json' \
  -d '{
    "email": "admin@oujilogix.test",
    "password": "password",
    "device_name": "local-demo"
  }'
```

Revoke current token:

```bash
curl -X DELETE http://localhost:18000/api/v1/admin/tokens/current \
  -H 'Authorization: Bearer <token>'
```

Open shell:

```bash
docker compose exec app sh
```

## API Conventions

Success response:

```json
{
  "success": true,
  "message": "Application is healthy.",
  "data": {
    "status": "ok"
  }
}
```

Error response:

```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {
    "field": [
      "The field is required."
    ]
  }
}
```

## Current Endpoints

- `GET /api/health`
- `POST /api/v1/admin/login`
- `DELETE /api/v1/admin/tokens/current`
- `GET /api/v1/products`
- `POST /api/v1/products`
- `GET /api/v1/products/{product}`
- `PATCH /api/v1/products/{product}`
- `DELETE /api/v1/products/{product}`
- `GET /api/v1/inventories`
- `GET /api/v1/inventories/{product}`
- `GET /api/v1/inventory-movements`
- `POST /api/v1/products/{product}/inventory/restock`
- `POST /api/v1/products/{product}/inventory/adjust`
- `GET /api/v1/products/{product}/channel-stocks`
- `POST /api/v1/products/{product}/channel-stocks`
- `POST /api/v1/products/{product}/channel-stocks/sync`
- `GET /api/v1/products/{product}/channel-stocks/{channelStock}`
- `PATCH /api/v1/products/{product}/channel-stocks/{channelStock}`
- `DELETE /api/v1/products/{product}/channel-stocks/{channelStock}`
- `POST /api/v1/products/{product}/channel-stocks/{channelStock}/sync`
- `POST /api/v1/orders/manual`
- `GET /api/v1/orders`
- `GET /api/v1/orders/{order}`
- `POST /api/v1/webhooks/{channel}/orders`
- `GET /api/v1/products/{product}/batches`
- `POST /api/v1/products/{product}/batches`
- `GET /api/v1/products/{product}/batches/{batch}`
- `PATCH /api/v1/products/{product}/batches/{batch}`
- `GET /api/v1/orders/{order}/traceability`
- `GET /api/v1/reports/sales-summary`
- `GET /api/v1/reports/inventory-summary`
- `GET /api/v1/reports/low-stock`
- `GET /api/v1/reports/near-expiry`
- `GET /api/v1/user` dengan `auth:sanctum`

## Notes

- Runtime default di repo ini adalah Docker-first.
- Antar-container, aplikasi memakai host `mysql` dan `redis`.
- MySQL dan Redis tidak dipublish ke host untuk menghindari konflik port lokal.
- API dipublish ke host lewat `http://localhost:18000`.
- `POST /api/v1/webhooks/{channel}/orders` memakai rate limit publik untuk melindungi ingestion.
- Jika `WEBHOOK_<CHANNEL>_SECRET` diisi, webhook wajib menyertakan HMAC SHA-256 yang dihitung dari JSON payload tanpa field top-level `signature`, via header `X-Webhook-Signature` atau field `signature`.
- Endpoint admin write memakai rate limit terpisah agar demo dan smoke test tetap aman dari spam request.
- API demo collection tersedia di `oujilogix-demo.postman_collection.json`.
- Collection menyertakan request signed webhook untuk setiap channel:
  - `Webhook Order Signed` (menggunakan variable `webhookSecret` di Postman yang harus sama dengan `WEBHOOK_SHOPEE_SECRET` di `.env`).
  - `Webhook Tokopedia Order Signed` (menggunakan variable `webhookTokopediaSecret` di Postman yang harus sama dengan `WEBHOOK_TOKOPEDIA_SECRET` di `.env`).
  - `Webhook Tiktok Order Signed` (menggunakan variable `webhookTiktokSecret` di Postman yang harus sama dengan `WEBHOOK_TIKTOK_SECRET` di `.env`).
  - *Catatan:* Jika variable spesifik channel tidak diisi, pre-request script otomatis akan menggunakan variable fallback `webhookSecret`.
