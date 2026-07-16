<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $term = $request->input('q');
                $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%");
            }))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('users.index', ['users' => $users, 'filters' => $request->only(['q', 'role'])]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'cashier', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', Rule::in(User::ROLES)],
            'locale' => ['required', 'in:en,bn'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active');
        $user = User::create($data);

        ActivityLog::record('created', "User “{$user->name}” ({$user->role}) created", $user);

        return redirect()->route('users.index')->with('success', __('messages.common.created_msg'));
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', Rule::in(User::ROLES)],
            'locale' => ['required', 'in:en,bn'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        ActivityLog::record('updated', "User “{$user->name}” updated", $user);

        return redirect()->route('users.index')->with('success', __('messages.common.updated_msg'));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', __('messages.users.cannot_delete_self'));
        }

        $name = $user->name;
        $user->delete();
        ActivityLog::record('deleted', "User “{$name}” deleted");

        return redirect()->route('users.index')->with('success', __('messages.users.deleted'));
    }
}
