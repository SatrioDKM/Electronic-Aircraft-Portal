<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSettingController extends Controller
{
    public function index(): View
    {
        $roles = Role::with('permissions')->get();
        $permissions = Permission::all();
        $users = User::with('roles')->orderBy('name')->get();

        return view('settings.roles', compact('roles', 'permissions', 'users'));
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:roles,name',
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_ROLE',
            'target_table' => 'roles',
            'target_id' => $role->id,
            'description' => "Created new security role: '{$role->name}'.",
            'created_at' => now(),
        ]);

        return redirect()->route('settings.roles')
            ->with('success', "Role baru '{$role->name}' berhasil dibuat.");
    }

    public function updateMatrix(Request $request): RedirectResponse
    {
        $matrix = $request->input('matrix', []);
        $roles = Role::all();

        foreach ($roles as $role) {
            $assignedPermissions = isset($matrix[$role->id]) ? array_keys($matrix[$role->id]) : [];
            $role->syncPermissions($assignedPermissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_ROLE_PERMISSION_MATRIX',
            'target_table' => 'role_has_permissions',
            'target_id' => null,
            'description' => "Updated security permission assignments across all system roles.",
            'created_at' => now(),
        ]);

        return redirect()->route('settings.roles')
            ->with('success', "Matriks hak akses peran (Permissions) berhasil diperbarui dan disimpan.");
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => 'required|exists:roles,name',
        ]);

        $oldRole = $user->roles->first()?->name ?? 'None';
        $user->syncRoles([$validated['role']]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'ASSIGN_USER_ROLE',
            'target_table' => 'model_has_roles',
            'target_id' => $user->id,
            'description' => "Changed role for user {$user->name} ({$user->email}) from '{$oldRole}' to '{$validated['role']}'.",
            'created_at' => now(),
        ]);

        return redirect()->route('settings.roles')
            ->with('success', "Role pengguna {$user->name} berhasil diubah menjadi '{$validated['role']}'.");
    }
}
