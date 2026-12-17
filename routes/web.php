<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

// Public Portal
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Authentication
Route::get('/auth', [AuthController::class, 'show'])->name('auth.show');
Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

// Teacher Hub (RBAC: teacher)
Route::prefix('teacher')->middleware('role:teacher')->name('teacher.')->group(function () {
    Route::get('/', [TeacherController::class, 'index'])->name('dashboard');
    Route::post('/classes', [TeacherController::class, 'createClass'])->name('classes.create');
    Route::post('/classes/{classId}/toggle-lock', [TeacherController::class, 'toggleClassLock'])->name('classes.toggle-lock');
    Route::post('/classes/{classId}/reset-code', [TeacherController::class, 'resetClassCode'])->name('classes.reset-code');
    Route::post('/assignments', [TeacherController::class, 'createAssignment'])->name('assignments.create');
    Route::post('/grades', [TeacherController::class, 'saveGrade'])->name('grades.save');
    Route::post('/non-academic', [TeacherController::class, 'saveNonAcademic'])->name('non-academic.save');
    Route::post('/import-csv', [TeacherController::class, 'importCsv'])->name('import.csv');
    Route::get('/import-template', [TeacherController::class, 'downloadCsvTemplate'])->name('import.template');
    Route::post('/reports', [TeacherController::class, 'createReport'])->name('reports.create');
    Route::post('/reports/{reportId}/action', [TeacherController::class, 'handleReportAction'])->name('reports.action');
    Route::post('/reports/check-escalation', [TeacherController::class, 'checkEscalation'])->name('reports.check-escalation');
});

// Student Hub (RBAC: student)
Route::prefix('student')->middleware('role:student')->name('student.')->group(function () {
    Route::get('/', [StudentController::class, 'index'])->name('dashboard');
    Route::post('/classes/join', [StudentController::class, 'joinClass'])->name('classes.join');
    Route::post('/attendance', [StudentController::class, 'checkInAttendance'])->name('attendance.checkin');
    Route::post('/assignments/{assignmentId}/progress', [StudentController::class, 'updateAssignmentProgress'])->name('assignments.progress');
    Route::post('/scheduler/activity', [StudentController::class, 'addActivity'])->name('scheduler.activity');
    Route::post('/scheduler/{itemId}/toggle', [StudentController::class, 'toggleScheduleItem'])->name('scheduler.toggle');
    Route::post('/reflection', [StudentController::class, 'storeReflection'])->name('reflection.store');
});

// Parent Hub (RBAC: parent)
Route::prefix('parent')->middleware('role:parent')->name('parent.')->group(function () {
    Route::get('/', [ParentController::class, 'index'])->name('dashboard');
    Route::post('/link-child', [ParentController::class, 'linkChild'])->name('link-child');
    Route::post('/reports/{reportId}/acknowledge', [ParentController::class, 'acknowledgeReport'])->name('reports.acknowledge');
    Route::post('/nudges/{nudgeKey}/toggle', [ParentController::class, 'toggleNudge'])->name('nudges.toggle');
});
