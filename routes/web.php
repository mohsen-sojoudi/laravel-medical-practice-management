<?php

require __DIR__.'/reports.php';

use App\Http\Controllers\BrandingSettingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportsWebController;
use App\Http\Controllers\Web\ClinicalEncounterWebController;
use App\Http\Controllers\Web\InvoiceWebController;
use App\Http\Controllers\Web\ManagementWebController;
use App\Http\Controllers\Web\PatientWebController;
use App\Http\Controllers\Web\PrescriptionWebController;
use App\Http\Controllers\WebAppointmentController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Language
|--------------------------------------------------------------------------
*/

Route::post('/language', function (Request $request) {
    $validated = $request->validate([
        'locale' => ['required', 'in:fa,en'],
    ]);

    $request->session()->put('locale', $validated['locale']);

    return redirect()->back();
})->name('language.switch');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [WebAuthController::class, 'create'])
        ->name('login');

    Route::post('/login', [WebAuthController::class, 'store'])
        ->name('login.store');
});

Route::post('/logout', [WebAuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard-preview', function () {
    return redirect()->route('dashboard');
})
    ->middleware('auth')
    ->name('dashboard.preview');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'can:reports.view'])
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Appointments
|--------------------------------------------------------------------------
*/

// Appointment list
Route::get('/appointments', [WebAppointmentController::class, 'index'])
    ->middleware(['auth', 'can:appointments.view'])
    ->name('appointments.index');

// Create appointment form
Route::get('/appointments/create', [WebAppointmentController::class, 'create'])
    ->middleware(['auth', 'can:appointments.create'])
    ->name('appointments.create');

// Store appointment
Route::post('/appointments', [WebAppointmentController::class, 'store'])
    ->middleware(['auth', 'can:appointments.create'])
    ->name('appointments.store');

// Edit appointment form
Route::get('/appointments/{uuid}/edit', [WebAppointmentController::class, 'edit'])
    ->whereUuid('uuid')
    ->middleware(['auth', 'can:appointments.update'])
    ->name('appointments.edit');

// Update appointment
Route::put('/appointments/{uuid}', [WebAppointmentController::class, 'update'])
    ->whereUuid('uuid')
    ->middleware(['auth', 'can:appointments.update'])
    ->name('appointments.update');

// Change appointment status
Route::patch('/appointments/{uuid}/status', [WebAppointmentController::class, 'status'])
    ->whereUuid('uuid')
    ->middleware(['auth', 'can:appointments.manage-status'])
    ->name('appointments.status');

// Appointment details
Route::get('/appointments/{uuid}', [WebAppointmentController::class, 'show'])
    ->whereUuid('uuid')
    ->middleware(['auth', 'can:appointments.view'])
    ->name('appointments.show');

/*
|--------------------------------------------------------------------------
| Practice Branding Settings
|--------------------------------------------------------------------------
*/

// Branding settings form
Route::get('/settings/branding', [BrandingSettingsController::class, 'edit'])
    ->middleware(['auth', 'can:settings.manage'])
    ->name('settings.branding.edit');

// Save branding settings
Route::put('/settings/branding', [BrandingSettingsController::class, 'update'])
    ->middleware(['auth', 'can:settings.manage'])
    ->name('settings.branding.update');
