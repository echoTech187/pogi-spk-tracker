# Portal Mandiri Dokter Sp.OG & Tokenized Consent Invite

Owns: `pogi-backend/resources/views/doctor-portal/**`, `pogi-backend/resources/views/pic-chat.blade.php`, `pogi-backend/resources/views/partials/doctor-chat-widget.blade.php`, `pogi-backend/resources/views/partials/mobile-bottom-nav.blade.php`, `pogi-backend/app/Http/Controllers/DoctorPortalController.php`, `pogi-backend/app/Http/Controllers/PicChatController.php`
Preconditions: signed in as `DOKTER` or guest with valid OTP consent token

## Reach

- Sidebar Portal Dokter (`/portal/skp`, `/portal/documents`, `/portal/deficits`, `/portal/sip`, `/portal/consent`)
- Public invite URL (`/consent-akses/{token}`)

## Paths

### doctor-portal-pages: render overview, documents, deficits, consent, and public OTP invite flow
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=DoctorPortalLoginTest`
- Expect: HTTP 200 on all 4 portal routes + 2-step consent signature & credentials
