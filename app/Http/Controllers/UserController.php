<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public const ROLES = [
        'Admin' => 'Full system access, settings, users & reports',
        'Manager' => 'Inventory, POS, void/returns & reports',
        'Cashier' => 'Point of Sale (POS), barcode scanner & receipts',
        'Inventory Staff' => 'Products, categories, brands & stock movements',
    ];

    public function index(Request $r)
    {
        $this->ensureRolesExist();

        $users = User::with('roles')
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$r->q}%")
                ->orWhere('username', 'like', "%{$r->q}%")
                ->orWhere('email', 'like', "%{$r->q}%")))
            ->when($r->filled('role'), fn ($q) => $q->role($r->role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'total' => User::count(),
            'admins' => User::role('Admin')->count(),
            'cashiers' => User::role('Cashier')->count(),
            'inventory' => User::role('Inventory Staff')->count(),
        ];

        $roles = self::ROLES;

        return view('users.index', compact('users', 'roles', 'counts'));
    }

    public function store(Request $r)
    {
        $this->ensureRolesExist();

        $r->merge([
            'username' => Str::lower(trim((string) $r->input('username', ''))),
            'email' => filled($r->input('email')) ? Str::lower(trim((string) $r->input('email'))) : null,
        ]);

        $data = $r->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'password' => Hash::make($data['password']),
        ]);
        $user->syncRoles([$data['role']]);

        AuditLog::record('User Management', 'created', "Created {$data['role']} account for {$user->name} (@{$user->username})");

        return redirect()->route('users.index')->with('success', "{$data['role']} {$user->name} created.");
    }

    public function update(Request $r, User $user)
    {
        $this->ensureRolesExist();

        $r->merge([
            'username' => Str::lower(trim((string) $r->input('username', ''))),
            'email' => filled($r->input('email')) ? Str::lower(trim((string) $r->input('email'))) : null,
        ]);

        $data = $r->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $user->name = $data['name'];
        $user->username = $data['username'];
        $user->email = $data['email'] ?? null;
        if (filled($data['password'] ?? null)) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();
        $user->syncRoles([$data['role']]);

        AuditLog::record('User Management', 'updated', "Updated {$user->name} (@{$user->username}) — Role: {$data['role']}");

        return redirect()->route('users.index')->with('success', "Employee {$user->name} updated ({$data['role']}).");
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own active account.');
        }

        $label = "{$user->name} (@{$user->username})";
        $user->delete();

        AuditLog::record('User Management', 'deleted', "Deleted employee {$label}");

        return redirect()->route('users.index')->with('success', "Employee {$label} deleted.");
    }

    private function ensureRolesExist(): void
    {
        foreach (array_keys(self::ROLES) as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // Ensure the initial account has Admin if no admins exist yet
        if (User::role('Admin')->count() === 0 && ($first = User::orderBy('id')->first())) {
            $first->assignRole('Admin');
        }
    }
}
