# Database Schema

## Osnovna odluka

Za admin autentikaciju koristi se postojeca tabela `users`, uz dodatno polje `role`.
Javni korisnici ne moraju imati nalog; podaci o njima se cuvaju direktno na rezervaciji.

## Tabele

### `users`

Postojeca Laravel tabela, uz dodatak:

- `role`: `admin` ili `staff`

### `services`

- `id`
- `name`
- `slug`
- `description`
- `price_amount`
- `currency`
- `duration_minutes`
- `is_active`
- `buffer_before_minutes`
- `buffer_after_minutes`
- `created_at`
- `updated_at`

### `schedule_rules`

- `id`
- `service_id` nullable
- `day_of_week`
- `start_time`
- `end_time`
- `slot_interval_minutes`
- `capacity`
- `valid_from` nullable
- `valid_until` nullable
- `is_active`
- `created_at`
- `updated_at`

### `slots`

- `id`
- `service_id`
- `starts_at`
- `ends_at`
- `capacity`
- `reserved_count`
- `status`
- `source`
- `notes` nullable
- `created_at`
- `updated_at`

Jedinstven indeks: `service_id + starts_at`

### `bookings`

- `id`
- `booking_number`
- `service_id`
- `slot_id`
- `customer_name`
- `customer_email`
- `customer_phone`
- `customer_note` nullable
- `status`
- `price_amount`
- `currency`
- `expires_at` nullable
- `paid_at` nullable
- `confirmed_at` nullable
- `canceled_at` nullable
- `completed_at` nullable
- `created_at`
- `updated_at`

### `payments`

- `id`
- `booking_id`
- `provider`
- `type`
- `status`
- `reference`
- `payment_code`
- `amount`
- `currency`
- `purpose`
- `recipient_name`
- `recipient_account`
- `debtor_name` nullable
- `ips_payload`
- `qr_image_path` nullable
- `paid_at` nullable
- `expires_at` nullable
- `provider_response` nullable
- `created_at`
- `updated_at`

### `booking_status_histories`

- `id`
- `booking_id`
- `from_status` nullable
- `to_status`
- `changed_by_user_id` nullable
- `reason` nullable
- `metadata` nullable
- `created_at`

### `system_settings`

- `id`
- `key`
- `value`
- `created_at`
- `updated_at`

## Statusi

`bookings.status`:

- `draft`
- `awaiting_payment`
- `paid`
- `confirmed`
- `expired`
- `canceled`
- `completed`

`payments.status`:

- `pending`
- `paid`
- `failed`
- `expired`
- `canceled`

`slots.status`:

- `available`
- `full`
- `blocked`
- `expired`
