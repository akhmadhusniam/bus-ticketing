<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    // operator_admin is left out: isAdmin() does not admit it yet.
    public const ROLE_LABELS = ['customer' => 'Pelanggan', 'super_admin' => 'Admin'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'role' => ['nullable', Rule::in(array_keys(self::ROLE_LABELS))],
            'q'    => ['nullable', 'string', 'max:150'],
        ]);

        $users = User::withCount('bookings')
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters, 'roles' => self::ROLE_LABELS]);
    }

    public function updateRole(Request $request, User $user)
    {
        $role = $request->validate([
            'role' => ['required', Rule::in(array_keys(self::ROLE_LABELS))],
        ], ['role.*' => 'Peran tidak valid.'])['role'];

        // Keeps at least one admin and stops an admin locking themself out.
        if ($user->is($request->user()) && $role !== 'super_admin') {
            throw ValidationException::withMessages(['role' => 'Anda tidak bisa mencabut peran admin akun sendiri.']);
        }

        $user->forceFill(['role' => $role])->save();

        return back()->with('status', $user->name.' sekarang '.self::ROLE_LABELS[$role].'.');
    }
}
