# Portofolio Detail Dokter (`/doctor-detail`)

Owns: `pogi-backend/resources/views/doctor-detail.blade.php`, `pogi-backend/resources/views/skp-entries/show.blade.php`
Preconditions: signed in as authorized B2B role or owning doctor

## Reach

- Klik dokter dari `/doctors` atau global search (`/doctor-detail?id=<uuid>`)

## Paths

### doctor-detail-render: render Glassmorphic-Neumorphic portfolio with 5-year rhythm, 3 domains & logbook
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=DoctorLiveSyncTest`
- Expect: HTTP 200 with `neu-surface`, 3 ranah KMK 1111/2026 (`20%–40%`, `60%–80%`, `2%–10%`), and 403 for cross-branch `ADMIN_CABANG`
