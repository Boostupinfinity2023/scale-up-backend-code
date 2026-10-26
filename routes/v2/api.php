<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\JwtMiddleware;
use App\Http\Controllers\v2\Authentication\Registration;
use App\Http\Controllers\v2\Authentication\Login;
use App\Http\Controllers\v2\Authentication\validation;
use App\Http\Controllers\v2\Lead\LeadController;
use App\Http\Controllers\v2\Users\UserController;
use App\Http\Controllers\v2\Users\Lead;
use App\Http\Controllers\v2\Users\User_Attendance;
use App\Http\Controllers\v2\Expense\ExpenseController;
use App\Http\Controllers\v2\Authentication\ForgotPasswordController;
use App\Http\Controllers\v2\Requirement\Requirement;
use App\Http\Controllers\v2\Media\MediaController;
use App\Http\Controllers\v2\Company\CompanyController;
use App\Http\Controllers\v2\Authentication\ChangePasswordController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\Activity\ActivityListController;
use App\Http\Controllers\HRM\LeaveController;
use App\Http\Controllers\Dealer\OrderController;
use App\Http\Controllers\Workplan\WorkplanController;
use App\Http\Controllers\Workplan\WorkplanChangeRequestController;
use App\Http\Controllers\Visit\ListController;
use App\Http\Controllers\v2\Users\DisableAutoCheckoutController;
use App\Http\Controllers\Notifications\NotificationFeedController;

Route::prefix('v2')->group(function () {
    Route::post('auth/register', [Registration::class, 'registerUser']);
    Route::post('auth/login', [Login::class, 'loginUser']);

    // Forgot / Reset Password
    Route::post('auth/forgot-password', [ForgotPasswordController::class, 'forgotPassword']);
    Route::post('auth/verify-reset-otp', [ForgotPasswordController::class, 'verifyResetOtp']);
    Route::post('auth/set-new-password', [ForgotPasswordController::class, 'setNewPassword']);
    Route::post('auth/resend-otp', [ForgotPasswordController::class, 'resendOTP']);
});


