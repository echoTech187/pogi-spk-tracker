<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AdminPerformanceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\KemenkesIntegrationController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\DoctorPortalController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\KemenkesController;
use App\Http\Controllers\ManageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProvinceController;
use App\Http\Controllers\RbacController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SipController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - POGI SKP Tracker
|--------------------------------------------------------------------------
| Seluruh alur autentikasi dan otorisasi terintegrasi dengan Matriks RBAC
| 5 Peran Resmi Sistem, Isolasi Multi-Tenant Cabang, & Middleware Otorisasi
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. RUTE PUBLIK & AUTENTIKASI (GUEST)
// =========================================================================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('login.post');
Route::get('/doctor', [AuthController::class, 'showDoctorLoginForm'])->name('doctor.entry');
Route::get('/doctor/login', [AuthController::class, 'showDoctorLoginForm'])->name('doctor.login');
Route::post('/doctor/login', [AuthController::class, 'doctorLogin'])->middleware('throttle:15,1')->name('doctor.login.post');
Route::get('/consent-akses/{token}', [DoctorPortalController::class, 'showInvite'])->name('consent.invite.show');
Route::post('/consent-akses/{token}/verify', [DoctorPortalController::class, 'verifyInvite'])->middleware('throttle:15,1')->name('consent.invite.verify');
Route::post('/consent-akses/{token}/sign', [DoctorPortalController::class, 'signInviteConsent'])->middleware('throttle:15,1')->name('consent.invite.sign');
Route::post('/consent-akses/{token}/credentials', [DoctorPortalController::class, 'completeInviteCredentials'])->middleware('throttle:15,1')->name('consent.invite.credentials');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/switch-role', [AuthController::class, 'switchRole'])->middleware(['auth', 'active', 'role:SUPER_ADMIN'])->name('switch-role');

// Cron Endpoints (Terproteksi Bearer/Header CRON_SECRET untuk Vercel Crons)
Route::match(['get', 'post'], '/api/cron/wa-reminder', [CronController::class, 'waReminder'])->name('api.cron.wa-reminder');
Route::match(['get', 'post'], '/api/cron/scheduled-reminders', [CronController::class, 'scheduledReminders'])->name('api.cron.scheduled-reminders');
Route::match(['get', 'post'], '/api/cron/wa-process-queue', [CronController::class, 'waProcessQueue'])->name('api.cron.wa-process-queue');
Route::match(['get', 'post'], '/api/cron/monthly-cutoff', [CronController::class, 'monthlyCutoff'])->name('api.cron.monthly-cutoff');
Route::match(['get', 'post'], '/api/cron/tick', [CronController::class, 'tick'])->name('api.cron.tick');

// OpenAPI 3.1 & Partner Two-Way Integration API (POGI / Plataran Sehat / SATUSEHAT SDMK)
Route::get('/api/v1/openapi.yaml', [KemenkesIntegrationController::class, 'openapiSpec'])->name('api.v1.openapi');
Route::get('/api/v1/docs', [KemenkesIntegrationController::class, 'docs'])->name('api.v1.docs');
Route::prefix('/api/v1/integration')->middleware('throttle:120,1')->group(function () {
    Route::get('/health', [KemenkesIntegrationController::class, 'health'])->name('api.v1.integration.health');
    Route::get('/doctors/{strNumber}/skp-summary', [KemenkesIntegrationController::class, 'doctorSkpSummary'])->name('api.v1.integration.doctor-skp');
    Route::post('/plataran-sehat/skp-sync', [KemenkesIntegrationController::class, 'syncPlataranSehatSkp'])->name('api.v1.integration.plataran-skp-sync');
    Route::post('/satusehat-sdmk/sip-status', [KemenkesIntegrationController::class, 'syncSatusehatSipStatus'])->name('api.v1.integration.satusehat-sip-status');
    Route::get('/branches/compliance-summary', [KemenkesIntegrationController::class, 'branchesComplianceSummary'])->name('api.v1.integration.branches-compliance');
});

Route::get('/', function (\Illuminate\Http\Request $request) {
    $user = $request->user();
    if ($user && $user->isDoctor()) {
        return redirect()->route('doctor.portal.overview');
    }
    return redirect()->route('dashboard');
});

