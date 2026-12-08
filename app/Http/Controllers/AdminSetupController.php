<?php

namespace App\Http\Controllers;

use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CrmSetting;
use App\Models\FcrDownReason;
use App\Models\RoleMenu;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminSetupController extends Controller
{
    public function users(Request $request): View
    {
        $query = User::with('roles')->orderBy('id', 'desc');

        if ($name = trim((string) $request->input('name'))) {
            $query->where('name', 'like', "%{$name}%");
        }
        if ($username = trim((string) $request->input('username'))) {
            $query->where('username', 'like', "%{$username}%");
        }
        if ($group = $request->input('group')) {
            $query->role($group);
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === '1');
        }

        return view('crm.admin.users', [
            'users' => $query->paginate(20)->withQueryString(),
            'roles' => array_keys(RoleMenu::DEFAULT_ROLE_MENUS),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(array_keys(RoleMenu::DEFAULT_ROLE_MENUS))],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'contact' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(6)],
            'is_active' => ['required', 'boolean'],
        ]);

        $email = $validated['email'] ?: $validated['username'].'@bdtickets.local';

        $user = User::create([
            'username' => $validated['username'],
            'name' => trim($validated['first_name'].' '.($validated['last_name'] ?? '')),
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? null,
            'email' => $email,
            'contact' => $validated['contact'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => (bool) $validated['is_active'],
            'is_online' => false,
        ]);

        $user->syncRoles([$validated['role']]);

        return back()->with('success', "User {$user->username} created.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(array_keys(RoleMenu::DEFAULT_ROLE_MENUS))],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'contact' => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
        ]);

        $user->update([
            'name' => trim($validated['first_name'].' '.($validated['last_name'] ?? '')),
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? null,
            'email' => $validated['email'],
            'contact' => $validated['contact'] ?? null,
            'is_active' => (bool) $validated['is_active'],
            'is_online' => $validated['is_active'] ? $user->is_online : false,
        ]);

        $user->syncRoles([$validated['role']]);

        return back()->with('success', "User {$user->username} updated.");
    }

    public function resetUserPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', "Password reset for {$user->username}.");
    }

    public function groups(): View
    {
        $roles = array_keys(RoleMenu::DEFAULT_ROLE_MENUS);
        $matrix = [];
        foreach ($roles as $role) {
            $matrix[$role] = RoleMenu::menusForRole($role);
        }

        return view('crm.admin.groups', [
            'roles' => $roles,
            'allMenus' => RoleMenu::ALL_MENUS,
            'matrix' => $matrix,
        ]);
    }

    public function updateGroups(Request $request): RedirectResponse
    {
        $input = $request->input('menus', []);
        $validMenuKeys = array_keys(RoleMenu::ALL_MENUS);

        foreach (array_keys(RoleMenu::DEFAULT_ROLE_MENUS) as $role) {
            $selected = array_values(array_intersect($validMenuKeys, (array) ($input[$role] ?? [])));

            if ($role === 'Admin' && ! in_array('admin', $selected, true)) {
                $selected[] = 'admin';
            }

            if (count($selected) === 0) {
                return back()->with('error', "Every group must keep at least one menu ({$role} had none selected).");
            }

            RoleMenu::where('role_name', $role)->delete();
            foreach ($selected as $idx => $menuKey) {
                RoleMenu::create([
                    'role_name' => $role,
                    'menu_key' => $menuKey,
                    'sort_order' => $idx + 1,
                ]);
            }
        }

        return back()->with('success', 'User group menu permissions updated.');
    }

    public function resetGroups(): RedirectResponse
    {
        foreach (RoleMenu::DEFAULT_ROLE_MENUS as $role => $menus) {
            RoleMenu::where('role_name', $role)->delete();
            foreach ($menus as $idx => $menuKey) {
                RoleMenu::create([
                    'role_name' => $role,
                    'menu_key' => $menuKey,
                    'sort_order' => $idx + 1,
                ]);
            }
        }

        return back()->with('success', 'Group menus reset to defaults.');
    }

    public function serviceTypes(Request $request): View
    {
        $query = ServiceType::orderBy('sort_order')->orderBy('name');
        if ($q = trim((string) $request->input('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }

        return view('crm.admin.simple-master', [
            'title' => 'Service Type Management',
            'entityLabel' => 'Service Type',
            'storeRoute' => 'crm.admin.service-types.store',
            'updateRoute' => 'crm.admin.service-types.update',
            'indexRoute' => 'crm.admin.service-types',
            'items' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function storeServiceType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:service_types,name'],
            'is_active' => ['required', 'boolean'],
        ]);
        ServiceType::create($data);

        return back()->with('success', 'Service Type added.');
    }

    public function updateServiceType(Request $request, ServiceType $serviceType): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('service_types', 'name')->ignore($serviceType->id)],
            'is_active' => ['required', 'boolean'],
        ]);
        $serviceType->update($data);

        return back()->with('success', 'Service Type updated.');
    }

    public function reasons(Request $request): View
    {
        $query = CallReason::orderBy('sort_order')->orderBy('name');
        if ($q = trim((string) $request->input('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }

        return view('crm.admin.simple-master', [
            'title' => 'Call Reason Management',
            'entityLabel' => 'Call Reason',
            'storeRoute' => 'crm.admin.reasons.store',
            'updateRoute' => 'crm.admin.reasons.update',
            'indexRoute' => 'crm.admin.reasons',
            'items' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function storeReason(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:call_reasons,name'],
            'is_active' => ['required', 'boolean'],
        ]);
        CallReason::create($data);

        return back()->with('success', 'Call Reason added.');
    }

    public function updateReason(Request $request, CallReason $callReason): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('call_reasons', 'name')->ignore($callReason->id)],
            'is_active' => ['required', 'boolean'],
        ]);
        $callReason->update($data);

        return back()->with('success', 'Call Reason updated.');
    }

    public function fcrReasons(Request $request): View
    {
        $query = FcrDownReason::orderBy('sort_order')->orderBy('name');
        if ($q = trim((string) $request->input('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }

        return view('crm.admin.simple-master', [
            'title' => 'FCR Down Reason Management',
            'entityLabel' => 'FCR Down Reason',
            'storeRoute' => 'crm.admin.fcr-reasons.store',
            'updateRoute' => 'crm.admin.fcr-reasons.update',
            'indexRoute' => 'crm.admin.fcr-reasons',
            'items' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function storeFcrReason(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:fcr_down_reasons,name'],
            'is_active' => ['required', 'boolean'],
        ]);
        FcrDownReason::create($data);

        return back()->with('success', 'FCR Down Reason added.');
    }

    public function updateFcrReason(Request $request, FcrDownReason $fcrDownReason): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('fcr_down_reasons', 'name')->ignore($fcrDownReason->id)],
            'is_active' => ['required', 'boolean'],
        ]);
        $fcrDownReason->update($data);

        return back()->with('success', 'FCR Down Reason updated.');
    }

    public function categories(Request $request): View
    {
        $query = CallCategory::with('callReason')->orderBy('name');

        if ($q = trim((string) $request->input('q'))) {
            $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('prefix', 'like', "%{$q}%"));
        }
        if ($ct = $request->input('call_type')) {
            $query->where('call_type', $ct);
        }
        if ($reasonId = $request->input('call_reason_id')) {
            $query->where('call_reason_id', $reasonId);
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === '1');
        }

        return view('crm.admin.categories', [
            'categories' => $query->paginate(20)->withQueryString(),
            'reasons' => CallReason::active()->get(),
            'allReasons' => CallReason::orderBy('name')->get(),
            'callTypes' => \App\Models\CrmCase::CALL_TYPES,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'call_type' => ['required', Rule::in(\App\Models\CrmCase::CALL_TYPES)],
            'call_reason_id' => ['required', 'exists:call_reasons,id'],
            'name' => ['required', 'string', 'max:150'],
            'prefix' => ['required', 'string', 'max:10', 'alpha_num'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['prefix'] = strtoupper($data['prefix']);

        CallCategory::create($data);

        return back()->with('success', 'Call Category added.');
    }

    public function updateCategory(Request $request, CallCategory $callCategory): RedirectResponse
    {
        $data = $request->validate([
            'call_type' => ['required', Rule::in(\App\Models\CrmCase::CALL_TYPES)],
            'call_reason_id' => ['required', 'exists:call_reasons,id'],
            'name' => ['required', 'string', 'max:150'],
            'prefix' => ['required', 'string', 'max:10', 'alpha_num'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['prefix'] = strtoupper($data['prefix']);

        $callCategory->update($data);

        return back()->with('success', 'Call Category updated.');
    }

    public function slaSettings(): View
    {
        return view('crm.admin.sla-settings', [
            'sla' => CrmSetting::slaConfig(),
        ]);
    }

    public function updateSlaSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'yellow_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'red_minutes' => ['required', 'integer', 'gt:yellow_minutes', 'max:2880'],
            'sla_hours' => ['required', 'integer', 'min:1', 'max:720'],
        ]);

        CrmSetting::setValue('yellow_minutes', $data['yellow_minutes']);
        CrmSetting::setValue('red_minutes', $data['red_minutes']);
        CrmSetting::setValue('sla_hours', $data['sla_hours']);

        return back()->with('success', 'Color Time Settings updated.');
    }
}
