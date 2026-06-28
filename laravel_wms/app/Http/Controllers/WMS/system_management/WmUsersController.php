<?php

namespace App\Http\Controllers\WMS\system_management;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmWarehouse;
use App\Models\Core\User;
use App\Models\Core\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Models\Core\Role;
class WmUsersController extends Controller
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

        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/users/index', [
            'masterlist' => $data,
            'roles' => $roles,
            'warehouses' => $warehouses,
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
            'email' => 'required|email|unique:core_users,email',
            'username' => 'required|string|max:50|unique:core_users,username',
            'password' => 'required|string|min:8|confirmed',
            'role_id' => 'required|exists:core_role,id',
            'is_active' => 'boolean',
        ]);

        $existingRecord = User::where([
            'email' => $request->email
        ])->orWhere('username', $request->username)->first();

        if($existingRecord){
            return back()->withErrors(['message' => 'This email or username is already in the database.']);
        }

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'role_id' => $request->role_id,
            'is_active' => $request->is_active ?? true,
            'email_verified_at' => now(),
        ]);

        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'create',
            'auditable_type' => User::class,
            'auditable_id' => null,
            'new_values' => json_encode([
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
                'role_id' => $request->role_id,
                'is_active' => $request->is_active ?? true,
            ]),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $data = User::with(['branch'])
            ->where('id', $id)
            ->first();

        return response()->json($data, 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $user = User::with(['warehouse'])->findOrFail($id);
        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/system-admin/user-profile/Edit', [
            'user' => $user,
            'warehouses' => $warehouses
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:core_users,email,' . $id . ',id',
            'username' => 'required|string|max:50|unique:core_users,username,' . $id . ',id',
            'password' => 'nullable|string|min:8|confirmed',
            'role_id' => 'required|exists:core_role,id',
            'is_active' => 'boolean',
        ]);

        $user = User::findOrFail($id);

        // Check for duplicates excluding current record
        $existingRecord = User::where(function($query) use ($request) {
            $query->where('email', $request->email)
                  ->orWhere('username', $request->username);
        })->where('id', '!=', $id)->first();

        if($existingRecord){
            return back()->withErrors(['message' => 'This email or username is already in the database.']);
        }

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'username' => $request->username,
            'role_id' => $request->role_id,
            'is_active' => $request->is_active ?? true,
        ];

        // Only update password if provided
        if ($request->password) {
            $userData['password'] = $request->password;
        }

        $user->update($userData);

        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'update',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'old_values' => json_encode($user->getOriginal()),
            'new_values' => json_encode($user->getChanges()),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->route('admin.core-users.index')->with('success', 'User updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Prevent deletion of user with ID 1 (super admin)
        if ($user->id == 1) {
            return response()->json(['message' => 'Cannot delete super admin user.'], 422);
        }

        $user->delete();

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
     * Get role menu permissions for a specific role and application
     */
    public function getRoleMenuPermissions($roleId)
    {
        $permissions = DB::table('core_rolemenu')
            ->join('core_menu', 'core_rolemenu.menu_id', '=', 'core_menu.id')
            ->where('core_rolemenu.role_id', $roleId)
            ->where('core_menu.is_active', 1)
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

        // Delete existing role menu permissions for this app
        DB::table('core_rolemenu')
            ->whereIn('menu_id', function($query){
                $query->select('id')
                      ->from('core_menu');
            })
            ->where('role_id', $roleId)
            ->delete();

        // Insert new permissions
        $permissions = [];
        foreach ($request->menu_permissions as $menuPermission) {
            $permissions[] = [
                'role_id' => $roleId,
                'menu_id' => $menuPermission['menu_id'],
                'permission' => $menuPermission['permission'],
                'created_at' => now(),
                'updated_at' => now()
            ];
        }

        if (!empty($permissions)) {
            DB::table('core_rolemenu')->insert($permissions);
        }

        return response()->json(['message' => 'Role menu permissions updated successfully']);
    }
}
