<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\LikeSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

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

        $isArchived = $r->query('status') === 'archived';

        $users = ($isArchived ? User::onlyTrashed() : User::query())
            ->with('roles')
            ->when($r->filled('q'), fn ($q) => $q->where(function ($w) use ($r) {
                LikeSearch::where($w, 'name', (string) $r->q);
                LikeSearch::where($w, 'username', (string) $r->q, 'or');
                LikeSearch::where($w, 'email', (string) $r->q, 'or');
            }))
            ->when($r->filled('role'), fn ($q) => $q->role($r->role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'total' => User::count(),
            'admins' => User::role('Admin')->count(),
            'cashiers' => User::role('Cashier')->count(),
            'inventory' => User::role('Inventory Staff')->count(),
            'archived' => User::onlyTrashed()->count(),
        ];

        $roles = self::ROLES;

        return view('users.index', compact('users', 'roles', 'counts', 'isArchived'));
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

        if ($user->hasRole('Admin') && $data['role'] !== 'Admin' && User::role('Admin')->count() <= 1) {
            return redirect()->route('users.index')->with('error', 'Cannot change the role of the last remaining Admin.');
        }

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
            return redirect()->route('users.index')->with('error', 'You cannot archive your own active account.');
        }

        if ($user->hasRole('Admin') && User::role('Admin')->count() <= 1) {
            return redirect()->route('users.index')->with('error', 'Cannot archive the last remaining Admin.');
        }

        $label = "{$user->name} (@{$user->username})";

        DB::transaction(function () use ($user) {
            $user->setRememberToken(null);
            $user->save();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->delete();
        });

        AuditLog::record('User Management', 'archived', "Archived employee {$label}");

        return redirect()->route('users.index')->with('success', "Employee {$label} archived.");
    }

    public function restore(int $id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();
        $label = "{$user->name} (@{$user->username})";

        AuditLog::record('User Management', 'restored', "Restored employee {$label} from archive");

        return redirect()
            ->route('users.index', ['status' => 'archived'])
            ->with('success', "Employee {$label} restored to active accounts.");
    }

    public function forceDestroy(int $id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $label = "{$user->name} (@{$user->username})";

        $hasHistory = DB::table('sales')->where('user_id', $user->id)->orWhere('voided_by', $user->id)->exists()
            || DB::table('stock_movements')->where('user_id', $user->id)->exists()
            || DB::table('audit_logs')->where('user_id', $user->id)->exists();

        if ($hasHistory) {
            return redirect()
                ->route('users.index', ['status' => 'archived'])
                ->with('error', "Cannot permanently delete {$user->name} because they have recorded sales, stock movements, or audit logs. Keep them archived instead.");
        }

        DB::transaction(function () use ($user) {
            $user->syncRoles([]);
            $user->forceDelete();
        });

        AuditLog::record('User Management', 'deleted', "Permanently deleted employee {$label}");

        return redirect()
            ->route('users.index', ['status' => 'archived'])
            ->with('success', "Employee {$label} permanently deleted.");
    }

    public static function ensureRolesExist(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $overridePerm = Permission::firstOrCreate(['name' => 'override price', 'guard_name' => 'web']);

        foreach (array_keys(self::ROLES) as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            if (in_array($roleName, ['Admin', 'Manager', 'Cashier'], true) && ! $role->hasPermissionTo($overridePerm)) {
                $role->givePermissionTo($overridePerm);
            }
        }

        // Ensure the initial account has Admin if no admins exist yet
        if (User::role('Admin')->count() === 0 && ($first = User::orderBy('id')->first())) {
            $first->assignRole('Admin');
        }
    }
}
