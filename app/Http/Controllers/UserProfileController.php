<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserProfileController extends Controller
{
    public function edit(User $user)
    {
        $this->authorizeSelf($user);

        return view('profile.edit', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeSelf($user);

        $request->validate([
            'username' => ['required', 'string', 'max:30', Rule::unique('users', 'username')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
        ]);

        $user->username = $request->username;
        $user->phone = $request->phone;
        $user->save();

        ActivityLogger::log('profile.updated', 'Memperbarui data profile.', [
            'category' => 'profile',
            'subject' => $user,
            'meta' => ['username' => $user->username],
        ]);

        return redirect()->route('profile.edit', $user)
            ->with('status', 'Data profile anda berhasil diperbarui.');
    }

    protected function authorizeSelf(User $user): void
    {
        abort_unless((int) $user->id === (int) auth()->id(), 403, 'Anda tidak dapat mengubah profile pengguna lain.');
    }
}
