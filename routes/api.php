<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClinicalEncounterController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\DoctorScheduleController;
use App\Http\Controllers\DrugController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PracticeSettingsController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ServiceManagementController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {

        // Authentication
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // Patient management
        Route::get('/patients', [PatientController::class, 'index'])
            ->middleware('can:patients.view');

        Route::post('/patients', [PatientController::class, 'store'])
            ->middleware('can:patients.create');

        Route::get('/patients/{uuid}', [PatientController::class, 'show'])
            ->middleware('can:patients.view');

        Route::match(['put', 'patch'], '/patients/{uuid}', [PatientController::class, 'update'])
            ->middleware('can:patients.update');

        Route::delete('/patients/{uuid}', [PatientController::class, 'destroy'])
            ->middleware('can:patients.delete');

        // Audit logs
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('can:audit-logs.view');

        // Doctors
        Route::prefix('doctors')->group(function () {
            Route::get('/', [DoctorController::class, 'index'])->middleware('can:doctors.view');
            Route::post('/', [DoctorController::class, 'store'])->middleware('can:doctors.manage');
            Route::get('/{uuid}', [DoctorController::class, 'show'])->middleware('can:doctors.view');
            Route::match(['put', 'patch'], '/{uuid}', [DoctorController::class, 'update'])->middleware('can:doctors.manage');
            Route::patch('/{uuid}/status', [DoctorController::class, 'updateStatus'])->middleware('can:doctors.manage');
            Route::put('/{uuid}/specialties', [DoctorController::class, 'syncSpecialties'])->middleware('can:doctors.manage');
            Route::delete('/{uuid}', [DoctorController::class, 'destroy'])->middleware('can:doctors.manage');
        });

        // Doctor Schedule
        Route::prefix('doctors/{uuid}')->group(function () {
            Route::get('/working-hours', [DoctorScheduleController::class, 'workingHours'])
                ->middleware('can:doctors.view');
            Route::put('/working-hours', [DoctorScheduleController::class, 'replaceWorkingHours'])
                ->middleware('can:doctors.manage');
            Route::get('/schedule-exceptions', [DoctorScheduleController::class, 'exceptions'])
                ->middleware('can:doctors.view');
            Route::post('/schedule-exceptions', [DoctorScheduleController::class, 'storeException'])
                ->middleware('can:doctors.manage');
            Route::delete('/schedule-exceptions/{exception}', [DoctorScheduleController::class, 'destroyException'])
                ->middleware('can:doctors.manage');
            Route::get('/availability', [DoctorScheduleController::class, 'availability'])
                ->middleware('can:appointments.view');
        });

        // Specialist
        Route::prefix('specialties')->group(function () {
            Route::get('/', [DoctorController::class, 'specialties'])->middleware('can:specialties.view');
            Route::post('/', [DoctorController::class, 'storeSpecialty'])->middleware('can:specialties.manage');
            Route::get('/{specialty}', [DoctorController::class, 'showSpecialty'])->middleware('can:specialties.view');
            Route::match(['put', 'patch'], '/{specialty}', [DoctorController::class, 'updateSpecialty'])->middleware('can:specialties.manage');
            Route::patch('/{specialty}/status', [DoctorController::class, 'updateSpecialtyStatus'])->middleware('can:specialties.manage');
            Route::delete('/{specialty}', [DoctorController::class, 'destroySpecialty'])->middleware('can:specialties.manage');
        });

        // Room management
        Route::prefix('rooms')->group(function () {
            Route::get('/', [RoomController::class, 'index'])->middleware('can:rooms.view');
            Route::post('/', [RoomController::class, 'store'])->middleware('can:rooms.manage');
            Route::get('/availability', [RoomController::class, 'availability'])->middleware('can:rooms.view');
            Route::get('/utilization', [RoomController::class, 'utilization'])->middleware('can:rooms.view');
            Route::get('/{room}', [RoomController::class, 'show'])->middleware('can:rooms.view');
            Route::match(['put', 'patch'], '/{room}', [RoomController::class, 'update'])->middleware('can:rooms.manage');
            Route::delete('/{room}', [RoomController::class, 'destroy'])->middleware('can:rooms.manage');
        });

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('/dashboard', [ReportsController::class, 'dashboard'])->middleware('can:reports.view');
            Route::get('/appointments', [ReportsController::class, 'appointments'])->middleware('can:reports.view');
            Route::get('/financial', [ReportsController::class, 'financial'])->middleware('can:reports.financial.view');
            Route::get('/patients', [ReportsController::class, 'patients'])->middleware('can:reports.view');
            Route::get('/doctors', [ReportsController::class, 'doctors'])->middleware('can:reports.view');
        });

        // Profile
        Route::prefix('practice')->middleware('can:settings.manage')->group(function () {
            Route::get('/profile', [PracticeSettingsController::class, 'showProfile']);
            Route::put('/profile', [PracticeSettingsController::class, 'updateProfile']);
            Route::get('/settings', [PracticeSettingsController::class, 'showSettings']);
            Route::put('/settings', [PracticeSettingsController::class, 'updateSettings']);
        });

        // Clinical Encounter
        Route::prefix('clinical-encounters')->group(function () {

            Route::get('/', [ClinicalEncounterController::class, 'index'])
                ->middleware('can:clinical-encounters.view');

            Route::post('/', [ClinicalEncounterController::class, 'store'])
                ->middleware('can:clinical-encounters.create');

            Route::get('/{uuid}', [ClinicalEncounterController::class, 'show'])
                ->middleware('can:clinical-encounters.view');

            Route::put('/{uuid}/note', [ClinicalEncounterController::class, 'saveNote'])
                ->middleware('can:clinical-notes.manage');

            Route::post('/{uuid}/vital-signs', [ClinicalEncounterController::class, 'addVitalSign'])
                ->middleware('can:clinical-vitals.manage');

            Route::post('/{uuid}/diagnoses', [ClinicalEncounterController::class, 'addDiagnosis'])
                ->middleware('can:clinical-diagnoses.manage');

            Route::patch('/{uuid}/complete', [ClinicalEncounterController::class, 'complete'])
                ->middleware('can:clinical-encounters.complete');
        });

        // user and roles
        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index'])->middleware('can:users.view');
            Route::post('/', [UserController::class, 'store'])->middleware('can:users.manage');
            Route::get('/{uuid}', [UserController::class, 'show'])->middleware('can:users.view');
            Route::match(['put', 'patch'], '/{uuid}', [UserController::class, 'update'])->middleware('can:users.manage');
            Route::patch('/{uuid}/status', [UserController::class, 'updateStatus'])->middleware('can:users.manage');
            Route::put('/{uuid}/roles', [UserController::class, 'assignRoles'])->middleware('can:users.assign-roles');
            Route::delete('/{uuid}', [UserController::class, 'destroy'])->middleware('can:users.manage');
        });

        Route::prefix('roles')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->middleware('can:roles.view');
            Route::get('/permissions', [RoleController::class, 'permissions'])->middleware('can:roles.view');
            Route::get('/{id}', [RoleController::class, 'show'])->middleware('can:roles.view');
            Route::put('/{id}/permissions', [RoleController::class, 'updatePermissions'])->middleware('can:roles.manage');
        });

        // Invoice
        Route::prefix('invoices')->group(function () {

            Route::get('/', [InvoiceController::class, 'index'])
                ->middleware('can:invoices.view');

            Route::post('/', [InvoiceController::class, 'store'])
                ->middleware('can:invoices.create');

            Route::get('/{uuid}', [InvoiceController::class, 'show'])
                ->middleware('can:invoices.view');

            Route::patch('/{uuid}/issue', [InvoiceController::class, 'issue'])
                ->middleware('can:invoices.issue');

            Route::post('/{uuid}/payments', [InvoiceController::class, 'addPayment'])
                ->middleware('can:payments.create');

            Route::patch('/{uuid}/cancel', [InvoiceController::class, 'cancel'])
                ->middleware('can:invoices.cancel');
        });

        // Prescriptions
        Route::prefix('prescriptions')->group(function () {

            Route::get('/', [PrescriptionController::class, 'index'])
                ->middleware('can:prescriptions.view');

            Route::post('/', [PrescriptionController::class, 'store'])
                ->middleware('can:prescriptions.create');

            Route::get('/{uuid}', [PrescriptionController::class, 'show'])
                ->middleware('can:prescriptions.view');

            Route::patch('/{uuid}/issue', [PrescriptionController::class, 'issue'])
                ->middleware('can:prescriptions.issue');

            Route::patch('/{uuid}/cancel', [PrescriptionController::class, 'cancel'])
                ->middleware('can:prescriptions.cancel');
        });

        // Drug
        Route::prefix('drugs')->group(function () {

            Route::get('/', [DrugController::class, 'index'])
                ->middleware('can:drugs.view');
            Route::post('/', [DrugController::class, 'store'])
                ->middleware('can:drugs.create');
            Route::get('/', [DrugController::class, 'index'])
                ->middleware('can:drugs.view');
            Route::post('/', [DrugController::class, 'store'])
                ->middleware('can:drugs.create');
            Route::get('/{uuid}', [DrugController::class, 'show'])
                ->middleware('can:drugs.view');
            Route::match(['put', 'patch'], '/{uuid}', [DrugController::class, 'update'])
                ->middleware('can:drugs.manage');
            Route::patch('/{uuid}/status', [DrugController::class, 'updateStatus'])
                ->middleware('can:drugs.manage');
            Route::delete('/{uuid}', [DrugController::class, 'destroy'])
                ->middleware('can:drugs.manage');
        });

        // Service Management
        Route::prefix('service-management')->group(function () {

            Route::get('/categories', [ServiceManagementController::class, 'categories'])
                ->middleware('can:services.view');

            Route::post('/categories', [ServiceManagementController::class, 'storeCategory'])
                ->middleware('can:services.manage');

            Route::get('/services', [ServiceManagementController::class, 'services'])
                ->middleware('can:services.view');

            Route::put('/services/{serviceId}/pricing', [
                ServiceManagementController::class,
                'updateBasePricing',
            ])->middleware('can:services.manage-pricing');

            Route::post('/services/{serviceId}/doctors/{doctorId}', [
                ServiceManagementController::class,
                'assignDoctor',
            ])->middleware('can:services.manage');

            Route::post('/services', [
                ServiceManagementController::class,
                'storeService',
            ])->middleware('can:services.manage');

            Route::put('/services/{serviceId}/doctors/{doctorId}/pricing', [
                ServiceManagementController::class,
                'updateDoctorPricing',
            ])->middleware('can:services.manage-pricing');

            Route::get('/services/{serviceId}/price-history', [
                ServiceManagementController::class,
                'priceHistory',
            ])->middleware('can:services.view-pricing-history');
        });

        // Appointment management
        Route::get('/appointments', [AppointmentController::class, 'index'])
            ->middleware('can:appointments.view');

        Route::post('/appointments', [AppointmentController::class, 'store'])
            ->middleware('can:appointments.create');

        Route::get('/appointments/{uuid}', [AppointmentController::class, 'show'])
            ->middleware('can:appointments.view');

        Route::match(
            ['put', 'patch'],
            '/appointments/{uuid}',
            [AppointmentController::class, 'update']
        )->middleware('can:appointments.update');

        Route::patch(
            '/appointments/{uuid}/status',
            [AppointmentController::class, 'changeStatus']
        )->middleware('can:appointments.manage-status');
    });
});
