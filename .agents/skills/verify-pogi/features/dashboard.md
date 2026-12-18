# Dashboard Nasional & Shared Layout Chrome

Owns: `pogi-backend/resources/views/dashboard.blade.php`, `pogi-backend/resources/views/emails/skp-followup-reminder.blade.php`, `pogi-backend/resources/views/layouts/**`, `pogi-backend/resources/views/components/modal.blade.php`, `pogi-backend/resources/views/components/drawer-bottom.blade.php`, `pogi-backend/resources/views/components/fab-morph.blade.php`, `pogi-backend/resources/views/components/fullscreen-doc-preview.blade.php`, `pogi-backend/resources/views/components/fullscreen-pdf-preview.blade.php`, `pogi-backend/app/Http/Controllers/DashboardController.php`, `pogi-backend/app/Mail/SkpFollowUpReminderMail.php`, `pogi-backend/app/Providers/AppServiceProvider.php`, `pogi-backend/public/css/**`, `pogi-backend/public/js/**`
Preconditions: signed in as `SUPER_ADMIN`, `ADMIN_PUSAT`, `ADMIN_POGI`, or `ADMIN_CABANG`

## Reach

- Sidebar > Beranda (`/dashboard`)
- Top global search & notification bell

## Paths

### dashboard-ssr-metrics: render `/dashboard` with 4 KPI cards, map, and province compliance
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=DashboardDataTest`
- Expect: HTTP 200 with `neu-surface`, `neu-card-interactive`, province map data, and role-scoped counts

### header-scope-isolation: verify header notifications obey branch & PIC scope
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=UiAccessibilityAndHeaderScopeTest`
- Expect: `ADMIN_CABANG` sees only own branch count and `#main-content` skip link

### dashboard-followup-channels: verify WA & queued Email follow-up channel dispatch
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=Prioritas3OperationalIntegrationTest`
- Expect: Unconfigured SMTP reports `SKIPPED_UNCONFIGURED`, configured SMTP queues `SkpFollowUpReminderMail`, and missing WA numbers are skipped
