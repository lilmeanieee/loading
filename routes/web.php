<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\MessagesController;
use App\Http\Controllers\AuthorityWithdrawController;
use App\Http\Controllers\AuthorityRequestsController;
use App\Http\Controllers\FuelTankLoadingPlannerController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OtpVerifyController;
use App\Http\Controllers\ReauthController;
use App\Http\Controllers\AuthorityDocController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\UserPresenceController;
use App\Http\Controllers\LiveStatusController;
use App\Http\Controllers\AuthorityFileController;
use App\Http\Controllers\LoadingTicketController;
use App\Http\Controllers\ScadaController;
use App\Http\Controllers\ScadaDataController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SwitchRoleController;
use App\Http\Controllers\TmrController;
use App\Http\Controllers\TmrResetController;

/*
 | PA FUEL 118 routes (migrated from the standalone .php files).
 | URLs keep the original *.php names so every link, form action and fetch() in the interface stays exactly the same.
 |
 | - The app has its own CSRF token ("csrf" field checked by app_csrf_ok()), so Laravel's request-forgery middleware is skipped here.
 | - ->block() serialises requests of one session, the way PHP's native session lock did (needs CACHE_STORE=file or another lock-capable store).
 */
$noForgery = class_exists(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
    ? \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class
    : \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class;

Route::withoutMiddleware([$noForgery])->group(function () {
    Route::redirect('/', '/dashboard.php');

    Route::match(['GET', 'POST'], '/dashboard.php', [DashboardController::class, 'index'])->name('dashboard')->block(10, 10);
    Route::match(['GET', 'POST'], '/history.php', [HistoryController::class, 'index'])->name('history')->block(10, 10);
    Route::match(['GET', 'POST'], '/users.php', [UsersController::class, 'index'])->name('users')->block(10, 10);
    Route::match(['GET', 'POST'], '/audit_log.php', [AuditLogController::class, 'index'])->name('audit.log')->block(10, 10);
    Route::match(['GET', 'POST'], '/account.php', [AccountController::class, 'index'])->name('account')->block(10, 10);
    Route::match(['GET', 'POST'], '/messages.php', [MessagesController::class, 'index'])->name('messages')->block(10, 10);
    Route::match(['GET', 'POST'], '/authority_withdraw.php', [AuthorityWithdrawController::class, 'index'])->name('authority.withdraw')->block(10, 10);
    Route::match(['GET', 'POST'], '/authority_requests.php', [AuthorityRequestsController::class, 'index'])->name('authority.requests')->block(10, 10);
    Route::match(['GET', 'POST'], '/fuel_tank_loading_planner.php', [FuelTankLoadingPlannerController::class, 'index'])->name('fuel.tank.loading.planner')->block(10, 10);
    Route::match(['GET', 'POST'], '/login.php', [LoginController::class, 'index'])->name('login')->block(10, 10);
    Route::match(['GET', 'POST'], '/otp_verify.php', [OtpVerifyController::class, 'index'])->name('otp.verify')->block(10, 10);
    Route::match(['GET', 'POST'], '/reauth.php', [ReauthController::class, 'index'])->name('reauth')->block(10, 10);
    Route::match(['GET', 'POST'], '/authority_doc.php', [AuthorityDocController::class, 'index'])->name('authority.doc')->block(10, 10);
    Route::match(['GET', 'POST'], '/logout.php', [LogoutController::class, 'index'])->name('logout')->block(10, 10);
    Route::match(['GET', 'POST'], '/user_presence.php', [UserPresenceController::class, 'index'])->name('user.presence')->block(10, 10);
    Route::match(['GET', 'POST'], '/live_status.php', [LiveStatusController::class, 'index'])->name('live.status')->block(10, 10);
    Route::match(['GET', 'POST'], '/authority_file.php', [AuthorityFileController::class, 'index'])->name('authority.file')->block(10, 10);
    Route::match(['GET', 'POST'], '/loading_ticket.php', [LoadingTicketController::class, 'index'])->name('loading.ticket')->block(10, 10);
    Route::match(['GET', 'POST'], '/scada.php', [ScadaController::class, 'index'])->name('scada')->block(10, 10);
    Route::match(['GET', 'POST'], '/register', [RegisterController::class, 'index'])->name('register')->block(10, 10);
    Route::match(['GET', 'POST'], '/tmr.php', [TmrController::class, 'index'])->name('tmr')->block(10, 10);
    Route::post('/tmr_api.php', [TmrController::class, 'api'])->name('tmr.api')->block(10, 10);
    Route::post('/tmr_import.php', [TmrController::class, 'import'])->name('tmr.import')->block(10, 10);
    Route::get('/tmr_file.php', [TmrController::class, 'file'])->name('tmr.file');
    Route::get('/tmr_template.php', [TmrController::class, 'template'])->name('tmr.template');
    Route::match(['get', 'post'], '/tmr_reset.php', [TmrResetController::class, 'show'])->name('tmr.reset');
    Route::post('/switch_role.php', [SwitchRoleController::class, 'index'])->name('switch.role')->block(10, 10);
    Route::get('/scada_data.php', [ScadaDataController::class, 'index'])->name('scada.data')->block(10, 10);
});