/*
|--------------------------------------------------------------------------
| Patient records
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/patients', [PatientWebController::class, 'index'])->middleware('can:patients.view')->name('patients.index');
    Route::get('/patients/create', [PatientWebController::class, 'create'])->middleware('can:patients.create')->name('patients.create');
    Route::post('/patients', [PatientWebController::class, 'store'])->middleware('can:patients.create')->name('patients.store');
    Route::get('/patients/{uuid}/edit', [PatientWebController::class, 'edit'])->whereUuid('uuid')->middleware('can:patients.update')->name('patients.edit');
    Route::put('/patients/{uuid}', [PatientWebController::class, 'update'])->whereUuid('uuid')->middleware('can:patients.update')->name('patients.update');
    Route::patch('/patients/{uuid}/status', [PatientWebController::class, 'status'])->whereUuid('uuid')->middleware('can:patients.update')->name('patients.status');
    Route::post('/patients/{uuid}/contacts', [PatientWebController::class, 'addContact'])->whereUuid('uuid')->middleware('can:patients.update')->name('patients.contacts.store');
    Route::delete('/patients/{uuid}/contacts/{contact}', [PatientWebController::class, 'deleteContact'])->whereUuid('uuid')->middleware('can:patients.update')->name('patients.contacts.destroy');
    Route::post('/patients/{uuid}/emergency-contacts', [PatientWebController::class, 'addEmergencyContact'])->whereUuid('uuid')->middleware('can:patients.update')->name('patients.emergency-contacts.store');
    Route::delete('/patients/{uuid}/emergency-contacts/{contact}', [PatientWebController::class, 'deleteEmergencyContact'])->whereUuid('uuid')->middleware('can:patients.update')->name('patients.emergency-contacts.destroy');
    Route::get('/patients/{uuid}', [PatientWebController::class, 'show'])->whereUuid('uuid')->middleware('can:patients.view')->name('patients.show');

    Route::get('/clinical-encounters', [ClinicalEncounterWebController::class, 'index'])->middleware('can:clinical-encounters.view')->name('encounters.index');
    Route::get('/clinical-encounters/create', [ClinicalEncounterWebController::class, 'create'])->middleware('can:clinical-encounters.create')->name('encounters.create');
    Route::post('/clinical-encounters', [ClinicalEncounterWebController::class, 'store'])->middleware('can:clinical-encounters.create')->name('encounters.store');
    Route::get('/clinical-encounters/{uuid}', [ClinicalEncounterWebController::class, 'show'])->whereUuid('uuid')->middleware('can:clinical-encounters.view')->name('encounters.show');
    Route::put('/clinical-encounters/{uuid}/note', [ClinicalEncounterWebController::class, 'note'])->whereUuid('uuid')->middleware(['can:clinical-encounters.view', 'can:clinical-notes.manage'])->name('encounters.note');
    Route::post('/clinical-encounters/{uuid}/vitals', [ClinicalEncounterWebController::class, 'vital'])->whereUuid('uuid')->middleware(['can:clinical-encounters.view', 'can:clinical-vitals.manage'])->name('encounters.vitals');
    Route::post('/clinical-encounters/{uuid}/diagnoses', [ClinicalEncounterWebController::class, 'diagnosis'])->whereUuid('uuid')->middleware(['can:clinical-encounters.view', 'can:clinical-diagnoses.manage'])->name('encounters.diagnoses');
    Route::patch('/clinical-encounters/{uuid}/complete', [ClinicalEncounterWebController::class, 'complete'])->whereUuid('uuid')->middleware('can:clinical-encounters.complete')->name('encounters.complete');

    Route::get('/prescriptions', [PrescriptionWebController::class, 'index'])->middleware('can:prescriptions.view')->name('prescriptions.index');
    Route::get('/prescriptions/create', [PrescriptionWebController::class, 'create'])->middleware('can:prescriptions.create')->name('prescriptions.create');
    Route::post('/prescriptions', [PrescriptionWebController::class, 'store'])->middleware('can:prescriptions.create')->name('prescriptions.store');
    Route::get('/prescriptions/{uuid}', [PrescriptionWebController::class, 'show'])->whereUuid('uuid')->middleware('can:prescriptions.view')->name('prescriptions.show');
    Route::patch('/prescriptions/{uuid}/issue', [PrescriptionWebController::class, 'issue'])->whereUuid('uuid')->middleware('can:prescriptions.issue')->name('prescriptions.issue');
    Route::patch('/prescriptions/{uuid}/cancel', [PrescriptionWebController::class, 'cancel'])->whereUuid('uuid')->middleware('can:prescriptions.cancel')->name('prescriptions.cancel');

    Route::get('/invoices', [InvoiceWebController::class, 'index'])->middleware('can:invoices.view')->name('invoices.index');
    Route::get('/invoices/create', [InvoiceWebController::class, 'create'])->middleware('can:invoices.create')->name('invoices.create');
    Route::post('/invoices', [InvoiceWebController::class, 'store'])->middleware('can:invoices.create')->name('invoices.store');
    Route::get('/invoices/{uuid}', [InvoiceWebController::class, 'show'])->whereUuid('uuid')->middleware('can:invoices.view')->name('invoices.show');
    Route::patch('/invoices/{uuid}/issue', [InvoiceWebController::class, 'issue'])->whereUuid('uuid')->middleware('can:invoices.issue')->name('invoices.issue');
    Route::post('/invoices/{uuid}/payments', [InvoiceWebController::class, 'payment'])->whereUuid('uuid')->middleware('can:payments.create')->name('invoices.payment');
    Route::patch('/invoices/{uuid}/cancel', [InvoiceWebController::class, 'cancel'])->whereUuid('uuid')->middleware('can:invoices.cancel')->name('invoices.cancel');
});

Route::middleware('auth')->group(function () {
    Route::get('/doctors', [ManagementWebController::class, 'index'])->defaults('module', 'doctors')->name('doctors.index');
    Route::get('/doctors/create', [ManagementWebController::class, 'create'])->defaults('module', 'doctors')->name('doctors.create');
    Route::post('/doctors', [ManagementWebController::class, 'store'])->defaults('module', 'doctors')->name('doctors.store');
    Route::get('/doctors/{uuid}/edit', [ManagementWebController::class, 'edit'])->defaults('module', 'doctors')->name('doctors.edit');
    Route::put('/doctors/{uuid}', [ManagementWebController::class, 'update'])->defaults('module', 'doctors')->name('doctors.update');
    Route::delete('/doctors/{uuid}', [ManagementWebController::class, 'destroy'])->defaults('module', 'doctors')->name('doctors.destroy');

    Route::get('/drugs', [ManagementWebController::class, 'index'])->defaults('module', 'drugs')->name('drugs.index');
    Route::get('/drugs/create', [ManagementWebController::class, 'create'])->defaults('module', 'drugs')->name('drugs.create');
    Route::post('/drugs', [ManagementWebController::class, 'store'])->defaults('module', 'drugs')->name('drugs.store');
    Route::get('/drugs/{uuid}/edit', [ManagementWebController::class, 'edit'])->defaults('module', 'drugs')->name('drugs.edit');
    Route::put('/drugs/{uuid}', [ManagementWebController::class, 'update'])->defaults('module', 'drugs')->name('drugs.update');
    Route::delete('/drugs/{uuid}', [ManagementWebController::class, 'destroy'])->defaults('module', 'drugs')->name('drugs.destroy');

    Route::get('/rooms', [ManagementWebController::class, 'index'])->defaults('module', 'rooms')->name('rooms.index');
    Route::get('/rooms/create', [ManagementWebController::class, 'create'])->defaults('module', 'rooms')->name('rooms.create');
    Route::post('/rooms', [ManagementWebController::class, 'store'])->defaults('module', 'rooms')->name('rooms.store');
    Route::get('/rooms/{uuid}/edit', [ManagementWebController::class, 'edit'])->defaults('module', 'rooms')->name('rooms.edit');
    Route::put('/rooms/{uuid}', [ManagementWebController::class, 'update'])->defaults('module', 'rooms')->name('rooms.update');
    Route::delete('/rooms/{uuid}', [ManagementWebController::class, 'destroy'])->defaults('module', 'rooms')->name('rooms.destroy');

    Route::prefix('service-management')->name('service-management.')->group(function () {
        Route::get('/services', [ManagementWebController::class, 'index'])->defaults('module', 'services')->name('services.index');
        Route::get('/services/create', [ManagementWebController::class, 'create'])->defaults('module', 'services')->name('services.create');
        Route::post('/services', [ManagementWebController::class, 'store'])->defaults('module', 'services')->name('services.store');
        Route::get('/services/{uuid}/edit', [ManagementWebController::class, 'edit'])->defaults('module', 'services')->name('services.edit');
        Route::put('/services/{uuid}', [ManagementWebController::class, 'update'])->defaults('module', 'services')->name('services.update');
        Route::delete('/services/{uuid}', [ManagementWebController::class, 'destroy'])->defaults('module', 'services')->name('services.destroy');
    });

    Route::get('/users', [ManagementWebController::class, 'index'])->defaults('module', 'users')->name('users.index');
    Route::get('/users/create', [ManagementWebController::class, 'create'])->defaults('module', 'users')->name('users.create');
    Route::post('/users', [ManagementWebController::class, 'store'])->defaults('module', 'users')->name('users.store');
    Route::get('/users/{uuid}/edit', [ManagementWebController::class, 'edit'])->defaults('module', 'users')->name('users.edit');
    Route::put('/users/{uuid}', [ManagementWebController::class, 'update'])->defaults('module', 'users')->name('users.update');
    Route::delete('/users/{uuid}', [ManagementWebController::class, 'destroy'])->defaults('module', 'users')->name('users.destroy');

    Route::get('/reports', [ReportsWebController::class, 'index'])->middleware('can:reports.view')->name('reports.index');
});
