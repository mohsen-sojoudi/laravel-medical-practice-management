<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Drug;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class ManagementWebController extends Controller
{
    private array $definitions = [
        'doctors' => ['model' => Doctor::class, 'permission' => 'doctors.view', 'title' => 'doctors', 'search' => ['professional_title', 'medical_license_number'], 'with' => ['user'], 'fields' => ['professional_title', 'medical_license_number', 'status']],
        'drugs' => ['model' => Drug::class, 'permission' => 'drugs.view', 'title' => 'drugs', 'search' => ['generic_name', 'brand_name', 'strength'], 'with' => [], 'fields' => ['generic_name', 'brand_name', 'strength', 'dosage_form', 'route', 'manufacturer', 'is_active']],
        'rooms' => ['model' => Room::class, 'permission' => 'rooms.view', 'title' => 'rooms', 'search' => ['name', 'code'], 'with' => [], 'fields' => ['name', 'code', 'description', 'status']],
        'services' => ['model' => Service::class, 'permission' => 'services.view', 'title' => 'services', 'search' => ['name', 'code'], 'with' => ['category'], 'fields' => ['name', 'code', 'default_duration', 'default_price', 'currency', 'status']],
        'users' => ['model' => User::class, 'permission' => 'users.view', 'title' => 'users', 'search' => ['name', 'email', 'phone'], 'with' => ['roles', 'doctor'], 'fields' => ['name', 'email', 'phone', 'status']],
    ];

    private function definition(string $module, Request $request): array
    {
        abort_unless(isset($this->definitions[$module]), 404);
        $definition = $this->definitions[$module];
        abort_unless($request->user()->can($definition['permission']), 403);

        return $definition;
    }

    public function index(Request $request)
    {
        $module = (string) $request->route('module');
        $definition = $this->definition($module, $request);
        $query = ($definition['model'])::query()->with($definition['with']);
        $term = trim((string) $request->query('search'));
        if ($term !== '') {
            $query->where(function ($builder) use ($definition, $term, $module) {
                foreach ($definition['search'] as $field) {
                    $builder->orWhere($field, 'like', "%{$term}%");
                }
                if ($module === 'doctors') {
                    $builder->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$term}%"));
                }
            });
        }
        $records = $query->latest()->paginate(15)->withQueryString();

        return view('management.index', compact('module', 'definition', 'records', 'term'));
    }

    public function create(Request $request)
    {
        $module = (string) $request->route('module');
        $definition = $this->definition($module, $request);
        abort_unless($request->user()->can($this->writePermission($module)), 403);
        $record = new ($definition['model']);
        $users = $module === 'doctors' ? User::query()->whereDoesntHave('doctor')->orderBy('name')->get() : collect();
        $roles = $module === 'users' ? Role::query()->where('guard_name', 'web')->orderBy('name')->get() : collect();

        return view('management.form', compact('module', 'definition', 'record', 'users', 'roles'));
    }

    public function store(Request $request)
    {
        $module = (string) $request->route('module');
        $definition = $this->definition($module, $request);
        abort_unless($request->user()->can($this->writePermission($module)), 403);
        $data = $this->validated($request, $module);
        DB::transaction(function () use ($module, $data, $definition) {
            if ($module === 'users') {
                $data['password'] = Hash::make($data['password']);
                $roles = $data['roles'] ?? [];
                unset($data['roles']);
                $user = User::create($data);
                $user->syncRoles($roles);
            } elseif ($module === 'doctors') {
                Doctor::create($data);
            } else {
                ($definition['model'])::create($data);
            }
        });

        return redirect()->route($this->indexRoute($module))->with('success', __('ui.saved_successfully'));
    }

    public function edit(Request $request, string $uuid)
    {
        $module = (string) $request->route('module');
        $definition = $this->definition($module, $request);
        abort_unless($request->user()->can($this->writePermission($module)), 403);
        $record = $this->findRecord($definition['model'], $uuid, $definition['with']);
        $users = $module === 'doctors' ? User::query()->where(fn ($q) => $q->whereDoesntHave('doctor')->orWhereKey($record->user_id))->orderBy('name')->get() : collect();
        $roles = $module === 'users' ? Role::query()->where('guard_name', 'web')->orderBy('name')->get() : collect();

        return view('management.form', compact('module', 'definition', 'record', 'users', 'roles'));
    }

    public function update(Request $request, string $uuid)
    {
        $module = (string) $request->route('module');
        $definition = $this->definition($module, $request);
        abort_unless($request->user()->can($this->writePermission($module)), 403);
        $record = $this->findRecord($definition['model'], $uuid);
        $data = $this->validated($request, $module, $record->getKey());
        if ($module === 'users') {
            $roles = $data['roles'] ?? [];
            unset($data['roles'], $data['password']);
            $record->update($data);
            $record->syncRoles($roles);
        } else {
            $record->update($data);
        }

        return redirect()->route($this->indexRoute($module))->with('success', __('ui.saved_successfully'));
    }

    public function destroy(Request $request, string $uuid)
    {
        $module = (string) $request->route('module');
        $definition = $this->definition($module, $request);
        abort_unless($request->user()->can($this->deletePermission($module)), 403);
        $record = $this->findRecord($definition['model'], $uuid);
        if ($module === 'users' && $record->is($request->user())) {
            return back()->withErrors(['record' => __('ui.cannot_delete_self')]);
        }
        $record->delete();

        return redirect()->route($this->indexRoute($module))->with('success', __('ui.deleted_successfully'));
    }

    private function findRecord(string $model, string $key, array $with = [])
    {
        $query = $model::query()->with($with);
        if (Schema::hasColumn((new $model)->getTable(), 'uuid')) {
            $query->where(function ($builder) use ($key) {
                $builder->where('uuid', $key);
                if (ctype_digit($key)) {
                    $builder->orWhereKey((int) $key);
                }
            });
        } else {
            abort_unless(ctype_digit($key), 404);
            $query->whereKey((int) $key);
        }

        return $query->firstOrFail();
    }

    private function indexRoute(string $module): string
    {
        return $module === 'services' ? 'service-management.services.index' : $module.'.index';
    }

    private function writePermission(string $module): string
    {
        return ['doctors' => 'doctors.manage', 'drugs' => 'drugs.manage', 'rooms' => 'rooms.manage', 'services' => 'services.manage', 'users' => 'users.manage'][$module];
    }

    private function deletePermission(string $module): string
    {
        return $this->writePermission($module);
    }

    private function validated(Request $request, string $module, ?int $id = null): array
    {
        return match ($module) {
            'doctors' => $request->validate(['user_id' => ['nullable', 'integer', Rule::exists('users', 'id')], 'professional_title' => ['nullable', 'string', 'max:100'], 'medical_license_number' => ['nullable', 'string', 'max:100', Rule::unique('doctors', 'medical_license_number')->ignore($id)], 'bio' => ['nullable', 'string'], 'status' => ['required', Rule::in(['active', 'inactive'])]]),
            'drugs' => $request->validate(['generic_name' => ['required', 'string', 'max:255'], 'brand_name' => ['nullable', 'string', 'max:255'], 'strength' => ['nullable', 'string', 'max:100'], 'dosage_form' => ['nullable', 'string', 'max:100'], 'route' => ['nullable', 'string', 'max:100'], 'manufacturer' => ['nullable', 'string', 'max:255'], 'is_active' => ['nullable', 'boolean'], 'description' => ['nullable', 'string']]),
            'rooms' => $request->validate(['name' => ['required', 'string', 'max:100'], 'code' => ['required', 'string', 'max:30', Rule::unique('rooms', 'code')->ignore($id)], 'description' => ['nullable', 'string'], 'status' => ['required', Rule::in(['active', 'inactive'])]]),
            'services' => $request->validate(['name' => ['required', 'string', 'max:150'], 'code' => ['nullable', 'string', 'max:30', Rule::unique('services', 'code')->ignore($id)], 'description' => ['nullable', 'string'], 'default_duration' => ['required', 'integer', 'min:1', 'max:65535'], 'default_price' => ['required', 'numeric', 'min:0'], 'currency' => ['required', 'string', 'size:3'], 'status' => ['required', Rule::in(['active', 'inactive'])]]),
            'users' => $request->validate(['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)], 'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($id)], 'status' => ['required', Rule::in(['active', 'inactive'])], 'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'], 'roles' => ['nullable', 'array'], 'roles.*' => ['string', 'exists:roles,name']]),
        };
    }
}
