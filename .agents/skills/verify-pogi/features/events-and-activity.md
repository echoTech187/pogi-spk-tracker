# Kegiatan Ilmiah & Riwayat Aktivitas (`/events`, `/activity`)

Owns: `pogi-backend/resources/views/events.blade.php`, `pogi-backend/resources/views/activity.blade.php`, `pogi-backend/app/Http/Controllers/EventController.php`, `pogi-backend/app/Http/Controllers/ActivityController.php`
Preconditions: signed in as user with `menu.events` / `menu.activity`

## Reach

- Sidebar > Kegiatan Ilmiah (`/events`), Sidebar > Riwayat Aktivitas (`/activity`)

## Paths

### events-and-activity-ssr: render accredited events, participants, and audit log inspector
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=LiveDatabaseSsrTest`
- Expect: HTTP 200 with live events, audit logs, and accessible `#auditDetailModal`