// =========================================================================
// 2. RUTE TERPROTEKSI (AUTH + ACTIVE USER + RBAC MIDDLEWARE)
// =========================================================================
Route::middleware(['auth', 'active'])->group(function () {

    // 2.0 Profil Saya & Ubah Password (Seluruh Pengguna Terautentikasi)
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // 2.1 Dashboard Nasional
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware('perm:menu.dashboard');
    Route::get('/dashboard/province-hospitals', [DashboardController::class, 'provinceHospitals'])
        ->name('dashboard.province_hospitals')
        ->middleware('perm:menu.dashboard');
    Route::post('/dashboard/send-follow-up', [DashboardController::class, 'sendFollowUp'])
        ->name('dashboard.followup')
        ->middleware('perm:btn.dashboard.follow_up|btn.doctors.wa_blast|btn.doctors.send_reminder');

    // 2.2 Sesi Kemenkes Tracker (Auto-Log Aktivitas Kinerja Admin ke DB)
    Route::post('/kemenkes/track-access', [KemenkesController::class, 'trackAccess'])
        ->name('kemenkes.track')
        ->middleware('perm:header.portal_kemenkes');
    Route::get('/kemenkes/launch', [KemenkesController::class, 'launchAndTrack'])
        ->name('kemenkes.launch')
        ->middleware('perm:header.portal_kemenkes');

    // 2.3 Direktori Dokter (Dengan Isolasi Cabang Otomatis untuk ADMIN_CABANG)
    Route::get('/global-search', [DoctorController::class, 'globalSearch'])
        ->name('global-search')
        ->middleware('perm:menu.doctors');
    Route::post('/notifications/mark-read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])
        ->name('notifications.mark-read');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markOneRead'])
        ->whereNumber('id')
        ->name('notifications.mark-one-read');
    Route::get('/api/doctors', [DoctorController::class, 'paginatedList'])
        ->name('api.doctors.index')
        ->middleware(['perm:menu.doctors', 'branch.scope']);
    Route::get('/doctors', [DoctorController::class, 'index'])
        ->name('doctors.index')
        ->middleware(['perm:menu.doctors', 'branch.scope']);
    Route::post('/doctors', [DoctorController::class, 'store'])
        ->name('doctors.store')
        ->middleware('perm:btn.doctors.add|btn.manage.create');

    // 2.4 Portofolio Detail Dokter & Mutasi Data Live
    Route::get('/doctors/{id}/workspace', [DoctorController::class, 'workspaceSummary'])
        ->name('doctors.workspace')
        ->middleware(['perm:menu.doctors', 'branch.scope']);
    Route::get('/doctor-detail', [DoctorController::class, 'show'])
        ->name('doctors.show')
        ->middleware(['perm:menu.doctor_detail', 'branch.scope']);

    // 2.4b Portal Mandiri Dokter Sp.OG (Halaman B2C Terpisah)
    Route::get('/portal/skp', [DoctorPortalController::class, 'overview'])
        ->name('doctor.portal.overview')
        ->middleware('perm:menu.portal_skp');
    Route::get('/portal/sip', [DoctorPortalController::class, 'sip'])
        ->name('doctor.portal.sip')
        ->middleware('perm:menu.portal_sip|menu.portal_skp');
    Route::post('/portal/sip-applications', [DoctorPortalController::class, 'storeSipApplication'])
        ->name('doctor.portal.sip.store')
        ->middleware('perm:menu.portal_sip|menu.portal_skp');
    Route::get('/portal/documents', [DoctorPortalController::class, 'documents'])
        ->name('doctor.portal.documents')
        ->middleware('perm:menu.portal_documents');
    Route::get('/portal/deficits', [DoctorPortalController::class, 'deficits'])
        ->name('doctor.portal.deficits')
        ->middleware('perm:menu.portal_deficits');
    Route::get('/portal/consent', [DoctorPortalController::class, 'consent'])
        ->name('doctor.portal.consent')
        ->middleware('perm:menu.portal_consent');
    Route::post('/portal/consent/sign', [DoctorPortalController::class, 'signConsent'])
        ->name('doctor.portal.consent.sign')
        ->middleware('perm:btn.portal.consent_sign');
    Route::post('/portal/consent/credentials', [DoctorPortalController::class, 'saveKemenkesCredentials'])
        ->name('doctor.portal.consent.credentials')
        ->middleware('perm:btn.portal.consent_sign');
    Route::post('/portal/consent/revoke', [DoctorPortalController::class, 'revokeConsent'])
        ->name('doctor.portal.consent.revoke')
        ->middleware('perm:btn.portal.consent_sign');

    // 2.4c Layanan Konsultasi Terpandu & Live Chat Dokter <-> PIC (Tanpa AI)
    // Gunakan prefix /chat/* (bukan /api/*) agar tidak terpotong basePath /api/index.php di Vercel PHP runtime
    Route::get('/chat', [\App\Http\Controllers\PicChatController::class, 'index'])
        ->name('pic-chat.index')
        ->middleware('perm:menu.pic_chat|menu.portal_skp|menu.dashboard');
    Route::get('/chat/catalog', [\App\Http\Controllers\PicChatController::class, 'catalog'])
        ->name('pic-chat.catalog');
    Route::get('/chat/threads', [\App\Http\Controllers\PicChatController::class, 'threads'])
        ->name('pic-chat.threads');
    Route::post('/chat/threads', [\App\Http\Controllers\PicChatController::class, 'storeThread'])
        ->name('pic-chat.threads.store');
    Route::get('/chat/threads/{id}/messages', [\App\Http\Controllers\PicChatController::class, 'messages'])
        ->name('pic-chat.messages');
    Route::post('/chat/threads/{id}/messages', [\App\Http\Controllers\PicChatController::class, 'sendMessage'])
        ->name('pic-chat.messages.store');
    Route::get('/chat/threads/{id}/messages/{messageId}/attachment', [\App\Http\Controllers\PicChatController::class, 'streamAttachment'])
        ->name('pic-chat.attachment');
    Route::post('/chat/threads/{id}/status', [\App\Http\Controllers\PicChatController::class, 'updateStatus'])
        ->name('pic-chat.status');
    Route::post('/doctors/{id}/consent-invite', [DoctorPortalController::class, 'generateInvite'])
        ->name('doctors.consent-invite')
        ->middleware('perm:btn.doctors.consent_invite');
    Route::post('/doctors/{id}/consents/{consentId}/verify', [DoctorController::class, 'verifyConsent'])
        ->name('doctors.verify-consent')
        ->middleware('perm:btn.doctor_detail.verify_consent');
    Route::post('/doctors/{id}/verify-credits', [DoctorController::class, 'verifyCredits'])
        ->name('doctors.verify-credits')
        ->middleware('perm:btn.doctor_detail.verify_credits|btn.doctors.approve_pending');
    Route::post('/doctors/{id}/kemenkes-reconcile', [DoctorController::class, 'reconcileKemenkesSkp'])
        ->name('doctors.kemenkes-reconcile')
        ->middleware('perm:btn.doctor_detail.verify_credits|btn.doctors.approve_pending');
    Route::post('/doctors/{id}/documents', [DoctorController::class, 'uploadDocument'])
        ->name('doctors.upload-doc')
        ->middleware('perm:btn.doctor_detail.upload_doc|btn.portal.upload_doc');
    Route::get('/doctors/{id}/documents/{docId}/file', [DoctorController::class, 'streamDocumentFile'])
        ->name('doctors.document-file');
    Route::post('/doctors/{id}/documents/{docId}/status', [DoctorController::class, 'updateDocumentStatus'])
        ->name('doctors.update-doc-status')
        ->middleware('perm:btn.doctor_detail.doc_status|btn.portal.upload_doc');
    Route::put('/doctors/{id}/documents/{docId}', [DoctorController::class, 'updateDocument'])
        ->name('doctors.update-doc')
        ->middleware('perm:btn.doctor_detail.doc_status|btn.doctor_detail.upload_doc|btn.portal.upload_doc');
    Route::delete('/doctors/{id}/documents/{docId}', [DoctorController::class, 'deleteDocument'])
        ->name('doctors.delete-doc')
        ->middleware('perm:btn.doctor_detail.doc_status|btn.doctor_detail.upload_doc|btn.portal.upload_doc');
    Route::put('/doctors/{id}/entries/{entryId}', [DoctorController::class, 'updateSkpEntry'])
        ->name('doctors.update-entry')
        ->middleware('perm:btn.doctor_detail.doc_status|btn.doctor_detail.upload_doc');
    Route::delete('/doctors/{id}/entries/{entryId}', [DoctorController::class, 'deleteSkpEntry'])
        ->name('doctors.delete-entry')
        ->middleware('perm:btn.doctor_detail.doc_status|btn.doctor_detail.upload_doc');

    // 2.5 Ubah & Tentukan PIC Pengelola Dokter
    Route::post('/doctors/batch-assign-pic', [DoctorController::class, 'batchAssignPic'])
        ->name('doctors.batch-assign-pic')
        ->middleware('perm:btn.doctors.pic_assign|btn.performance.rebalance');
    Route::post('/doctors/{id}/assign-pic', [DoctorController::class, 'assignPic'])
        ->name('doctors.assign-pic')
        ->middleware('perm:btn.doctors.pic_assign|btn.performance.rebalance');

    // 2.6 Peta Provinsi, Dashboard Pengurusan SIP & Katalog Events
    Route::get('/sip', [SipController::class, 'index'])
        ->name('sip.index')
        ->middleware('perm:menu.sip');
    Route::get('/sip/{id}', [SipController::class, 'show'])
        ->name('sip.show')
        ->middleware('perm:menu.sip');
    Route::post('/sip/applications', [SipController::class, 'store'])
        ->name('sip.store')
        ->middleware('perm:btn.sip.create');
    Route::post('/sip/applications/{id}/stage', [SipController::class, 'advanceStage'])
        ->name('sip.advance-stage')
        ->middleware('perm:btn.sip.advance');
    Route::post('/doctors/{id}/sips', [DoctorController::class, 'upsertPracticeSip'])
        ->name('doctors.sips.store')
        ->middleware('perm:btn.sip.create|btn.doctor_detail.upload_doc');
    Route::delete('/doctors/{id}/sips/{sipId}', [DoctorController::class, 'deletePracticeSip'])
        ->name('doctors.sips.destroy')
        ->middleware('perm:btn.sip.create|btn.doctor_detail.upload_doc');

    Route::get('/provinces', [ProvinceController::class, 'index'])
        ->name('provinces')
        ->middleware('perm:menu.provinces|page.provinces');
    Route::get('/branches/{id}', [\App\Http\Controllers\DirectoryDetailController::class, 'showBranch'])
        ->name('branches.show')
        ->middleware('perm:menu.provinces|menu.doctors');
    Route::get('/institutions/{id}', [\App\Http\Controllers\DirectoryDetailController::class, 'showInstitution'])
        ->name('institutions.show')
        ->middleware('perm:menu.doctors|menu.manage');
    Route::get('/skp-entries/{id}', [\App\Http\Controllers\DirectoryDetailController::class, 'showSkpEntry'])
        ->name('skp-entries.show')
        ->middleware('perm:menu.doctor_detail|menu.doctors');

    Route::get('/events', [EventController::class, 'index'])
        ->name('events')
        ->middleware('perm:menu.events');
    Route::post('/events/{eventId}/register', [EventController::class, 'register'])
        ->name('events.register')
        ->middleware('perm:btn.events.register');

    // 2.7 Laporan Bulanan
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports')
        ->middleware('perm:menu.reports|page.reports');

    // 2.8 Monitoring SLA & Performa Admin
    Route::get('/admin-performance', [AdminPerformanceController::class, 'index'])
        ->name('admin-performance')
        ->middleware('perm:menu.admin_performance|page.admin_performance');

    // 2.9 Log Aktivitas & Jejak Audit
    Route::get('/activity', [ActivityController::class, 'index'])
        ->name('activity')
        ->middleware('perm:menu.activity');
    Route::post('/activity/cron-simulation', [ActivityController::class, 'simulateCron'])
        ->name('activity.cron-simulation')
        ->middleware('perm:btn.activity.cron_sim');

    // 2.10 Pengaturan Master Data
    Route::get('/manage', [ManageController::class, 'index'])
        ->name('manage')
        ->middleware('perm:menu.manage');
    Route::get('/manage/settings', [ManageController::class, 'getSettings'])
        ->name('manage.settings.get')
        ->middleware('perm:menu.manage');
    Route::post('/manage/settings', [ManageController::class, 'updateSettings'])
        ->name('manage.settings.update')
        ->middleware('perm:btn.manage.settings_save');
    Route::get('/api/settings/skp-regulation', [ManageController::class, 'handleRegulationSettingsApi'])
        ->name('api.settings.skp-regulation')
        ->middleware('perm:menu.manage');
    Route::get('/api/manage/{entity}', [ManageController::class, 'paginatedMaster'])
        ->name('api.manage.paginate')
        ->middleware('perm:menu.manage|menu.manage.doctor|menu.manage.institution|menu.manage.branch|menu.manage.event|menu.manage.category|menu.manage.user');
    Route::post('/api/settings/skp-regulation', [ManageController::class, 'handleRegulationSettingsApi'])
        ->name('api.settings.skp-regulation.post')
        ->middleware('perm:btn.manage.settings_save');
    Route::post('/manage/store', [ManageController::class, 'store'])
        ->name('manage.store')
        ->middleware('perm:btn.manage.create|btn.doctors.add|btn.manage.doctor.create|btn.manage.institution.create|btn.manage.branch.create|btn.manage.event.create|btn.manage.category.create|btn.manage.user.create');
    Route::post('/manage/import', [ManageController::class, 'import'])
        ->name('manage.import')
        ->middleware('perm:btn.manage.import|btn.manage.doctor.import|btn.manage.institution.import|btn.manage.event.import|btn.manage.category.import');
    Route::post('/manage/users/{id}/status', [ManageController::class, 'updateUserStatus'])
        ->name('manage.users.status')
        ->middleware('perm:btn.manage.edit|btn.manage.user.edit');
    Route::post('/manage/{type}/{id}/update', [ManageController::class, 'update'])
        ->name('manage.update')
        ->middleware('perm:btn.manage.edit|btn.manage.doctor.edit|btn.manage.institution.edit|btn.manage.branch.edit|btn.manage.event.edit|btn.manage.category.edit|btn.manage.user.edit');
    Route::delete('/manage/{type}/{id}', [ManageController::class, 'destroy'])
        ->name('manage.destroy')
        ->middleware('perm:btn.manage.delete|btn.manage.doctor.delete|btn.manage.institution.delete|btn.manage.branch.delete|btn.manage.event.delete|btn.manage.category.delete|btn.manage.user.delete');

    // 2.11 Manajemen RBAC & Visibilitas UI Dinamis (Ketat Super Admin + perm:menu.rbac)
    Route::get('/rbac', [RbacController::class, 'index'])
        ->name('rbac.index')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::post('/rbac/matrix', [RbacController::class, 'saveMatrix'])
        ->name('rbac.matrix.save')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::post('/rbac/preset', [RbacController::class, 'applyPreset'])
        ->name('rbac.preset')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::post('/rbac/roles', [RbacController::class, 'storeRole'])
        ->name('rbac.roles.store')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::post('/rbac/roles/{code}/update', [RbacController::class, 'updateRole'])
        ->name('rbac.roles.update')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::delete('/rbac/roles/{code}', [RbacController::class, 'destroyRole'])
        ->name('rbac.roles.destroy')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::post('/rbac/permissions', [RbacController::class, 'storePermission'])
        ->name('rbac.permissions.store')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::post('/rbac/permissions/{id}/update', [RbacController::class, 'updatePermission'])
        ->name('rbac.permissions.update')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::delete('/rbac/permissions/{id}', [RbacController::class, 'destroyPermission'])
        ->name('rbac.permissions.destroy')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
    Route::post('/rbac/reset', [RbacController::class, 'resetDefaults'])
        ->name('rbac.reset')
        ->middleware(['role:SUPER_ADMIN', 'perm:menu.rbac']);
});

// Two-way WhatsApp Bot Certificate Intake Webhook (authenticated via X-Webhook-Secret)
Route::post('/api/webhooks/whatsapp-intake', [\App\Http\Controllers\WhatsAppWebhookController::class, 'intake'])
    ->name('webhooks.whatsapp.intake')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
