<?php

use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\V1\Auth\CurrentUserController;
use App\Http\Controllers\Api\V1\Auth\FirstLoginController;
use App\Http\Controllers\Api\V1\Auth\PasswordController;
use App\Http\Controllers\Api\V1\Auth\RegisteredUserController;
use App\Http\Controllers\Api\V1\Auth\SignInMethodsController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\EmployeeContractController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HolidayController;
use App\Http\Controllers\Api\V1\LeaveAllocationController;
use App\Http\Controllers\Api\V1\LeaveRequestController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\NoticeController;
use App\Http\Controllers\Api\V1\QuizController;
use App\Http\Controllers\Api\V1\QuizResultController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', [HealthController::class, 'show']);

    Route::get('notices/public', [NoticeController::class, 'publicIndex']);

    Route::get('events', [EventController::class, 'index']);

    Route::prefix('auth')->group(function () {
        Route::post('register', [RegisteredUserController::class, 'store']);
        Route::post('login', [AuthenticatedSessionController::class, 'store']);
        Route::get('sign-in-methods', [SignInMethodsController::class, 'show']);
        Route::post('forgot-password', [PasswordController::class, 'forgot']);
        Route::post('reset-password', [PasswordController::class, 'reset']);
        Route::post('first-login/start', [FirstLoginController::class, 'start']);
        Route::post('first-login/verify', [FirstLoginController::class, 'verify']);
        Route::post('first-login/set-password', [FirstLoginController::class, 'setPassword']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthenticatedSessionController::class, 'destroy']);
        Route::get('auth/user', [CurrentUserController::class, 'show']);
        Route::post('auth/change-password', [PasswordController::class, 'change']);

        Route::get('employees/hr-staff', [EmployeeController::class, 'hrStaff']);
        Route::get('employees/hod-staff', [EmployeeController::class, 'hodStaff']);
        Route::get('employees/by-email/{email}', [EmployeeController::class, 'byEmail']);
        Route::get('employees/by-code/{employeeId}', [EmployeeController::class, 'byCode']);

        Route::get('notices/for-me', [NoticeController::class, 'forMe']);
        Route::get('notices/{id}', [NoticeController::class, 'show']);

        Route::post('events', [EventController::class, 'store']);
        Route::patch('events/{id}', [EventController::class, 'update']);
        Route::delete('events/{id}', [EventController::class, 'destroy']);

        Route::get('documents', [DocumentController::class, 'index']);

        Route::get('leave-requests/mine', [LeaveRequestController::class, 'mine']);
        Route::get('leave-requests', [LeaveRequestController::class, 'index']);
        Route::post('leave-requests', [LeaveRequestController::class, 'store']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);

        Route::middleware('hod')->group(function () {
            Route::get('employees/team', [EmployeeController::class, 'hodTeam']);
            Route::get('leave-requests/hod-inbox', [LeaveRequestController::class, 'hodInbox']);
            Route::post('leave-requests/{id}/hod/approve', [LeaveRequestController::class, 'hodApprove']);
            Route::post('leave-requests/{id}/hod/reject', [LeaveRequestController::class, 'hodReject']);
        });

        Route::middleware('hr')->group(function () {
            Route::get('leave-requests/hr-inbox', [LeaveRequestController::class, 'hrInbox']);
            Route::post('leave-requests/{id}/hr/approve', [LeaveRequestController::class, 'hrApprove']);
            Route::post('leave-requests/{id}/hr/reject', [LeaveRequestController::class, 'hrReject']);
        });

        Route::middleware('wages')->group(function () {
            Route::get('employees/payroll', [EmployeeController::class, 'wagesPayrollIndex']);
            Route::get('leave-requests/wages', [LeaveRequestController::class, 'wagesIndex']);
        });

        Route::get('employees/{id}/contracts', [EmployeeContractController::class, 'index']);
        Route::get('employee-contracts/{id}', [EmployeeContractController::class, 'show']);
        Route::get('contracts/{id}', [EmployeeContractController::class, 'show']);
        Route::get('employees/{id}', [EmployeeController::class, 'show']);
        Route::get('leave-requests/{id}', [LeaveRequestController::class, 'show']);
        Route::patch('leave-requests/{id}', [LeaveRequestController::class, 'update']);

        Route::get('quizzes', [QuizController::class, 'index']);
        Route::get('quizzes/{id}', [QuizController::class, 'show']);

        Route::get('quiz-results/mine', [QuizResultController::class, 'mine']);
        Route::post('quiz-results', [QuizResultController::class, 'store']);

        Route::get('chats/{chatId}/messages', [ChatController::class, 'messages']);
        Route::post('chats/{chatId}/messages', [ChatController::class, 'send']);
        Route::patch('messages/{id}', [ChatController::class, 'updateMessage']);

        Route::middleware('hr')->group(function () {
            Route::get('employees', [EmployeeController::class, 'index']);
            Route::post('employees', [EmployeeController::class, 'store']);
            Route::patch('employees/{id}', [EmployeeController::class, 'update']);
            Route::post('employees/contract', [EmployeeController::class, 'storeContract']);
            Route::post('employees/{id}/contracts', [EmployeeContractController::class, 'store']);
            Route::delete('employees/{id}', [EmployeeController::class, 'destroy']);

            Route::get('notices', [NoticeController::class, 'index']);
            Route::post('notices', [NoticeController::class, 'store']);
            Route::patch('notices/{id}', [NoticeController::class, 'update']);
            Route::delete('notices/{id}', [NoticeController::class, 'destroy']);

            Route::get('holidays', [HolidayController::class, 'index']);
            Route::post('holidays', [HolidayController::class, 'store']);
            Route::patch('holidays/{id}', [HolidayController::class, 'update']);
            Route::delete('holidays/{id}', [HolidayController::class, 'destroy']);

            Route::post('documents', [DocumentController::class, 'store']);
            Route::delete('documents/{id}', [DocumentController::class, 'destroy']);

            Route::get('leave-allocations', [LeaveAllocationController::class, 'index']);
            Route::post('leave-allocations/bulk', [LeaveAllocationController::class, 'bulk']);
            Route::post('leave-allocations/individual', [LeaveAllocationController::class, 'individual']);

            Route::get('chats/inbox', [ChatController::class, 'inbox']);

            Route::post('quizzes', [QuizController::class, 'store']);
            Route::patch('quizzes/{id}', [QuizController::class, 'update']);
            Route::delete('quizzes/{id}', [QuizController::class, 'destroy']);

            Route::get('quiz-results', [QuizResultController::class, 'index']);

            Route::get('analytics/summary', [AnalyticsController::class, 'summary']);
            Route::get('analytics/leave-by-employee', [AnalyticsController::class, 'leaveByEmployee']);
        });
    });
});