Route::prefix('v2')->middleware(JwtMiddleware::class)->group(function () {

    Route::get('/auth/logout', [validation::class, 'Logout']);
    Route::post('/auth/change-password', [ChangePasswordController::class, 'changePassword']);



    Route::post('/media/upload/tmp', [MediaController::class, 'uploadMedia']);

    Route::get('/calling/dashboard', [\App\Http\Controllers\Calling\CallingDashboardController::class, 'dashboard']);
    Route::get('/calling/upcoming', [\App\Http\Controllers\Calling\CallingDashboardController::class, 'upcoming']);
    Route::get('/calling/telecallers', [\App\Http\Controllers\Calling\CallingDashboardController::class, 'telecallers']);

    Route::post('/lead', [LeadController::class, 'index']);
    Route::post('/lead/create', [LeadController::class, 'create']);
    Route::put('/lead/update/{lead_id}', [LeadController::class, 'update']);
    Route::put('/lead/update-status/{lead_id}', [LeadController::class, 'updateStatus']);
    Route::get('/lead/view/{lead_id}', [LeadController::class, 'appView']);
    Route::get('/lead/{lead_id}/history', [LeadController::class, 'getLeadHistory']);
    Route::get('/lead/{lead_id}/history-all', [LeadController::class, 'getLeadAppHistory']);
    Route::post('/lead/{visit_id}/comments', [\App\Http\Controllers\Users\Lead::class, 'create_comment']);

    Route::get('/profile', [UserController::class, 'profile']);
    Route::post('/profile', [UserController::class, 'updateProfile']);
    Route::post('/profile/image', [UserController::class, 'updateProfileImage']);

    Route::get('/company/{type}', [UserController::class, 'conpany_list']);

    Route::get('/users/{userId}', [UserController::class, 'user_information']);
    Route::post('/users', [UserController::class, 'index']);
    Route::post('/users/create', [UserController::class, 'create']);
    Route::put('/users/update/{id}', [UserController::class, 'update']);
    Route::delete('/users/delete/{id}', [UserController::class, 'delete']);

    Route::post('/users/{userId}/visits', [UserController::class, 'shift_visit']);
    Route::post('/visits', [UserController::class, 'visits']);
    Route::put('/users/visits/update/{visit_id}', [UserController::class, 'store_visit_activity']);
    Route::get('/visits/{visit_id}', [UserController::class, 'visit_information']);
    Route::get('/visits/info/{visit_id}', [ListController::class, 'visitCommentinfo']);

    Route::get('/lead/stats', [Lead::class, 'lead_stats']);
    Route::get('/visit/stats', [UserController::class, 'visit_stats']);
    Route::post('/attendance/stats', [UserController::class, 'attendance_stats']);

    Route::post('/visits/create', [Lead::class, 'create_visits']);
    Route::get('/visits/contact/{type}', [Lead::class, 'contact_type']);
    Route::get('/visitstatus', [Lead::class, 'visitstatus']);

    Route::put('/visits/update/{id}', [\App\Http\Controllers\Users\Lead::class, 'update_shifting_schedule_app']);

    Route::post('/requirement/add', [Requirement::class, 'add_requirement']);


    Route::post('/users/attendance', [User_Attendance::class, 'attendance_mark']);
    Route::get('/users/attendance/status', [User_Attendance::class, 'attendance_status']);
    Route::match(['get', 'post'], '/users/attendance/list', [User_Attendance::class, 'AppAttendanceindex']);
    Route::match(['get', 'post'], '/users/attendance/working_hours', [User_Attendance::class, 'working_hours']);
    Route::get('/users/attendance/disable-auto-checkout', [DisableAutoCheckoutController::class, 'current']);
    Route::post('/users/attendance/disable-auto-checkout', [DisableAutoCheckoutController::class, 'store']);


    Route::post('/expense', [ExpenseController::class, 'index']);
    Route::match(['get', 'post'], '/expense/list-main', [ExpenseController::class, 'list_main']);
    Route::match(['get', 'post'], '/expense/list_main', [ExpenseController::class, 'list_main']);
    Route::post('/expense/add', [ExpenseController::class, 'create']);
    Route::put('/expense/update/{id}', [ExpenseController::class, 'update']);
    Route::get('/expense/stats', [ExpenseController::class, 'stats']);
    Route::get('/expense/details/{id}', [ExpenseController::class, 'details']);

    Route::get('/contact/{type}', [CompanyController::class, 'ListByType']);

    Route::post('/update-location', [LocationController::class, 'updateLocation']);
    Route::get('/all-latest-locations', [LocationController::class, 'allLatestLocations']);
    Route::get('/day-end-travel-tracking/{user_id}', [LocationController::class, 'dayEndTravelTracking']);


    Route::post('/activities/create', [ActivityController::class, 'store']);
    Route::post('/activities', [ActivityListController::class, 'indexApp']);
    Route::get('/activities/{id}', [ActivityListController::class, 'show']);
    Route::match(['delete', 'post'], '/activities/delete/{id}', [ActivityController::class, 'delete']);

    Route::post('/leave/create', [LeaveController::class, 'create']);
    Route::match(['GET', 'POST'], '/leave/list', [LeaveController::class, 'Applist']);


    Route::post('/order/create', [OrderController::class, 'create']);
    Route::match(['GET', 'POST'], '/order/list', [OrderController::class, 'listapp']);

    Route::match(['GET', 'POST'], '/workplan/user', [WorkplanController::class, 'getUserWorkPlans']);
    Route::post('/workplan/change-request/{workPlanId}', [WorkplanChangeRequestController::class, 'storeAPP']);

    Route::post('/requirement/create', [\App\Http\Controllers\Requirement\Requirement::class, 'Create']);
    Route::put('/requirement/status/{id}', [\App\Http\Controllers\Requirement\Requirement::class, 'update_requirement_status']);


    Route::get('/notifications/feed', [NotificationFeedController::class, 'index']);

    Route::post('/company/create', [CompanyController::class, 'createAppCompany']);
    Route::get('/setting/setrates', [\App\Http\Controllers\Setting\SettingController::class, 'getchargePerKm']);

});
