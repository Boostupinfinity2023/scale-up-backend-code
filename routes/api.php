<?php

/***
 * Routes for API version 1
 * Grouped under /v1/ prefix
 * endpoints for user registration and login start after v1/ prefix
 * Developed by ScaleUp CRM
 * Designed and coded by Team ScaleUp CRM
 * Year: 2025
 * Starting version 1.0
 * license: MIT
 * ***/

use App\Http\Controllers\Lead\LeadController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Company\CompanyController;
use App\Http\Controllers\Company\AssignedCompanyController;
use App\Http\Middleware\JwtMiddleware;
use App\Http\Controllers\Media\MediaController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\DashboardController;

/****
 * 
 * User Registration Route starts here
 * 
 * ***/
Route::prefix('v1/')->group(function () {
    Route::post('/auth/register', 'App\Http\Controllers\Authentication\Registration'::class . '@registerUser');
    Route::post('/auth/login', 'App\Http\Controllers\Authentication\Login'::class . '@loginUser');
});
/****
 * User Registration Route ends here
 * User Login Route starts here
 * ***/

/**
 * Company Routes starts here
 **/

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {

        Route::post('/auth/validation', ['App\Http\Controllers\Authentication\validation'::class, 'Loginvalidation']);
        Route::get('/account/logout', ['App\Http\Controllers\Authentication\validation'::class, 'Logout']);
        Route::get('/dashboard/admin', [DashboardController::class, 'adminDashboard']);
        Route::get('/dashboard/filter-options', [DashboardController::class, 'filterOptions']);
        Route::get('/calling/dashboard', [\App\Http\Controllers\Calling\CallingDashboardController::class, 'dashboard']);
        Route::get('/calling/upcoming', [\App\Http\Controllers\Calling\CallingDashboardController::class, 'upcoming']);
        Route::get('/calling/telecallers', [\App\Http\Controllers\Calling\CallingDashboardController::class, 'telecallers']);
        /**
         *
         * Logout routes start
         * 
         **/
        // Route::delete('/auth/logout', 'App\Http\Controllers\Authentication\Logout'::class . '@logout');
        /**
         *
         * Logout routes End
         * warp jwt middleware inside
         * 
         **/
        Route::match(['get', 'post'], '/company', [CompanyController::class, 'companyList']);
        Route::get('/company/zone-options', [CompanyController::class, 'zoneOptions']);
        Route::post('/company/create', [CompanyController::class, 'createCompany']);
        Route::put('/company/update/{company_id}', [CompanyController::class, 'updateCompany']);
        Route::put('/company/status', [CompanyController::class, 'updateStatus']);
        Route::put('/company/status/{company_id}', [CompanyController::class, 'updateStatus']);
        Route::post('/company/export', [CompanyController::class, 'exportCompanyData']);
        Route::match(['post', 'get'], '/company/view/{company_id}', [CompanyController::class, 'index']);
        Route::get('/company/visits/{company_id}', [CompanyController::class, 'company_visits']);
        Route::get('/company/leads/{company_id}', [CompanyController::class, 'get_assigned_leads']);
        Route::get('/company/users/{company_id}', [CompanyController::class, 'get_assigned_users']);
        Route::get('/assigned-companies/{user_id?}', [AssignedCompanyController::class, 'assignedCompanyList']);
        Route::post('/assigned-companies/assign', [AssignedCompanyController::class, 'assignCompanies']);
        Route::delete('/assigned-companies/remove', [AssignedCompanyController::class, 'removeAssignedCompanies']);
        /**
         * Company Routes ends here 
         ***/


        /**
         *
         * Media File Upload Routes Start
         * 
         **/


        Route::post('/media/upload/tmp', [MediaController::class, 'uploadMedia']);

        /**
         *
         * Media File Upload Routes end
         * 
         **/

        Route::match(['post', 'get'], '/lead', [LeadController::class, 'index']);
        Route::post('/lead/create', [LeadController::class, 'create']);
        Route::put('/lead/update/{lead_id}', [LeadController::class, 'update']);
        Route::put('/lead/status/change/{lead_id}', [LeadController::class, 'status_change']);
        Route::get('/lead/view/{lead_id}', [LeadController::class, 'view']);
        Route::get('/lead/{lead_id}/history', [LeadController::class, 'getLeadHistory']);
        Route::post('/lead/{visit_id}/comments', [\App\Http\Controllers\Users\Lead::class, 'create_comment']);
        Route::get('/lead/replies', [\App\Http\Controllers\Users\Lead::class, 'getReplies']);


        /**
         *
         * Assigned New Shift start
         * 
         **/

        Route::post('/users/{userId}/visits', [\App\Http\Controllers\Users\UserController::class, 'shift_visit']);
        Route::match(['get', 'post'], '/users/visits', [\App\Http\Controllers\Users\UserController::class, 'visit_list']);
        Route::put('/users/visits/update/{visit_id}', [\App\Http\Controllers\Users\UserController::class, 'store_visit_activity']);

        Route::get('/users/zone-options', [\App\Http\Controllers\Users\UserController::class, 'zoneOptions']);
        Route::get('/users/{userId}', [\App\Http\Controllers\Users\UserController::class, 'user_information']);
        /**
         *
         * Visit status and data update
         * 
         **/

        Route::post('/visits/create', [\App\Http\Controllers\Users\Lead::class, 'create_visits']);
        Route::put('/visits/update/{id}', [\App\Http\Controllers\Users\Lead::class, 'update_shifting_schedule']);

        Route::post('/visits/{visit_id}/comments', [\App\Http\Controllers\Users\Lead::class, 'create_comment']);
        Route::get('/visit-comments/{visit_id}', [\App\Http\Controllers\Users\Lead::class, 'Visit_comments']);

        Route::post('/requirement/add', [\App\Http\Controllers\Requirement\Requirement::class, 'add_requirement']);
        Route::put('/requirement/status/{id}', [\App\Http\Controllers\Requirement\Requirement::class, 'update_requirement_status']);

        /***
         *
         * Assigned New Shift end
         * 
         ***/

        /**
         *
         * clock in & clockout routes setting start
         * 
         **/

        Route::post('/users/attendance', [\App\Http\Controllers\Users\User_Attendance::class, 'attendance_mark']);
        Route::get('/users/attendance/status', [\App\Http\Controllers\Users\User_Attendance::class, 'attendance_status']);
        Route::match(['get', 'post'], '/users/attendance/list', [\App\Http\Controllers\Users\User_Attendance::class, 'index']);
        Route::match(['get', 'post'], '/users/attendance/working_hours', [\App\Http\Controllers\Users\User_Attendance::class, 'working_hours']);

        /**
         *
         * clock in & clockout routes setting end 
         * 
         **/


        /***
         * 
         *  setting  api start 
         * 
         ***/
        Route::post('/setting/setrates/insert', [\App\Http\Controllers\Setting\SettingController::class, 'setRates']);
        Route::put('/setting/setrates/update', [\App\Http\Controllers\Setting\SettingController::class, 'updateSetKm']);
        Route::get('/setting/setrates', [\App\Http\Controllers\Setting\SettingController::class, 'getchargePerKm']);

        Route::post('/setting/role/create', [\App\Http\Controllers\Setting\SettingController::class, 'setRoles']);
        Route::match(['get', 'post'], '/setting/role', [\App\Http\Controllers\Setting\SettingController::class, 'getRoles']);
        Route::put('/setting/role/update/{role_id}', [\App\Http\Controllers\Setting\SettingController::class, 'updateRoles']);

        Route::match(['post', 'get'], '/setting/system-logs', [\App\Http\Controllers\Setting\SettingController::class, 'getuserLogs']);

        /***
         *
         *  setting api end
         * 
         ***/
        Route::post('/location-ping/send', [\App\Http\Controllers\Location\LocationController::class, 'locationPingStore']);

        /**
         *
         * Report Create api start
         * 
         **/

        Route::post('/settings/report/generate', [\App\Http\Controllers\Setting\SettingController::class, 'userReportGenerate']);
        Route::get('/settings/report/progress/{sessionId}', [\App\Http\Controllers\Setting\SettingController::class, 'getReportProgress']);

        Route::get('/latest-location/{user_id}', [LocationController::class, 'latestLocation']);
        Route::get('/day-end-travel-tracking/{user_id}', [LocationController::class, 'dayEndTravelTracking']);
    });

/****
 * Company Routes ends here
 ****/
