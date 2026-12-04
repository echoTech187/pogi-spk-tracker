# Kinerja Pengelola & Profil Akun (`/admin-performance`, `/profile`)

Owns: `pogi-backend/resources/views/admin-performance.blade.php`, `pogi-backend/resources/views/profile.blade.php`, `pogi-backend/app/Http/Controllers/AdminPerformanceController.php`, `pogi-backend/app/Http/Controllers/ProfileController.php`
Preconditions: signed in with valid role

## Reach

- Sidebar > Kinerja Pengelola (`/admin-performance`), User Dropdown > Profil & Ubah Password (`/profile`)

## Paths

### admin-performance-and-profile-ssr: render SLA performance dashboard and personal profile update
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=ProfileManagementTest`
- Expect: HTTP 200, non-view-only rules respected, and password/profile mutations audited
