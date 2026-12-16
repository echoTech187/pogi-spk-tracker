# Pengurusan & Rekomendasi SIP (`/sip`)

Owns: `pogi-backend/resources/views/sip.blade.php`, `pogi-backend/resources/views/sip/show.blade.php`, `pogi-backend/app/Http/Controllers/SipController.php`
Preconditions: signed in as B2B role with `menu.sip` permission

## Reach

- Sidebar > Pengurusan SIP (`/sip`)

## Paths

### sip-workflow: render SIP pipeline and create/advance SIP application
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=SipDashboardAndCutoffTest`
- Expect: HTTP 200 displaying workflow stages and persisting SIP application stage updates
