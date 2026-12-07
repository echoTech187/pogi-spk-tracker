# Feature Map — POGI SKP Tracker

Canonical index of user-facing features and pages for `app-verification`.

| Feature ID | Halaman / Rute Utama | Views Dimiliki |
|---|---|---|
| `auth-login` | `/login`, `/doctor/login`, `/logout`, `/pitch-deck.html` | `login.blade.php`, `doctor-login.blade.php`, `welcome.blade.php`, `errors/403.blade.php`, `public/pitch-deck.html` |
| `dashboard` | `/dashboard`, `/dashboard/province-hospitals`, `/dashboard/send-follow-up` | `dashboard.blade.php`, `layouts/app.blade.php`, `layouts/header.blade.php`, `layouts/sidebar.blade.php`, `components/modal.blade.php`, `components/drawer-bottom.blade.php`, `components/fullscreen-doc-preview.blade.php`, `components/fullscreen-pdf-preview.blade.php` |
| `doctors-directory` | `/doctors`, `/global-search`, `/doctors/{id}/workspace` | `doctors.blade.php`, `partials/doctor-form-fields.blade.php` |
| `doctor-detail` | `/doctor-detail`, `/doctors/{id}/verify-credits`, `/doctors/{id}/documents` | `doctor-detail.blade.php` |
| `doctor-portal` | `/portal/skp`, `/portal/documents`, `/portal/deficits`, `/portal/consent`, `/consent-akses/{token}` | `doctor-portal/overview.blade.php`, `documents.blade.php`, `deficits.blade.php`, `consent.blade.php`, `consent-invite.blade.php` |
| `sip-management` | `/sip`, `/sip/applications` | `sip.blade.php` |
| `provinces-and-reports` | `/provinces`, `/reports` | `provinces.blade.php`, `reports.blade.php` |
| `events-and-activity` | `/events`, `/activity`, `/activity/cron-simulation` | `events.blade.php`, `activity.blade.php` |
| `manage-and-rbac` | `/manage`, `/rbac` | `manage.blade.php`, `rbac.blade.php` |
| `admin-performance-and-profile` | `/admin-performance`, `/profile` | `admin-performance.blade.php`, `profile.blade.php` |
