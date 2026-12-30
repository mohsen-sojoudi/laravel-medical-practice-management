<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicalEncounter;
use App\Models\Doctor;
use App\Models\Drug;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class WebModuleController extends Controller
{
    private array $modules = [
        'patients' => ['title' => 'patients', 'model' => Patient::class, 'permission' => 'patients.view', 'search' => ['first_name', 'last_name', 'medical_record_number', 'phone', 'email'], 'columns' => ['medical_record_number', 'first_name', 'last_name', 'phone', 'status'], 'with' => []],
        'appointments' => ['title' => 'appointments', 'model' => Appointment::class, 'permission' => 'appointments.view', 'search' => ['reason', 'status'], 'columns' => ['starts_at', 'patient_id', 'doctor_id', 'status'], 'with' => ['patient', 'doctor.user']],
        'clinical-encounters' => ['title' => 'clinical_records', 'model' => ClinicalEncounter::class, 'permission' => 'clinical-encounters.view', 'search' => ['summary', 'status'], 'columns' => ['started_at', 'patient_id', 'doctor_id', 'status'], 'with' => ['patient', 'doctor.user']],
        'prescriptions' => ['title' => 'prescriptions', 'model' => Prescription::class, 'permission' => 'prescriptions.view', 'search' => ['status', 'notes'], 'columns' => ['issued_at', 'patient_id', 'doctor_id', 'status'], 'with' => ['patient', 'doctor.user']],
        'invoices' => ['title' => 'finance', 'model' => Invoice::class, 'permission' => 'invoices.view', 'search' => ['invoice_number', 'status'], 'columns' => ['invoice_number', 'patient_id', 'total_amount', 'due_amount', 'status'], 'with' => ['patient']],
        'doctors' => ['title' => 'doctors_schedule', 'model' => Doctor::class, 'permission' => 'doctors.view', 'search' => ['professional_title', 'medical_license_number', 'status'], 'columns' => ['user_id', 'professional_title', 'medical_license_number', 'status'], 'with' => ['user']],
        'drugs' => ['title' => 'drugs', 'model' => Drug::class, 'permission' => 'drugs.view', 'search' => ['generic_name', 'brand_name', 'strength'], 'columns' => ['generic_name', 'brand_name', 'strength', 'dosage_form', 'is_active'], 'with' => []],
        'services' => ['title' => 'services', 'model' => Service::class, 'permission' => 'services.view', 'search' => ['name', 'code', 'status'], 'columns' => ['name', 'code', 'default_duration', 'default_price', 'status'], 'with' => ['category']],
        'rooms' => ['title' => 'rooms', 'model' => Room::class, 'permission' => 'rooms.view', 'search' => ['name', 'code', 'status'], 'columns' => ['name', 'code', 'description', 'status'], 'with' => []],
        'users' => ['title' => 'users', 'model' => User::class, 'permission' => 'users.view', 'search' => ['name', 'email'], 'columns' => ['name', 'email', 'created_at'], 'with' => ['roles']],
    ];

    public function index(Request $request, string $module)
    {
        abort_unless(isset($this->modules[$module]), 404);
        $config = $this->modules[$module];
        abort_unless($request->user()->can($config['permission']), 403);

        /** @var Builder $query */
        $query = ($config['model'])::query()->with($config['with']);
        $term = trim((string) $request->query('search', ''));
        if ($term !== '') {
            $query->where(function (Builder $builder) use ($config, $term) {
                foreach ($config['search'] as $field) {
                    $builder->orWhere($field, 'like', '%'.$term.'%');
                }
            });
        }

        $records = $query->latest()->paginate(15)->withQueryString();

        return view('modules.index', compact('module', 'config', 'records', 'term'));
    }

    public function show(Request $request, string $module, string $id)
    {
        abort_unless(isset($this->modules[$module]), 404);
        $config = $this->modules[$module];
        abort_unless($request->user()->can($config['permission']), 403);
        $record = ($config['model'])::query()->with($config['with'])->where(function (Builder $query) use ($id) {
            $query->where('uuid', $id)->orWhereKey($id);
        })->firstOrFail();

        return view('modules.show', compact('module', 'config', 'record'));
    }

    public function value($record, string $field): string
    {
        $value = data_get($record, $field);
        if ($field === 'patient_id') {
            return (string) ($record->patient?->first_name.' '.$record->patient?->last_name ?: '—');
        }
        if ($field === 'doctor_id') {
            return (string) ($record->doctor?->user?->name ?: '—');
        }
        if ($field === 'user_id') {
            return (string) ($record->user?->name ?: '—');
        }
        if ($field === 'is_active') {
            return $value ? __('ui.active') : __('ui.inactive');
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i');
        }

        return is_scalar($value) ? (string) $value : '—';
    }
}
