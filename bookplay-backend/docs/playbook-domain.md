# PlayBook domain

## Tables

- `rooms`: room catalog and availability.
- `fnb_categories`: food and beverage categories.
- `fnb_items`: category items. The database column is `fnb_category_id`; API serialization also exposes the compatibility alias `category_id`.
- `bundles`: room-type-specific packages.
- `operating_hours`: one row per weekday (`0` Sunday through `6` Saturday).
- `bookings`: user reservations and server-calculated totals.
- `booking_items`: immutable item price snapshots for each booking.
- `transactions`: one payment record per booking.
- `tickets`: one check-in/check-out record per booking.

## Booking rules

Booking times use `H:i` and must remain within one calendar day. `end_time` must be after `start_time`, and `duration_hours` must match the interval. The selected weekday must be open and the interval must fit operating hours. Existing active bookings for the same room and interval are rejected.

Booking status transitions are:

```text
pending -> confirmed | cancelled
confirmed -> completed | cancelled
completed -> terminal
cancelled -> terminal
```

## Seed data

Run `php artisan db:seed`. The domain seeder uses `updateOrCreate`, so it is safe to run repeatedly. Configure `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD`; a fallback password exists only in `APP_ENV=local`.

## Compatibility

The mobile API remains under `/api/v1`. Authentication uses Sanctum bearer tokens. Existing databases must be migrated with `php artisan migrate`; never use `migrate:fresh` on development data.
