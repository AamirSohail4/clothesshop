<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreUserRequest;
use App\Http\Requests\Settings\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()->orderBy('name')->paginate(20);

        return view('settings.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('settings.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::query()->create($request->userData());

        return redirect()
            ->route('settings.users.index')
            ->with('success', __('settings.user_created', ['name' => $user->name]));
    }

    public function edit(User $user): View
    {
        return view('settings.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        if ($request->user()?->is($user) && $request->input('role') !== $user->role->value) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', __('settings.cannot_change_own_role'));
        }

        if ($user->isAdmin() && $request->input('role') !== UserRole::Admin->value) {
            $remainingAdmins = User::query()
                ->where('role', UserRole::Admin)
                ->whereKeyNot($user->id)
                ->count();

            if ($remainingAdmins === 0) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', __('settings.must_keep_one_admin'));
            }
        }

        $user->update($request->userData());

        return redirect()
            ->route('settings.users.index')
            ->with('success', __('settings.user_updated', ['name' => $user->name]));
    }
}
