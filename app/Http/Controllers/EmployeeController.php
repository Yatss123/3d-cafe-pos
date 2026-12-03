<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function __construct(private AuditService $audit)
    {
    }

    public function index(Request $request)
    {
        $users = User::orderBy('name')->get(['id', 'name', 'email', 'role', 'is_active', 'last_login_at', 'created_at']);
        return response()->json(['users' => $users]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in(['admin', 'cashier'])],
            'is_active' => 'nullable|boolean',
        ]);
        $user = User::create([
            'name' => $d['name'],
            'email' => $d['email'],
            'password' => Hash::make($d['password']),
            'role' => $d['role'],
            'is_active' => $d['is_active'] ?? true,
        ]);
        $this->audit->log('employee_create', $user, [], $user->toArray(), 'User #' . $user->id);
        return response()->json($user, 201);
    }

    public function update(Request $request, User $user)
    {
        $d = $request->validate([
            'name' => 'sometimes|required|string|max:120',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['sometimes', 'required', Rule::in(['admin', 'cashier'])],
            'is_active' => 'sometimes|boolean',
        ]);
        $old = $user->toArray();
        $user->update($d);
        $this->audit->log('employee_update', $user, $old, $user->toArray(), 'User #' . $user->id);
        return response()->json($user);
    }

    public function resetPassword(Request $request, User $user)
    {
        $d = $request->validate(['password' => 'required|string|min:6']);
        $user->update(['password' => Hash::make($d['password'])]);
        $this->audit->log('employee_password_reset', $user, [], ['password' => 'changed'], 'User #' . $user->id);
        return response()->json(['ok' => true]);
    }

    public function toggleActive(Request $request, User $user)
    {
        $old = $user->is_active;
        $user->update(['is_active' => !$user->is_active]);
        $this->audit->log('employee_status_change', $user, ['is_active' => $old], ['is_active' => $user->is_active], 'User #' . $user->id);
        return response()->json($user);
    }
}
