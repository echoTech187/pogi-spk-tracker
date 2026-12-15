# Pengelolaan Data Induk & Manajemen RBAC (`/manage`, `/rbac`)

Owns: `pogi-backend/resources/views/manage.blade.php`, `pogi-backend/resources/views/manage/tabs/doctor.blade.php`, `pogi-backend/resources/views/manage/tabs/institution.blade.php`, `pogi-backend/resources/views/manage/tabs/branch.blade.php`, `pogi-backend/resources/views/manage/tabs/event.blade.php`, `pogi-backend/resources/views/manage/tabs/category.blade.php`, `pogi-backend/resources/views/manage/tabs/user.blade.php`, `pogi-backend/resources/views/manage/tabs/settings.blade.php`, `pogi-backend/resources/views/rbac.blade.php`, `pogi-backend/app/Http/Controllers/ManageController.php`, `pogi-backend/app/Http/Controllers/RbacController.php`, `pogi-backend/app/Domain/Rbac/RbacCatalog.php`
Preconditions: signed in as `SUPER_ADMIN` or authorized `ADMIN_PUSAT`

## Reach

- Sidebar > Kelola Data Induk (`/manage`), Sidebar > Manajemen RBAC (`/rbac`)

## Paths

### manage-and-rbac-flows: render master CRUD modals and toggle dynamic RBAC permissions
- Method: cli
- Drive: `cd pogi-backend && php artisan test --filter=RbacManagementTest`
- Expect: HTTP 200 for authorized roles, 403 for `ADMIN_CABANG`, live RBAC matrix updates
