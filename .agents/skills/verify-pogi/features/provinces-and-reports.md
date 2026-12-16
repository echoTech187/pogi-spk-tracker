# Cabang & Provinsi dan Laporan Bulanan (`/provinces`, `/reports`)

Owns: `pogi-backend/resources/views/provinces.blade.php`, `pogi-backend/resources/views/reports.blade.php`, `pogi-backend/resources/views/branches/show.blade.php`, `pogi-backend/resources/views/institutions/show.blade.php`, `pogi-backend/app/Http/Controllers/ProvinceController.php`, `pogi-backend/app/Http/Controllers/ReportController.php`, `pogi-backend/app/Http/Controllers/DirectoryDetailController.php`
Preconditions: signed in as B2B role with permission

## Reach

- Sidebar > Cabang & Provinsi (`/provinces`), Sidebar > Laporan (`/reports`)

## Paths

### provinces-and-reports-ssr: render 38 provinces matrix and monthly SKP reports
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=LiveDatabaseSsrTest`
- Expect: HTTP 200 with 38 provinces live aggregation and PDF/Excel report data
