<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $r)
    {
        $users = User::query()
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$r->q}%")
                ->orWhere('email', 'like', "%{$r->q}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        AuditLog::record('User Management', 'created', "Created user {$user->name} ({$user->email})");

        return redirect()->route('users.index')->with('success', "User {$user->name} created.");
    }

    public function update(Request $r, User $user)
    {
        $data = $r->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        if (filled($data['password'] ?? null)) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        AuditLog::record('User Management', 'updated', "Updated user {$user->name} ({$user->email})");

        return redirect()->route('users.index')->with('success', "User {$user->name} updated.");
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own active account.');
        }

        $label = "{$user->name} ({$user->email})";
        $user->delete();

        AuditLog::record('User Management', 'deleted', "Deleted user {$label}");

        return redirect()->route('users.index')->with('success', "User {$label} deleted.");
    }
}
