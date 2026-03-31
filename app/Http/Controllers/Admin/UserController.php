<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::withCount('sites')->get();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $sites = Site::orderBy('name')->get();

        return view('admin.users.form', compact('sites'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_RESELLER, User::ROLE_VIEWER])],
            'sites' => ['nullable', 'array'],
            'sites.*' => ['exists:sites,id'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
        ]);

        if (!empty($validated['sites'])) {
            $user->sites()->sync($validated['sites']);
        }

        ActivityLogger::log('user.created', $user, actor: $request->user()->email, properties: [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ]);

        return redirect()->route('admin.users.index')->with('success', "User \"{$user->name}\" created.");
    }

    public function edit(User $user)
    {
        $sites = Site::orderBy('name')->get();
        $assignedSiteIds = $user->sites()->pluck('sites.id')->toArray();

        return view('admin.users.form', compact('user', 'sites', 'assignedSiteIds'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_RESELLER, User::ROLE_VIEWER])],
            'sites' => ['nullable', 'array'],
            'sites.*' => ['exists:sites,id'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        if (!empty($validated['password'])) {
            $user->update(['password' => $validated['password']]);
        }

        $user->sites()->sync($validated['sites'] ?? []);

        ActivityLogger::log('user.updated', $user, actor: $request->user()->email, properties: [
            'name' => $user->name,
            'role' => $user->role,
        ]);

        return redirect()->route('admin.users.index')->with('success', "User \"{$user->name}\" updated.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete yourself.');
        }

        $name = $user->name;
        $user->delete();

        ActivityLogger::log('user.deleted', properties: [
            'name' => $name,
        ]);

        return redirect()->route('admin.users.index')->with('success', "User \"{$name}\" deleted.");
    }
}
