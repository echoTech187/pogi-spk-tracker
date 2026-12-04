# Auth, Login & Pitch Deck

Owns: `pogi-backend/resources/views/login.blade.php`, `pogi-backend/resources/views/doctor-login.blade.php`, `pogi-backend/resources/views/welcome.blade.php`, `pogi-backend/resources/views/errors/403.blade.php`, `pogi-backend/public/pitch-deck.html`, `pogi-backend/app/Http/Controllers/Auth/**`
Preconditions: guest session on isolated `pogi_skp_tracker_test`

## Reach

- URL `/login`, `/doctor/login`, `/pitch-deck.html`

## Paths

### admin-login-page: open `/login` and verify accessible form
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=AuthAndRbacMiddlewareTest`
- Expect: HTTP 200 with `for="inputEmail"`, `autocomplete="username"`, `autocomplete="current-password"`, `#btnLoginSubmit`, and POST redirects to `/dashboard`

### doctor-login-page: open `/doctor/login` and login with STR/HP/email
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=DoctorPortalLoginTest`
- Expect: HTTP 200 with formatted STR input and valid login redirects to `/portal/skp` or `/doctor-detail`

### public-pitch-deck: open `/pitch-deck.html`
- Method: cli
- Drive: verify HTTP 200 / file served cleanly with 8 slides and responsive media query
- Expect: status 200 and non-empty HTML slide deck
