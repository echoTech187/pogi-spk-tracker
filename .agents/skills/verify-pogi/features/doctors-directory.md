# Direktori Kecukupan SKP Anggota POGI

Owns: `pogi-backend/resources/views/doctors.blade.php`, `pogi-backend/resources/views/partials/doctor-form-fields.blade.php`, `pogi-backend/app/Http/Controllers/DoctorController.php`
Preconditions: signed in as B2B role (`SUPER_ADMIN`, `ADMIN_PUSAT`, `ADMIN_POGI`, `ADMIN_CABANG`)

## Reach

- Sidebar > Anggota POGI (`/doctors`)

## Paths

### doctors-directory-render: render `/doctors` respecting role view (`ADMIN_POGI` Ringkas vs lainnya Tabel)
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=DoctorLiveSyncTest`
- Expect: HTTP 200 with live doctor directory, role-scoped visibility, and absence of Ringkas/Tabel switcher
