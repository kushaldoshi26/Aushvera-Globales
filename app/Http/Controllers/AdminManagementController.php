<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use App\Services\SessionSecurity;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminManagementController extends Controller
{
    private const LEVELS = ['super_admin' => 'super', 'manager' => 'manager', 'support' => 'staff'];

    public function index()
    {
        $admins = User::where('role', 'admin')
            ->select('id', 'name', 'email', 'role', 'admin_level', 'is_active', 'last_login_at', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['admins' => $admins]);
    }

    public function store(Request $request)
    {
        // Only super_admin can create new admins
        if (auth()->user()->admin_role !== 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Only Super Admin can create new admin accounts'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => Security::passwordRules(true, false),
            'admin_role' => 'required|in:super_admin,manager,support'
        ]);

        // admin_role is a virtual attribute (not mass-assignable), so map it to the
        // real columns the permission middleware reads: role + admin_level.
        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['admin_role'] === 'super_admin' ? 'super_admin' : 'admin',
            'admin_level' => self::LEVELS[$validated['admin_role']],
            'is_active' => true
        ]);

        ActivityLog::log('admin_created', "Created new admin: {$admin->name}", 'User', $admin->id);

        return response()->json(['message' => 'Admin created successfully', 'admin' => $admin], 201);
    }

    public function update(Request $request, $id)
    {
        // Only super_admin can update admin roles
        if (auth()->user()->admin_role !== 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Only Super Admin can modify admin accounts'
            ], 403);
        }

        $admin = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'admin_role' => 'sometimes|in:super_admin,manager,support',
            'is_active' => 'sometimes|boolean'
        ]);

        // Translate the virtual admin_role into the real role/admin_level columns.
        if (isset($validated['admin_role'])) {
            $validated['admin_level'] = self::LEVELS[$validated['admin_role']];
            $validated['role'] = $validated['admin_role'] === 'super_admin' ? 'super_admin' : 'admin';
            unset($validated['admin_role']);
        }

        $changes = [];
        foreach ($validated as $key => $value) {
            if ($admin->$key != $value) {
                $changes[$key] = ['old' => $admin->$key, 'new' => $value];
            }
        }

        $admin->update($validated);
        if (array_intersect(array_keys($changes), ['role', 'admin_level', 'is_active', 'email']) && $admin->id !== auth()->id()) {
            app(SessionSecurity::class)->revokeAll($admin);
        }

        ActivityLog::log('admin_updated', "Updated admin: {$admin->name}", 'User', $admin->id, $changes);

        return response()->json(['message' => 'Admin updated successfully', 'admin' => $admin]);
    }

    public function resetPassword(Request $request, $id)
    {
        // Only super_admin can reset other admin passwords
        if (auth()->user()->admin_role !== 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Only Super Admin can reset admin passwords'
            ], 403);
        }

        $validated = $request->validate([
            'password' => Security::passwordRules(true)
        ]);

        $admin = User::findOrFail($id);
        $admin->update(['password' => Hash::make($validated['password'])]);
        app(SessionSecurity::class)->revokeAll($admin);

        ActivityLog::log('password_reset', "Reset password for admin: {$admin->name}", 'User', $admin->id);

        return response()->json(['message' => 'Password reset successfully']);
    }

    public function changeOwnPassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => Security::passwordRules(true)
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $user->update(['password' => Hash::make($validated['password'])]);
        $sessions = app(SessionSecurity::class);
        $sessions->revokeAll($user, $sessions->current($user)?->id);

        ActivityLog::log('password_changed', "Changed own password");

        return response()->json(['message' => 'Password changed successfully']);
    }

    public function toggleStatus($id)
    {
        // Only super_admin can toggle admin status
        if (auth()->user()->admin_role !== 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Only Super Admin can activate/deactivate admins'
            ], 403);
        }

        $admin = User::findOrFail($id);
        $admin->update(['is_active' => !$admin->is_active]);

        $status = $admin->is_active ? 'activated' : 'deactivated';
        ActivityLog::log('admin_status_changed', "Admin {$admin->name} {$status}", 'User', $admin->id);

        return response()->json(['message' => "Admin {$status} successfully", 'admin' => $admin]);
    }

    public function destroy($id)
    {
        // Only super_admin can delete admins
        if (auth()->user()->admin_role !== 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Only Super Admin can delete admin accounts'
            ], 403);
        }

        $admin = User::findOrFail($id);
        
        if ($admin->id === auth()->id()) {
            return response()->json(['message' => 'Cannot delete yourself'], 422);
        }

        $name = $admin->name;
        $admin->delete();

        ActivityLog::log('admin_deleted', "Deleted admin: {$name}", 'User', $id);

        return response()->json(['message' => 'Admin deleted successfully']);
    }

    public function activityLogs()
    {
        $logs = ActivityLog::with('user:id,name,email')
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json(['logs' => $logs]);
    }
}
