<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Core\User;
use App\Models\Core\CoreBranch;
use App\Models\Core\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use App\Models\Core\Role;
use App\Models\Wms\WmWarehouse;

class CoreUsersController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = User::with(['role'])
            ->orderBy('name')
            ->get()
            ->append(['creator']);

        $roles = Role::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $warehouses = WmWarehouse::where('isactive', true)
            ->orderBy('code')
            ->get(['id', 'code', 'description']);

        return Inertia::render('WMS/users/index', [
            'masterlist' => $data,
            'roles' => $roles,
            'warehouses' => $warehouses
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $request->validate([
            'name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:core_users,email',
            'user_type' => 'required|string|max:50',
            'member_role' => 'nullable|integer',
            'warehouse_id' => 'nullable|integer',
            'password' => 'required|string|min:8|confirmed',
            'status' => 'nullable',
            'menu_permissions' => 'sometimes|array'
        ]);

        $existingRecord = User::where([
            'email' => $request->email
        ])->orWhere('name', $request->name)->first();

        if($existingRecord){
            return back()->withErrors(['message' => 'This email or username is already in the database.']);
        }

        $statusVal = $request->input('status');
        $status = in_array($statusVal, ['A', 'I'], true) ? $statusVal : ($request->boolean('status') ? 'A' : 'I');

        $user = User::create([
            'name' => $request->name,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'user_type' => $request->user_type,
            'user_date' => $request->user_date,
            'tenure' => $request->tenure,
            'member_role' => $request->member_role,
            'warehouse_id' => $request->warehouse_id,
            'password' => $request->password,
            'status' => $status,
            'email_verified_at' => now(),
        ]);

        if ($request->member_role) {
            $this->syncRolePermissions($user, $request->member_role);
        }

        // Handle menu permissions
        $menuPermissions = $request->input('menu_permissions');
        if (is_array($menuPermissions)) {
            // Delete existing permissions
            DB::table('core_usermenus')->where('user_id', $user->id)->delete();

            $rows = [];
            foreach ($menuPermissions as $mp) {
                if (!isset($mp['menu_id'], $mp['permission'])) {
                    continue;
                }
                if ($mp['permission'] === 'none') {
                    continue;
                }
                $rows[] = [
                    'user_id' => $user->id,
                    'menu_id' => $mp['menu_id'],
                    'is_manage' => $mp['permission'] === 'manage',
                    'is_active' => true,
                    'created_by' => auth()->id() ?? 0,
                    'updated_by' => auth()->id() ?? 0,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            if (!empty($rows)) {
                DB::table('core_usermenus')->insert($rows);
            }
        }


        return redirect()->route('admin.user.index')->with('success', 'User created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:core_users,email,' . $id . ',id',
            'password' => 'nullable|string|min:8|confirmed',
            'member_role' => 'nullable|integer',
            'warehouse_id' => 'nullable|integer',
            'status' => 'nullable|in:A,I',
            'is_active' => 'boolean',
            'menu_permissions' => 'sometimes|array'
        ];
        $request->validate($rules);

        $user = User::findOrFail($id);

        // Check for duplicates excluding current record
        $existingRecord = User::where(function($query) use ($request) {
            $query->where('email', $request->email)
                  ->orWhere('name', $request->name);
        })->where('id', '!=', $id)->first();

        if($existingRecord){
            return back()->withErrors(['message' => 'This email or username is already in the database.']);
        }

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'member_role' => $request->member_role,
            'user_type' => $request->user_type,
            'tenure' => $request->tenure,
            'warehouse_id' => $request->warehouse_id,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'status' => $request->status,

        ];

        // Only update password if provided
        if ($request->password) {
            $userData['password'] = $request->password;
        }

        $user->update($userData);

        if ($request->member_role) {
            $this->syncRolePermissions($user, $request->member_role);
        }

        // Handle menu permissions
        if ($request->has('menu_permissions') && is_array($request->menu_permissions)) {
            // Delete existing permissions
            DB::table('core_usermenus')->where('user_id', $user->id)->delete();

            $rows = [];
            foreach ($request->menu_permissions as $mp) {
                if (!isset($mp['menu_id'], $mp['permission'])) {
                    continue;
                }

                // Skip 'none' permission
                if ($mp['permission'] === 'none') {
                    continue;
                }

                $rows[] = [
                    'user_id' => $user->id,
                    'menu_id' => $mp['menu_id'],
                    'is_manage' => $mp['permission'] === 'manage',
                    'is_active' => true,
                    'created_by' => auth()->id() ?? 0,
                    'updated_by' => auth()->id() ?? 0,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            if (!empty($rows)) {
                DB::table('core_usermenus')->insert($rows);
            }
        }


        return redirect()->route('admin.user.index')->with('success', 'User updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Prevent deletion of user with ID 1 (super admin)
        if ($user->id == 1) {
            return response()->json(['message' => 'Cannot delete super admin user.'], 422);
        }

        $user->delete();

        if ($request->is('frls/*')) {
            return redirect()->back();
        }

        return response()->json(['message' => 'User deleted successfully.']);
    }

    /**
     * Get active users for dropdown
     */
    public function getActiveUsers()
    {
        $users = User::where('status', 'A')
            ->select('id', 'first_name', 'last_name', 'email')
            ->get()
            ->map(function ($user) {
                $user->full_name = trim($user->first_name . ' ' . $user->last_name);
                return $user;
            });

        return response()->json($users);
    }

    /**
     * Toggle user status
     */
    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        // Prevent status change of user with ID 1 (super admin)
        if ($user->id == 1) {
            return response()->json(['message' => 'Cannot change super admin status.'], 422);
        }

        $user->status = $user->status === 'A' ? 'I' : 'A';
        $user->save();

        return response()->json(['message' => 'User status updated successfully.', 'status' => $user->status]);
    }

    /**
     * Get menus - no app_id filtering
     */
    /**
 * Get menus - no app_id filtering
 */
public function getMenus()
{
    $select = ['id', 'name', 'route', 'icon', 'parent_id', 'sort_order', 'is_active'];
    if (Schema::hasColumn('core_menu', 'group')) {
        $select[] = 'group';
    }

    $menus = Menu::where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get($select);

    $byId = $menus->keyBy('id');

    $resolveGroup = function ($menu) use (&$resolveGroup, $byId) {
        $group = isset($menu->group) ? trim((string) $menu->group) : '';
        if ($group !== '') {
            return $group;
        }

        $parentId = (int) ($menu->parent_id ?? 0);
        if ($parentId <= 0) {
            return trim((string) ($menu->name ?? '')) ?: 'Others';
        }

        $parent = $byId->get($parentId);
        if (!$parent) {
            return 'Others';
        }

        $parentGroup = isset($parent->group) ? trim((string) $parent->group) : '';
        if ($parentGroup !== '') {
            return $parentGroup;
        }

        $ancestorId = (int) ($parent->parent_id ?? 0);
        if ($ancestorId <= 0) {
            return trim((string) ($parent->name ?? '')) ?: 'Others';
        }

        return $resolveGroup($parent);
    };

    // First, filter to only include menus with routes (leaf nodes)
    $result = $menus
        ->filter(function ($m) {
            $route = isset($m->route) ? trim((string) $m->route) : '';
            return $route !== '';
        })
        ->values()
        ->map(function ($m) use ($resolveGroup) {
            $m->group = $resolveGroup($m);
            return $m;
        });

    return response()->json($result);
}

    /**
     * Get user menu permissions
     */
    public function getUserMenuPermissions($userId)
    {
        $query = DB::table('core_usermenus')
            ->join('core_menu', 'core_usermenus.menu_id', '=', 'core_menu.id')
            ->where('core_usermenus.user_id', $userId)
            ->where('core_menu.is_active', 1);

        $permissions = $query
            ->select(
                'core_menu.*',
                DB::raw("CASE WHEN core_usermenus.is_manage = 1 THEN 'manage' ELSE 'view' END as permission")
            )
            ->get();

        if ($permissions->isEmpty()) {
            $roleQuery = DB::table('core_rolemenu')
                ->join('core_menu', 'core_rolemenu.menu_id', '=', 'core_menu.id')
                ->join('core_users', 'core_rolemenu.role_id', '=', 'core_users.member_role')
                ->where('core_users.id', $userId)
                ->where('core_menu.is_active', 1);

            $permissions = $roleQuery
                ->select('core_menu.*', 'core_rolemenu.permission')
                ->get();
        }

        return response()->json($permissions);
    }

    /**
     * Get role menu permissions for a specific role
     */
    public function getRoleMenuPermissions($roleId)
    {
        $query = DB::table('core_rolemenu')
            ->join('core_menu', 'core_rolemenu.menu_id', '=', 'core_menu.id')
            ->where('core_rolemenu.role_id', $roleId)
            ->where('core_menu.is_active', 1);

        $permissions = $query
            ->select('core_menu.*', 'core_rolemenu.permission')
            ->get();

        return response()->json($permissions);
    }

    /**
     * Save or update role menu permissions
     */
    public function saveRoleMenuPermissions(Request $request, $roleId)
    {
        $request->validate([
            'menu_permissions' => 'required|array',
            'menu_permissions.*.menu_id' => 'required|exists:core_menu,id',
            'menu_permissions.*.permission' => 'required|in:view,manage'
        ]);

        DB::table('core_rolemenu')->where('role_id', $roleId)->delete();

        // Insert new permissions
        $permissions = [];
        foreach ($request->menu_permissions as $menuPermission) {
            $permissions[] = [
                'role_id' => $roleId,
                'menu_id' => $menuPermission['menu_id'],
                'permission' => $menuPermission['permission'],
                'created_by' => auth()->id() ?? 0,
                'updated_by' => auth()->id() ?? 0,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }

        if (!empty($permissions)) {
            DB::table('core_rolemenu')->insert($permissions);
        }

        return response()->json(['message' => 'Role menu permissions updated successfully']);
    }

    /**
     * Save or update user menu permissions
     */
    public function saveUserMenuPermissions(Request $request, $userId)
    {
        try{
            $request->validate([
                'menu_permissions' => 'required|array',
                'menu_permissions.*.menu_id' => 'required|exists:core_menu,id',
                'menu_permissions.*.permission' => 'required|in:view,manage,none'
            ]);

            DB::table('core_usermenus')->where('user_id', $userId)->delete();

            $permissions = [];
            foreach ($request->menu_permissions as $menuPermission) {
                if ($menuPermission['permission'] === 'none') {
                    continue;
                }
                $permissions[] = [
                    'user_id' => $userId,
                    'menu_id' => $menuPermission['menu_id'],
                    'is_manage' => $menuPermission['permission'] === 'manage',
                    'is_active' => true,
                    'created_by' => auth()->id() ?? 0,
                    'updated_by' => auth()->id() ?? 0,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            if (!empty($permissions)) {
                DB::table('core_usermenus')->insert($permissions);
            }

            return redirect()->back()->with('success', 'Save User Permission!.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Get list of users for API
     */
    public function getList()
    {
        $data = User::with(['role'])
            ->orderBy('name')
            ->get()
            ->append(['creator']);

        return response()->json(['data' => $data]);
    }

    private function syncRolePermissions($user, $roleId)
    {
        if (!$roleId) return;

        $roleMenuIds = DB::table('core_rolemenu')
            ->where('role_id', $roleId)
            ->pluck('menu_id')
            ->toArray();

        // Remove menus not in the role
        DB::table('core_usermenus')
            ->where('user_id', $user->id)
            ->whereNotIn('menu_id', $roleMenuIds)
            ->delete();

        foreach ($roleMenuIds as $menuId) {
            $existing = DB::table('core_usermenus')
                ->where('user_id', $user->id)
                ->where('menu_id', $menuId)
                ->first();

            if ($existing) {
                DB::table('core_usermenus')
                    ->where('user_id', $user->id)
                    ->where('menu_id', $menuId)
                    ->update([
                        'is_manage' => 1,
                        'is_active' => 1,
                        'updated_by' => auth()->id() ?? 0,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('core_usermenus')->insert([
                    'user_id' => $user->id,
                    'menu_id' => $menuId,
                    'is_manage' => 1,
                    'is_active' => 1,
                    'created_by' => auth()->id() ?? 0,
                    'updated_by' => auth()->id() ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
