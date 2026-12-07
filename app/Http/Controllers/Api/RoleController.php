<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function roles(Request $request)
    {
        $roles = Role::query()
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->search.'%'))
            ->with('permissions')
            ->paginate(20);

        return ApiResponse::success('Roles loaded.', $roles);
    }

    public function permissions(Request $request)
    {
        $permissions = Permission::query()
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->search.'%'))
            ->paginate(30);

        return ApiResponse::success('Permissions loaded.', $permissions);
    }

    public function storeRole(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'api']);
        $role->syncPermissions($data['permissions'] ?? []);

        return ApiResponse::success('Role created.', $role->load('permissions'), 201);
    }

    public function updateRole(Request $request, Role $role)
    {
        abort_if($role->name === 'general_manager', 403, 'The main manager role is protected.');
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100', 'unique:roles,name,'.$role->id],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->update(['name' => $data['name'] ?? $role->name]);
        if (array_key_exists('permissions', $data)) {
            $role->syncPermissions($data['permissions']);
        }

        return ApiResponse::success('Role updated.', $role->load('permissions'));
    }

    public function deleteRole(Role $role)
    {
        abort_if($role->name === 'general_manager', 403, 'The main manager role is protected.');
        $role->delete();
        return ApiResponse::success('Role deleted.');
    }

    public function givePermission(Request $request, Role $role)
    {
        $data = $request->validate(['permission' => ['required', 'string', 'exists:permissions,name']]);
        $role->givePermissionTo($data['permission']);
        return ApiResponse::success('Permission assigned to role.', $role->load('permissions'));
    }

    public function revokePermission(Request $request, Role $role)
    {
        $data = $request->validate(['permission' => ['required', 'string', 'exists:permissions,name']]);
        $role->revokePermissionTo($data['permission']);
        return ApiResponse::success('Permission removed from role.', $role->load('permissions'));
    }

    public function assignRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', 'string', 'exists:roles,name']]);
        $user->assignRole($data['role']);
        return ApiResponse::success('Role assigned to user.', ['user_id' => $user->id, 'roles' => $user->getRoleNames()]);
    }
}
